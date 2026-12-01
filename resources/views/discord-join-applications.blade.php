<x-layout title="Join Applications" section="Pengaturan">
    <div class="page-heading"><div><span class="eyebrow">DISCORD / COMMUNITY</span><h1>Join Applications</h1><p>Tinjau permohonan Community Member dan status sinkronisasi role.</p></div><a class="btn secondary" href="{{ route('discord.settings') }}">Pengaturan bot</a></div>
    <div class="panel settings-payment">
        <div class="form-content">
            <form method="get" action="{{ route('discord.join.index') }}">
                <label for="join-status">Status aplikasi</label>
                <select name="status" id="join-status">
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn secondary" type="submit">Tampilkan</button>
            </form>
        </div>
    </div>
    @forelse($applications as $application)
        <section class="panel settings-payment">
            <div class="panel-heading">
                <div><h2>Aplikasi #{{ $application->id }}</h2><p>Discord {{ $application->discord_user_id }} · {{ strtoupper($application->language) }} · Revisi {{ $application->version }}</p></div>
                <span class="subtle-chip">{{ $application->role_sync ?? $statuses[$application->status] }}</span>
            </div>
            <div class="form-content">
                <div><strong>Tujuan bergabung</strong><p>{{ $application->motivation }}</p></div>
                <div><strong>Minat dan kontribusi</strong><p>{{ $application->contribution }}</p></div>
                @if($application->review_note)
                    <div><strong>Catatan staf</strong><p>{{ $application->review_note }}</p></div>
                @endif
                @if($application->status === 'pending')
                    <form method="post" data-native-submit action="{{ route('discord.join.update', $application->id) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="version" value="{{ $application->version }}">
                        <label for="decision-{{ $application->id }}">Keputusan</label>
                        <select id="decision-{{ $application->id }}" name="decision" required>
                            <option value="">Pilih</option>
                            <option value="approved">Setujui</option>
                            <option value="revision">Minta revisi</option>
                            <option value="rejected">Tolak</option>
                        </select>
                        <label for="note-{{ $application->id }}">Catatan internal</label>
                        <textarea id="note-{{ $application->id }}" name="note" maxlength="500" rows="2"></textarea>
                        <button type="submit" class="btn primary">Simpan keputusan</button>
                    </form>
                @endif
            </div>
        </section>
    @empty
        <div class="panel settings-payment"><div class="form-content"><p>Belum ada aplikasi pada status ini.</p></div></div>
    @endforelse
    {{ $applications->links() }}
</x-layout>
