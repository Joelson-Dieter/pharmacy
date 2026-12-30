<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_closings', function (Blueprint $t) {
            $t->id(); $t->foreignId('account_id')->constrained('money_accounts'); $t->string('month', 7);
            $t->decimal('total', 14, 2); $t->foreignId('user_id')->constrained(); $t->timestamps();
            $t->unique(['account_id', 'month']);
        });
    }
};
