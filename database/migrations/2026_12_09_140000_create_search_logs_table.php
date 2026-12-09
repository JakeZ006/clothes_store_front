<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per product search, for analytics (most searched terms, searches with no results, etc.).
     *
     * A search repeated by the same browser within a short time is only stored once; see SearchLogger.
     */
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();

            // Who searched. user_id stays null until the app has logins.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id')->index(); // also links searches to orders from the same browser

            $table->string('term'); // as typed, trimmed
            $table->string('normalised_term'); // lower case, single spaces: what to group by
            $table->unsignedInteger('results_count'); // 0 = the shop has nothing that matches
            $table->json('filters')->nullable(); // other filters applied with the search, e.g. {"colour":"navy"}

            $table->string('device_type')->index(); // desktop, mobile or tablet
            $table->text('user_agent')->nullable();

            $table->timestamp('searched_at')->index();
            $table->timestamps();

            $table->index(['normalised_term', 'searched_at']);
            $table->index(['results_count', 'searched_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_logs');
    }
};
