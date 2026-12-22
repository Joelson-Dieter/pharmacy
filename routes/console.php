<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Artisan::command('client:create {id} {name}', function (string $id, string $name) {
    $tenant = \App\Models\Tenant::create(['id' => $id, 'name' => $name]);
    $tenant->domains()->create(['domain' => "$id.localhost"]);
    $this->info("Created http://$id.localhost:8000");
});
