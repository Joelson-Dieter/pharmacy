<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            foreach (['contact_person', 'email', 'payment_terms', 'kra_pin', 'address'] as $column) {
                $table->string($column)->nullable();
            }
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('type', 30)->index();
            $table->integer('quantity');
            $table->unsignedInteger('balance_after');
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        DB::statement("insert into stock_movements (batch_id, user_id, type, quantity, balance_after, created_at, updated_at)
            select b.id, p.user_id, 'received', b.quantity, b.quantity, b.created_at, b.created_at
            from batches b join purchases p on p.id = b.purchase_id");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
