<?php

namespace App\Models;

use App\Support\StorefrontPricing;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function paymentMethodLabel(): string
    {
        return match (strtolower((string) $this->payment_method)) {
            'paypal' => 'PayPal',
            'qris' => 'QRIS',
            'qris_instant' => 'QRIS Instant',
            'manual' => $this->status === 'paid' && $this->verified_by ? 'Manual' : 'Not selected',
            default => 'Not selected',
        };
    }

    /** @return array{usd: float, idr: int, rate: float}|null */
    public function internationalInvoiceAmounts(): ?array
    {
        $rate = (float) $this->checkout_usd_rate;
        if ($rate <= 0) {
            return null;
        }

        $usd = $this->gateway_currency === 'USD' && $this->gateway_amount !== null
            ? (float) $this->gateway_amount
            : (float) StorefrontPricing::wholeUsd($this->amount, $rate);

        return [
            'usd' => $usd,
            'idr' => (int) round($usd * $rate),
            'rate' => $rate,
        ];
    }

    protected function casts(): array
    {
        return ['amount' => 'integer', 'days' => 'integer', 'duration_seconds' => 'integer', 'game_ids' => 'array', 'game_snapshot' => 'array', 'gateway_expires_at' => 'immutable_datetime', 'gateway_fee' => 'integer', 'gateway_amount' => 'decimal:2', 'gateway_exchange_rate' => 'decimal:6', 'paid_at' => 'immutable_datetime', 'verified_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime'];
    }

    public function canBeDeleted(): bool
    {
        $hasGatewayPayment = $this->gateway_status !== null
            || $this->gateway_payment_id !== null
            || $this->gateway_payment_url !== null;

        return in_array($this->status, ['pending', 'cancelled'], true)
            && (! $hasGatewayPayment || $this->gateway_mode === 'sandbox')
            && $this->issued_license_id === null
            && $this->paid_at === null
            && $this->payment_reference === null;
    }

    public function canBeCancelled(): bool
    {
        return $this->status === 'pending'
            && $this->paid_at === null
            && $this->payment_reference === null
            && $this->issued_license_id === null;
    }

    public function scopeDeletable(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'cancelled'])
            ->where(function (Builder $gateway): void {
                $gateway->where(function (Builder $empty): void {
                    $empty->whereNull('gateway_status')->whereNull('gateway_payment_id')->whereNull('gateway_payment_url');
                })->orWhere('gateway_mode', 'sandbox');
            })
            ->whereNull('issued_license_id')->whereNull('paid_at')->whereNull('payment_reference')
            ->whereNotExists(fn (QueryBuilder $transactions) => $transactions->selectRaw('1')->from('financial_transactions')->whereColumn('financial_transactions.order_id', 'purchase_orders.id'));
    }

    public function issuedLicense(): BelongsTo
    {
        return $this->belongsTo(LicenseKey::class, 'issued_license_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(LicenseKey::class, 'owner_license_id')->withTrashed();
    }
}
