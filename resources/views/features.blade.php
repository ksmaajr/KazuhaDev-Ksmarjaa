<x-layout title="ROS Features">
<style>
.feat-panel{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:20px;margin-bottom:20px}
.feat-panel h2{font-size:18px}
.feat-list{display:flex;flex-direction:column;gap:16px}
.feat-card{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:18px}
.feat-card-head{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.feat-title{font-weight:600;font-size:1rem}
.feat-badges{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto}
.feat-tag{font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:3px 9px;border-radius:999px;background:var(--soft);color:var(--muted)}
.feat-tag.is-on{background:var(--success-bg);color:var(--success)}
.feat-tag.is-off{background:var(--danger-bg);color:var(--danger)}
.feat-tag.is-exp{background:var(--accent-bg);color:var(--accent)}
.feat-desc{color:var(--muted);font-size:.9rem;margin-top:8px}
.feat-preview{margin-top:10px;padding-top:10px;border-top:1px solid var(--line);color:var(--muted);font-size:.85rem}
.feat-preview span{color:var(--text)}
.feat-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.feat-hl{display:flex;gap:8px;align-items:center;margin-bottom:8px}
.feat-hl input{flex:1;min-width:0}
.feat-hl-move{display:flex;flex-direction:column;gap:2px}
.feat-hl-move .icon-btn{padding:2px 4px;line-height:1;font-size:12px}
.field-error{display:block;color:var(--danger);font-size:.8rem;margin-top:4px}
.check-line{display:flex;align-items:center;gap:8px}
.grid-2{display:grid;grid-template-columns:1fr;gap:14px}
@media (min-width:720px){.grid-2{grid-template-columns:1fr 1fr}}
@media (max-width:639px){.feat-card-{padding:14px}}
</style>

<div class="page-heading"><div><div class="eyebrow">LANDING · FEATURES</div><h1>Kelola ROS Features</h1><p>Konten section ROS Features pada landing page. Data di sini langsung menjadi sumber tampilan di halaman utama.</p></div><button class="btn primary" type="button" data-open-dialog="create-feature"><x-icon name="plus" size="18"/> Tambah kelompok</button></div>

<form method="post" action="{{ route('features.settings') }}" data-native-submit>
@csrf
<div class="feat-panel">
  <div class="grid-2">
    <div>
      <label class="check-line"><input type="checkbox" name="features_enabled" value="1" @checked($settings['features_enabled'])> Tampilkan section di landing page</label>
    </div>
    <div>
      <label for="feat-eyebrow">Eyebrow</label>
      <input name="features_eyebrow" id="feat-eyebrow" maxlength="80" value="{{ old('features_eyebrow',$settings['features_eyebrow']) }}">
      @error('features_eyebrow')<span class="field-error">{{ $message }}</span>@enderror
    </div>
  </div>
  <div class="grid-2">
    <div>
      <label for="feat-title">Heading section</label>
      <input name="features_title" id="feat-title" maxlength="120" value="{{ old('features_title',$settings['features_title']) }}">
      @error('features_title')<span class="field-error">{{ $message }}</span>@enderror
    </div>
    <div>
      <label for="feat-intro">Introduction</label>
      <textarea name="features_intro" id="feat-intro" rows="2" maxlength="500">{{ old('features_intro',$settings['features_intro']) }}</textarea>
      @error('features_intro')<span class="field-error">{{ $message }}</span>@enderror
    </div>
  </div>
  <div style="margin-top:14px"><button class="btn primary" type="submit">Simpan pengaturan section</button></div>
</div>
</form>

@if($groups->isEmpty())
<div class="hint-box"><span>Belum ada kelompok fitur. Tambahkan kelompok untuk mengisi section ROS Features.</span></div>
@endif

<div class="feat-list">
@foreach($groups as $group)
<article class="feat-card">
  <div class="feat-card-head">
    <h3 class="feat-title">{{ $group->title }}</h3>
    <div class="feat-badges">
      <span class="feat-tag {{ $group->is_active ? 'is-on' : 'is-off' }}">{{ $group->is_active ? 'Tampil' : 'Disembunyikan' }}</span>
      @if($group->is_experimental)<span class="feat-tag is-exp">Experimental</span>@endif
    </div>
  </div>
  @if($group->description)<p class="feat-desc">{{ $group->description }}</p>@endif
  <p class="feat-preview"><span>{{ $group->highlights_count }}</span> tag · urutan {{ $group->sort_order }}</p>
  <div class="feat-actions">
    <button class="btn secondary" type="button" data-open-dialog="edit-feature-{{ $group->id }}"><x-icon name="settings" size="15"/> Edit</button>
    <form method="post" action="{{ route('features.toggle',$group) }}" data-native-submit>@csrf<button class="btn secondary" type="submit">{{ $group->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
    <form method="post" action="{{ route('features.move',$group) }}" data-native-submit>@csrf<input type="hidden" name="down" value="0"><button class="btn secondary" type="submit" title="Naik">&uarr; Naik</button></form>
    <form method="post" action="{{ route('features.move',$group) }}" data-native-submit>@csrf<input type="hidden" name="down" value="1"><button class="btn secondary" type="submit" title="Turun">&darr; Turun</button></form>
    <form method="post" action="{{ route('features.destroy',$group) }}" data-native-submit onsubmit="return confirm('Hapus kelompok fitur ini beserta seluruh highlight-nya?')">@csrf @method('DELETE')<button class="btn secondary is-danger" type="submit">Hapus</button></form>
    <a class="btn secondary" href="{{ route('home') }}#fitur" target="_blank" rel="noopener">Lihat di landing &nearr;</a>
  </div>
</article>

<dialog id="edit-feature-{{ $group->id }}" class="modal" @if(old('_form') === 'edit' && old('group_id') == $group->id) open @endif><form method="post" action="{{ route('features.update',$group) }}" data-native-submit>@csrf @method('PUT')
<input type="hidden" name="_form" value="edit">
<input type="hidden" name="group_id" value="{{ $group->id }}">
<div class="modal-heading"><div><span class="eyebrow">EDIT KELOMPOK</span><h2>Edit: {{ $group->title }}</h2></div><button class="icon-btn" type="button" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div>
<div class="grid-2">
  <div>
    <label for="feat-title-{{ $group->id }}">Judul *</label>
    <input name="title" id="feat-title-{{ $group->id }}" maxlength="120" value="{{ old('title',$group->title) }}">
    @error('title')<span class="field-error">{{ $message }}</span>@enderror
  </div>
  <div>
    <label for="feat-icon-{{ $group->id }}">Ikon</label>
    <select name="icon" id="feat-icon-{{ $group->id }}">
      <option value="">Tanpa ikon</option>
      @foreach($icons as $ic)<option value="{{ $ic }}" @selected(old('icon',$group->icon) === $ic)>{{ ucfirst($ic) }}</option>@endforeach
    </select>
    @error('icon')<span class="field-error">{{ $message }}</span>@enderror
  </div>
</div>
<label for="feat-desc-{{ $group->id }}">Deskripsi singkat</label>
<textarea name="description" id="feat-desc-{{ $group->id }}" rows="3" maxlength="2000">{{ old('description',$group->description) }}</textarea>
@error('description')<span class="field-error">{{ $message }}</span>@enderror
<label class="check-line"><input type="checkbox" name="is_experimental" value="1" data-exp-toggle @checked((bool) old('is_experimental',$group->is_experimental ? '1':null))> Kelompok eksperimental</label>
<div data-exp-note style="{{ (bool) old('is_experimental',$group->is_experimental ? '1':null) ? '' : 'display:none' }}">
  <label for="feat-note-{{ $group->id }}">Catatan keterbatasan</label>
  <input name="experimental_note" id="feat-note-{{ $group->id }}" maxlength="500" value="{{ old('experimental_note',$group->experimental_note) }}">
  @error('experimental_note')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="feat-highlights" data-highlights>
  <label>Tag fitur</label>
  <div data-highlights-list>
    @forelse($group->highlights as $hl)
    <div class="feat-hl" data-hl-row>
      <div class="feat-hl-move"><button type="button" class="icon-btn" data-hl-up aria-label="Naik ke atas">&uarr;</button><button type="button" class="icon-btn" data-hl-down aria-label="Turun ke bawah">&darr;</button></div>
      <input type="text" name="highlights[]" maxlength="500" value="{{ old('highlights.'.$loop->index,$hl->text) }}" placeholder="Tulis tag fitur...">
      <button type="button" class="icon-btn is-danger" data-hl-remove aria-label="Hapus">&times;</button>
    </div>
    @empty
    <div class="feat-hl" data-hl-row>
      <div class="feat-hl-move"><button type="button" class="icon-btn" data-hl-up aria-label="Naik ke atas">&uarr;</button><button type="button" class="icon-btn" data-hl-down aria-label="Turun ke bawah">&darr;</button></div>
      <input type="text" name="highlights[]" maxlength="500" value="" placeholder="Tulis tag fitur...">
      <button type="button" class="icon-btn is-danger" data-hl-remove aria-label="Hapus">&times;</button>
    </div>
    @endforelse
  </div>
  <button type="button" class="btn secondary" data-add-highlight><x-icon name="plus" size="15"/> Tambah highlight</button>
  @error('highlights')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Simpan perubahan</button></div>
</form></dialog>
@endforeach
</div>

<dialog id="create-feature" class="modal" @if(old('_form') === 'create') open @endif><form method="post" action="{{ route('features.store') }}" data-native-submit>@csrf
<input type="hidden" name="_form" value="create">
<div class="modal-heading"><div><span class="eyebrow">TAMBAH KELOMPOK</span><h2>Tambah kelompok fitur</h2></div><button class="icon-btn" type="button" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div>
<div class="grid-2">
  <div>
    <label for="feat-title-new">Judul *</label>
    <input name="title" id="feat-title-new" maxlength="120" value="{{ old('title') }}">
    @error('title')<span class="field-error">{{ $message }}</span>@enderror
  </div>
  <div>
    <label for="feat-icon-new">Ikon</label>
    <select name="icon" id="feat-icon-new">
      <option value="">Tanpa ikon</option>
      @foreach($icons as $ic)<option value="{{ $ic }}" @selected(old('icon') === $ic)>{{ ucfirst($ic) }}</option>@endforeach
    </select>
    @error('icon')<span class="field-error">{{ $message }}</span>@enderror
  </div>
</div>
<label for="feat-desc-new">Deskripsi singkat</label>
<textarea name="description" id="feat-desc-new" rows="3" maxlength="2000">{{ old('description') }}</textarea>
@error('description')<span class="field-error">{{ $message }}</span>@enderror
<label class="check-line"><input type="checkbox" name="is_experimental" value="1" data-exp-toggle @checked((bool) old('is_experimental'))> Kelompok eksperimental</label>
<div data-exp-note style="{{ ((bool) old('is_experimental')) ? '' : 'display:none' }}">
  <label for="feat-note-new">Catatan keterbatasan</label>
  <input name="experimental_note" id="feat-note-new" maxlength="500" value="{{ old('experimental_note') }}">
  @error('experimental_note')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="feat-highlights" data-highlights>
  <label>Tag fitur</label>
  <div data-highlights-list>
    @for($i=0;$i<2;$i++)
    <div class="feat-hl" data-hl-row>
      <div class="feat-hl-move"><button type="button" class="icon-btn" data-hl-up aria-label="Naik ke atas">&uarr;</button><button type="button" class="icon-btn" data-hl-down aria-label="Turun ke bawah">&darr;</button></div>
      <input type="text" name="highlights[]" maxlength="500" value="{{ old('highlights.'.$i) }}" placeholder="Tulis tag fitur...">
      <button type="button" class="icon-btn is-danger" data-hl-remove aria-label="Hapus">&times;</button>
    </div>
    @endfor
  </div>
  <button type="button" class="btn secondary" data-add-highlight><x-icon name="plus" size="15"/> Tambah highlight</button>
  @error('highlights')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Simpan</button></div>
</form></dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  };

  function addRow(list, value) {
    var div = document.createElement('div');
    div.className = 'feat-hl';
    div.setAttribute('data-hl-row','');
    div.innerHTML =
      '<div class="feat-hl-move">' +
      '<button type="button" class="icon-btn" data-hl-up aria-label="Naik ke atas">&uarr;</button>' +
      '<button type="button" class="icon-btn" data-hl-down aria-label="Turun ke bawah">&darr;</button></div>' +
      '<input type="text" name="highlights[]" maxlength="500" value="' + esc(value || '') + '" placeholder="Tulis tag fitur...">' +
      '<button type="button" class="icon-btn is-danger" data-hl-remove aria-label="Hapus">&times;</button>';
    list.appendChild(div);
  }

  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add-highlight]');
    if (add) {
      var list = add.closest('[data-highlights]').querySelector('[data-highlights-list]');
      addRow(list);
      return;
    }
    var rm = e.target.closest('[data-hl-remove]');
    if (rm) {
      var rowR = rm.closest('[data-hl-row]');
      if (rowR) rowR.remove();
      return;
    }
    var up = e.target.closest('[data-hl-up]');
    if (up) {
      var rowU = up.closest('[data-hl-row]');
      if (rowU && rowU.previousElementSibling) rowU.parentNode.insertBefore(rowU, rowU.previousElementSibling);
      return;
    }
    var down = e.target.closest('[data-hl-down]');
    if (down) {
      var rowD = down.closest('[data-hl-row]');
      if (rowD && rowD.nextElementSibling) rowD.parentNode.insertBefore(rowD.nextElementSibling, rowD);
    }
  });

  document.addEventListener('change', function (e) {
    var t = e.target.closest('[data-exp-toggle]');
    if (!t) return;
    var wrap = t.closest('form').querySelector('[data-exp-note]');
    if (wrap) wrap.style.display = t.checked ? '' : 'none';
  });
});
</script>
</x-layout>
