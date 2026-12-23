<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_expenses', function (Blueprint $t) {
            $t->id(); $t->string('category', 60); $t->string('payee', 150);
            $t->decimal('amount', 12, 2); $t->string('frequency', 10); $t->date('starts_on');
            $t->unsignedInteger('generated')->default(0); $t->boolean('active')->default(true);
        });
        Schema::create('expenses', function (Blueprint $t) {
            $t->id(); $t->string('category', 60); $t->string('payee', 150); $t->string('note')->nullable();
            $t->decimal('amount', 12, 2); $t->decimal('paid', 12, 2)->default(0);
            $t->date('incurred_on'); $t->date('due_on'); $t->timestamp('voided_at')->nullable(); $t->timestamps();
        });
        Schema::create('expense_payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('expense_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->decimal('amount', 12, 2); $t->string('method', 10); $t->string('reference', 60)->nullable();
            $t->date('paid_on'); $t->timestamps();
        });
    }
};
