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
        Schema::create('races', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->string('organizer_id'); // Club or Federation ID
            $table->string('type')->default('club'); // club, federation, international, training
            $table->string('status')->default('upcoming'); // upcoming, registration_open, registration_closed, in_progress, finished, cancelled
            $table->datetime('race_date'); // When the race starts
            $table->datetime('registration_deadline');
            $table->datetime('end_date')->nullable(); // When the race ends
            
            // Release point (start location)
            $table->string('release_point_name');
            $table->decimal('release_point_latitude', 10, 8);
            $table->decimal('release_point_longitude', 11, 8);
            $table->string('release_point_address')->nullable();
            $table->text('release_point_description')->nullable();
            
            // Destination (finish location)
            $table->string('destination_name');
            $table->decimal('destination_latitude', 10, 8);
            $table->decimal('destination_longitude', 11, 8);
            $table->string('destination_address')->nullable();
            $table->text('destination_description')->nullable();
            
            $table->decimal('distance', 8, 2); // Distance in meters
            $table->decimal('entry_fee', 8, 2)->default(0);
            $table->integer('max_participants');
            $table->timestamps();
            
            // Weather data
            $table->string('weather_condition')->nullable(); // sunny, cloudy, rainy, windy, stormy
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('humidity', 5, 2)->nullable();
            $table->decimal('wind_speed', 5, 2)->nullable();
            $table->string('wind_direction')->nullable();
            $table->decimal('visibility', 5, 2)->nullable();
            $table->text('weather_description')->nullable();
            
            // Additional fields
            $table->text('rules')->nullable();
            $table->text('prizes')->nullable();
            $table->json('metadata')->nullable(); // For organizer info, winner info, etc.
            $table->decimal('participant_progress', 5, 2)->nullable(); // Progress percentage
            $table->string('winner_time')->nullable();
            
            // Indexes
            $table->index(['status', 'race_date']);
            $table->index(['organizer_id']);
            $table->index(['type']);
            $table->index(['race_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('races');
    }
};
