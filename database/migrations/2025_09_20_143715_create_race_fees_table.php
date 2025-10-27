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
        Schema::create('race_fees', function (Blueprint $table) {
            $table->id();
            $table->string('fee_id')->unique(); // Custom ID for Flutter compatibility
            
            // References
            $table->string('race_id'); // Links to races.id
            $table->string('race_name'); // Cached race name
            $table->string('racer_id'); // Racer user ID
            $table->string('racer_name'); // Cached racer name
            
            // Fee details
            $table->integer('pigeon_count')->default(1);
            $table->decimal('fee_per_pigeon', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('final_amount', 10, 2);
            $table->enum('fee_type', ['participation', 'registration', 'certificate', 'late', 'penalty'])->default('participation');
            
            // Payment status
            $table->boolean('is_paid')->default(false);
            $table->dateTime('paid_date')->nullable();
            $table->string('payment_id')->nullable(); // Links to payments.payment_id
            
            // Dates
            $table->dateTime('race_date');
            $table->dateTime('due_date');
            
            // Additional data
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['race_id']);
            $table->index(['racer_id']);
            $table->index(['is_paid', 'due_date']);
            $table->index(['fee_type', 'is_paid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('race_fees');
    }
};