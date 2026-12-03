<x-shortlink-admin title="Provider Settings" description="Configure the Work.ink connection for Free Access.">
    <div class="shortlink-settings-form" data-no-ui-icon>
        @if(session('success'))
            <div class="shortlink-message" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="shortlink-message" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="panel shortlink-card">
            <h2>Work.ink Provider</h2>
            <form method="post" action="{{ route('shortlink.save') }}" data-shortlink-settings data-confirm="Save provider settings? Changing the API key or disabling Free Access will end active sessions.">
                @csrf
                @method('PATCH')
                <input type="hidden" name="enabled" value="0">
                <label class="shortlink-toggle">
                    <span>Enable Free Access</span>
                    <input type="checkbox" role="switch" name="enabled" value="1" @checked(old('enabled', $settings?->enabled))>
                </label>
                <p>Turn this off to hide the public Free Access page and revoke active sessions.</p>

                <label>Work.ink API key
                    <input type="password" name="provider_api_key" maxlength="512" autocomplete="new-password" placeholder="{{ $settings?->provider_api_key ? 'Saved key is configured — leave blank to keep it' : 'Enter Work.ink API key' }}">
                </label>
                <p>The API key is stored encrypted. It is used to create and verify each package's own Work.ink link. Leave blank to keep the current key.</p>

                <div class="shortlink-host-policy">
                    <h3>Discord OAuth callback</h3>
                    <code>{{ route('shortlink.discord.callback') }}</code>
                    <p>Only needed if one or more packages use a Discord membership checkpoint.</p>
                </div>

                <button type="submit" class="btn primary">Save provider settings</button>
            </form>
        </section>

        <section class="panel shortlink-card">
            <h2>Free Access packages</h2>
            <p>Package name, visibility, checkpoint count, session duration, key validity, download destination, and optional Discord requirement are configured separately for each package.</p>
            <a class="btn primary" href="{{ route('shortlink.packages') }}">Manage packages</a>
        </section>
    </div>
</x-shortlink-admin>
