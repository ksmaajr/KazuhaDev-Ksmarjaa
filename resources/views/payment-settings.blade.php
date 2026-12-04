<x-layout title="Payment Gateway" section="Payments">
<div class="page-heading"><div><span class="eyebrow">PAYMENTS / PROVIDER MANAGEMENT</span><h1>Payment Gateway</h1><p>Kelola provider, status integrasi, region, dan konfigurasi pembayaran dari satu tempat.</p></div><span class="subtle-chip">{{ $gateways->where('enabled', true)->count() }} ENABLED</span></div>
<div class="hint-box" role="status"><x-icon name="shield" size="18"/><span><strong>Gateway yang aktif saja yang boleh menerima pembayaran.</strong> Provider dengan adapter belum tersedia tidak dapat diaktifkan sampai integrasinya selesai.</span></div>
<div class="gateway-grid">
@foreach($gateways as $item)
<section class="panel gateway-card">
<div class="gateway-card-head"><div class="gateway-brand-mark"><x-icon name="{{ $item->provider === 'sumopod' ? 'wallet' : 'credit-card' }}" size="20"/></div><div class="gateway-title"><h2>{{ $item->name }}</h2><p>{{ strtoupper($item->provider) }} · {{ $item->adapter_available ? 'Adapter integrated' : 'Integration pending' }}</p></div><span class="subtle-chip">{{ $item->provider === 'paypal' ? (\App\Support\PaypalSettings::ready() ? 'ENABLED' : ($item->enabled ? 'SETUP REQUIRED' : 'DISABLED')) : ($item->enabled ? 'ENABLED' : 'DISABLED') }}</span></div>
<div class="gateway-meta"><div><span>Regions</span><strong>{{ implode(', ', $item->regions ?? []) ?: 'Not set' }}</strong></div><div><span>Currencies</span><strong>{{ implode(', ', $item->currencies ?? []) ?: 'Not set' }}</strong></div><div><span>Payment methods</span><strong>{{ implode(', ', $item->payment_methods ?? []) ?: 'Not set' }}</strong></div></div>
<div class="gateway-card-foot"><span class="field-help">{{ $item->adapter_available ? 'Credentials and environment can be configured.' : 'Provider catalog entry only. Payment processing is not integrated.' }}</span>@if($item->adapter_available)<a class="btn primary" href="{{ route('payments.gateway.configure', ['gateway' => $item->provider]) }}">Configure <x-icon name="arrow" size="15"/></a>@else<span class="subtle-chip">Coming soon</span>@endif</div>
</section>
@endforeach
</div>
</x-layout>
