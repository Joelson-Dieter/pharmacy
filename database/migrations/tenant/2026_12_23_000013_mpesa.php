<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mpesa_settings', function (Blueprint $t) {
            $t->id(); $t->string('environment', 10)->default('sandbox');
            foreach (['consumer_key', 'consumer_secret', 'passkey'] as $c) $t->text($c)->nullable();
            foreach (['shortcode', 'till', 'public_url'] as $c) $t->string($c)->nullable();
            $t->string('token', 40);
        });
        \DB::table('mpesa_settings')->insert(['token' => Str::random(40)]);
        Schema::create('mpesa_requests', function (Blueprint $t) {
            $t->id(); $t->string('checkout_id')->unique(); $t->string('phone', 15); $t->unsignedInteger('amount');
            $t->string('status', 10)->default('pending'); $t->string('receipt', 20)->nullable(); $t->string('result')->nullable();
            $t->foreignId('sale_id')->nullable()->constrained(); $t->timestamps();
        });
    }
};
