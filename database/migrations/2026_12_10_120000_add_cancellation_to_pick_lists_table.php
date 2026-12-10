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
        // A cancelled list keeps its row, with when and why, but loses its units back to the queue.
        Schema::table('pick_lists', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->index()->after('completed_at');
            $table->string('cancel_reason')->nullable()->after('cancelled_at'); // App\Enums\PickListCancelReason
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pick_lists', function (Blueprint $table) {
            $table->dropIndex(['cancelled_at']);
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
        });
    }
};
