<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A shelf in the warehouse, e.g. aisle B, bay 3, shelf 2.
     */
    public function up(): void
    {
        Schema::create('location', function (Blueprint $table) {
            $table->id();
            $table->string('aisle', 10);
            $table->unsignedSmallInteger('bay');
            $table->unsignedSmallInteger('shelf');
            $table->timestamps();

            // Each shelf exists once.
            $table->unique(['aisle', 'bay', 'shelf']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('location');
    }
};
