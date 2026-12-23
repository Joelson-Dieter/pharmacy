<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->string('tax_type', 10)->nullable());
        Schema::table('sale_items', function (Blueprint $t) {
            $t->string('tax_type', 10)->nullable();
            $t->decimal('tax_rate', 5, 2)->default(0);
        });
        Schema::table('pharmacy_details', fn (Blueprint $t) => $t->boolean('vat_registered')->default(false));
    }
};
