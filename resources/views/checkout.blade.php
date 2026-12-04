<x-public-layout title="Checkout" ctx="checkout">
@php
    $usdRate = $order->checkout_usd_rate === null ? null : (float) $order->checkout_usd_rate;
    $sumopodReady = $sumopodReady && $usdRate === null;
    $isPaid = $order->status === 'paid';
    $isCancelled = $order->status === 'cancelled';
    $awaitingGateway = in_array($order->gateway_status, ['creating','uncertain','pending','pending_review']);
    $invoiceState = $isPaid ? 'success' : ($isCancelled ? 'cancelled' : ($awaitingGateway ? 'processing' : 'pending'));
    $renew = $order->purpose === 'renewal';
    $statusKey = $isPaid ? 'ok' : ($isCancelled ? 'no' : ($awaitingGateway ? 'wait' : 'pend'));
    $statusEn = $isPaid?'PAYMENT SUCCESSFUL':($isCancelled?'CANCELLED':($awaitingGateway?'WAITING FOR GATEWAY':'PENDING PAYMENT'));
    $invoiceDeadline = $order->created_at->copy()->addHours(24);
    $invoiceExpired = !$isPaid && !$isCancelled && now()->greaterThanOrEqualTo($invoiceDeadline);
    $statusId = $isPaid?'PEMBAYARAN BERHASIL':($isCancelled?'DIBATALKAN':($awaitingGateway?'MENUNGGU GATEWAY':'MENUNGGU PEMBAYARAN'));
    $amountEn = $isPaid?($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified'):($isCancelled?'Order cancelled':'Not paid yet');
    $amountId = $isPaid?($order->gateway_mode==='sandbox'?'Terkonfirmasi · simulasi':'Lunas · terverifikasi'):($isCancelled?'Pesanan dibatalkan':'Belum dibayar');
@endphp
<div class="czo ck-split" data-force-english data-invoice-state="{{ $invoiceState }}" data-payment-watch="{{ route('checkout.status',$order) }}" data-order-status="{{ $order->status }}" data-gateway-status="{{ $order->gateway_status }}">

    <div class="ck-shell">

        <ol class="ck-steps {{ $isPaid ? 'ck-steps--complete' : ($isCancelled ? 'ck-steps--cancelled' : 'ck-steps--payment') }}" aria-label="Payment steps" data-progress-state="{{ $isPaid ? 'complete' : ($isCancelled ? 'cancelled' : 'payment') }}">
            <li class="ck-step is-done"><span class="ck-count"><x-icon name="check" size="12"/></span><span class="ck-step-txt i18n" data-en="Invoice created" data-id="Invoice dibuat">Invoice created</span></li>
            <li class="ck-step {{ $isPaid?'is-done':($isCancelled?'is-cancelled':'is-current') }}"><span class="ck-count">@if($isPaid)<x-icon name="check" size="12"/>@elseif($isCancelled)<x-icon name="close" size="13"/>@else 2 @endif</span><span class="ck-step-txt i18n" data-en="{{ $isCancelled?'Cancelled':'Payment' }}" data-id="{{ $isCancelled?'Dibatalkan':'Pembayaran' }}">{{ $isCancelled?'Cancelled':'Payment' }}</span></li>
            <li class="ck-step {{ $isPaid?'is-done':'' }}"><span class="ck-count">@if($isPaid)<x-icon name="check" size="12"/>@else 3 @endif</span><span class="ck-step-txt i18n" data-en="{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}" data-id="{{ $order->gateway_mode==='sandbox'?'Hasil simulasi':'Akses lisensi' }}">{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}</span></li>
        </ol>

        <!-- ═══ LEFT ZONE · SUMMARY ═══ -->
        <aside class="ck-zone ck-summary" aria-label="Order summary">
            <header class="ck-head">
                <h1 class="ck-sum-title i18n" data-en="Order summary" data-id="Ringkasan pesanan">Order summary</h1>
                @if(!$isPaid && !$isCancelled)
                <div class="ck-expiry" role="timer" aria-live="off">
                    <span class="ck-expiry-icon"><x-icon name="clock" size="14"/></span>
                    <span class="ck-expiry-copy"><small>EXPIRES IN</small><strong class="ck-countdown" data-invoice-countdown="{{ $invoiceDeadline->timestamp }}">{{ $invoiceExpired ? 'Expired' : '24:00:00' }}</strong></span>
                </div>
                @endif
                <div class="ck-ref">
                    <code>{{ $order->number }}</code>
                    <button type="button" class="ck-copy" data-copy="{{ $order->number }}" aria-label="Copy invoice number"><x-icon name="copy" size="15"/></button>
                </div>
            </header>

            <section class="ck-block ck-product" aria-label="Product details">
                <div class="ck-product-top">
                    <span class="ck-product-icon" aria-hidden="true"><x-icon name="package" size="25"/></span>
                    <div class="ck-product-heading">
                        <span class="ck-product-eyebrow i18n" data-en="YOUR SELECTED PACKAGE" data-id="PAKET YANG DIPILIH">YOUR SELECTED PACKAGE</span>
                        <h2 class="ck-name" data-no-ui-icon>{{ preg_replace('/^\s*(?:\p{Extended_Pictographic}|\p{So}|\x{FE0F}|\x{200D})+\s*/u', '', (string) $order->product_name) }}</h2>
                    </div>
                    <span class="ck-product-type {{ $renew ? 'is-renewal' : '' }}">
                        <x-icon name="{{ $renew ? 'reset' : 'sparkles' }}" size="13"/>
                        <span class="i18n" data-en="{{ $renew?'Renewal':'New purchase' }}" data-id="{{ $renew?'Perpanjangan':'Pembelian baru' }}">{{ $renew?'Renewal':'New purchase' }}</span>
                    </span>
                </div>
                <div class="ck-product-facts">
                    <div class="ck-product-fact">
                        <span class="ck-product-fact-label i18n" data-en="DURATION" data-id="DURASI">DURATION</span>
                        <strong class="i18n" data-en="{{ \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'en') }}" data-id="{{ \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'id') }}">{{ \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'en') }}</strong>
                    </div>
                    <div class="ck-product-fact">
                        <span class="ck-product-fact-label i18n" data-en="ORDER TYPE" data-id="JENIS PESANAN">ORDER TYPE</span>
                        <strong class="i18n" data-en="{{ $renew?'License renewal':'New key purchase' }}" data-id="{{ $renew?'Perpanjangan lisensi':'Pembelian key baru' }}">{{ $renew?'License renewal':'New key purchase' }}</strong>
                    </div>
                </div>
                <div class="ck-product-activation">
                    <span class="ck-product-activation-icon"><x-icon name="shield" size="16"/></span>
                    <p class="ck-activation i18n" data-en="{{ $renew?'Validity extends after verified payment.':'The license activates on first activation.' }}" data-id="{{ $renew?'Masa berlaku diperpanjang setelah pembayaran terverifikasi.':'Lisensi aktif sejak aktivasi pertama.' }}">{{ $renew?'Validity extends after verified payment.':'The license activates on first activation.' }}</p>
                </div>
                @if($order->target_key_hint)
                <p class="ck-target"><span class="i18n" data-en="Target key" data-id="Key tujuan">Target key</span> <code>{{ $order->target_key_hint }}</code></p>
                @endif
                @if(!empty($order->game_snapshot))
                <div class="ck-product-games">
                    <span class="ck-product-fact-label i18n" data-en="SUPPORTED GAME" data-id="GAME YANG DIDUKUNG">SUPPORTED GAME</span>
                    <ul class="ck-game-list">
                        @foreach($order->game_snapshot as $game)<li class="ck-game-chip"><x-icon name="check" size="13"/> {{ $game['name'] ?? $game['code'] ?? 'Game' }}</li>@endforeach
                    </ul>
                </div>
                @endif
            </section>

            <div class="ck-total">
                <span class="ck-total-label i18n" data-en="Total payment" data-id="Total pembayaran">Total payment</span>
                <div class="ck-total-main">
                    <strong class="ck-amount">@if($usdRate === null)<small>Rp</small> {{ number_format($order->amount, 0, ',', '.') }}@else{{ \App\Support\StorefrontPricing::label($order->amount, $usdRate) }}@endif</strong>
                    <span class="ck-badge ck-badge-{{ $statusKey }}">
                        <i aria-hidden="true"></i>
                        <span class="i18n" data-en="{{ $amountEn }}" data-id="{{ $amountId }}">{{ $amountEn }}</span>
                    </span>
                </div>
            </div>

            <section class="ck-block ck-customer-block">
                <h2 class="ck-h"><span class="ck-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.7-3.4 3.2-5.2 7-5.2s6.3 1.8 7 5.2"/></svg></span><span class="i18n" data-en="Customer" data-id="Pelanggan">Customer</span></h2>
                <dl class="ck-list">
                    <div class="ck-row"><dt class="i18n" data-en="Name" data-id="Nama">Name</dt><dd>{{ $order->member_name }}</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Contact" data-id="Kontak">Contact</dt><dd>{{ $order->customer_contact ?: '—' }}</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Email" data-id="Email">Email</dt><dd>{{ $order->customer_email ?: '—' }}</dd></div>
                </dl>
            </section>

            <section class="ck-block ck-transaction-block">
                <h2 class="ck-h"><span class="ck-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="14" rx="2.5"/><path d="M3.5 9h17M7 14h4m-4 2.5h7"/></svg></span><span class="i18n" data-en="Transaction" data-id="Transaksi">Transaction</span></h2>
                <dl class="ck-list">
                    <div class="ck-row"><dt class="i18n" data-en="Method" data-id="Metode">Method</dt><dd>{{ $order->payment_provider ? $order->payment_provider.' · '.strtoupper($order->payment_method) : '—' }}</dd></div>
                    @if($order->gateway_amount && $order->gateway_currency)<div class="ck-row"><dt>PayPal charge</dt><dd>{{ $order->gateway_currency === 'USD' ? '$'.number_format((float) $order->gateway_amount, 2, '.', ',') : number_format((float) $order->gateway_amount, 2, '.', ',').' '.$order->gateway_currency }}</dd></div>@endif
                    <div class="ck-row"><dt class="i18n" data-en="Order status" data-id="Status pesanan">Order status</dt><dd class="is-{{ $statusKey }}"><span class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Menunggu pembayaran') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}</span></dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Mode" data-id="Mode transaksi">Mode</dt><dd>@if(($order->gateway_mode ?: $gatewayMode)==='sandbox')<span class="ck-badge ck-badge-sandbox">Sandbox / Demo</span>@else Production @endif</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Created" data-id="Dibuat">Created</dt><dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                    @if($order->paid_at)<div class="ck-row"><dt class="i18n" data-en="Paid" data-id="Dibayar">Paid</dt><dd>{{ $order->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
                    @if($order->issuedLicense)<div class="ck-row"><dt class="i18n" data-en="Registered key" data-id="Key terdaftar">Registered key</dt><dd>{{ $order->issuedLicense->key_hint }}</dd></div>@endif
                </dl>
            </section>

            <div class="ck-note"><x-icon name="shield" size="14"/><p class="i18n" data-en="Amount follows the invoice. Paid status is only processed after verified payment." data-id="Nominal mengikuti invoice. Status lunas hanya diproses setelah pembayaran terverifikasi.">Amount follows the invoice. Paid status is only processed after verified payment.</p></div>
        </aside>

        <!-- ═══ RIGHT ZONE · PAYMENT ═══ -->
        <main class="ck-zone ck-pay" aria-label="Payment">
            <div class="ck-pay-inner">

                @if($renew)
                <div class="ck-nav">
                    <a class="ck-back" href="{{ route('member.renew') }}"><x-icon name="arrow" size="15"/><span class="i18n" data-en="Renewal options" data-id="Pilihan perpanjangan">Renewal options</span></a>
                </div>
                @endif



                @if(!$isCancelled && ($isPaid || $order->gateway_status))
                <div class="ck-intro">
                    @if($isPaid)
                        <h2 class="ck-title"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi demo diperpanjang.':'Simulasi berhasil.'):($renew?'Akses Anda diperpanjang.':'Pembayaran berhasil.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}</span></h2>
                        <p class="ck-subtitle"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi ditambahkan pada key demo yang sama. Tidak ada pendapatan riil.':'Transaksi demo terverifikasi. Key demo hanya untuk pengujian portal member; tidak ada pendapatan riil.'):($renew?'Durasi ditambahkan pada key yang sama. HWID dan akses game tetap.':'Key baru Anda siap digunakan. Masa berlaku dimulai saat aktivasi pertama.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}</span></p>
                    @else
                        <h2 class="ck-title"><span class="i18n" data-en="{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating','pending_review'])?'Confirming your payment.':'Complete your payment.') }}" data-id="{{ in_array($order->gateway_status,['failed','expired'])?'Pembayaran belum selesai.':(in_array($order->gateway_status,['uncertain','creating','pending_review'])?'Memastikan pembayaran Anda.':'Selesaikan pembayaran.') }}">{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}</span></h2>
                        <p class="ck-subtitle"><span class="i18n" data-en="{{ in_array($order->gateway_status,['pending_review'])?'PayPal has received the payment request and is reviewing the capture. Do not pay again; this invoice will be marked paid only after PayPal confirms it.':(in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.') }}" data-id="{{ in_array($order->gateway_status,['pending_review'])?'PayPal telah menerima permintaan pembayaran dan sedang meninjau capture. Jangan membayar ulang; invoice akan dinyatakan lunas hanya setelah PayPal mengonfirmasi.':(in_array($order->gateway_status,['uncertain','creating'])?'Pesanan tersimpan. Jangan membuat pembayaran ulang; tunggu konfirmasi gateway atau hubungi admin dengan nomor pesanan.':'Pilih metode pembayaran. Status diperbarui otomatis setelah gateway mengonfirmasi.') }}">{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}</span></p>
                    @endif
                </div>
                @endif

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
                    @if($order->purpose === 'purchase' && $order->guest_token_hash && !$order->issuedLicense->revoked_at)
                        <div class="ck-discord-block">
                            <div class="ck-discord-heading">
                                <span class="ck-discord-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="21" height="21" focusable="false"><path fill="currentColor" d="M19.7 5.3A18.7 18.7 0 0 0 15.1 4l-.6 1.2a17.2 17.2 0 0 0-5 0L8.9 4a18.7 18.7 0 0 0-4.6 1.3C1.4 9.5.6 13.6 1 17.7a18.8 18.8 0 0 0 5.7 2.9l1.2-2a12 12 0 0 1-1.9-.9l.5-.4a13.4 13.4 0 0 0 11 0l.5.4a12 12 0 0 1-1.9.9l1.2 2a18.8 18.8 0 0 0 5.7-2.9c.5-4.8-.8-8.8-3.3-12.4ZM8.7 14.8c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Zm6.6 0c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Z"/></svg></span>
                                <div>
                                    <strong class="i18n" data-en="Connect your Discord" data-id="Hubungkan Discord">Connect your Discord</strong>
                                    <p class="i18n" data-en="Link your purchase to unlock your member dashboard and renewal options." data-id="Tautkan pembelian untuk membuka dashboard member dan opsi perpanjangan.">Link your purchase to unlock your member dashboard and renewal options.</p>
                                </div>
                            </div>
                            <form method="post" action="{{ route('checkout.discord', $order->number) }}">
                                @csrf
                                <button type="submit" class="ck-btn ck-btn-primary ck-btn-full"><x-icon name="link" size="16"/> <span class="i18n" data-en="Link Discord" data-id="Tautkan Discord">Link Discord</span> <x-icon name="arrow" size="15"/></button>
                            </form>
                        </div>
                    @endif
                    </div>
                @elseif($isPaid)
                    <div class="ck-notice"><x-icon name="check" size="20"/><div><strong class="i18n" data-en="Payment simulation complete" data-id="Simulasi pembayaran selesai">Payment simulation complete</strong><p class="i18n" data-en="No production access or real revenue is generated by this simulation." data-id="Tidak ada akses produksi atau pemasukan riil dari simulasi ini.">No production access or real revenue is generated by this simulation.</p></div></div>
                    <a class="ck-btn ck-btn-primary ck-btn-full" href="{{ route('member.login') }}"><x-icon name="user" size="17"/> <span class="i18n" data-en="Sign in to member portal" data-id="Masuk ke portal member">Sign in to member portal</span> <x-icon name="arrow" size="17"/></a>
                    <p class="ck-help i18n" data-en="Use your active license key to sign in." data-id="Gunakan license key aktif untuk masuk ke akun member.">Use your active license key to sign in.</p>
                @elseif($order->status==='pending')
                    @if($order->gateway_payment_url && $order->gateway_status==='pending')
                        <div class="ck-payarea ck-invoice-ready">
                            <div class="ck-invoice-heading">
                                <strong class="i18n" data-en="Invoice ready" data-id="Invoice siap">Invoice ready</strong>
                                <span class="ck-invoice-state ck-invoice-state-ready"><span aria-hidden="true"></span><span class="i18n" data-en="Ready to payment" data-id="Siap untuk pembayaran">Ready to payment</span></span>
                            </div>
                            <p class="i18n" data-en="Continue to the {{ $order->payment_provider === 'PayPal' ? 'PayPal checkout' : 'QRIS payment page' }} to complete your payment. You can reopen this invoice anytime before it expires." data-id="Lanjutkan ke {{ $order->payment_provider === 'PayPal' ? 'checkout PayPal' : 'halaman pembayaran QRIS' }} untuk menyelesaikan pembayaran. Invoice ini dapat dibuka kembali selama belum kedaluwarsa.">Continue to the {{ $order->payment_provider === 'PayPal' ? 'PayPal checkout' : 'QRIS payment page' }} to complete your payment. You can reopen this invoice anytime before it expires.</p>
                            <a class="ck-btn ck-btn-primary ck-btn-full" href="{{ $order->gateway_payment_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="wallet" size="16"/> <span class="i18n" data-en="{{ $order->payment_provider === 'PayPal' ? 'Continue with PayPal' : 'Continue QRIS payment' }}" data-id="{{ $order->payment_provider === 'PayPal' ? 'Lanjutkan dengan PayPal' : 'Lanjutkan pembayaran QRIS' }}">{{ $order->payment_provider === 'PayPal' ? 'Continue with PayPal' : 'Continue QRIS payment' }}</span> <x-icon name="arrow" size="17"/></a>
                            <div class="ck-invoice-expiry">
                                <x-icon name="clock" size="15"/>
                                @if($order->payment_provider === 'PayPal')
                                    <small class="i18n" data-en="Invoice expires" data-id="Invoice kedaluwarsa">Invoice expires</small>
                                    <strong>{{ $invoiceDeadline->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>
                                @else
                                    <small class="i18n" data-en="Payment link expires" data-id="Link pembayaran berakhir">Payment link expires</small>
                                    <strong>{{ $order->gateway_expires_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }} WIB</strong>
                                @endif
                            </div>
                        </div>
                    @elseif(!$order->gateway_status && ($sumopodReady || $paypalReady))
                        <form class="ck-payarea" method="post" action="{{ route('checkout.payment',$order) }}" data-once>
                            @csrf
                            <div class="ck-payment-inline-heading">
                                <span class="ck-payment-inline-icon"><x-icon name="wallet" size="18"/></span>
                                <div>
                                    <strong class="i18n" data-en="Complete your payment" data-id="Selesaikan pembayaran">Complete your payment</strong>
                                    <small class="i18n" data-en="Choose a secure payment method to continue." data-id="Pilih metode pembayaran yang aman untuk melanjutkan.">Choose a secure payment method to continue.</small>
                                </div>
                            </div>
                            <fieldset class="ck-methods">
                                @if($sumopodReady)<label class="ck-method">
                                    <input type="radio" name="method" value="QRIS" @checked(!$paypalReady) required>
                                    <span class="ck-method-icon"><x-icon name="wallet" size="24"/></span>
                                    <span class="ck-method-copy"><strong class="i18n" data-en="QRIS Indonesia" data-id="QRIS Indonesia">QRIS Indonesia</strong><small class="i18n" data-en="Scan the QR code with any payment app" data-id="Scan kode QR dari aplikasi pembayaran apa pun">Scan the QR code with any payment app</small></span>
                                    <span class="ck-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                                </label>@endif
                                @if($paypalReady)<label class="ck-method">
                                    <input type="radio" name="method" value="paypal" @checked(!$sumopodReady) required>
                                    <span class="ck-method-mark">P$</span>
                                    <span class="ck-method-copy"><strong>PayPal</strong><small class="i18n" data-en="Pay securely with PayPal" data-id="Bayar aman melalui PayPal">Pay securely with PayPal</small></span>
                                    <span class="ck-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                                </label>@else<label class="ck-method is-disabled" aria-disabled="true" title="Coming soon">
                                    <input type="radio" name="method" value="paypal" disabled>
                                    <span class="ck-method-mark">P$</span>
                                    <span class="ck-method-copy"><strong>PayPal <small class="ck-coming-tag">COMING SOON</small></strong><small class="i18n" data-en="Not configured yet" data-id="Belum dikonfigurasi">Not configured yet</small></span>
                                    <span class="ck-method-check" aria-hidden="true"><x-icon name="check" size="15"/></span>
                                </label>@endif
                            </fieldset>

                            <div class="ck-terms">
                                <label class="ck-terms-consent" for="ck-accept-terms">
                                    <input id="ck-accept-terms" type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
                                    <span class="ck-consent-copy i18n" data-en="I agree to the applicable terms & conditions." data-id="Saya menyetujui syarat & ketentuan yang berlaku.">I agree to the applicable terms & conditions.</span>
                                </label>
                                <details class="ck-terms-details">
                                    <summary class="ck-terms-toggle">
                                        <span class="i18n" data-en="Read T&C" data-id="Baca S&K">Read T&C</span>
                                        <span class="ck-terms-chevron" aria-hidden="true">↗</span>
                                    </summary>
                                    <div class="ck-terms-panel">
                                        <ul>
                                            <li class="i18n" data-en="Make sure the package, duration and buyer details are correct before continuing." data-id="Pastikan paket, durasi, dan data pembeli sudah benar sebelum melanjutkan.">Make sure the package, duration and buyer details are correct before continuing.</li>
                                            <li class="i18n" data-en="The license covers a single device; new-key validity starts at first activation." data-id="Lisensi berlaku untuk satu perangkat; masa berlaku key baru dimulai saat aktivasi pertama.">The license covers a single device; new-key validity starts at first activation.</li>
                                            <li class="i18n" data-en="License renewals follow verified payment confirmation." data-id="Perpanjangan lisensi mengikuti konfirmasi pembayaran terverifikasi.">License renewals follow verified payment confirmation.</li>
                                            <li class="i18n" data-en="Payment status is determined by server confirmation, not by transfer receipts or redirects alone." data-id="Status pembayaran ditentukan oleh konfirmasi server, bukan bukti transfer atau redirect semata.">Payment status is determined by server confirmation, not by transfer receipts or redirects alone.</li>
                                            @if($gatewayMode==='sandbox')<li class="i18n" data-en="Demo transactions record no real revenue. Demo keys are for member-portal testing only." data-id="Transaksi demo tidak mencatat pendapatan riil. Key demo hanya untuk pengujian portal member.">Demo transactions record no real revenue. Demo keys are for member-portal testing only.</li>@endif
                                        </ul>
                                    </div>
                                </details>
                                @error('accept_terms')<p class="ck-field-error" role="alert">{{ $message }}</p>@enderror
                            </div>

                            <button class="ck-btn ck-btn-primary ck-btn-full ck-submit" type="submit"><x-icon name="receipt" size="16"/> <span class="i18n" data-en="Continue to payment" data-id="Lanjutkan ke pembayaran">Continue to payment</span> <x-icon name="arrow" size="17"/></button>
                            <p class="ck-help i18n" data-en="Amount follows the server order. Payment is verified on the server — a redirect alone is not proof of payment." data-id="Nominal mengikuti pesanan server. Pembayaran diverifikasi di server — redirect saja bukan bukti lunas.">Amount follows the server order. Payment is verified on the server — a redirect alone is not proof of payment.</p>
                        </form>
                    @elseif(!$gatewayReady && !$order->gateway_status)
                        <div class="ck-notice is-warn" role="status"><x-icon name="info" size="20"/><div><strong class="i18n" data-en="Payment is not ready" data-id="Pembayaran belum siap">Payment is not ready</strong><p>{{ $gatewayIssue }} <span class="i18n" data-en="Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method." data-id="Pesanan Anda tersimpan; hubungi admin dan sertakan nomor pesanan. Setelah konfigurasi lengkap, muat ulang halaman ini untuk memilih metode pembayaran.">Your order is saved; contact admin with your order number. Once configured, reload this page to choose a method.</span></p></div></div>
                    @else
                        <div class="ck-notice" role="status"><x-icon name="shield" size="20"/><div><strong class="i18n" data-en="Waiting for gateway confirmation" data-id="Menunggu konfirmasi gateway">Waiting for gateway confirmation</strong><p class="i18n" data-en="Gateway status: {{ $order->gateway_status }}. Do not pay again before the status is confirmed. Contact admin with your order number if you need help." data-id="Status gateway: {{ $order->gateway_status }}. Jangan membayar ulang sebelum status dikonfirmasi. Hubungi admin dengan nomor pesanan jika memerlukan bantuan.">Gateway status: {{ $order->gateway_status }}. Do not pay again before the status is confirmed. Contact admin with your order number if you need help.</p></div></div>
                    @endif

                    @if($order->canBeCancelled())
                        <form class="ck-cancel" method="post" action="{{ route('checkout.cancel', $order->number) }}"
                              data-confirm-title="Cancel this order?"
                              data-confirm-action="Yes, cancel order"
                              data-confirm-tone="danger"
                              data-confirm-icon="ban"
                              data-confirm-hint="This action is permanent. You will need to create a new order to purchase again."
                              data-confirm="Are you sure you want to cancel order {{ $order->number }}? Any existing payment link will no longer be accepted by this invoice.">
                            @csrf
                            <div class="ck-cancel-copy">
                                <span class="ck-cancel-icon"><x-icon name="x-circle" size="20"/></span>
                                <span><strong>Cancel this order</strong><small>Close this unpaid invoice. This cannot be undone.</small></span>
                            </div>
                            <button type="submit" class="ck-cancel-confirm"><x-icon name="x-circle" size="17"/> Cancel order</button>
                            @error('order')<p class="ck-field-error" role="alert">{{ $message }}</p>@enderror
                        </form>
                    @endif

                    <div class="ck-confirm">
                        <span class="ck-confirm-dot" aria-hidden="true"></span>
                        <div class="ck-confirm-copy">
                            <strong class="i18n" data-en="Waiting for server confirmation" data-id="Menunggu konfirmasi server">Waiting for server confirmation</strong>
                            <p data-payment-poll-label class="i18n" data-en="Payment is verified on the server and refreshes automatically." data-id="Pembayaran diverifikasi di server dan diperbarui otomatis.">Payment is verified on the server and refreshes automatically.</p>
                        </div>
                        <button type="button" class="ck-text-btn" data-payment-refresh><x-icon name="reset" size="14"/> <span class="i18n" data-en="Check now" data-id="Periksa sekarang">Check now</span></button>
                    </div>
                @elseif($isCancelled)
                    <section class="ck-cancelled-result" role="status" aria-live="polite">
                        <div class="ck-cancelled-visual" aria-hidden="true">
                            <span class="ck-cancelled-ring"></span>
                            <span class="ck-cancelled-symbol"><x-icon name="close" size="30"/></span>
                            <span class="ck-cancelled-spark ck-spark-one"></span>
                            <span class="ck-cancelled-spark ck-spark-two"></span>
                        </div>
                        <span class="ck-cancelled-eyebrow">ORDER STATUS</span>
                        <div class="ck-cancelled-title" role="heading" aria-level="2">Order cancelled</div>
                        <p class="ck-cancelled-description">{{ $order->cancellation_reason ?: 'This order is no longer active.' }}</p>
                        <div class="ck-cancelled-detail"><x-icon name="lock" size="17"/><span>This invoice is closed and can no longer be used for payment. No further action is required.</span></div>
                        <a class="ck-cancelled-home" href="{{ route('home') }}"><span class="ck-cancelled-home-icon"><x-icon name="package" size="19"/></span><span class="ck-cancelled-home-copy"><strong>Browse available packages</strong><small>Start again with a new order</small></span><x-icon name="arrow" size="18"/></a>
                    </section>
                @else
                    <a class="ck-btn ck-btn-ghost ck-btn-full" href="{{ route('home') }}"><x-icon name="shopping" size="16"/> <span class="i18n" data-en="Back to package selection" data-id="Kembali ke pemilihan paket">Back to package selection</span></a>
                @endif
            </div>
        </main>
    </div>
</div>

<style>
.czo{--ck-surf:#2a2140;--ck-surf-2:#322848;--ck-line:#3d3456;--ck-line-soft:#34304d;--ck-text:#f4effa;--ck-muted:#b9abc9;--ck-accent:#a985ff;--ck-accent-strong:#b99dff;--ck-accent-bg:#3a2c55;--ck-lavender:#ccb9ee;--ck-ok:#6fe0ae;--ck-danger:#ef8c8c;--ck-warn:#e8b76a;--ck-shadow:0 16px 44px -22px rgba(18,10,32,.6)}
:root[data-theme="light"] .czo{--ck-surf:#ffffff;--ck-surf-2:#f7f4fb;--ck-line:#ddd5e7;--ck-line-soft:#e9e3f1;--ck-text:#241e2c;--ck-muted:#6a5e78;--ck-accent:#7c4dd4;--ck-accent-strong:#6c3fc0;--ck-accent-bg:#f0e9fb;--ck-lavender:#8468cf;--ck-ok:#1f9160;--ck-danger:#c84242;--ck-warn:#a56f24;--ck-shadow:0 16px 40px -24px rgba(60,44,90,.3)}
.czo{margin-inline:auto;max-width:1240px;padding:0 20px 48px;font-family:var(--font-sans,var(--font-ui,inherit));color:var(--ck-text);background:radial-gradient(1100px 480px at 18% -8%,rgba(169,133,255,.10),transparent 62%)}
.czo *,.czo *::before,.czo *::after{box-sizing:border-box}
.czo button,.czo input,.czo a{font-family:inherit}
.czo :focus-visible{outline:2px solid var(--ck-accent);outline-offset:2px;border-radius:6px}
.czo .invoice-ambience,.czo .invoice-card-glow{display:none}
.czo .invoice-shell.receipt-card{background:transparent;border:0;box-shadow:none;border-radius:0;overflow:visible;padding:0}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}

/* ── checkout page header & footer (rendered by layout, scoped to checkout) ── */
.ck-page-header{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;max-width:1240px;margin-inline:auto;padding:4px 20px 24px}
.ck-brand-link{display:inline-flex;align-items:center;gap:11px;text-decoration:none;color:var(--ck-text)}
.ck-brand-mark{width:38px;height:38px;object-fit:cover;border-radius:10px;box-shadow:0 3px 12px rgba(173,102,207,.25)}
.ck-brand-copy{display:grid;gap:3px}
.ck-brand-copy strong{font-size:19px;line-height:1;font-weight:800;letter-spacing:-.045em;color:var(--ck-text)}
.ck-brand-copy small{font-size:8.5px;line-height:1.2;letter-spacing:1.6px;color:var(--ck-muted);font-weight:650}
.ck-site-nav{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ck-text-link{display:inline-flex;align-items:center;gap:7px;padding:9px 12px;border-radius:10px;color:var(--ck-muted);font-size:13px;font-weight:650;text-decoration:none;transition:color .18s,background .18s}
.ck-text-link:hover{color:var(--ck-lavender);background:var(--ck-surf-2)}
.ck-secondary-cta{min-height:40px;padding:8px 14px;border-radius:10px;font-weight:700;font-size:13px}
.ck-site-nav .theme-switch{min-height:40px;margin:0}
.ck-page-footer{display:flex;align-items:center;justify-content:space-between;gap:14px 24px;flex-wrap:wrap;max-width:1240px;margin-inline:auto;padding:22px 20px 14px;border-top:1px solid var(--ck-line-soft);color:var(--ck-muted);background:transparent}
.ck-page-footer>*{min-width:0}
.ck-footer-copy{margin:0;font-size:12.5px;line-height:1.6;white-space:normal;overflow-wrap:anywhere;color:inherit}
.ck-license-note{display:inline-flex;align-items:center;gap:7px;font-weight:600;white-space:normal;overflow-wrap:anywhere}
.ck-license-note svg{color:var(--ck-accent);flex-shrink:0}

.ck-shell{display:grid;grid-template-columns:minmax(0,42%) minmax(0,58%);gap:28px;align-items:start}
.ck-zone{min-width:0}

/* ── left zone ── */
.ck-summary{background:linear-gradient(170deg,var(--ck-surf),color-mix(in srgb,var(--ck-surf) 93%,#000 7%));border:1px solid var(--ck-line);border-radius:16px;padding:24px;box-shadow:var(--ck-shadow);display:flex;flex-direction:column}
.ck-head{display:flex;flex-direction:column;gap:10px;padding-bottom:18px;border-bottom:1px solid var(--ck-line-soft)}
.ck-sum-title{margin:0;font-size:17px;line-height:1.25;letter-spacing:-.015em;font-weight:760;color:var(--ck-text)}
.ck-ref{display:flex;align-items:center;gap:10px}
.ck-ref code{font-size:13px;font-weight:700;color:var(--ck-text);overflow-wrap:anywhere;min-width:0}
.ck-copy{display:grid;place-items:center;width:30px;height:30px;flex-shrink:0;border:1px solid var(--ck-line);border-radius:9px;background:var(--ck-surf-2);color:var(--ck-muted);cursor:pointer;transition:color .18s,border-color .18s}
.ck-copy:hover{color:var(--ck-lavender);border-color:var(--ck-accent)}
.ck-eyebrow{font-size:12px;font-weight:650;letter-spacing:.02em;color:var(--ck-lavender)}
.ck-block{padding-top:20px;display:flex;flex-direction:column;gap:12px}
.ck-name{margin:0;font-size:clamp(21px,2.3vw,26px);line-height:1.2;letter-spacing:-.02em;font-weight:780;color:var(--ck-text);word-break:break-word}
.ck-meta{display:flex;align-items:center;flex-wrap:wrap;gap:6px 8px;margin:0;font-size:13.5px;color:var(--ck-text)}
.ck-meta-key{color:var(--ck-muted)}
.ck-meta strong{font-weight:700}
.ck-meta-sep{width:4px;height:4px;border-radius:50%;background:var(--ck-line);flex-shrink:0}
.ck-activation{margin:0;font-size:13px;line-height:1.55;color:var(--ck-muted)}
.ck-target{display:flex;align-items:baseline;flex-wrap:wrap;gap:6px;margin:0;font-size:12.5px;color:var(--ck-muted)}
.ck-target code{font-size:12.5px;font-weight:700;color:var(--ck-text);overflow-wrap:anywhere}
.ck-game-list{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:6px}
.ck-game-chip{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--ck-line);background:var(--ck-surf-2);color:var(--ck-text);border-radius:999px;padding:5px 11px;font-size:12.5px}
.ck-game-chip svg{color:var(--ck-ok)}
.ck-total{display:flex;flex-direction:column;gap:12px;padding-top:20px;border-top:1px solid var(--ck-line)}
.ck-total-label{font-size:13px;font-weight:650;color:var(--ck-muted)}
.ck-total-main{display:flex;align-items:center;flex-wrap:wrap;gap:10px 14px;justify-content:space-between}
.ck-amount{display:flex;align-items:baseline;gap:4px;font-size:clamp(32px,4vw,42px);font-weight:800;letter-spacing:-.04em;line-height:1;font-variant-numeric:tabular-nums;color:var(--ck-text)}
.ck-amount small{font-size:.55em;font-weight:700;color:var(--ck-muted)}
.ck-badge{display:inline-flex;align-items:center;gap:7px;padding:5px 11px;border-radius:999px;font-size:12.5px;font-weight:700;white-space:nowrap}
.ck-badge i{width:7px;height:7px;border-radius:50%;background:currentColor;flex-shrink:0}
.ck-badge-ok{color:var(--ck-ok);background:color-mix(in srgb,var(--ck-ok) 14%,transparent)}
.ck-badge-no{color:var(--ck-danger);background:color-mix(in srgb,var(--ck-danger) 14%,transparent)}
.ck-badge-wait,.ck-badge-pend{color:var(--ck-warn);background:color-mix(in srgb,var(--ck-warn) 14%,transparent)}
.ck-badge-sandbox{color:var(--ck-muted);background:var(--ck-surf-2);border:1px solid var(--ck-line);font-weight:600}
.ck-h{margin:0;font-size:13px;font-weight:720;color:var(--ck-lavender)}
.ck-list{display:flex;flex-direction:column;margin:0}
.ck-row{display:flex;align-items:baseline;justify-content:space-between;gap:16px;padding:8px 0;font-size:13.5px}
.ck-row+.ck-row{border-top:1px solid var(--ck-line-soft)}
.ck-row dt{color:var(--ck-muted);flex-shrink:0}
.ck-row dd{margin:0;text-align:right;font-weight:650;overflow-wrap:anywhere;min-width:0;color:var(--ck-text)}
.ck-row dd.is-ok{color:var(--ck-ok)}.ck-row dd.is-no{color:var(--ck-danger)}.ck-row dd.is-wait,.ck-row dd.is-pend{color:var(--ck-warn)}
.ck-note{display:flex;gap:9px;align-items:flex-start;padding-top:18px;border-top:1px solid var(--ck-line-soft);font-size:12.5px;line-height:1.6;color:var(--ck-muted)}
.ck-note svg{flex-shrink:0;margin-top:2px;color:var(--ck-accent)}
.ck-note p{margin:0}
.ck-note{display:flex;gap:9px;align-items:flex-start;font-size:12.5px;line-height:1.6;color:var(--ck-muted)}
.ck-note svg{flex-shrink:0;margin-top:2px;color:var(--ck-accent)}
.ck-note p{margin:0}
.ck-note-inline{margin:0 0 4px}

/* ── right zone ── */
.ck-pay{padding:6px 4px}
.ck-pay-inner{max-width:540px;margin-inline:auto;display:flex;flex-direction:column;gap:24px}
.ck-nav{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.ck-back{display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:600;color:var(--ck-muted);text-decoration:none;transition:color .18s}
.ck-back svg{transform:rotate(180deg)}
.ck-back:hover{color:var(--ck-lavender)}
.ck-lang{display:inline-flex;border:1px solid var(--ck-line);border-radius:999px;padding:3px;background:var(--ck-surf-2)}
.ck-lang-btn{border:0;background:transparent;color:var(--ck-muted);font-size:11.5px;font-weight:800;padding:5px 12px;border-radius:999px;cursor:pointer;transition:background .18s,color .18s}
.ck-lang-btn.is-active{background:var(--ck-accent);color:#221638}
.ck-steps{display:flex;align-items:center;gap:8px;list-style:none;margin:0;padding:0;flex-wrap:wrap}
.ck-step{display:flex;align-items:center;gap:8px;color:var(--ck-muted);font-size:13px;font-weight:600}
.ck-step+.ck-step::before{content:"";width:16px;height:2px;background:var(--ck-line-soft);flex-shrink:0}
.ck-count{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:var(--ck-surf-2);border:1px solid var(--ck-line);color:var(--ck-muted);font-size:11.5px;font-weight:800}
.ck-step.is-done{color:var(--ck-text)}
.ck-step.is-done .ck-count{background:var(--ck-accent);border-color:var(--ck-accent);color:#221638}
.ck-step.is-current{color:var(--ck-lavender)}
.ck-step.is-current .ck-count{border-color:var(--ck-accent);color:var(--ck-lavender)}
.ck-intro{display:flex;flex-direction:column;gap:6px}
.ck-title{font-size:clamp(24px,2.9vw,31px);letter-spacing:-.02em;line-height:1.15;font-weight:760;margin:0}
.ck-subtitle{font-size:14px;color:var(--ck-muted);line-height:1.6;margin:0;max-width:46ch}

.ck-payarea{display:flex;flex-direction:column;gap:16px}
.ck-methods{display:grid;gap:10px;border:0;padding:0;margin:0}
.ck-method{display:grid;grid-template-columns:44px minmax(0,1fr) auto;align-items:center;gap:14px;padding:15px 16px;border:1px solid var(--ck-line);border-radius:14px;background:var(--ck-surf-2);cursor:pointer;transition:border-color .18s,background .18s,box-shadow .18s}
.ck-method:hover{border-color:var(--ck-accent)}
.ck-method:has(input:checked){border-color:var(--ck-accent);background:var(--ck-accent-bg);box-shadow:0 0 0 1px var(--ck-accent)}
.ck-method:has(input:focus-visible){outline:2px solid var(--ck-accent);outline-offset:2px}
.ck-method input{position:absolute;opacity:0;pointer-events:none}
.ck-method-icon,.ck-method-mark{display:grid;place-items:center;width:44px;height:44px;border-radius:12px;background:var(--ck-surf);flex-shrink:0}
.ck-method-icon{color:var(--ck-accent)}
.ck-method-mark{color:var(--ck-muted);font-weight:800;font-size:15px}
.ck-method-copy{min-width:0}
.ck-method-copy strong{display:block;font-size:14px;color:var(--ck-text)}
.ck-method-copy>small{display:block;font-size:12.5px;color:var(--ck-muted);margin-top:3px}
.ck-coming-tag{display:inline-block;font-size:9px;letter-spacing:.06em;color:var(--ck-accent);margin-left:6px;vertical-align:middle}
.ck-method-check{display:grid;place-items:center;width:22px;height:22px;border:1px solid var(--ck-line);border-radius:50%;flex-shrink:0;color:#221638}
.ck-method-check svg{opacity:0}
.ck-method:has(input:checked) .ck-method-check{background:var(--ck-accent);border-color:var(--ck-accent)}
.ck-method:has(input:checked) .ck-method-check svg{opacity:1}
.ck-method.is-disabled{opacity:.55;cursor:not-allowed;pointer-events:none}

.ck-terms{display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap}
.ck-terms-consent{display:grid;grid-template-columns:20px minmax(0,1fr);align-items:flex-start;gap:10px;cursor:pointer;font-size:13.5px;line-height:1.5;flex:1;min-width:220px}
.ck-terms-consent input{position:absolute;opacity:0;pointer-events:none}
.ck-consent-mark{display:grid;place-items:center;width:20px;height:20px;border:1px solid var(--ck-line);border-radius:6px;background:var(--ck-surf-2);color:transparent;transition:background .15s,border-color .15s}
.ck-terms-consent input:checked+.ck-consent-mark{background:var(--ck-accent);border-color:var(--ck-accent);color:#221638}
.ck-terms-consent input:focus-visible+.ck-consent-mark{outline:2px solid var(--ck-accent);outline-offset:2px}
.ck-terms-details{flex:1;min-width:200px;font-size:12.5px;color:var(--ck-muted)}
.ck-terms-details summary{list-style:none;cursor:pointer;color:var(--ck-accent);font-weight:700;width:fit-content;display:flex;gap:5px;align-items:center}
.ck-terms-details summary::-webkit-details-marker{display:none}
.ck-terms-details ul{padding-left:16px;margin:8px 0 0;line-height:1.65;list-style:disc}
.ck-terms-details li+li{margin-top:6px}
.ck-field-error{color:var(--ck-danger);font-size:12.5px;margin-top:6px}

.ck-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:12px;font-size:14.5px;font-weight:700;padding:13px 18px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .18s,border-color .18s,box-shadow .18s,opacity .18s;white-space:normal}
.ck-btn-primary{background:var(--ck-accent);color:#221638;min-height:50px;box-shadow:0 12px 26px -14px var(--ck-accent)}
.ck-btn-primary:hover{background:var(--ck-accent-strong)}
.ck-btn-ghost{background:transparent;border-color:var(--ck-line);color:var(--ck-text)}
.ck-btn-ghost:hover{border-color:var(--ck-accent);color:var(--ck-lavender)}
.ck-btn-full{width:100%}
.ck-btn.is-submitting{pointer-events:none;opacity:.7}
.ck-help{font-size:12.5px;line-height:1.6;color:var(--ck-muted);text-align:center;margin-top:2px}
.ck-payarea:has(.ck-terms-consent input:not(:checked)) .ck-submit{opacity:.5;box-shadow:none;cursor:not-allowed}

.ck-notice{display:flex;gap:12px;padding:14px 15px;border:1px solid var(--ck-line);border-radius:13px;background:var(--ck-surf-2);font-size:13px}
.ck-notice>svg{flex-shrink:0;margin-top:2px;color:var(--ck-accent)}
.ck-notice strong{display:block;font-size:13px}
.ck-notice p{margin:4px 0 0;font-size:12.5px;line-height:1.6;color:var(--ck-muted)}
.ck-notice.is-warn{border-color:color-mix(in srgb,var(--ck-warn) 45%,transparent);background:color-mix(in srgb,var(--ck-warn) 10%,transparent)}
.ck-notice.is-warn>svg{color:var(--ck-warn)}
.ck-review .ck-btn{margin-top:10px}
.ck-cancel{border-top:1px solid var(--ck-line-soft);padding-top:14px;display:flex;flex-direction:column;gap:10px}
.ck-cancel summary{list-style:none;cursor:pointer;color:var(--ck-muted);font-weight:700;font-size:13px;width:fit-content;transition:color .18s}

.ck-cancel summary:hover{color:var(--ck-lavender)}
.ck-paidkey{padding:18px;border:1px solid var(--ck-line);border-radius:14px;background:var(--ck-surf-2);display:flex;flex-direction:column;gap:12px}
.ck-key-value{display:block;font-family:'Cascadia Mono','Consolas',ui-monospace,monospace;font-size:15px;font-weight:700;letter-spacing:.02em;overflow-wrap:anywhere;user-select:all;background:var(--ck-surf);border:1px solid var(--ck-line);border-radius:10px;padding:12px 14px}
.ck-key-actions{display:flex;flex-wrap:wrap;gap:10px}
.ck-key-actions .ck-btn{flex:1;min-width:150px}

.ck-confirm{display:flex;align-items:center;gap:12px;border-top:1px solid var(--ck-line-soft);padding-top:16px}
.ck-confirm-dot{width:9px;height:9px;border-radius:50%;background:var(--ck-accent);flex-shrink:0;animation:ckPulse 1.6s infinite}
@keyframes ckPulse{0%,100%{opacity:1}50%{opacity:.35}}
.ck-confirm-copy{flex:1;min-width:0}
.ck-confirm-copy strong{display:block;font-size:13px}
.ck-confirm-copy p{margin:2px 0 0;font-size:12.5px;line-height:1.55;color:var(--ck-muted)}
.ck-text-btn{border:0;background:transparent;color:var(--ck-accent);font-weight:700;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:color .18s}
.ck-text-btn:hover{color:var(--ck-lavender)}

@media(max-width:980px){.ck-shell{grid-template-columns:1fr;gap:20px}}
@media(max-width:760px){.ck-page-header{gap:12px;padding:0 14px 18px}}
@media(max-width:560px){.czo{padding:0 14px 32px}.ck-summary{padding:18px}.ck-row{flex-direction:column;align-items:flex-start;gap:2px}.ck-row dd{text-align:left}.ck-total-main{align-items:flex-start}.ck-pay{padding:2px}.ck-nav{gap:10px}.ck-key-actions{flex-direction:column}.ck-site-nav{width:100%;justify-content:space-between;border-top:1px solid var(--ck-line-soft);padding-top:10px}.ck-page-footer{flex-direction:column;align-items:flex-start;gap:10px;padding:18px 14px 6px}.ck-confirm{flex-wrap:wrap;gap:8px 12px}.ck-confirm .ck-text-btn{margin-left:auto}.ck-terms-consent,.ck-terms-details{min-width:0}.ck-method{gap:12px;padding:13px 14px}}
@media(prefers-reduced-motion:reduce){.ck-confirm-dot{animation:none}.ck-btn,.ck-method,.ck-back,.ck-copy,.ck-lang-btn,.ck-text-btn,.ck-cancel summary,.ck-text-link{transition:none}}

/* Clear, deliberate invoice cancellation control. */
.ck-cancel{display:flex;flex-direction:column;gap:14px;margin-top:2px;padding:16px;border:1px solid rgba(239,108,132,.42);border-radius:16px;background:linear-gradient(145deg,color-mix(in srgb,#a72d49 13%,var(--ck-surf-2)),var(--ck-surf-2));box-shadow:0 12px 30px -24px rgba(239,90,120,.65)}
.ck-cancel-copy{display:flex;align-items:center;gap:12px;min-width:0}
.ck-cancel-copy>span:last-child{display:flex;flex-direction:column;gap:4px;min-width:0}
.ck-cancel-copy strong{font-size:14px;font-weight:800;color:#ff8799}
.ck-cancel-copy small{font-size:12px;line-height:1.5;color:var(--ck-muted)}
.ck-head{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;column-gap:12px;row-gap:10px}
.ck-head .ck-ref{grid-column:1/-1}
.ck-expiry{display:inline-flex;align-items:center;gap:8px;min-width:112px;padding:8px 10px;border:1px solid color-mix(in srgb,var(--ck-warn) 38%,var(--ck-line));border-radius:12px;background:color-mix(in srgb,var(--ck-warn) 10%,var(--ck-surf-2));color:var(--ck-warn)}
.ck-expiry-icon{display:grid;place-items:center;width:28px;height:28px;flex:none;border-radius:9px;background:color-mix(in srgb,var(--ck-warn) 15%,transparent)}
.ck-expiry-copy{display:flex;flex-direction:column;gap:2px;min-width:0}
.ck-expiry-copy small{font-size:8px;line-height:1.2;font-weight:850;letter-spacing:.1em;opacity:.8}
.ck-expiry-copy strong{font-size:13px;line-height:1.2;font-variant-numeric:tabular-nums;letter-spacing:.04em;white-space:nowrap}
.ck-expiry.is-expired{border-color:#ed647b;background:rgba(198,59,88,.12);color:#ff8799}
.ck-countdown{font-size:13px;font-weight:800;color:inherit}
@media(max-width:380px){.ck-expiry{min-width:0;padding:7px 8px;gap:6px}.ck-expiry-icon{width:25px;height:25px}.ck-expiry-copy small{font-size:7px}.ck-expiry-copy strong{font-size:12px}.ck-sum-title{font-size:15px}}




.ck-cancel-icon{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;color:#ff7188;background:rgba(190,35,66,.19);border:1px solid rgba(255,105,130,.48)}
.ck-cancel-icon svg{width:20px;height:20px;stroke-width:2.2}
.ck-cancel-label{display:flex;flex-direction:column;gap:4px;min-width:0}
.ck-cancel-label strong{font-size:14px;line-height:1.35;font-weight:800;color:#ff8799;letter-spacing:.005em}
.ck-cancel-label small{font-size:11.5px;line-height:1.45;color:var(--ck-muted)}




.ck-cancel-confirm{min-height:48px;width:100%;display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:12px 16px;border:1px solid #ed647b;border-radius:11px;background:linear-gradient(135deg,#c63b58,#9e263f);color:#fff;font:inherit;font-size:13px;font-weight:850;letter-spacing:.01em;cursor:pointer;box-shadow:0 9px 22px -13px rgba(237,80,110,.9);transition:transform .2s,background .2s,border-color .2s,box-shadow .2s}
.ck-cancel-confirm:hover{background:linear-gradient(135deg,#d33d5b,#a92745);border-color:#ff8799;box-shadow:0 12px 24px -12px rgba(237,80,110,.9);transform:translateY(-1px)}
.ck-cancel-confirm:active{transform:scale(.985)}
@media(max-width:560px){.ck-cancel{padding:14px}.ck-cancel-icon{width:38px;height:38px}.ck-cancel-copy strong{font-size:13px}.ck-cancel-copy small{font-size:11px}.ck-deadline-row dd{align-items:flex-start}}
@media(prefers-reduced-motion:reduce){.ck-cancel,.ck-cancel-confirm{transition:none}}

/* Responsive invoice experience — refined layout, motion and touch targets. */
.czo{width:100%;max-width:1320px;padding-inline:clamp(14px,2.5vw,30px);padding-bottom:clamp(28px,5vw,56px);isolation:isolate}
.ck-shell{gap:clamp(18px,2.4vw,34px);grid-template-columns:minmax(300px,.88fr) minmax(0,1.12fr)}
.ck-summary,.ck-pay-inner{animation:ckReveal .68s cubic-bezier(.2,.75,.25,1) both}
.ck-summary{animation-delay:.06s;position:relative;overflow:hidden;backdrop-filter:blur(12px)}
.ck-summary:before{content:"";position:absolute;inset:0 0 auto;height:2px;background:linear-gradient(90deg,transparent,var(--ck-accent),var(--ck-lavender),transparent);opacity:.75;transform:scaleX(.8);transform-origin:left;animation:ckLineIn .9s .2s both}
.ck-pay-inner>*{animation:ckReveal .58s cubic-bezier(.2,.75,.25,1) both}
.ck-pay-inner>*:nth-child(1){animation-delay:.08s}.ck-pay-inner>*:nth-child(2){animation-delay:.14s}.ck-pay-inner>*:nth-child(3){animation-delay:.2s}.ck-pay-inner>*:nth-child(4){animation-delay:.26s}.ck-pay-inner>*:nth-child(5){animation-delay:.32s}.ck-pay-inner>*:nth-child(6){animation-delay:.38s}
.ck-notice,.ck-payarea,.ck-confirm,.ck-paidkey{border-radius:16px;transition:transform .24s ease,border-color .24s ease,box-shadow .24s ease}
.ck-notice{padding:clamp(15px,2vw,20px);gap:13px;box-shadow:0 10px 28px -24px rgba(0,0,0,.8)}
.ck-notice>svg{width:21px;height:21px;padding:2px;border-radius:8px;box-sizing:content-box;background:var(--ck-accent-bg)}
.ck-notice strong{font-size:14px;line-height:1.45}
.ck-notice p{font-size:13px;line-height:1.7;overflow-wrap:anywhere}
.ck-confirm{display:grid;grid-template-columns:10px minmax(0,1fr) auto;align-items:center;gap:12px;padding:16px;border:1px solid var(--ck-line);background:linear-gradient(120deg,var(--ck-surf-2),color-mix(in srgb,var(--ck-surf-2) 75%,var(--ck-accent-bg)));}
.ck-confirm-dot{box-shadow:0 0 0 5px color-mix(in srgb,var(--ck-accent) 13%,transparent);margin:0 2px}
.ck-confirm-copy strong{font-size:13.5px;line-height:1.4}
.ck-confirm-copy p{font-size:12px;line-height:1.55;overflow-wrap:anywhere}
.ck-text-btn{min-height:40px;padding:8px 10px;border:1px solid transparent;border-radius:10px;white-space:nowrap;transition:background .2s,border-color .2s,transform .2s}
.ck-text-btn:hover{background:var(--ck-accent-bg);border-color:var(--ck-line);transform:translateY(-1px)}
.ck-steps{gap:7px 10px}
.ck-step{font-size:12.5px;line-height:1.35;white-space:nowrap}
.ck-step+.ck-step::before{width:clamp(8px,1.3vw,18px)}
.ck-count{width:25px;height:25px;transition:transform .25s,box-shadow .25s}
.ck-step.is-current .ck-count{box-shadow:0 0 0 5px color-mix(in srgb,var(--ck-accent) 13%,transparent);animation:ckStepPulse 2s ease-in-out infinite}
.ck-title{font-size:clamp(25px,3vw,34px);line-height:1.12;text-wrap:balance}
.ck-subtitle{font-size:clamp(13px,1.3vw,15px);line-height:1.75;max-width:54ch}
.ck-btn{min-height:48px;transition:transform .22s cubic-bezier(.2,.7,.2,1),box-shadow .22s,background .22s,border-color .22s}
.ck-btn-primary:hover{transform:translateY(-2px);box-shadow:0 15px 28px -14px var(--ck-accent)}
.ck-btn:active,.ck-text-btn:active{transform:translateY(0) scale(.985)}
.ck-summary .ck-block,.ck-total,.ck-note{min-width:0}
.ck-row dd{overflow-wrap:anywhere;word-break:break-word}
.ck-page-header{width:100%;max-width:1320px;padding:clamp(12px,2vw,22px) clamp(14px,2.5vw,30px) 18px}
.ck-page-footer{width:100%;max-width:1320px;padding-inline:clamp(14px,2.5vw,30px);padding-bottom:max(16px,env(safe-area-inset-bottom))}
.checkout-shell .storefront-main{flex:1;min-width:0;padding:0 0 max(18px,env(safe-area-inset-bottom))}
@keyframes ckReveal{from{opacity:0;transform:translate3d(0,18px,0) scale(.99)}to{opacity:1;transform:translate3d(0,0,0) scale(1)}}
@keyframes ckLineIn{from{opacity:0;transform:scaleX(.1)}to{opacity:.75;transform:scaleX(.8)}}
@keyframes ckStepPulse{0%,100%{box-shadow:0 0 0 4px color-mix(in srgb,var(--ck-accent) 10%,transparent)}50%{box-shadow:0 0 0 7px color-mix(in srgb,var(--ck-accent) 17%,transparent)}}
@media(max-width:980px){
 .ck-shell{grid-template-columns:minmax(0,1fr);gap:18px}
 .ck-pay{order:1;padding:0}
 .ck-summary{order:2}
 .ck-pay-inner{max-width:760px;gap:20px}
 .ck-summary{max-width:760px;width:100%;margin-inline:auto}
}
@media(max-width:600px){
 .czo{padding:0 13px max(26px,env(safe-area-inset-bottom))}
 .ck-shell{gap:14px}
 .ck-pay-inner{gap:17px}
 .ck-summary{padding:16px;border-radius:17px}
 .ck-head{padding-bottom:14px}
 .ck-sum-title{font-size:16px}
 .ck-block{padding-top:15px;gap:9px}
 .ck-name{font-size:21px}
 .ck-total{padding-top:15px;gap:10px}
 .ck-amount{font-size:clamp(30px,8vw,38px)}
 .ck-row{flex-direction:row;align-items:flex-start;gap:10px;padding:9px 0;font-size:12.5px}
 .ck-row dt{flex:0 0 34%;white-space:normal}
 .ck-row dd{flex:1;text-align:right;min-width:0}
 .ck-note{padding-top:14px;font-size:12px}
 .ck-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;align-items:start}
 .ck-step{display:grid;grid-template-columns:27px minmax(0,1fr);gap:7px;align-items:center;white-space:normal;font-size:11px;line-height:1.35}
 .ck-step+.ck-step::before{display:none}
 .ck-count{width:25px;height:25px}
 .ck-title{font-size:clamp(25px,7vw,31px)}
 .ck-subtitle{font-size:13px;line-height:1.65}
 .ck-notice{border-radius:15px;padding:15px;gap:11px}
 .ck-notice p{font-size:12.5px}
 .ck-confirm{grid-template-columns:9px minmax(0,1fr);gap:10px;padding:14px;border-radius:14px}
 .ck-confirm .ck-text-btn{grid-column:2;justify-self:start;margin:0;padding:7px 10px}
 .ck-confirm-copy strong{font-size:13px}
 .ck-confirm-copy p{font-size:11.5px}
 .ck-page-header{padding:12px 13px 15px;gap:10px}
 .ck-brand-mark{width:34px;height:34px}
 .ck-brand-copy strong{font-size:17px}
 .ck-brand-copy small{font-size:8px;letter-spacing:1.3px}
 .ck-site-nav{width:100%;display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:6px;padding-top:10px}
 .ck-site-nav .ck-text-link{padding:9px 8px;font-size:11px;min-width:0}
 .ck-site-nav .ck-secondary-cta{min-height:38px;padding:7px 9px;font-size:11px;white-space:nowrap}
 .ck-site-nav .ck-lang{padding:2px}
 .ck-site-nav .ck-lang-btn{padding:5px 8px;font-size:10px}
 .ck-site-nav .theme-switch{min-height:36px}
 .ck-page-footer{padding:16px 13px max(16px,env(safe-area-inset-bottom));gap:8px}
 .ck-footer-copy,.ck-license-note{font-size:11px;line-height:1.5}
 .ck-method{grid-template-columns:40px minmax(0,1fr) 22px;padding:12px;gap:10px}
 .ck-method-icon,.ck-method-mark{width:40px;height:40px}
 .ck-terms{gap:12px}
 .ck-terms-consent{font-size:12.5px}
 .ck-terms-details{font-size:12px}
 .ck-help{font-size:11.5px}
}
@media(max-width:370px){
 .ck-site-nav{grid-template-columns:minmax(0,1fr) auto;}
 .ck-site-nav .ck-text-link{grid-column:1/-1;border-bottom:1px solid var(--ck-line-soft);padding:6px 2px 9px}
 .ck-summary{padding:14px}
 .ck-row dt{flex-basis:31%}
 .ck-step{font-size:10px;grid-template-columns:24px minmax(0,1fr);gap:5px}
 .ck-count{width:23px;height:23px}
}
@media(hover:hover) and (pointer:fine){.ck-summary:hover{border-color:color-mix(in srgb,var(--ck-accent) 48%,var(--ck-line));box-shadow:0 20px 52px -28px rgba(18,10,32,.75)}}
@media(prefers-reduced-motion:reduce){
 .ck-summary,.ck-pay-inner,.ck-pay-inner>*,.ck-summary:before{animation:none!important;transition:none!important}
 .ck-step.is-current .ck-count,.ck-confirm-dot{animation:none!important}
 html:focus-within{scroll-behavior:auto}
}

/* Premium pending invoice refinement v2 */
.ck-shell{grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:clamp(20px,3vw,40px);align-items:start}
.ck-pay-inner{max-width:660px;gap:clamp(18px,2.2vw,26px)}
.ck-summary{border-radius:20px;padding:clamp(18px,2.4vw,28px);box-shadow:0 18px 48px -32px rgba(0,0,0,.7)}
.ck-notice{align-items:flex-start;border-radius:18px;padding:clamp(14px,1.8vw,19px);gap:12px}
.ck-notice>svg{width:20px;height:20px;box-sizing:content-box;padding:8px;border-radius:12px;background:var(--ck-accent-bg);margin:0;flex:none}
.ck-notice>div{min-width:0}
.ck-notice strong{font-size:clamp(13px,1.2vw,15px);line-height:1.45}
.ck-notice p{font-size:clamp(12px,1.1vw,14px);line-height:1.7;margin-top:5px;overflow-wrap:anywhere}
.ck-confirm{display:grid;grid-template-columns:10px minmax(0,1fr) auto;align-items:center;gap:13px;padding:15px 16px;border:1px solid var(--ck-line);border-radius:16px;background:color-mix(in srgb,var(--ck-surf-2) 88%,transparent)}
.ck-confirm-copy strong{font-size:13px;line-height:1.45}
.ck-confirm-copy p{font-size:12px;line-height:1.55;margin-top:3px}
.ck-text-btn{padding:9px 11px;border-radius:10px;min-height:38px;white-space:nowrap}
.ck-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;align-items:stretch}
.ck-step{min-width:0;display:flex;align-items:center;gap:8px;font-size:12px;line-height:1.35;white-space:normal}
.ck-step+.ck-step::before{display:none}
.ck-count{width:28px;height:28px;flex:0 0 28px}
.ck-step-txt{min-width:0;overflow-wrap:anywhere}
.ck-intro{gap:9px}
.ck-title{font-size:clamp(26px,3.2vw,38px);letter-spacing:-.045em;line-height:1.08;text-wrap:balance}
.ck-subtitle{font-size:clamp(13px,1.25vw,15px);line-height:1.72;max-width:58ch}
.ck-payarea{gap:14px}
.ck-summary,.ck-notice,.ck-confirm,.ck-payarea,.ck-paidkey,.ck-method{transition:transform .28s cubic-bezier(.2,.75,.25,1),box-shadow .28s,border-color .28s,background .28s}
.ck-summary:hover,.ck-notice:hover,.ck-confirm:hover{transform:translateY(-2px)}
.ck-summary:before{pointer-events:none}
.ck-btn{min-height:50px}
.ck-page-header{max-width:1320px;padding:clamp(12px,2vw,20px) clamp(14px,2.5vw,30px) clamp(14px,2vw,22px)}
.ck-brand-mark{width:42px;height:42px;border-radius:13px}
.ck-brand-copy strong{font-size:21px}
.ck-site-nav{gap:7px}
.ck-site-nav .ck-text-link{padding:10px 12px}
.ck-site-nav .ck-secondary-cta{min-height:42px}
.ck-site-nav .theme-switch{min-height:42px}
@media(max-width:980px){
 .ck-shell{grid-template-columns:minmax(0,1fr);gap:18px}
 .ck-pay{order:1;padding:0}
 .ck-summary{order:2;max-width:none;width:100%}
 .ck-pay-inner{max-width:760px;width:100%;margin-inline:auto}
}
@media(max-width:600px){
 .czo{padding:0 14px max(28px,env(safe-area-inset-bottom));max-width:560px}
 .ck-shell{gap:17px}
 .ck-pay-inner{gap:18px}
 .ck-steps{gap:6px;padding:2px 0}
 .ck-step{font-size:10.5px;gap:6px;align-items:center}
 .ck-count{width:25px;height:25px;flex-basis:25px;font-size:11px}
 .ck-step-txt{line-height:1.3}
 .ck-title{font-size:clamp(26px,7.1vw,32px);line-height:1.1}
 .ck-subtitle{font-size:13px;line-height:1.68}
 .ck-notice{padding:14px;border-radius:16px;gap:10px}
 .ck-notice>svg{width:18px;height:18px;padding:7px}
 .ck-notice strong{font-size:13px}
 .ck-notice p{font-size:12px;line-height:1.65}
 .ck-confirm{grid-template-columns:9px minmax(0,1fr) auto;gap:9px;padding:12px 13px;border-radius:14px}
 .ck-confirm-copy strong{font-size:12px}
 .ck-confirm-copy p{font-size:11px;line-height:1.5}
 .ck-confirm .ck-text-btn{grid-column:auto;justify-self:end;margin:0;padding:7px 8px;min-height:34px;font-size:11px}
 .ck-summary{padding:17px;border-radius:17px}
 .ck-head{gap:9px;padding-bottom:14px}
 .ck-sum-title{font-size:16px}
 .ck-ref code{font-size:12px}
 .ck-block{padding-top:16px;gap:9px}
 .ck-name{font-size:20px}
 .ck-total{padding-top:16px;gap:9px}
 .ck-total-main{gap:8px;align-items:center}
 .ck-amount{font-size:clamp(30px,8vw,36px)}
 .ck-badge{font-size:10.5px;padding:5px 8px}
 .ck-row{display:grid;grid-template-columns:minmax(72px,.7fr) minmax(0,1.3fr);gap:10px;align-items:start;padding:8px 0;font-size:12px}
 .ck-row dt{min-width:0;white-space:normal}
 .ck-row dd{text-align:right;min-width:0;overflow-wrap:anywhere}
 .ck-note{padding-top:14px;font-size:11.5px}
 .ck-page-header{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;padding:12px 14px 14px}
 .ck-brand-link{gap:9px}
 .ck-brand-mark{width:36px;height:36px;border-radius:11px}
 .ck-brand-copy strong{font-size:18px}
 .ck-brand-copy small{font-size:8px;letter-spacing:1.5px}
 .ck-site-nav{display:grid;grid-template-columns:minmax(0,1fr) auto auto 38px;align-items:center;gap:5px;width:100%;padding-top:10px;border-top:1px solid var(--ck-line-soft)}
 .ck-site-nav .ck-text-link{min-width:0;justify-content:center;gap:5px;padding:8px 5px;font-size:11px;white-space:nowrap}
 .ck-site-nav .ck-text-link svg{width:14px;height:14px;flex:none}
 .ck-site-nav .ck-secondary-cta{min-width:0;min-height:38px;padding:6px 8px;gap:5px;font-size:10.5px;white-space:nowrap}
 .ck-site-nav .ck-secondary-cta svg{width:13px;height:13px;flex:none}
 .ck-site-nav .ck-lang{padding:2px;gap:0}
 .ck-site-nav .ck-lang-btn{padding:5px 6px;font-size:9px}
 .ck-site-nav .theme-switch{width:38px;height:38px;min-height:38px;padding:0;justify-content:center;border-radius:11px;gap:0;font-size:0}
 .ck-site-nav .theme-switch [data-theme-label]{display:none}
 .ck-site-nav .theme-switch svg{width:16px;height:16px}
 .ck-page-footer{padding:15px 14px max(18px,env(safe-area-inset-bottom));gap:7px}
 .ck-footer-copy,.ck-license-note{font-size:10.5px}
}
@media(max-width:380px){
 .ck-site-nav{grid-template-columns:minmax(0,1fr) auto auto 36px;gap:3px}
 .ck-site-nav .ck-text-link{font-size:10px;padding-inline:2px}
 .ck-site-nav .ck-secondary-cta{font-size:9.5px;padding-inline:5px}
 .ck-site-nav .ck-secondary-cta svg:first-child{display:none}
 .ck-site-nav .theme-switch{width:36px;height:36px;min-height:36px}
 .ck-steps{gap:4px}
 .ck-step{font-size:9.5px;gap:5px}
 .ck-count{width:23px;height:23px;flex-basis:23px}
 .ck-confirm{grid-template-columns:8px minmax(0,1fr);gap:8px}
 .ck-confirm .ck-text-btn{grid-column:2;justify-self:start;padding:6px 0}
}
@media(hover:hover) and (pointer:fine){.ck-method:hover,.ck-paidkey:hover{transform:translateY(-2px);box-shadow:0 14px 30px -24px var(--ck-accent)}}
@media(prefers-reduced-motion:reduce){.ck-summary:hover,.ck-notice:hover,.ck-confirm:hover,.ck-method:hover,.ck-paidkey:hover{transform:none!important}}

/* Checkout hierarchy: progress first, invoice details second, payment choices last. */
.ck-shell{display:flex!important;flex-direction:column!important;align-items:stretch!important;gap:clamp(18px,2.4vw,28px)!important;}
.ck-steps{order:0!important;width:100%;max-width:920px;margin:0 auto!important;padding:15px 18px!important;display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));align-items:center;gap:10px!important;border:1px solid var(--ck-line);border-radius:16px;background:linear-gradient(135deg,var(--ck-surf),var(--ck-surf-2));box-shadow:0 12px 30px -24px rgba(0,0,0,.65);}
.ck-summary{order:1!important;width:100%;max-width:920px;margin:0 auto!important;}
.ck-pay{order:2!important;width:100%;max-width:920px;margin:0 auto!important;padding:0!important;}
.ck-pay-inner{width:100%;max-width:none;gap:clamp(17px,2.2vw,24px);}
.ck-pay-inner>.ck-steps{order:0;}
.ck-pay-inner>.ck-intro{order:1;}
.ck-payarea{width:100%;}
.ck-method-legend{display:flex;flex-direction:column;gap:4px;margin:0 0 12px;padding:0;color:var(--ck-text);font-size:15px;font-weight:750;letter-spacing:-.01em;}
.ck-method-legend small{font-size:12px;font-weight:450;letter-spacing:0;color:var(--ck-muted);line-height:1.5;}
.ck-methods{gap:12px;}
.ck-method{min-height:82px;padding:16px 18px;border-radius:17px;background:linear-gradient(145deg,var(--ck-surf-2),color-mix(in srgb,var(--ck-surf-2) 84%,var(--ck-accent) 16%));box-shadow:0 10px 24px -24px rgba(0,0,0,.8);}
.ck-method:has(input:checked){box-shadow:0 0 0 1px var(--ck-accent),0 14px 30px -24px var(--ck-accent);}
.ck-method-copy strong{font-size:14.5px;letter-spacing:-.01em;}
.ck-method-copy>small{font-size:12px;line-height:1.45;}
.ck-method-icon,.ck-method-mark{width:48px;height:48px;border-radius:14px;}
.ck-method-check{width:24px;height:24px;}
@media(max-width:560px){
 .ck-shell{gap:16px!important;}
 .ck-summary,.ck-pay,.ck-steps{max-width:none;}
 .ck-summary{padding:17px;}
 .ck-pay-inner{gap:17px;}
 .ck-steps{padding:12px 10px!important;gap:5px!important;border-radius:14px;}
 .ck-step{justify-content:center;flex-direction:column;gap:5px;text-align:center;font-size:10px;line-height:1.25;}
 .ck-step+.ck-step::before{display:none;}
 .ck-count{width:26px;height:26px;flex-basis:26px;}
 .ck-method{min-height:78px;padding:13px 14px;}
}



/* Premium checkout refinement: balanced progress, payment panel and consent controls. */
.ck-shell{gap:clamp(16px,2vw,24px)!important}
.ck-steps{position:relative;isolation:isolate;max-width:920px!important;padding:19px clamp(14px,3vw,30px)!important;min-height:112px;border-radius:20px!important;border-color:color-mix(in srgb,var(--ck-accent) 24%,var(--ck-line))!important;background:linear-gradient(135deg,color-mix(in srgb,var(--ck-surf) 96%,var(--ck-accent) 4%),var(--ck-surf-2))!important;box-shadow:0 14px 34px -28px rgba(0,0,0,.85),inset 0 1px rgba(255,255,255,.045)!important}
.ck-steps:before{content:"";position:absolute;z-index:-1;left:16.5%;right:16.5%;top:47px;height:2px;border-radius:9px;background:linear-gradient(90deg,var(--ck-accent),var(--ck-line),var(--ck-line));opacity:.7;transform:translateY(-50%)}
.ck-step{position:relative;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:flex-start!important;gap:9px!important;min-width:0;text-align:center;color:var(--ck-muted);font-size:12px!important;font-weight:650!important;line-height:1.3}
.ck-step+.ck-step:before{display:none!important}
.ck-count{width:38px!important;height:38px!important;flex:0 0 38px!important;border:1px solid var(--ck-line)!important;background:var(--ck-surf)!important;font-size:13px!important;box-shadow:0 4px 12px -9px #000;transition:transform .25s,box-shadow .25s,background .25s}
.ck-step.is-done .ck-count{background:linear-gradient(145deg,var(--ck-accent),var(--ck-lavender))!important;border-color:transparent!important;color:#20152f!important;box-shadow:0 0 0 5px color-mix(in srgb,var(--ck-accent) 13%,transparent),0 8px 18px -12px var(--ck-accent)}
.ck-step.is-current .ck-count{background:var(--ck-surf)!important;border:2px solid var(--ck-accent)!important;color:var(--ck-lavender)!important;box-shadow:0 0 0 5px color-mix(in srgb,var(--ck-accent) 12%,transparent)}
.ck-step-txt{max-width:100%;overflow-wrap:anywhere}
.ck-summary{max-width:920px!important;border-radius:20px!important}
.ck-pay{max-width:920px!important}
.ck-pay-inner{max-width:none!important;gap:16px!important}
.ck-intro{padding:0 2px 2px;gap:7px!important}
.ck-intro .ck-title{font-size:clamp(22px,3vw,28px)!important;letter-spacing:-.035em}
.ck-intro .ck-subtitle{max-width:62ch;font-size:13.5px!important}
.ck-payarea{padding:clamp(17px,2.5vw,24px)!important;gap:18px!important;border:1px solid color-mix(in srgb,var(--ck-accent) 22%,var(--ck-line));border-radius:20px;background:linear-gradient(155deg,color-mix(in srgb,var(--ck-surf) 96%,var(--ck-accent) 4%),var(--ck-surf-2));box-shadow:0 18px 42px -34px rgba(0,0,0,.9),inset 0 1px rgba(255,255,255,.04)}
.ck-method-legend{gap:6px!important;margin:0 0 14px!important;font-size:16px!important;line-height:1.3}
.ck-method-legend small{font-size:12.5px!important;max-width:48ch}
.ck-methods{gap:10px!important}
.ck-method{grid-template-columns:48px minmax(0,1fr) 26px!important;gap:13px!important;min-height:76px!important;padding:13px 15px!important;border-radius:15px!important;background:color-mix(in srgb,var(--ck-surf) 82%,var(--ck-accent) 18%)!important}
.ck-method:has(input:checked){background:linear-gradient(110deg,color-mix(in srgb,var(--ck-accent-bg) 88%,var(--ck-surf)),color-mix(in srgb,var(--ck-surf-2) 80%,var(--ck-accent) 20%))!important;border-color:var(--ck-accent)!important;box-shadow:0 0 0 1px color-mix(in srgb,var(--ck-accent) 70%,transparent),0 9px 25px -22px var(--ck-accent)!important}
.ck-method-icon,.ck-method-mark{width:46px!important;height:46px!important;border-radius:13px!important;background:color-mix(in srgb,var(--ck-surf) 75%,var(--ck-accent) 25%)!important}
.ck-method-copy strong{font-size:14px!important}
.ck-method-copy>small{font-size:12px!important;line-height:1.45!important}
.ck-method-check{width:25px!important;height:25px!important}
.ck-terms{display:block!important;padding:15px 0 2px;border-top:1px solid var(--ck-line-soft)}
.ck-terms-consent{display:grid!important;grid-template-columns:21px minmax(0,1fr)!important;align-items:center!important;gap:10px!important;width:100%;min-width:0!important;font-size:13px!important;line-height:1.45!important}
.ck-terms-consent input{position:absolute!important;opacity:0!important;width:1px;height:1px}
.ck-consent-mark{width:21px!important;height:21px!important;border-radius:6px!important;grid-column:1;grid-row:1}
.ck-consent-content{grid-column:2;grid-row:1;display:flex;flex-direction:column;align-items:flex-start;gap:5px;min-width:0}
.ck-consent-copy{display:block;cursor:pointer;color:var(--ck-text);font-size:13px;line-height:1.45}
.ck-terms-details{min-width:0!important;flex:none!important;justify-self:start!important;align-self:flex-start;font-size:12px!important}
.ck-terms-details summary{white-space:nowrap;padding:0!important}
.ck-terms-details ul{max-width:100%;padding-left:18px}
.ck-submit{min-height:54px!important;border-radius:14px!important;font-size:14px!important;letter-spacing:-.01em;box-shadow:0 12px 24px -16px var(--ck-accent)!important;transition:transform .2s,box-shadow .2s,filter .2s!important}
.ck-submit:not(:disabled):hover{transform:translateY(-2px);filter:brightness(1.06);box-shadow:0 16px 28px -16px var(--ck-accent)!important}
.ck-payarea>.ck-help{max-width:58ch;align-self:center;margin: -5px 0 0!important;font-size:11.5px!important;line-height:1.55!important}
.ck-method,.ck-steps,.ck-payarea{animation:ckPanelIn .55s cubic-bezier(.2,.75,.25,1) both}
.ck-method:nth-of-type(2){animation-delay:.07s}
@keyframes ckPanelIn{from{opacity:0;transform:translateY(9px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:560px){
 .ck-shell{gap:14px!important}
 .ck-steps{min-height:102px!important;padding:14px 8px!important;border-radius:17px!important}
 .ck-steps:before{top:42px;left:17%;right:17%}
 .ck-step{gap:8px!important;font-size:10.5px!important}
 .ck-count{width:34px!important;height:34px!important;flex-basis:34px!important}
 .ck-pay{padding:0!important}
 .ck-pay-inner{gap:13px!important}
 .ck-intro{padding-inline:2px}
 .ck-payarea{padding:15px!important;gap:15px!important;border-radius:17px!important}
 .ck-method-legend{font-size:15px!important;margin-bottom:12px!important}
 .ck-method-legend small{font-size:11.5px!important}
 .ck-method{grid-template-columns:42px minmax(0,1fr) 23px!important;gap:10px!important;min-height:72px!important;padding:11px 12px!important}
 .ck-method-icon,.ck-method-mark{width:42px!important;height:42px!important;border-radius:12px!important}
 .ck-method-copy strong{font-size:13px!important}
 .ck-method-copy>small{font-size:11px!important}
 .ck-method-check{width:23px!important;height:23px!important}
 .ck-terms{grid-template-columns:minmax(0,1fr) auto!important;gap:10px!important;padding-top:13px}
 .ck-terms-consent{font-size:12px!important;gap:8px!important}
 .ck-terms-details{font-size:11.5px!important}
 .ck-submit{min-height:51px!important;font-size:13px!important}
 .ck-payarea>.ck-help{font-size:10.5px!important}
}
@media(max-width:360px){.ck-terms{grid-template-columns:1fr!important}.ck-terms-details{justify-self:start}.ck-steps{padding-inline:5px!important}.ck-step{font-size:9.5px!important}}
@media(prefers-reduced-motion:reduce){.ck-method,.ck-steps,.ck-payarea{animation:none!important}.ck-submit,.ck-count{transition:none!important}}


/* Cancelled invoice state: unmistakable status, polished feedback and clear next step. */
.ck-step.is-cancelled{color:var(--ck-danger)}
.ck-step.is-cancelled .ck-count{color:#fff;background:linear-gradient(145deg,#ef7187,#c83f5b);border-color:#e45b75;box-shadow:0 0 0 5px color-mix(in srgb,var(--ck-danger) 15%,transparent);animation:ckCancelStepIn .55s cubic-bezier(.2,.8,.2,1) both}
.ck-cancelled-result{position:relative;isolation:isolate;overflow:hidden;display:flex;flex-direction:column;align-items:center;gap:12px;padding:clamp(22px,4vw,34px) clamp(16px,3vw,26px);border:1px solid color-mix(in srgb,var(--ck-danger) 42%,var(--ck-line));border-radius:22px;text-align:center;background:radial-gradient(ellipse at 50% 0%,color-mix(in srgb,var(--ck-danger) 15%,transparent),transparent 65%),linear-gradient(155deg,var(--ck-surf-2),var(--ck-surf));box-shadow:0 18px 44px -30px color-mix(in srgb,var(--ck-danger) 55%,transparent);animation:ckCancelPanelIn .65s cubic-bezier(.2,.75,.25,1) both}
.ck-cancelled-result:before{content:"";position:absolute;z-index:-1;inset:0 12% auto;height:1px;background:linear-gradient(90deg,transparent,var(--ck-danger),transparent);opacity:.8}
.ck-cancelled-visual{position:relative;width:88px;height:88px;display:grid;place-items:center;margin:0 auto 2px;color:#fff}
.ck-cancelled-ring{position:absolute;inset:0;border:1px solid color-mix(in srgb,var(--ck-danger) 48%,transparent);border-radius:50%;background:color-mix(in srgb,var(--ck-danger) 10%,var(--ck-surf));animation:ckCancelRing .7s cubic-bezier(.2,.8,.2,1) both}
.ck-cancelled-ring:before,.ck-cancelled-ring:after{content:"";position:absolute;inset:8px;border:1px dashed color-mix(in srgb,var(--ck-danger) 38%,transparent);border-radius:50%}
.ck-cancelled-ring:after{inset:-7px;border:1px solid color-mix(in srgb,var(--ck-danger) 18%,transparent)}
.ck-cancelled-symbol{position:relative;z-index:1;width:58px;height:58px;display:grid;place-items:center;border-radius:19px;background:linear-gradient(145deg,#ed7890,#c43c5a);box-shadow:0 9px 24px -10px rgba(205,55,88,.85);animation:ckCancelSymbolIn .5s .18s cubic-bezier(.2,.8,.2,1) both}
.ck-cancelled-symbol svg{stroke-width:2.8}
.ck-cancelled-spark{position:absolute;width:6px;height:6px;border-radius:50%;background:var(--ck-danger);box-shadow:0 0 12px var(--ck-danger);animation:ckCancelSpark 2.8s ease-in-out infinite}
.ck-spark-one{top:8px;right:4px}.ck-spark-two{bottom:8px;left:3px;animation-delay:.8s}
.ck-cancelled-eyebrow{font-size:10px;font-weight:850;letter-spacing:.2em;color:var(--ck-danger)}
.ck-cancelled-title{margin:0;color:var(--ck-text);font-size:clamp(23px,3vw,29px);line-height:1.15;letter-spacing:-.04em;font-weight:850}
.ck-cancelled-description{max-width:48ch;margin:0;color:var(--ck-muted);font-size:13px;line-height:1.7;overflow-wrap:anywhere}
.ck-cancelled-detail{width:100%;display:flex;align-items:center;gap:10px;margin-top:5px;padding:13px 14px;border:1px solid var(--ck-line);border-radius:13px;background:color-mix(in srgb,var(--ck-surf) 75%,transparent);color:var(--ck-muted);text-align:left;font-size:11.5px;line-height:1.6}
.ck-cancelled-detail svg{flex:0 0 17px;display:block;color:var(--ck-danger);margin:0}
.ck-cancelled-home{width:100%;min-height:68px;display:grid;grid-template-columns:42px minmax(0,1fr) 20px;align-items:center;gap:12px;margin-top:4px;padding:12px 14px;border:1px solid color-mix(in srgb,var(--ck-accent) 40%,var(--ck-line));border-radius:15px;background:linear-gradient(110deg,var(--ck-accent-bg),color-mix(in srgb,var(--ck-surf-2) 88%,var(--ck-accent-bg)));color:var(--ck-text);text-align:left;text-decoration:none;transition:transform .22s,border-color .22s,box-shadow .22s}
.ck-cancelled-home:hover{transform:translateY(-2px);border-color:var(--ck-accent);box-shadow:0 12px 26px -18px var(--ck-accent)}
.ck-cancelled-home-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:var(--ck-surf);color:var(--ck-accent)}
.ck-cancelled-home-copy{display:flex;flex-direction:column;gap:3px;min-width:0}
.ck-cancelled-home-copy strong{font-size:13px;line-height:1.35;font-weight:800}
.ck-cancelled-home-copy small{font-size:11px;line-height:1.4;color:var(--ck-muted)}
.ck-cancelled-home>svg{color:var(--ck-accent);transition:transform .2s}
.ck-cancelled-home:hover>svg{transform:translateX(3px)}
@keyframes ckCancelStepIn{from{opacity:0;transform:scale(.65) rotate(-18deg)}to{opacity:1;transform:scale(1) rotate(0)}}
@keyframes ckCancelPanelIn{from{opacity:0;transform:translateY(14px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}
@keyframes ckCancelRing{from{opacity:0;transform:scale(.65)}to{opacity:1;transform:scale(1)}}
@keyframes ckCancelSymbolIn{from{opacity:0;transform:scale(.45) rotate(-25deg)}to{opacity:1;transform:scale(1) rotate(0)}}
@keyframes ckCancelSpark{0%,100%{opacity:.35;transform:scale(.7)}50%{opacity:1;transform:scale(1.35)}}
@media(max-width:600px){.ck-cancelled-result{padding:23px 16px;border-radius:19px;gap:10px}.ck-cancelled-visual{width:78px;height:78px}.ck-cancelled-symbol{width:52px;height:52px;border-radius:17px}.ck-cancelled-detail{font-size:11px;padding:12px}.ck-cancelled-home{min-height:64px;padding:10px 11px;gap:10px}}
@media(prefers-reduced-motion:reduce){.ck-step.is-cancelled .ck-count,.ck-cancelled-result,.ck-cancelled-ring,.ck-cancelled-symbol,.ck-cancelled-spark{animation:none!important}.ck-cancelled-home,.ck-cancelled-home>svg{transition:none!important}}


/* Checkout chrome: visually separated header/footer and robust device layouts. */
.checkout-shell{--ck-surf:#2a2140;--ck-surf-2:#322848;--ck-line:#3d3456;--ck-line-soft:#34304d;--ck-text:#f4effa;--ck-muted:#b9abc9;--ck-accent:#a985ff;--ck-accent-bg:#3a2c55}
:root[data-theme="light"] .checkout-shell{--ck-surf:#fff;--ck-surf-2:#f7f4fb;--ck-line:#ddd5e7;--ck-line-soft:#e9e3f1;--ck-text:#241e2c;--ck-muted:#6a5e78;--ck-accent:#7c4dd4;--ck-accent-bg:#f0e9fb}
.checkout-shell>.ck-page-header{
    position:relative;isolation:isolate;z-index:2;
    width:calc(100% - clamp(24px,4vw,48px));max-width:1320px;
    margin:clamp(12px,2.2vw,24px) auto 0;
    padding:clamp(13px,1.8vw,20px) clamp(14px,2.4vw,28px);
    border:1px solid rgba(255,255,255,.075);
    border-radius:20px;
    background:#171b24;
    box-shadow:0 14px 36px -27px rgba(0,0,0,.9),inset 0 1px rgba(255,255,255,.035);
    backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
}
.checkout-shell .storefront-main{
    flex:1 0 auto;min-width:0;width:100%;
    padding:clamp(16px,2.2vw,26px) 0 clamp(18px,2.5vw,30px);
}
.checkout-shell .storefront-main>[data-live-content]{width:100%;min-width:0}
.checkout-shell .czo{width:100%;max-width:1320px;margin-inline:auto}
.checkout-shell .ck-shell,.checkout-shell .ck-zone,.checkout-shell .ck-pay-inner,.checkout-shell .ck-payarea{min-width:0;max-width:100%}
.checkout-shell .ck-page-footer{
    width:calc(100% - clamp(24px,4vw,48px));max-width:1320px;
    margin:clamp(8px,1.4vw,16px) auto 0;
    padding:clamp(14px,1.8vw,20px) clamp(14px,2.4vw,28px);
    border:1px solid rgba(255,255,255,.075);
    border-radius:18px;
    background:#171b24;
    box-shadow:0 12px 32px -27px rgba(0,0,0,.85),inset 0 1px rgba(255,255,255,.035);
}
.checkout-shell .ck-footer-copy,.checkout-shell .ck-license-note{font-size:clamp(11px,.95vw,13px);line-height:1.55}
.checkout-shell .ck-license-note{align-items:center;gap:9px}
.checkout-shell .ck-page-header a,.checkout-shell .ck-page-footer a{overflow-wrap:anywhere}
@media(max-width:760px){
    .checkout-shell>.ck-page-header{width:calc(100% - 24px);margin-top:12px;padding:13px 14px;border-radius:17px}
    .checkout-shell .storefront-main{padding-top:16px;padding-bottom:20px}
    .checkout-shell .ck-page-footer{width:calc(100% - 24px);margin-top:10px;padding:14px;border-radius:16px;align-items:flex-start;gap:9px}
    .checkout-shell .ck-footer-copy,.checkout-shell .ck-license-note{font-size:11px}
}
@media(max-width:600px){
    .checkout-shell>.ck-page-header{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}
    .checkout-shell .ck-brand-link{min-width:0}
    .checkout-shell .ck-site-nav{display:grid;grid-template-columns:minmax(0,1fr) auto auto 38px;gap:5px;width:100%;min-width:0;padding-top:11px;border-top:1px solid var(--ck-line-soft)}
    .checkout-shell .ck-site-nav .ck-text-link{min-width:0;justify-content:center;padding:8px 4px;font-size:clamp(9px,2.7vw,11px);white-space:nowrap}
    .checkout-shell .ck-site-nav .ck-secondary-cta{min-width:0;justify-content:center;gap:4px;padding:6px 7px;font-size:clamp(9px,2.65vw,10.5px);white-space:nowrap}
    .checkout-shell .ck-site-nav .ck-lang{display:flex;gap:0;justify-content:center;min-width:0}
    .checkout-shell .ck-site-nav .ck-lang-btn{padding:5px 5px;font-size:9px}
    .checkout-shell .ck-site-nav .theme-switch{width:38px;height:38px;min-height:38px;flex:0 0 38px}
    .checkout-shell .ck-page-footer{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:7px}
    .checkout-shell .ck-license-note{align-items:flex-start}
    .checkout-shell .ck-license-note svg{margin-top:1px}
    .checkout-shell .ck-steps,.checkout-shell .ck-summary,.checkout-shell .ck-payarea,.checkout-shell .ck-cancelled-result{max-width:100%;min-width:0}
    .checkout-shell .ck-ref code,.checkout-shell .ck-row dd,.checkout-shell .ck-cancelled-description{overflow-wrap:anywhere;word-break:break-word}
}
@media(max-width:380px){
    .checkout-shell>.ck-page-header{width:calc(100% - 18px);padding:11px;border-radius:15px}
    .checkout-shell .ck-brand-mark{width:33px;height:33px}
    .checkout-shell .ck-brand-copy strong{font-size:16px}
    .checkout-shell .ck-site-nav{grid-template-columns:minmax(0,1fr) auto auto 34px;gap:3px}
    .checkout-shell .ck-site-nav .ck-text-link{font-size:9px;padding-inline:1px;gap:3px}
    .checkout-shell .ck-site-nav .ck-text-link svg{width:12px;height:12px}
    .checkout-shell .ck-site-nav .ck-secondary-cta{font-size:8.8px;padding-inline:4px;gap:3px}
    .checkout-shell .ck-site-nav .ck-secondary-cta svg{width:11px;height:11px}
    .checkout-shell .ck-site-nav .theme-switch{width:34px;height:34px;min-height:34px;flex-basis:34px}
    .checkout-shell .ck-page-footer{width:calc(100% - 18px);padding:12px}
    .checkout-shell .ck-steps{padding-inline:6px!important}
    .checkout-shell .ck-step{font-size:9px!important}
}
@media(max-width:330px){
    .checkout-shell .ck-site-nav{grid-template-columns:minmax(0,1fr) auto 34px;grid-template-areas:"catalog login theme" "lang lang lang"}
    .checkout-shell .ck-site-nav>.ck-text-link{grid-area:catalog}
    .checkout-shell .ck-site-nav>.ck-secondary-cta{grid-area:login}
    .checkout-shell .ck-site-nav>.ck-lang{grid-area:lang;justify-self:center}
    .checkout-shell .ck-site-nav>.theme-switch{grid-area:theme;justify-self:end}
}
@media(min-width:761px){
    .checkout-shell>.ck-page-header{min-height:76px}
    .checkout-shell .ck-page-footer{min-height:62px}
}
@media(prefers-reduced-motion:reduce){
    .checkout-shell>.ck-page-header,.checkout-shell .ck-page-footer{scroll-behavior:auto;transition:none}
}

/* Pending invoice action card: polished, responsive hierarchy. */
.checkout-shell .ck-payarea.ck-invoice-ready{display:flex;flex-direction:column;gap:15px;padding:clamp(18px,2.2vw,24px);border:1px solid color-mix(in srgb,var(--ck-accent) 24%,var(--ck-line));border-radius:19px;background:linear-gradient(145deg,color-mix(in srgb,var(--ck-surf) 96%,var(--ck-accent) 4%),var(--ck-surf-2));box-shadow:0 16px 36px -30px rgba(0,0,0,.9),inset 0 1px rgba(255,255,255,.04)}
.checkout-shell .ck-invoice-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.checkout-shell .ck-invoice-heading>strong{font-size:16px;line-height:1.35;font-weight:800;letter-spacing:-.02em;color:var(--ck-text)}
.checkout-shell .ck-invoice-state{display:inline-flex;align-items:center;gap:7px;padding:6px 10px;border:1px solid color-mix(in srgb,var(--ck-warn) 30%,var(--ck-line));border-radius:999px;background:color-mix(in srgb,var(--ck-warn) 9%,var(--ck-surf));color:var(--ck-warn);font-size:11px;font-weight:750;line-height:1.2;white-space:nowrap}
.checkout-shell .ck-invoice-state>span:first-child{width:7px;height:7px;border-radius:50%;background:currentColor;box-shadow:0 0 0 3px color-mix(in srgb,var(--ck-warn) 13%,transparent)}
.checkout-shell .ck-invoice-ready>p{margin:0;color:var(--ck-muted);font-size:13px;line-height:1.65;max-width:58ch}
.checkout-shell .ck-invoice-ready>.ck-btn{min-height:54px;border-radius:13px;font-size:14px}
.checkout-shell .ck-invoice-expiry{display:grid;grid-template-columns:17px minmax(0,1fr);align-items:center;column-gap:9px;row-gap:2px;padding:11px 13px;border:1px solid var(--ck-line-soft);border-radius:11px;background:color-mix(in srgb,var(--ck-surf) 88%,transparent);color:var(--ck-muted)}
.checkout-shell .ck-invoice-expiry>svg{grid-column:1;grid-row:1 / span 2;align-self:center;flex:none;color:var(--ck-lavender)}
.checkout-shell .ck-invoice-expiry small{grid-column:2;font-size:11px;line-height:1.35}
.checkout-shell .ck-invoice-expiry strong{grid-column:2;margin:0;color:var(--ck-text);font-size:12px;font-weight:750;font-variant-numeric:tabular-nums;line-height:1.45;overflow-wrap:anywhere}
@media(max-width:560px){.checkout-shell .ck-payarea.ck-invoice-ready{padding:16px;gap:14px;border-radius:17px}.checkout-shell .ck-invoice-heading{align-items:center}.checkout-shell .ck-invoice-heading>strong{font-size:15px}.checkout-shell .ck-invoice-state{font-size:10.5px;padding:6px 9px}.checkout-shell .ck-invoice-ready>p{font-size:13px;line-height:1.6}.checkout-shell .ck-invoice-ready>.ck-btn{min-height:52px;font-size:13px}.checkout-shell .ck-invoice-expiry{padding:10px 11px}.checkout-shell .ck-invoice-expiry strong{font-size:12px}}
@media(max-width:360px){.checkout-shell .ck-invoice-heading{align-items:flex-start;flex-direction:column}.checkout-shell .ck-invoice-expiry strong{width:auto}}


/* Payment action readiness: green animated indicator, distinct from transaction status. */
.checkout-shell .ck-invoice-state-ready{color:#55d995;border-color:rgba(65,210,139,.38);background:rgba(36,170,105,.12);box-shadow:inset 0 1px rgba(255,255,255,.035)}
.checkout-shell .ck-invoice-state-ready>span:first-child{background:#55d995;box-shadow:0 0 0 3px rgba(85,217,149,.14);animation:ckReadyPulse 1.8s ease-in-out infinite}
@keyframes ckReadyPulse{0%,100%{box-shadow:0 0 0 3px rgba(85,217,149,.13);opacity:1}50%{box-shadow:0 0 0 6px rgba(85,217,149,.04);opacity:.72}}
@media(prefers-reduced-motion:reduce){.checkout-shell .ck-invoice-state-ready>span:first-child{animation:none}}


/* Paid checkout result: keep the key, portal actions and Discord linking in one clear flow. */
.checkout-shell .ck-paidkey{
    width:100%;min-width:0;gap:14px;padding:clamp(16px,2.2vw,22px);
    border-radius:20px;background:linear-gradient(155deg,var(--ck-surf-2),color-mix(in srgb,var(--ck-surf) 92%,#000 8%));
    box-shadow:0 16px 38px -30px rgba(0,0,0,.72);
}
.checkout-shell .ck-paidkey>.ck-eyebrow{display:flex;align-items:center;gap:9px;font-size:12px;letter-spacing:.075em}
.checkout-shell .ck-key-value{width:100%;min-width:0;padding:14px 15px;font-size:clamp(13px,1.25vw,16px);line-height:1.75;letter-spacing:.015em;overflow-wrap:anywhere;word-break:break-word}
.checkout-shell .ck-paidkey>.ck-help{max-width:56ch;margin:0 auto 2px!important;text-align:center;font-size:12px;line-height:1.65}
.checkout-shell .ck-key-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;width:100%;margin-top:2px}
.checkout-shell .ck-key-actions .ck-btn{width:100%;min-width:0;min-height:52px;padding:12px 14px;white-space:normal;text-align:center}
.checkout-shell .ck-discord-block{display:grid;gap:13px;margin-top:5px;padding:16px;border:1px solid var(--ck-line);border-radius:16px;background:color-mix(in srgb,var(--ck-surf) 72%,transparent)}
.checkout-shell .ck-discord-heading{display:flex;align-items:flex-start;gap:11px;min-width:0}
.checkout-shell .ck-discord-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:12px;background:var(--ck-accent-bg);color:var(--ck-lavender)}
.checkout-shell .ck-discord-heading>div{min-width:0}
.checkout-shell .ck-discord-heading strong{display:block;color:var(--ck-text);font-size:14px;line-height:1.45}
.checkout-shell .ck-discord-heading p{margin:3px 0 0;color:var(--ck-muted);font-size:12px;line-height:1.6;overflow-wrap:anywhere}
.checkout-shell .ck-discord-block form{margin:0;min-width:0}
.checkout-shell .ck-discord-block .ck-btn{min-height:50px}
.checkout-shell .ck-paidkey+.ck-notice{margin-top:2px}
@media(max-width:560px){
    .checkout-shell .ck-paidkey{padding:15px;gap:12px;border-radius:17px}
    .checkout-shell .ck-key-value{padding:12px;font-size:12.5px;line-height:1.7}
    .checkout-shell .ck-key-actions{grid-template-columns:minmax(0,1fr);gap:9px}
    .checkout-shell .ck-key-actions .ck-btn{min-height:49px}
    .checkout-shell .ck-discord-block{padding:13px;gap:11px;border-radius:14px}
    .checkout-shell .ck-discord-heading strong{font-size:13px}
    .checkout-shell .ck-discord-heading p{font-size:11.5px}
}
@media(min-width:761px){.checkout-shell .ck-paidkey{max-width:100%}}
@media(prefers-reduced-motion:reduce){.checkout-shell .ck-paidkey{transition:none}}



/* KazuhaDev landing palette — keep checkout visually consistent from invoice to success. */
.checkout-shell,
.checkout-shell .czo,
:root[data-theme="light"] .checkout-shell,
:root[data-theme="light"] .checkout-shell .czo{
    --color-bg:#0b0a14;--color-card:#14122a;--color-elevated:#1c1933;
    --color-border:#2a2650;--color-border-soft:#221f42;--color-border-hover:#3a3568;
    --color-purple:#7c3aed;--color-purple-strong:#6d28d9;--color-purple-soft:#a78bfa;
    --color-indigo:#312e81;--color-pink:#f472b6;
    --color-text:#f5f3ff;--color-muted:#a8a3c7;--color-text-contrast:#fff;
    --color-success:#34d399;--color-warning:#fbbf24;--color-error:#f87171;
    --ck-surf:#14122a;--ck-surf-2:#1c1933;--ck-line:#2a2650;--ck-line-soft:#221f42;
    --ck-text:#f5f3ff;--ck-muted:#a8a3c7;--ck-accent:#7c3aed;--ck-accent-strong:#6d28d9;
    --ck-accent-bg:#29204a;--ck-lavender:#a78bfa;--ck-ok:#34d399;--ck-danger:#f87171;
    --ck-warn:#fbbf24;--ck-shadow:0 16px 44px -22px rgba(0,0,0,.62);
    color:#f5f3ff;background:transparent;
}
.checkout-shell{background:radial-gradient(1100px 520px at 78% -10%,rgba(124,58,237,.16),transparent 62%),radial-gradient(900px 420px at 8% 110%,rgba(49,46,129,.28),transparent 58%),#0b0a14!important}
:root[data-theme="light"] .checkout-shell{background:radial-gradient(1100px 520px at 78% -10%,rgba(124,58,237,.16),transparent 62%),radial-gradient(900px 420px at 8% 110%,rgba(49,46,129,.28),transparent 58%),#0b0a14!important;color:#f5f3ff!important}
.checkout-shell>.ck-page-header,.checkout-shell .ck-page-footer{background:rgba(20,18,42,.92)!important;border-color:#2a2650!important;color:#f5f3ff!important;box-shadow:0 12px 34px -24px rgba(0,0,0,.8),inset 0 1px rgba(255,255,255,.035)!important}
.checkout-shell .ck-summary{background:linear-gradient(170deg,#14122a,#111020)!important;border-color:#2a2650!important}
.checkout-shell .ck-block,.checkout-shell .ck-payarea,.checkout-shell .ck-paidkey,.checkout-shell .ck-discord-block{color:#f5f3ff}
.checkout-shell .ck-method,.checkout-shell .ck-notice,.checkout-shell .ck-invoice-expiry,.checkout-shell .ck-cancelled-home{background:#1c1933!important;border-color:#2a2650!important;color:#f5f3ff}
.checkout-shell .ck-method:has(input:checked){background:#29204a!important;border-color:#7c3aed!important;box-shadow:0 0 0 1px #7c3aed}
.checkout-shell .ck-method-icon,.checkout-shell .ck-method-mark,.checkout-shell .ck-copy,.checkout-shell .ck-count{background:#1c1933!important;border-color:#2a2650!important;color:#a78bfa}
.checkout-shell .ck-step.is-done .ck-count{background:#7c3aed!important;border-color:#7c3aed!important;color:#fff}
.checkout-shell .ck-step.is-current,.checkout-shell .ck-h,.checkout-shell .ck-eyebrow,.checkout-shell .ck-note svg,.checkout-shell .ck-back:hover{color:#a78bfa!important}
.checkout-shell .ck-btn-primary,.checkout-shell .ck-key-actions .ck-btn-primary{background:linear-gradient(135deg,#7c3aed 0%,#5b21b6 100%)!important;color:#fff!important;border-color:transparent!important;box-shadow:0 8px 22px -12px rgba(124,58,237,.65),inset 0 1px rgba(255,255,255,.14)!important}
.checkout-shell .ck-btn-primary:hover{background:linear-gradient(135deg,#8b4cf7 0%,#6d28d9 100%)!important}
.checkout-shell .ck-btn-ghost,.checkout-shell .ck-copy{background:#14122a!important;border-color:#2a2650!important;color:#f5f3ff!important}
.checkout-shell .ck-btn-ghost:hover,.checkout-shell .ck-copy:hover{border-color:#7c3aed!important;color:#a78bfa!important}
.checkout-shell .ck-badge-ok,.checkout-shell .ck-row dd.is-ok{color:#34d399!important}
.checkout-shell .ck-badge-ok{background:rgba(52,211,153,.13)!important}
.checkout-shell .ck-badge-no,.checkout-shell .ck-row dd.is-no{color:#f87171!important}
.checkout-shell .ck-badge-wait,.checkout-shell .ck-badge-pend,.checkout-shell .ck-row dd.is-wait,.checkout-shell .ck-row dd.is-pend{color:#fbbf24!important}
.checkout-shell .ck-badge-sandbox{background:#1c1933!important;border-color:#2a2650!important;color:#a8a3c7!important}
.checkout-shell .ck-invoice-state-ready{color:#34d399!important;border-color:rgba(52,211,153,.38)!important;background:rgba(52,211,153,.12)!important}
.checkout-shell .ck-invoice-state-ready>span:first-child{background:#34d399!important}
.checkout-shell .ck-cancel{background:linear-gradient(145deg,rgba(248,113,113,.10),#1c1933)!important;border-color:rgba(248,113,113,.36)!important}
.checkout-shell .ck-cancel summary,.checkout-shell .ck-cancel-title{color:#f87171!important}
.checkout-shell .ck-paidkey{background:linear-gradient(155deg,#1c1933,#14122a)!important;border-color:#2a2650!important}
.checkout-shell .ck-key-value{background:#0b0a14!important;border-color:#2a2650!important;color:#f5f3ff!important}
.checkout-shell .ck-discord-icon{background:rgba(124,58,237,.18)!important;color:#a78bfa!important}
.checkout-shell .ck-lang{background:#14122a!important;border-color:#2a2650!important}
.checkout-shell .ck-lang-btn.is-active{background:#7c3aed!important;color:#fff!important}
.checkout-shell .ck-page-footer .ck-license-note svg{color:#a78bfa!important}
.checkout-shell .ck-ref,.checkout-shell .ck-row+.ck-row,.checkout-shell .ck-total,.checkout-shell .ck-note,.checkout-shell .ck-cancel{border-color:#221f42}


/* Progress tracker refinement: larger milestones + state-aware animated connector. */
.checkout-shell .ck-steps{
    position:relative!important;
    isolation:isolate;
    overflow:hidden;
}
.checkout-shell .ck-steps:before{
    content:""!important;
    position:absolute!important;
    z-index:0!important;
    display:block!important;
    left:16.5%!important;
    right:16.5%!important;
    top:46px!important;
    width:auto!important;
    height:3px!important;
    border:0!important;
    border-radius:99px!important;
    background:#30294d!important;
    opacity:1!important;
    transform:none!important;
}
.checkout-shell .ck-steps:after{
    content:"";
    position:absolute;
    z-index:0;
    left:16.5%;
    top:46px;
    width:33.5%;
    max-width:67%;
    height:3px;
    border-radius:99px;
    transform:translateY(0);
    transform-origin:left center;
    background:linear-gradient(90deg,#6d28d9 0%,#a78bfa 48%,#7c3aed 100%);
    background-size:220% 100%;
    box-shadow:0 0 10px rgba(167,139,250,.58),0 0 18px rgba(124,58,237,.28);
    animation:ckProgressFlow 2.4s linear infinite;
    transition:width .7s cubic-bezier(.2,.75,.25,1),background-color .3s ease;
    pointer-events:none;
}
.checkout-shell .ck-steps--complete:after{
    width:67%;
    background:linear-gradient(90deg,#7c3aed,#a78bfa 45%,#34d399 100%);
    box-shadow:0 0 12px rgba(52,211,153,.48),0 0 20px rgba(124,58,237,.28);
}
.checkout-shell .ck-steps--cancelled:after{
    background:linear-gradient(90deg,#7c3aed,#f87171);
    box-shadow:0 0 12px rgba(248,113,113,.35);
    animation:none;
}
.checkout-shell .ck-step{position:relative!important;z-index:1;}
.checkout-shell .ck-count{
    width:52px!important;height:52px!important;flex:0 0 52px!important;
    font-size:16px!important;font-weight:800!important;
    border-width:1.5px!important;
    box-shadow:0 5px 16px -8px rgba(0,0,0,.8),inset 0 1px rgba(255,255,255,.08)!important;
    transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s ease,background .35s ease!important;
}
.checkout-shell .ck-step .ck-count svg{width:19px!important;height:19px!important;stroke-width:2.5!important;}
.checkout-shell .ck-step.is-done .ck-count{
    background:linear-gradient(145deg,#8b5cf6 0%,#6d28d9 100%)!important;
    border-color:#a78bfa!important;color:#fff!important;
    box-shadow:0 0 0 7px rgba(124,58,237,.13),0 0 24px rgba(124,58,237,.42),inset 0 1px rgba(255,255,255,.24)!important;
}
.checkout-shell .ck-step.is-current .ck-count{
    width:52px!important;height:52px!important;flex-basis:52px!important;
    background:linear-gradient(145deg,#2a2047,#1c1933)!important;
    border:2px solid #a78bfa!important;color:#c4b5fd!important;
    box-shadow:0 0 0 7px rgba(124,58,237,.15),0 0 24px rgba(124,58,237,.32)!important;
    animation:ckCurrentMilestone 2.1s ease-in-out infinite!important;
}
.checkout-shell .ck-step.is-cancelled .ck-count{
    width:52px!important;height:52px!important;flex-basis:52px!important;
}
.checkout-shell .ck-step-txt{font-size:12px!important;font-weight:700!important;letter-spacing:.005em;}
@keyframes ckProgressFlow{from{background-position:100% 0}to{background-position:-120% 0}}
@keyframes ckCurrentMilestone{0%,100%{transform:scale(1);box-shadow:0 0 0 7px rgba(124,58,237,.13),0 0 18px rgba(124,58,237,.25)}50%{transform:scale(1.055);box-shadow:0 0 0 10px rgba(124,58,237,.08),0 0 30px rgba(167,139,250,.42)}}
@media(max-width:760px){
    .checkout-shell .ck-steps{min-height:116px!important;padding:17px 10px!important;}
    .checkout-shell .ck-steps:before,.checkout-shell .ck-steps:after{top:43px!important;}
    .checkout-shell .ck-count,.checkout-shell .ck-step.is-current .ck-count,.checkout-shell .ck-step.is-cancelled .ck-count{width:46px!important;height:46px!important;flex-basis:46px!important;}
    .checkout-shell .ck-step .ck-count svg{width:18px!important;height:18px!important;}
    .checkout-shell .ck-step-txt{font-size:11px!important;line-height:1.35!important;}
}
@media(max-width:380px){
    .checkout-shell .ck-steps{padding-inline:6px!important;gap:4px!important;}
    .checkout-shell .ck-step-txt{font-size:10px!important;}
}
@media(prefers-reduced-motion:reduce){
    .checkout-shell .ck-steps:after,.checkout-shell .ck-step.is-current .ck-count{animation:none!important;}
    .checkout-shell .ck-steps:after{background-position:center!important;}
}


/* Order summary: clear visual rhythm and distinct information sections. */
.checkout-shell .ck-summary{gap:0;}
.checkout-shell .ck-summary .ck-product{padding:20px 0 22px;}
.checkout-shell .ck-summary .ck-total{
    padding:20px 0 22px;
    margin:0;
    border-top:1px solid var(--ck-line);
    border-bottom:1px solid var(--ck-line);
}
.checkout-shell .ck-summary > .ck-block:not(.ck-product){
    padding:21px 0 4px;
    margin:0;
    border-top:1px solid var(--ck-line);
}
.checkout-shell .ck-summary > .ck-total + .ck-block{border-top:0;}
.checkout-shell .ck-summary .ck-h{
    display:flex;
    align-items:center;
    gap:10px;
    min-height:25px;
    margin:0 0 2px;
    padding-left:11px;
    border-left:3px solid var(--ck-accent);
    color:var(--ck-text);
    font-size:14px;
    font-weight:760;
    letter-spacing:-.01em;
}
.checkout-shell .ck-summary .ck-list{gap:0;}
.checkout-shell .ck-summary .ck-row{
    min-height:43px;
    padding:11px 0;
    align-items:center;
    gap:14px;
    font-size:13.5px;
    line-height:1.45;
}
.checkout-shell .ck-summary .ck-row+.ck-row{border-top:1px solid var(--ck-line-soft);}
.checkout-shell .ck-summary .ck-row dt{font-weight:500;}
.checkout-shell .ck-summary .ck-row dd{max-width:68%;overflow-wrap:anywhere;word-break:break-word;}
.checkout-shell .ck-summary .ck-note{
    margin-top:18px;
    padding:17px 14px 0;
    border-top:1px solid var(--ck-line);
    border-radius:0;
}
@media(max-width:760px){
    .checkout-shell .ck-summary{padding:20px 18px!important;border-radius:20px!important;}
    .checkout-shell .ck-summary .ck-product{padding:18px 0 20px;gap:11px;}
    .checkout-shell .ck-summary .ck-total{padding:19px 0 21px;gap:13px;}
    .checkout-shell .ck-summary > .ck-block:not(.ck-product){padding:19px 0 2px;}
    .checkout-shell .ck-summary .ck-h{font-size:14px;margin-bottom:4px;}
    .checkout-shell .ck-summary .ck-row{min-height:45px;padding:11px 0;font-size:13px;}
    .checkout-shell .ck-summary .ck-row dd{max-width:62%;}
    .checkout-shell .ck-summary .ck-note{margin-top:16px;padding:15px 2px 0;font-size:12px;}
}
@media(max-width:380px){
    .checkout-shell .ck-summary{padding-inline:15px!important;}
    .checkout-shell .ck-summary .ck-row{gap:9px;font-size:12.5px;}
    .checkout-shell .ck-summary .ck-row dd{max-width:59%;}
}


/* Premium invoice detail cards: stronger hierarchy, less spreadsheet-like. */
.checkout-shell .ck-summary > .ck-total{
    position:relative;
    isolation:isolate;
    overflow:hidden;
    padding:20px 18px 21px!important;
    margin:2px 0 18px!important;
    border:1px solid color-mix(in srgb,var(--ck-accent) 38%,var(--ck-line))!important;
    border-radius:17px!important;
    background:linear-gradient(135deg,color-mix(in srgb,var(--ck-accent) 13%,var(--ck-surf-2)),var(--ck-surf-2) 72%)!important;
    box-shadow:inset 0 1px 0 rgba(255,255,255,.035),0 12px 28px -24px color-mix(in srgb,var(--ck-accent) 55%,transparent);
}
.checkout-shell .ck-summary > .ck-total:before{
    content:"";position:absolute;z-index:-1;width:150px;height:150px;right:-65px;top:-88px;
    border-radius:50%;background:color-mix(in srgb,var(--ck-accent) 16%,transparent);filter:blur(2px);
}
.checkout-shell .ck-summary .ck-total-label{
    font-size:11px!important;letter-spacing:.095em;text-transform:uppercase;font-weight:800;color:var(--ck-muted);
}
.checkout-shell .ck-summary .ck-total-main{align-items:center;gap:12px;}
.checkout-shell .ck-summary .ck-amount{font-size:clamp(34px,4.5vw,43px);letter-spacing:-.055em;}
.checkout-shell .ck-summary .ck-badge{padding:7px 11px;font-size:11.5px;}
.checkout-shell .ck-summary > .ck-total + .ck-block,
.checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block{
    position:relative;
    padding:17px 16px 13px!important;
    margin:0 0 13px!important;
    border:1px solid var(--ck-line)!important;
    border-radius:16px!important;
    background:linear-gradient(155deg,color-mix(in srgb,var(--ck-surf-2) 92%,white 8%),var(--ck-surf-2) 78%)!important;
    box-shadow:inset 0 1px 0 rgba(255,255,255,.025);
    gap:10px!important;
}
.checkout-shell .ck-summary > .ck-total + .ck-block:before,
.checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block:before{
    content:"";position:absolute;left:0;top:17px;bottom:17px;width:3px;border-radius:0 4px 4px 0;background:linear-gradient(180deg,var(--ck-accent),color-mix(in srgb,var(--ck-accent) 25%,transparent));
}
.checkout-shell .ck-summary .ck-h{
    min-height:30px!important;margin:0 0 3px!important;padding:0 0 0 10px!important;
    border:0!important;color:var(--ck-text)!important;font-size:14px!important;font-weight:780!important;
}
.checkout-shell .ck-summary .ck-list{padding-left:10px!important;}
.checkout-shell .ck-summary .ck-row{min-height:42px!important;padding:10px 0!important;gap:12px!important;border-color:color-mix(in srgb,var(--ck-line) 65%,transparent)!important;font-size:13px!important;}
.checkout-shell .ck-summary .ck-row dt{font-size:12.5px;color:var(--ck-muted)!important;}
.checkout-shell .ck-summary .ck-row dd{max-width:64%;font-size:12.8px;font-weight:680!important;line-height:1.5;}
.checkout-shell .ck-summary .ck-row dd .ck-badge{white-space:normal;text-align:center;justify-content:center;}
.checkout-shell .ck-summary .ck-note{margin-top:4px!important;padding:14px 12px!important;border:1px solid var(--ck-line-soft)!important;border-radius:13px!important;background:color-mix(in srgb,var(--ck-surf-2) 62%,transparent);font-size:11.8px!important;}
@media(max-width:760px){
    .checkout-shell .ck-summary > .ck-total{padding:18px 15px 19px!important;margin:0 0 14px!important;border-radius:15px!important;}
    .checkout-shell .ck-summary > .ck-total + .ck-block,
    .checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block{padding:15px 12px 11px!important;margin-bottom:11px!important;border-radius:14px!important;}
    .checkout-shell .ck-summary > .ck-total + .ck-block:before,
    .checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block:before{top:15px;bottom:15px;}
    .checkout-shell .ck-summary .ck-list{padding-left:8px!important;}
    .checkout-shell .ck-summary .ck-row{min-height:43px!important;padding:10px 0!important;}
    .checkout-shell .ck-summary .ck-row dt{font-size:12px;}
    .checkout-shell .ck-summary .ck-row dd{max-width:60%;font-size:12.3px!important;}
    .checkout-shell .ck-summary .ck-note{padding:12px 10px!important;}
}
@media(max-width:380px){
    .checkout-shell .ck-summary .ck-row{gap:7px!important;}
    .checkout-shell .ck-summary .ck-row dd{max-width:57%;}
}



/* Final section-header correction: preserve icons and separate header from its rows. */
.checkout-shell .ck-summary > .ck-total + .ck-block .ck-h:before,
.checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block .ck-h:before {
    content: none !important;
    display: none !important;
}
.checkout-shell .ck-summary > .ck-total + .ck-block .ck-h,
.checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block .ck-h {
    display: flex !important;
    align-items: center;
    gap: 11px;
    min-height: 42px !important;
    margin: 0 0 12px !important;
    padding: 0 0 12px !important;
    border: 0 !important;
    border-bottom: 1px solid color-mix(in srgb, var(--ck-accent) 28%, var(--ck-line)) !important;
    color: var(--ck-text) !important;
}
.checkout-shell .ck-summary .ck-section-icon {
    display: grid !important;
    place-items: center;
    flex: 0 0 38px;
    width: 38px;
    height: 38px;
    border: 1px solid color-mix(in srgb, var(--ck-accent) 36%, var(--ck-line));
    border-radius: 12px;
    background: color-mix(in srgb, var(--ck-accent) 14%, var(--ck-surf));
    color: var(--ck-lavender);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.05), 0 4px 14px color-mix(in srgb, var(--ck-accent) 12%, transparent);
}
.checkout-shell .ck-summary .ck-section-icon svg { display: block; width: 21px; height: 21px; }
.checkout-shell .ck-summary .ck-list { padding-left: 0 !important; }
@media (max-width:760px) {
    .checkout-shell .ck-summary > .ck-total + .ck-block .ck-h,
    .checkout-shell .ck-summary > .ck-total + .ck-block + .ck-block .ck-h { margin-bottom: 10px !important; padding-bottom: 11px !important; }
    .checkout-shell .ck-summary .ck-section-icon { flex-basis: 38px; width: 38px; height: 38px; }
    .checkout-shell .ck-summary .ck-section-icon svg { width: 21px; height: 21px; }
}



/* Compact information tiles: clearer hierarchy and less empty vertical space. */
.checkout-shell .ck-summary .ck-customer-block,
.checkout-shell .ck-summary .ck-transaction-block {
    padding: 19px 0 0 !important;
    gap: 13px !important;
}
.checkout-shell .ck-summary .ck-customer-block .ck-list {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 9px !important;
}
.checkout-shell .ck-summary .ck-transaction-block .ck-list {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 9px !important;
}
.checkout-shell .ck-summary .ck-customer-block .ck-row,
.checkout-shell .ck-summary .ck-transaction-block .ck-row {
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
    justify-content: center !important;
    gap: 7px !important;
    min-width: 0;
    min-height: 76px;
    padding: 12px 13px !important;
    border: 1px solid color-mix(in srgb, var(--ck-accent) 15%, var(--ck-line)) !important;
    border-radius: 13px;
    background: linear-gradient(145deg, color-mix(in srgb, var(--ck-surf) 82%, white 5%), color-mix(in srgb, var(--ck-surf) 96%, var(--ck-accent) 4%));
    box-shadow: inset 0 1px 0 rgba(255,255,255,.035);
}
.checkout-shell .ck-summary .ck-customer-block .ck-row dt,
.checkout-shell .ck-summary .ck-transaction-block .ck-row dt {
    flex: none !important;
    color: var(--ck-muted) !important;
    font-size: 10px !important;
    line-height: 1.35;
    font-weight: 750 !important;
    letter-spacing: .075em;
    text-transform: uppercase;
}
.checkout-shell .ck-summary .ck-customer-block .ck-row dd,
.checkout-shell .ck-summary .ck-transaction-block .ck-row dd {
    width: 100%;
    max-width: 100% !important;
    min-width: 0;
    text-align: left !important;
    font-size: 13px !important;
    line-height: 1.45;
    font-weight: 680 !important;
    overflow-wrap: anywhere;
    word-break: break-word;
}
.checkout-shell .ck-summary .ck-transaction-block .ck-row:has(.ck-badge) dd {
    display: flex;
    align-items: flex-start;
}
.checkout-shell .ck-summary .ck-transaction-block .ck-row dd .ck-badge {
    white-space: normal;
    line-height: 1.4;
}
.checkout-shell .ck-summary .ck-customer-block .ck-row:only-child,
.checkout-shell .ck-summary .ck-transaction-block .ck-row:only-child { grid-column: 1 / -1; }
@media (max-width: 760px) {
    .checkout-shell .ck-summary .ck-customer-block .ck-list { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .checkout-shell .ck-summary .ck-customer-block .ck-row,
    .checkout-shell .ck-summary .ck-transaction-block .ck-row { min-height: 78px; padding: 12px !important; }
    .checkout-shell .ck-summary .ck-customer-block .ck-row:first-child { grid-column: 1 / -1; }
}
@media (max-width: 360px) {
    .checkout-shell .ck-summary .ck-customer-block .ck-list,
    .checkout-shell .ck-summary .ck-transaction-block .ck-list { grid-template-columns: minmax(0, 1fr) !important; }
    .checkout-shell .ck-summary .ck-customer-block .ck-row:first-child { grid-column: auto; }
}



/* Product package spotlight — premium hierarchy for checkout summary. */
.checkout-shell .ck-summary .ck-product{
    position:relative;
    isolation:isolate;
    display:flex;
    flex-direction:column;
    gap:15px!important;
    padding:21px 0 22px!important;
    border-bottom:1px solid var(--ck-line)!important;
}
.checkout-shell .ck-summary .ck-product-top{
    display:flex;
    align-items:center;
    gap:13px;
    min-width:0;
}
.checkout-shell .ck-summary .ck-product-icon{
    display:grid;
    place-items:center;
    flex:0 0 54px;
    width:54px;
    height:54px;
    border:1px solid color-mix(in srgb,#55d99a 30%,var(--ck-line));
    border-radius:16px;
    color:#80e6b1;
    background:linear-gradient(145deg,rgba(46,204,113,.19),rgba(46,204,113,.055));
    box-shadow:inset 0 1px 0 rgba(255,255,255,.06),0 8px 22px rgba(46,204,113,.08);
}
.checkout-shell .ck-summary .ck-product-icon svg{width:25px!important;height:25px!important;stroke-width:1.8!important;}
.checkout-shell .ck-summary .ck-product-heading{display:flex;flex:1;flex-direction:column;gap:4px;min-width:0;}
.checkout-shell .ck-summary .ck-product-eyebrow,
.checkout-shell .ck-summary .ck-product-fact-label{
    color:var(--ck-muted);
    font-size:9px;
    line-height:1.3;
    font-weight:850;
    letter-spacing:.12em;
}
.checkout-shell .ck-summary .ck-product .ck-name{
    margin:0!important;
    color:var(--ck-text)!important;
    font-size:clamp(20px,3vw,27px)!important;
    line-height:1.15!important;
    font-weight:820!important;
    letter-spacing:-.045em!important;
    overflow-wrap:anywhere;
}
.checkout-shell .ck-summary .ck-product-type{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    flex:0 0 auto;
    max-width:116px;
    padding:7px 9px;
    border:1px solid color-mix(in srgb,var(--ck-accent) 30%,var(--ck-line));
    border-radius:999px;
    color:var(--ck-lavender);
    background:color-mix(in srgb,var(--ck-accent) 11%,var(--ck-surf));
    font-size:9px;
    line-height:1.2;
    font-weight:800;
    white-space:nowrap;
}
.checkout-shell .ck-summary .ck-product-type.is-renewal{
    color:#f2c66c;
    border-color:rgba(242,198,108,.25);
    background:rgba(242,198,108,.08);
}
.checkout-shell .ck-summary .ck-product-facts{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:9px;
}
.checkout-shell .ck-summary .ck-product-fact{
    display:flex;
    flex-direction:column;
    justify-content:center;
    gap:6px;
    min-width:0;
    min-height:67px;
    padding:11px 13px;
    border:1px solid color-mix(in srgb,var(--ck-accent) 18%,var(--ck-line));
    border-radius:13px;
    background:linear-gradient(145deg,color-mix(in srgb,var(--ck-surf-2) 90%,white 4%),color-mix(in srgb,var(--ck-surf-2) 96%,var(--ck-accent) 4%));
    box-shadow:inset 0 1px 0 rgba(255,255,255,.035);
}
.checkout-shell .ck-summary .ck-product-fact strong{
    color:var(--ck-text);
    font-size:13px;
    line-height:1.4;
    font-weight:750;
    overflow-wrap:anywhere;
}
.checkout-shell .ck-summary .ck-product-activation{
    display:flex;
    align-items:flex-start;
    gap:9px;
    padding:11px 12px;
    border:1px solid rgba(94,211,158,.16);
    border-radius:12px;
    background:linear-gradient(110deg,rgba(46,204,113,.075),rgba(46,204,113,.025));
}
.checkout-shell .ck-summary .ck-product-activation-icon{
    display:grid;
    place-items:center;
    flex:0 0 22px;
    width:22px;
    height:22px;
    color:#75dba7;
}
.checkout-shell .ck-summary .ck-product-activation .ck-activation{
    margin:0!important;
    color:var(--ck-muted)!important;
    font-size:11.5px!important;
    line-height:1.55!important;
}
.checkout-shell .ck-summary .ck-product-games{
    display:flex;
    flex-direction:column;
    gap:8px;
}
.checkout-shell .ck-summary .ck-product-games .ck-game-list{
    display:flex;
    flex-wrap:wrap;
    gap:7px;
    margin:0;
    padding:0;
    list-style:none;
}
.checkout-shell .ck-summary .ck-product-games .ck-game-chip{
    display:inline-flex;
    align-items:center;
    gap:7px;
    min-height:34px;
    padding:7px 11px;
    border:1px solid color-mix(in srgb,var(--ck-accent) 23%,var(--ck-line));
    border-radius:999px;
    color:var(--ck-text);
    background:color-mix(in srgb,var(--ck-accent) 8%,var(--ck-surf-2));
    font-size:11px;
    font-weight:650;
}
.checkout-shell .ck-summary .ck-product-games .ck-game-chip svg{color:#69d9a0;}
.checkout-shell .ck-summary .ck-product .ck-target{
    margin:0;
    padding:10px 12px;
    border:1px solid var(--ck-line-soft);
    border-radius:11px;
    background:color-mix(in srgb,var(--ck-surf-2) 75%,transparent);
    font-size:11px;
}
@media(max-width:760px){
    .checkout-shell .ck-summary .ck-product{gap:13px!important;padding:18px 0 19px!important;}
    .checkout-shell .ck-summary .ck-product-icon{flex-basis:48px;width:48px;height:48px;border-radius:14px;}
    .checkout-shell .ck-summary .ck-product-icon svg{width:23px!important;height:23px!important;}
    .checkout-shell .ck-summary .ck-product .ck-name{font-size:21px!important;}
    .checkout-shell .ck-summary .ck-product-type{padding:6px 8px;font-size:8px;}
    .checkout-shell .ck-summary .ck-product-fact{min-height:63px;padding:10px 11px;}
    .checkout-shell .ck-summary .ck-product-fact strong{font-size:12px;}
    .checkout-shell .ck-summary .ck-product-activation{padding:10px;}
}
@media(max-width:380px){
    .checkout-shell .ck-summary .ck-product-top{gap:9px;}
    .checkout-shell .ck-summary .ck-product-icon{flex-basis:43px;width:43px;height:43px;}
    .checkout-shell .ck-summary .ck-product .ck-name{font-size:19px!important;}
    .checkout-shell .ck-summary .ck-product-type{max-width:94px;white-space:normal;text-align:center;}
    .checkout-shell .ck-summary .ck-product-facts{gap:7px;}
    .checkout-shell .ck-summary .ck-product-fact{padding:9px;}
}



/* Checkout polish: separate invoice identity and make payment intro lead its section. */
.checkout-shell .ck-summary .ck-head {
    display:grid !important;
    grid-template-columns:minmax(0,1fr) auto !important;
    align-items:center !important;
    column-gap:14px !important;
    row-gap:13px !important;
    padding:0 0 18px !important;
}
.checkout-shell .ck-summary .ck-sum-title {
    min-width:0;
    margin:0 !important;
    line-height:1.2;
    overflow-wrap:anywhere;
}
.checkout-shell .ck-summary .ck-expiry {
    justify-self:end;
    max-width:100%;
}
.checkout-shell .ck-summary .ck-ref {
    grid-column:1 / -1 !important;
    display:flex !important;
    align-items:center !important;
    gap:12px !important;
    width:100%;
    min-width:0;
    margin:1px 0 0 !important;
    padding:13px 0 0 !important;
    border-top:1px solid var(--ck-line-soft) !important;
}
.checkout-shell .ck-summary .ck-ref code {
    flex:1 1 auto;
    min-width:0;
    font-size:13px !important;
    line-height:1.5;
    letter-spacing:.025em;
    overflow-wrap:anywhere;
}
.checkout-shell .ck-summary .ck-ref .ck-copy {
    flex:0 0 42px;
    width:42px !important;
    height:42px !important;
    display:grid;
    place-items:center;
    border-radius:12px !important;
    background:color-mix(in srgb,var(--ck-accent) 9%,var(--ck-surf-2)) !important;
    border:1px solid color-mix(in srgb,var(--ck-accent) 27%,var(--ck-line)) !important;
}

/* Keep the payment title with the payment choices, not after the cancel/status cards. */
.checkout-shell .ck-pay-inner > .ck-intro { order:0 !important; }
.checkout-shell .ck-pay-inner > .ck-payarea { order:1 !important; }
.checkout-shell .ck-pay-inner > .ck-cancel { order:2 !important; }
.checkout-shell .ck-pay-inner > .ck-confirm { order:3 !important; }
.checkout-shell .ck-pay-inner > .ck-intro {
    position:relative;
    isolation:isolate;
    overflow:hidden;
    padding:19px 19px 18px !important;
    margin:0 0 1px !important;
    border:1px solid color-mix(in srgb,var(--ck-accent) 30%,var(--ck-line)) !important;
    border-radius:18px !important;
    background:linear-gradient(145deg,color-mix(in srgb,var(--ck-accent) 11%,var(--ck-surf)),var(--ck-surf-2) 78%) !important;
    box-shadow:inset 0 1px 0 rgba(255,255,255,.035),0 14px 30px -28px color-mix(in srgb,var(--ck-accent) 60%,transparent);
}
.checkout-shell .ck-pay-inner > .ck-intro:before {
    content:"";
    position:absolute;
    z-index:-1;
    left:0;top:17px;bottom:17px;width:3px;
    border-radius:0 4px 4px 0;
    background:linear-gradient(180deg,var(--ck-accent-strong),color-mix(in srgb,var(--ck-accent) 25%,transparent));
}
.checkout-shell .ck-pay-inner > .ck-intro .ck-title {
    font-size:clamp(21px,2.5vw,27px) !important;
    line-height:1.16 !important;
    letter-spacing:-.04em !important;
}
.checkout-shell .ck-pay-inner > .ck-intro .ck-subtitle {
    margin-top:5px !important;
    max-width:58ch;
    font-size:13px !important;
    line-height:1.65 !important;
}
@media(max-width:760px) {
    .checkout-shell .ck-summary .ck-head {row-gap:11px !important;padding-bottom:16px !important;}
    .checkout-shell .ck-summary .ck-ref {padding-top:12px !important;}
    .checkout-shell .ck-summary .ck-ref code {font-size:12px !important;}
    .checkout-shell .ck-summary .ck-ref .ck-copy {flex-basis:40px;width:40px !important;height:40px !important;}
    .checkout-shell .ck-pay-inner > .ck-intro {padding:16px 15px 16px !important;border-radius:16px !important;}
    .checkout-shell .ck-pay-inner > .ck-intro:before {top:14px;bottom:14px;}
    .checkout-shell .ck-pay-inner > .ck-intro .ck-title {font-size:22px !important;}
    .checkout-shell .ck-pay-inner > .ck-intro .ck-subtitle {font-size:12.5px !important;line-height:1.6 !important;}
}
@media(max-width:380px) {
    .checkout-shell .ck-summary .ck-head {grid-template-columns:minmax(0,1fr) !important;}
    .checkout-shell .ck-summary .ck-expiry {justify-self:start;}
}



/* Make invoice identity part of the summary header instead of a detached full-width row. */
.checkout-shell .ck-summary .ck-head {
    grid-template-columns:minmax(0,1fr) auto !important;
    align-items:start !important;
    column-gap:14px !important;
    row-gap:12px !important;
    padding-bottom:18px !important;
}
.checkout-shell .ck-summary .ck-sum-title {
    align-self:center;
}
.checkout-shell .ck-summary .ck-ref {
    grid-column:1 !important;
    justify-self:start !important;
    align-self:start !important;
    display:inline-flex !important;
    width:max-content !important;
    max-width:100%;
    min-height:42px;
    margin:0 !important;
    padding:7px 9px 7px 12px !important;
    gap:12px !important;
    border:1px solid color-mix(in srgb,var(--ck-accent) 25%,var(--ck-line)) !important;
    border-radius:12px !important;
    background:linear-gradient(115deg,color-mix(in srgb,var(--ck-accent) 12%,var(--ck-surf-2)),color-mix(in srgb,var(--ck-accent) 4%,var(--ck-surf-2))) !important;
}
.checkout-shell .ck-summary .ck-ref code {
    flex:0 1 auto !important;
    min-width:0;
    font-size:clamp(13px,1.7vw,15px) !important;
    font-weight:800 !important;
    letter-spacing:.035em !important;
    line-height:1.35 !important;
    color:var(--ck-text) !important;
    overflow-wrap:anywhere;
}
.checkout-shell .ck-summary .ck-ref .ck-copy {
    flex:0 0 32px !important;
    width:32px !important;
    height:32px !important;
    border-radius:9px !important;
    background:color-mix(in srgb,var(--ck-accent) 15%,var(--ck-surf)) !important;
    border-color:color-mix(in srgb,var(--ck-accent) 34%,var(--ck-line)) !important;
}
@media(max-width:760px) {
    .checkout-shell .ck-summary .ck-head {
        row-gap:12px !important;
        padding-bottom:17px !important;
    }
    .checkout-shell .ck-summary .ck-ref {
        grid-column:1 !important;
        width:max-content !important;
        max-width:100%;
        min-height:43px;
        padding:6px 8px 6px 11px !important;
        gap:10px !important;
    }
    .checkout-shell .ck-summary .ck-ref code {font-size:14px !important;}
    .checkout-shell .ck-summary .ck-ref .ck-copy {
        flex-basis:31px !important;
        width:31px !important;
        height:31px !important;
    }
}
@media(max-width:380px) {
    .checkout-shell .ck-summary .ck-head {grid-template-columns:minmax(0,1fr) auto !important;}
    .checkout-shell .ck-summary .ck-ref {grid-column:1 / -1 !important;}
}



/* Invoice reference should span the full summary width, like the original row. */
.checkout-shell .ck-summary .ck-ref {
    grid-column:1 / -1 !important;
    justify-self:stretch !important;
    display:flex !important;
    width:100% !important;
    max-width:none !important;
    min-height:54px !important;
    align-items:center !important;
    justify-content:space-between !important;
    padding:9px 12px 9px 16px !important;
    gap:12px !important;
    border-radius:14px !important;
}
.checkout-shell .ck-summary .ck-ref code {
    flex:1 1 auto !important;
    min-width:0 !important;
    white-space:nowrap !important;
    overflow-wrap:normal !important;
    font-size:clamp(13px, 3.7vw, 16px) !important;
    letter-spacing:.025em !important;
}
.checkout-shell .ck-summary .ck-ref .ck-copy {
    flex:0 0 38px !important;
    width:38px !important;
    height:38px !important;
}
@media(max-width:760px) {
    .checkout-shell .ck-summary .ck-ref {
        grid-column:1 / -1 !important;
        width:100% !important;
        min-height:52px !important;
        padding:8px 10px 8px 13px !important;
    }
}


/* Compact payment header + consent integrated into the payment-method container */
.ck-payment-inline-heading{display:flex;align-items:center;gap:11px;margin:0 0 2px;padding:0 0 13px;border-bottom:1px solid var(--ck-line-soft)}
.ck-payment-inline-icon{display:grid;place-items:center;width:36px;height:36px;flex:0 0 36px;border-radius:11px;background:var(--ck-surf-2);color:var(--ck-accent)}
.ck-payment-inline-heading strong{display:block;font-size:16px;line-height:1.25;font-weight:760;color:var(--ck-text)}
.ck-payment-inline-heading small{display:block;margin-top:3px;font-size:12px;line-height:1.45;color:var(--ck-muted)}
.ck-terms{
    display:flex!important;
    flex-direction:column!important;
    align-items:stretch!important;
    gap:9px!important;
    margin-top:1px!important;
    padding:12px 0 0!important;
    border:0!important;
    border-top:1px solid var(--ck-line-soft)!important;
    border-radius:0!important;
    background:transparent!important;
}
.ck-terms-consent{
    display:grid!important;
    grid-template-columns:22px minmax(0,1fr)!important;
    align-items:start!important;
    gap:11px!important;
    width:100%!important;
    min-width:0!important;
    margin:0!important;
    font-size:13px!important;
    line-height:1.55!important;
}
.ck-terms-consent input{position:absolute!important;width:1px!important;height:1px!important}
.ck-consent-mark{grid-column:1;grid-row:1;width:21px!important;height:21px!important;margin-top:1px;flex:none}
.ck-consent-copy{
    display:block!important;
    grid-column:2;grid-row:1;
    min-width:0!important;width:auto!important;max-width:none!important;
    white-space:normal!important;overflow-wrap:break-word!important;word-break:normal!important;
    line-height:1.55!important;
}
.ck-terms-details{
    display:block!important;
    width:100%!important;min-width:0!important;
    padding-top:10px;
    border-top:1px solid var(--ck-line-soft);
    font-size:12px!important;
}
.ck-terms-details summary{
    display:inline-flex!important;align-items:center;gap:7px;
    min-height:28px;padding:2px 0!important;
    white-space:normal!important;
    transition:color .2s ease,opacity .2s ease;
}
.ck-terms-details summary:hover{opacity:.82}
.ck-terms-details summary::marker{content:""}
.ck-terms-details[open] summary{margin-bottom:5px}
.ck-terms-details ul{
    display:grid;gap:8px;
    margin:8px 0 0!important;padding:12px 14px 12px 30px!important;
    border:1px solid var(--ck-line-soft);border-radius:12px;
    background:color-mix(in srgb,var(--ck-surf-2) 86%,transparent);
    line-height:1.6!important;
    animation:ckTermsReveal .28s cubic-bezier(.2,.75,.25,1) both;
}
.ck-terms-details li+li{margin-top:0!important}
.ck-terms-details li{padding-left:2px}
@keyframes ckTermsReveal{
    from{opacity:0;transform:translateY(-6px);clip-path:inset(0 0 100% 0)}
    to{opacity:1;transform:translateY(0);clip-path:inset(0 0 0 0)}
}
@media(max-width:560px){
    .ck-payment-inline-heading{padding-bottom:11px;margin-bottom:0}
    .ck-payment-inline-heading strong{font-size:15px}
    .ck-payment-inline-heading small{font-size:11.5px}
    .ck-terms{display:flex!important;flex-direction:column!important;align-items:stretch!important;gap:8px!important;padding:10px 0 0!important}
    .ck-terms-consent{display:grid!important;grid-template-columns:22px minmax(0,1fr)!important;gap:10px!important;width:100%!important;font-size:12.5px!important;line-height:1.55!important}
    .ck-consent-copy{grid-column:2!important;grid-row:1!important;white-space:normal!important;overflow-wrap:break-word!important;word-break:normal!important}
    .ck-terms-details{width:100%!important;justify-self:stretch!important;padding-top:9px}
    .ck-terms-details summary{font-size:12px!important}
    .ck-terms-details ul{padding:9px 10px 9px 27px!important;font-size:11.5px!important;line-height:1.5!important}
}
@media(prefers-reduced-motion:reduce){.ck-terms-details ul{animation:none!important}.ck-terms-details summary{transition:none!important}}


/* Final consent layout: semantic, fully tappable checkbox with compact T&C link. */
.ck-payarea .ck-terms{
    display:flex!important;flex-direction:column!important;align-items:stretch!important;
    gap:5px!important;margin:0!important;padding:12px 0 0!important;
    border:0!important;border-top:1px solid var(--ck-line-soft)!important;
    background:transparent!important;
}
.ck-payarea .ck-terms-consent{
    display:grid!important;grid-template-columns:22px minmax(0,1fr)!important;
    align-items:center!important;gap:10px!important;width:100%!important;min-width:0!important;
    margin:0!important;padding:2px 0!important;cursor:pointer!important;
    font-size:13px!important;line-height:1.45!important;color:var(--ck-text)!important;
}
.ck-payarea .ck-terms-consent input{
    -webkit-appearance:none!important;appearance:none!important;position:relative!important;
    display:grid!important;place-items:center!important;opacity:1!important;pointer-events:auto!important;
    width:22px!important;height:22px!important;min-width:22px!important;margin:0!important;
    padding:0!important;border:1px solid var(--ck-line)!important;border-radius:7px!important;
    background:var(--ck-surf-2)!important;cursor:pointer!important;box-shadow:none!important;
    transition:background .16s ease,border-color .16s ease,box-shadow .16s ease!important;
}
.ck-payarea .ck-terms-consent input:checked{
    background:var(--ck-accent)!important;border-color:var(--ck-accent)!important;
    box-shadow:0 0 0 3px color-mix(in srgb,var(--ck-accent) 15%,transparent)!important;
}
.ck-payarea .ck-terms-consent input:checked::after{
    content:"";width:5px;height:10px;border:solid #21152f;border-width:0 2px 2px 0;
    transform:rotate(45deg) translate(-1px,-1px);
}
.ck-payarea .ck-terms-consent input:focus-visible{outline:2px solid var(--ck-accent)!important;outline-offset:3px!important}
.ck-payarea .ck-consent-copy{display:block!important;grid-column:2!important;grid-row:1!important;min-width:0!important;width:auto!important;margin:0!important;white-space:normal!important;overflow-wrap:anywhere!important;line-height:1.45!important;cursor:pointer!important}
.ck-payarea .ck-terms-details{display:block!important;width:auto!important;min-width:0!important;margin:0 0 0 32px!important;padding:0!important;border:0!important;font-size:12px!important;line-height:1.4!important;color:var(--ck-muted)!important}
.ck-payarea .ck-terms-details summary{display:inline-flex!important;align-items:center!important;gap:6px!important;min-height:28px!important;width:fit-content!important;padding:0!important;margin:0!important;color:var(--ck-accent)!important;font-size:12px!important;font-weight:700!important;cursor:pointer!important;list-style:none!important}
.ck-payarea .ck-terms-details summary::-webkit-details-marker{display:none!important}
.ck-payarea .ck-terms-details ul{display:grid!important;gap:7px!important;margin:7px 0 0!important;padding:10px 12px 10px 27px!important;border:1px solid var(--ck-line-soft)!important;border-radius:11px!important;background:color-mix(in srgb,var(--ck-surf-2) 86%,transparent)!important;font-size:11.5px!important;line-height:1.55!important;animation:ckTermsReveal .22s ease both}
.ck-payarea .ck-terms-details li+li{margin-top:0!important}
.ck-payarea .ck-terms-details li{padding-left:1px!important}
@media(max-width:560px){
 .ck-payarea .ck-terms{gap:4px!important;padding-top:10px!important}
 .ck-payarea .ck-terms-consent{grid-template-columns:22px minmax(0,1fr)!important;gap:9px!important;font-size:12.5px!important;line-height:1.45!important}
 .ck-payarea .ck-terms-details{margin-left:31px!important;font-size:11.5px!important}
 .ck-payarea .ck-terms-details summary{min-height:25px!important;font-size:11.5px!important}
}
@media(prefers-reduced-motion:reduce){.ck-payarea .ck-terms-consent input,.ck-payarea .ck-terms-details ul{transition:none!important;animation:none!important}}


/* Consent polish: tighter alignment and a clearly visible native checkbox. */
.ck-payarea .ck-terms{gap:2px!important}
.ck-payarea .ck-terms-consent{
    grid-template-columns:24px minmax(0,1fr)!important;
    gap:6px!important;
    align-items:center!important;
}
.ck-payarea .ck-terms-consent input{
    width:24px!important;height:24px!important;min-width:24px!important;
    border:2px solid #8f80bd!important;
    border-radius:7px!important;
    background:#211b38!important;
    box-shadow:inset 0 1px 2px rgba(0,0,0,.28),0 0 0 1px rgba(167,139,250,.08)!important;
}
.ck-payarea .ck-terms-consent input:checked{
    border-color:#a78bfa!important;
    background:#7c3aed!important;
    box-shadow:0 0 0 3px rgba(124,58,237,.2)!important;
}
.ck-payarea .ck-terms-consent input:checked::after{
    width:6px;height:11px;border-width:0 2.5px 2.5px 0;
}
.ck-payarea .ck-consent-copy{line-height:1.4!important}
.ck-payarea .ck-terms-details{margin-left:30px!important}
@media(max-width:560px){
    .ck-payarea .ck-terms{gap:2px!important}
    .ck-payarea .ck-terms-consent{grid-template-columns:24px minmax(0,1fr)!important;gap:6px!important}
    .ck-payarea .ck-terms-details{margin-left:30px!important}
}


/* Compact consent row + smooth, reversible T&C disclosure. */
.ck-payarea .ck-terms{gap:1px!important}
.ck-payarea .ck-terms-consent{
    grid-template-columns:19px minmax(0,1fr)!important;
    gap:8px!important;align-items:center!important;
    padding:0!important;min-height:24px!important;
}
.ck-payarea .ck-terms-consent input{
    width:19px!important;height:19px!important;min-width:19px!important;
    border-width:1.7px!important;border-radius:6px!important;
}
.ck-payarea .ck-terms-consent input:checked::after{width:5px!important;height:9px!important;border-width:0 2px 2px 0!important}
.ck-payarea .ck-consent-copy{line-height:1.4!important}
.ck-payarea .ck-terms-details{
    display:block!important;width:auto!important;min-width:0!important;
    margin:0 0 0 27px!important;padding:0!important;border:0!important;
    color:var(--ck-muted)!important;font-size:12px!important;
}
.ck-payarea .ck-terms-toggle{
    display:inline-flex!important;align-items:center!important;gap:6px!important;
    min-height:25px!important;margin:0!important;padding:0!important;
    border:0!important;background:transparent!important;color:var(--ck-accent)!important;
    font:inherit!important;font-size:12px!important;font-weight:750!important;
    line-height:1.3!important;cursor:pointer!important;-webkit-tap-highlight-color:transparent;
}
.ck-payarea .ck-terms-chevron{display:inline-block;transition:transform .24s cubic-bezier(.2,.7,.2,1)!important}
.ck-payarea .ck-terms-toggle[aria-expanded="true"] .ck-terms-chevron{transform:rotate(45deg)}
.ck-payarea .ck-terms-panel{overflow:hidden;transform-origin:top;will-change:height,opacity}
.ck-payarea .ck-terms-panel[hidden]{display:none!important}
.ck-payarea .ck-terms-panel ul{
    display:grid!important;gap:7px!important;margin:3px 0 0!important;
    padding:10px 12px 10px 27px!important;border:1px solid var(--ck-line-soft)!important;
    border-radius:11px!important;background:color-mix(in srgb,var(--ck-surf-2) 86%,transparent)!important;
    font-size:11.5px!important;line-height:1.55!important;
}
.ck-payarea .ck-terms-panel li+li{margin-top:0!important}
.ck-payarea .ck-terms-panel li{padding-left:1px!important}
@media(max-width:560px){
    .ck-payarea .ck-terms{gap:1px!important;padding-top:10px!important}
    .ck-payarea .ck-terms-consent{grid-template-columns:19px minmax(0,1fr)!important;gap:8px!important;font-size:12.5px!important}
    .ck-payarea .ck-terms-details{margin-left:27px!important;font-size:11.5px!important}
    .ck-payarea .ck-terms-toggle{min-height:24px!important;font-size:11.5px!important}
}
@media(prefers-reduced-motion:reduce){.ck-payarea .ck-terms-chevron{transition:none!important}}


/* Final mobile spacing + reliable T&C disclosure visibility. */
.ck-payarea .ck-terms{gap:0!important;padding-top:7px!important;margin-top:0!important}
.ck-payarea .ck-terms-consent{margin:0!important;padding:0!important;min-height:21px!important}
.ck-payarea .ck-terms-details{margin:0 0 0 27px!important;padding:0!important;border:0!important;min-height:0!important}
.ck-payarea .ck-terms-toggle{min-height:22px!important;padding:0!important;margin:0!important}
.ck-payarea .ck-terms-panel{display:block;overflow:hidden;max-width:100%;margin:2px 0 0!important}
.ck-payarea .ck-terms-panel[hidden]{display:none!important}
.ck-payarea .ck-terms-panel ul{margin:2px 0 0!important}
@media(max-width:560px){
 .ck-payarea .ck-terms{gap:0!important;padding-top:6px!important}
 .ck-payarea .ck-terms-details{margin-left:27px!important}
 .ck-payarea .ck-terms-toggle{min-height:21px!important}
}

/* Reliable native T&C disclosure: no JS dependency, compact spacing, smooth open/close. */
.ck-payarea details.ck-terms-details{
    display:grid!important;grid-template-rows:auto 0fr!important;
    width:100%!important;min-width:0!important;margin:0 0 0 27px!important;
    padding:0!important;border:0!important;overflow:hidden!important;
    transition:grid-template-rows .28s cubic-bezier(.2,.75,.25,1)!important;
}
.ck-payarea details.ck-terms-details[open]{grid-template-rows:auto 1fr!important}
.ck-payarea details.ck-terms-details>summary.ck-terms-toggle{
    display:inline-flex!important;justify-self:start!important;align-items:center!important;
    width:max-content!important;max-width:100%!important;min-height:23px!important;
    margin:0!important;padding:0!important;border:0!important;outline-offset:3px!important;
    list-style:none!important;cursor:pointer!important;touch-action:manipulation!important;
    -webkit-tap-highlight-color:rgba(139,92,246,.18)!important;
}
.ck-payarea details.ck-terms-details>summary::-webkit-details-marker{display:none!important}
.ck-payarea details.ck-terms-details>summary::marker{content:""!important}
.ck-payarea .ck-terms-chevron{transition:transform .28s cubic-bezier(.2,.75,.25,1)!important}
.ck-payarea details.ck-terms-details[open] .ck-terms-chevron{transform:rotate(135deg)!important}
.ck-payarea .ck-terms-panel{min-height:0!important;overflow:hidden!important;opacity:0;transform:translateY(-5px);transition:opacity .22s ease,transform .28s ease!important}
.ck-payarea details.ck-terms-details[open] .ck-terms-panel{opacity:1;transform:translateY(0)}
.ck-payarea .ck-terms-panel ul{margin:2px 0 0!important}
@media(max-width:560px){
 .ck-payarea details.ck-terms-details{margin-left:27px!important}
 .ck-payarea details.ck-terms-details>summary.ck-terms-toggle{min-height:22px!important}
}
@media(prefers-reduced-motion:reduce){
 .ck-payarea details.ck-terms-details,.ck-payarea .ck-terms-panel,.ck-payarea .ck-terms-chevron{transition:none!important}
}


/* Complete light theme for the invoice + payment checkout. Keep the purple
   brand accents, but switch every surface and readable text to a true light UI. */
:root[data-theme="light"] body.checkout-shell{
    color-scheme:light!important;
    --color-bg:#f6f4fa;--color-card:#fff;--color-elevated:#f4f0fa;
    --color-border:#e2d9ec;--color-border-soft:#eee8f4;--color-border-hover:#c9b5e2;
    --color-text:#292238;--color-muted:#70677e;--color-text-contrast:#fff;
    --ck-surf:#fff;--ck-surf-2:#f7f4fb;--ck-line:#e2d9ec;--ck-line-soft:#eee8f4;
    --ck-text:#292238;--ck-muted:#70677e;--ck-accent:#7542c8;--ck-accent-strong:#6333b4;
    --ck-accent-bg:#eee6fa;--ck-lavender:#7046b4;--ck-ok:#168257;--ck-danger:#bd3d55;
    --ck-warn:#94600c;--ck-shadow:0 16px 42px -28px rgba(54,35,78,.22);
    background:#f6f4fa!important;color:#292238!important;
}
:root[data-theme="light"] body.checkout-shell .czo{
    --ck-surf:#fff!important;--ck-surf-2:#f7f4fb!important;--ck-line:#e2d9ec!important;
    --ck-line-soft:#eee8f4!important;--ck-text:#292238!important;--ck-muted:#70677e!important;
    --ck-accent:#7542c8!important;--ck-accent-strong:#6333b4!important;--ck-accent-bg:#eee6fa!important;
    --ck-lavender:#7046b4!important;--ck-ok:#168257!important;--ck-danger:#bd3d55!important;
    --ck-warn:#94600c!important;--ck-shadow:0 16px 42px -28px rgba(54,35,78,.22)!important;
    color:#292238!important;background:transparent!important;
}
:root[data-theme="light"] body.checkout-shell .ck-page-header,
:root[data-theme="light"] body.checkout-shell .ck-page-footer{
    color:#62586f!important;background:rgba(255,255,255,.88)!important;border-color:#e2d9ec!important;
    box-shadow:0 8px 24px rgba(54,35,78,.07)!important;
}
:root[data-theme="light"] body.checkout-shell .ck-brand-link,
:root[data-theme="light"] body.checkout-shell .ck-brand-copy strong{color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-brand-copy small,
:root[data-theme="light"] body.checkout-shell .ck-footer-copy{color:#70677e!important}
:root[data-theme="light"] body.checkout-shell .ck-site-nav .theme-switch{
    color:#554768!important;background:#f4eff9!important;border-color:#ded3eb!important;
}
:root[data-theme="light"] body.checkout-shell .ck-summary{
    color:#292238!important;background:linear-gradient(160deg,#fff,#fcfbfe)!important;
    border-color:#e2d9ec!important;box-shadow:0 16px 42px -28px rgba(54,35,78,.22)!important;
}
:root[data-theme="light"] body.checkout-shell .ck-summary *{border-color:inherit}
:root[data-theme="light"] body.checkout-shell .ck-sum-title,
:root[data-theme="light"] body.checkout-shell .ck-name,
:root[data-theme="light"] body.checkout-shell .ck-row dd,
:root[data-theme="light"] body.checkout-shell .ck-product-fact strong,
:root[data-theme="light"] body.checkout-shell .ck-amount{color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-row dt,
:root[data-theme="light"] body.checkout-shell .ck-product-fact-label,
:root[data-theme="light"] body.checkout-shell .ck-total-label{color:#70677e!important}
:root[data-theme="light"] body.checkout-shell .ck-product-activation,
:root[data-theme="light"] body.checkout-shell .ck-note,
:root[data-theme="light"] body.checkout-shell .ck-invoice-expiry,
:root[data-theme="light"] body.checkout-shell .ck-cancelled-home{
    color:#554b65!important;background:#f6f2fa!important;border-color:#e2d9ec!important;
}
:root[data-theme="light"] body.checkout-shell .ck-product-fact,
:root[data-theme="light"] body.checkout-shell .ck-ref,
:root[data-theme="light"] body.checkout-shell .ck-total,
:root[data-theme="light"] body.checkout-shell .ck-row+.ck-row{border-color:#eee8f4!important}
:root[data-theme="light"] body.checkout-shell .ck-copy,
:root[data-theme="light"] body.checkout-shell .ck-method-icon,
:root[data-theme="light"] body.checkout-shell .ck-method-mark,
:root[data-theme="light"] body.checkout-shell .ck-count{
    color:#7046b4!important;background:#f0e9fa!important;border-color:#dfd2ef!important;
}
:root[data-theme="light"] body.checkout-shell .ck-steps{
    color:#62586f!important;background:#fff!important;border-color:#e2d9ec!important;
    box-shadow:0 10px 30px rgba(54,35,78,.07)!important;
}
:root[data-theme="light"] body.checkout-shell .ck-steps:before{background:#e5ddef!important}
:root[data-theme="light"] body.checkout-shell .ck-step{color:#70677e!important}
:root[data-theme="light"] body.checkout-shell .ck-step.is-current,
:root[data-theme="light"] body.checkout-shell .ck-h,
:root[data-theme="light"] body.checkout-shell .ck-eyebrow{color:#7046b4!important}
:root[data-theme="light"] body.checkout-shell .ck-step.is-done .ck-count{
    background:#7542c8!important;border-color:#7542c8!important;color:#fff!important;
}
:root[data-theme="light"] body.checkout-shell .ck-step.is-current .ck-count{
    background:#eee6fa!important;border-color:#7542c8!important;color:#7046b4!important;
}
:root[data-theme="light"] body.checkout-shell .ck-pay-inner,
:root[data-theme="light"] body.checkout-shell .ck-intro,
:root[data-theme="light"] body.checkout-shell .ck-payarea{color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-title{color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-subtitle,
:root[data-theme="light"] body.checkout-shell .ck-help{color:#70677e!important}
:root[data-theme="light"] body.checkout-shell .ck-method,
:root[data-theme="light"] body.checkout-shell .ck-notice,
:root[data-theme="light"] body.checkout-shell .ck-paidkey,
:root[data-theme="light"] body.checkout-shell .ck-discord-block{
    color:#292238!important;background:#fff!important;border-color:#e2d9ec!important;
    box-shadow:0 8px 24px rgba(54,35,78,.06)!important;
}
:root[data-theme="light"] body.checkout-shell .ck-method-copy strong,
:root[data-theme="light"] body.checkout-shell .ck-paidkey strong,
:root[data-theme="light"] body.checkout-shell .ck-notice strong{color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-method-copy>small,
:root[data-theme="light"] body.checkout-shell .ck-notice p{color:#70677e!important}
:root[data-theme="light"] body.checkout-shell .ck-method:has(input:checked){
    background:#f0e8fb!important;border-color:#7542c8!important;box-shadow:0 0 0 1px #7542c8!important;
}
:root[data-theme="light"] body.checkout-shell .ck-method-check{
    background:#fff!important;border-color:#cbb9e2!important;color:#fff!important;
}
:root[data-theme="light"] body.checkout-shell .ck-method:has(input:checked) .ck-method-check{
    background:#7542c8!important;border-color:#7542c8!important;color:#fff!important;
}
:root[data-theme="light"] body.checkout-shell .ck-terms{border-color:#eee8f4!important}
:root[data-theme="light"] body.checkout-shell .ck-terms-consent{color:#393047!important}
:root[data-theme="light"] body.checkout-shell .ck-consent-mark{
    background:#fff!important;border:1.5px solid #9b83ba!important;color:transparent!important;
    box-shadow:0 0 0 2px rgba(117,66,200,.06)!important;
}
:root[data-theme="light"] body.checkout-shell .ck-terms-consent input:checked+.ck-consent-mark{
    background:#7542c8!important;border-color:#7542c8!important;color:#fff!important;
}
:root[data-theme="light"] body.checkout-shell .ck-terms-details,
:root[data-theme="light"] body.checkout-shell .ck-terms-panel{color:#62586f!important}
:root[data-theme="light"] body.checkout-shell .ck-terms-panel ul{
    background:#faf8fd!important;border-color:#e6deef!important;color:#62586f!important;
}
:root[data-theme="light"] body.checkout-shell .ck-terms-toggle{color:#7046b4!important}
:root[data-theme="light"] body.checkout-shell .ck-btn-ghost,
:root[data-theme="light"] body.checkout-shell .ck-copy{
    background:#f7f3fb!important;border-color:#ded3eb!important;color:#554768!important;
}
:root[data-theme="light"] body.checkout-shell .ck-btn-primary,
:root[data-theme="light"] body.checkout-shell .ck-key-actions .ck-btn-primary{
    background:linear-gradient(135deg,#7542c8,#5b2eaa)!important;color:#fff!important;
    border-color:transparent!important;box-shadow:0 8px 22px -12px rgba(117,66,200,.45)!important;
}
:root[data-theme="light"] body.checkout-shell .ck-badge-ok,
:root[data-theme="light"] body.checkout-shell .ck-row dd.is-ok{color:#168257!important}
:root[data-theme="light"] body.checkout-shell .ck-badge-no,
:root[data-theme="light"] body.checkout-shell .ck-row dd.is-no{color:#bd3d55!important}
:root[data-theme="light"] body.checkout-shell .ck-badge-wait,
:root[data-theme="light"] body.checkout-shell .ck-badge-pend,
:root[data-theme="light"] body.checkout-shell .ck-row dd.is-wait,
:root[data-theme="light"] body.checkout-shell .ck-row dd.is-pend{color:#94600c!important}
:root[data-theme="light"] body.checkout-shell .ck-badge-sandbox{background:#f0eaf7!important;border-color:#ded3eb!important;color:#62586f!important}
:root[data-theme="light"] body.checkout-shell .ck-cancel{background:linear-gradient(145deg,#fff4f5,#fff)!important;border-color:#efcbd1!important}
:root[data-theme="light"] body.checkout-shell .ck-cancel summary,
:root[data-theme="light"] body.checkout-shell .ck-cancel-title{color:#bd3d55!important}
:root[data-theme="light"] body.checkout-shell .ck-key-value{background:#f7f3fb!important;border-color:#ded3eb!important;color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-cancelled-result{color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-cancelled-description,
:root[data-theme="light"] body.checkout-shell .ck-cancelled-detail{color:#70677e!important}
:root[data-theme="light"] body.checkout-shell .ck-cancelled-home{background:#fff!important;color:#292238!important}
:root[data-theme="light"] body.checkout-shell .ck-invoice-state-ready{color:#168257!important;border-color:#a9d8c2!important;background:#e9f7ef!important}
:root[data-theme="light"] body.checkout-shell .ck-page-footer .ck-license-note svg{color:#7046b4!important}
:root[data-theme="light"] body.checkout-shell input:not([type=radio]):not([type=checkbox]),
:root[data-theme="light"] body.checkout-shell select,
:root[data-theme="light"] body.checkout-shell textarea{
    color:#292238!important;background:#fff!important;border-color:#d9cfe5!important;
}
:root[data-theme="light"] body.checkout-shell input::placeholder,
:root[data-theme="light"] body.checkout-shell textarea::placeholder{color:#93889f!important}
:root[data-theme="light"] body.checkout-shell .ck-cancelled-home:hover,
:root[data-theme="light"] body.checkout-shell .ck-btn-ghost:hover{border-color:#7542c8!important;color:#7046b4!important}

</style>

<script>
(function () {
    var KEY = 'co_checkout_lang';
    var lang = 'en'; // Checkout is intentionally English-only.
    try { window.localStorage.setItem(KEY, 'en'); } catch (e) {}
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
        b.disabled = true;
        b.setAttribute('aria-disabled', 'true');
    });
})();
</script>

</x-public-layout>
