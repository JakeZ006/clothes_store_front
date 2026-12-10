<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Each garment's weight as bought, like the rest of the product copy on the line, so packing
        // can still work out a parcel's weight if the product is later deleted.
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('weight')->nullable()->after('size'); // grams, per unit
        });

        // Lines made before this column: take the weight from their product, where it still exists.
        DB::table('order_items')
            ->whereNull('weight')
            ->whereNotNull('product_id')
            ->update([
                'weight' => DB::raw('(select product.weight from product where product.id = order_items.product_id)'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('weight');
        });
    }
};
