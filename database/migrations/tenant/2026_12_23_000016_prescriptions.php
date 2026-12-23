<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\{Permission, Role};

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained();
            $t->string('patient', 150); $t->string('phone', 30)->nullable(); $t->string('age', 20)->nullable();
            $t->string('allergies')->nullable(); $t->string('prescriber', 150); $t->string('facility', 150)->nullable();
            $t->date('written_on'); $t->timestamps();
        });
        Schema::create('prescription_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('prescription_id')->constrained(); $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('quantity'); $t->unsignedInteger('refills')->default(0);
            $t->unsignedInteger('dispensed')->default(0); $t->string('instructions');
        });
        Schema::table('sales', fn (Blueprint $t) => $t->foreignId('prescription_id')->nullable()->constrained());

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('dispensing');
        foreach (['owner', 'pharmacist'] as $r) Role::findOrCreate($r)->givePermissionTo('dispensing');
    }
};
