<x-layout title="Kelola Video">
<div class="page-heading"><div><div class="eyebrow">LANDING · VIDEO</div><h1>Kelola video</h1><p>Video yang tampil pada section Video Showcase halaman utama. Tautkan YouTube/Vimeo atau file video langsung.</p></div><button class="btn primary" type="button" data-open-dialog="create-video"><x-icon name="plus" size="18"/> Tambah video</button></div>

@if($videos->isEmpty())
<div class="hint-box"><span>Belum ada video. Tambahkan video agar muncul di section Video Showcase.</span></div>
@endif

<div class="shot-grid">
@foreach($videos as $video)
<article class="shot-card">
  <div class="shot-thumb video-thumb">
    @if($video->isFile())
      <video src="{{ $video->displayUrl() }}" muted playsinline preload="metadata"></video>
    @else
      <iframe src="{{ $video->embedUrl() }}" loading="lazy" title="{{ $video->title ?: 'Video' }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
    @endif
  </div>
  <div class="shot-body">
    <div class="shot-meta"><strong>{{ $video->title ?: 'Tanpa judul' }}</strong></div>
    <div class="shot-badges"><span class="shot-status {{ $video->is_active ? 'is-on' : 'is-off' }}">{{ $video->is_active ? 'Tampil' : 'Disembunyikan' }}</span></div>
  </div>
  <div class="shot-actions">
    <button class="btn secondary" type="button" data-open-dialog="edit-video-{{ $video->id }}"><x-icon name="settings" size="15"/> Edit</button>
    <form method="post" action="{{ route('videos.toggle',$video) }}" data-native-submit>@csrf<button class="btn secondary" type="submit">{{ $video->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
    <form method="post" action="{{ route('videos.destroy',$video) }}" data-native-submit onsubmit="return confirm('Hapus video ini?')">@csrf @method('DELETE')<button class="btn secondary is-danger" type="submit">Hapus</button></form>
  </div>
</article>
@endforeach
</div>

<x-pagination :paginator="$videos"/>

<dialog id="create-video" class="modal"><form method="post" action="{{ route('videos.store') }}" enctype="multipart/form-data" data-native-submit>@csrf
<div class="modal-heading"><div><span class="eyebrow">VIDEO SHOWCASE</span><h2>Tambah video</h2></div><button class="icon-btn" type="button" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div>
<label for="video-title-new">Judul <small>(opsional)</small></label><input name="title" id="video-title-new" maxlength="120" value="{{ old('title') }}">
<label for="video-url-new">Tautan / URL video</label><input name="url" id="video-url-new" type="url" maxlength="500" value="{{ old('url') }}" placeholder="https://www.youtube.com/watch?v=...">
<label for="video-file-new">Atau unggah file video <small>(mp4/webm/ogg)</small></label><input type="file" name="file" id="video-file-new" accept="video/mp4,video/webm,video/ogg">
<p class="field-help">Isi salah satu: tautan YouTube/Vimeo, atau unggah file video langsung.</p>
<div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Simpan</button></div>
</form></dialog>

@foreach($videos as $video)
<dialog id="edit-video-{{ $video->id }}" class="modal"><form method="post" action="{{ route('videos.update',$video) }}" enctype="multipart/form-data" data-native-submit>@csrf @method('PUT')
<div class="modal-heading"><div><span class="eyebrow">EDIT VIDEO</span><h2>Edit video</h2></div><button class="icon-btn" type="button" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div>
<label for="video-title-{{ $video->id }}">Judul <small>(opsional)</small></label><input name="title" id="video-title-{{ $video->id }}" maxlength="120" value="{{ old('title', $video->title) }}">
<label for="video-url-{{ $video->id }}">Tautan / URL video</label><input name="url" id="video-url-{{ $video->id }}" type="url" maxlength="500" value="{{ old('url', $video->isFile() ? '' : $video->url) }}" placeholder="https://www.youtube.com/watch?v=...">
<label for="video-file-{{ $video->id }}">Ganti dengan unggah file video <small>(mp4/webm/ogg)</small></label><input type="file" name="file" id="video-file-{{ $video->id }}" accept="video/mp4,video/webm,video/ogg">
<p class="field-help">Kosongkan tautan jika hanya mengubah judul. Unggah file baru untuk mengganti video file saat ini.</p>
<div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Simpan perubahan</button></div>
</form></dialog>
@endforeach
</x-layout>
