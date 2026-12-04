<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $fillable = ['provider', 'name', 'enabled', 'adapter_available', 'regions', 'currencies', 'payment_methods', 'priority'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'adapter_available' => 'boolean',
            'regions' => 'array',
            'currencies' => 'array',
            'payment_methods' => 'array',
            'priority' => 'integer',
        ];
    }

    public function isOperational(): bool
    {
        return $this->enabled && $this->adapter_available;
    }
}
