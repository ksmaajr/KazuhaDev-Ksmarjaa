<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LicenseProduct extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['price' => 'integer', 'price_usd' => 'integer', 'discount_percent' => 'integer', 'discount_starts_at' => 'immutable_datetime', 'discount_ends_at' => 'immutable_datetime', 'days' => 'integer', 'duration_seconds' => 'integer', 'game_ids' => 'array', 'is_active' => 'boolean'];
    }

    public function isDiscountActive(?\Carbon\CarbonImmutable $at = null): bool
    {
        $at ??= now();
        if (! $this->discount_percent || $this->discount_percent <= 0 || $this->discount_percent >= 100) {
            return false;
        }
        if ($this->discount_starts_at && $this->discount_starts_at->gt($at)) {
            return false;
        }
        if ($this->discount_ends_at && $this->discount_ends_at->lt($at)) {
            return false;
        }

        return true;
    }
}
