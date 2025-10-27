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
        Schema::create('pigeons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ring_number')->unique();
            $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('club_id')->nullable()->constrained('clubs')->onDelete('set null');
            $table->enum('gender', ['male', 'female']);
            $table->enum('status', ['active', 'inactive', 'injured', 'retired', 'deceased', 'sold'])
                  ->default('active');
            $table->enum('breed', [
                'racing_homer', 
                'homing_pigeon', 
                'carrier_pigeon', 
                'fancy_pigeon', 
                'other'
            ]);
            $table->string('color');
            $table->date('birth_date');
            $table->foreignId('father_id')->nullable()->constrained('pigeons')->onDelete('set null');
            $table->foreignId('mother_id')->nullable()->constrained('pigeons')->onDelete('set null');
            $table->string('image')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for better performance
            $table->index(['owner_id', 'status']);
            $table->index(['club_id', 'status']);
            $table->index(['ring_number']);
            $table->index(['name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pigeons');
    }
};
