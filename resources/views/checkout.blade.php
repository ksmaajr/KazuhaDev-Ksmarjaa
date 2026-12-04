<x-public-layout title="Checkout" ctx="checkout">
@php
    $isPaid = $order->status === 'paid';
    $isCancelled = $order->status === 'cancelled';
    $awaitingGateway = in_array($order->gateway_status, ['creating','uncertain','pending']);
    $confirming = ! $isPaid && ! $isCancelled && $order->status === 'pending' && $awaitingGateway;
    $selecting = ! $isPaid && ! $isCancelled && $order->status === 'pending' && ! $order->gateway_status && $gatewayReady;
    $notReady = ! $isPaid && ! $isCancelled && $order->status === 'pending' && ! $order->gateway_status && ! $gatewayReady;
    $invoiceState = $isPaid ? 'success' : ($isCancelled ? 'cancelled' : ($confirming ? 'processing' : 'pending'));
    $renew = $order->purpose === 'renewal';
    $statusKey = $isPaid ? 'ok' : ($isCancelled ? 'no' : ($confirming ? 'wait' : 'pend'));
    $amountEn = $isPaid ? ($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified') : ($isCancelled ? 'Order cancelled' : 'Not paid yet');
    $amountId = $isPaid ? ($order->gateway_mode==='sandbox'?'Terkonfirmasi · simulasi':'Lunas · terverifikasi') : ($isCancelled ? 'Pesanan dibatalkan' : 'Belum dibayar');
    $fmt = fn ($v) => \App\Support\Money::format((int) $v, $order->currency ?: 'IDR');
    $base = $order->base_amount ?? $order->amount;
    $prodDisc = (int) $order->product_discount_amount;
    $couponDisc = (int) ($order->coupon_discount_amount ?? 0);
    $hasProdDisc = $prodDisc > 0;
    $hasCoupon = !empty($order->coupon_code);
    $editablePrice = $order->status === 'pending' && ! $order->gateway_status && ! $order->gateway_payment_id && ! $order->gateway_payment_url;
@endphp
<div class="cko" data-invoice-state="{{ $invoiceState }}" data-payment-watch="{{ route('checkout.status',$order) }}" data-order-status="{{ $order->status }}" data-gateway-status="{{ $order->gateway_status }}">

    <nav class="ck-nav" aria-label="Secondary navigation">
        @if($renew)
        <a class="ck-back" href="{{ route('member.renew') }}"><x-icon name="arrow" size="15"/><span class="i18n" data-en="Renewal options" data-id="Pilihan perpanjangan">Renewal options</span></a>
        @endif
    </nav>

    <ol class="ck-steps" aria-label="Payment steps">
        <li class="ck-step is-done"><span class="ck-count"><x-icon name="check" size="12"/></span><span class="ck-step-txt i18n" data-en="Invoice created" data-id="Invoice dibuat">Invoice created</span></li>
        <li class="ck-step {{ $isPaid?'is-done':($isCancelled?'':'is-current') }}"><span class="ck-count">@if($isPaid)<x-icon name="check" size="12"/>@else 2 @endif</span><span class="ck-step-txt i18n" data-en="Payment" data-id="Pembayaran">Payment</span></li>
        <li class="ck-step {{ $isPaid?'is-done':'' }}"><span class="ck-count">@if($isPaid)<x-icon name="check" size="12"/>@else 3 @endif</span><span class="ck-step-txt i18n" data-en="{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}" data-id="{{ $order->gateway_mode==='sandbox'?'Hasil simulasi':'Akses lisensi' }}">{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}</span></li>
    </ol>

    @if($confirming)
    <section class="ck-status ck-status--wait" role="status">
        <span class="ck-status-icon" aria-hidden="true"><x-icon name="shield" size="22"/></span>
        <div class="ck-status-body">
            <h1 class="ck-status-title"><span class="i18n" data-en="{{ in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Waiting for gateway confirmation' }}" data-id="{{ in_array($order->gateway_status,['uncertain','creating'])?'Memastikan pembayaran Anda.':'Menunggu konfirmasi gateway' }}">{{ in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Waiting for gateway confirmation' }}</span></h1>
            <p class="ck-status-desc"><x-icon name="info" size="14"/><span class="i18n" data-en="Your order is saved. Gateway is confirming your payment — do not pay again before the status is confirmed. Payment is verified on the server and refreshes automatically." data-id="Pesanan Anda tersimpan. Gateway sedang mengonfirmasi pembayaran — jangan membayar ulang sebelum status dikonfirmasi. Pembayaran diverifikasi di server dan diperbarui otomatis.">Your order is saved. Gateway is confirming your payment — do not pay again before the status is confirmed. Payment is verified on the server and refreshes automatically.</span></p>
            <div class="ck-status-actions">
                <button type="button" class="ck-btn ck-btn-ghost" data-payment-refresh><x-icon name="reset" size="14"/> <span class="i18n" data-en="Check now" data-id="Periksa sekarang">Check now</span></button>
                <span class="ck-poll" data-payment-poll-label><span class="ck-poll-dot" aria-hidden="true"></span><span class="i18n" data-en="Auto-refreshes while the gateway confirms" data-id="Diperbarui otomatis selama gateway mengonfirmasi">Auto-refreshes while the gateway confirms</span></span>
            </div>
            @if($order->gateway_payment_url)
            <a class="ck-btn ck-btn-primary" href="{{ $order->gateway_payment_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="wallet" size="16"/> <span class="i18n" data-en="Continue QRIS payment" data-id="Lanjutkan pembayaran QRIS">Continue QRIS payment</span> <x-icon name="arrow" size="17"/></a>
            @endif
        </div>
    </section>
    @elseif($isPaid)
    <div class="ck-intro">
        <h1 class="ck-title"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi demo diperpanjang.':'Simulasi berhasil.'):($renew?'Akses Anda diperpanjang.':'Pembayaran berhasil.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}</span></h1>
        <p class="ck-subtitle"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi ditambahkan pada key demo yang sama. Tidak ada pendapatan riil.':'Transaksi demo terverifikasi. Key demo hanya untuk pengujian portal member; tidak ada pendapatan riil.'):($renew?'Durasi ditambahkan pada key yang sama. HWID dan akses game tetap.':'Key baru Anda siap digunakan. Masa berlaku dimulai saat aktivasi pertama.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}</span></p>
    </div>
    @elseif($isCancelled)
    <div class="ck-intro">
        <h1 class="ck-title"><span class="i18n" data-en="Order cancelled." data-id="Pesanan dibatalkan.">Order cancelled.</span></h1>
        <p class="ck-subtitle">{{ $order->cancellation_reason ?: '' }}</p>
    </div>
    @else
    <div class="ck-intro">
        @if($notReady)
        <h1 class="ck-title"><span class="i18n" data-en="Payment is not ready" data-id="Pembayaran belum siap">Payment is not ready</span></h1>
        <p class="ck-subtitle"><span class="i18n" data-en="Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method." data-id="Pesanan Anda tersimpan; hubungi admin dan sertakan nomor pesanan. Setelah konfigurasi lengkap, muat ulang halaman ini untuk memilih metode pembayaran.">Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method.</span></p>
        @elseif(in_array($order->gateway_status,['failed','expired']))
        <h1 class="ck-title"><span class="i18n" data-en="Payment incomplete." data-id="Pembayaran belum selesai.">Payment incomplete.</span></h1>
        <p class="ck-subtitle"><span class="i18n" data-en="Gateway status: {{ $order->gateway_status }}. Contact admin with your order number if you need help." data-id="Status gateway: {{ $order->gateway_status }}. Hubungi admin dengan nomor pesanan jika memerlukan bantuan.">Gateway status: {{ $order->gateway_status }}. Contact admin with your order number if you need help.</span></p>
        @else
        <h1 class="ck-title"><span class="i18n" data-en="Complete your payment." data-id="Selesaikan pembayaran.">Complete your payment.</span></h1>
        <p class="ck-subtitle"><span class="i18n" data-en="Choose a payment method. Status refreshes automatically after the gateway confirms." data-id="Pilih metode pembayaran. Status diperbarui otomatis setelah gateway mengonfirmasi.">Choose a payment method. Status refreshes automatically after the gateway confirms.</span></p>
        @endif
    </div>
    @endif

    <section class="ck-summary" aria-label="Order summary">
        <div class="ck-summary-main">
            <div class="ck-pkg">
                <h2 class="ck-name">{{ $order->product_name }}</h2>
                <p class="ck-meta">
                    <span class="i18n" data-en="Duration: {{ $order->is_lifetime ? 'Lifetime' : \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'en') }}" data-id="Durasi: {{ $order->is_lifetime ? 'Lifetime' : \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'id') }}">Duration: {{ $order->is_lifetime ? 'Lifetime' : \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'en') }}</span>
                    <span class="ck-meta-sep" aria-hidden="true">·</span>
                    <span class="i18n" data-en="{{ $renew?'Renewal':'New key purchase' }}" data-id="{{ $renew?'Perpanjangan':'Pembelian key baru' }}">{{ $renew?'Renewal':'New key purchase' }}</span>
                    @if(!empty($order->game_snapshot))
                    <span class="ck-meta-sep" aria-hidden="true">·</span>
                    <span class="ck-games">@foreach($order->game_snapshot as $game)<span>{{ $game['name'] ?? $game['code'] ?? 'Game' }}</span>@endforeach</span>
                    @endif
                </p>
                @if($order->target_key_hint)
                <p class="ck-target"><span class="i18n" data-en="Target key" data-id="Key tujuan">Target key</span> <code>{{ $order->target_key_hint }}</code></p>
                @endif
                <p class="ck-activation i18n" data-en="{{ $renew?'Validity extends after verified payment.':'The license activates on first activation.' }}" data-id="{{ $renew?'Masa berlaku diperpanjang setelah pembayaran terverifikasi.':'Lisensi aktif sejak aktivasi pertama.' }}">{{ $renew?'Validity extends after verified payment.':'The license activates on first activation.' }}</p>
            </div>
            <div class="ck-total">
                <span class="ck-total-label i18n" data-en="Total" data-id="Total">Total</span>
                <strong class="ck-amount">{{ $fmt($order->amount) }}</strong>
                <span class="ck-badge ck-badge-{{ $statusKey }}">
                    <i aria-hidden="true"></i>
                    <span class="i18n" data-en="{{ $amountEn }}" data-id="{{ $amountId }}">{{ $amountEn }}</span>
                </span>
            </div>
        </div>
        @if($hasProdDisc || $hasCoupon)
        <div class="ck-breakdown" aria-label="Price breakdown">
            @if($base > 0 && ($hasProdDisc || $hasCoupon))
            <div class="ck-line"><span class="i18n" data-en="Base price" data-id="Harga normal">Base price</span><span>{{ $fmt($base) }}</span></div>
            @endif
            @if($hasProdDisc)
            <div class="ck-line is-discount"><span class="i18n" data-en="Product discount ({{ $order->product_discount_percent }}%)" data-id="Diskon produk ({{ $order->product_discount_percent }}%)">Product discount ({{ $order->product_discount_percent }}%)</span><span>−{{ $fmt($prodDisc) }}</span></div>
            @endif
            @if($hasCoupon)
            <div class="ck-line is-discount"><span class="i18n" data-en="Coupon {{ $order->coupon_code }}" data-id="Kupon {{ $order->coupon_code }}">Coupon {{ $order->coupon_code }}</span><span>−{{ $fmt($couponDisc) }}</span></div>
            @endif
            <div class="ck-line is-total"><span class="i18n" data-en="Total due" data-id="Total tagihan">Total due</span><span>{{ $fmt($order->amount) }}</span></div>
        </div>
        @endif
        <div class="ck-ref-row">
            <span class="ck-ref-label i18n" data-en="Invoice" data-id="Invoice">Invoice</span>
            <code>{{ $order->number }}</code>
            <button type="button" class="ck-copy" data-copy="{{ $order->number }}" aria-label="Copy invoice number"><x-icon name="copy" size="15"/></button>
        </div>
    </section>

    @if($editablePrice)
    <section class="ck-coupon" aria-label="Coupon">
        @if($hasCoupon)
        <div class="ck-coupon-applied">
            <span class="ck-coupon-tag"><x-icon name="tag" size="15"/> Kupon <code>{{ $order->coupon_code }}</code></span>
            <form method="post" action="{{ route('checkout.coupon.remove',$order) }}" data-once>@csrf @method('DELETE')<button type="submit" class="ck-btn ck-btn-ghost"><span class="i18n" data-en="Remove" data-id="Hapus">Remove</span></button></form>
        </div>
        @else
        <form method="post" action="{{ route('checkout.coupon.apply',$order) }}" class="ck-coupon-form" data-coupon-form>
            @csrf
            <input type="text" name="coupon_code" maxlength="40" placeholder="Kode kupon" aria-label="Kode kupon" required>
            <button type="submit" class="ck-btn ck-btn-ghost" data-coupon-submit><span class="i18n" data-en="Apply coupon" data-id="Terapkan kupon">Apply coupon</span></button>
        </form>
        @endif
        @error('coupon_code')<p class="ck-coupon-error">{{ $message }}</p>@enderror
        @error('coupon')<p class="ck-coupon-error">{{ $message }}</p>@enderror
        @if($hasCoupon)<p class="ck-coupon-hint i18n" data-en="Coupon applied to this invoice." data-id="Kupon diterapkan pada invoice ini.">Coupon applied to this invoice.</p>@endif
    </section>
    @endif

    <section class="ck-details">
        <div class="ck-detail">
            <h3 class="ck-h i18n" data-en="Buyer" data-id="Pembeli">Buyer</h3>
            <dl class="ck-list">
                <div class="ck-row"><dt class="i18n" data-en="Name" data-id="Nama">Name</dt><dd>{{ $order->member_name }}</dd></div>
                <div class="ck-row"><dt class="i18n" data-en="Contact" data-id="Kontak">Contact</dt><dd>{{ $order->customer_contact ?: '—' }}</dd></div>
                <div class="ck-row"><dt class="i18n" data-en="Email" data-id="Email">Email</dt><dd>{{ $order->customer_email ?: '—' }}</dd></div>
            </dl>
        </div>
        <div class="ck-detail">
            <h3 class="ck-h i18n" data-en="Transaction" data-id="Transaksi">Transaction</h3>
            <dl class="ck-list">
                <div class="ck-row"><dt class="i18n" data-en="Method" data-id="Metode">Method</dt><dd>{{ $order->payment_provider ? $order->payment_provider.' · '.strtoupper($order->payment_method) : '—' }}</dd></div>
                <div class="ck-row"><dt class="i18n" data-en="Order status" data-id="Status pesanan">Order status</dt><dd class="is-{{ $statusKey }}"><span class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Menunggu pembayaran') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}</span></dd></div>
                <div class="ck-row"><dt class="i18n" data-en="Mode" data-id="Mode transaksi">Mode</dt><dd>@if(($order->gateway_mode ?: $gatewayMode)==='sandbox')<span class="ck-badge ck-badge-sandbox">Sandbox / Demo</span>@else Production @endif</dd></div>
                <div class="ck-row"><dt class="i18n" data-en="Created" data-id="Dibuat">Created</dt><dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                @if($order->gateway_expires_at && !$isPaid && !$isCancelled)<div class="ck-row"><dt class="i18n" data-en="Payment deadline" data-id="Batas pembayaran">Payment deadline</dt><dd>{{ $order->gateway_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                @if($order->paid_at)<div class="ck-row"><dt class="i18n" data-en="Paid" data-id="Dibayar">Paid</dt><dd>{{ $order->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                @if($order->issuedLicense)<div class="ck-row"><dt class="i18n" data-en="Registered key" data-id="Key terdaftar">Registered key</dt><dd>{{ $order->issuedLicense->key_hint }}</dd></div>@endif
            </dl>
        </div>
    </section>

    @if($isPaid && $order->issuedLicense)
        @if($order->purpose === 'purchase' && $order->gateway_mode !== 'sandbox')
        <div class="ck-notice ck-review"><div><strong>How was your purchase?</strong><p>Leaving a review is optional and does not affect your license or account linking.</p><a class="ck-btn ck-btn-ghost" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ config('discord.review_channel_id') }}">Leave a Review</a></div></div>
        @endif
        <div class="ck-paidkey">
            <span class="ck-eyebrow"><x-icon name="key" size="15"/> <span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?'DEMO LICENSE KEY':($renew?'YOUR KEY STAYS THE SAME':'YOUR LICENSE KEY') }}" data-id="{{ $order->gateway_mode==='sandbox'?'LICENSE KEY DEMO':($renew?'KEY ANDA TETAP SAMA':'LICENSE KEY ANDA') }}">{{ $order->gateway_mode==='sandbox'?'DEMO LICENSE KEY':($renew?'YOUR KEY STAYS THE SAME':'YOUR LICENSE KEY') }}</span></span>
            <code class="ck-key-value">{{ $order->issuedLicense->key_value }}</code>
            @if($order->gateway_mode==='sandbox')<p class="ck-help i18n" data-en="Demo key is only for member-portal login; it has no production game access." data-id="Key demo hanya untuk login portal member, tanpa akses game produksi.">Demo key is only for member-portal login; it has no production game access.</p>@endif
            <div class="ck-key-actions">
                <button type="button" class="ck-btn ck-btn-ghost" data-copy="{{ $order->issuedLicense->key_value }}"><x-icon name="copy" size="15"/> <span class="i18n" data-en="Copy key" data-id="Salin key">Copy key</span></button>
                <a class="ck-btn ck-btn-primary" href="{{ route('member.login') }}"><x-icon name="device" size="15"/> <span class="i18n" data-en="Open member portal" data-id="Buka portal member">Open member portal</span> <x-icon name="arrow" size="15"/></a>
            </div>
        </div>
        @if($order->purpose === 'purchase' && $order->guest_token_hash && !$order->issuedLicense->revoked_at)
        <form method="post" action="{{ route('checkout.discord', $order->number) }}">
            @csrf
            <button type="submit" class="ck-btn ck-btn-primary ck-btn-full"><x-icon name="link" size="16"/> <span class="i18n" data-en="Link Discord" data-id="Tautkan Discord">Link Discord</span></button>
            <p class="ck-help i18n" data-en="After linking, your member dashboard and renewal options appear on Discord." data-id="Setelah akun tertaut, dashboard member dan opsi perpanjangan akan muncul di Discord.">After linking, your member dashboard and renewal options appear on Discord.</p>
        </form>
        @endif
    @elseif($isPaid)
        <div class="ck-notice"><x-icon name="check" size="20"/><div><strong class="i18n" data-en="Payment simulation complete" data-id="Simulasi pembayaran selesai">Payment simulation complete</strong><p class="i18n" data-en="No production access or real revenue is generated by this simulation." data-id="Tidak ada akses produksi atau pemasukan riil dari simulasi ini.">No production access or real revenue is generated by this simulation.</p></div></div>
        <a class="ck-btn ck-btn-primary ck-btn-full" href="{{ route('member.login') }}"><x-icon name="user" size="17"/> <span class="i18n" data-en="Sign in to member portal" data-id="Masuk ke portal member">Sign in to member portal</span> <x-icon name="arrow" size="17"/></a>
        <p class="ck-help i18n" data-en="Use your active license key to sign in." data-id="Gunakan license key aktif untuk masuk ke akun member.">Use your active license key to sign in.</p>
    @elseif($isCancelled)
        <a class="ck-btn ck-btn-ghost ck-btn-full" href="{{ route('shop') }}"><x-icon name="shopping" size="16"/> <span class="i18n" data-en="Back to packages" data-id="Kembali ke paket">Back to packages</span></a>
    @elseif($selecting)
        @if($order->currency !== 'IDR')
        <div class="ck-notice"><x-icon name="info" size="20"/><div><strong class="i18n" data-en="USD payment not auto-available" data-id="Pembayaran USD belum tersedia otomatis">USD payment not auto-available</strong><p class="i18n" data-en="Auto payment methods currently support IDR only. Contact admin with your invoice number to settle this order." data-id="Metode pembayaran otomatis saat ini hanya mendukung IDR. Hubungi admin dengan nomor invoice untuk menyelesaikan pesanan ini.">Auto payment methods currently support IDR only. Contact admin with your invoice number to settle this order.</p></div></div>
        @else
        <form class="ck-payarea" method="post" action="{{ route('checkout.payment',$order) }}" data-once>
            @csrf
            <fieldset class="ck-methods">
                <legend class="sr-only i18n" data-en="Payment method" data-id="Metode pembayaran">Payment method</legend>
                <label class="ck-method">
                    <input type="radio" name="method" value="QRIS" checked required>
                    <span class="ck-method-icon"><x-icon name="wallet" size="24"/></span>
                    <span class="ck-method-copy"><strong class="i18n" data-en="QRIS Indonesia" data-id="QRIS Indonesia">QRIS Indonesia</strong><small class="i18n" data-en="Scan the QR code with any payment app" data-id="Scan kode QR dari aplikasi pembayaran apa pun">Scan the QR code with any payment app</small></span>
                    <span class="ck-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                </label>
                <label class="ck-method is-disabled" aria-disabled="true" title="Coming soon">
                    <input type="radio" name="method" value="paypal" disabled>
                    <span class="ck-method-mark">P$</span>
                    <span class="ck-method-copy"><strong>PayPal <small class="ck-coming-tag">COMING SOON</small></strong><small class="i18n" data-en="Not available yet" data-id="Belum tersedia">Not available yet</small></span>
                    <span class="ck-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                </label>
            </fieldset>
            <div class="ck-terms">
                <label class="ck-terms-consent">
                    <input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
                    <span class="ck-consent-mark" aria-hidden="true"><x-icon name="check" size="13"/></span>
                    <span class="ck-consent-copy i18n" data-en="I agree to the applicable terms & conditions." data-id="Saya menyetujui syarat & ketentuan yang berlaku.">I agree to the applicable terms & conditions.</span>
                </label>
                <details class="ck-terms-details">
                    <summary><span class="i18n" data-en="Read T&C" data-id="Baca S&K">Read T&C</span> <span aria-hidden="true">↗</span></summary>
                    <ul>
                        <li class="i18n" data-en="Make sure the package, duration and buyer details are correct before continuing." data-id="Pastikan paket, durasi, dan data pembeli sudah benar sebelum melanjutkan.">Make sure the package, duration and buyer details are correct before continuing.</li>
                        <li class="i18n" data-en="The license covers a single device; new-key validity starts at first activation." data-id="Lisensi berlaku untuk satu perangkat; masa berlaku key baru dimulai saat aktivasi pertama.">The license covers a single device; new-key validity starts at first activation.</li>
                        <li class="i18n" data-en="License renewals follow verified payment confirmation." data-id="Perpanjangan lisensi mengikuti konfirmasi pembayaran terverifikasi.">License renewals follow verified payment confirmation.</li>
                        <li class="i18n" data-en="Payment status is determined by server confirmation, not by transfer receipts or redirects alone." data-id="Status pembayaran ditentukan oleh konfirmasi server, bukan bukti transfer atau redirect semata.">Payment status is determined by server confirmation, not by transfer receipts or redirects alone.</li>
                    </ul>
                </details>
            </div>
            <button type="submit" class="ck-btn ck-btn-primary ck-btn-full"><x-icon name="wallet" size="16"/> <span class="i18n" data-en="Continue to payment" data-id="Lanjutkan ke pembayaran">Continue to payment</span> <x-icon name="arrow" size="17"/></button>
        </form>
        @endif
    @endif

</div>
    <style>
    .checkout-shell,.cko{--ck-bg:#0e0b15;--ck-surf:#171022;--ck-surf-2:#1d1529;--ck-line:oklch(72% .04 310 / .16);--ck-line-soft:oklch(72% .04 310 / .09);--ck-text:#ece7f5;--ck-muted:#a89dc1;--ck-accent:#b18cff;--ck-ok:#58d68d;--ck-warn:#f0b45b;--ck-danger:#f0848a}
    .cko{margin-inline:auto;max-width:840px;padding:0 24px 56px;font-family:var(--font-sans,var(--font-ui,inherit));color:var(--ck-text);display:flex;flex-direction:column;gap:32px}
    .cko a{color:var(--ck-accent);text-decoration:none}
    .cko code{font-family:var(--font-mono,ui-monospace,monospace);font-size:.92em}
    /* stepper */
    .ck-steps{display:flex;align-items:center;gap:10px;margin:0;padding:0;list-style:none;flex-wrap:wrap}
    .ck-step{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ck-muted)}
    .ck-count{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;border:1px solid var(--ck-line);font-size:11.5px;font-weight:600;color:var(--ck-muted);flex-shrink:0}
    .ck-step.is-current{color:var(--ck-text)}
    .ck-step.is-current .ck-count{border-color:var(--ck-accent);color:#171022;background:var(--ck-accent)}
    .ck-step.is-done .ck-count{background:oklch(72% .18 145 / .2);border-color:var(--ck-line);color:var(--ck-ok)}
    .ck-step-txt{white-space:nowrap}
    .ck-step:not(:last-child)::after{content:"";width:18px;height:1px;background:var(--ck-line);margin-left:2px}
    /* intro heading */
    .ck-intro{display:flex;flex-direction:column;gap:6px}
    .ck-title{font-size:26px;line-height:1.2;font-weight:700;margin:0;letter-spacing:-.01em}
    .ck-subtitle{font-size:14.5px;line-height:1.55;color:var(--ck-muted);margin:0;max-width:60ch}
    /* waiting status (centered) */
    .ck-status{display:flex;flex-direction:column;align-items:center;text-align:center;gap:14px;padding:28px 24px;background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:14px;max-width:600px;margin-inline:auto}
    .ck-status--wait .ck-status-icon{width:44px;height:44px;border-radius:50%;background:oklch(72% .18 145 / .14);color:var(--ck-warn);display:flex;align-items:center;justify-content:center}
    .ck-status--wait .ck-status-icon svg{animation:none}
    .ck-status-title{font-size:20px;font-weight:650;margin:0;color:var(--ck-text)}
    .ck-status-desc{font-size:14px;line-height:1.6;color:var(--ck-muted);max-width:48ch;display:flex;gap:8px;justify-content:center;margin:0}
    .ck-status-desc svg{flex-shrink:0;margin-top:2px;color:var(--ck-warn)}
    .ck-status-actions{display:flex;align-items:center;gap:16px;flex-wrap:wrap;justify-content:center}
    .ck-poll{display:inline-flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ck-muted)}
    .ck-poll-dot{width:7px;height:7px;border-radius:50%;background:var(--ck-warn);flex-shrink:0}
    /* summary */
    .ck-summary{background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:14px;padding:20px;display:flex;flex-direction:column;gap:14px}
    .ck-summary-main{display:flex;justify-content:space-between;gap:24px;align-items:flex-start;min-width:0}
    .ck-pkg{min-width:0}
    .ck-name{font-size:19px;font-weight:650;margin:0 0 6px;letter-spacing:-.01em;color:var(--ck-text)}
    .ck-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-size:13.5px;color:var(--ck-muted);margin:0}
    .ck-meta-sep{color:var(--ck-line)}
    .ck-games{display:inline-flex;flex-wrap:wrap;gap:4px}
    .ck-games span{color:var(--ck-text)}
    .ck-target{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ck-muted);margin:8px 0 0}
    .ck-target code{color:var(--ck-text);background:var(--ck-surf-2);border:1px solid var(--ck-line-soft);padding:2px 7px;border-radius:7px}
    .ck-activation{font-size:12.5px;color:var(--ck-muted);margin:8px 0 0;line-height:1.5}
    .ck-total{display:flex;flex-direction:column;align-items:flex-end;gap:4px;min-width:0;flex-shrink:0}
    .ck-total-label{font-size:12px;letter-spacing:.04em;text-transform:uppercase;color:var(--ck-muted)}
    .ck-amount{font-size:26px;font-weight:750;line-height:1;color:var(--ck-accent)}
    .ck-amount small{font-size:14px;font-weight:600;margin-right:2px;color:var(--ck-muted)}
    .ck-badge{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;padding:4px 10px;border-radius:999px;background:var(--ck-surf-2);border:1px solid var(--ck-line-soft);color:var(--ck-text);white-space:nowrap}
    .ck-badge i{width:7px;height:7px;border-radius:50%;background:var(--ck-muted)}
    .ck-badge-ok{background:oklch(72% .18 145 / .14);border-color:oklch(72% .18 145 / .28);color:var(--ck-ok)}
    .ck-badge-ok i{background:var(--ck-ok)}
    .ck-badge-wait{background:oklch(80% .14 80 / .14);border-color:oklch(80% .14 80 / .28);color:var(--ck-warn)}
    .ck-badge-wait i{background:var(--ck-warn)}
    .ck-badge-pend{color:var(--ck-muted)}
    .ck-badge-no{color:var(--ck-danger)}
    .ck-badge-no i{background:var(--ck-danger)}
    .ck-badge-sandbox{color:var(--ck-warn);background:oklch(80% .14 80 / .14);border-color:oklch(80% .14 80 / .28)}
    .ck-ref-row{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ck-muted);border-top:1px solid var(--ck-line-soft);padding-top:12px}
    .ck-breakdown{display:flex;flex-direction:column;gap:6px;border-top:1px solid var(--ck-line-soft);padding-top:12px;font-size:14px}
    .ck-line{display:flex;justify-content:space-between;align-items:baseline;gap:12px;color:var(--ck-muted)}
    .ck-line.is-discount{color:var(--ck-ok)}
    .ck-line.is-total{border-top:1px solid var(--ck-line-soft);margin-top:4px;padding-top:8px;font-weight:650;color:var(--ck-text);font-size:16px}
    .ck-coupon{display:flex;flex-direction:column;gap:10px;background:var(--ck-surf);border:1px dashed var(--ck-line);border-radius:12px;padding:14px 16px}
    .ck-coupon-form{display:flex;gap:10px}
    .ck-coupon-form input{flex:1;min-width:0;background:var(--ck-surf-2);border:1px solid var(--ck-line);border-radius:10px;color:var(--ck-text);padding:0 14px;min-height:44px;font-size:14px}
    .ck-coupon-form input:focus{outline:2px solid var(--ck-accent);outline-offset:1px}
    .ck-coupon-applied{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .ck-coupon-tag{display:inline-flex;align-items:center;gap:8px;font-size:14px;color:var(--ck-text)}
    .ck-coupon-tag code{color:var(--ck-accent);background:var(--ck-surf-2);border:1px solid var(--ck-line);padding:2px 8px;border-radius:7px}
    .ck-coupon-error{font-size:12.5px;color:var(--ck-danger);margin:0}
    .ck-coupon-hint{font-size:12.5px;color:var(--ck-muted);margin:0}
    .ck-ref-label{font-size:12px;letter-spacing:.04em;text-transform:uppercase;color:var(--ck-muted)}
    .ck-ref-row code{color:var(--ck-text)}
    .ck-copy{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:7px;border:1px solid var(--ck-line);background:transparent;color:var(--ck-muted);cursor:pointer}
    .ck-copy:hover{color:var(--ck-text);border-color:var(--ck-accent)}
    /* details */
    .ck-details{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:20px}
    .ck-detail{background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:12px;padding:16px 18px}
    .ck-h{font-size:12px;font-weight:650;letter-spacing:.05em;text-transform:uppercase;color:var(--ck-muted);margin:0 0 10px}
    .ck-list{margin:0;display:flex;flex-direction:column}
    .ck-row{display:flex;align-items:baseline;justify-content:space-between;gap:16px;padding:5px 0;font-size:14px}
    .ck-row dt{font-size:12.5px;color:var(--ck-muted);flex-shrink:0}
    .ck-row dd{margin:0;text-align:right;color:var(--ck-text);word-break:break-word;min-width:0}
    .ck-row dd.is-ok{color:var(--ck-ok)}
    .ck-row dd.is-wait{color:var(--ck-warn)}
    .ck-row dd.is-no{color:var(--ck-danger)}
    /* buttons */
    .ck-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:14px;font-weight:600;border-radius:10px;padding:0 18px;min-height:44px;border:1px solid transparent;cursor:pointer;transition:background .15s,border-color .15s;white-space:nowrap}
    .ck-btn-primary{background:var(--ck-accent);color:#171022}
    .ck-btn-primary:hover{background:#c4a6ff}
    .ck-btn-ghost{background:transparent;border-color:var(--ck-line);color:var(--ck-text)}
    .ck-btn-ghost:hover{border-color:var(--ck-accent);color:var(--ck-accent)}
    .ck-btn-full{width:100%}
    .ck-help{font-size:12.5px;color:var(--ck-muted);margin:8px 0 0;text-align:center;line-height:1.5}
    .ck-notice{display:flex;align-items:flex-start;gap:12px;background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:12px;padding:16px 18px}
    .ck-notice>div{display:flex;flex-direction:column;gap:4px}
    .ck-notice strong{font-size:14px;color:var(--ck-text)}
    .ck-notice p{font-size:13px;color:var(--ck-muted);margin:0}
    .ck-review{justify-content:space-between;align-items:center}
    .ck-paidkey{display:flex;flex-direction:column;align-items:center;gap:14px;background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:14px;padding:24px;text-align:center}
    .ck-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:650;letter-spacing:.06em;text-transform:uppercase;color:var(--ck-ok)}
    .ck-key-value{font-size:16px;font-weight:600;color:var(--ck-text);background:var(--ck-surf-2);border:1px solid var(--ck-line);border-radius:10px;padding:10px 16px;word-break:break-all}
    .ck-key-actions{display:flex;gap:12px;flex-wrap:wrap;justify-content:center}
    .ck-payarea{display:flex;flex-direction:column;gap:20px}
    .ck-methods{display:flex;flex-direction:column;gap:12px;border:0;margin:0;padding:0}
    .ck-method{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--ck-line);border-radius:12px;cursor:pointer;background:var(--ck-surf);min-width:0}
    .ck-method:hover{border-color:var(--ck-accent)}
    .ck-method input{position:absolute;opacity:0;pointer-events:none}
    .ck-method:has(input:checked){border-color:var(--ck-accent);background:oklch(72% .1 310 / .08)}
    .ck-method-icon{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:10px;background:var(--ck-surf-2);border:1px solid var(--ck-line-soft);color:var(--ck-accent);flex-shrink:0}
    .ck-method-mark{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:10px;background:var(--ck-surf-2);border:1px solid var(--ck-line-soft);font-weight:700;color:var(--ck-accent);flex-shrink:0}
    .ck-method-copy{display:flex;flex-direction:column;gap:2px;min-width:0;flex:1}
    .ck-method-copy strong{font-size:14.5px;color:var(--ck-text)}
    .ck-method-copy small{font-size:12.5px;color:var(--ck-muted)}
    .ck-coming-tag{font-size:10px;letter-spacing:.06em;font-weight:700;color:var(--ck-muted);border:1px solid var(--ck-line);border-radius:999px;padding:1px 6px;margin-left:6px;vertical-align:middle}
    .ck-method-check{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;border:1px solid var(--ck-line);color:transparent;flex-shrink:0}
    .ck-method:has(input:checked) .ck-method-check{background:var(--ck-accent);border-color:var(--ck-accent);color:#171022}
    .ck-method.is-disabled{opacity:.55;cursor:not-allowed}
    .ck-terms{display:flex;flex-direction:column;gap:8px}
    .ck-terms-consent{display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-size:13.5px;color:var(--ck-text)}
    .ck-terms-consent input{position:absolute;opacity:0;pointer-events:none}
    .ck-consent-mark{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:6px;border:1px solid var(--ck-line);background:var(--ck-surf-2);color:transparent;flex-shrink:0;margin-top:1px}
    .ck-terms-consent:has(input:checked) .ck-consent-mark{background:var(--ck-accent);border-color:var(--ck-accent);color:#171022}
    .ck-consent-copy{line-height:1.45}
    .ck-terms-details{margin:0;font-size:13px;color:var(--ck-muted)}
    .ck-terms-details summary{cursor:pointer;font-weight:600;color:var(--ck-accent);display:inline-flex;align-items:center;gap:4px}
    .ck-terms-details ul{margin:8px 0 0;padding-left:18px;display:flex;flex-direction:column;gap:4px;line-height:1.5}
    .ck-nav{display:flex;align-items:center;margin:0}
    .ck-back{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;color:var(--ck-muted)}
    .ck-back:hover{color:var(--ck-accent)}
    .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
    .checkout-shell{background:var(--ck-bg)!important;color:var(--ck-text)}
    .ck-page-header{max-width:840px;width:100%;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;border-bottom:1px solid var(--ck-line-soft)}
    .ck-brand-link{display:inline-flex;align-items:center;gap:10px;text-decoration:none;color:var(--ck-text);flex-shrink:0}
    .ck-brand-mark{width:36px;height:36px;border-radius:10px;object-fit:cover}
    .ck-brand-copy{display:flex;flex-direction:column;line-height:1.1}
    .ck-brand-copy strong{font-size:15px;font-weight:700;letter-spacing:-.02em;color:var(--ck-text)}
    .ck-brand-copy small{font-size:10px;letter-spacing:.12em;color:var(--ck-muted);font-weight:600;margin-top:2px}
    .ck-site-nav{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end}
    .ck-text-link{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:9px;color:var(--ck-muted);font-size:13px;font-weight:600;text-decoration:none;transition:color .15s,background .15s}
    .ck-text-link:hover{color:var(--ck-text);background:var(--ck-surf)}
    .ck-secondary-cta{padding:8px 12px;font-size:13px;min-height:36px}
    .ck-lang{display:inline-flex;align-items:center;background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:9px;padding:2px}
    .ck-lang-btn{border:0;background:transparent;color:var(--ck-muted);font-size:11px;font-weight:700;padding:5px 9px;border-radius:7px;cursor:pointer;transition:color .15s,background .15s}
    .ck-lang-btn.is-active,.ck-lang-btn:hover{background:var(--ck-surf-2);color:var(--ck-text)}
    .ck-page-footer{max-width:840px;width:100%;margin:auto auto 0;padding:20px 24px 32px;border-top:1px solid var(--ck-line-soft);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;color:var(--ck-muted);font-size:12px}
    .ck-footer-copy,.ck-license-note{margin:0;display:inline-flex;align-items:center;gap:6px}
    @media(max-width:720px){
      .ck-page-header{padding:14px 16px;flex-wrap:wrap}
      .ck-page-footer{padding:18px 16px 28px}
      .cko{max-width:100%;padding:0 16px 48px;gap:26px}
      .ck-title{font-size:22px}
      .ck-summary-main{flex-direction:column;gap:14px}
      .ck-total{align-items:flex-start}
      .ck-details{grid-template-columns:1fr;gap:16px}
      .ck-meta{font-size:13px}
      .ck-status{padding:24px 18px}
      .ck-status-actions{gap:12px}
      .ck-step-txt{white-space:normal}
    }
    @media(max-width:420px){
      .cko{padding:0 12px 40px}
      .ck-step{font-size:12px}
      .ck-step:not(:last-child)::after{display:none}
    }
    </style>
    <script>
    (function(){
      var root=document.querySelector('.cko');if(!root)return;
      function copyText(t){return navigator.clipboard.writeText(t)}
      root.querySelectorAll('[data-copy]').forEach(function(b){
        b.addEventListener('click',function(){copyText(b.getAttribute('data-copy'));var o=b.textContent;b.textContent='✓ Copied';setTimeout(function(){b.textContent=o},1200)});
      });
      var watch=root.getAttribute('data-payment-watch');if(!watch)return;
      var orderStatus=root.getAttribute('data-order-status');
      var gwStatus=root.getAttribute('data-gateway-status');
      var confirmPending=orderStatus==='pending'&&['creating','uncertain','pending'].indexOf(gwStatus)>-1;
      var refreshBtn=root.querySelector('[data-payment-refresh]');
      function poll(){
        fetch(watch,{headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(d){
          var s=d && d.status ? d.status : (d.order && d.order.status ? d.order.status : null);
          var g=d && d.gateway_status ? d.gateway_status : (d.order && d.order.gateway_status !== undefined ? d.order.gateway_status : null);
          if(s && s!==orderStatus){location.reload();return}
          if(g && gwStatus && g!==gwStatus){location.reload()}
        }).catch(function(){});
      }
      if(refreshBtn){refreshBtn.addEventListener('click',function(){poll()})}
      if(confirmPending){setInterval(poll,6000)}
    })();
    </script>
</x-public-layout>
