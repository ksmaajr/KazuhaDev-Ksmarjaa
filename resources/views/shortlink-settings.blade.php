<x-shortlink-admin title="Settings" description="Configure the shared Free Access providers and destinations.">
<div class="shortlink-settings-form" data-no-ui-icon>
    @if(session('success'))<div class="shortlink-message" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="shortlink-message" role="alert">{{ $errors->first() }}</div>@endif
    <section class="panel shortlink-card">
        <h2>Free Access configuration</h2>
        <form method="post" action="{{ route('shortlink.save') }}" data-shortlink-settings data-confirm="Save Free Access settings? Changing the API key or disabling Free Access will end active sessions.">
            @csrf @method('PATCH')
            <input type="hidden" name="enabled" value="0">
            <label class="shortlink-toggle"><span>Enable Free Access</span><input type="checkbox" role="switch" name="enabled" value="1" @checked(old('enabled', $settings?->enabled))></label>
            <p>Turn this off to hide the public Free Access page and revoke active sessions.</p>
            <label>Work.ink API key<input type="password" name="provider_api_key" maxlength="512" autocomplete="new-password" placeholder="{{ $settings?->provider_api_key ? 'Saved key is configured — leave blank to keep it' : 'Enter Work.ink API key' }}"></label>
            <p>The API key is stored encrypted and used to create and verify each package's Work.ink link.</p>
            <label>Discord invite URL <span class="muted">(shared by all packages)</span><input type="url" name="discord_invite_url" maxlength="255" value="{{ old('discord_invite_url', $settings?->discord_invite_url) }}" placeholder="https://discord.gg/..."></label>
            <p>One shared Discord invite is used for every Free Access package that requires a Discord membership checkpoint.</p>
            <label>Download URL <span class="muted">(shared by all packages)</span><input type="url" name="download_url" maxlength="2048" value="{{ old('download_url', $settings?->download_url) }}" placeholder="https://..."></label>
            <label>Download button label<input type="text" name="download_button" maxlength="40" value="{{ old('download_button', $settings?->download_button ?: 'Download') }}" required></label>
            <p>All Free Access packages use this download destination and button label. Package-specific checkpoint and duration settings remain separate.</p>
            <div class="shortlink-host-policy"><h3>Discord OAuth callback</h3><code>{{ route('shortlink.discord.callback') }}</code><p>Register this URL in your Discord application when using Discord membership verification.</p></div>
            <button type="submit" class="btn primary">Save settings</button>
        </form>
    </section>
</div>
</x-shortlink-admin>