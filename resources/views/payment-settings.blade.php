<x-layout title="Payment Gateway" section="Payments">
<div class="page-heading"><div><span class="eyebrow">PAYMENTS / PROVIDER MANAGEMENT</span><h1>Payment Gateway</h1><p>Kelola provider, status integrasi, region, dan konfigurasi pembayaran dari satu tempat.</p></div><span class="subtle-chip">{{ $gateways->where('enabled', true)->count() }} ENABLED</span></div>
<div class="hint-box" role="status"><x-icon name="shield" size="18"/><span><strong>Gateway yang aktif saja yang boleh menerima pembayaran.</strong> Provider dengan adapter belum tersedia tidak dapat diaktifkan sampai integrasinya selesai.</span></div>
@php($sharedMode = $sumopodMode === $paypalMode ? $sumopodMode : null)
<div class="payment-overview">
    <section class="panel payment-overview-card" aria-labelledby="payment-environment-title">
        <header class="payment-overview-heading">
            <span class="gateway-brand-mark" aria-hidden="true"><x-icon name="settings" size="18"/></span>
            <div>
                <h2 id="payment-environment-title">Mode pembayaran</h2>
                <p>Berlaku untuk pembayaran baru di semua gateway terintegrasi.</p>
            </div>
        </header>
        <form method="post" action="{{ route('payments.settings.mode') }}" class="payment-mode-form">
            @csrf
            @method('PUT')
            <div class="payment-mode-field">
                <label for="payment-environment">Environment</label>
                <select id="payment-environment" name="mode" required @if(!$sharedMode) aria-describedby="payment-mode-current" @endif>
                    @if(!$sharedMode)
                        <option value="" @selected(!old('mode')) disabled>Pilih mode untuk semua gateway</option>
                    @endif
                    <option value="sandbox" @selected(old('mode', $sharedMode) === 'sandbox')>Sandbox / Test</option>
                    <option value="production" @selected(old('mode', $sharedMode) === 'production')>Production / Live</option>
                </select>
            </div>
            <button class="btn primary" type="submit"><x-icon name="check" size="16"/> Simpan mode</button>
            @if(!$sharedMode)
                <p id="payment-mode-current" class="payment-overview-note">Mode saat ini: SumoPod {{ ucfirst($sumopodMode) }} · PayPal {{ ucfirst($paypalMode) }}.</p>
            @endif
        </form>
    </section>
    <section class="panel payment-overview-card" aria-labelledby="payment-rates-title">
        <header class="payment-overview-heading">
            <span class="gateway-brand-mark" aria-hidden="true"><x-icon name="wallet" size="18"/></span>
            <div>
                <h2 id="payment-rates-title">Kurs otomatis</h2>
                <p>Frankfurter · diperiksa setiap jam</p>
            </div>
        </header>
        @if($usdQuote)
            <dl class="payment-rate-grid">
                <div>
                    <dt>$1 setara</dt>
                    <dd>Rp {{ number_format($usdQuote['rate'], 2, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Rp100.000 setara</dt>
                    <dd>{{ '$'.number_format(100000 / $usdQuote['rate'], 2) }}</dd>
                </div>
            </dl>
            <p class="payment-overview-note payment-rate-note">
                <span>Kurs <time datetime="{{ $usdQuote['date'] }}">{{ \Carbon\CarbonImmutable::parse($usdQuote['date'])->locale('id')->translatedFormat('d M Y') }}</time></span>
                <span>Kurs dikunci saat invoice dibuat.</span>
            </p>
        @else
            <p class="payment-overview-note" role="status">Kurs referensi USD–IDR belum tersedia.</p>
        @endif
    </section>
</div>
<div class="gateway-grid payment-provider-grid">
@foreach($gateways as $item)
<section class="panel gateway-card">
<div class="gateway-card-head"><div class="gateway-brand-mark"><x-icon name="{{ $item->provider === 'sumopod' ? 'wallet' : 'credit-card' }}" size="20"/></div><div class="gateway-title"><h2>{{ $item->name }}</h2><p>{{ strtoupper($item->provider) }} · {{ $item->adapter_available ? 'Adapter integrated' : 'Integration pending' }}</p></div><span class="subtle-chip">{{ $item->provider === 'paypal' ? (\App\Support\PaypalSettings::ready() ? 'ENABLED' : ($item->enabled ? 'SETUP REQUIRED' : 'DISABLED')) : ($item->enabled ? 'ENABLED' : 'DISABLED') }}</span></div>
<div class="gateway-meta"><div><span>Regions</span><strong>{{ implode(', ', $item->regions ?? []) ?: 'Not set' }}</strong></div><div><span>Currencies</span><strong>{{ implode(', ', $item->currencies ?? []) ?: 'Not set' }}</strong></div><div><span>Payment methods</span><strong>{{ implode(', ', $item->payment_methods ?? []) ?: 'Not set' }}</strong></div></div>
<div class="gateway-card-foot"><span class="field-help">{{ $item->adapter_available ? 'Credentials and webhook can be configured.' : 'Provider catalog entry only. Payment processing is not integrated.' }}</span>@if($item->adapter_available)<a class="btn primary" href="{{ route('payments.gateway.configure', ['gateway' => $item->provider]) }}">Configure <x-icon name="arrow" size="15"/></a>@else<span class="subtle-chip">Coming soon</span>@endif</div>
</section>
@endforeach
</div>
<style>
.payment-overview {
    display: grid;
    gap: 16px;
    margin-top: 16px;
}
.payment-overview-card {
    min-width: 0;
    display: grid;
    align-content: start;
    gap: 16px;
    padding: clamp(16px, 2vw, 24px);
}
.payment-overview-heading {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.payment-overview-heading .gateway-brand-mark {
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
}
.payment-overview-heading h2 {
    font-size: 16px;
    line-height: 1.3;
}
.payment-overview-heading p,
.payment-overview-note {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.55;
}
.payment-overview-heading p {
    margin-top: 3px;
}
.payment-mode-form {
    display: grid;
    gap: 10px;
    grid-template-columns: minmax(0, 1fr);
    align-items: end;
}
.payment-mode-form label {
    margin: 0 0 6px;
    color: var(--text);
    font-size: 13px;
}
.payment-mode-form select,
.payment-mode-form .btn {
    min-height: 44px;
}
.payment-mode-form .btn {
    justify-content: center;
    width: 100%;
}
.payment-mode-form .payment-overview-note {
    grid-column: 1 / -1;
}
.payment-rate-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    margin: 0;
}
.payment-rate-grid > div {
    min-width: 0;
    padding: 10px 12px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: var(--field);
}
.payment-rate-grid dt {
    color: var(--muted);
    font-size: 12px;
}
.payment-rate-grid dd {
    margin: 3px 0 0;
    font-size: clamp(14px, 1.35vw, 18px);
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.payment-rate-note {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 4px 12px;
}
.payment-provider-grid {
    margin-top: 16px;
}
.payment-provider-grid .gateway-card,
.payment-provider-grid .gateway-title,
.payment-provider-grid .gateway-meta > div {
    min-width: 0;
    overflow-wrap: anywhere;
}
.payment-provider-grid .gateway-card-head {
    flex-wrap: wrap;
}
@media (min-width: 520px) {
    .payment-mode-form {
        grid-template-columns: minmax(0, 1fr) auto;
    }
}
@media (min-width: 1024px) {
    .payment-overview {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 480px) {
    .payment-provider-grid .gateway-card-foot .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>
</x-layout>
