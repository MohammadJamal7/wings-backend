<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'item_id',
        'description',
        'quantity',
        'unit_price',
        'discount_amount',
        'total_amount',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // Relationships
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    // Accessors for Flutter compatibility
    public function getUnitPriceDisplayAttribute(): string
    {
        return number_format($this->unit_price, 2);
    }

    public function getDiscountAmountDisplayAttribute(): string
    {
        return number_format($this->discount_amount, 2);
    }

    public function getTotalAmountDisplayAttribute(): string
    {
        return number_format($this->total_amount, 2);
    }

    public function getDiscountPercentageAttribute(): float
    {
        $originalTotal = $this->quantity * $this->unit_price;
        if ($originalTotal == 0) {
            return 0;
        }
        return ($this->discount_amount / $originalTotal) * 100;
    }

    // Helper methods
    public function calculateTotal(): float
    {
        $originalTotal = $this->quantity * $this->unit_price;
        return $originalTotal - $this->discount_amount;
    }

    public function updateTotal(): void
    {
        $this->total_amount = $this->calculateTotal();
        $this->save();
    }
}






