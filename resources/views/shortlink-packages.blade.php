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
<div class="catalog-admin-heading"><div><span class="pk-kicker">01 / FREE ACCESS CATALOG</span><h2>Direktori paket</h2><p>Setiap paket memiliki aturan checkpoint dan masa akses sendiri. Link Work.ink, Discord, dan download dikelola terpusat di Settings.</p></div><span class="subtle-chip">{{ $packages->count() }} paket</span></div>
<div class="product-admin-grid catalog-package-grid">
@forelse($packages as $package)
<article class="panel product-admin-card catalog-package {{ $package->enabled ? '' : 'catalog-package-hidden' }}">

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
<div class="catalog-package-games"><span class="catalog-fact-label"><x-icon name="link" size="14"/> WORK.INK VERIFICATION</span><div class="catalog-game-list"><a class="catalog-game" href="{{ $package->provider_link_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="external-link" size="13"/> Buka Work.ink</a><span class="catalog-game">ID: {{ $package->provider_link_id }}</span></div></div>
</div>
<footer class="catalog-package-footer">
<button type="button" class="btn secondary compact" data-open-dialog="edit-free-package-{{ $package->id }}"><x-icon name="edit" size="14"/> Edit</button>
<form method="post" action="{{ route('shortlink.packages.toggle',$package) }}" data-native-submit>@csrf<button class="btn secondary compact" type="submit"><x-icon name="{{ $package->enabled ? 'eye-off' : 'eye' }}" size="14"/> {{ $package->enabled ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
<form class="catalog-delete-form" method="post" action="{{ route('shortlink.packages.destroy',$package) }}" data-native-submit data-confirm-title="Hapus paket Free Access?" data-confirm-action="Ya, hapus paket" data-confirm-tone="danger" data-confirm-icon="trash" data-confirm-hint="Tindakan ini tidak dapat dibatalkan." data-confirm="Hapus paket {{ $package->name }}? Paket akan dihapus dari katalog. Sesi aktif dan key yang sudah diterbitkan tetap dipertahankan.">@csrf @method('DELETE')<button class="btn danger compact catalog-delete-button" type="submit"><x-icon name="trash" size="14"/> Hapus</button></form>
</footer>
</article>
@empty
<div class="panel catalog-admin-empty"><x-icon name="package" size="30"/><h3>Belum ada paket Free Access</h3><p>Buat paket pertama untuk ditampilkan di halaman publik.</p><button type="button" class="btn primary compact" data-open-dialog="create-free-package"><x-icon name="plus" size="14"/> Tambah paket</button></div>
@endforelse
</div>
</section>
</div>
<dialog id="create-free-package" class="modal lk-create pk-editor" aria-labelledby="free-pk-create-title" data-no-ui-icon>
<form method="post" action="{{ route('shortlink.packages.store') }}" data-native-submit>
@csrf
<header class="lk-modal-header"><span class="lk-modal-symbol"><x-icon name="package" size="23"/></span><div><div class="lk-kicker">FREE ACCESS / NEW PACKAGE</div><h2 id="free-pk-create-title">Tambah paket Free Access</h2><p>Buat paket gratis dengan aturan akses tersendiri.</p></div><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></header>
<div class="lk-modal-content">
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="package" size="16"/></span><div><h3>Identitas paket</h3><p>Nama paket dan identitas penerima.</p></div></div>
<label>Nama paket</label><input name="name" maxlength="100" placeholder="Contoh: Free 3 Days" required>
<label>Nama penerima default</label><input name="default_name" maxlength="100" value="Free User" required>
<label>Nama aplikasi</label><input name="application_name" maxlength="100" placeholder="Nama aplikasi (opsional)">
<label>Versi aplikasi</label><input name="application_version" maxlength="60" placeholder="Contoh: 1.0.0">
<x-game-picker :games="$games" id="create-free-package-games"/>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="shield-check" size="16"/></span><div><h3>Verifikasi & durasi</h3><p>Atur jumlah checkpoint dan masa akses.</p></div></div>
<div class="lk-fields checkpoint-slider-fields">
<div class="checkpoint-slider-field"><label for="create-ticket-checkpoints">Ticket checkpoints <output for="create-ticket-checkpoints">1</output></label><input id="create-ticket-checkpoints" type="range" name="ticket_checkpoints" min="1" max="20" step="1" value="1" data-checkpoint-slider required><small>Verifikasi sebelum key diterbitkan</small></div>
<div class="checkpoint-slider-field"><label for="create-download-checkpoints">Download checkpoints <output for="create-download-checkpoints">0</output></label><input id="create-download-checkpoints" type="range" name="download_checkpoints" min="0" max="20" step="1" value="0" data-checkpoint-slider required><small>Verifikasi sebelum file diunduh</small></div>
</div>
<div class="duration-picker-stack">
<x-duration-picker id="create-session-duration" name="session_duration" label="Durasi sesi Work.ink" :seconds="86400" :restore="true" :min-minutes="5" :max-hours="168" :days="[1,3,7]"/>
<x-duration-picker id="create-ticket-duration" name="ticket_duration" label="Masa berlaku key Free Access" :seconds="86400" :restore="true" :min-minutes="5" :max-hours="168" :days="[1,3,7]"/>
</div>
</section>

</div>
<footer class="modal-actions lk-modal-footer"><span><x-icon name="shield" size="15"/> Free Access configuration</span><div><button type="button" class="btn secondary" data-close-dialog>Batal</button><button type="submit" class="btn primary"><x-icon name="plus" size="17"/> Buat paket</button></div></footer>
</form></dialog>
@foreach($packages as $package)
<dialog id="edit-free-package-{{ $package->id }}" class="modal lk-create pk-editor" aria-labelledby="free-pk-edit-title-{{ $package->id }}" data-no-ui-icon>
<form method="post" action="{{ route('shortlink.packages.update',$package) }}" data-native-submit>@csrf @method('PUT')
<header class="lk-modal-header"><span class="lk-modal-symbol"><x-icon name="edit" size="23"/></span><div><div class="lk-kicker">FREE ACCESS / EDIT PACKAGE</div><h2 id="free-pk-edit-title-{{ $package->id }}">Edit {{ $package->name }}</h2><p>Perubahan hanya berlaku untuk sesi Free Access baru.</p></div><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></header>
<div class="lk-modal-content">
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="package" size="16"/></span><div><h3>Identitas paket</h3><p>Nama paket dan identitas penerima.</p></div></div>
<label>Nama paket</label><input name="name" maxlength="100" value="{{ $package->name }}" required>
<label>Nama penerima default</label><input name="default_name" maxlength="100" value="{{ $package->default_name }}" required>
<label>Nama aplikasi</label><input name="application_name" maxlength="100" value="{{ $package->application_name }}">
<label>Versi aplikasi</label><input name="application_version" maxlength="60" value="{{ $package->application_version }}">
<x-game-picker :games="$games" :selected="(array) ($package->game_ids ?? [])" :id="'edit-free-package-games-'.$package->id"/>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="shield-check" size="16"/></span><div><h3>Verifikasi & durasi</h3><p>Atur jumlah checkpoint dan masa akses.</p></div></div>
<div class="lk-fields checkpoint-slider-fields">
<div class="checkpoint-slider-field"><label for="edit-ticket-checkpoints-{{ $package->id }}">Ticket checkpoints <output for="edit-ticket-checkpoints-{{ $package->id }}">{{ $package->ticket_checkpoints }}</output></label><input id="edit-ticket-checkpoints-{{ $package->id }}" type="range" name="ticket_checkpoints" min="1" max="20" step="1" value="{{ $package->ticket_checkpoints }}" data-checkpoint-slider required><small>Verifikasi sebelum key diterbitkan</small></div>
<div class="checkpoint-slider-field"><label for="edit-download-checkpoints-{{ $package->id }}">Download checkpoints <output for="edit-download-checkpoints-{{ $package->id }}">{{ $package->download_checkpoints }}</output></label><input id="edit-download-checkpoints-{{ $package->id }}" type="range" name="download_checkpoints" min="0" max="20" step="1" value="{{ $package->download_checkpoints }}" data-checkpoint-slider required><small>Verifikasi sebelum file diunduh</small></div>
</div>
<div class="duration-picker-stack">
<x-duration-picker :id="'edit-session-duration-'.$package->id" name="session_duration" label="Durasi sesi Work.ink" :seconds="$package->session_minutes * 60" :restore="true" :min-minutes="5" :max-hours="168" :days="[1,3,7]"/>
<x-duration-picker :id="'edit-ticket-duration-'.$package->id" name="ticket_duration" label="Masa berlaku key Free Access" :seconds="$package->ticket_minutes * 60" :restore="true" :min-minutes="5" :max-hours="168" :days="[1,3,7]"/>
</div>
</section>

</div>
<footer class="modal-actions lk-modal-footer"><span><x-icon name="shield" size="15"/> Free Access configuration</span><div><button type="button" class="btn secondary" data-close-dialog>Batal</button><button type="submit" class="btn primary"><x-icon name="check" size="17"/> Simpan perubahan</button></div></footer>
</form></dialog>
@endforeach
<style>
.checkpoint-slider-fields{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.checkpoint-slider-field{display:grid;gap:8px;align-content:start;min-width:0;padding:14px;border:1px solid var(--line,rgba(255,255,255,.12));border-radius:16px;background:rgba(255,255,255,.025)}
.checkpoint-slider-field label{display:flex;align-items:center;justify-content:space-between;gap:12px;font-weight:600}
.checkpoint-slider-field output{display:grid;place-items:center;min-width:38px;height:34px;padding:0 10px;border-radius:10px;background:rgba(215,173,96,.16);color:var(--gold,#d7ad60);font-weight:700}
.checkpoint-slider-field input[type=range]{display:block;width:100%;height:28px;margin:2px 0 0;padding:0;background:transparent;accent-color:var(--gold,#d7ad60);cursor:pointer;touch-action:pan-y}
.checkpoint-slider-field small{color:var(--muted,#aab0ba);font-size:12px}
.duration-picker-stack{display:grid;gap:12px;margin-top:14px}.pk-editor .lk-form-section{padding:16px 0}.pk-editor .duration-picker{margin:12px 0 8px}.pk-editor .lk-section-title{margin-bottom:12px}
@media(max-width:640px){.checkpoint-slider-fields{grid-template-columns:minmax(0,1fr);gap:10px}.checkpoint-slider-field{padding:12px}.pk-editor .lk-form-section{padding:13px 0}.pk-editor .duration-picker{margin:10px 0 6px}}
/* Free Access package actions: consistent alignment on desktop and touch devices. */
.package-studio .catalog-package-footer{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));align-items:stretch;gap:10px;padding:14px 16px;border-top:1px solid var(--line)}
.package-studio .catalog-package-footer>button,.package-studio .catalog-package-footer>form{display:flex;min-width:0;width:100%;margin:0}
.package-studio .catalog-package-footer>form .btn,.package-studio .catalog-package-footer>button{width:100%;min-height:42px;justify-content:center}
.package-studio .catalog-package-footer .catalog-delete-button{background:rgba(220,70,82,.12);border:1px solid rgba(229,105,116,.42);color:#f08b95}
.package-studio .catalog-package-footer .catalog-delete-button:hover{background:rgba(220,70,82,.2);border-color:#e87580;color:#ffadb4}
.package-studio .catalog-package-footer .catalog-delete-button:focus-visible{outline:2px solid #ef7f89;outline-offset:3px}
@media(max-width:640px){.package-studio .catalog-package-footer{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:12px}.package-studio .catalog-package-footer .catalog-delete-form{grid-column:1/-1}.package-studio .catalog-package-footer>form .btn,.package-studio .catalog-package-footer>button{min-height:44px}}
@media(max-width:360px){.package-studio .catalog-package-footer{grid-template-columns:minmax(0,1fr)}}
</style>
</x-shortlink-admin>