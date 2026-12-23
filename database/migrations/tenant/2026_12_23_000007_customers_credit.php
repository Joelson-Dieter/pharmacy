<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('phone', 30)->unique();
            $t->decimal('credit_limit', 12, 2)->default(0);
            $t->unsignedInteger('payment_days')->default(30);
            $t->timestamps();
        });
        Schema::table('sales', function (Blueprint $t) {
            $t->foreignId('customer_id')->nullable()->constrained();
            $t->decimal('credit', 12, 2)->default(0);
            $t->decimal('credit_paid', 12, 2)->default(0);
            $t->date('due_on')->nullable();
        });
        Schema::create('repayments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->decimal('amount', 12, 2);
            $t->string('method', 10);
            $t->string('mpesa_code', 10)->nullable()->unique();
            $t->timestamps();
        });
    }
};
