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
        Schema::create('race_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('race_id')->constrained()->onDelete('cascade');
            $table->foreignId('racer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('pigeon_id')->constrained()->onDelete('cascade');
            $table->string('pigeon_name'); // Store pigeon name for quick access
            $table->string('pigeon_ring_number'); // Store ring number for quick access
            $table->datetime('registration_date');
            $table->boolean('is_paid')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Ensure unique participation per race
            $table->unique(['race_id', 'racer_id', 'pigeon_id']);
            $table->index(['race_id']);
            $table->index(['racer_id']);
            $table->index(['pigeon_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('race_participants');
    }
};
