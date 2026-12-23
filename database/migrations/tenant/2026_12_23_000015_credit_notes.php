<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $t) {
            $t->foreignId('original_sale_id')->nullable()->constrained('sales');
            $t->string('reason')->nullable();
            $t->string('refund_reference', 60)->nullable();
        });
        Schema::table('sale_items', function (Blueprint $t) {
            $t->integer('quantity')->change();
            $t->foreignId('original_item_id')->nullable()->constrained('sale_items');
        });
    }
};
