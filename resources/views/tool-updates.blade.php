<x-layout title="Tools Updates" section="Discord Operations">
    <x-discord-ops-heading title="Tools Updates" description="Publish a release or maintenance notice for a specific game and tools version." icon="gamepad">
        <a class="btn secondary" href="{{ route('games.index') }}"><x-icon name="settings" size="16"/> Game configuration</a>
    </x-discord-ops-heading>

    @if($games->isEmpty())
        <section class="panel"><div class="panel-heading"><div><h2>No games configured</h2><p>Add a game in Game Configuration before creating an update.</p></div></div></section>
    @else
        @php($selected = $games->firstWhere('id', (int) old('game_id', $selectedGame)) ?? $games->first())
        <form class="discord-ops-grid" method="post" action="{{ route('tools.updates.store') }}" data-native-submit data-tools-update>
            @csrf
            <input type="hidden" name="request_id" value="{{ old('request_id', (string) Illuminate\Support\Str::uuid()) }}">
            <section class="panel settings-payment">
                <div class="panel-heading"><div><h2>Update details</h2><p>Choose the affected version and explain what members need to know.</p></div></div>
                <div class="form-content discord-ops-fields">
                    <div class="discord-ops-pair">
                        <div class="discord-ops-field"><label for="tools-game">Game</label><select id="tools-game" name="game_id" required>@foreach($games as $game)<option value="{{ $game->id }}" data-version="{{ $game->release_version }}" data-versions="{{ json_encode($versions[$game->id] ?? []) }}" @selected($game->id === $selected->id)>{{ $game->name }}</option>@endforeach</select></div>
                        <div class="discord-ops-field"><label for="tools-version">Tools version</label><input id="tools-version" name="version" list="tools-versions" maxlength="50" value="{{ old('version', $selected->release_version) }}" required><datalist id="tools-versions"></datalist><small>Choose a recent version or enter a new one.</small></div>
                    </div>
                    <div class="discord-ops-field"><label for="tools-type">Update type</label><select id="tools-type" name="type"><option value="maintenance" @selected(old('type') === 'maintenance')>Maintenance</option><option value="release" @selected(old('type') === 'release')>New Release</option><option value="restored" @selected(old('type') === 'restored')>Service Restored</option></select></div>
                    <div class="discord-ops-field"><label for="tools-title">Title</label><input id="tools-title" name="title" maxlength="100" value="{{ old('title') }}" placeholder="Example: Version 2.4 maintenance" required></div>
                    <div class="discord-ops-field"><label for="tools-details">Details</label><textarea id="tools-details" name="details" rows="6" maxlength="1200" placeholder="Explain what is changing and what members should do." required>{{ old('details') }}</textarea></div>
                    <div class="discord-ops-field"><label for="tools-impact">Expected impact <small>Optional</small></label><textarea id="tools-impact" name="impact" rows="2" maxlength="400" placeholder="Example: Access may be interrupted during the maintenance window.">{{ old('impact') }}</textarea></div>
                    <div class="discord-ops-pair">
                        <div class="discord-ops-field"><label for="tools-start">Start <small>WIB, optional</small></label><input id="tools-start" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"></div>
                        <div class="discord-ops-field"><label for="tools-end">End <small>WIB, optional</small></label><input id="tools-end" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}"></div>
                    </div>
                </div>
            </section>
            <aside class="panel settings-payment discord-ops-preview">
                <div class="panel-heading"><div><h2>Discord preview</h2><p data-tools-destination>{{ old('type') === 'release' ? '#latest-releases' : '#service-status' }}</p></div></div>
                <div class="form-content discord-ops-fields">
                    <div class="discord-ops-card">
                        <span class="eyebrow" data-tools-kind>{{ old('type') === 'release' ? 'New Release' : (old('type') === 'restored' ? 'Service Restored' : 'Maintenance') }}</span>
                        <h3 data-tools-title>{{ old('title') ?: 'Update title' }}</h3>
                        <p class="discord-ops-meta" data-tools-identity>{{ $selected->name }} · {{ old('version', $selected->release_version) ?: 'Version pending' }}</p>
                        <p data-tools-details>{{ old('details') ?: 'Your update details appear here.' }}</p>
                        <small data-tools-window></small>
                    </div>
                    <p class="field-help">Releases update the current version and publish to #latest-releases. Maintenance and restored updates publish to #service-status. Delivery runs after the update is saved.</p>
                    <label class="switch-field"><input name="confirm" type="checkbox" value="1" required><span>I reviewed this public announcement.</span></label>
                    <button class="btn primary" type="submit"><x-icon name="bell" size="16"/> Save and Publish</button>
                </div>
            </aside>
        </form>
    @endif

    <section class="panel discord-ops-history">
        <div class="panel-heading"><div><h2>Delivery history</h2><p>Check whether Discord received each saved update.</p></div></div>
        <div class="discord-ops-list">
            @forelse($updates as $update)
                <article class="discord-ops-row">
                    <div><strong>{{ $update->metadata['title'] }}</strong><small>{{ $update->metadata['game'] }} · {{ $update->metadata['version'] }} · {{ $update->created_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small></div>
                    <span class="discord-ops-status" data-status="{{ $update->delivery_status ?? 'queued' }}">{{ ucfirst($update->delivery_status ?? 'queued') }}</span>
                    @if($update->message_id)
                        <a class="btn secondary compact" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ \App\Http\Controllers\DiscordPublicationController::CHANNELS[$update->metadata['type'] === 'release' ? 'latest-releases' : 'service-status'] }}/{{ $update->message_id }}">View on Discord</a>
                    @endif
                </article>
            @empty
                <p class="discord-ops-empty">No tools updates have been published yet.</p>
            @endforelse
        </div>
        {{ $updates->withQueryString()->links() }}
    </section>
</x-layout>
