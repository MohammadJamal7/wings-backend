<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'subscription_id',
        'payer_id',
        'payer_name',
        'type',
        'method',
        'status',
        'amount',
        'discount_amount',
        'tax_amount',
        'final_amount',
        'currency',
        'payment_date',
        'due_date',
        'processed_at',
        'transaction_id',
        'reference_number',
        'receipt_number',
        'metadata',
        'notes',
        'invoice_id',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'due_date' => 'datetime',
        'processed_at' => 'datetime',
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    // Constants for payment types
    const TYPE_SUBSCRIPTION = 'subscription';
    const TYPE_RACE_FEE = 'race_fee';
    const TYPE_LATE_FEE = 'late_fee';
    const TYPE_PENALTY = 'penalty';
    const TYPE_REFUND = 'refund';
    const TYPE_DISCOUNT = 'discount';

    // Constants for payment methods
    const METHOD_CASH = 'cash';
    const METHOD_BANK_TRANSFER = 'bank_transfer';
    const METHOD_CREDIT_CARD = 'credit_card';
    const METHOD_DEBIT_CARD = 'debit_card';
    const METHOD_STC_PAY = 'stc_pay';
    const METHOD_APPLE_PAY = 'apple_pay';
    const METHOD_GOOGLE_PAY = 'google_pay';
    const METHOD_PAYPAL = 'paypal';
    const METHOD_CHECK = 'check';

    // Constants for payment status
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';
    const STATUS_PARTIALLY_PAID = 'partially_paid';

    // Relationships
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id', 'subscription_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Payment::class, 'transaction_id', 'transaction_id')
                    ->where('type', self::TYPE_REFUND);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', Carbon::now())
                    ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function scopeForSubscription($query, string $subscriptionId)
    {
        return $query->where('subscription_id', $subscriptionId);
    }

    public function scopeForPayer($query, string $payerId)
    {
        return $query->where('payer_id', $payerId);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByMethod($query, string $method)
    {
        return $query->where('method', $method);
    }

    // Accessors for Flutter compatibility
    public function getTypeDisplayAttribute(): string
    {
        return match($this->type) {
            self::TYPE_SUBSCRIPTION => 'اشتراك',
            self::TYPE_RACE_FEE => 'رسوم سباق',
            self::TYPE_LATE_FEE => 'رسوم تأخير',
            self::TYPE_PENALTY => 'غرامة',
            self::TYPE_REFUND => 'استرداد',
            self::TYPE_DISCOUNT => 'خصم',
            default => $this->type,
        };
    }

    public function getMethodDisplayAttribute(): string
    {
        return match($this->method) {
            self::METHOD_CASH => 'نقدي',
            self::METHOD_BANK_TRANSFER => 'تحويل بنكي',
            self::METHOD_CREDIT_CARD => 'بطاقة ائتمان',
            self::METHOD_DEBIT_CARD => 'بطاقة خصم',
            self::METHOD_STC_PAY => 'STC Pay',
            self::METHOD_APPLE_PAY => 'Apple Pay',
            self::METHOD_GOOGLE_PAY => 'Google Pay',
            self::METHOD_PAYPAL => 'PayPal',
            self::METHOD_CHECK => 'شيك',
            default => $this->method,
        };
    }

    public function getStatusDisplayAttribute(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'معلق',
            self::STATUS_PROCESSING => 'قيد المعالجة',
            self::STATUS_COMPLETED => 'مكتمل',
            self::STATUS_FAILED => 'فاشل',
            self::STATUS_CANCELLED => 'ملغي',
            self::STATUS_REFUNDED => 'مسترد',
            self::STATUS_PARTIALLY_PAID => 'مدفوع جزئياً',
            default => $this->status,
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        if ($this->due_date === null || $this->status === self::STATUS_COMPLETED) {
            return false;
        }
        return Carbon::now()->isAfter($this->due_date);
    }

    public function getOverdueDaysAttribute(): int
    {
        if (!$this->is_overdue) {
            return 0;
        }
        return Carbon::now()->diffInDays($this->due_date);
    }

    public function getDiscountPercentageAttribute(): float
    {
        if ($this->amount == 0) {
            return 0;
        }
        return ($this->discount_amount / $this->amount) * 100;
    }

    public function getAmountDisplayAttribute(): string
    {
        return number_format($this->final_amount, 2) . ' ' . $this->currency;
    }

    // Helper methods
    public function markAsCompleted(): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->processed_at = Carbon::now();
        $this->save();
    }

    public function markAsFailed(): void
    {
        $this->status = self::STATUS_FAILED;
        $this->processed_at = Carbon::now();
        $this->save();
    }

    public function markAsCancelled(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->processed_at = Carbon::now();
        $this->save();
    }

    public function refund(float $amount = null, string $reason = null): Payment
    {
        $refundAmount = $amount ?? $this->final_amount;
        
        $refund = self::create([
            'payment_id' => 'refund_' . $this->payment_id . '_' . time(),
            'subscription_id' => $this->subscription_id,
            'payer_id' => $this->payer_id,
            'payer_name' => $this->payer_name,
            'type' => self::TYPE_REFUND,
            'method' => $this->method,
            'status' => self::STATUS_COMPLETED,
            'amount' => $refundAmount,
            'final_amount' => $refundAmount,
            'currency' => $this->currency,
            'payment_date' => Carbon::now(),
            'transaction_id' => $this->transaction_id,
            'notes' => $reason,
            'metadata' => [
                'original_payment_id' => $this->payment_id,
                'refund_reason' => $reason,
            ],
        ]);

        $this->status = self::STATUS_REFUNDED;
        $this->save();

        return $refund;
    }

    public function isRefundable(): bool
    {
        return $this->status === self::STATUS_COMPLETED && 
               $this->refunds()->count() === 0 &&
               $this->payment_date->isAfter(Carbon::now()->subDays(30));
    }

    public function getTotalRefundedAmount(): float
    {
        return $this->refunds()->sum('final_amount');
    }

    public function getRemainingRefundableAmount(): float
    {
        return $this->final_amount - $this->getTotalRefundedAmount();
    }

    public function isElectronicPayment(): bool
    {
        return in_array($this->method, [
            self::METHOD_CREDIT_CARD,
            self::METHOD_DEBIT_CARD,
            self::METHOD_STC_PAY,
            self::METHOD_APPLE_PAY,
            self::METHOD_GOOGLE_PAY,
            self::METHOD_PAYPAL,
        ]);
    }

    public function isCashPayment(): bool
    {
        return $this->method === self::METHOD_CASH;
    }

    public function isBankTransfer(): bool
    {
        return $this->method === self::METHOD_BANK_TRANSFER;
    }

    public function getPaymentMethodIcon(): string
    {
        return match($this->method) {
            self::METHOD_CASH => '💵',
            self::METHOD_BANK_TRANSFER => '🏦',
            self::METHOD_CREDIT_CARD => '💳',
            self::METHOD_DEBIT_CARD => '💳',
            self::METHOD_STC_PAY => '📱',
            self::METHOD_APPLE_PAY => '🍎',
            self::METHOD_GOOGLE_PAY => '📱',
            self::METHOD_PAYPAL => '💙',
            self::METHOD_CHECK => '📄',
            default => '💰',
        };
    }
}