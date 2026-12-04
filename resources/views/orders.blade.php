<x-layout title="Pesanan Lisensi">
<div class="page-heading"><div><div class="eyebrow">COMMERCE / ORDER CONTROL</div><h1>Dari pesanan. Menjadi akses.</h1><p>Pembayaran terverifikasi, pendapatan tercatat, key diterbitkan satu kali.</p></div><a class="btn secondary" href="{{ route('products.index') }}">Kelola paket <x-icon name="arrow" size="16"/></a></div>
<div class="hint-box"><x-icon name="shield" size="17"/><span>Pembayaran gateway diproses melalui webhook terverifikasi. Verifikasi manual hanya untuk dana yang benar-benar diterima; pesanan gateway tidak dapat ditimpa secara manual.</span></div>
<x-list-filters scope="orders"/>
<section class="panel orders-panel orders-refined">
    <div class="panel-heading"><div><h2>Semua pesanan lisensi</h2><p>Pantau pembeli, status pembayaran, dan penerbitan akses.</p></div><span class="subtle-chip">{{ $orders->total() }} pesanan</span></div>
    <div class="table-scroll bounded-table"><table class="orders-table"><thead><tr><th scope="col"><span class="order-column-heading"><x-icon name="receipt" size="14"/>PESANAN / MEMBER</span></th><th scope="col"><span class="order-column-heading"><x-icon name="package" size="14"/>PAKET</span></th><th scope="col" class="order-amount"><span class="order-column-heading"><x-icon name="wallet" size="14"/>NOMINAL</span></th><th scope="col"><span class="order-column-heading"><x-icon name="shield" size="14"/>STATUS PEMBAYARAN</span></th><th scope="col" class="order-action-column"><span class="order-column-heading"><x-icon name="settings" size="14"/>TINDAKAN</span></th></tr></thead><tbody>
    @forelse($orders as $order)
        @php($international = $order->internationalInvoiceAmounts())
        <tr>
            <td><div class="order-cell-stack"><button type="button" class="record-link order-number" data-record-url="{{ route('records.show',['order',$order->id]) }}">{{ $order->number }} <x-icon name="arrow" size="13"/></button><div class="order-buyer-line"><span class="order-member"><x-icon name="user" size="13"/>{{ $order->member_name }}</span><span class="order-purpose">{{ $order->purpose==='renewal' ? 'Perpanjangan key' : 'Pembelian key' }}</span></div><time class="order-created" datetime="{{ $order->created_at->toIso8601String() }}"><x-icon name="calendar" size="13"/>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB</time></div></td>
            <td><div class="order-cell-stack"><strong class="order-package">{{ $order->product_name }}</strong><span class="order-secondary order-duration"><x-icon name="clock" size="13"/> {{ \App\Support\LicenseDuration::label($order->duration_seconds ?? $order->days * 86400) }}</span></div></td>
            <td class="order-amount"><div class="order-cell-stack">
                <strong>Rp {{ number_format($international['idr'] ?? $order->amount, 0, ',', '.') }}</strong>
                @if($international)<span class="order-secondary">{{ '$'.number_format($international['usd'], 2) }} · bruto</span>@endif
            </div></td>
            <td><div class="order-cell-stack"><span class="badge {{ $order->status==='paid'?'active':($order->status==='pending'?'unbound':'revoked') }}"><i aria-hidden="true"></i>{{ $order->gateway_mode==='sandbox' ? 'DEMO · '.$order->status : ['pending'=>'Menunggu pembayaran','paid'=>'Lunas','cancelled'=>'Dibatalkan'][$order->status] }}</span><span class="order-secondary">{{ ['bank_transfer'=>'Transfer bank','e_wallet'=>'E-wallet','cash'=>'Tunai'][$order->payment_method] ?? ($order->paymentMethodLabel() === 'Not selected' ? 'Belum dipilih' : $order->paymentMethodLabel()) }}@if($order->payment_provider && strcasecmp($order->payment_provider, $order->paymentMethodLabel()) !== 0) · {{ $order->payment_provider }}@endif</span></div></td>
            <td class="order-action-column"><div class="order-actions">
                @if($order->status==='pending')
                    @if(!$international && !$order->gateway_status && !$order->gateway_payment_id)
                        <button type="button" class="btn primary compact" data-open-dialog="settle-{{ $order->id }}"><x-icon name="check" size="14"/> Verifikasi lunas</button>
                    @elseif($international || $order->gateway_status)
                        <a class="btn secondary compact" href="{{ route('checkout.receipt',$order) }}">Lihat pembayaran <x-icon name="arrow" size="13"/></a>
                    @endif
                    @if($order->canBeCancelled() || $order->canBeDeleted())
                        <div class="order-secondary-actions">
                            @if($order->canBeCancelled())
                                <form class="inline-form" method="post" action="{{ route('orders.cancel',$order) }}" data-confirm-title="Batalkan pesanan?" data-confirm-action="Batalkan pesanan" data-confirm-tone="danger" data-confirm="Pesanan {{ $order->number }} dibatalkan. Tidak ada key atau pemasukan yang diterbitkan.">@csrf<button class="btn secondary compact order-cancel"><x-icon name="ban" size="14"/> Batalkan</button></form>
                            @endif
                            @if($order->canBeDeleted())
                                <form class="inline-form" method="post" action="{{ route('orders.destroy',$order) }}" data-confirm-title="Hapus invoice ini?" data-confirm-action="Hapus invoice" data-confirm-tone="danger" data-confirm="Invoice {{ $order->number }} akan dihapus permanen.">@csrf @method('DELETE')<button class="btn secondary compact order-delete"><x-icon name="trash" size="14"/> Hapus</button></form>
                            @endif
                        </div>
                    @else
                        <span class="order-action-locked"><x-icon name="shield-check" size="14"/> Menunggu konfirmasi gateway. Pembatalan dan penghapusan dikunci agar pembayaran tidak terlewat.</span>
                    @endif
                @elseif($order->issuedLicense)
                    <span class="order-issued"><x-icon name="key" size="14"/> Key #{{ $order->issued_license_id }} diterbitkan</span>
                @else
                    <button type="button" class="btn secondary compact" data-record-url="{{ route('records.show',['order',$order->id]) }}">Lihat detail <x-icon name="arrow" size="13"/></button>
                @endif
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5"><div class="empty-state"><x-icon name="shopping" size="34"/><strong>Belum ada pesanan.</strong><p>Tambahkan paket agar member dapat memesan dari katalog.</p></div></td></tr>
    @endforelse
    </tbody></table></div>
    <div class="table-footer"><x-pagination :paginator="$orders"/></div>
</section>
@foreach($orders->where('status','pending') as $order)<dialog id="settle-{{ $order->id }}" class="modal"><form method="post" action="{{ route('orders.settle',$order) }}" data-confirm-title="Konfirmasi dana sudah diterima?" data-confirm-action="Ya, dana diterima" data-confirm-icon="success" data-confirm="Pesanan {{ $order->number }} senilai Rp {{ number_format($order->amount,0,',','.') }} akan ditandai lunas. Pendapatan dicatat dan key baru diterbitkan otomatis.">@csrf<div class="modal-heading"><h2>Verifikasi pembayaran</h2><button type="button" class="icon-btn" data-close-dialog aria-label="Tutup"><x-icon name="close"/></button></div><p>{{ $order->number }} · {{ $order->member_name }}</p><label for="method-{{ $order->id }}">Metode pembayaran</label><select id="method-{{ $order->id }}" name="payment_method" required><option value="bank_transfer">Transfer bank</option><option value="e_wallet">E-wallet</option><option value="qris">QRIS</option><option value="cash">Tunai</option></select><label for="provider-{{ $order->id }}">Bank / penyedia pembayaran</label><input id="provider-{{ $order->id }}" name="payment_provider" maxlength="100" placeholder="Contoh: BCA, Mandiri, DANA" required><label for="payer-{{ $order->id }}">Nama pengirim dana</label><input id="payer-{{ $order->id }}" name="payer_name" maxlength="100" required><label for="paid-at-{{ $order->id }}">Waktu pembayaran (WIB)</label><input id="paid-at-{{ $order->id }}" name="paid_at" type="datetime-local" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required><label for="payment-note-{{ $order->id }}">Catatan pembayaran (opsional)</label><textarea id="payment-note-{{ $order->id }}" name="payment_notes" maxlength="1000" rows="2"></textarea><label for="payment-ref-{{ $order->id }}">Referensi bukti dana diterima</label><input id="payment-ref-{{ $order->id }}" name="payment_reference" maxlength="100" required placeholder="Referensi transfer / catatan penerimaan unik"><p class="field-help">Pastikan uang telah diterima di rekening Anda. Pesanan pending belum dihitung sebagai pendapatan.</p><div class="modal-actions"><button class="btn secondary" type="button" data-close-dialog>Batal</button><button class="btn primary">Konfirmasi lunas</button></div></form></dialog>@endforeach
</x-layout>
