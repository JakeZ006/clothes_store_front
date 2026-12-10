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
        // A batch of up to 10 units handed to one picker. created_at is when it was started.
        Schema::create('pick_lists', function (Blueprint $table) {
            $table->id();
            // The picker (or admin) picking it. Null only if their account has since been deleted.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Their name when the list was made, so it still reads right after a rename or deletion.
            $table->string('picker_name');
            $table->timestamp('completed_at')->nullable()->index(); // null while still being picked
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pick_lists');
    }
};
