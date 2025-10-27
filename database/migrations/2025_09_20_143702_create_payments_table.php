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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_id')->unique(); // Custom ID for Flutter compatibility
            
            // References
            $table->string('subscription_id'); // Links to subscriptions.subscription_id
            $table->string('payer_id'); // User who made the payment
            $table->string('payer_name')->nullable(); // Cached payer name
            
            // Payment details
            $table->enum('type', ['subscription', 'race_fee', 'late_fee', 'penalty', 'refund', 'discount'])->default('subscription');
            $table->enum('method', ['cash', 'bank_transfer', 'credit_card', 'debit_card', 'stc_pay', 'apple_pay', 'google_pay', 'paypal', 'check'])->default('cash');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled', 'refunded', 'partially_paid'])->default('pending');
            
            // Financial details
            $table->decimal('amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('final_amount', 10, 2);
            $table->string('currency', 3)->default('SAR');
            
            // Dates
            $table->dateTime('payment_date');
            $table->dateTime('due_date')->nullable();
            $table->dateTime('processed_at')->nullable();
            
            // External references
            $table->string('transaction_id')->nullable(); // External payment processor ID
            $table->string('reference_number')->nullable(); // Bank reference
            $table->string('receipt_number')->nullable(); // Receipt number
            
            // Additional data
            $table->json('metadata')->nullable(); // Payment processor response, etc.
            $table->text('notes')->nullable();
            
            // Invoice reference
            $table->string('invoice_id')->nullable(); // Links to invoices.invoice_id
            
            $table->timestamps();
            
            // Indexes
            $table->index(['subscription_id']);
            $table->index(['payer_id']);
            $table->index(['status', 'payment_date']);
            $table->index(['type', 'status']);
            $table->index('transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};