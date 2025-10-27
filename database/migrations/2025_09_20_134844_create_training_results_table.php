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
        Schema::create('training_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->onDelete('cascade');
            $table->foreignId('pigeon_id')->constrained()->onDelete('cascade');
            $table->string('pigeon_name'); // Store pigeon name for quick access
            $table->string('pigeon_ring_number')->nullable(); // Store ring number for quick access
            $table->string('status')->default('missing'); // arrived, missing, late, injured, disqualified
            $table->datetime('arrival_time')->nullable(); // When pigeon arrived
            $table->datetime('release_time')->nullable(); // When pigeon was released
            $table->decimal('speed', 8, 2)->nullable(); // Speed in km/h
            $table->integer('position')->nullable(); // Position in training
            $table->text('notes')->nullable(); // Additional notes
            $table->json('media_urls')->nullable(); // Array of media URLs
            $table->json('metadata')->nullable(); // Additional metadata
            $table->timestamps();
            
            // Ensure unique result per training per pigeon
            $table->unique(['training_id', 'pigeon_id']);
            $table->index(['training_id']);
            $table->index(['pigeon_id']);
            $table->index(['status']);
            $table->index(['arrival_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_results');
    }
};