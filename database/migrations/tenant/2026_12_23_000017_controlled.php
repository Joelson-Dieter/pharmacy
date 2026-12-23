<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', fn (Blueprint $t) => $t->boolean('is_controlled')->default(false));
        Schema::table('sales', function (Blueprint $t) {
            $t->string('patient_id_no', 30)->nullable();
            $t->string('patient_address')->nullable();
        });
        Schema::create('countersignatures', function (Blueprint $t) {
            $t->id(); $t->foreignId('stock_movement_id')->unique()->constrained();
            $t->foreignId('user_id')->constrained(); $t->timestamps();
        });
    }
};
