<x-shortlink-admin title="Access Key" description="Review a download key and its verification history." description-id="Lihat key unduhan dan riwayat verifikasinya.">
    <div class="shortlink-admin-grid">
        <section class="panel shortlink-card">
            <div class="shortlink-card-title"><h2>{{ $ticket->key_hint }}</h2><span class="badge">FREE</span></div>
            <p>{{ $ticket->name }} · {{ $ticket->package_name }}</p>
            <p><x-shortlink-text en="Session" id="Sesi"/> #{{ $session->id }}</p>
            <p><x-shortlink-text en="Expires" id="Berlaku hingga"/> {{ $ticket->expires_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
            @if($ticket->revoked_at)
                <p><x-shortlink-text en="Revoked" id="Dicabut"/> {{ $ticket->revoked_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
            @else
                <form method="post" action="{{ route('shortlink.expiry', $ticket) }}" class="shortlink-filters">
                    @csrf @method('PATCH')
                    <label><x-shortlink-text en="New validity from now (minutes)" id="Masa berlaku baru dari sekarang (menit)"/><input type="number" name="minutes" min="1" max="10080" required></label>
                    <button class="btn secondary"><x-shortlink-text en="Update expiry" id="Perbarui masa berlaku"/></button>
                </form>
                <form method="post" action="{{ route('shortlink.revoke', $ticket) }}" data-confirm="This key will lose download access." data-confirm-tone="danger">
                    @csrf
                    <button class="btn danger"><x-shortlink-text en="Revoke key" id="Cabut key"/></button>
                </form>
            @endif
        </section>
        <section class="panel shortlink-card">
            <h2><x-shortlink-text en="Checkpoint history" id="Riwayat checkpoint"/></h2>
            @forelse($checkpoints as $checkpoint)
                <div class="shortlink-event"><span>Checkpoint {{ $checkpoint->position }}</span><time>{{ $checkpoint->verified_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</time></div>
            @empty
                <p><x-shortlink-text en="No completed checkpoints." id="Belum ada checkpoint selesai."/></p>
            @endforelse
            <h2><x-shortlink-text en="Download clicks" id="Klik unduhan"/></h2>
            @forelse($downloads as $event)
                <div class="shortlink-event"><x-shortlink-text en="Redirected to file host" id="Diarahkan ke host file"/><time>{{ $event->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</time></div>
            @empty
                <p><x-shortlink-text en="No download clicks." id="Belum ada klik unduhan."/></p>
            @endforelse
            @if($downloads->hasPages())
                <div class="table-footer">
                    @if($downloads->previousPageUrl())<a class="btn secondary compact" href="{{ $downloads->previousPageUrl() }}"><x-shortlink-text en="Previous" id="Sebelumnya"/></a>@endif
                    <span>{{ $downloads->currentPage() }} / {{ $downloads->lastPage() }}</span>
                    @if($downloads->nextPageUrl())<a class="btn secondary compact" href="{{ $downloads->nextPageUrl() }}"><x-shortlink-text en="Next" id="Berikutnya"/></a>@endif
                </div>
            @endif
        </section>
    </div>
</x-shortlink-admin>
