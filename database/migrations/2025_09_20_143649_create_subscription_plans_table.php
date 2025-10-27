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
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Plan name (e.g., "Basic", "Standard", "Premium")
            $table->string('description')->nullable();
            $table->enum('type', ['basic', 'standard', 'premium', 'enterprise'])->default('basic');
            $table->enum('target_role', ['racer', 'club', 'federation', 'company'])->default('racer');
            
            // Pricing
            $table->decimal('monthly_price', 10, 2)->default(0);
            $table->decimal('yearly_price', 10, 2)->default(0);
            $table->string('currency', 3)->default('SAR');
            
            // Limits
            $table->integer('max_racers')->default(0); // 0 = unlimited
            $table->integer('max_races')->default(0); // 0 = unlimited
            $table->integer('max_clubs')->default(0); // For federation plans
            $table->integer('max_members')->default(0); // For federation plans
            
            // Features
            $table->boolean('has_advanced_reports')->default(false);
            $table->boolean('has_custom_certificates')->default(false);
            $table->boolean('has_api_access')->default(false);
            $table->boolean('has_email_support')->default(false);
            $table->boolean('has_phone_support')->default(false);
            $table->boolean('has_priority_support')->default(false);
            $table->boolean('has_custom_branding')->default(false);
            $table->boolean('has_bulk_operations')->default(false);
            
            // Features as JSON for flexibility
            $table->json('features')->nullable(); // Array of feature strings
            $table->json('permissions')->nullable(); // Permission mapping
            
            // Plan settings
            $table->boolean('is_active')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->integer('sort_order')->default(0);
            $table->string('color')->nullable(); // For UI display
            
            // Trial settings
            $table->integer('trial_days')->default(0);
            $table->boolean('has_trial')->default(false);
            
            $table->timestamps();
            
            // Indexes
            $table->index(['target_role', 'is_active']);
            $table->index(['type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};