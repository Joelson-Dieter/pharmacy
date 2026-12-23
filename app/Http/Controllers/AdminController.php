<?php
namespace App\Http\Controllers;

use App\Models\{Tenant, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Artisan, Auth, DB};

class AdminController extends Controller
{
    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::guard('admin')->attempt($data)) return back()->withErrors(['email' => 'Wrong email or password.']);
        $r->session()->regenerate();
        return redirect('/admin');
    }

    public function logout(Request $r)
    {
        Auth::guard('admin')->logout();
        $r->session()->invalidate();
        return redirect('/admin/login');
    }

    public function index()
    {
        return view('admin.index', ['clients' => Tenant::with('domains')->orderByDesc('created_at')->get()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['id' => ['required', 'regex:/^[a-z][a-z0-9]{2,29}$/', 'not_in:admin,www,localhost', 'unique:tenants,id'],
            'name' => 'required|max:100', 'email' => 'required|email', 'password' => 'required|min:10']);
        $extra = $this->manualDatabase($r);
        if (! config('saas.manual_db') && DB::select('select 1 from information_schema.schemata where schema_name = ?', [config('tenancy.database.prefix').$data['id']])) {
            return back()->withErrors(['id' => 'A database with this name already exists. Choose another address.'])->withInput();
        }
        set_time_limit(300);
        try {
            Tenant::create(['id' => $data['id'], 'name' => $data['name'], 'status' => 'incomplete', 'email' => $data['email']] + $extra);
            $this->setup(Tenant::findOrFail($data['id']), $data['email'], $data['password']);
        } catch (\Throwable $e) {
            report($e);
            return redirect('/admin')->withErrors(['id' => 'Setup did not finish: '.$e->getMessage().' Open the client and use Retry setup.']);
        }
        return redirect('/admin/clients/'.$data['id'])->with('message', 'Pharmacy created.');
    }

    private function manualDatabase(Request $r)
    {
        if (! config('saas.manual_db')) return [];
        $r->merge(['domain' => strtolower(trim((string) $r->domain))]);
        $d = $r->validate(['domain' => ['required', 'regex:/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', 'unique:domains,domain', \Illuminate\Validation\Rule::notIn(config('tenancy.central_domains'))],
            'db_name' => 'required|max:64', 'db_user' => 'required|max:80', 'db_password' => 'nullable|max:100']);
        $fail = fn ($m) => throw \Illuminate\Validation\ValidationException::withMessages(['db_name' => $m]);

        $used = Tenant::all()->contains(fn ($t) => strcasecmp($t->database()->getName(), $d['db_name']) === 0);
        if ($used || strcasecmp($d['db_name'], DB::connection()->getDatabaseName()) === 0) $fail('That database is already in use.');

        config(['database.connections.probe' => array_merge(config('database.connections.mysql'),
            ['database' => $d['db_name'], 'username' => $d['db_user'], 'password' => (string) $d['db_password']])]);
        try {
            $tables = DB::connection('probe')->select('show tables');
        } catch (\Throwable $e) {
            $fail('Cannot connect. Check the database name, user and password.');
        } finally {
            DB::purge('probe');
        }
        if ($tables) $fail('The database must be empty.');

        return ['custom_domain' => $d['domain'], 'tenancy_create_database' => false, 'tenancy_db_name' => $d['db_name'],
            'tenancy_db_username' => $d['db_user'], 'tenancy_db_password' => (string) $d['db_password']];
    }

    private function setup(Tenant $tenant, $email, $password)
    {
        if (! $tenant->domains()->exists()) $tenant->domains()->create(['domain' => $tenant->custom_domain ?: $tenant->id.'.'.config('saas.base_domain')]);
        Artisan::call('tenants:migrate', ['--tenants' => [$tenant->id]]);
        try {
            $tenant->run(function () use ($email, $password) {
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
                (new \Database\Seeders\CatalogueSeeder)->run();
                (new \Database\Seeders\RolesSeeder)->run();
                User::updateOrCreate(['email' => strtolower($email)], ['name' => 'Owner', 'password' => $password])->syncRoles('owner');
            });
        } finally {
            tenancy()->end();
        }
        $tenant->update(['status' => 'active']);
    }

    public function show($id)
    {
        $client = Tenant::with('domains')->findOrFail($id);
        $owners = collect(); $users = 0; $lastSale = null;
        try {
            $client->run(function () use (&$owners, &$users, &$lastSale) {
                $owners = User::role('owner')->pluck('email');
                $users = User::count();
                $lastSale = DB::table('sales')->max('created_at');
            });
        } catch (\Throwable $e) {
            report($e);
        } finally {
            tenancy()->end();
        }
        $payments = DB::table('subscription_payments')->where('tenant_id', $id)->orderByDesc('id')->get();
        return view('admin.show', compact('client', 'owners', 'users', 'lastSale', 'payments'));
    }

    public function update(Request $r, $id)
    {
        Tenant::findOrFail($id)->update($r->validate(['name' => 'required|max:100', 'contact' => 'nullable|max:100', 'phone' => 'nullable|max:30',
            'email' => 'nullable|email', 'county' => 'nullable|max:60', 'plan' => 'nullable|max:60', 'fee' => 'nullable|numeric|min:0', 'notes' => 'nullable|max:500']));
        return back()->with('message', 'Details saved.');
    }

    public function status($id)
    {
        $client = Tenant::findOrFail($id);
        if ($client->status === 'incomplete') return back();
        $client->update(['status' => $client->status === 'suspended' ? 'active' : 'suspended']);
        return back()->with('message', 'Status changed.');
    }

    public function payment(Request $r, $id)
    {
        Tenant::findOrFail($id);
        $data = $r->validate(['amount' => 'required|numeric|min:1', 'reference' => 'required|max:60', 'paid_until' => 'required|date']);
        DB::table('subscription_payments')->insert($data + ['tenant_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        Tenant::findOrFail($id)->update(['paid_until' => $data['paid_until']]);
        return back()->with('message', 'Payment recorded.');
    }

    public function owner(Request $r, $id)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|min:10']);
        $client = Tenant::findOrFail($id);
        set_time_limit(300);
        if ($client->status === 'incomplete') {
            $this->setup($client, $data['email'], $data['password']);
            return back()->with('message', 'Setup completed.');
        }
        try {
            $found = $client->run(function () use ($data) {
                $user = User::role('owner')->where('email', strtolower($data['email']))->first();
                $user?->update(['password' => $data['password']]);
                return (bool) $user;
            });
        } finally {
            tenancy()->end();
        }
        return $found ? back()->with('message', 'Owner password reset.') : back()->withErrors(['email' => 'No owner with that email.']);
    }
}

