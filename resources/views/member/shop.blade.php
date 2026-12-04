<x-member-layout title="Pesanan saya" :license="$license"><div class="mo-studio" data-no-ui-icon>
<div class="page-heading mo-hero"><div><div class="eyebrow">MEMBER WORKSPACE / ORDERS</div><h1 data-i18n="shop_title">Pesanan & lisensi Anda.</h1><p>Halo, {{ $license->member_name ?: $license->label }}. Setiap pembelian dan key baru dapat Anda lacak di sini.</p></div><span class="subtle-chip" data-i18n="shop_chip">Pembayaran manual</span></div>
<div class="purchase-steps mo-steps"><span><b>01</b> <span data-i18n="shop_step1">Pilih paket</span></span><span><b>02</b> <span data-i18n="shop_step2">Konfirmasi pembayaran ke admin</span></span><span><b>03</b> <span data-i18n="shop_step3">Terima key di riwayat pesanan</span></span></div>
<div class="mo-section-title"><span data-i18n="shop_catalog_kicker">01 / KATALOG</span><h2 data-i18n="shop_catalog_title">Paket lisensi</h2></div><div class="game-grid mo-products">@forelse($products as $product)@php
$coverGame=$games->get($product->game_ids[0]??0);
$currency=$currency ?? \App\Support\CurrencyContext::current();
$hasDisc=$product->isDiscountActive();
$discRate=$hasDisc?(int)$product->discount_percent:0;
$cp=\App\Support\CatalogPrice::for($product,$currency);
$cardCss=\App\Support\ProductAppearance::css($product->accent_color);
$prodDur=$product->is_lifetime?'Lifetime':\App\Support\LicenseDuration::label($product->duration_seconds ?? $product->days*86400);
@endphp
<article class="panel game-card" style="--pkg-accent:{{ $cardCss['accent'] }}">@if($coverGame)<x-game-cover :game="$coverGame" :badge="$prodDur"/>@endif<div class="game-card-body"><span class="eyebrow">LICENSE PACKAGE</span><h2>{{ $product->name }}</h2><strong class="product-price">@if($hasDisc)<span class="store-price-old">{{ \App\Support\Money::format($cp['base'],$currency) }}</span><em class="store-badge">-{{ $discRate }}%</em>@endif<span>{{ $currency }}</span> {{ $cp['available'] ? \App\Support\Money::amount($cp['final'],$currency) : __('Harga USD belum tersedia') }}</strong><div class="game-card-description desc-rendered">{!! \App\Support\DescriptionRenderer::toHtml($product->description, $product->description_format ?? 'plain') ?: 'Akses premium dengan validasi perangkat dan durasi realtime.' !!}</div><div class="product-access">@foreach($product->game_ids as $id)<span><x-icon name="check" size="13"/> {{ $games->get($id)?->name }}</span>@endforeach</div><p class="field-help">{{ $prodDur }} sejak aktivasi pertama di injector.</p><form method="post" action="{{ route('member.orders.store') }}" data-confirm-title="Buat pesanan paket ini?" data-confirm-action="Ya, buat pesanan" data-confirm-icon="shopping" data-confirm="Paket {{ $product->name }} seharga {{ $cp['available'] ? \App\Support\Money::format($cp['final'],$currency) : __('Harga USD belum tersedia') }}. Pembayaran diverifikasi admin; pesanan ini belum otomatis menagih Anda.">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><input type="hidden" name="currency" value="{{ $currency }}"><input type="hidden" name="idempotency_key" value="{{ Illuminate\Support\Str::uuid() }}"><button class="btn primary full"><x-icon name="shopping" size="17"/> <span data-i18n="shop_pkg_order">Pesan key</span></button></form></div></article>@empty<div class="empty-state mo-empty"><span class="mo-symbol"><x-icon name="shopping" size="28"/></span><div><strong data-i18n="shop_empty_title">Katalog segera hadir.</strong><p data-i18n="shop_empty_body">Admin belum menerbitkan paket. Hubungi admin untuk informasi pembelian.</p></div></div>@endforelse</div>
<div class="mo-catalog-pagination"><x-pagination :paginator="$products"/></div><section class="panel member-orders mo-history"><div class="panel-heading"><div><h2 data-i18n="shop_history_title">Riwayat pesanan Anda</h2><p data-i18n="shop_history_help">Status pembayaran dan key hasil pembelian selalu tercatat.</p></div><span class="subtle-chip">{{ $orders->total() }} pesanan</span></div>
<x-list-filters scope="member-orders"/>@forelse($orders as $order)<article class="member-order mo-order"><div class="member-order-top"><div><button type="button" class="record-link" data-record-url="{{ route('member.records.show',['order',$order->id]) }}">{{ $order->number }} <x-icon name="arrow" size="13"/></button><small>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</small></div><span class="badge {{ $order->status==='paid'?'active':($order->status==='pending'?'unbound':'revoked') }}">{{ ['pending'=>'Menunggu pembayaran','paid'=>'Lunas','cancelled'=>'Dibatalkan'][$order->status] }}</span></div><div class="member-order-detail"><span>{{ $order->product_name }} · {{ $order->is_lifetime ? 'Lifetime' : \App\Support\LicenseDuration::label($order->duration_seconds ?? $order->days * 86400) }}</span><strong>{{ \App\Support\Money::format($order->amount, $order->currency ?? 'IDR') }}</strong></div>
@if($order->status==='paid' && $order->issuedLicense)<div class="order-key"><code>{{ $order->issuedLicense->key_value }}</code><button type="button" class="btn secondary compact" data-copy="{{ $order->issuedLicense->key_value }}"><x-icon name="copy" size="14"/> Salin key baru</button></div><p class="field-help">Login dengan key baru untuk mengakses library pembelian ini. Durasi belum dimulai sebelum aktivasi injector.</p>@elseif($order->status==='pending')<div class="mo-order-actions"><a class="btn primary compact" href="{{ route('checkout.receipt',$order) }}">{{ $order->gateway_status ? 'Lihat pembayaran' : 'Lanjut ke pembayaran' }} <x-icon name="arrow" size="14"/></a><form class="order-cancel" method="post" action="{{ route('member.orders.cancel',$order) }}" data-confirm-title="Batalkan pesanan Anda?" data-confirm-action="Ya, batalkan pesanan" data-confirm-tone="danger" data-confirm="Pesanan {{ $order->number }} yang belum lunas akan dibatalkan." data-confirm-order="{{ $order->number }}" data-i18n-confirm-title="dlg_cancel_title" data-i18n-confirm-action="dlg_cancel_action" data-i18n-confirm="dlg_cancel_msg">@csrf<button class="btn secondary compact">Batalkan pesanan</button></form></div><div class="mo-order-support">@if($renewalUrl)<a class="text-link" href="{{ $renewalUrl }}" target="_blank" rel="noopener">Hubungi admin via WhatsApp <x-icon name="arrow" size="14"/></a>@else<p class="field-help">Menunggu instruksi pembayaran admin. Nomor WhatsApp belum dikonfigurasi.</p>@endif</div> @endif</article>@empty<div class="empty-state mo-empty"><span class="mo-symbol"><x-icon name="receipt" size="28"/></span><div><strong data-i18n="shop_empty_orders">Belum ada pesanan.</strong><p data-i18n="shop_empty_orders_body">Paket yang dipesan akan muncul di sini.</p></div></div>@endforelse
<div class="table-footer"><x-pagination :paginator="$orders"/></div></section></div><style>
.member-with-sidebar .mo-studio{--panel:#19232d;--soft:#212d38;--field:#141c25;--line:#34414b;--text:#f2f0e9;--muted:#a7b0b5;--accent:#dda64b;--accent-2:#eec077;--accent-ink:#201710;--accent-bg:#2b2417;--success:#8ed0a8;--success-bg:#1c3127;--mint:var(--success);--mint-bg:var(--success-bg);--amber:var(--accent);--amber-bg:var(--accent-bg);--red:#e58a96;--red-bg:#3a2227;--info:#9db8cf;--info-bg:#1d2a36;--accent-purple:var(--info);display:grid;gap:18px;min-width:0}
.member-with-sidebar .mo-studio .mo-hero{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin:0;padding:clamp(22px,3vw,36px);min-height:180px;background:linear-gradient(120deg,rgba(116,227,184,.06),transparent 55%),var(--panel);border:1px solid var(--line);border-radius:22px;color:var(--text)}
.mo-hero:after{content:"";position:absolute;right:-80px;top:-140px;width:320px;height:320px;border:1px solid rgba(116,227,184,.14);border-radius:50%;box-shadow:0 0 0 30px rgba(116,227,184,.04);z-index:-1;pointer-events:none}
.member-with-sidebar .mo-studio .mo-hero h1{color:var(--text);font-size:clamp(28px,4vw,46px);font-weight:750;letter-spacing:-.045em;margin:10px 0;line-height:1.15}
.member-with-sidebar .mo-studio .mo-hero p{color:var(--muted);font-size:14px;line-height:1.65;margin:0}
.member-with-sidebar .mo-studio .eyebrow,.mo-section-title>span{color:var(--mint);font-size:10px;letter-spacing:1.2px;font-weight:700}
.member-with-sidebar .mo-studio .subtle-chip{background:var(--soft);color:var(--muted);border:1px solid var(--line);border-radius:8px;padding:7px 10px}
.member-with-sidebar .mo-studio .mo-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0;padding:0;border:0}
.member-with-sidebar .mo-studio .mo-steps>span{display:flex;align-items:center;gap:10px;padding:14px;background:var(--panel);border:1px solid var(--line);border-radius:12px;color:var(--text);font-size:12px}
.mo-steps b{background:var(--soft);color:var(--mint);border:1px solid var(--line);padding:6px;border-radius:8px;flex:none}
.mo-section-title{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:14px 18px;color:var(--text)}
.mo-section-title h2{font-size:23px;color:var(--text);margin:5px 0 0;letter-spacing:-.03em}
.member-with-sidebar .mo-studio .mo-products{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:16px;width:100%;max-width:none;margin:0;padding:0}
.member-with-sidebar .mo-studio .mo-products:has(>.mo-empty){grid-template-columns:minmax(0,1fr)}
.member-with-sidebar .mo-studio .game-card,.member-with-sidebar .mo-studio .mo-history{background:var(--panel);color:var(--text);border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:0 7px 20px rgba(4,8,14,.25)}
.member-with-sidebar .mo-studio .game-card{transition:transform .2s,border-color .2s}
.member-with-sidebar .mo-studio .game-card:hover{transform:translateY(-3px);border-color:var(--mint)}
.member-with-sidebar .mo-studio .game-card-body{padding:18px;gap:10px}
.member-with-sidebar .mo-studio :is(.game-card,.mo-history) :is(h2,h3,strong){color:var(--text)}
.member-with-sidebar .mo-studio :is(.game-card-description,.field-help,.member-order-top small,.panel-heading p){color:var(--muted)}
.member-with-sidebar .mo-studio .product-access>span,.member-with-sidebar .mo-studio .order-key{background:var(--soft);border:1px solid var(--line);border-radius:8px;color:var(--text);padding:8px}
.member-with-sidebar .mo-studio .order-key code{color:var(--mint);overflow-wrap:anywhere;white-space:normal}
.member-with-sidebar .mo-studio .btn.primary{background:var(--accent);border-color:transparent;color:var(--accent-ink);font-weight:700}
.member-with-sidebar .mo-studio .btn.secondary{background:var(--soft);border-color:var(--line);color:var(--text)}
.member-with-sidebar .mo-studio .mo-history{padding:0;margin:0}
.member-with-sidebar .mo-studio .mo-history .panel-heading{padding:20px;background:var(--soft);border-bottom:1px solid var(--line);margin:0}
.member-with-sidebar .mo-studio .mo-history .list-filters{padding:14px;margin:12px 16px;background:var(--soft);border:1px solid var(--line);border-radius:12px}
.member-with-sidebar .mo-studio .mo-history :is(input,select,.select-trigger){background:var(--field);border-color:var(--line);color:var(--text)}
.member-with-sidebar .mo-studio .mo-history label{color:var(--muted)}
.member-with-sidebar .mo-studio .mo-order{margin:12px 16px;padding:16px;border:1px solid var(--line);border-radius:13px;background:var(--soft);color:var(--text)}
.member-with-sidebar .mo-studio .member-order-top{gap:10px;flex-wrap:wrap}
.member-with-sidebar .mo-studio .member-order-detail{margin:12px 0;padding:12px;background:var(--panel);border:1px solid var(--line);border-radius:9px;color:var(--text)}
.member-with-sidebar .mo-studio :is(.record-link,.text-link){color:var(--mint)}
.member-with-sidebar .mo-studio .mo-order .badge.active{background:#26433b;color:#b6efd6;border-color:#527f71}
.member-with-sidebar .mo-studio .mo-order .badge.unbound{background:#4a382b;color:#ffdbac;border-color:#8c704f}
.member-with-sidebar .mo-studio .mo-order .badge.revoked{background:#50303a;color:#ffd3dc;border-color:#a16b7b}
.member-with-sidebar .mo-studio .mo-empty{display:flex;align-items:center;gap:16px;text-align:left;min-height:120px;width:100%;max-width:none;margin:0;padding:22px;background:var(--panel);border:1px solid var(--line);border-radius:14px;color:var(--text)}
.mo-symbol{width:54px;height:54px;display:grid;place-items:center;border:1px solid var(--line);border-radius:12px;background:var(--soft);color:var(--mint);flex:none}
.member-with-sidebar .mo-studio .mo-empty strong{display:block;color:var(--text);font-size:17px;margin-bottom:5px}
.member-with-sidebar .mo-studio .mo-empty p{color:var(--muted);margin:0;line-height:1.6}
.member-with-sidebar .mo-studio .mo-history .mo-empty{width:auto;margin:16px}
.member-with-sidebar .mo-studio .mo-history .table-footer{padding:14px 18px;border-top:1px solid var(--line);color:var(--muted)}
.mo-studio>.mo-hero,.mo-studio>.mo-steps,.mo-studio>.mo-history{animation:mo-enter .5s ease both}
@keyframes mo-enter{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:700px){.member-with-sidebar .mo-studio .mo-steps{grid-template-columns:1fr}.member-with-sidebar .mo-studio .mo-order{margin:10px;padding:12px}.member-with-sidebar .mo-studio .mo-history .list-filters{margin:10px}.member-with-sidebar .mo-studio .mo-empty{padding:16px;gap:12px}.member-with-sidebar .mo-studio .member-order-detail{flex-wrap:wrap;gap:8px}}
@media(prefers-reduced-motion:reduce){.mo-studio>*{animation:none!important}.member-with-sidebar .mo-studio .game-card:hover{transform:none}}

.member-with-sidebar .mo-studio .mo-history .panel-heading{padding:17px 20px}
.member-with-sidebar .mo-studio .mo-history .list-filters{margin:12px 16px;padding:12px}
.member-with-sidebar .mo-studio .mo-order{display:flex;flex-direction:column;gap:10px;margin:12px 16px;padding:16px}
.member-with-sidebar .mo-studio .member-order-top{display:flex;justify-content:space-between;align-items:center;margin:0}
.member-with-sidebar .mo-studio .member-order-detail{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0;padding:12px}
.mo-order-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0}
.member-with-sidebar .mo-studio .mo-order-actions .order-cancel{display:inline-flex;margin:0;padding:0}
.member-with-sidebar .mo-studio .mo-order-actions .btn{min-height:38px;margin:0;padding:9px 13px;display:inline-flex;align-items:center;justify-content:center;gap:7px}
.member-with-sidebar .mo-studio .mo-order-actions .order-cancel .btn{background:transparent;color:var(--red);border:1px solid color-mix(in srgb,var(--red) 45%,var(--line))}
.member-with-sidebar .mo-studio .mo-order-actions .order-cancel .btn:hover{background:var(--red-bg)}
.mo-order-support{display:flex;align-items:center;gap:8px;padding-top:10px;border-top:1px solid var(--line)}
.member-with-sidebar .mo-studio .mo-order-support .field-help{margin:0;font-size:11px;line-height:1.6}
.member-with-sidebar .mo-studio .mo-history .table-footer{padding:10px 18px}
.mo-catalog-pagination{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:8px 16px;color:var(--muted)}
.mo-catalog-pagination:empty{display:none}
.member-with-sidebar .mo-studio .mo-catalog-pagination :is(span,a),.member-with-sidebar .mo-studio .table-footer :is(span,a){color:var(--muted)}
@media(max-width:480px){.member-with-sidebar .mo-studio .mo-order-actions{display:grid;grid-template-columns:1fr}.member-with-sidebar .mo-studio .mo-order-actions .order-cancel,.member-with-sidebar .mo-studio .mo-order-actions .btn{width:100%}.member-with-sidebar .mo-studio .mo-order{padding:12px;margin:10px}}
</style></x-member-layout>
