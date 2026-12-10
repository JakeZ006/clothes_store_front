<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How many of a product are on a shelf. A product can be on several shelves.
     */
    public function up(): void
    {
        Schema::create('stock', function (Blueprint $table) {
            $table->id();
            // Deleting a product removes its stock; a shelf that still holds stock can't be deleted.
            $table->foreignId('product_id')->constrained('product')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('location')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            // One row per product per shelf: more of it on the same shelf raises the quantity.
            $table->unique(['product_id', 'location_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock');
    }
};
