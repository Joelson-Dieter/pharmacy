<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $t) {
            $t->id(); $t->string('email')->unique(); $t->string('password'); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('subscription_payments', function (Blueprint $t) {
            $t->id(); $t->string('tenant_id')->index(); $t->decimal('amount', 12, 2);
            $t->string('reference', 60); $t->date('paid_until'); $t->timestamps();
        });
    }
};
