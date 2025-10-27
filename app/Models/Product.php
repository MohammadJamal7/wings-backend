<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'product_id',
        'name',
        'slug',
        'description',
        'short_description',
        'category_id',
        'price',
        'discount_price',
        'stock_quantity',
        'min_stock_level',
        'sku',
        'barcode',
        'weight',
        'dimensions',
        'images',
        'main_image',
        'features',
        'specifications',
        'brand',
        'model',
        'color',
        'size',
        'is_active',
        'is_featured',
        'is_digital',
        'requires_shipping',
        'shipping_cost',
        'sort_order',
        'rating',
        'review_count',
        'view_count',
        'sold_count',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'min_stock_level' => 'integer',
        'weight' => 'decimal:2',
        'dimensions' => 'array',
        'images' => 'array',
        'features' => 'array',
        'specifications' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_digital' => 'boolean',
        'requires_shipping' => 'boolean',
        'shipping_cost' => 'decimal:2',
        'sort_order' => 'integer',
        'rating' => 'decimal:2',
        'review_count' => 'integer',
        'view_count' => 'integer',
        'sold_count' => 'integer',
        'meta_keywords' => 'array',
    ];

    /**
     * Get the category that owns the product.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the cart items for the product.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Get the order items for the product.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Scope a query to only include active products.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include featured products.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to only include products in stock.
     */
    public function scopeInStock($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }

    /**
     * Scope a query to only include products with discount.
     */
    public function scopeOnSale($query)
    {
        return $query->whereNotNull('discount_price')
                    ->where('discount_price', '>', 0)
                    ->where('discount_price', '<', \DB::raw('price'));
    }

    /**
     * Scope a query to search products by name or description.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('sku', 'like', "%{$search}%");
        });
    }

    /**
     * Get the current selling price (discount price if available, otherwise regular price).
     */
    public function getCurrentPriceAttribute(): float
    {
        return $this->discount_price && $this->discount_price > 0 
            ? $this->discount_price 
            : $this->price;
    }

    /**
     * Get the discount percentage.
     */
    public function getDiscountPercentageAttribute(): float
    {
        if (!$this->discount_price || $this->discount_price <= 0) {
            return 0;
        }
        
        return round((($this->price - $this->discount_price) / $this->price) * 100, 2);
    }

    /**
     * Check if the product is in stock.
     */
    public function getIsInStockAttribute(): bool
    {
        return $this->stock_quantity > 0;
    }

    /**
     * Check if the product is low in stock.
     */
    public function getIsLowStockAttribute(): bool
    {
        return $this->stock_quantity <= $this->min_stock_level;
    }

    /**
     * Check if the product is on sale.
     */
    public function getIsOnSaleAttribute(): bool
    {
        return $this->discount_price && $this->discount_price > 0 && $this->discount_price < $this->price;
    }

    /**
     * Get the main image URL or default image.
     */
    public function getMainImageUrlAttribute(): string
    {
        return $this->main_image ?: 'assets/images/products/default.jpg';
    }

    /**
     * Get all image URLs.
     */
    public function getImageUrlsAttribute(): array
    {
        $images = $this->images ?? [];
        if ($this->main_image && !in_array($this->main_image, $images)) {
            array_unshift($images, $this->main_image);
        }
        return $images;
    }

    /**
     * Increment view count.
     */
    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    /**
     * Decrement stock quantity.
     */
    public function decrementStock(int $quantity = 1): bool
    {
        if ($this->stock_quantity >= $quantity) {
            $this->decrement('stock_quantity', $quantity);
            return true;
        }
        return false;
    }

    /**
     * Increment sold count.
     */
    public function incrementSoldCount(int $quantity = 1): void
    {
        $this->increment('sold_count', $quantity);
    }
}
