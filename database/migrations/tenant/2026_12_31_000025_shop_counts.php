<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_counts', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->json('denominations');
            foreach (['cash', 'float_amount', 'added', 'removed', 'total', 'difference'] as $c) $t->decimal($c, 14, 2)->default(0);
            $t->string('note')->nullable(); $t->timestamp('cancelled_at')->nullable(); $t->timestamps();
        });
    }
};
