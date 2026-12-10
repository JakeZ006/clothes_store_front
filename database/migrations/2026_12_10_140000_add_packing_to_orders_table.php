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
        // Filled in when the order is packed (App\Services\Packing::pack()).
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('packed_at')->nullable()->after('paid_at');
            $table->unsignedInteger('packed_weight')->nullable()->after('packed_at'); // grams, as weighed
            $table->foreignId('packaging_id')->nullable()->after('packed_weight')->constrained('packaging')->nullOnDelete();
            $table->string('label_path')->nullable()->after('packaging_id'); // the shipping label PDF, on the local disk
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('packaging_id');
            $table->dropColumn(['packed_at', 'packed_weight', 'label_path']);
        });
    }
};
