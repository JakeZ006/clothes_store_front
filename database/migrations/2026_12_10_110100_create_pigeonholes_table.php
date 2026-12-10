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
        // A slot that holds one multi-item order's units from their first scan until the order is packed.
        Schema::create('pigeonholes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. PH-07, shown to the consolidation operator
            // The order using it, or null when it's free. Unique: one order per slot.
            $table->foreignId('order_id')->nullable()->unique()->constrained('orders')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pigeonholes');
    }
};
