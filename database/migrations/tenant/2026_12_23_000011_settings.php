<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_active')->default(true));
        Schema::create('pharmacy_details', function (Blueprint $t) {
            $t->id();
            foreach (['phone', 'email', 'address', 'kra_pin', 'receipt_footer'] as $c) $t->string($c)->nullable();
        });
        DB::table('pharmacy_details')->insert(['receipt_footer' => 'Thank you']);
    }
};
