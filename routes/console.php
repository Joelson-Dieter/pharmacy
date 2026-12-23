<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Artisan::command('client:owner {id} {email}', function (string $id, string $email) {
    $tenant = \App\Models\Tenant::findOrFail($id);
    $password = $this->secret('Owner password (8+ characters)');

    if (strlen((string) $password) < 8) {
        $this->error('Password is too short.');
        return 1;
    }

    $tenant->run(function () use ($email, $password) {
        (new \Database\Seeders\RolesSeeder)->run();

        \App\Models\User::updateOrCreate(
            ['email' => strtolower($email)],
            ['name' => 'Owner', 'password' => $password],
        )->syncRoles('owner');
    });

    $this->info('Owner account saved.');
});

Artisan::command('client:create {id} {name} {email}', function (string $id, string $name, string $email) {
    $tenant = \App\Models\Tenant::create(['id' => $id, 'name' => $name]);
    $tenant->domains()->create(['domain' => "$id.localhost"]);
    $tenant->run(fn () => (new \Database\Seeders\CatalogueSeeder)->run());
    $this->call('client:owner', ['id' => $id, 'email' => $email]);
    $this->info("Created http://$id.localhost:8000");
});


Artisan::command('admin:create {email}', function (string $email) {
    $password = (string) $this->secret('Admin password (12+ characters)');
    if (strlen($password) < 12) { $this->error('Too short.'); return 1; }
    \App\Models\Admin::updateOrCreate(['email' => strtolower($email)], ['password' => $password]);
    $this->info('Admin saved.');
});
