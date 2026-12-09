<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per product in an order.
     *
     * The product's details are copied in at purchase time, so sales history stays correct
     * after a product is renamed, repriced or deleted.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('product')->nullOnDelete();

            // Copy of the product as it was bought.
            $table->string('product_name');
            $table->foreignId('manufacturer_id')->nullable()->constrained('manufacturer')->nullOnDelete();
            $table->string('manufacturer_name');
            $table->foreignId('material_id')->nullable()->constrained('material')->nullOnDelete();
            $table->string('material_name');
            $table->string('colour');
            $table->string('size');

            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);

            $table->timestamps();

            $table->index(['product_id', 'order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
