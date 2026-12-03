<x-public-layout title="Checkout" ctx="checkout">
@php
    $isPaid = $order->status === 'paid';
    $isCancelled = $order->status === 'cancelled';
    $awaitingGateway = in_array($order->gateway_status, ['creating','uncertain','pending']);
    $invoiceState = $isPaid ? 'success' : ($isCancelled ? 'cancelled' : ($awaitingGateway ? 'processing' : 'pending'));
    $renew = $order->purpose === 'renewal';
    $statusKey = $isPaid ? 'ok' : ($isCancelled ? 'no' : ($awaitingGateway ? 'wait' : 'pend'));
    $statusEn = $isPaid?'PAYMENT SUCCESSFUL':($isCancelled?'CANCELLED':($awaitingGateway?'WAITING FOR GATEWAY':'PENDING PAYMENT'));
    $statusId = $isPaid?'PEMBAYARAN BERHASIL':($isCancelled?'DIBATALKAN':($awaitingGateway?'MENUNGGU GATEWAY':'MENUNGGU PEMBAYARAN'));
    $amountEn = $isPaid?($order->gateway_mode==='sandbox'?'Confirmed · simulation':'Paid · verified'):($isCancelled?'Order cancelled':'Not paid yet');
    $amountId = $isPaid?($order->gateway_mode==='sandbox'?'Terkonfirmasi · simulasi':'Lunas · terverifikasi'):($isCancelled?'Pesanan dibatalkan':'Belum dibayar');
@endphp
<div class="czo ck-split" data-invoice-state="{{ $invoiceState }}" data-payment-watch="{{ route('checkout.status',$order) }}" data-order-status="{{ $order->status }}" data-gateway-status="{{ $order->gateway_status }}">

    <div class="ck-shell">

        <!-- ═══ LEFT ZONE · SUMMARY ═══ -->
        <aside class="ck-zone ck-summary" aria-label="Order summary">
            <header class="ck-head">
                <h1 class="ck-sum-title i18n" data-en="Order summary" data-id="Ringkasan pesanan">Order summary</h1>
                <div class="ck-ref">
                    <code>{{ $order->number }}</code>
                    <button type="button" class="ck-copy" data-copy="{{ $order->number }}" aria-label="Copy invoice number"><x-icon name="copy" size="15"/></button>
                </div>
            </header>

            <section class="ck-block ck-product">
                <h2 class="ck-name">{{ $order->product_name }}</h2>
                <p class="ck-meta">
                    <span class="ck-meta-key i18n" data-en="Duration" data-id="Durasi">Duration</span>
                    <span class="i18n" data-en="{{ \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'en') }}" data-id="{{ \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'id') }}">{{ \App\Support\LicenseDuration::localizedLabel($order->duration_seconds ?? $order->days*86400, 'en') }}</span>
                    <span class="ck-meta-sep" aria-hidden="true"></span>
                    <span class="ck-meta-key i18n" data-en="Type" data-id="Jenis">Type</span>
                    <span class="i18n" data-en="{{ $renew?'Renewal':'New key purchase' }}" data-id="{{ $renew?'Perpanjangan':'Pembelian key baru' }}">{{ $renew?'Renewal':'New key purchase' }}</span>
                </p>
                <p class="ck-activation i18n" data-en="{{ $renew?'Validity extends after verified payment.':'The license activates on first activation.' }}" data-id="{{ $renew?'Masa berlaku diperpanjang setelah pembayaran terverifikasi.':'Lisensi aktif sejak aktivasi pertama.' }}">{{ $renew?'Validity extends after verified payment.':'The license activates on first activation.' }}</p>
                @if($order->target_key_hint)
                <p class="ck-target"><span class="i18n" data-en="Target key" data-id="Key tujuan">Target key</span> <code>{{ $order->target_key_hint }}</code></p>
                @endif
                @if(!empty($order->game_snapshot))
                <ul class="ck-game-list">
                    @foreach($order->game_snapshot as $game)<li class="ck-game-chip"><x-icon name="check" size="13"/> {{ $game['name'] ?? $game['code'] ?? 'Game' }}</li>@endforeach
                </ul>
                @endif
            </section>

            <div class="ck-total">
                <span class="ck-total-label i18n" data-en="Total payment" data-id="Total pembayaran">Total payment</span>
                <div class="ck-total-main">
                    <strong class="ck-amount"><small>Rp</small> {{ number_format($order->amount,0,',','.') }}</strong>
                    <span class="ck-badge ck-badge-{{ $statusKey }}">
                        <i aria-hidden="true"></i>
                        <span class="i18n" data-en="{{ $amountEn }}" data-id="{{ $amountId }}">{{ $amountEn }}</span>
                    </span>
                </div>
            </div>

            <section class="ck-block">
                <h2 class="ck-h i18n" data-en="Buyer" data-id="Pembeli">Buyer</h2>
                <dl class="ck-list">
                    <div class="ck-row"><dt class="i18n" data-en="Name" data-id="Nama">Name</dt><dd>{{ $order->member_name }}</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Contact" data-id="Kontak">Contact</dt><dd>{{ $order->customer_contact ?: '—' }}</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Email" data-id="Email">Email</dt><dd>{{ $order->customer_email ?: '—' }}</dd></div>
                </dl>
            </section>

            <section class="ck-block">
                <h2 class="ck-h i18n" data-en="Transaction" data-id="Transaksi">Transaction</h2>
                <dl class="ck-list">
                    <div class="ck-row"><dt class="i18n" data-en="Method" data-id="Metode">Method</dt><dd>{{ $order->payment_provider ? $order->payment_provider.' · '.strtoupper($order->payment_method) : '—' }}</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Order status" data-id="Status pesanan">Order status</dt><dd class="is-{{ $statusKey }}"><span class="i18n" data-en="{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}" data-id="{{ $isPaid?'Terverifikasi':($isCancelled?'Dibatalkan':'Menunggu pembayaran') }}">{{ $isPaid?'Verified':($isCancelled?'Cancelled':'Awaiting payment') }}</span></dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Mode" data-id="Mode transaksi">Mode</dt><dd>@if(($order->gateway_mode ?: $gatewayMode)==='sandbox')<span class="ck-badge ck-badge-sandbox">Sandbox / Demo</span>@else Production @endif</dd></div>
                    <div class="ck-row"><dt class="i18n" data-en="Created" data-id="Dibuat">Created</dt><dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                    @if($order->gateway_expires_at && !$isPaid && !$isCancelled)<div class="ck-row"><dt class="i18n" data-en="Payment deadline" data-id="Batas pembayaran">Payment deadline</dt><dd>{{ $order->gateway_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>@endif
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

                <ol class="ck-steps" aria-label="Payment steps">
                    <li class="ck-step is-done"><span class="ck-count"><x-icon name="check" size="12"/></span><span class="ck-step-txt i18n" data-en="Invoice created" data-id="Invoice dibuat">Invoice created</span></li>
                    <li class="ck-step {{ $isPaid?'is-done':($isCancelled?'':'is-current') }}"><span class="ck-count">@if($isPaid)<x-icon name="check" size="12"/>@else 2 @endif</span><span class="ck-step-txt i18n" data-en="Payment" data-id="Pembayaran">Payment</span></li>
                    <li class="ck-step {{ $isPaid?'is-done':'' }}"><span class="ck-count">@if($isPaid)<x-icon name="check" size="12"/>@else 3 @endif</span><span class="ck-step-txt i18n" data-en="{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}" data-id="{{ $order->gateway_mode==='sandbox'?'Hasil simulasi':'Akses lisensi' }}">{{ $order->gateway_mode==='sandbox'?'Simulation result':'License access' }}</span></li>
                </ol>

                <div class="ck-intro">
                    @if($isPaid)
                        <h2 class="ck-title"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi demo diperpanjang.':'Simulasi berhasil.'):($renew?'Akses Anda diperpanjang.':'Pembayaran berhasil.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Demo duration extended.':'Simulation complete.'):($renew?'Your access has been extended.':'Payment successful.') }}</span></h2>
                        <p class="ck-subtitle"><span class="i18n" data-en="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}" data-id="{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Durasi ditambahkan pada key demo yang sama. Tidak ada pendapatan riil.':'Transaksi demo terverifikasi. Key demo hanya untuk pengujian portal member; tidak ada pendapatan riil.'):($renew?'Durasi ditambahkan pada key yang sama. HWID dan akses game tetap.':'Key baru Anda siap digunakan. Masa berlaku dimulai saat aktivasi pertama.') }}">{{ $order->gateway_mode==='sandbox'?($renew && $order->issued_license_id?'Time was added to the same demo key. No real revenue is generated.':'Demo transaction verified. Demo key is only for member-portal testing; no real revenue is generated.'):($renew?'Time was added to the same key. HWID and game access remain unchanged.':'Your new key is ready. Validity starts on first activation.') }}</span></p>
                    @elseif($isCancelled)
                        <h2 class="ck-title"><span class="i18n" data-en="Order cancelled." data-id="Pesanan dibatalkan.">Order cancelled.</span></h2>
                        <p class="ck-subtitle">{{ $order->cancellation_reason ?: '' }}</p>
                    @else
                        <h2 class="ck-title"><span class="i18n" data-en="{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}" data-id="{{ in_array($order->gateway_status,['failed','expired'])?'Pembayaran belum selesai.':(in_array($order->gateway_status,['uncertain','creating'])?'Memastikan pembayaran Anda.':'Selesaikan pembayaran.') }}">{{ in_array($order->gateway_status,['failed','expired'])?'Payment incomplete.':(in_array($order->gateway_status,['uncertain','creating'])?'Confirming your payment.':'Complete your payment.') }}</span></h2>
                        <p class="ck-subtitle"><span class="i18n" data-en="{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}" data-id="{{ in_array($order->gateway_status,['uncertain','creating'])?'Pesanan tersimpan. Jangan membuat pembayaran ulang; tunggu konfirmasi gateway atau hubungi admin dengan nomor pesanan.':'Pilih metode pembayaran. Status diperbarui otomatis setelah gateway mengonfirmasi.' }}">{{ in_array($order->gateway_status,['uncertain','creating'])?'Your order is saved. Do not pay twice; wait for gateway confirmation or contact admin with your order number.':'Choose a payment method. Status refreshes automatically after the gateway confirms.' }}</span></p>
                    @endif
                </div>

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
                                        @if($gatewayMode==='sandbox')<li class="i18n" data-en="Demo transactions record no real revenue. Demo keys are for member-portal testing only." data-id="Transaksi demo tidak mencatat pendapatan riil. Key demo hanya untuk pengujian portal member.">Demo transactions record no real revenue. Demo keys are for member-portal testing only.</li>@endif
                                    </ul>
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
                        <details class="ck-cancel">
                            <summary class="i18n" data-en="Cancel invoice" data-id="Batalkan invoice">Cancel invoice</summary>
                            <form method="post" action="{{ route('checkout.cancel', $order->number) }}">
                                @csrf
                                <button type="submit" class="ck-btn ck-btn-ghost"><span class="i18n" data-en="Confirm cancellation" data-id="Konfirmasi pembatalan">Confirm cancellation</span></button>
                                @error('order')<p class="ck-field-error" role="alert">{{ $message }}</p>@enderror
                            </form>
                        </details>
                    @endif

                    <div class="ck-confirm">
                        <span class="ck-confirm-dot" aria-hidden="true"></span>
                        <div class="ck-confirm-copy">
                            <strong class="i18n" data-en="Waiting for server confirmation" data-id="Menunggu konfirmasi server">Waiting for server confirmation</strong>
                            <p data-payment-poll-label class="i18n" data-en="Payment is verified on the server and refreshes automatically." data-id="Pembayaran diverifikasi di server dan diperbarui otomatis.">Payment is verified on the server and refreshes automatically.</p>
                        </div>
                        <button type="button" class="ck-text-btn" data-payment-refresh><x-icon name="reset" size="14"/> <span class="i18n" data-en="Check now" data-id="Periksa sekarang">Check now</span></button>
                    </div>
                @else
                    @if($isCancelled)<p class="ck-note ck-note-inline i18n" data-en="This invoice has been cancelled." data-id="Invoice ini telah dibatalkan.">This invoice has been cancelled.</p>@endif
                    <a class="ck-btn ck-btn-ghost ck-btn-full" href="{{ route('shop') }}"><x-icon name="shopping" size="16"/> <span class="i18n" data-en="Back to packages" data-id="Kembali ke paket">Back to packages</span></a>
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
.ck-cancel summary::-webkit-details-marker{display:none}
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
