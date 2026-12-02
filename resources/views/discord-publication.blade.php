<x-layout title="Publications" section="Discord Operations">
    <x-discord-ops-heading title="Publications" description="Prepare announcements, roadmap updates, and service notices for an official Discord channel." icon="megaphone">
        <a class="btn secondary" href="{{ route('discord.settings') }}"><x-icon name="settings" size="16"/> Bot Settings</a>
    </x-discord-ops-heading>
    <form method="post" data-native-submit data-discord-publication action="{{ route('discord.publications.store') }}" class="discord-ops-grid">
        @csrf
        <section class="panel settings-payment">
            <div class="panel-heading"><div><h2>Compose message</h2><p>Choose where to publish, then write both language versions.</p></div></div>
            <div class="form-content discord-ops-fields">
                <div class="discord-ops-pair">
                    <div class="discord-ops-field"><label for="publication-channel">Destination</label><select id="publication-channel" name="channel">@foreach($channels as $channel)<option value="{{ $channel }}" @selected(old('channel') === $channel)>#{{ $channel }}</option>@endforeach</select></div>
                    <div class="discord-ops-field"><label for="publication-type">Publication type</label><select id="publication-type" name="type">@foreach($types as $type)<option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
                </div>
                <div class="discord-ops-field"><label for="publication-title">Title</label><input id="publication-title" name="title" maxlength="100" value="{{ old('title') }}" required></div>
                <div class="discord-ops-field"><label for="publication-en">English</label><textarea id="publication-en" name="english" maxlength="1500" rows="5" required>{{ old('english') }}</textarea></div>
                <div class="discord-ops-field"><label for="publication-id">Indonesian</label><textarea id="publication-id" name="indonesian" maxlength="1500" rows="5" required>{{ old('indonesian') }}</textarea></div>
            </div>
        </section>
        <aside class="panel settings-payment discord-ops-preview">
            <div class="panel-heading"><div><h2>Discord preview</h2><p data-publication-target>#{{ old('channel', $channels[0]) }}</p></div></div>
            <div class="form-content discord-ops-fields">
                <div class="discord-ops-card" data-publication-card>
                    <span class="eyebrow" data-publication-type>{{ ucfirst(old('type', $types[0])) }}</span>
                    <h3 data-publication-title>{{ old('title') ?: 'Publication title' }}</h3>
                    <div><strong>English</strong><p data-publication-english>{{ old('english') ?: 'Your English message appears here.' }}</p></div>
                    <div><strong>Indonesian</strong><p data-publication-indonesian>{{ old('indonesian') ?: 'Your Indonesian message appears here.' }}</p></div>
                </div>
                <label class="switch-field"><input type="checkbox" name="confirm" value="1" required><span>I reviewed both versions for public posting.</span></label>
                <button class="btn primary" type="submit"><x-icon name="megaphone" size="16"/> Publish to Discord</button>
            </div>
        </aside>
    </form>
</x-layout>
