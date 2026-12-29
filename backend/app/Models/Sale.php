<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'restaurant_id',
    'cashier_id',
    'invoice_number',
    'total',
    'discount',
    'grand_total',
    'payment_method',
    'payment_provider',
    'payment_reference',
    'gateway_transaction_id',
    'paid_amount',
    'change_amount',
    'status',
    'payment_status',
    'payment_expires_at',
    'paid_at',
    'stock_deducted_at',
    'estimated_mdr_fee',
    'payment_metadata',
    'note',
    'transaction_date',
])]
class Sale extends Model
{
    use BelongsToRestaurant, HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'discount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'status' => SaleStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'stock_deducted_at' => 'datetime',
            'estimated_mdr_fee' => 'decimal:2',
            'payment_metadata' => 'array',
            'transaction_date' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === SaleStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === SaleStatus::Paid;
    }

    public function isVoid(): bool
    {
        return $this->status === SaleStatus::Void;
    }

    public function isQrisExpired(): bool
    {
        if (! $this->isPending() || $this->payment_method !== PaymentMethod::Qris) {
            return false;
        }

        if ($this->payment_status === PaymentStatus::Expired) {
            return true;
        }

        return $this->payment_expires_at !== null && $this->payment_expires_at->isPast();
    }

    public function canConfirmManualQris(): bool
    {
        return $this->isPending()
            && $this->payment_method === PaymentMethod::Qris
            && $this->payment_provider === 'qris_local';
    }

    public function canSimulatePayment(): bool
    {
        return $this->isPending()
            && $this->payment_method === PaymentMethod::Qris
            && $this->payment_provider === 'midtrans'
            && ($this->payment_metadata['environment'] ?? null) === 'sandbox';
    }

    public function paymentProviderLabel(): string
    {
        return match ($this->payment_provider) {
            'cash' => 'Tunai Kasir',
            'qris_local' => 'QRIS Warung (Lokal)',
            'midtrans' => ($this->payment_metadata['environment'] ?? 'sandbox') === 'production'
                ? 'Midtrans Live'
                : 'Midtrans Sandbox',
            default => $this->payment_method->label(),
        };
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function cashTransaction(): HasOne
    {
        return $this->hasOne(CashTransaction::class);
    }
}
