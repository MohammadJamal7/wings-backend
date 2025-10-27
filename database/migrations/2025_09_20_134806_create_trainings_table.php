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
        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type')->default('medium'); // short, medium, long, endurance, speed
            $table->string('status')->default('scheduled'); // scheduled, in_progress, completed, cancelled
            $table->datetime('scheduled_date');
            
            // Release point (start location)
            $table->string('release_point_name');
            $table->decimal('release_point_latitude', 10, 8);
            $table->decimal('release_point_longitude', 11, 8);
            $table->text('release_point_description')->nullable();
            
            // Destination (finish location)
            $table->string('destination_name');
            $table->decimal('destination_latitude', 10, 8);
            $table->decimal('destination_longitude', 11, 8);
            $table->text('destination_description')->nullable();
            
            $table->decimal('distance', 8, 2); // Distance in meters
            $table->integer('expected_duration')->nullable(); // Expected duration in minutes
            $table->text('notes')->nullable();
            $table->json('media_urls')->nullable(); // Array of media URLs
            $table->json('metadata')->nullable(); // Additional metadata
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Training organizer
            $table->timestamps();
            
            // Indexes
            $table->index(['status', 'scheduled_date']);
            $table->index(['user_id']);
            $table->index(['type']);
            $table->index(['scheduled_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trainings');
    }
};