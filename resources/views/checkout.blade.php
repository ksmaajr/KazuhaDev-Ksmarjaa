<x-public-layout title="Checkout">
@php
    $isPaid = $order->status === 'paid';
    $isCancelled = $order->status === 'cancelled';
    $awaitingGateway = in_array($order->gateway_status, ['creating','uncertain','pending']);
    $invoiceState = $isPaid ? 'success' : ($isCancelled ? 'cancelled' : ($awaitingGateway ? 'processing' : 'pending'));
    $renew = $order->purpose === 'renewal';
@endphp
<div class="receipt-wrap invoice-experience checkout-studio czo" data-invoice-state="{{ $invoiceState }}" data-payment-watch="{{ route('checkout.status',$order) }}" data-order-status="{{ $order->status }}" data-gateway-status="{{ $order->gateway_status }}">

    <div class="co-topbar">
        <a class="co-back" href="{{ $renew?route('member.renew'):route('shop') }}"><x-icon name="arrow" size="15"/><span class="i18n" data-en="{{ $renew?'Renewal options':'Back to packages' }}" data-id="{{ $renew?'Pilihan perpanjangan':'Kembali ke paket' }}">{{ $renew?'Renewal options':'Back to packages' }}</span></a>
        <div class="co-topbar-right">
            <div class="co-lang" role="group" aria-label="Language">
                <button type="button" class="lang-btn" data-set-lang="en">EN</button>
                <button type="button" class="lang-btn" data-set-lang="id">ID</button>
            </div>
            <span class="co-security"><x-icon name="lock" size="13"/> KAZUHADEV CHECKOUT</span>
        </div>
    </div>

    <section class="co-hero">
        <div class="co-status-row">
            <span class="co-brand-chip">CHECKOUT</span>
            <span class="co-status-pill co-status-{{ $isPaid?'ok':($isCancelled?'no':($awaitingGateway?'wait':'pend')) }}"><i aria-hidden="true"></i><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?'SANDBOX / DEMO':($isPaid?'PAYMENT SUCCESSFUL':($isCancelled?'CANCELLED':($awaitingGateway?'WAITING FOR GATEWAY':'PENDING PAYMENT'))) }}" data-id="{{ $order->gateway_mode==='sandbox'?'SANDBOX / DEMO':($isPaid?'PEMBAYARAN BERHASIL':($isCancelled?'DIBATALKAN':($awaitingGateway?'MENUNGGU GATEWAY':'MENUNGGU PEMBAYARAN'))) }}">{{ $order->gateway_mode==='sandbox'?'SANDBOX / DEMO':($isPaid?'PAYMENT SUCCESSFUL':($isCancelled?'CANCELLED':($awaitingGateway?'WAITING FOR GATEWAY':'PENDING PAYMENT'))) }}</span></span>
        </div>

        <div class="co-hero-body">
            @if($isPaid)
                <div class="co-hero-icon ok"><svg viewBox="0 0 72 72" fill="none" aria-hidden="true"><circle cx="36" cy="36" r="31"/><path d="m22 36 10 10 19-21"/></svg></div>
                <div class="co-hero-copy">
                    <span class="co-eyebrow i18n" data-en="{{ $order->gateway_mode==='sandbox'?'SANDBOX CONFIRMED':'PAYMENT VERIFIED' }}" data-id="{{ $order->gateway_mode==='sandbox'?'SANDBOX CONFIRMED':'PAYMENT VERIFIED' }}">{{ $order->gateway_mode==='sandbox'?'SANDBOX CONFIRMED':'PAYMENT VERIFIED' }}</span>
                    <h1><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi demo diperpanjang.':'Simulasi berhasil.'):($renew?'Akses Anda diperpanjang.':'Pembayaran berhasil.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}</span></h1>
                    <p><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi ditambahkan pada key demo yang sama. Tidak ada pendapatan riil.':'Transaksi demo terverifikasi. Key demo hanya untuk pengujian portal member; tidak ada pendapatan riil.'):($renew?'Durasi ditambahkan pada key yang sama. HWID dan akses game tetap.':'Key baru Anda siap digunakan. Masa berlaku dimulai saat aktivasi pertama.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}</span></p>
                </div>
            @elseif($isCancelled)
                <div class="co-hero-icon no"><x-icon name="ban" size="30"/></div>
                <div class="co-hero-copy">
                    <span class="co-eyebrow i18n" data-en="ORDER CANCELLED" data-id="ORDER CANCELLED">ORDER CANCELLED</span>
                    <h1><span class="i18n" data-en="Order cancelled." data-id="Pesanan dibatalkan.">Order cancelled.</span></h1>
                    <p>{{ $order->cancellation_reason ?: '' }}</p>
                </div>
            @else
                <div class="co-hero-icon {{ $awaitingGateway?'wait':'pend' }}"><x-icon :name="$awaitingGateway ? 'clock' : 'wallet'" size="30"/></div>
                <div class="co-hero-copy">
                    <span class="co-eyebrow i18n" data-en="{{ in_array($order->gateway_status,['uncertain','creating'])?'WAITING FOR RECONCILIATION':'PAYMENT / SECURE CHECKOUT' }}" data-id="{{ in_array($order->gateway_status,['uncertain','creating'])?'WAITING FOR RECONCILIATION':'PAYMENT / SECURE CHECKOUT' }}">{{ in_array($order->gateway_status,['uncertain','creating'])?'WAITING FOR RECONCILIATION':'PAYMENT / SECURE CHECKOUT' }}</span>
                    <h1><span class="i18n" data-en="{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}" data-id="{{ in_array($order->gateway_status,['failed','expired'])?'Pembayaran belum selesai.':(in_array($order->gateway_status,['uncertain','creating'])?'Memastikan pembayaran Anda.':'Selesaikan pembayaran.') }}">{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}</span></h1>
                    <p><span class="i18n" data-en="{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}" data-id="{{ in_array($order->gateway_status,['uncertain','creating'])?'Pesanan tersimpan. Jangan membuat pembayaran ulang; tunggu konfirmasi gateway atau hubungi admin dengan nomor pesanan.':'Pilih metode pembayaran. Status diperbarui otomatis setelah gateway mengonfirmasi.' }}">{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}</span></p>
                </div>
            @endif
        </div>

        <ol class="co-progress" aria-label="Payment steps">
            <li class="is-done"><span class="co-step-ico"><x-icon name="check" size="15"/></span><div class="co-step-txt"><strong class="i18n" data-en="Invoice created" data-id="Invoice dibuat">Invoice created</strong><small class="i18n" data-en="Order saved" data-id="Pesanan tersimpan">Order saved</small></div></li>
            <li class="{{ $isPaid?'is-done':($isCancelled?'':'is-current') }}"><span class="co-step-ico"><x-icon :name="$isPaid ? 'check' : 'wallet'" size="15"/></span><div class="co-step-txt"><strong class="i18n" data-en="Payment" data-id="Pembayaran">Payment</strong><small class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Choose & pay') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Pilih & selesaikan') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Choose & pay') }}</small></div></li>
            <li class="{{ $isPaid?'is-done':'' }}"><span class="co-step-ico"><x-icon name="key" size="15"/></span><div class="co-step-txt"><strong class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}" data-id="{{ $order->gateway_mode==='sandbox'?'Hasil simulasi':'Akses lisensi' }}">{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}</strong><small class="i18n" data-en="{{ $isPaid?($order->gateway_mode==='sandbox'?'Demo complete':'Access available'):'After confirmation' }}" data-id="{{ $isPaid?($order->gateway_mode==='sandbox'?'Demo selesai':'Akses tersedia'):'Setelah konfirmasi' }}">{{ $isPaid?($order->gateway_mode==='sandbox'?'Demo complete':'Access available'):'After confirmation' }}</small></div></li>
        </ol>
    </section>

    <div class="co-grid">
        <section class="co-card co-summary" aria-label="Order summary">
            <h2 class="co-title"><span><x-icon name="receipt" size="18"/></span><span class="i18n" data-en="Order details" data-id="Detail pesanan">Order details</span></h2>
            <div class="co-invnum">
                <span class="co-invnum-label i18n" data-en="Invoice number" data-id="Nomor invoice">Invoice number</span>
                <code>{{ $order->number }}</code>
                <button type="button" class="co-icon-btn" data-copy="{{ $order->number }}" aria-label="Copy invoice number"><x-icon name="copy" size="16"/></button>
            </div>

            <div class="co-group">
                <span class="co-caption">01 / <span class="i18n" data-en="BUYER" data-id="INFORMASI PEMBELI">BUYER</span></span>
                <dl class="co-facts">
                    <div class="co-fact"><dt><x-icon name="user" size="15"/><span class="i18n" data-en="Owner name" data-id="Nama pemilik">Owner name</span></dt><dd>{{ $order->member_name }}</dd></div>
                    <div class="co-fact"><dt><span class="i18n" data-en="Contact" data-id="Kontak">Contact</span></dt><dd>{{ $order->customer_contact ?: '—' }}</dd></div>
                    <div class="co-fact"><dt><span class="i18n" data-en="Email" data-id="Email">Email</span></dt><dd>{{ $order->customer_email ?: '—' }}</dd></div>
                </dl>
            </div>

            <div class="co-group">
                <span class="co-caption">02 / <span class="i18n" data-en="LICENSE" data-id="INFORMASI LISENSI">LICENSE</span></span>
                <dl class="co-facts">
                    @foreach([
                        ['package','Package',$order->product_name],
                        ['shopping','Type',$renew?'Renew same key':'New key purchase'],
                        ['clock','Duration',\App\Support\LicenseDuration::label($order->duration_seconds ?? $order->days*86400)],
                        ['key','Activation',$renew?'After verified payment':'From first activation'],
                    ] as [$icon,$label,$value])<div class="co-fact"><dt><x-icon :name="$icon" size="15"/><span class="i18n" data-en="{{ $label }}" data-id="{{ $label }}">{{ $label }}</span></dt><dd>{{ $value }}</dd></div>@endforeach
                    @if($order->target_key_hint)<div class="co-fact"><dt><x-icon name="key" size="15"/><span class="i18n" data-en="Target key" data-id="Key tujuan">Target key</span></dt><dd>{{ $order->target_key_hint }}</dd></div>@endif
                </dl>
                @if(!empty($order->game_snapshot))<div class="co-games"><span class="i18n" data-en="Games in package" data-id="Game dalam paket">Games in package</span><div>@foreach($order->game_snapshot as $game)<span class="co-game-chip"><x-icon name="check" size="13"/> {{ $game['name'] ?? $game['code'] ?? 'Game' }}</span>@endforeach</div></div>@endif
                @if($order->product_description)<p class="co-desc">{{ $order->product_description }}</p>@endif
            </div>

            <div class="co-group">
                <span class="co-caption">03 / <span class="i18n" data-en="TRANSACTION" data-id="INFORMASI TRANSAKSI">TRANSACTION</span></span>
                <dl class="co-facts">
                    <div class="co-fact"><dt><x-icon name="wallet" size="15"/><span class="i18n" data-en="Method" data-id="Metode">Method</span></dt><dd>{{ $order->payment_provider ? $order->payment_provider.' · '.strtoupper($order->payment_method) : '—' }}</dd></div>
                    <div class="co-fact"><dt><span class="i18n" data-en="Order status" data-id="Status pesanan">Order status</span></dt><dd class="co-status {{ $isPaid?'ok':($isCancelled?'no':'') }}"><span class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Menunggu pembayaran') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}</span></dd></div>
                    <div class="co-fact"><dt><span class="i18n" data-en="Mode" data-id="Mode transaksi">Mode</span></dt><dd>{{ ($order->gateway_mode ?: $gatewayMode)==='sandbox' ? 'Sandbox / Demo' : 'Production' }}</dd></div>
                    <div class="co-fact"><dt><x-icon name="calendar" size="15"/><span class="i18n" data-en="Created" data-id="Dibuat">Created</span></dt><dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                    @if($order->gateway_expires_at && !$isPaid && !$isCancelled)<div class="co-fact"><dt><span class="i18n" data-en="Payment deadline" data-id="Batas pembayaran">Payment deadline</span></dt><dd>{{ $order->gateway_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                    @if($order->paid_at)<div class="co-fact"><dt><span class="i18n" data-en="Paid" data-id="Dibayar">Paid</span></dt><dd>{{ $order->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                    @if($order->issuedLicense)<div class="co-fact"><dt><span class="i18n" data-en="Registered key" data-id="Key terdaftar">Registered key</span></dt><dd>{{ $order->issuedLicense->key_hint }}</dd></div>@endif
                    <div class="co-fact co-total"><dt><span class="i18n" data-en="Invoice total" data-id="Total invoice">Invoice total</span></dt><dd>Rp {{ number_format($order->amount,0,',','.') }}</dd></div>
                </dl>
            </div>

            <div class="co-assure"><x-icon name="shield" size="19"/><div><strong class="i18n" data-en="Confirmed by server" data-id="Konfirmasi dari server">Confirmed by server</strong><p class="i18n" data-en="Amount follows the invoice. Paid status is only processed after verified payment." data-id="Nominal mengikuti invoice. Status lunas hanya diproses setelah pembayaran terverifikasi.">Amount follows the invoice. Paid status is only processed after verified payment.</p></div></div>
        </section>

        <section class="co-card co-pay" aria-label="Payment">
            <h2 class="co-title"><span><x-icon name="wallet" size="18"/></span><span class="i18n" data-en="{{ $isPaid?'Payment result':'Payment method' }}" data-id="{{ $isPaid?'Hasil pembayaran':'Metode & pembayaran' }}">{{ $isPaid?'Payment result':'Payment method' }}</span></h2>

            <div class="co-total">
                <div class="co-total-kicker">KAZUHADEV <span>/</span> INVOICE</div>
                <span class="co-total-label"><x-icon name="wallet" size="14"/> <span class="i18n" data-en="{{ $isPaid?'Total paid':'Invoice total' }}" data-id="{{ $isPaid?'Total pembayaran':'Total invoice' }}">{{ $isPaid?'Total paid':'Invoice total' }}</span></span>
                <strong class="co-total-amount"><small>Rp</small> {{ number_format($order->amount,0,',','.') }}</strong>
                <div class="co-total-state"><x-icon :name="$isPaid ? 'check' : 'clock'" size="13"/><span class="i18n" data-en="{{ $isPaid?($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified'):($isCancelled?'Order cancelled':'Not paid yet') }}" data-id="{{ $isPaid?($order->gateway_mode==='sandbox'?'Terkonfirmasi · simulasi':'Lunas · terverifikasi'):($isCancelled?'Pesanan dibatalkan':'Belum dibayar') }}">{{ $isPaid?($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified'):($isCancelled?'Order cancelled':'Not paid yet') }}</span></div>
            </div>

            @if($isPaid && $order->issuedLicense)
                @if($order->purpose === 'purchase' && $order->gateway_mode !== 'sandbox')
                    <div class="co-notice"><div><strong>How was your purchase?</strong><p>Leaving a review is optional and does not affect your license or account linking.</p><a class="co-btn ghost" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ config('discord.review_channel_id') }}">Leave a Review</a></div></div>
                @endif
                @if($order->purpose === 'purchase' && $order->guest_token_hash && !$order->issuedLicense->revoked_at)
                    <form method="post" action="{{ route('checkout.discord', $order->number) }}">
                        @csrf
                        <button type="submit" class="co-btn primary full"><x-icon name="link" size="16"/> <span class="i18n" data-en="Link Discord" data-id="Tautkan Discord">Link Discord</span></button>
                        <p class="co-help i18n" data-en="After linking, your member dashboard and renewal options appear on Discord." data-id="Setelah akun tertaut, dashboard member dan opsi perpanjangan akan muncul di Discord.">After linking, your member dashboard and renewal options appear on Discord.</p>
                    </form>
                @endif
                <div class="co-paid-key">
                    <span class="co-eyebrow"><x-icon name="key" size="15"/> <span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?'DEMO LICENSE KEY':($renew?'YOUR KEY STAYS THE SAME':'YOUR LICENSE KEY') }}" data-id="{{ $order->gateway_mode==='sandbox'?'LICENSE KEY DEMO':($renew?'KEY ANDA TETAP SAMA':'LICENSE KEY ANDA') }}">{{ $order->gateway_mode==='sandbox'?'DEMO LICENSE KEY':($renew?'YOUR KEY STAYS THE SAME':'YOUR LICENSE KEY') }}</span></span>
                    <code>{{ $order->issuedLicense->key_value }}</code>
                    @if($order->gateway_mode==='sandbox')<p class="co-help i18n" data-en="Demo key is only for member-portal login; it has no production game access." data-id="Key demo hanya untuk login portal member, tanpa akses game produksi.">Demo key is only for member-portal login; it has no production game access.</p>@endif
                    <div class="co-key-actions">
                        <button type="button" class="co-btn ghost" data-copy="{{ $order->issuedLicense->key_value }}"><x-icon name="copy" size="15"/> <span class="i18n" data-en="Copy key" data-id="Salin key">Copy key</span></button>
                        <a class="co-btn primary" href="{{ route('member.login') }}"><x-icon name="device" size="15"/> <span class="i18n" data-en="Open member portal" data-id="Buka portal member">Open member portal</span> <x-icon name="arrow" size="15"/></a>
                    </div>
                </div>
            @elseif($isPaid)
                <div class="co-notice"><x-icon name="check" size="20"/><div><strong class="i18n" data-en="Payment simulation complete" data-id="Simulasi pembayaran selesai">Payment simulation complete</strong><p class="i18n" data-en="No production access or real revenue is generated by this simulation." data-id="Tidak ada akses produksi atau pemasukan riil dari simulasi ini.">No production access or real revenue is generated by this simulation.</p></div></div>
                <a class="co-btn primary full" href="{{ route('member.login') }}"><x-icon name="user" size="17"/> <span class="i18n" data-en="Sign in to member portal" data-id="Masuk ke portal member">Sign in to member portal</span> <x-icon name="arrow" size="17"/></a>
                <p class="co-help i18n" data-en="Use your active license key to sign in." data-id="Gunakan license key aktif untuk masuk ke akun member.">Use your active license key to sign in.</p>
            @elseif($order->status==='pending')
                @if($order->gateway_payment_url && $order->gateway_status==='pending')
                    <div class="co-payarea">
                        <span class="co-eyebrow"><x-icon name="receipt" size="14"/> <span class="i18n" data-en="INVOICE READY" data-id="INVOICE SIAP">INVOICE READY</span></span>
                        <p class="i18n" data-en="Continue to the QRIS payment page. Reuse the same invoice if the payment page is closed." data-id="Lanjutkan ke halaman pembayaran QRIS. Gunakan invoice yang sama jika halaman pembayaran tertutup.">Continue to the QRIS payment page. Reuse the same invoice if the payment page is closed.</p>
                        <a class="co-btn primary full" href="{{ $order->gateway_payment_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="wallet" size="16"/> <span class="i18n" data-en="Continue QRIS payment" data-id="Lanjutkan pembayaran QRIS">Continue QRIS payment</span> <x-icon name="arrow" size="17"/></a>
                        <small class="i18n" data-en="Expires {{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'with the invoice' }} WIB" data-id="Kedaluwarsa {{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'mengikuti invoice' }} WIB">Expires {{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'with the invoice' }} WIB</small>
                    </div>
                @elseif(!$order->gateway_status && $gatewayReady)
                    <form class="co-payarea" method="post" action="{{ route('checkout.payment',$order) }}" data-once>
                        @csrf
                        <span class="co-eyebrow"><x-icon name="wallet" size="14"/> <span class="i18n" data-en="CHOOSE PAYMENT METHOD" data-id="PILIH METODE PEMBAYARAN">CHOOSE PAYMENT METHOD</span></span>
                        <fieldset class="co-methods">
                            <legend class="i18n" data-en="Payment method" data-id="Metode pembayaran">Payment method</legend>
                            <label class="co-method">
                                <input type="radio" name="method" value="QRIS" checked required>
                                <span class="co-method-icon"><x-icon name="wallet" size="24"/></span>
                                <span class="co-method-copy"><strong class="i18n" data-en="QRIS Indonesia" data-id="QRIS Indonesia">QRIS Indonesia</strong><small class="i18n" data-en="Scan the QR code with any payment app" data-id="Scan kode QR dari aplikasi pembayaran apa pun">Scan the QR code with any payment app</small></span>
                                <span class="co-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                            </label>
                            <label class="co-method is-disabled" aria-disabled="true" title="Coming soon">
                                <input type="radio" name="method" value="paypal" disabled>
                                <span class="co-method-icon"><x-icon name="device" size="24"/></span>
                                <span class="co-method-copy"><strong>PayPal <small class="co-demo-tag">COMING SOON</small></strong><small class="i18n" data-en="Not available yet" data-id="Belum tersedia">Not available yet</small></span>
                                <span class="co-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                            </label>
                        </fieldset>

                        <div class="co-terms">
                            <label class="co-terms-consent">
                                <input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
                                <span class="co-consent-mark" aria-hidden="true"><x-icon name="check" size="13"/></span>
                                <span class="co-consent-copy i18n" data-en="I agree to the applicable terms & conditions." data-id="Saya menyetujui syarat & ketentuan yang berlaku.">I agree to the applicable terms & conditions.</span>
                            </label>
                            <details class="co-terms-details">
                                <summary><span class="i18n" data-en="Read T&C" data-id="Baca S&K">Read T&C</span> <span aria-hidden="true">↗</span></summary>
                                <ul>
                                    <li class="i18n" data-en="Make sure the package, duration and buyer details are correct before continuing." data-id="Pastikan paket, durasi, dan data pembeli sudah benar sebelum melanjutkan.">Make sure the package, duration and buyer details are correct before continuing.</li>
                                    <li class="i18n" data-en="The license covers a single device; new-key validity starts at first activation." data-id="Lisensi berlaku untuk satu perangkat; masa berlaku key baru dimulai saat aktivasi pertama.">The license covers a single device; new-key validity starts at first activation.</li>
                                    <li class="i18n" data-en="License renewals follow verified payment confirmation." data-id="Perpanjangan lisensi mengikuti konfirmasi pembayaran terverifikasi.">License renewals follow verified payment confirmation.</li>
                                    <li class="i18n" data-en="Payment status is determined by server confirmation, not by transfer receipts or redirects alone." data-id="Status pembayaran ditentukan oleh konfirmasi server, bukan bukti transfer atau redirect semata.">Payment status is determined by server confirmation, not by transfer receipts or redirects alone.</li>
                                    @if($gatewayMode==='sandbox')<li class="i18n" data-en="Demo transactions record no real revenue. Demo keys are for member-portal testing only." data-id="Transaksi demo tidak mencatat pendapatan riil. Key demo hanya untuk pengujian portal member.">Demo transactions record no real revenue. Demo keys are for member-portal testing only.</li>@endif
                                </ul>
                            </details>
                            @error('accept_terms')<p class="co-terms-error" role="alert">{{ $message }}</p>@enderror
                        </div>

                        <button class="co-btn primary full co-pay-submit" type="submit"><x-icon name="receipt" size="16"/> <span class="i18n" data-en="Continue to payment" data-id="Lanjutkan ke pembayaran">Continue to payment</span> <x-icon name="arrow" size="17"/></button>
                        <p class="co-help i18n" data-en="Amount follows the server order. Double-clicking will not create a new invoice." data-id="Nominal mengikuti pesanan server. Klik ganda tidak membuat invoice baru.">Amount follows the server order. Double-clicking will not create a new invoice.</p>
                    </form>
                @elseif(!$gatewayReady && !$order->gateway_status)
                    <div class="co-notice warn" role="status"><x-icon name="info" size="20"/><div><strong class="i18n" data-en="Payment is not ready" data-id="Pembayaran belum siap">Payment is not ready</strong><p>{{ $gatewayIssue }} <span class="i18n" data-en="Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method." data-id="Pesanan Anda tersimpan; hubungi admin dan sertakan nomor pesanan. Setelah konfigurasi lengkap, muat ulang halaman ini untuk memilih metode pembayaran.">Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method.</span></p></div></div>
                @else
                    <div class="co-notice" role="status"><x-icon name="shield" size="20"/><div><strong class="i18n" data-en="Waiting for gateway confirmation" data-id="Menunggu konfirmasi gateway">Waiting for gateway confirmation</strong><p class="i18n" data-en="Gateway status: {{ $order->gateway_status }}. Do not pay again before the status is confirmed. Contact admin with your order number if you need help." data-id="Status gateway: {{ $order->gateway_status }}. Jangan membayar ulang sebelum status dikonfirmasi. Hubungi admin dengan nomor pesanan jika memerlukan bantuan.">Gateway status: {{ $order->gateway_status }}. Do not pay again before the status is confirmed. Contact admin with your order number if you need help.</p></div></div>
                @endif
                @if($order->canBeCancelled())
                    <details class="co-notice">
                        <summary class="i18n" data-en="Cancel invoice" data-id="Batalkan invoice">Cancel invoice</summary>
                        <form method="post" action="{{ route('checkout.cancel', $order->number) }}">
                            @csrf
                            <button type="submit" class="co-btn ghost"><span class="i18n" data-en="Confirm cancellation" data-id="Konfirmasi pembatalan">Confirm cancellation</span></button>
                            @error('order')<p class="co-help" role="alert">{{ $message }}</p>@enderror
                        </form>
                    </details>
                @endif
            @else
                <a class="co-btn ghost full" href="{{ route('shop') }}"><x-icon name="shopping" size="16"/> <span class="i18n" data-en="Back to packages" data-id="Kembali ke paket">Back to packages</span></a>
            @endif
        </section>
    </div>

    @if($order->status==='pending')<div class="co-live"><span class="co-live-dot" aria-hidden="true"></span><span data-payment-poll-label class="i18n" data-en="Waiting for server confirmation · checked automatically" data-id="Menunggu konfirmasi server · diperiksa otomatis">Waiting for server confirmation · checked automatically</span><button type="button" class="co-text-btn" data-payment-refresh><x-icon name="reset" size="13"/> <span class="i18n" data-en="Check now" data-id="Periksa sekarang">Check now</span></button></div>@endif

    <p class="co-safety"><x-icon name="shield" size="14"/> <span class="i18n" data-en="Your order is protected by your browser session. A payment redirect is not proof of payment." data-id="Pesanan dilindungi sesi browser Anda. Redirect pembayaran tidak dianggap sebagai bukti lunas.">Your order is protected by your browser session. A payment redirect is not proof of payment.</span></p>
</div>

<style>
.czo{max-width:1080px;margin-inline:auto;--co-radius:20px;--co-mint:var(--mint,#7bd8b0);--co-ink:#25182b}
.czo .invoice-ambience,.czo .invoice-card-glow{display:none}
.czo .invoice-shell.receipt-card{background:transparent;border:0;box-shadow:none;border-radius:0;overflow:visible;padding:0}
.czo{font-family:var(--font-ui,inherit)}
.czo .co-topbar{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:16px}
.czo .co-back{display:inline-flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;color:var(--text);text-decoration:none;padding:8px 12px;border:1px solid var(--line);border-radius:10px;background:var(--soft);transition:border-color .18s,color .18s}
.czo .co-back svg{transform:rotate(180deg)}
.czo .co-back:hover{border-color:var(--mint);color:var(--mint)}
.czo .co-topbar-right{display:flex;align-items:center;gap:14px}
.czo .co-security{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:700;letter-spacing:.06em;color:var(--muted)}
.czo .co-lang{display:inline-flex;border:1px solid var(--line);border-radius:999px;padding:3px;background:var(--soft)}
.czo .lang-btn{border:0;background:transparent;color:var(--muted);font-size:11.5px;font-weight:800;letter-spacing:.04em;padding:5px 12px;border-radius:999px;cursor:pointer;transition:background .18s,color .18s}
.czo .lang-btn.is-active{background:var(--mint);color:#25182b}

.czo .co-hero{border:1px solid var(--line);border-radius:26px;padding:26px 30px;background:radial-gradient(ellipse at 100% 0%,#b77ccc25,transparent 62%),var(--panel)}
.czo .co-status-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.czo .co-brand-chip{font-size:10.5px;font-weight:800;letter-spacing:1.6px;color:var(--muted);border:1px solid var(--line);border-radius:999px;padding:6px 12px;background:var(--soft)}
.czo .co-status-pill{display:inline-flex;align-items:center;gap:7px;font-size:10.5px;font-weight:800;letter-spacing:1.2px;border-radius:999px;padding:7px 13px}
.czo .co-status-pill i{width:7px;height:7px;border-radius:50%;background:currentColor}
.czo .co-status-pill.ok{color:#0f7a4d;background:#0f7a4d18}
.czo .co-status-pill.no{color:#c23b3b;background:#c23b3b16}
.czo .co-status-pill.wait{color:#b0762a;background:#b0762a16}
.czo .co-status-pill.pend{color:var(--mint);background:var(--mint-bg)}
.czo .co-hero-body{display:grid;grid-template-columns:64px minmax(0,1fr);column-gap:20px;align-items:center;padding:8px 0 24px}
.czo .co-hero-icon{width:64px;height:64px;border-radius:18px;display:grid;place-items:center;color:#fff;box-shadow:0 8px 22px -8px rgba(0,0,0,.28)}
.czo .co-hero-icon.ok{background:linear-gradient(135deg,#22b573,#0f7a4d)}
.czo .co-hero-icon.no{background:linear-gradient(135deg,#e06262,#c23b3b)}
.czo .co-hero-icon.wait{background:linear-gradient(135deg,#e0a34d,#b0762a)}
.czo .co-hero-icon.pend{background:linear-gradient(135deg,#a887df,#6f4fb8)}
.czo .co-hero-icon svg{width:34px;height:34px}
.czo .co-eyebrow{display:block;font-size:10.5px;font-weight:800;letter-spacing:1.6px;color:var(--mint);margin-bottom:6px}
.czo .co-hero-copy h1{font-size:clamp(26px,3.2vw,40px);letter-spacing:-.045em;line-height:1.14;font-weight:750;margin:0 0 8px}
.czo .co-hero-copy p{font-size:13.5px;line-height:1.7;color:var(--muted);max-width:640px;margin:0}

.czo .co-progress{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:0;margin:0;list-style:none}
.czo .co-progress>li{display:flex;align-items:center;gap:12px;padding:13px 15px;border:1px solid var(--line);border-radius:14px;background:var(--soft);min-width:0}
.czo .co-step-ico{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:var(--panel);color:var(--muted);border:1px solid var(--line);flex-shrink:0}
.czo .co-progress>li.is-done .co-step-ico{background:var(--mint);color:#25182b;border-color:var(--mint)}
.czo .co-progress>li.is-current{border-color:var(--mint);background:var(--mint-bg)}
.czo .co-progress>li.is-current .co-step-ico{color:var(--mint);border-color:var(--mint)}
.czo .co-step-txt{min-width:0}
.czo .co-step-txt strong{display:block;font-size:13px;font-weight:700}
.czo .co-step-txt small{display:block;font-size:11.5px;color:var(--muted);margin-top:2px;overflow-wrap:anywhere}

.czo .co-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.06fr);gap:18px;margin-top:18px;align-items:start}
.czo .co-card{padding:26px;border:1px solid var(--line);border-radius:var(--co-radius);background:var(--panel);min-width:0;display:flex;flex-direction:column}
.czo .co-title{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:750;letter-spacing:-.02em;margin:0 0 20px}
.czo .co-title>span:first-child{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:var(--mint-bg);color:var(--mint)}
.czo .co-invnum{display:flex;align-items:center;gap:10px;background:var(--soft);border:1px solid var(--line);border-radius:13px;padding:14px 16px;margin-bottom:6px}
.czo .co-invnum-label{font-size:11px;color:var(--muted);font-weight:700;letter-spacing:.04em}
.czo .co-invnum code{font-size:14px;font-weight:700;overflow-wrap:anywhere;margin-left:auto}
.czo .co-icon-btn{display:grid;place-items:center;width:30px;height:30px;border:1px solid var(--line);border-radius:8px;background:var(--panel);color:var(--muted);cursor:pointer;transition:color .18s,border-color .18s}
.czo .co-icon-btn:hover{color:var(--mint);border-color:var(--mint)}
.czo .co-group{margin:16px 0 0}
.czo .co-caption{display:block;font-size:10px;font-weight:800;letter-spacing:1.4px;color:var(--muted);padding:8px 0;border-bottom:1px solid var(--line)}
.czo .co-facts{margin:4px 0 0}
.czo .co-fact{display:flex;justify-content:space-between;align-items:baseline;gap:14px;padding:9px 0;border-bottom:1px dashed var(--line)}
.czo .co-fact:last-child{border-bottom:0}
.czo .co-fact dt{display:flex;align-items:center;gap:7px;font-size:12.5px;color:var(--muted);flex:0 0 44%}
.czo .co-fact dt svg{color:var(--mint)}
.czo .co-fact dd{font-size:13px;font-weight:600;text-align:right;overflow-wrap:anywhere;min-width:0}
.czo .co-status.ok{color:var(--mint)}
.czo .co-status.no{color:#c23b3b}
.czo .co-fact.co-total dd{font-size:19px;font-weight:800;letter-spacing:-.03em}
.czo .co-games{display:grid;gap:8px;padding:12px 0 4px;font-size:12px;color:var(--muted)}
.czo .co-games>div{display:flex;flex-wrap:wrap;gap:6px}
.czo .co-game-chip{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);background:var(--soft);color:var(--text);border-radius:8px;padding:5px 9px;font-size:12px}
.czo .co-desc{font-size:12px;line-height:1.7;color:var(--muted);overflow-wrap:anywhere;padding:10px 0 0;margin:0}
.czo .co-assure{display:flex;gap:12px;padding:14px;border:1px solid var(--line);border-radius:13px;background:var(--soft);margin-top:auto}
.czo .co-assure>svg{flex-shrink:0;margin-top:2px}
.czo .co-assure strong{display:block;font-size:12.5px;color:var(--mint)}
.czo .co-assure p{margin:3px 0 0;font-size:12px;line-height:1.6;color:var(--muted)}

.czo .co-total{position:relative;overflow:hidden;padding:22px 24px;border-radius:16px;background:radial-gradient(ellipse at 100% 0%,#a887df35,transparent 70%),var(--soft);border:1px solid var(--line)}
.czo .co-total-kicker{display:block;font-size:10px;letter-spacing:2px;font-weight:800;color:var(--muted);margin-bottom:14px}
.czo .co-total-kicker span{color:var(--mint)}
.czo .co-total-label{display:inline-flex;align-items:center;gap:7px;font-size:13px;color:var(--muted)}
.czo .co-total-amount{display:block;font-size:clamp(34px,4vw,46px);font-weight:800;letter-spacing:-.055em;line-height:1.15;font-variant-numeric:tabular-nums;margin:2px 0 10px}
.czo .co-total-amount small{font-size:.6em;font-weight:700;margin-right:3px;color:var(--muted)}
.czo .co-total-state{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;color:var(--mint)}

.czo .co-payarea{margin-top:22px}
.czo .co-eyebrow{display:flex;align-items:center;gap:7px;font-size:10.5px;font-weight:800;letter-spacing:1.4px;color:var(--mint);margin-bottom:10px}
.czo .co-payarea>p,.czo .co-payarea>small{font-size:13px;line-height:1.65;color:var(--muted);margin:0 0 14px}
.czo .co-payarea>small{display:block;margin-top:10px;font-size:11.5px}
.czo .co-methods{border:0;padding:0;margin:0 0 18px;min-width:0;display:grid;gap:10px}
.czo .co-methods legend{font-size:11px;color:var(--muted);font-weight:700;margin-bottom:6px}
.czo .co-method{position:relative;display:flex;align-items:center;gap:13px;padding:15px;border:1px solid var(--line);border-radius:14px;background:var(--soft);cursor:pointer;transition:border-color .18s,background .18s;margin:0}
.czo .co-method:hover{border-color:var(--mint)}
.czo .co-method.is-disabled{opacity:.55;cursor:not-allowed}
.czo .co-method.is-disabled:hover{border-color:var(--line)}
.czo .co-method:has(input:checked){border-color:var(--mint);background:var(--mint-bg);box-shadow:0 0 0 1px var(--mint)}
.czo .co-method:has(input:focus-visible){outline:2px solid var(--mint);outline-offset:3px}
.czo .co-method input{position:absolute;width:1px;height:1px;opacity:0}
.czo .co-method-icon{display:grid;place-items:center;width:44px;height:44px;border-radius:11px;background:var(--panel);color:var(--mint);flex-shrink:0}
.czo .co-method-copy{flex:1;min-width:0}
.czo .co-method-copy strong{display:block;font-size:14px;color:var(--text)}
.czo .co-method-copy>small{display:block;font-size:12px;color:var(--muted);margin-top:3px}
.czo .co-demo-tag{display:inline-block;font-size:9px;letter-spacing:.08em;color:var(--mint);margin-left:5px;vertical-align:middle}
.czo .co-method-check{display:grid;place-items:center;width:24px;height:24px;border:1px solid var(--line);border-radius:50%;flex-shrink:0;color:#25182b}
.czo .co-method-check svg{opacity:0}
.czo .co-method:has(input:checked) .co-method-check{background:var(--mint);border-color:var(--mint)}
.czo .co-method:has(input:checked) .co-method-check svg{opacity:1}

.czo .co-terms{padding:16px;border:1px solid var(--line);border-radius:14px;background:var(--soft);margin:0 0 16px}
.czo .co-terms-consent{position:relative;display:grid;grid-template-columns:20px minmax(0,1fr);align-items:start;gap:12px;cursor:pointer;font-size:13px;line-height:1.55;margin:0}
.czo .co-terms-consent input{position:absolute;width:20px;height:20px;opacity:0;margin:0;inset:0 auto auto 0}
.czo .co-consent-mark{display:grid;place-items:center;width:20px;height:20px;border:1px solid var(--muted);border-radius:6px;background:var(--panel);color:transparent;transition:background .15s,border-color .15s}
.czo .co-terms-consent input:checked+.co-consent-mark{background:var(--mint);border-color:var(--mint);color:#25182b}
.czo .co-terms-consent input:focus-visible+.co-consent-mark{outline:2px solid var(--mint);outline-offset:3px}
.czo .co-terms-details{margin:10px 0 0 32px;font-size:12px;color:var(--muted)}
.czo .co-terms-details summary{display:flex;align-items:center;gap:6px;list-style:none;cursor:pointer;color:var(--mint);font-weight:600;width:fit-content;font-size:11.5px}
.czo .co-terms-details summary::-webkit-details-marker{display:none}
.czo .co-terms-details ul{padding-left:17px;list-style:disc;margin:8px 0 0;line-height:1.6}
.czo .co-terms-details li+li{margin-top:6px}
.czo .co-terms-error{color:var(--red,#d64545);font-size:12px;margin-top:8px}

.czo .co-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:12px;font-size:14px;font-weight:700;padding:13px 18px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:transform .12s,box-shadow .18s,background .18s,border-color .18s;white-space:normal}
.czo .co-btn.primary{background:var(--mint);color:#25182b;min-height:52px}
.czo .co-btn.primary:hover{box-shadow:0 8px 22px -8px var(--mint)}
.czo .co-btn.ghost{background:var(--panel);border-color:var(--line);color:var(--text)}
.czo .co-btn.ghost:hover{border-color:var(--mint);color:var(--mint)}
.czo .co-btn.full{width:100%}
.czo .co-help{font-size:12px;line-height:1.6;color:var(--muted);margin:10px 0 0;text-align:center}
.czo .co-payarea .co-help{text-align:center}
.czo .co-payarea:has(.co-terms-consent input:not(:checked)) .co-pay-submit{opacity:.48;box-shadow:none;cursor:not-allowed}

.czo .co-paid-key{padding:20px;border-radius:16px;border:1px solid var(--line);background:var(--soft);margin-top:18px}
.czo .co-paid-key code{display:block;user-select:all;font-size:16px;font-weight:700;letter-spacing:.02em;overflow-wrap:anywhere;background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin:10px 0}
.czo .co-key-actions{display:flex;flex-wrap:wrap;gap:10px}
.czo .co-key-actions .co-btn{flex:1;min-width:150px}
.czo .co-notice{display:flex;gap:12px;padding:14px;border:1px solid var(--line);border-radius:13px;background:var(--soft);margin-top:18px;font-size:13px}
.czo .co-notice>svg{flex-shrink:0;margin-top:2px}
.czo .co-notice strong{display:block;font-size:13px}
.czo .co-notice p{margin:4px 0 0;font-size:12.5px;line-height:1.6;color:var(--muted)}
.czo .co-notice.warn{border-color:#d6a23a55;background:#d6a23a14}
.czo .co-notice summary{cursor:pointer;color:var(--mint);font-weight:700;font-size:13px;list-style:none}
.czo .co-notice summary::-webkit-details-marker{display:none}
.czo .co-notice form{margin-top:10px}
.czo .co-live{margin-top:18px;border:1px solid var(--line);border-radius:14px;padding:14px 16px;background:var(--panel);display:flex;align-items:center;gap:10px;font-size:13px}
.czo .co-live-dot{width:8px;height:8px;border-radius:50%;background:var(--mint);animation:coPulse 1.6s infinite}
@keyframes coPulse{0%,100%{opacity:1}50%{opacity:.4}}
.czo .co-text-btn{border:0;background:transparent;color:var(--mint);font-weight:700;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;margin-left:auto}
.czo .co-safety{display:flex;align-items:center;gap:8px;justify-content:center;font-size:12px;color:var(--muted);margin-top:16px;text-align:center}

@media(max-width:860px){.czo .co-grid{grid-template-columns:1fr}.czo .co-pay{grid-row:1}}
@media(max-width:560px){.czo .co-hero{padding:20px}.czo .co-hero-body{grid-template-columns:1fr;gap:12px}.czo .co-hero-icon{width:52px;height:52px}.czo .co-card{padding:18px}.czo .co-progress{gap:6px}.czo .co-progress>li{padding:10px;gap:9px}.czo .co-step-ico{width:30px;height:30px}.czo .co-topbar{flex-wrap:wrap}.czo .co-key-actions{flex-direction:column}}
@media(max-width:420px){.czo .co-progress{grid-template-columns:1fr}.czo .co-fact dt{flex:0 0 50%}}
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
