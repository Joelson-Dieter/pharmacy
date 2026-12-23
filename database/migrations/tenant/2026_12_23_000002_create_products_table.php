<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->nullable()->constrained();
            $table->string('name', 150);
            $table->string('barcode', 60)->nullable()->unique();
            $table->string('unit', 30);
            $table->unsignedInteger('pack_size')->default(1);
            $table->decimal('selling_price', 10, 2);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
