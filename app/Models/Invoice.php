<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'invoice_number',
        'subscription_id',
        'customer_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'currency',
        'status',
        'issue_date',
        'due_date',
        'paid_date',
        'sent_date',
        'viewed_date',
        'payment_id',
        'metadata',
        'notes',
    ];

    protected $casts = [
        'issue_date' => 'datetime',
        'due_date' => 'datetime',
        'paid_date' => 'datetime',
        'sent_date' => 'datetime',
        'viewed_date' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    // Constants for invoice status
    const STATUS_DRAFT = 'draft';
    const STATUS_SENT = 'sent';
    const STATUS_VIEWED = 'viewed';
    const STATUS_PAID = 'paid';
    const STATUS_OVERDUE = 'overdue';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';

    // Relationships
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id', 'subscription_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id', 'invoice_id');
    }

    // Scopes
    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereNotIn('status', [self::STATUS_PAID, self::STATUS_CANCELLED]);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', Carbon::now())
                    ->whereNotIn('status', [self::STATUS_PAID, self::STATUS_CANCELLED]);
    }

    public function scopeForCustomer($query, string $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeForSubscription($query, string $subscriptionId)
    {
        return $query->where('subscription_id', $subscriptionId);
    }

    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeSent($query)
    {
        return $query->where('status', self::STATUS_SENT);
    }

    // Accessors for Flutter compatibility
    public function getStatusDisplayAttribute(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'مسودة',
            self::STATUS_SENT => 'مرسلة',
            self::STATUS_VIEWED => 'تم عرضها',
            self::STATUS_PAID => 'مدفوعة',
            self::STATUS_OVERDUE => 'متأخرة',
            self::STATUS_CANCELLED => 'ملغية',
            self::STATUS_REFUNDED => 'مستردة',
            default => $this->status,
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== self::STATUS_PAID && 
               Carbon::now()->isAfter($this->due_date);
    }

    public function getOverdueDaysAttribute(): int
    {
        if (!$this->is_overdue) {
            return 0;
        }
        return Carbon::now()->diffInDays($this->due_date);
    }

    public function getDaysUntilDueAttribute(): int
    {
        $now = Carbon::now();
        if ($now->isAfter($this->due_date)) {
            return 0;
        }
        return $this->due_date->diffInDays($now);
    }

    public function getTotalAmountDisplayAttribute(): string
    {
        return number_format($this->total_amount, 2) . ' ' . $this->currency;
    }

    public function getSubtotalDisplayAttribute(): string
    {
        return number_format($this->subtotal, 2) . ' ' . $this->currency;
    }

    public function getTaxAmountDisplayAttribute(): string
    {
        return number_format($this->tax_amount, 2) . ' ' . $this->currency;
    }

    public function getDiscountAmountDisplayAttribute(): string
    {
        return number_format($this->discount_amount, 2) . ' ' . $this->currency;
    }

    // Helper methods
    public function markAsSent(): void
    {
        $this->status = self::STATUS_SENT;
        $this->sent_date = Carbon::now();
        $this->save();
    }

    public function markAsViewed(): void
    {
        if ($this->status === self::STATUS_SENT) {
            $this->status = self::STATUS_VIEWED;
        }
        $this->viewed_date = Carbon::now();
        $this->save();
    }

    public function markAsPaid(string $paymentId = null): void
    {
        $this->status = self::STATUS_PAID;
        $this->paid_date = Carbon::now();
        if ($paymentId) {
            $this->payment_id = $paymentId;
        }
        $this->save();
    }

    public function markAsOverdue(): void
    {
        if (!in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED])) {
            $this->status = self::STATUS_OVERDUE;
            $this->save();
        }
    }

    public function cancel(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->save();
    }

    public function refund(): void
    {
        $this->status = self::STATUS_REFUNDED;
        $this->save();
    }

    public function addItem(string $description, int $quantity, float $unitPrice, float $discountAmount = 0): InvoiceItem
    {
        $totalAmount = ($quantity * $unitPrice) - $discountAmount;
        
        $item = InvoiceItem::create([
            'invoice_id' => $this->invoice_id,
            'item_id' => 'item_' . $this->invoice_id . '_' . time(),
            'description' => $description,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount,
        ]);

        $this->recalculateTotals();
        
        return $item;
    }

    public function recalculateTotals(): void
    {
        $subtotal = $this->items()->sum('total_amount');
        $discountAmount = $this->items()->sum('discount_amount');
        $taxAmount = $subtotal * 0.15; // 15% VAT
        $totalAmount = $subtotal + $taxAmount;

        $this->update([
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ]);
    }

    public function generateInvoiceNumber(): string
    {
        $year = Carbon::now()->year;
        $month = Carbon::now()->format('m');
        $sequence = str_pad($this->id, 4, '0', STR_PAD_LEFT);
        
        return "INV-{$year}{$month}-{$sequence}";
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isOverdue(): bool
    {
        return $this->is_overdue;
    }

    public function canBePaid(): bool
    {
        return !in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED]);
    }

    public function canBeCancelled(): bool
    {
        return !in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED]);
    }

    public function getPaymentStatusColor(): string
    {
        return match($this->status) {
            self::STATUS_PAID => 'green',
            self::STATUS_OVERDUE => 'red',
            self::STATUS_SENT, self::STATUS_VIEWED => 'yellow',
            self::STATUS_DRAFT => 'gray',
            self::STATUS_CANCELLED => 'gray',
            default => 'blue',
        };
    }

    public function getPaymentStatusIcon(): string
    {
        return match($this->status) {
            self::STATUS_PAID => '✅',
            self::STATUS_OVERDUE => '⚠️',
            self::STATUS_SENT => '📤',
            self::STATUS_VIEWED => '👁️',
            self::STATUS_DRAFT => '📝',
            self::STATUS_CANCELLED => '❌',
            default => '📄',
        };
    }
}