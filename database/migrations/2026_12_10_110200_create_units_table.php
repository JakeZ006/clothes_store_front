<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One physical garment. An order item with quantity 3 makes 3 units (see OrderItem::booted).
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();

            // Copies of the order item's order and product: picking queries by both and
            // customer stock counts by product, so these save a join on every one of them.
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('product')->nullOnDelete();

            $table->string('status')->default('waiting')->index(); // waiting → picked → consolidated → packed

            // On the unit itself, so a unit can only ever be on one pick list.
            $table->foreignId('pick_list_id')->nullable()->constrained('pick_lists')->nullOnDelete();
            // The shelf the picker is sent to when the unit joins a list; once picked, where it came from.
            $table->foreignId('location_id')->nullable()->constrained('location')->nullOnDelete();
            $table->timestamp('picked_at')->nullable();

            $table->foreignId('pigeonhole_id')->nullable()->constrained('pigeonholes')->nullOnDelete();
            $table->timestamps();

            // Finding units to pick: waiting and not on a list.
            $table->index(['status', 'pick_list_id']);
            // Stock already promised to open lists, per shelf.
            $table->index(['product_id', 'location_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
