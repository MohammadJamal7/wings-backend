<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'quantity',
        'price',
        'discount_price',
        'selected_options',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'selected_options' => 'array',
    ];

    /**
     * Get the user that owns the cart item.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product that owns the cart item.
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
            : $this->price;
    }

    /**
     * Get the total price for this cart item.
     */
    public function getTotalPriceAttribute(): float
    {
        return $this->current_price * $this->quantity;
    }

    /**
     * Get the discount amount for this cart item.
     */
    public function getDiscountAmountAttribute(): float
    {
        if (!$this->discount_price || $this->discount_price <= 0) {
            return 0;
        }
        
        return ($this->price - $this->discount_price) * $this->quantity;
    }

    /**
     * Check if the product is still available.
     */
    public function getIsProductAvailableAttribute(): bool
    {
        return $this->product && $this->product->is_active && $this->product->stock_quantity >= $this->quantity;
    }

    /**
     * Update quantity and recalculate price.
     */
    public function updateQuantity(int $quantity): bool
    {
        if ($quantity <= 0) {
            return $this->delete();
        }

        if (!$this->is_product_available) {
            return false;
        }

        $this->quantity = $quantity;
        return $this->save();
    }

    /**
     * Refresh price from product.
     */
    public function refreshPrice(): void
    {
        if ($this->product) {
            $this->price = $this->product->price;
            $this->discount_price = $this->product->discount_price;
            $this->save();
        }
    }
}
