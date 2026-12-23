<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('period_locks', function (Blueprint $t) { $t->id(); $t->date('closed_until')->nullable(); $t->foreignId('user_id')->constrained(); $t->timestamps(); });
        Schema::create('reconciled_lines', function (Blueprint $t) { $t->id(); $t->string('line_key', 40)->unique(); $t->string('account_code', 10); $t->date('statement_date'); $t->foreignId('user_id')->constrained(); $t->timestamps(); });
    }
};
