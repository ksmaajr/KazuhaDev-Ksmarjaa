<x-shortlink-admin title="Access Keys" description="Review and manage FREE download keys." description-id="Lihat dan kelola key unduhan GRATIS.">
    <form class="panel shortlink-card shortlink-filters" action="{{ route('shortlink.keys') }}" method="get">
        <label><x-shortlink-text en="Search by name, package, or key hint" id="Cari nama, paket, atau petunjuk key"/>
            <input type="search" name="q" value="{{ request('q') }}" maxlength="100">
        </label>
        <label><x-shortlink-text en="Status" id="Status"/>
            <select name="status">
                @foreach(['' => ['All','Semua'], 'active' => ['Active','Aktif'], 'expired' => ['Expired','Kedaluwarsa'], 'revoked' => ['Revoked','Dicabut']] as $value => [$en,$id])
                    <option value="{{ $value }}" data-shortlink-en="{{ $en }}" data-shortlink-id="{{ $id }}" @selected(request('status', '') === $value)>{{ $en }}</option>
                @endforeach
            </select>
        </label>
        <label><x-shortlink-text en="Sort" id="Urutkan"/>
            <select name="sort">
                @foreach(['newest' => ['Newest','Terbaru'], 'oldest' => ['Oldest','Terlama'], 'expiry' => ['Expiry','Kedaluwarsa']] as $value => [$en,$id])
                    <option value="{{ $value }}" data-shortlink-en="{{ $en }}" data-shortlink-id="{{ $id }}" @selected(request('sort', 'newest') === $value)>{{ $en }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn secondary" type="submit"><x-shortlink-text en="Apply" id="Terapkan"/></button>
    </form>
    <section class="panel shortlink-card">
        <h2><x-shortlink-text en="Download keys" id="Key unduhan"/></h2>
        <div class="shortlink-key-list">
            @forelse($tickets as $ticket)
                @php
                    [$status, $statusId] = $ticket->revoked_at ? ['Revoked','Dicabut'] : ($ticket->expires_at->isPast() ? ['Expired','Kedaluwarsa'] : ['Active','Aktif']);
                @endphp
                <article class="shortlink-key-row">
                    <div><strong>{{ $ticket->name }}</strong><small>#{{ $ticket->id }} · {{ $ticket->package_name }}</small></div>
                    <div><code>{{ $ticket->key_hint }}</code><small>FREE · <x-shortlink-text en="Session" id="Sesi"/> #{{ $ticket->shortlink_session_id }}</small></div>
                    <div><span class="badge"><x-shortlink-text :en="$status" :id="$statusId"/></span><small>{{ $ticket->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small><small><x-shortlink-text en="Expires" id="Berlaku hingga"/> {{ $ticket->expires_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small></div>
                    <a class="btn secondary compact" href="{{ route('shortlink.ticket', $ticket) }}"><x-shortlink-text en="Details" id="Detail"/> <x-icon name="arrow" size="14"/></a>
                </article>
            @empty
                <div class="empty-state"><x-icon name="key" size="26"/><strong><x-shortlink-text en="No matching download keys" id="Tidak ada key unduhan yang cocok"/></strong></div>
            @endforelse
        </div>
        @if($tickets->hasPages())
            <div class="table-footer">
                @if($tickets->previousPageUrl())<a class="btn secondary compact" href="{{ $tickets->previousPageUrl() }}"><x-shortlink-text en="Previous" id="Sebelumnya"/></a>@endif
                <span>{{ $tickets->currentPage() }} / {{ $tickets->lastPage() }}</span>
                @if($tickets->nextPageUrl())<a class="btn secondary compact" href="{{ $tickets->nextPageUrl() }}"><x-shortlink-text en="Next" id="Berikutnya"/></a>@endif
            </div>
        @endif
    </section>
</x-shortlink-admin>
