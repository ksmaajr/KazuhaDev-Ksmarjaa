<x-shortlink-admin title="Manage Free Access Packages" description="Manage the packages available on the public Free Access page.">
<div class="package-studio shortlink-package-studio" data-no-ui-icon>
@if(session('success'))<div class="shortlink-message" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="shortlink-message" role="alert">{{ $errors->first() }}</div>@endif
<header class="pk-hero">
<div><div class="pk-kicker"><x-icon name="package" size="15"/> FREE ACCESS / PACKAGE CATALOG</div><h1>Free Access packages<span>.</span></h1><p>Kelola paket gratis, checkpoint, masa sesi, dan tujuan unduhan secara terpisah dari paket lisensi berbayar.</p><button type="button" class="btn primary" data-open-dialog="create-free-package"><x-icon name="plus" size="17"/> Tambah paket</button></div>
<div class="pk-overview">
<div><span class="pk-symbol"><x-icon name="package"/></span><small>Total paket</small><strong>{{ $packages->count() }}</strong></div>
<div><span class="pk-symbol"><x-icon name="eye"/></span><small>Ditampilkan</small><strong>{{ $packages->where('enabled',true)->count() }}</strong></div>
<div><span class="pk-symbol"><x-icon name="eye-off"/></span><small>Disembunyikan</small><strong>{{ $packages->where('enabled',false)->count() }}</strong></div>
</div></header>
<section class="catalog-admin" aria-label="Daftar paket Free Access">
<div class="catalog-admin-heading"><div><span class="pk-kicker">01 / FREE ACCESS CATALOG</span><h2>Direktori paket</h2><p>Setiap paket memiliki konfigurasi Work.ink dan aturan akses sendiri.</p></div><span class="subtle-chip">{{ $packages->count() }} paket</span></div>
<div class="product-admin-grid catalog-package-grid">
@forelse($packages as $package)
<article class="panel product-admin-card catalog-package {{ $package->enabled ? '' : 'catalog-package-hidden' }}">
<div class="catalog-package-art" aria-hidden="true"><span class="pk-art-fallback"><x-icon name="package" size="54"/></span></div>
<div class="catalog-package-body">
<div class="catalog-package-topline"><span class="catalog-visibility {{ $package->enabled ? 'is-visible' : '' }}"><i aria-hidden="true"></i>{{ $package->enabled ? 'Tampil di Free Access' : 'Disembunyikan' }}</span><span class="catalog-package-id">FREE #{{ $package->id }}</span></div>
<h3><span class="record-link">{{ $package->name }}</span></h3>
<p class="catalog-description">Nama penerima: {{ $package->default_name }} · {{ $package->application_name ?: 'Free Access' }}{{ $package->application_version ? ' v'.$package->application_version : '' }}</p>
<div class="catalog-package-facts">
<div><span><x-icon name="ticket" size="14"/> TICKET CHECKPOINTS</span><strong class="catalog-price">{{ $package->ticket_checkpoints }}</strong><small>Verifikasi sebelum key</small></div>
<div><span><x-icon name="download" size="14"/> DOWNLOAD CHECKPOINTS</span><strong class="catalog-price">{{ $package->download_checkpoints }}</strong><small>Verifikasi sebelum unduh</small></div>
</div>
<div class="catalog-package-games">
<span class="catalog-fact-label"><x-icon name="clock" size="14"/> DURASI & MASA BERLAKU</span>
<div class="catalog-game-list"><span class="catalog-game"><x-icon name="timer" size="13"/> Sesi {{ $package->session_minutes >= 60 ? intdiv($package->session_minutes,60).' jam '.($package->session_minutes%60 ? ($package->session_minutes%60).' menit' : '') : $package->session_minutes.' menit' }}</span><span class="catalog-game"><x-icon name="key-round" size="13"/> Key {{ $package->ticket_minutes >= 60 ? intdiv($package->ticket_minutes,60).' jam '.($package->ticket_minutes%60 ? ($package->ticket_minutes%60).' menit' : '') : $package->ticket_minutes.' menit' }}</span></div>
</div>
<div class="catalog-package-games"><span class="catalog-fact-label"><x-icon name="link" size="14"/> PROVIDER LINK</span><div class="catalog-game-list"><a class="catalog-game" href="{{ $package->provider_link_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="external-link" size="13"/> Buka Work.ink</a><span class="catalog-game">ID: {{ $package->provider_link_id }}</span></div></div>
</div>
<footer class="catalog-package-footer">
<button type="button" class="btn secondary compact" data-open-dialog="edit-free-package-{{ $package->id }}"><x-icon name="edit" size="14"/> Edit</button>
<form method="post" action="{{ route('shortlink.packages.toggle',$package) }}">@csrf<button class="btn secondary compact" type="submit"><x-icon name="{{ $package->enabled ? 'eye-off' : 'eye' }}" size="14"/> {{ $package->enabled ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
<form method="post" action="{{ route('shortlink.packages.destroy',$package) }}" onsubmit="return confirm('Hapus paket ini? Sesi aktif dan key yang sudah diterbitkan tetap dipertahankan.')">@csrf @method('DELETE')<button class="btn danger compact" type="submit"><x-icon name="trash" size="14"/> Hapus</button></form>
</footer>
</article>
@empty
<div class="panel catalog-admin-empty"><x-icon name="package" size="30"/><h3>Belum ada paket Free Access</h3><p>Buat paket pertama untuk ditampilkan di halaman publik.</p><button type="button" class="btn primary compact" data-open-dialog="create-free-package"><x-icon name="plus" size="14"/> Tambah paket</button></div>
@endforelse
</div>
</section>
</div>
<dialog id="create-free-package" class="modal lk-create pk-editor" aria-labelledby="free-pk-create-title" data-no-ui-icon>
<form method="post" action="{{ route('shortlink.packages.store') }}">
@csrf
<header class="lk-modal-header"><span class="lk-modal-symbol"><x-icon name="package" size="23"/></span><div><div class="lk-kicker">FREE ACCESS / NEW PACKAGE</div><h2 id="free-pk-create-title">Tambah paket Free Access</h2><p>Buat paket gratis dengan aturan akses tersendiri.</p></div><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></header>
<div class="lk-modal-content">
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="package" size="16"/></span><div><h3>Identitas paket</h3><p>Nama paket dan identitas penerima.</p></div></div>
<label>Nama paket</label><input name="name" maxlength="100" placeholder="Contoh: Free 3 Days" required>
<label>Nama penerima default</label><input name="default_name" maxlength="100" value="Free User" required>
<label>Nama aplikasi</label><input name="application_name" maxlength="100" placeholder="Nama aplikasi (opsional)">
<label>Versi aplikasi</label><input name="application_version" maxlength="60" placeholder="Contoh: 1.0.0">
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="shield-check" size="16"/></span><div><h3>Verifikasi & durasi</h3><p>Atur jumlah checkpoint dan masa akses.</p></div></div>
<div class="lk-fields"><div><label>Ticket checkpoints</label><input type="number" name="ticket_checkpoints" min="1" max="20" value="1" required></div><div><label>Download checkpoints</label><input type="number" name="download_checkpoints" min="0" max="20" value="0" required></div><div><label>Durasi sesi (menit)</label><input type="number" name="session_minutes" min="5" max="10080" value="1440" required></div><div><label>Masa berlaku key (menit)</label><input type="number" name="ticket_minutes" min="5" max="10080" value="1440" required></div></div>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="download" size="16"/></span><div><h3>Unduhan & integrasi</h3><p>Tujuan download, label tombol, dan checkpoint Discord.</p></div></div>
<label>Download URL</label><input type="url" name="download_url" placeholder="https://..." required>
<label>Label tombol download</label><input name="download_button" maxlength="40" value="Download" required>
<label>Discord invite <span class="muted">(opsional)</span></label><input type="url" name="discord_invite_url" placeholder="https://discord.gg/...">
<p class="field-help">Work.ink link akan dibuat otomatis menggunakan API key yang tersimpan di Provider Settings.</p>
</section>
</div>
<footer class="modal-actions lk-modal-footer"><span><x-icon name="shield" size="15"/> Free Access configuration</span><div><button type="button" class="btn secondary" data-close-dialog>Batal</button><button type="submit" class="btn primary"><x-icon name="plus" size="17"/> Buat paket</button></div></footer>
</form></dialog>
@foreach($packages as $package)
<dialog id="edit-free-package-{{ $package->id }}" class="modal lk-create pk-editor" aria-labelledby="free-pk-edit-title-{{ $package->id }}" data-no-ui-icon>
<form method="post" action="{{ route('shortlink.packages.update',$package) }}">@csrf @method('PUT')
<header class="lk-modal-header"><span class="lk-modal-symbol"><x-icon name="edit" size="23"/></span><div><div class="lk-kicker">FREE ACCESS / EDIT PACKAGE</div><h2 id="free-pk-edit-title-{{ $package->id }}">Edit {{ $package->name }}</h2><p>Perubahan hanya berlaku untuk sesi Free Access baru.</p></div><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></header>
<div class="lk-modal-content">
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="package" size="16"/></span><div><h3>Identitas paket</h3><p>Nama paket dan identitas penerima.</p></div></div>
<label>Nama paket</label><input name="name" maxlength="100" value="{{ $package->name }}" required>
<label>Nama penerima default</label><input name="default_name" maxlength="100" value="{{ $package->default_name }}" required>
<label>Nama aplikasi</label><input name="application_name" maxlength="100" value="{{ $package->application_name }}">
<label>Versi aplikasi</label><input name="application_version" maxlength="60" value="{{ $package->application_version }}">
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="shield-check" size="16"/></span><div><h3>Verifikasi & durasi</h3><p>Atur jumlah checkpoint dan masa akses.</p></div></div>
<div class="lk-fields"><div><label>Ticket checkpoints</label><input type="number" name="ticket_checkpoints" min="1" max="20" value="{{ $package->ticket_checkpoints }}" required></div><div><label>Download checkpoints</label><input type="number" name="download_checkpoints" min="0" max="20" value="{{ $package->download_checkpoints }}" required></div><div><label>Durasi sesi (menit)</label><input type="number" name="session_minutes" min="5" max="10080" value="{{ $package->session_minutes }}" required></div><div><label>Masa berlaku key (menit)</label><input type="number" name="ticket_minutes" min="5" max="10080" value="{{ $package->ticket_minutes }}" required></div></div>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="download" size="16"/></span><div><h3>Unduhan & integrasi</h3><p>Tujuan download dan checkpoint Discord.</p></div></div>
<label>Download URL</label><input type="url" name="download_url" value="{{ $package->download_url }}" required>
<label>Label tombol download</label><input name="download_button" maxlength="40" value="{{ $package->download_button }}" required>
<label>Discord invite <span class="muted">(opsional)</span></label><input type="url" name="discord_invite_url" value="{{ $package->discord_invite_url }}">
<p class="field-help">Work.ink link ID tetap: {{ $package->provider_link_id }}. Link provider tidak dibuat ulang saat paket diedit.</p>
</section>
</div>
<footer class="modal-actions lk-modal-footer"><span><x-icon name="shield" size="15"/> Free Access configuration</span><div><button type="button" class="btn secondary" data-close-dialog>Batal</button><button type="submit" class="btn primary"><x-icon name="check" size="17"/> Simpan perubahan</button></div></footer>
</form></dialog>
@endforeach
</x-shortlink-admin>