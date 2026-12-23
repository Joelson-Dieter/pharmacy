<?php
use App\Models\Purchase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $t) {
            foreach (['total', 'paid', 'returned'] as $c) $t->decimal($c, 12, 2)->default(0);
            $t->date('due_on')->nullable();
        });
        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('status', 20)->default('ordered');
            $t->timestamps();
        });
        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('packs');
            $t->decimal('pack_cost', 10, 2);
        });
        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->decimal('amount', 12, 2);
            $t->string('method', 10);
            $t->string('reference', 60)->nullable();
            $t->timestamps();
        });
        DB::statement('update purchases p set total = coalesce((select round(sum(quantity * unit_cost), 2) from batches b where b.purchase_id = p.id), 0)');
        Purchase::with('supplier')->get()->each(fn ($p) => $p->update(['due_on' => $p->dueDate()]));
    }
};
