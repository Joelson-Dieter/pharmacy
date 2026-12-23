<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('money_sources', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->boolean('is_pharmacy')->default(false); });
        Schema::create('money_accounts', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); });
        Schema::create('deposits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('source_id')->constrained('money_sources');
            $t->foreignId('account_id')->constrained('money_accounts');
            $t->boolean('is_pharmacy');
            $t->boolean('from_drawer')->default(false);
            $t->decimal('amount', 12, 2);
            $t->date('deposited_on');
            foreach (['reference', 'note', 'reverse_reason'] as $c) $t->string($c)->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('reversed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->decimal('opening', 12, 2);
            $t->decimal('expected', 12, 2)->nullable();
            $t->decimal('counted', 12, 2)->nullable();
            $t->string('note')->nullable();
            $t->dateTime('opened_at');
            $t->dateTime('closed_at')->nullable();
        });
        Schema::create('cash_outs', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('type', 20);
            $t->decimal('amount', 12, 2); $t->string('note'); $t->timestamps();
        });
        foreach (['Pharmacy sales' => true, 'Owner' => false, 'Loan' => false, 'Rent' => false, 'M-Pesa agency' => false, 'Other business' => false] as $n => $p) {
            DB::table('money_sources')->insert(['name' => $n, 'is_pharmacy' => $p]);
        }
        DB::table('money_accounts')->insert([['name' => 'Bank'], ['name' => 'M-Pesa till']]);
    }
};
