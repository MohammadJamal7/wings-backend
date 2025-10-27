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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_id')->unique(); // Custom ID for Flutter compatibility
            $table->string('invoice_number')->unique(); // Human-readable invoice number
            
            // References
            $table->string('subscription_id'); // Links to subscriptions.subscription_id
            $table->string('customer_id'); // Customer user ID
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone')->nullable();
            $table->text('customer_address')->nullable();
            
            // Financial details
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('currency', 3)->default('SAR');
            
            // Status and dates
            $table->enum('status', ['draft', 'sent', 'viewed', 'paid', 'overdue', 'cancelled', 'refunded'])->default('draft');
            $table->dateTime('issue_date');
            $table->dateTime('due_date');
            $table->dateTime('paid_date')->nullable();
            $table->dateTime('sent_date')->nullable();
            $table->dateTime('viewed_date')->nullable();
            
            // Payment reference
            $table->string('payment_id')->nullable(); // Links to payments.payment_id
            
            // Additional data
            $table->json('metadata')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['subscription_id']);
            $table->index(['customer_id']);
            $table->index(['status', 'due_date']);
            $table->index('invoice_number');
        });
        
        // Create invoice items table
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_id'); // Links to invoices.invoice_id
            $table->string('item_id')->unique(); // Custom ID for Flutter compatibility
            
            $table->string('description');
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('invoice_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};