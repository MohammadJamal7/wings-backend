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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('info'); // info, success, warning, error, race, device, training, etc.
            $table->string('priority')->default('normal'); // low, normal, high, urgent
            $table->string('status')->default('unread'); // unread, read, archived, dismissed
            
            // Target information (what the notification is about)
            $table->string('target_id')->nullable(); // ID of the related entity (race, training, etc.)
            $table->string('target_type')->nullable(); // Type of the related entity (race, training, device, etc.)
            
            // User information
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('sender_id')->nullable()->constrained('users')->onDelete('set null'); // Who sent the notification
            
            // Timing
            $table->datetime('scheduled_at')->nullable(); // When to send (for scheduled notifications)
            $table->datetime('sent_at')->nullable(); // When it was actually sent
            $table->datetime('read_at')->nullable(); // When it was read
            $table->datetime('dismissed_at')->nullable(); // When it was dismissed
            
            // Additional data
            $table->json('data')->nullable(); // Additional data for the notification
            $table->json('metadata')->nullable(); // Metadata for processing
            
            // Push notification fields
            $table->boolean('push_sent')->default(false);
            $table->string('push_token')->nullable(); // Device token for push notifications
            $table->datetime('push_sent_at')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index(['type']);
            $table->index(['priority']);
            $table->index(['target_id', 'target_type']);
            $table->index(['scheduled_at']);
            $table->index(['sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};