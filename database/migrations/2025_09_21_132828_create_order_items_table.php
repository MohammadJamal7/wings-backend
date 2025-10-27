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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('product_name'); // Store product name at time of order
            $table->string('product_sku')->nullable(); // Store SKU at time of order
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2); // Price per unit at time of order
            $table->decimal('discount_price', 10, 2)->nullable(); // Discount price at time of order
            $table->decimal('total_price', 10, 2); // Total price for this item
            $table->json('product_options')->nullable(); // Selected options (color, size, etc.)
            $table->string('product_image')->nullable(); // Product image at time of order
            $table->timestamps();
            
            // Indexes for performance
            $table->index('order_id');
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
