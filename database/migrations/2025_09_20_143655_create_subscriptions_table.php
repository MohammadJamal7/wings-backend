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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('subscription_id')->unique(); // Custom ID for Flutter compatibility
            
            // User/Entity reference
            $table->string('user_id'); // Can be racer, club, federation, or company
            $table->enum('user_type', ['racer', 'club', 'federation', 'company'])->default('racer');
            $table->string('user_name')->nullable(); // Cached user name for performance
            
            // Plan reference
            $table->foreignId('plan_id')->constrained('subscription_plans')->onDelete('cascade');
            
            // Subscription details
            $table->enum('status', ['active', 'inactive', 'expired', 'suspended', 'trial', 'cancelled'])->default('active');
            $table->enum('type', ['regular', 'premium', 'vip', 'student', 'senior'])->default('regular');
            
            // Dates
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->dateTime('last_payment_date')->nullable();
            $table->dateTime('next_payment_date')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            
            // Financial
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('remaining_amount', 10, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            
            // Settings
            $table->boolean('auto_renewal')->default(true);
            $table->integer('grace_period_days')->default(7);
            $table->json('features')->nullable(); // Active features for this subscription
            $table->json('metadata')->nullable(); // Additional data
            
            // Billing
            $table->string('billing_cycle')->default('yearly'); // monthly, yearly
            $table->integer('billing_interval')->default(1); // Every X months/years
            
            // Trial
            $table->boolean('is_trial')->default(false);
            $table->dateTime('trial_end_date')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['user_id', 'user_type']);
            $table->index(['status', 'end_date']);
            $table->index(['plan_id', 'status']);
            $table->index('next_payment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};