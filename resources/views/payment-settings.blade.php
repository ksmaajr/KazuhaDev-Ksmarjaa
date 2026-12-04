<x-layout title="Payment Gateway" section="Payments">
<div class="page-heading"><div><span class="eyebrow">PAYMENTS / PROVIDER MANAGEMENT</span><h1>Payment Gateway</h1><p>Kelola provider, status integrasi, region, dan konfigurasi pembayaran dari satu tempat.</p></div><span class="subtle-chip">{{ $gateways->where('enabled', true)->count() }} ENABLED</span></div>
<div class="hint-box" role="status"><x-icon name="shield" size="18"/><span><strong>Gateway yang aktif saja yang boleh menerima pembayaran.</strong> Provider dengan adapter belum tersedia tidak dapat diaktifkan sampai integrasinya selesai.</span></div>
<section class="panel settings-payment">
    <div class="panel-heading"><div><h2>Payment environment</h2><p>Mode ini berlaku untuk gateway yang terintegrasi dan pembayaran baru.</p></div><x-icon name="settings"/></div>
    <form method="post" action="{{ route('payments.settings.mode') }}" class="form-content">
        @csrf
        @method('PUT')
        <label for="payment-environment">Environment</label>
        <select id="payment-environment" name="mode" required>
            @if($sumopodMode !== $paypalMode)
                <option value="" @selected(!old('mode')) disabled>Pilih mode untuk semua gateway</option>
            @endif
            <option value="sandbox" @selected(old('mode', $sumopodMode === $paypalMode ? $sumopodMode : null) === 'sandbox')>Sandbox / Test</option>
            <option value="production" @selected(old('mode', $sumopodMode === $paypalMode ? $sumopodMode : null) === 'production')>Production / Live</option>
        </select>
        @if($sumopodMode !== $paypalMode)
            <p class="field-help">Mode saat ini berbeda. SumoPod: {{ ucfirst($sumopodMode) }}. PayPal: {{ ucfirst($paypalMode) }}.</p>
        @endif
        <button class="btn primary" type="submit">Save environment</button>
    </form>
</section>
<section class="panel settings-payment">
    <div class="panel-heading"><div><h2>Kurs otomatis</h2><p>Kurs referensi dari Frankfurter, diperiksa setiap jam.</p></div><x-icon name="wallet"/></div>
    <div class="form-content">
        @if($usdQuote)
            <div class="gateway-meta">
                <div><span>USD ke IDR</span><strong>$1 = Rp {{ number_format($usdQuote['rate'], 2, ',', '.') }}</strong></div>
                <div><span>IDR ke USD</span><strong>Rp 1 = {{ '$'.number_format(1 / $usdQuote['rate'], 8) }}</strong></div>
                <div><span>Tanggal kurs</span><strong>{{ $usdQuote['date'] }}</strong></div>
            </div>
            <p class="field-help">Invoice menyimpan kurs saat dibuat. Penyedia pembayaran dapat menerapkan kurs tersendiri saat mengonversi saldo.</p>
        @else
            <p role="status">Kurs referensi USD–IDR belum tersedia.</p>
        @endif
    </div>
</section>
<div class="gateway-grid">
@foreach($gateways as $item)
<section class="panel gateway-card">
<div class="gateway-card-head"><div class="gateway-brand-mark"><x-icon name="{{ $item->provider === 'sumopod' ? 'wallet' : 'credit-card' }}" size="20"/></div><div class="gateway-title"><h2>{{ $item->name }}</h2><p>{{ strtoupper($item->provider) }} · {{ $item->adapter_available ? 'Adapter integrated' : 'Integration pending' }}</p></div><span class="subtle-chip">{{ $item->provider === 'paypal' ? (\App\Support\PaypalSettings::ready() ? 'ENABLED' : ($item->enabled ? 'SETUP REQUIRED' : 'DISABLED')) : ($item->enabled ? 'ENABLED' : 'DISABLED') }}</span></div>
<div class="gateway-meta"><div><span>Regions</span><strong>{{ implode(', ', $item->regions ?? []) ?: 'Not set' }}</strong></div><div><span>Currencies</span><strong>{{ implode(', ', $item->currencies ?? []) ?: 'Not set' }}</strong></div><div><span>Payment methods</span><strong>{{ implode(', ', $item->payment_methods ?? []) ?: 'Not set' }}</strong></div></div>
<div class="gateway-card-foot"><span class="field-help">{{ $item->adapter_available ? 'Credentials and webhook can be configured.' : 'Provider catalog entry only. Payment processing is not integrated.' }}</span>@if($item->adapter_available)<a class="btn primary" href="{{ route('payments.gateway.configure', ['gateway' => $item->provider]) }}">Configure <x-icon name="arrow" size="15"/></a>@else<span class="subtle-chip">Coming soon</span>@endif</div>
</section>
@endforeach
</div>
</x-layout>
