<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value_percent' => 'integer', 'value_idr' => 'integer', 'value_usd' => 'integer', 'product_ids' => 'array', 'max_uses_total' => 'integer', 'min_purchase_idr' => 'integer', 'min_purchase_usd' => 'integer', 'max_discount_idr' => 'integer', 'max_discount_usd' => 'integer', 'stackable_with_product_discount' => 'boolean', 'is_active' => 'boolean', 'usage_count' => 'integer', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function isActiveAt(?\Carbon\CarbonImmutable $at = null): bool
    {
        $at ??= now();
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->gt($at)) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->lt($at)) {
            return false;
        }

        if ($this->max_uses_total !== null) {
            $active = $this->redemptions()->whereIn('status', ['reserved', 'used'])->count();
            if ($active >= $this->max_uses_total) {
                return false;
            }
        }

        return true;
    }
}
