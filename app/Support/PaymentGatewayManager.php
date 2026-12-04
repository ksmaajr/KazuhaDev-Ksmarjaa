<?php

namespace App\Support;

use App\Models\PaymentGateway;
use Illuminate\Support\Collection;

class PaymentGatewayManager
{
    public function all(): Collection
    {
        return PaymentGateway::query()->orderBy('priority')->orderBy('name')->get();
    }

    public function find(string $provider): ?PaymentGateway
    {
        return PaymentGateway::query()->where('provider', $provider)->first();
    }

    public function enabledForRegion(string $region): Collection
    {
        return PaymentGateway::query()
            ->where('enabled', true)
            ->where('adapter_available', true)
            ->whereJsonContains('regions', strtoupper($region))
            ->orderBy('priority')
            ->get();
    }

    public function canProcess(string $provider, string $region): bool
    {
        $gateway = $this->find($provider);

        return $gateway !== null
            && $gateway->isOperational()
            && in_array(strtoupper($region), $gateway->regions ?? [], true);
    }
}
