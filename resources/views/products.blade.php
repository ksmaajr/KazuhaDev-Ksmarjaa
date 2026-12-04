<x-layout title="Paket Lisensi">
<div class="package-studio" data-no-ui-icon>
<header class="pk-hero"><div><div class="pk-kicker"><x-icon name="package" size="15"/> CATALOG / LICENSE PACKAGES</div><h1>Paket lisensi<span>.</span></h1><p>Kelola harga, durasi dan akses game dalam katalog member.</p><button type="button" class="btn primary" data-open-dialog="create-product"><x-icon name="plus" size="17"/> Tambah paket</button></div><div class="pk-overview"><div><span class="pk-symbol"><x-icon name="package"/></span><small>Hasil katalog</small><strong>{{ $products->total() }}</strong></div><div><span class="pk-symbol"><x-icon name="eye"/></span><small>Aktif di halaman ini</small><strong>{{ $products->getCollection()->where('is_active',true)->count() }}</strong></div><div><span class="pk-symbol"><x-icon name="gamepad"/></span><small>Game tersedia</small><strong>{{ $games->count() }}</strong></div></div></header>
<div class="pk-filter"><div class="pk-section-heading"><span class="pk-symbol"><x-icon name="filter" size="17"/></span><div><h2>Temukan paket</h2><p>Filter katalog sesuai kebutuhan.</p></div></div><x-list-filters scope="products" :games="$games"/></div>
<section class="catalog-admin" aria-label="Daftar paket lisensi">
    <div class="catalog-admin-heading"><div><span class="pk-kicker">02 / MEMBER CATALOG</span><h2>Direktori paket</h2><p>Harga dan akses disalin saat pembelian; perubahan paket tidak mengubah pesanan lama.</p></div><span class="subtle-chip">{{ $products->total() }} paket</span></div>
    <div class="product-admin-grid catalog-package-grid">
    @forelse($products as $product)
        @php
            $packageGames = $games->whereIn('id', $product->game_ids ?? []);
            $packageArtwork = $packageGames->filter(fn($game) => $game->artworkUrl('banner'))->take(3)->values();
            $cardCss = \App\Support\ProductAppearance::css($product->accent_color);
            $hasDisc = $product->isDiscountActive();
        @endphp
        <article class="panel product-admin-card catalog-package {{ $product->is_active ? '' : 'catalog-package-hidden' }}" style="--pkg-accent:{{ $cardCss['accent'] }}">
            <div class="catalog-package-art" aria-hidden="true">
                @if($packageArtwork->isNotEmpty())<img class="catalog-art-center" src="{{ $packageArtwork->first()->artworkUrl('banner') }}" alt="" loading="lazy">@else<span class="pk-art-fallback"><x-icon name="package" size="54"/></span>@endif
            </div>
            <div class="catalog-package-body">
                <div class="catalog-package-topline"><span class="catalog-visibility {{ $product->is_active ? 'is-visible' : '' }}"><i aria-hidden="true"></i>{{ $product->is_active?'Tampil di katalog':'Disembunyikan' }}</span><span class="catalog-package-id">PAKET #{{ $product->id }}</span></div>
                <h3><button class="record-link" type="button" data-record-url="{{ route('records.show',['product',$product->id]) }}">{{ $product->name }} <x-icon name="arrow" size="16"/></button></h3>
                <div class="catalog-description desc-rendered">{!! \App\Support\DescriptionRenderer::toHtml($product->description, $product->description_format ?? 'plain') ?: 'Paket akses game dengan masa berlaku sejak aktivasi pertama.' !!}</div>
                <div class="catalog-package-facts"><div><span><x-icon name="wallet" size="14"/> HARGA PAKET</span><strong class="catalog-price">@if($hasDisc)<small class="catalog-price-old">Rp {{ number_format($product->price,0,',','.') }}</small><em class="catalog-badge">-{{ $product->discount_percent }}%</em>@select<small>Rp</small>@endif {{ number_format($hasDisc ? (int)round($product->price * (100 - $product->discount_percent) / 100) : $product->price,0,',','.') }}</strong>@if($product->price_usd)<small class="catalog-usd">USD ${{ number_format($product->price_usd / 100, 2, '.', ',') }} <span class="muted">(belum dapat dibayar)</span></small>@endif</div><div><span><x-icon name="clock" size="14"/> DURASI AKSES</span><strong class="catalog-duration"> {{ $product->is_lifetime ? 'Lifetime' : \App\Support\LicenseDuration::label($product->duration_seconds ?? $product->days * 86400) }}</strong><small>Sejak aktivasi pertama</small></div></div>
                <div class="catalog-package-games"><span class="catalog-fact-label"><x-icon name="gamepad" size="14"/> AKSES GAME <small>({{ $packageGames->count() }})</small></span><div class="catalog-game-list">@forelse($packageGames as $game)<span class="catalog-game"><x-icon name="gamepad" size="13"/> {{ $game->name }}</span>@empty<span class="order-secondary">Game tidak tersedia</span>@endforelse</div></div>
            </div>
            <footer class="catalog-package-footer"><button type="button" class="btn secondary compact" data-record-url="{{ route('records.show',['product',$product->id]) }}"><x-icon name="eye" size="14"/> Detail</button><div class="catalog-package-actions"><button type="button" class="btn primary compact" data-open-dialog="edit-product-{{ $product->id }}"><x-icon name="edit" size="14"/> Edit</button><form method="post" action="{{ route('products.toggle',$product) }}">@csrf<button class="btn secondary compact"><x-icon name="eye" size="14"/> {{ $product->is_active?'Sembunyikan':'Tampilkan' }}</button></form></div></footer>
        </article>
    @empty
        <div class="panel catalog-admin-empty"><x-icon name="shopping" size="30"/><h3>Belum ada paket lisensi</h3><p>Tambahkan paket untuk mengatur harga, durasi, dan akses game.</p><button type="button" class="btn primary compact" data-open-dialog="create-product"><x-icon name="plus" size="14"/> Tambah paket</button></div>
    @endforelse
    </div>
    <x-pagination :paginator="$products"/>
</section>
</div>
@foreach(collect([null])->concat($products->getCollection()) as $editing)
@php $suffix = $editing ? '-'.$editing->id : ''; @endphp
<dialog id="{{ $editing ? 'edit-product-'.$editing->id : 'create-product' }}" class="modal lk-create pk-editor" aria-labelledby="pk-title{{ $suffix }}" data-no-ui-icon>
<form method="post" action="{{ $editing ? route('products.update',$editing) : route('products.store') }}" data-pk-editor>
@csrf
@if($editing) @method('PUT') @endif
<header class="lk-modal-header"><span class="lk-modal-symbol"><x-icon name="{{ $editing ? 'edit' : 'package' }}" size="23"/></span><div><div class="lk-kicker">CATALOG / {{ $editing ? 'EDIT PACKAGE' : 'NEW PACKAGE' }}</div><h2 id="pk-title{{ $suffix }}">{{ $editing ? 'Edit paket lisensi' : 'Tambah paket lisensi' }}</h2><p>Konfigurasi produk yang tersedia untuk member.</p></div><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></header>
<div class="lk-modal-content">
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="package" size="16"/></span><div><h3>Informasi</h3><p>Nama paket dan akses game.</p></div></div>
<label for="pk-name{{ $suffix }}">Nama paket</label><input id="pk-name{{ $suffix }}" name="name" value="{{ $editing?->name }}" maxlength="100" placeholder="Contoh: Premium 7 Hari" required>
@if($editing)<x-game-picker :games="$games" :selected="$editing->game_ids" :id="'edit-product-games-'.$editing->id"/>@else<x-game-picker :games="$games" id="product-games"/>@endif
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="wallet" size="16"/></span><div><h3>Harga & Promo</h3><p>Harga normal, dan diskon produk opsional. Harga normal harus harga asli tersimpan, bukan dinaikkan demi harga coret.</p></div></div>
<div class="pk-price-grid">
<div><label for="pk-price{{ $suffix }}">Harga normal (IDR)</label><input id="pk-price{{ $suffix }}" name="price" type="number" min="1" max="100000000000" step="1" value="{{ $editing?->price }}" placeholder="50000" required><small class="field-help">Rupiah, tanpa desimal.</small></div>
<div><label for="pk-price-usd{{ $suffix }}">Harga normal USD <span class="muted">(opsional)</span></label><input id="pk-price-usd{{ $suffix }}" name="price_usd" type="number" min="1" max="1000000000" step="1" value="{{ $editing?->price_usd }}" placeholder="1000"><small class="field-help">Dalam cents; kosong = USD tidak tersedia ($0 tidak valid).</small></div>
</div>
<div class="pk-discount-field"><label for="pk-discount{{ $suffix }}">Diskon produk (%) <span class="muted">(opsional)</span></label><input id="pk-discount{{ $suffix }}" name="discount_percent" type="number" min="1" max="99" step="1" value="{{ $editing?->discount_percent }}" placeholder="Kosong = nonaktif"><small class="field-help">Kosong / 0 = nonaktif. Aktif harus >0 dan <100%.</small></div>
<div class="pk-schedule"><div><label for="pk-disc-start{{ $suffix }}">Mulai <span class="muted">(opsional)</span></label><input id="pk-disc-start{{ $suffix }}" name="discount_starts_at" type="datetime-local" value="{{ $editing?->discount_starts_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"></div><div><label for="pk-disc-end{{ $suffix }}">Berakhir <span class="muted">(opsional)</span></label><input id="pk-disc-end{{ $suffix }}" name="discount_ends_at" type="datetime-local" value="{{ $editing?->discount_ends_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"></div></div>
<p class="field-help">Jadwal memakai zona waktu WIB (Asia/Jakarta); tampilan menyesuaikan.</p>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="clock" size="16"/></span><div><h3>Durasi</h3><p>Tentukan masa berlaku paket: terbatas atau Lifetime (permanen). Bonus durasi opsional hanya untuk paket terbatas.</p></div></div>
<div class="pk-duration-type">
<label><input type="radio" name="duration_type" value="limited" data-pk-duration-type="limited" {{ $editing?->is_lifetime ? '' : 'checked' }}> Terbatas</label>
<label><input type="radio" name="duration_type" value="lifetime" data-pk-duration-type="lifetime" {{ $editing?->is_lifetime ? 'checked' : '' }}> Lifetime</label>
</div>
<div class="pk-price-grid" data-pk-limited-fields>
<div><label for="pk-days{{ $suffix }}">Durasi utama (hari)</label><input id="pk-days{{ $suffix }}" name="days" type="number" min="1" max="30" step="1" value="{{ $editing?->days }}" placeholder="7" data-pk-days {{ $editing?->is_lifetime ? 'disabled' : '' }}><small class="field-help">Maks 30 hari.</small></div>
<div><label for="pk-bonus{{ $suffix }}">Bonus durasi (hari) <span class="muted">(opsional)</span></label><input id="pk-bonus{{ $suffix }}" name="bonus_days" type="number" min="1" max="90" step="1" value="{{ $editing?->bonus_days }}" placeholder="Kosong = tanpa bonus" data-pk-bonus {{ $editing?->is_lifetime ? 'disabled' : '' }}><small class="field-help">Ditambahkan sekali ke total masa aktif.</small></div>
</div>
<p class="field-help" data-pk-duration-sample></p>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="receipt" size="16"/></span><div><h3>Deskripsi</h3><p>Format teks terbatas (tebal, miring, daftar, subjudul, pemisah). Konten lama plain text aman.</p></div></div>
<label for="pk-desc-fmt{{ $suffix }}">Format konten</label><select id="pk-desc-fmt{{ $suffix }}" name="description_format" data-description-format><option value="plain"{{ ($editing?->description_format ?? 'plain') === 'plain' ? ' selected' : '' }}>Plaintext (polos)</option><option value="markdown"{{ ($editing?->description_format ?? 'markdown') === 'markdown' ? ' selected' : '' }}>Teks terformat (Markdown terbatas)</option></select>
<div class="md-editor" data-md-editor><textarea name="description" data-md-input rows="5" maxlength="20000" placeholder="Jelaskan manfaat paket…" data-preview-url="{{ route('products.preview') }}">{{ $editing?->description }}</textarea><small class="field-help">Maks 20.000 karakter. HTML mentah, skrip, dan gambar jauh dinonaktifkan.</small></div>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="eye" size="16"/></span><div><h3>Tampilan kartu</h3><p>Aksen warna kartu (ditampilkan member). Hanya nilai yang diizinkan disimpan.</p></div></div>
<div class="pk-accent-row" data-accent-row>
@php $css = \App\Support\ProductAppearance::css($editing?->accent_color); $current = $css['token']; @endphp
<input type="hidden" name="accent_color" value="{{ $current }}" data-accent-color>
@foreach(\App\Support\ProductAppearance::presets() as $token => $hex)
<button type="button" class="pk-swatch {{ $current === $token ? 'is-active' : '' }}" data-accent-swatch="{{ $token }}" style="--swatch:{{ $hex }}" aria-label="Warna {{ $token }}" title="{{ $token }}"></button>
@endforeach
<input type="text" class="pk-accent-custom" data-accent-custom value="{{ str_starts_with((string)$current,'#') ? $current : '' }}" maxlength="7" placeholder="#aabbcc" aria-label="Warna kustom hex">
<button type="button" class="btn secondary compact" data-accent-reset>Reset</button>
</div>
<p class="field-help">Kontras dijaga otomatis; tema gelap ungu dipertahankan.</p>
</section>
<section class="pk-editor-review" aria-live="polite"><div class="pk-review-heading"><span class="pk-symbol"><x-icon name="receipt" size="18"/></span><div><small>PREVIEW KATALOG</small><strong data-pk-name>{{ $editing?->name ?? 'Paket baru' }}</strong></div></div><div class="lk-review"><div><small>Harga normal (IDR)</small><strong data-pk-price>—</strong></div><div><small>Diskon produk</small><strong data-pk-discount>—</strong></div><div><small>Harga akhir (IDR)</small><strong data-pk-final>—</strong></div><div><small>USD (opsional)</small><strong data-pk-usd>—</strong></div><div><small>Durasi</small><strong data-pk-duration>—</strong></div><div><small>Akses</small><strong data-pk-games>—</strong></div></div><p class="field-help">Perubahan paket tidak mengubah pesanan atau lisensi yang telah diterbitkan.</p></section>
</div><footer class="modal-actions lk-modal-footer"><span><x-icon name="shield" size="15"/> Konfigurasi katalog</span><div><button type="button" class="btn secondary" data-close-dialog>Batal</button><button type="submit" class="btn primary"><x-icon name="{{ $editing ? 'check' : 'plus' }}" size="17"/> {{ $editing ? 'Simpan paket' : 'Terbitkan paket' }}</button></div></footer>
</form></dialog>
@endforeach
</x-layout>
