<x-public-layout title="Checkout">
@php
    $isPaid = $order->status === 'paid';
    $isCancelled = $order->status === 'cancelled';
    $awaitingGateway = in_array($order->gateway_status, ['creating','uncertain','pending']);
    $invoiceState = $isPaid ? 'success' : ($isCancelled ? 'cancelled' : ($awaitingGateway ? 'processing' : 'pending'));
    $renew = $order->purpose === 'renewal';
@endphp
<div class="czo ck-page" data-invoice-state="{{ $invoiceState }}" data-payment-watch="{{ route('checkout.status',$order) }}" data-order-status="{{ $order->status }}" data-gateway-status="{{ $order->gateway_status }}">

    <div class="ck-topline">
        <a class="ck-back" href="{{ $renew?route('member.renew'):route('shop') }}"><x-icon name="arrow" size="15"/><span class="i18n" data-en="{{ $renew?'Renewal options':'Back to packages' }}" data-id="{{ $renew?'Pilihan perpanjangan':'Kembali ke paket' }}">{{ $renew?'Renewal options':'Back to packages' }}</span></a>
        <div class="ck-topline-right">
            <div class="ck-lang" role="group" aria-label="Language">
                <button type="button" class="ck-lang-btn" data-set-lang="en">EN</button>
                <button type="button" class="ck-lang-btn" data-set-lang="id">ID</button>
            </div>
            <span class="ck-seal"><x-icon name="lock" size="13"/> KAZUHADEV CHECKOUT</span>
        </div>
    </div>

    <header class="ck-head">
        <div class="ck-head-copy">
            <span class="ck-kicker"><x-icon name="receipt" size="14"/> CHECKOUT</span>
            @if($isPaid)
                <h1 class="ck-title"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi demo diperpanjang.':'Simulasi berhasil.'):($renew?'Akses Anda diperpanjang.':'Pembayaran berhasil.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}</span></h1>
                <p class="ck-subtitle"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi ditambahkan pada key demo yang sama. Tidak ada pendapatan riil.':'Transaksi demo terverifikasi. Key demo hanya untuk pengujian portal member; tidak ada pendapatan riil.'):($renew?'Durasi ditambahkan pada key yang sama. HWID dan akses game tetap.':'Key baru Anda siap digunakan. Masa berlaku dimulai saat aktivasi pertama.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}</span></p>
            @elseif($isCancelled)
                <h1 class="ck-title"><span class="i18n" data-en="Order cancelled." data-id="Pesanan dibatalkan.">Order cancelled.</span></h1>
                <p class="ck-subtitle">{{ $order->cancellation_reason ?: '' }}</p>
            @else
                <h1 class="ck-title"><span class="i18n" data-en="{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}" data-id="{{ in_array($order->gateway_status,['failed','expired'])?'Pembayaran belum selesai.':(in_array($order->gateway_status,['uncertain','creating'])?'Memastikan pembayaran Anda.':'Selesaikan pembayaran.') }}">{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}</span></h1>
                <p class="ck-subtitle"><span class="i18n" data-en="{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}" data-id="{{ in_array($order->gateway_status,['uncertain','creating'])?'Pesanan tersimpan. Jangan membuat pembayaran ulang; tunggu konfirmasi gateway atau hubungi admin dengan nomor pesanan.':'Pilih metode pembayaran. Status diperbarui otomatis setelah gateway mengonfirmasi.' }}">{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}</span></p>
            @endif
        </div>
        <div class="ck-head-badges">
            @if(($order->gateway_mode ?: $gatewayMode)==='sandbox')
                <span class="ck-chip ck-chip-demo">SANDBOX / DEMO</span>
            @endif
            <span class="ck-status ck-status-{{ $isPaid?'ok':($isCancelled?'no':($awaitingGateway?'wait':'pend')) }}">
                <i class="ck-status-dot" aria-hidden="true"></i>
                <span class="i18n" data-en="{{ $isPaid?'PAYMENT SUCCESSFUL':($isCancelled?'CANCELLED':($awaitingGateway?'WAITING FOR GATEWAY':'PENDING PAYMENT')) }}" data-id="{{ $isPaid?'PEMBAYARAN BERHASIL':($isCancelled?'DIBATALKAN':($awaitingGateway?'MENUNGGU GATEWAY':'MENUNGGU PEMBAYARAN')) }}">{{ $isPaid?'PAYMENT SUCCESSFUL':($isCancelled?'CANCELLED':($awaitingGateway?'WAITING FOR GATEWAY':'PENDING PAYMENT')) }}</span>
            </span>
        </div>
    </header>

    <ol class="ck-steps" aria-label="Payment steps">
        <li class="ck-step is-done">
            <span class="ck-dot"><x-icon name="check" size="15"/></span>
            <span class="ck-step-txt"><strong class="i18n" data-en="Invoice created" data-id="Invoice dibuat">Invoice created</strong><small class="i18n" data-en="Order saved" data-id="Pesanan tersimpan">Order saved</small></span>
        </li>
        <li class="ck-step {{ $isPaid?'is-done':($isCancelled?'':'is-current') }}">
            <span class="ck-dot"><x-icon :name="$isPaid ? 'check' : 'wallet'" size="15"/></span>
            <span class="ck-step-txt"><strong class="i18n" data-en="Payment" data-id="Pembayaran">Payment</strong><small class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Choose & pay') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Pilih & selesaikan') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Choose & pay') }}</small></span>
        </li>
        <li class="ck-step {{ $isPaid?'is-done':'' }}">
            <span class="ck-dot"><x-icon name="key" size="15"/></span>
            <span class="ck-step-txt"><strong class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}" data-id="{{ $order->gateway_mode==='sandbox'?'Hasil simulasi':'Akses lisensi' }}">{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}</strong><small class="i18n" data-en="{{ $isPaid?($order->gateway_mode==='sandbox'?'Demo complete':'Access available'):'After confirmation' }}" data-id="{{ $isPaid?($order->gateway_mode==='sandbox'?'Demo selesai':'Akses tersedia'):'Setelah konfirmasi' }}">{{ $isPaid?($order->gateway_mode==='sandbox'?'Demo complete':'Access available'):'After confirmation' }}</small></span>
        </li>
    </ol>

    <div class="ck-grid">
        <section class="ck-card ck-summary" aria-label="Order summary">
            <div class="ck-card-head">
                <h2 class="ck-card-title"><span class="i18n" data-en="Order details" data-id="Detail pesanan">Order details</span></h2>
            </div>

            <div class="ck-ref">
                <span class="ck-ref-label i18n" data-en="Invoice number" data-id="Nomor invoice">Invoice number</span>
                <code class="ck-ref-value">{{ $order->number }}</code>
                <button type="button" class="ck-icon-btn" data-copy="{{ $order->number }}" aria-label="Copy invoice number"><x-icon name="copy" size="16"/></button>
            </div>

            <div class="ck-section">
                <h3 class="ck-section-title i18n" data-en="Buyer" data-id="Pembeli">Buyer</h3>
                <dl class="ck-facts">
                    <div class="ck-fact"><dt class="i18n" data-en="Name" data-id="Nama">Name</dt><dd>{{ $order->member_name }}</dd></div>
                    <div class="ck-fact"><dt class="i18n" data-en="Contact" data-id="Kontak">Contact</dt><dd>{{ $order->customer_contact ?: '—' }}</dd></div>
                    <div class="ck-fact"><dt class="i18n" data-en="Email" data-id="Email">Email</dt><dd>{{ $order->customer_email ?: '—' }}</dd></div>
                </dl>
            </div>

            <div class="ck-section">
                <h3 class="ck-section-title i18n" data-en="License" data-id="Lisensi">License</h3>
                <dl class="ck-facts">
                    @foreach([
                        ['package','Package',$order->product_name],
                        ['shopping','Type',$renew?'Renew same key':'New key purchase'],
                        ['clock','Duration',\App\Support\LicenseDuration::label($order->duration_seconds ?? $order->days*86400)],
                        ['key','Activation',$renew?'After verified payment':'From first activation'],
                    ] as [$icon,$label,$value])<div class="ck-fact"><dt class="i18n" data-en="{{ $label }}" data-id="{{ $label }}">{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                    @if($order->target_key_hint)<div class="ck-fact"><dt class="i18n" data-en="Target key" data-id="Key tujuan">Target key</dt><dd>{{ $order->target_key_hint }}</dd></div>@endif
                </dl>
                @if(!empty($order->game_snapshot))<div class="ck-games"><span class="ck-games-label i18n" data-en="Games in package" data-id="Game dalam paket">Games in package</span><div class="ck-games-list">@foreach($order->game_snapshot as $game)<span class="ck-game-chip"><x-icon name="check" size="13"/> {{ $game['name'] ?? $game['code'] ?? 'Game' }}</span>@endforeach</div></div>@endif
                @if($order->product_description)<p class="ck-desc">{{ $order->product_description }}</p>@endif
            </div>

            <div class="ck-section">
                <h3 class="ck-section-title i18n" data-en="Transaction" data-id="Transaksi">Transaction</h3>
                <dl class="ck-facts">
                    <div class="ck-fact"><dt class="i18n" data-en="Method" data-id="Metode">Method</dt><dd>{{ $order->payment_provider ? $order->payment_provider.' · '.strtoupper($order->payment_method) : '—' }}</dd></div>
                    <div class="ck-fact"><dt class="i18n" data-en="Order status" data-id="Status pesanan">Order status</dt><dd class="ck-status-txt {{ $isPaid?'is-paid':($isCancelled?'is-cancelled':'') }}"><span class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Menunggu pembayaran') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}</span></dd></div>
                    <div class="ck-fact"><dt class="i18n" data-en="Mode" data-id="Mode transaksi">Mode</dt><dd>{{ ($order->gateway_mode ?: $gatewayMode)==='sandbox' ? 'Sandbox / Demo' : 'Production' }}</dd></div>
                    <div class="ck-fact"><dt class="i18n" data-en="Created" data-id="Dibuat">Created</dt><dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                    @if($order->gateway_expires_at && !$isPaid && !$isCancelled)<div class="ck-fact"><dt class="i18n" data-en="Payment deadline" data-id="Batas pembayaran">Payment deadline</dt><dd>{{ $order->gateway_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                    @if($order->paid_at)<div class="ck-fact"><dt class="i18n" data-en="Paid" data-id="Dibayar">Paid</dt><dd>{{ $order->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                    @if($order->issuedLicense)<div class="ck-fact"><dt class="i18n" data-en="Registered key" data-id="Key terdaftar">Registered key</dt><dd>{{ $order->issuedLicense->key_hint }}</dd></div>@endif
                    <div class="ck-fact ck-fact-total"><dt class="i18n" data-en="Invoice total" data-id="Total invoice">Invoice total</dt><dd>Rp {{ number_format($order->amount,0,',','.') }}</dd></div>
                </dl>
            </div>

            <div class="ck-assure"><x-icon name="shield" size="18"/><div><strong class="i18n" data-en="Confirmed by server" data-id="Konfirmasi dari server">Confirmed by server</strong><p class="i18n" data-en="Amount follows the invoice. Paid status is only processed after verified payment." data-id="Nominal mengikuti invoice. Status lunas hanya diproses setelah pembayaran terverifikasi.">Amount follows the invoice. Paid status is only processed after verified payment.</p></div></div>
        </section>

        <section class="ck-card ck-pay" aria-label="Payment">
            <div class="ck-card-head">
                <h2 class="ck-card-title"><span class="i18n" data-en="{{ $isPaid?'Payment result':'Payment method' }}" data-id="{{ $isPaid?'Hasil pembayaran':'Metode pembayaran' }}">{{ $isPaid?'Payment result':'Payment method' }}</span></h2>
            </div>

            <div class="ck-total">
                <span class="ck-total-label"><x-icon name="wallet" size="14"/> <span class="i18n" data-en="{{ $isPaid?'Total paid':'Invoice total' }}" data-id="{{ $isPaid?'Total pembayaran':'Total invoice' }}">{{ $isPaid?'Total paid':'Invoice total' }}</span></span>
                <strong class="ck-total-amount"><small>Rp</small> {{ number_format($order->amount,0,',','.') }}</strong>
                <div class="ck-total-state"><x-icon :name="$isPaid ? 'check' : 'clock'" size="14"/><span class="i18n" data-en="{{ $isPaid?($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified'):($isCancelled?'Order cancelled':'Not paid yet') }}" data-id="{{ $isPaid?($order->gateway_mode==='sandbox'?'Terkonfirmasi · simulasi':'Lunas · terverifikasi'):($isCancelled?'Pesanan dibatalkan':'Belum dibayar') }}">{{ $isPaid?($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified'):($isCancelled?'Order cancelled':'Not paid yet') }}</span></div>
            </div>

            @if($isPaid && $order->issuedLicense)
                @if($order->purpose === 'purchase' && $order->gateway_mode !== 'sandbox')
                    <div class="ck-notice"><div><strong>How was your purchase?</strong><p>Leaving a review is optional and does not affect your license or account linking.</p><a class="ck-btn ck-btn-ghost" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ config('discord.review_channel_id') }}">Leave a Review</a></div></div>
                @endif
                @if($order->purpose === 'purchase' && $order->guest_token_hash && !$order->issuedLicense->revoked_at)
                    <form method="post" action="{{ route('checkout.discord', $order->number) }}">
                        @csrf
                        <button type="submit" class="ck-btn ck-btn-primary ck-btn-full"><x-icon name="link" size="16"/> <span class="i18n" data-en="Link Discord" data-id="Tautkan Discord">Link Discord</span></button>
                        <p class="ck-help i18n" data-en="After linking, your member dashboard and renewal options appear on Discord." data-id="Setelah akun tertaut, dashboard member dan opsi perpanjangan akan muncul di Discord.">After linking, your member dashboard and renewal options appear on Discord.</p>
                    </form>
                @endif
                <div class="ck-paid-key">
                    <span class="ck-eyebrow"><x-icon name="key" size="15"/> <span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?'DEMO LICENSE KEY':($renew?'YOUR KEY STAYS THE SAME':'YOUR LICENSE KEY') }}" data-id="{{ $order->gateway_mode==='sandbox'?'LICENSE KEY DEMO':($renew?'KEY ANDA TETAP SAMA':'LICENSE KEY ANDA') }}">{{ $order->gateway_mode==='sandbox'?'DEMO LICENSE KEY':($renew?'YOUR KEY STAYS THE SAME':'YOUR LICENSE KEY') }}</span></span>
                    <code class="ck-key-value">{{ $order->issuedLicense->key_value }}</code>
                    @if($order->gateway_mode==='sandbox')<p class="ck-help i18n" data-en="Demo key is only for member-portal login; it has no production game access." data-id="Key demo hanya untuk login portal member, tanpa akses game produksi.">Demo key is only for member-portal login; it has no production game access.</p>@endif
                    <div class="ck-key-actions">
                        <button type="button" class="ck-btn ck-btn-ghost" data-copy="{{ $order->issuedLicense->key_value }}"><x-icon name="copy" size="15"/> <span class="i18n" data-en="Copy key" data-id="Salin key">Copy key</span></button>
                        <a class="ck-btn ck-btn-primary" href="{{ route('member.login') }}"><x-icon name="device" size="15"/> <span class="i18n" data-en="Open member portal" data-id="Buka portal member">Open member portal</span> <x-icon name="arrow" size="15"/></a>
                    </div>
                </div>
            @elseif($isPaid)
                <div class="ck-notice"><x-icon name="check" size="20"/><div><strong class="i18n" data-en="Payment simulation complete" data-id="Simulasi pembayaran selesai">Payment simulation complete</strong><p class="i18n" data-en="No production access or real revenue is generated by this simulation." data-id="Tidak ada akses produksi atau pemasukan riil dari simulasi ini.">No production access or real revenue is generated by this simulation.</p></div></div>
                <a class="ck-btn ck-btn-primary ck-btn-full" href="{{ route('member.login') }}"><x-icon name="user" size="17"/> <span class="i18n" data-en="Sign in to member portal" data-id="Masuk ke portal member">Sign in to member portal</span> <x-icon name="arrow" size="17"/></a>
                <p class="ck-help i18n" data-en="Use your active license key to sign in." data-id="Gunakan license key aktif untuk masuk ke akun member.">Use your active license key to sign in.</p>
            @elseif($order->status==='pending')
                @if($order->gateway_payment_url && $order->gateway_status==='pending')
                    <div class="ck-payarea">
                        <span class="ck-eyebrow"><x-icon name="receipt" size="14"/> <span class="i18n" data-en="Invoice ready" data-id="Invoice siap">Invoice ready</span></span>
                        <p class="i18n" data-en="Continue to the QRIS payment page. Reuse the same invoice if the payment page is closed." data-id="Lanjutkan ke halaman pembayaran QRIS. Gunakan invoice yang sama jika halaman pembayaran tertutup.">Continue to the QRIS payment page. Reuse the same invoice if the payment page is closed.</p>
                        <a class="ck-btn ck-btn-primary ck-btn-full" href="{{ $order->gateway_payment_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="wallet" size="16"/> <span class="i18n" data-en="Continue QRIS payment" data-id="Lanjutkan pembayaran QRIS">Continue QRIS payment</span> <x-icon name="arrow" size="17"/></a>
                        <small class="ck-expiry i18n" data-en="Expires {{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'with the invoice' }} WIB" data-id="Kedaluwarsa {{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'mengikuti invoice' }} WIB">Expires {{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'with the invoice' }} WIB</small>
                    </div>
                @elseif(!$order->gateway_status && $gatewayReady)
                    <form class="ck-payarea" method="post" action="{{ route('checkout.payment',$order) }}" data-once>
                        @csrf
                        <span class="ck-eyebrow"><x-icon name="wallet" size="14"/> <span class="i18n" data-en="Choose a payment method" data-id="Pilih metode pembayaran">Choose a payment method</span></span>
                        <fieldset class="ck-methods">
                            <legend class="i18n" data-en="Payment method" data-id="Metode pembayaran">Payment method</legend>
                            <label class="ck-method">
                                <input type="radio" name="method" value="QRIS" checked required>
                                <span class="ck-method-icon"><x-icon name="wallet" size="24"/></span>
                                <span class="ck-method-copy"><strong class="i18n" data-en="QRIS Indonesia" data-id="QRIS Indonesia">QRIS Indonesia</strong><small class="i18n" data-en="Scan the QR code with any payment app" data-id="Scan kode QR dari aplikasi pembayaran apa pun">Scan the QR code with any payment app</small></span>
                                <span class="ck-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                            </label>
                            <label class="ck-method is-disabled" aria-disabled="true" title="Coming soon">
                                <input type="radio" name="method" value="paypal" disabled>
                                <span class="ck-method-icon"><x-icon name="device" size="24"/></span>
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
                                    @if($gatewayMode==='sandbox')<li class="i18n" data-en="Demo transactions record no real revenue. Demo keys are for member-portal testing only." data-id="Transaksi demo tidak mencatat pendapatan riil. Key demo hanya untuk pengujian portal member.">Demo transactions record no real revenue. Demo keys are for member-portal testing only.</li>@endif
                                </ul>
                            </details>
                            @error('accept_terms')<p class="ck-field-error" role="alert">{{ $message }}</p>@enderror
                        </div>

                        <button class="ck-btn ck-btn-primary ck-btn-full ck-submit" type="submit"><x-icon name="receipt" size="16"/> <span class="i18n" data-en="Continue to payment" data-id="Lanjutkan ke pembayaran">Continue to payment</span> <x-icon name="arrow" size="17"/></button>
                        <p class="ck-help i18n" data-en="Amount follows the server order. Double-clicking will not create a new invoice." data-id="Nominal mengikuti pesanan server. Klik ganda tidak membuat invoice baru.">Amount follows the server order. Double-clicking will not create a new invoice.</p>
                    </form>
                @elseif(!$gatewayReady && !$order->gateway_status)
                    <div class="ck-notice is-warn" role="status"><x-icon name="info" size="20"/><div><strong class="i18n" data-en="Payment is not ready" data-id="Pembayaran belum siap">Payment is not ready</strong><p>{{ $gatewayIssue }} <span class="i18n" data-en="Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method." data-id="Pesanan Anda tersimpan; hubungi admin dan sertakan nomor pesanan. Setelah konfigurasi lengkap, muat ulang halaman ini untuk memilih metode pembayaran.">Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method.</span></p></div></div>
                @else
                    <div class="ck-notice" role="status"><x-icon name="shield" size="20"/><div><strong class="i18n" data-en="Waiting for gateway confirmation" data-id="Menunggu konfirmasi gateway">Waiting for gateway confirmation</strong><p class="i18n" data-en="Gateway status: {{ $order->gateway_status }}. Do not pay again before the status is confirmed. Contact admin with your order number if you need help." data-id="Status gateway: {{ $order->gateway_status }}. Jangan membayar ulang sebelum status dikonfirmasi. Hubungi admin dengan nomor pesanan jika memerlukan bantuan.">Gateway status: {{ $order->gateway_status }}. Do not pay again before the status is confirmed. Contact admin with your order number if you need help.</p></div></div>
                @endif
                @if($order->canBeCancelled())
                    <details class="ck-notice ck-cancel">
                        <summary class="i18n" data-en="Cancel invoice" data-id="Batalkan invoice">Cancel invoice</summary>
                        <form method="post" action="{{ route('checkout.cancel', $order->number) }}">
                            @csrf
                            <button type="submit" class="ck-btn ck-btn-ghost"><span class="i18n" data-en="Confirm cancellation" data-id="Konfirmasi pembatalan">Confirm cancellation</span></button>
                            @error('order')<p class="ck-help" role="alert">{{ $message }}</p>@enderror
                        </form>
                    </details>
                @endif
            @else
                <a class="ck-btn ck-btn-ghost ck-btn-full" href="{{ route('shop') }}"><x-icon name="shopping" size="16"/> <span class="i18n" data-en="Back to packages" data-id="Kembali ke paket">Back to packages</span></a>
            @endif
        </section>
    </div>

    @if($order->status==='pending')
        <div class="ck-confirm">
            <span class="ck-confirm-dot" aria-hidden="true"></span>
            <div class="ck-confirm-copy">
                <strong class="i18n" data-en="Waiting for server confirmation" data-id="Menunggu konfirmasi server">Waiting for server confirmation</strong>
                <p data-payment-poll-label class="i18n" data-en="Payment is verified on the server and refreshes automatically." data-id="Pembayaran diverifikasi di server dan diperbarui otomatis.">Payment is verified on the server and refreshes automatically.</p>
            </div>
            <button type="button" class="ck-text-btn" data-payment-refresh><x-icon name="reset" size="14"/> <span class="i18n" data-en="Check now" data-id="Periksa sekarang">Check now</span></button>
        </div>
    @endif

    <p class="ck-safety"><x-icon name="shield" size="14"/> <span class="i18n" data-en="Your order is protected by your browser session. A payment redirect is not proof of payment." data-id="Pesanan dilindungi sesi browser Anda. Redirect pembayaran tidak dianggap sebagai bukti lunas.">Your order is protected by your browser session. A payment redirect is not proof of payment.</span></p>
</div>

<style>
.czo{--ck-bg:transparent;--ck-surf:#241c33;--ck-surf-2:#2d2340;--ck-line:#3d3154;--ck-line-soft:#322a47;--ck-text:#f4effa;--ck-muted:#b9aacb;--ck-accent:#a985ff;--ck-accent-strong:#b99dff;--ck-accent-bg:#3a2c55;--ck-lavender:#ccb9ee;--ck-ok:#6fe0ae;--ck-danger:#ef8c8c;--ck-warn:#e8b76a;--ck-shadow:0 14px 40px -18px rgba(20,12,32,.55)}
.czo{margin-inline:auto;padding:0 20px 44px;font-family:var(--font-sans,var(--font-ui,inherit));color:var(--ck-text);display:grid;gap:18px}
:root[data-theme="light"] .czo{--ck-surf:#ffffff;--ck-surf-2:#f7f4fb;--ck-line:#ddd5e7;--ck-line-soft:#e9e3f1;--ck-text:#241e2c;--ck-muted:#6a5e78;--ck-accent:#7c4dd4;--ck-accent-strong:#6c3fc0;--ck-accent-bg:#f0e9fb;--ck-lavender:#8468cf;--ck-ok:#1f9160;--ck-danger:#c84242;--ck-warn:#a56f24;--ck-shadow:0 14px 38px -20px rgba(60,44,90,.28)}
.czo .invoice-ambience,.czo .invoice-card-glow{display:none}
.czo .invoice-shell.receipt-card{background:transparent;border:0;box-shadow:none;border-radius:0;overflow:visible;padding:0}
.czo *,.czo *::before,.czo *::after{box-sizing:border-box}
.czo button,.czo input,.czo a{font-family:inherit}
.czo :focus-visible{outline:2px solid var(--ck-accent);outline-offset:2px;border-radius:6px}

/* ---- top line ---- */
.ck-topline{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.ck-back{display:inline-flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;color:var(--ck-muted);text-decoration:none;padding:8px 13px;border:1px solid var(--ck-line);border-radius:11px;background:var(--ck-surf);transition:border-color .18s,color .18s}
.ck-back svg{transform:rotate(180deg)}
.ck-back:hover{border-color:var(--ck-accent);color:var(--ck-lavender)}
.ck-topline-right{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.ck-seal{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:700;letter-spacing:.04em;color:var(--ck-muted)}
.ck-lang{display:inline-flex;border:1px solid var(--ck-line);border-radius:999px;padding:3px;background:var(--ck-surf)}
.ck-lang-btn{border:0;background:transparent;color:var(--ck-muted);font-size:11.5px;font-weight:800;letter-spacing:.02em;padding:5px 13px;border-radius:999px;cursor:pointer;transition:background .18s,color .18s}
.ck-lang-btn.is-active{background:var(--ck-accent);color:#221638}

/* ---- heading ---- */
.ck-head{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;flex-wrap:wrap;padding:6px 2px 2px}
.ck-kicker{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:700;letter-spacing:.03em;color:var(--ck-lavender);margin-bottom:8px}
.ck-kicker svg{color:var(--ck-accent)}
.ck-title{font-size:clamp(28px,3.4vw,36px);line-height:1.12;letter-spacing:-.03em;font-weight:750;margin:0 0 8px}
.ck-subtitle{font-size:14.5px;line-height:1.65;color:var(--ck-muted);max-width:600px;margin:0}
.ck-head-badges{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ck-chip{font-size:11px;font-weight:700;letter-spacing:.04em;border-radius:999px;padding:6px 12px;border:1px solid var(--ck-line);color:var(--ck-muted);background:var(--ck-surf)}
.ck-chip-demo{color:var(--ck-lavender);border-color:var(--ck-accent);background:var(--ck-accent-bg)}
.ck-status{display:inline-flex;align-items:center;gap:8px;font-size:11px;font-weight:800;letter-spacing:.05em;border-radius:999px;padding:7px 13px;border:1px solid var(--ck-line)}
.ck-status-dot{width:8px;height:8px;border-radius:50%;background:currentColor}
.ck-status-ok{color:var(--ck-ok);background:color-mix(in srgb,var(--ck-ok) 12%,transparent);border-color:color-mix(in srgb,var(--ck-ok) 40%,transparent)}
.ck-status-no{color:var(--ck-danger);background:color-mix(in srgb,var(--ck-danger) 12%,transparent);border-color:color-mix(in srgb,var(--ck-danger) 40%,transparent)}
.ck-status-wait{color:var(--ck-warn);background:color-mix(in srgb,var(--ck-warn) 12%,transparent);border-color:color-mix(in srgb,var(--ck-warn) 40%,transparent)}
.ck-status-pend{color:var(--ck-lavender);background:var(--ck-accent-bg);border-color:var(--ck-accent)}

/* ---- stepper ---- */
.ck-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;list-style:none;margin:0;padding:0;position:relative}
.ck-step{position:relative;display:flex;align-items:center;gap:12px;min-width:0;padding:13px 15px;border:1px solid var(--ck-line);border-radius:14px;background:var(--ck-surf)}
.ck-step::before{content:"";position:absolute;top:28px;left:-12px;width:12px;height:2px;background:var(--ck-line-soft)}
.ck-step:first-child::before{display:none}
.ck-dot{display:grid;place-items:center;width:34px;height:34px;border-radius:50%;flex-shrink:0;background:var(--ck-surf-2);color:var(--ck-muted);border:1px solid var(--ck-line);position:relative;z-index:1}
.ck-step-txt{min-width:0}
.ck-step-txt strong{display:block;font-size:13px;font-weight:700;color:var(--ck-text)}
.ck-step-txt small{display:block;font-size:12px;color:var(--ck-muted);margin-top:2px;overflow-wrap:anywhere}
.ck-step.is-done .ck-dot{background:var(--ck-accent);border-color:var(--ck-accent);color:#221638}
.ck-step.is-current{border-color:var(--ck-accent);background:var(--ck-accent-bg)}
.ck-step.is-current .ck-dot{color:var(--ck-lavender);border-color:var(--ck-accent)}

/* ---- grid ---- */
.ck-grid{display:grid;grid-template-columns:minmax(0,11fr) minmax(0,9fr);gap:20px;align-items:start}
.ck-card{padding:24px;border:1px solid var(--ck-line);border-radius:16px;background:var(--ck-surf);box-shadow:var(--ck-shadow);min-width:0}
.ck-pay{position:sticky;top:16px;display:flex;flex-direction:column}
.ck-card-head{margin-bottom:16px}
.ck-card-title{font-size:17px;font-weight:750;letter-spacing:-.02em;margin:0}

/* ---- reference / invoice number ---- */
.ck-ref{display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--ck-line);border-radius:12px;background:var(--ck-surf-2);margin-bottom:22px}
.ck-ref-label{font-size:12px;color:var(--ck-muted);font-weight:700}
.ck-ref-value{font-size:14px;font-weight:700;letter-spacing:.01em;overflow-wrap:anywhere;margin-left:auto}
.ck-icon-btn{display:grid;place-items:center;width:32px;height:32px;border:1px solid var(--ck-line);border-radius:9px;background:var(--ck-surf);color:var(--ck-muted);cursor:pointer;transition:color .18s,border-color .18s}
.ck-icon-btn:hover{color:var(--ck-lavender);border-color:var(--ck-accent)}

/* ---- facts / sections ---- */
.ck-section + .ck-section{margin-top:22px}
.ck-section-title{font-size:12.5px;font-weight:750;letter-spacing:.02em;text-transform:none;color:var(--ck-lavender);margin:0 0 6px}
.ck-facts{margin:0}
.ck-fact{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:9px 0}
.ck-fact + .ck-fact{border-top:1px solid var(--ck-line-soft)}
.ck-fact dt{font-size:13px;color:var(--ck-muted);flex:0 0 40%;padding-top:1px}
.ck-fact dd{font-size:13.5px;font-weight:600;text-align:right;overflow-wrap:anywhere;min-width:0;margin:0}
.ck-fact-total dd{font-size:18px;font-weight:800;letter-spacing:-.02em;color:var(--ck-text)}
.ck-status-txt.is-paid{color:var(--ck-ok)}
.ck-status-txt.is-cancelled{color:var(--ck-danger)}
.ck-games{display:grid;gap:8px;padding-top:12px;font-size:12.5px;color:var(--ck-muted)}
.ck-games-list{display:flex;flex-wrap:wrap;gap:6px}
.ck-game-chip{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--ck-line);background:var(--ck-surf-2);color:var(--ck-text);border-radius:9px;padding:5px 10px;font-size:12.5px}
.ck-game-chip svg{color:var(--ck-ok)}
.ck-desc{font-size:12.5px;line-height:1.7;color:var(--ck-muted);overflow-wrap:anywhere;padding-top:12px;margin:0}
.ck-assure{display:flex;gap:12px;padding:13px 14px;border:1px solid var(--ck-line);border-radius:12px;background:var(--ck-surf-2);margin-top:22px}
.ck-assure>svg{flex-shrink:0;margin-top:2px;color:var(--ck-accent)}
.ck-assure strong{display:block;font-size:13px;color:var(--ck-lavender)}
.ck-assure p{margin:3px 0 0;font-size:12.5px;line-height:1.6;color:var(--ck-muted)}

/* ---- pay panel: total ---- */
.ck-total{position:relative;overflow:hidden;padding:20px 22px;border-radius:14px;background:linear-gradient(140deg,var(--ck-accent-bg),transparent 62%),var(--ck-surf-2);border:1px solid var(--ck-line);margin-bottom:20px}
.ck-total-label{display:inline-flex;align-items:center;gap:7px;font-size:13px;color:var(--ck-muted)}
.ck-total-label svg{color:var(--ck-accent)}
.ck-total-amount{display:block;font-size:clamp(32px,4vw,40px);font-weight:800;letter-spacing:-.04em;line-height:1.12;font-variant-numeric:tabular-nums;margin:4px 0 10px}
.ck-total-amount small{font-size:.6em;font-weight:700;margin-right:4px;color:var(--ck-muted)}
.ck-total-state{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;color:var(--ck-ok)}

/* ---- pay area: methods, terms, buttons ---- */
.ck-payarea{margin-top:4px}
.ck-eyebrow{display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:750;letter-spacing:.02em;color:var(--ck-lavender);margin-bottom:12px}
.ck-eyebrow svg{color:var(--ck-accent)}
.ck-payarea>p,.ck-payarea>small{font-size:13.5px;line-height:1.65;color:var(--ck-muted);margin:0 0 14px}
.ck-expiry{display:block;font-size:12.5px;color:var(--ck-muted);margin-top:10px;text-align:center}
.ck-methods{border:0;padding:0;margin:0 0 18px;min-width:0;display:grid;gap:10px}
.ck-methods legend{font-size:12px;color:var(--ck-muted);font-weight:700;margin-bottom:6px}
.ck-method{position:relative;display:flex;align-items:center;gap:13px;padding:14px 15px;border:1px solid var(--ck-line);border-radius:13px;background:var(--ck-surf-2);cursor:pointer;transition:border-color .18s,background .18s,box-shadow .18s;margin:0}
.ck-method:hover{border-color:var(--ck-accent)}
.ck-method.is-disabled{opacity:.55;cursor:not-allowed}
.ck-method.is-disabled:hover{border-color:var(--ck-line)}
.ck-method:has(input:checked){border-color:var(--ck-accent);background:var(--ck-accent-bg);box-shadow:0 0 0 1px var(--ck-accent)}
.ck-method input{position:absolute;width:1px;height:1px;opacity:0}
.ck-method-icon{display:grid;place-items:center;width:44px;height:44px;border-radius:12px;background:var(--ck-surf);color:var(--ck-accent);flex-shrink:0}
.ck-method-copy{flex:1;min-width:0}
.ck-method-copy strong{display:block;font-size:14px;color:var(--ck-text)}
.ck-method-copy>small{display:block;font-size:12.5px;color:var(--ck-muted);margin-top:3px}
.ck-coming-tag{display:inline-block;font-size:9px;letter-spacing:.06em;color:var(--ck-accent);margin-left:6px;vertical-align:middle}
.ck-method-check{display:grid;place-items:center;width:24px;height:24px;border:1px solid var(--ck-line);border-radius:50%;flex-shrink:0;color:#221638}
.ck-method-check svg{opacity:0}
.ck-method:has(input:checked) .ck-method-check{background:var(--ck-accent);border-color:var(--ck-accent)}
.ck-method:has(input:checked) .ck-method-check svg{opacity:1}

.ck-terms{padding:15px 16px;border:1px solid var(--ck-line);border-radius:13px;background:var(--ck-surf-2);margin:0 0 16px}
.ck-terms-consent{position:relative;display:grid;grid-template-columns:20px minmax(0,1fr);align-items:flex-start;gap:12px;cursor:pointer;font-size:13.5px;line-height:1.55;margin:0}
.ck-terms-consent input{position:absolute;width:20px;height:20px;opacity:0;margin:0;inset:0 auto auto 0}
.ck-consent-mark{display:grid;place-items:center;width:20px;height:20px;border:1px solid var(--ck-line);border-radius:6px;background:var(--ck-surf);color:transparent;transition:background .15s,border-color .15s}
.ck-terms-consent input:checked+.ck-consent-mark{background:var(--ck-accent);border-color:var(--ck-accent);color:#221638}
.ck-terms-details{margin:10px 0 0 32px;font-size:12.5px;color:var(--ck-muted)}
.ck-terms-details summary{display:flex;align-items:center;gap:6px;list-style:none;cursor:pointer;color:var(--ck-accent);font-weight:700;width:fit-content}
.ck-terms-details summary::-webkit-details-marker{display:none}
.ck-terms-details ul{padding-left:17px;list-style:disc;margin:8px 0 0;line-height:1.65}
.ck-terms-details li+li{margin-top:6px}
.ck-field-error{color:var(--ck-danger);font-size:12.5px;margin-top:8px}

.ck-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:12px;font-size:14px;font-weight:700;padding:13px 18px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .18s,border-color .18s,box-shadow .18s,opacity .18s;white-space:normal}
.ck-btn-primary{background:var(--ck-accent);color:#221638;min-height:52px;box-shadow:0 8px 20px -10px var(--ck-accent)}
.ck-btn-primary:hover{background:var(--ck-accent-strong)}
.ck-btn-ghost{background:var(--ck-surf);border-color:var(--ck-line);color:var(--ck-text)}
.ck-btn-ghost:hover{border-color:var(--ck-accent);color:var(--ck-lavender)}
.ck-btn-full{width:100%}
.ck-btn.is-submitting{pointer-events:none;opacity:.7}
.ck-help{font-size:12.5px;line-height:1.6;color:var(--ck-muted);margin:10px 0 0;text-align:center}
.ck-payarea:has(.ck-terms-consent input:not(:checked)) .ck-submit{opacity:.5;box-shadow:none;cursor:not-allowed}

/* ---- paid key ---- */
.ck-notice{display:flex;gap:12px;padding:14px 15px;border:1px solid var(--ck-line);border-radius:13px;background:var(--ck-surf-2);margin-top:16px;font-size:13px;color:var(--ck-text)}
.ck-notice>svg{flex-shrink:0;margin-top:2px;color:var(--ck-accent)}
.ck-notice strong{display:block;font-size:13px}
.ck-notice p{margin:4px 0 0;font-size:12.5px;line-height:1.6;color:var(--ck-muted)}
.ck-notice p .ck-btn{margin-top:10px}
.ck-notice.is-warn{border-color:color-mix(in srgb,var(--ck-warn) 45%,transparent);background:color-mix(in srgb,var(--ck-warn) 10%,transparent)}
.ck-notice.is-warn>svg{color:var(--ck-warn)}
.ck-cancel summary{list-style:none;cursor:pointer;color:var(--ck-muted);font-weight:700;font-size:13px}
.ck-cancel summary::-webkit-details-marker{display:none}
.ck-cancel summary:hover{color:var(--ck-lavender)}
.ck-cancel form{margin-top:10px}
.ck-paid-key{padding:18px;border-radius:13px;border:1px solid var(--ck-line);background:var(--ck-surf-2);margin-top:16px}
.ck-key-value{display:block;font-family:'Cascadia Mono','Consolas',ui-monospace,monospace;font-size:15px;font-weight:700;letter-spacing:.02em;overflow-wrap:anywhere;user-select:all;background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:10px;padding:12px 14px;margin:10px 0}
.ck-key-actions{display:flex;flex-wrap:wrap;gap:10px}
.ck-key-actions .ck-btn{flex:1;min-width:150px}

/* ---- confirmation / safety ---- */
.ck-confirm{display:flex;align-items:center;gap:14px;padding:15px 17px;border:1px solid var(--ck-line);border-radius:13px;background:var(--ck-surf)}
.ck-confirm-dot{width:10px;height:10px;border-radius:50%;background:var(--ck-accent);flex-shrink:0;animation:ckPulse 1.6s infinite}
@keyframes ckPulse{0%,100%{opacity:1}50%{opacity:.35}}
.ck-confirm-copy{flex:1;min-width:0}
.ck-confirm-copy strong{display:block;font-size:13px;color:var(--ck-text)}
.ck-confirm-copy p{margin:2px 0 0;font-size:12.5px;line-height:1.55;color:var(--ck-muted)}
.ck-text-btn{border:0;background:transparent;color:var(--ck-accent);font-weight:700;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.ck-text-btn:hover{color:var(--ck-lavender)}
.ck-safety{display:flex;align-items:center;gap:8px;justify-content:center;font-size:12.5px;color:var(--ck-muted);text-align:center}
.ck-safety svg{color:var(--ck-accent);flex-shrink:0}

/* ---- responsive ---- */
@media(max-width:940px){.ck-grid{grid-template-columns:1fr}.ck-pay{position:static;grid-row:1}}
@media(max-width:600px){.ck-page{padding:0 14px 32px}.ck-steps{grid-template-columns:1fr;gap:8px}.ck-step::before{display:none}.ck-card{padding:18px}.ck-head{align-items:flex-start}.ck-head-badges{width:100%}.ck-key-actions{flex-direction:column}}
@media(max-width:420px){.ck-fact{flex-wrap:wrap;gap:4px}.ck-fact dt{flex:0 0 100%}.ck-fact dd{width:100%;text-align:left}}
@media(prefers-reduced-motion:reduce){.ck-confirm-dot{animation:none}.ck-btn,.ck-back,.ck-method,.ck-lang-btn,.ck-icon-btn{transition:none}}
</style>

<script>
(function () {
    var KEY = 'co_checkout_lang';
    var lang = null;
    try { lang = window.localStorage.getItem(KEY); } catch (e) {}
    if (lang !== 'id' && lang !== 'en') lang = 'en';
    function apply(l) {
        document.querySelectorAll('.i18n').forEach(function (el) {
            var t = el.getAttribute('data-' + l);
            if (t !== null && t !== '') el.textContent = t;
        });
        document.querySelectorAll('[data-set-lang]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-set-lang') === l);
        });
    }
    apply(lang);
    document.querySelectorAll('[data-set-lang]').forEach(function (b) {
        b.addEventListener('click', function () {
            var next = b.getAttribute('data-set-lang');
            if (next === lang) return;
            lang = next;
            try { window.localStorage.setItem(KEY, lang); } catch (e) {}
            apply(lang);
        });
    });
})();
</script>
</x-public-layout>




