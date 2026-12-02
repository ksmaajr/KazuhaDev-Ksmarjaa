<x-layout title="Join Applications" section="Discord Operations">
    <x-discord-ops-heading title="Join Applications" description="Review membership requests and check Community Member role assignment." icon="users">
        <a class="btn secondary" href="{{ route('discord.settings') }}"><x-icon name="settings" size="16"/> Bot Settings</a>
    </x-discord-ops-heading>
    <div class="panel settings-payment">
        <div class="form-content">
            <form class="discord-ops-inline-filter" method="get" action="{{ route('discord.join.index') }}">
                <div class="discord-ops-field">
                <label for="join-status">Status aplikasi</label>
                <select name="status" id="join-status">
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                </div>
                <button class="btn secondary" type="submit">Tampilkan</button>
            </form>
        </div>
    </div>
    @forelse($applications as $application)
        <section class="panel settings-payment discord-ops-application">
            <div class="panel-heading">
                <div><h2>Aplikasi #{{ $application->id }}</h2><p>Discord {{ $application->discord_user_id }} · {{ strtoupper($application->language) }} · Revisi {{ $application->version }}</p></div>
                <span class="subtle-chip">{{ $application->role_sync ?? $statuses[$application->status] }}</span>
            </div>
            <div class="form-content discord-ops-fields">
                <div class="discord-ops-answers">
                <div><strong>Tujuan bergabung</strong><p>{{ $application->motivation }}</p></div>
                <div><strong>Minat dan kontribusi</strong><p>{{ $application->contribution }}</p></div>
                @if($application->review_note)
                    <div><strong>Catatan staf</strong><p>{{ $application->review_note }}</p></div>
                @endif
                </div>
                @if($application->status === 'pending')
                    <form class="discord-ops-review-form" method="post" data-native-submit action="{{ route('discord.join.update', $application->id) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="version" value="{{ $application->version }}">
                        <div class="discord-ops-field"><label for="decision-{{ $application->id }}">Keputusan</label>
                        <select id="decision-{{ $application->id }}" name="decision" required>
                            <option value="">Pilih</option>
                            <option value="approved">Setujui</option>
                            <option value="revision">Minta revisi</option>
                            <option value="rejected">Tolak</option>
                        </select></div>
                        <div class="discord-ops-field"><label for="note-{{ $application->id }}">Catatan internal</label>
                        <textarea id="note-{{ $application->id }}" name="note" maxlength="500" rows="2"></textarea></div>
                        <button type="submit" class="btn primary"><x-icon name="check" size="16"/> Simpan keputusan</button>
                    </form>
                @endif
            </div>
        </section>
    @empty
        <div class="panel settings-payment"><div class="form-content"><p>Belum ada aplikasi pada status ini.</p></div></div>
    @endforelse
    {{ $applications->links() }}
</x-layout>
