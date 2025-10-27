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
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Notification type preferences
            $table->boolean('race_notifications')->default(true);
            $table->boolean('training_notifications')->default(true);
            $table->boolean('device_notifications')->default(true);
            $table->boolean('system_notifications')->default(true);
            $table->boolean('marketing_notifications')->default(false);
            $table->boolean('federation_notifications')->default(true);
            $table->boolean('club_notifications')->default(true);
            $table->boolean('payment_notifications')->default(true);
            $table->boolean('subscription_notifications')->default(true);
            
            // Delivery preferences
            $table->boolean('push_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->boolean('in_app_enabled')->default(true);
            
            // Timing preferences
            $table->time('quiet_hours_start')->nullable(); // Start of quiet hours
            $table->time('quiet_hours_end')->nullable(); // End of quiet hours
            $table->json('quiet_days')->nullable(); // Days of week for quiet hours (0-6, Sunday-Saturday)
            
            // Frequency preferences
            $table->string('digest_frequency')->default('daily'); // none, daily, weekly, monthly
            $table->time('digest_time')->default('09:00'); // Time to send digest
            
            // Priority preferences
            $table->boolean('urgent_only')->default(false); // Only receive urgent notifications
            $table->boolean('high_priority_only')->default(false); // Only receive high priority and above
            
            $table->timestamps();
            
            // Ensure one settings record per user
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};