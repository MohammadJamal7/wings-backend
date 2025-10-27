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
        Schema::create('race_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('race_id')->constrained()->onDelete('cascade');
            $table->foreignId('participant_id')->constrained('race_participants')->onDelete('cascade');
            $table->foreignId('racer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('pigeon_id')->constrained()->onDelete('cascade');
            $table->integer('position')->nullable(); // Final position in race
            $table->datetime('arrival_time')->nullable(); // When pigeon arrived
            $table->time('flight_time')->nullable(); // Time taken to complete race (stored as time)
            $table->decimal('speed', 8, 2)->nullable(); // Speed in meters per minute
            $table->decimal('distance', 8, 2)->nullable(); // Distance in meters
            $table->integer('points')->nullable(); // Points earned
            $table->text('notes')->nullable(); // Additional notes
            $table->boolean('is_disqualified')->default(false);
            $table->text('disqualification_reason')->nullable();
            $table->timestamps();
            
            // Indexes
            $table->index(['race_id', 'position']);
            $table->index(['racer_id']);
            $table->index(['pigeon_id']);
            $table->index(['arrival_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('race_results');
    }
};
