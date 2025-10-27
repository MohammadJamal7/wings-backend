<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_sku',
        'quantity',
        'unit_price',
        'discount_price',
        'total_price',
        'product_options',
        'product_image',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'product_options' => 'array',
    ];

    /**
     * Get the order that owns the order item.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the product that owns the order item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the current price (discount price if available, otherwise regular price).
     */
    public function getCurrentPriceAttribute(): float
    {
        return $this->discount_price && $this->discount_price > 0 
            ? $this->discount_price 
            : $this->unit_price;
    }

    /**
     * Get the discount amount for this order item.
     */
    public function getDiscountAmountAttribute(): float
    {
        if (!$this->discount_price || $this->discount_price <= 0) {
            return 0;
        }
        
        return ($this->unit_price - $this->discount_price) * $this->quantity;
    }
}
