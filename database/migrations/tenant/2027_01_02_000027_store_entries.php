<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_entries', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('type', 10);
            $t->decimal('amount', 14, 2); $t->decimal('balance', 14, 2); $t->string('note')->nullable();
            $t->timestamp('cancelled_at')->nullable(); $t->timestamps();
        });
    }
};
