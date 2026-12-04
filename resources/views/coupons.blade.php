<x-layout title="Kupon">
<div class="coupon-studio" data-no-ui-icon>
<header class="cp-hero"><div><div class="cp-kicker"><x-icon name="tag" size="15"/> SALES / COUPONS</div><h1>Kupon<span>.</span></h1><p>Diskon berbasis kode untuk pembelian/renewal. Nilai dihitung server.</p><button type="button" class="btn primary" data-open-dialog="create-coupon"><x-icon name="plus" size="17"/> Tambah kupon</button></div><div class="cp-overview"><div><span class="cp-symbol"><x-icon name="tag"/></span><small>Total kupon</small><strong>{{ $coupons->total() }}</strong></div><div><span class="cp-symbol"><x-icon name="check"/></span><small>Aktif</small><strong>{{ $coupons->getCollection()->where('is_active',true)->count() }}</strong></div></div></header>
<div class="cp-filter"><form class="list-filters" method="get"><div class="filter-primary"><div class="filter-search"><label for="cp-q">Cari kode</label><div class="search-field"><x-icon name="search" size="17"/><input id="cp-q" type="search" name="q" value="{{ request('q') }}" placeholder="KODE10" maxlength="40"></div></div><button class="btn primary compact">Cari</button><a class="btn secondary compact" href="{{ route('coupons.index') }}">Reset</a></div></form></div>
<section class="cp-list panel">
<div class="cp-list-heading"><div><h2>Daftar kupon</h2><p>Kupon yang sudah dipakai tidak dihapus; dinonaktifkan.</p></div><span class="subtle-chip">{{ $coupons->total() }} kupon</span></div>
<table class="cp-table">
<thead><tr><th>Kode</th><th>Jenis</th><th>Nilai</th><th>Berlaku</th><th>Pemakaian</th><th>Status</th><th>Periode</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($coupons as $coupon)
<tr class="{{ $coupon->is_active ? '' : 'cp-row-inactive' }}">
<td><code class="cp-code">{{ $coupon->code }}</code></td>
<td>{{ $coupon->type === 'fixed' ? 'Nominal' : 'Persentase' }}</td>
<td>@if($coupon->type === 'fixed')
@if($coupon->value_idr)Rp {{ number_format($coupon->value_idr,0,',','.') }}@endif
@if($coupon->value_usd)@if($coupon->value_idr)<br>@endif${{ number_format($coupon->value_usd/100,2,'.',',') }}@endif
<spanelse>{{ $coupon->value_percent }}% @if($coupon->max_discount_idr||$coupon->max_discount_usd)<small>(cap IDR {{ number_format($coupon->max_discount_idr??0,0,',','.') }}/USD ${{ number_format(($coupon->max_discount_usd??0)/100,2,'.',',') }})</small>@endif
@endif</td>
<td>{{ $coupon->applies_to==='product' ? 'Produk tertentu ('.count($coupon->product_ids ?? []).')' : 'Semua produk' }} · {{ ['purchase'=>'Pembelian','renewal'=>'Renewal','both'=>'Pembelian/Renewal'][$coupon->available_for] }}</td>
<td>{{ $coupon->redemptions()->where('status','used')->count() }}/{{ $coupon->max_uses_total ?? '∞' }}</td>
<td><span class="badge {{ $coupon->is_active?'active':'revoked' }}">{{ $coupon->is_active?'Aktif':'Nonaktif' }}</span></td>
<td><small>{{ $coupon->starts_at?$coupon->starts_at->timezone('Asia/Jakarta')->format('d M Y'):'—' }} → {{ $coupon->ends_at?$coupon->ends_at->timezone('Asia/Jakarta')->format('d M Y'):'—' }}</small></td>
<td class="cp-actions">
<button type="button" class="btn secondary compact" data-open-dialog="edit-coupon-{{ $coupon->id }}"><x-icon name="edit" size="14"/> Edit</button>
<form method="post" action="{{ route('coupons.toggle',$coupon) }}" class="cp-inline-form">@csrf<button class="btn secondary compact"><x-icon name="{{ $coupon->is_active?'eye-off':'eye' }}" size="14"/> {{ $coupon->is_active?'Nonaktifkan':'Aktifkan' }}</button></form>
<form method="post" action="{{ route('coupons.destroy',$coupon) }}" class="cp-inline-form" data-confirm-title="Hapus kupon?" data-confirm-action="Ya, hapus" data-confirm-tone="danger" data-confirm="Kupon {{ $coupon->code }} akan dihapus (atau dinonaktifkan jika sudah dipakai).">@csrf @method('DELETE')<button class="btn secondary compact"><x-icon name="trash" size="14"/> Hapus</button></form>
</td>
</tr>
@empty
<tr><td colspan="8" class="cp-empty">Belum ada kupon. Buat untuk mulai memberikan diskon.</td></tr>
@endforelse
</tbody>
</table>
<x-pagination :paginator="$coupons"/>
</section>
</div>

@foreach(collect([null])->concat($coupons->getCollection()) as $editing)
@php $suffix = $editing ? '-'.$editing->id : ''; @endphp
<dialog id="{{ $editing ? 'edit-coupon-'.$editing->id : 'create-coupon' }}" class="modal lk-create cp-editor" aria-labelledby="cp-title{{ $suffix }}" data-no-ui-icon>
<form method="post" action="{{ $editing ? route('coupons.update',$editing) : route('coupons.store') }}">
@csrf
@if($editing) @method('PUT') @endif
<header class="lk-modal-header"><span class="lk-modal-symbol"><x-icon name="tag" size="23"/></span><div><div class="lk-kicker">SALES / {{ $editing ? 'EDIT COUPON' : 'NEW COUPON' }}</div><h2 id="cp-title{{ $suffix }}">{{ $editing ? 'Edit kupon' : 'Tambah kupon' }}</h2><p>Diskon kode yang diverifikasi ulang saat checkout.</p></div><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></header>
<div class="lk-modal-content">
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="tag" size="16"/></span><div><h3>Kode & jenis</h3><p>Kode dinormalisasi huruf besar; unik.</p></div></div>
<div class="cp-field-row"><div><label for="cp-code{{ $suffix }}">Kode kupon</label><input id="cp-code{{ $suffix }}" name="code" value="{{ $editing?->code }}" maxlength="40" placeholder="SUMMER30" required></div><button type="button" class="btn secondary compact" data-generate-coupon data-target="cp-code{{ $suffix }}"><x-icon name="refresh" size="14"/> Generate acak</button></div>
<label for="cp-type{{ $suffix }}">Jenis</label><select id="cp-type{{ $suffix }}" name="type"><option value="percent"{{ $editing?->type !== 'fixed' ? ' selected' : '' }}>Persentase</option><option value="fixed"{{ $editing?->type === 'fixed' ? ' selected' : '' }}>Potongan nominal</option></select>
<div class="cp-value-grid">
<div><label for="cp-val-pct{{ $suffix }}">Nilai persentase (%)</label><input id="cp-val-pct{{ $suffix }}" name="value_percent" type="number" min="1" max="99" step="1" value="{{ $editing?->value_percent }}" placeholder="10"></div>
<div><label for="cp-val-idr{{ $suffix }}">Nilai IDR (Rp)</label><input id="cp-val-idr{{ $suffix }}" name="value_idr" type="number" min="1" step="1" value="{{ $editing?->value_idr }}" placeholder="10000"></div>
<div><label for="cp-val-usd{{ $suffix }}">Nilai USD (cents)</label><input id="cp-val-usd{{ $suffix }}" name="value_usd" type="number" min="1" step="1" value="{{ $editing?->value_usd }}" placeholder="500"></div>
</div>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="globe" size="16"/></span><div><h3>Cakupan</h3><p>Produk sasaran dan tujuan pemakaian.</p></div></div>
<label for="cp-applies{{ $suffix }}">Berlaku untuk</label><select id="cp-applies{{ $suffix }}" name="applies_to"><option value="all"{{ $editing?->applies_to !== 'product' ? ' selected' : '' }}>Semua produk</option><option value="product"{{ $editing?->applies_to === 'product' ? ' selected' : '' }}>Produk tertentu</option></select>
<div class="cp-product-select"><label>Pilih produk <span class="muted">(jika "Produk tertentu")</span></label><div class="cp-product-list">@foreach($products as $product)<label class="cp-product-option"><input type="checkbox" name="product_ids[]" value="{{ $product->id }}" {{ in_array($product->id, $editing?->product_ids ?? []) ? 'checked' : '' }}>{{ $product->name }}</label>@endforeach</div></div>
<label for="cp-for{{ $suffix }}">Tujuan pemakaian</label><select id="cp-for{{ $suffix }}" name="available_for"><option value="both"{{ $editing?->available_for === 'both' ? ' selected' : '' }}>Pembelian & renewal</option><option value="purchase"{{ $editing?->available_for === 'purchase' ? ' selected' : '' }}>Pembelian</option><option value="renewal"{{ $editing?->available_for === 'renewal' ? ' selected' : '' }}>Renewal</option></select>
<div class="cp-schedule"><div><label for="cp-start{{ $suffix }}">Mulai berlaku</label><input id="cp-start{{ $suffix }}" name="starts_at" type="datetime-local" value="{{ $editing?->starts_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"></div><div><label for="cp-end{{ $suffix }}">Berakhir</label><input id="cp-end{{ $suffix }}" name="ends_at" type="datetime-local" value="{{ $editing?->ends_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"></div></div>
<p class="field-help">Periode memakai zona waktu WIB (Asia/Jakarta).</p>
</section>
<section class="lk-form-section"><div class="lk-section-title"><span><x-icon name="settings" size="16"/></span><div><h3>Batas & aturan</h3><p>Kuota, minimum belanja, cap maksimum.</p></div></div>
<div class="cp-value-grid">
<div><label for="cp-max{{ $suffix }}">Batas pemakaian total</label><input id="cp-max{{ $suffix }}" name="max_uses_total" type="number" min="1" step="1" value="{{ $editing?->max_uses_total }}" placeholder="100"></div>
<div><label for="cp-min-idr{{ $suffix }}">Min. belanja IDR</label><input id="cp-min-idr{{ $suffix }}" name="min_purchase_idr" type="number" min="0" step="1" value="{{ $editing?->min_purchase_idr }}" placeholder="50000"></div>
<div><label for="cp-min-usd{{ $suffix }}">Min. belanja USD (cents)</label><input id="cp-min-usd{{ $suffix }}" name="min_purchase_usd" type="number" min="0" step="1" value="{{ $editing?->min_purchase_usd }}" placeholder="1000"></div>
<div><label for="cp-cap-idr{{ $suffix }}">Cap potongan IDR</label><input id="cp-cap-idr{{ $suffix }}" name="max_discount_idr" type="number" min="0" step="1" value="{{ $editing?->max_discount_idr }}" placeholder="20000"></div>
<div><label for="cp-cap-usd{{ $suffix }}">Cap potongan USD (cents)</label><input id="cp-cap-usd{{ $suffix }}" name="max_discount_usd" type="number" min="0" step="1" value="{{ $editing?->max_discount_usd }}" placeholder="500"></div>
</div>
<label class="cp-check"><input type="checkbox" name="stackable_with_product_discount" value="1" {{ $editing?->stackable_with_product_discount ? 'checked' : '' }}> Izinkan digabung dengan diskon produk</label>
<label class="cp-check"><input type="checkbox" name="is_active" value="1" {{ $editing?->is_active ?? true ? 'checked' : '' }}> Aktif</label>
</section>
</div><footer class="modal-actions lk-modal-footer"><span><x-icon name="shield" size="15"/> Satu kupon per order</span><div><button type="button" class="btn secondary" data-close-dialog>Batal</button><button type="submit" class="btn primary"><x-icon name="{{ $editing ? 'check' : 'plus' }}" size="17"/> {{ $editing ? 'Simpan kupon' : 'Buat kupon' }}</button></div></footer>
</form></dialog>
@endforeach
<style>
.coupon-studio{display:grid;gap:18px;--cp-accent:#b18cff}
.cp-hero{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:clamp(20px,3vw,34px);background:linear-gradient(120deg,rgba(177,140,255,.08),transparent 55%),var(--panel);border:1px solid var(--line);border-radius:22px}
.cp-hero h1{font-size:clamp(26px,3.4vw,40px);letter-spacing:-.04em;margin:6px 0}
.cp-hero h1 span{color:var(--cp-accent)}
.cp-kicker{color:var(--cp-accent);font-size:10px;letter-spacing:1.2px;font-weight:700;display:flex;align-items:center;gap:6px}
.cp-overview{display:flex;gap:12px}
.cp-overview>div{display:flex;align-items:center;gap:10px;padding:12px 14px;background:var(--soft);border:1px solid var(--line);border-radius:12px;min-width:110px}
.cp-symbol{width:38px;height:38px;display:grid;place-items:center;color:var(--cp-accent);background:rgba(177,140,255,.12);border-radius:10px}
.cp-overview small{display:block;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.6px}
.cp-overview strong{font-size:18px}
.cp-table{width:100%;border-collapse:collapse}
.cp-table th{text-align:left;font-size:10px;letter-spacing:1px;color:var(--muted);padding:12px;border-bottom:1px solid var(--line)}
.cp-table td{padding:12px;border-bottom:1px solid var(--line);vertical-align:middle;font-size:13px}
.cp-code{font-family:var(--font-mono,monospace);font-weight:700;color:var(--cp-accent)}
.cp-row-inactive{opacity:.55}
.cp-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.cp-inline-form{margin:0;padding:0}
.cp-empty{text-align:center;color:var(--muted);padding:30px}
.cp-value-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.cp-schedule{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.cp-field-row{display:flex;align-items:end;gap:10px}
.cp-field-row>div{flex:1}
.cp-product-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;max-height:180px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:10px;background:var(--soft)}
.cp-product-option{display:flex;align-items:center;gap:8px;font-size:13px}
.cp-check{display:flex;align-items:center;gap:8px;font-size:14px;margin-top:12px}
@media(max-width:720px){.cp-overview{width:100%}.cp-overview>div{flex:1;min-width:0}.cp-value-grid{grid-template-columns:1fr 1fr}.cp-table{display:block;overflow-x:auto}}
</style>
</x-layout>
