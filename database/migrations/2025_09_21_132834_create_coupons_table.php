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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed_amount']); // Percentage or fixed amount discount
            $table->decimal('value', 10, 2); // Discount value (percentage or amount)
            $table->decimal('minimum_amount', 10, 2)->nullable(); // Minimum order amount to apply
            $table->decimal('maximum_discount', 10, 2)->nullable(); // Maximum discount amount
            $table->integer('usage_limit')->nullable(); // Total usage limit
            $table->integer('usage_count')->default(0); // Current usage count
            $table->integer('usage_limit_per_user')->default(1); // Usage limit per user
            $table->date('starts_at')->nullable(); // Start date
            $table->date('expires_at')->nullable(); // Expiry date
            $table->boolean('is_active')->default(true);
            $table->json('applicable_categories')->nullable(); // Categories this coupon applies to
            $table->json('applicable_products')->nullable(); // Specific products this coupon applies to
            $table->json('excluded_categories')->nullable(); // Categories excluded from this coupon
            $table->json('excluded_products')->nullable(); // Products excluded from this coupon
            $table->text('terms_conditions')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['code', 'is_active']);
            $table->index(['expires_at', 'is_active']);
            $table->index(['starts_at', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
