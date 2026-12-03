<x-layout title="Kelola Screenshot">
<div class="page-heading"><div><div class="eyebrow">LANDING · GALERI</div><h1>Kelola screenshot</h1><p>Gambar yang tampil pada section galeri halaman utama, maksimal 4 aktif. Ilustrasi sementara ditandai dan dapat diganti atau dihapus.</p></div><button class="btn primary" type="button" data-open-dialog="create-screenshot"><x-icon name="plus" size="18"/> Tambah screenshot</button></div>

<div class="panel landing-layout-panel">
  <div class="panel-heading"><h2>Tata letak galeri</h2><p>Pilih tampilan section galeri di halaman utama. Perubahan langsung diterapkan.</p></div>
  <form method="post" action="{{ route('screenshots.layout') }}" data-native-submit class="landing-layout-form">
    @csrf @method('PUT')
    <div class="layout-options">
      <label class="layout-option {{ $layout === 'masonry' ? 'is-selected' : '' }}">
        <input type="radio" name="layout" value="masonry" {{ $layout === 'masonry' ? 'checked' : '' }}>
        <span class="layout-option-preview layout-preview-masonry"><i></i><i></i><i></i><i></i></span>
        <span class="layout-option-body"><strong>Masonry</strong><small>Kolase asimetris dengan gambar utama besar dan sisanya melengkapi.</small></span>
      </label>
      <label class="layout-option {{ $layout === 'banner' ? 'is-selected' : '' }}">
        <input type="radio" name="layout" value="banner" {{ $layout === 'banner' ? 'checked' : '' }}>
        <span class="layout-option-preview layout-preview-banner"><i></i><i></i><i></i><i></i></span>
        <span class="layout-option-body"><strong>Banner</strong><small>Satu gambar utama lebar penuh di atas, sisanya grid rapi di bawahnya.</small></span>
      </label>
      <label class="layout-option {{ $layout === 'uniform' ? 'is-selected' : '' }}">
        <input type="radio" name="layout" value="uniform" {{ $layout === 'uniform' ? 'checked' : '' }}>
        <span class="layout-option-preview layout-preview-uniform"><i></i><i></i><i></i><i></i></span>
        <span class="layout-option-body"><strong>Kisi seragam</strong><small>Semua gambar berukuran sama dalam grid rata dan simetris.</small></span>
      </label>
    </div>
    <div class="modal-actions layout-submit"><button class="btn primary">Simpan tata letak</button></div>
  </form>
</div>

@if($screenshots->isEmpty())
<div class="hint-box"><span>Belum ada screenshot. Tambahkan gambar agar muncul di halaman utama.</span></div>
@endif
<div class="shot-grid">
@foreach($screenshots as $shot)
<article class="shot-card">
  <div class="shot-thumb">
    @if($shot->is_active && $shot->imageUrl())
      <img src="{{ $shot->imageUrl() }}" alt="{{ $shot->title ?: 'Screenshot game' }}" loading="lazy">
    @else
      <span class="shot-placeholder"><x-icon name="image" size="20"/> Gambar privat · {{ $shot->is_active ? 'belum ada file' : 'disembunyikan' }}</span>
    @endif
  </div>
  <div class="shot-body">
    <div class="shot-meta"><strong>{{ $shot->title ?: 'Tanpa judul' }}</strong></div>
    <div class="shot-badges">
      <span class="shot-status {{ $shot->is_active ? 'is-on' : 'is-off' }}">{{ $shot->is_active ? 'Tampil' : 'Disembunyikan' }}</span>
      @if($shot->is_placeholder)<span class="shot-temp">Ilustrasi sementara</span>@endif
    </div>
  </div>
  <div class="shot-actions">
    <button class="btn secondary" type="button" data-open-dialog="edit-screenshot-{{ $shot->id }}"><x-icon name="settings" size="15"/> Edit</button>
    <form method="post" action="{{ route('screenshots.toggle',$shot) }}" data-native-submit>@csrf<button class="btn secondary" type="submit">{{ $shot->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
    <form method="post" action="{{ route('screenshots.destroy',$shot) }}" data-native-submit onsubmit="return confirm('Hapus screenshot ini?')">@csrf @method('DELETE')<button class="btn secondary is-danger" type="submit">Hapus</button></form>
  </div>
</article>
@endforeach
</div>
<x-pagination :paginator="$screenshots"/>
<dialog id="create-screenshot" class="modal"><form method="post" enctype="multipart/form-data" action="{{ route('screenshots.store') }}" data-native-submit>@csrf
<div class="modal-heading"><div><span class="eyebrow">GALERI LANDING</span><h2>Tambah screenshot</h2></div><button class="icon-btn" type="button" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div>
<label for="shot-title-new">Judul <small>(opsional)</small></label><input name="title" id="shot-title-new" maxlength="120" value="{{ old('title') }}">
<label for="shot-image-new">Gambar *</label><div class="upload-box"><div class="upload-preview" data-upload-preview="new"><span class="upload-preview-empty">Belum ada gambar dipilih</span></div><label class="btn secondary upload-trigger" for="shot-image-new"><x-icon name="image" size="15"/> Pilih gambar</label><input type="file" name="image" id="shot-image-new" accept="image/png,image/jpeg,image/webp" required data-upload-input="new"></div>
<p class="field-help">JPG/PNG/WebP, maks 5 MB. Rasio layar game (16:9) disarankan.</p>
<div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Simpan</button></div>
</form></dialog>
@foreach($screenshots as $shot)
<dialog id="edit-screenshot-{{ $shot->id }}" class="modal"><form method="post" enctype="multipart/form-data" action="{{ route('screenshots.update',$shot) }}" data-native-submit>@csrf @method('PUT')
<div class="modal-heading"><div><span class="eyebrow">EDIT SCREENSHOT</span><h2>Edit screenshot</h2></div><button class="icon-btn" type="button" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div>
<label for="shot-title-{{ $shot->id }}">Judul <small>(opsional)</small></label><input name="title" id="shot-title-{{ $shot->id }}" maxlength="120" value="{{ old('title', $shot->title) }}">
<label for="shot-image-{{ $shot->id }}">Ganti gambar <small>(opsional)</small></label><div class="upload-box"><div class="upload-preview" data-upload-preview="{{ $shot->id }}">@if($shot->imageUrl())<img src="{{ $shot->imageUrl() }}" alt="" loading="lazy">@else<span class="upload-preview-empty">Belum ada gambar</span>@endif</div><label class="btn secondary upload-trigger" for="shot-image-{{ $shot->id }}"><x-icon name="image" size="15"/> Pilih gambar</label><input type="file" name="image" id="shot-image-{{ $shot->id }}" accept="image/png,image/jpeg,image/webp" data-upload-input="{{ $shot->id }}"></div>
<p class="field-help">Kosongkan jika tidak mengganti gambar.</p>
<div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Simpan perubahan</button></div>
</form></dialog>
@endforeach
</x-layout>
