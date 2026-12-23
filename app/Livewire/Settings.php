<?php
namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app')]
class Settings extends Component
{
    public $details = [], $access = [], $message = '';
    public $userId = null, $name = '', $email = '', $role = 'cashier', $password = '';

    public function boot() { abort_unless(auth()->user()?->can('settings'), 403); }

    public function mount()
    {
        // details are edited on the profile page
        foreach (['pharmacist', 'cashier'] as $r) {
            $this->access[$r] = Role::findByName($r)->permissions->pluck('name')->all();
        }
    }

    public function saveDetails()
    {
        $data = $this->validate([
            'details.phone' => 'nullable|max:50', 'details.email' => 'nullable|email',
            'details.address' => 'nullable|max:200', 'details.kra_pin' => 'nullable|max:20',
            'details.receipt_footer' => 'nullable|max:200',
        ])['details'];
        DB::table('pharmacy_details')->update($data);
        $this->message = 'Pharmacy details saved.';
    }

    public function saveAccess()
    {
        foreach (['pharmacist', 'cashier'] as $r) {
            $allowed = array_intersect($this->access[$r], ['sales', 'inventory', 'purchases', 'customers', 'banking']);
            if ($r === 'pharmacist') $allowed[] = 'dispensing'; Role::findByName($r)->syncPermissions($allowed);
        }
        $this->message = 'Role access saved.';
    }

    public function edit($id)
    {
        $u = User::findOrFail($id);
        $this->userId = $u->id;
        $this->name = $u->name;
        $this->email = $u->email;
        $this->role = $u->getRoleNames()->first();
        $this->password = '';
    }

    public function saveUser()
    {
        $data = $this->validate([
            'name' => 'required|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($this->userId)],
            'role' => 'required|in:owner,pharmacist,cashier',
            'password' => ($this->userId ? 'nullable' : 'required').'|min:8',
        ]);
        $user = $this->userId ? User::findOrFail($this->userId) : new User;
        $user->name = $data['name'];
        $user->email = strtolower($data['email']);
        if ($data['password']) $user->password = $data['password'];
        $user->save();
        if ($user->id !== auth()->id()) $user->syncRoles($data['role']);
        $this->clear();
        $this->message = 'Staff account saved.';
    }

    public function toggle($id)
    {
        if ($id == auth()->id()) return;
        $u = User::findOrFail($id);
        $u->forceFill(['is_active' => ! $u->is_active])->save();
    }

    public function clear()
    {
        $this->reset('userId', 'name', 'email', 'role', 'password');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.settings', ['users' => User::with('roles')->orderBy('name')->get()]);
    }
}


