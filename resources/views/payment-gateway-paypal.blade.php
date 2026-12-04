<x-layout title="Configure PayPal" section="Payments">
<div class="page-heading"><div><span class="eyebrow">PAYMENTS / PAYPAL</span><h1>Configure PayPal</h1><p>Atur kredensial Sandbox dan Live, wilayah, serta webhook PayPal.</p></div><a class="btn secondary" href="{{ route('payments.settings') }}"><x-icon name="arrow-left" size="15"/> All Gateways</a></div>
@if($paypalIssue)<div class="hint-box"><x-icon name="shield" size="18"/><span><strong>Configuration needs attention.</strong> {{ $paypalIssue }}</span></div>@else<div class="hint-box"><x-icon name="check" size="18"/><span><strong>Configuration ready.</strong> Kredensial dan kurs tersedia untuk environment yang dipilih. Jalankan test connection sebelum menerima pembayaran.</span></div>@endif
<form method="post" action="{{ route('payments.gateway.update', ['gateway'=>'paypal']) }}" class="payment-settings-form">@csrf @method('PUT')
<section class="panel settings-payment"><div class="panel-heading"><div><h2>General configuration</h2><p>Aktifkan PayPal setelah kredensial, webhook, kurs, dan test koneksi berhasil.</p></div><x-icon name="settings"/></div><div class="form-content">
<label class="switch-field"><input type="checkbox" name="enabled" value="1" @checked($gateway->enabled)><span>Enable PayPal</span></label>
<label for="paypal-regions">Supported regions</label><input id="paypal-regions" name="region_codes" value="{{ old('region_codes', implode(', ', $gateway->regions ?? [])) }}" required placeholder="GLOBAL or ID, US, PH"><p class="field-help">Gunakan GLOBAL untuk semua negara atau masukkan kode negara yang diizinkan.</p>
<label for="paypal-currency">Checkout currency</label><select id="paypal-currency" name="currency">@foreach($currencies as $currency)<option value="{{ $currency }}" @selected($currency===$paypalCurrency)>{{ $currency }}</option>@endforeach</select>
</div></section>
<div class="payment-environments">@foreach(['sandbox'=>'Sandbox / Test','production'=>'Live / Production'] as $environment=>$name)<section class="panel settings-payment"><div class="panel-heading"><div><span class="eyebrow">{{ strtoupper($environment) }}</span><h2>{{ $name }}</h2></div><span class="subtle-chip">{{ $configured[$environment]['client_id'] && $configured[$environment]['client_secret'] && $configured[$environment]['webhook_id'] ? ($configured[$environment]['connection_verified'] ? 'Connection verified' : 'Test connection required') : 'Credentials incomplete' }}</span></div><div class="form-content">
@foreach(['client_id'=>'REST API Client ID','client_secret'=>'REST API Secret','webhook_id'=>'Webhook ID'] as $field=>$label)<label for="paypal-{{ $environment }}-{{ $field }}">{{ $label }}</label><input id="paypal-{{ $environment }}-{{ $field }}" type="password" name="{{ $environment }}_{{ $field }}" maxlength="2048" autocomplete="new-password" placeholder="{{ $configured[$environment][$field] ? 'Encrypted value saved · leave blank to keep current' : 'Not configured' }}"><p class="field-help">{{ $configured[$environment][$field] ? 'Saved encrypted. Value is never displayed again.' : 'Isi dari PayPal Developer Dashboard.' }}</p>@endforeach
<label>Webhook URL</label><div class="endpoint-compact"><code>{{ route('payments.paypal.webhook',['mode'=>$environment]) }}</code><button type="button" class="icon-btn" data-copy="{{ route('payments.paypal.webhook',['mode'=>$environment]) }}" aria-label="Copy PayPal webhook URL"><x-icon name="copy" size="16"/></button></div><p class="field-help">Tambahkan URL ini pada REST app PayPal dan subscribe event CHECKOUT.ORDER.APPROVED, PAYMENT.CAPTURE.PENDING, dan PAYMENT.CAPTURE.COMPLETED. Simpan Webhook ID yang diberikan PayPal di atas.</p>
</div></section>@endforeach</div>
<div class="settings-save"><span class="muted">Secret kosong mempertahankan kredensial tersimpan.</span><button class="btn primary" type="submit">Save PayPal configuration <x-icon name="check" size="17"/></button></div>
</form>
<form method="post" action="{{ route('payments.paypal.test') }}" class="settings-save">
    @csrf
    <span class="muted">Uji kredensial yang sudah disimpan sebelum mengaktifkan mode terkait.</span>
    <button class="btn secondary" type="submit" name="mode" value="sandbox">Test Sandbox connection</button>
    <button class="btn secondary" type="submit" name="mode" value="production">Test Live connection</button>
</form>
</x-layout>
