<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('till_payments', function (Blueprint $t) {
            $t->id(); $t->string('trans_id', 20)->unique(); $t->decimal('amount', 12, 2);
            $t->string('name', 150)->nullable(); $t->foreignId('sale_id')->nullable()->constrained(); $t->timestamps();
        });
    }
};
