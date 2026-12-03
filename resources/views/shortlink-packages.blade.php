<x-shortlink-admin title="Free Access Packages" description="Create and manage independent access packages.">
    <div class="shortlink-settings-form" data-no-ui-icon>
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
        <section class="panel shortlink-card">
            <h2>Create package</h2>
            <p>Each package gets its own Work.ink verification link, checkpoint count, session duration, and key validity.</p>
            <form method="post" action="{{ route('shortlink.packages.store') }}">
                @csrf
                <label>Package name <input name="name" required maxlength="100" placeholder="Free 1 Day"></label>
                <label>Recipient name <input name="default_name" required maxlength="100" value="Free User"></label>
                <label>Ticket checkpoints <input type="number" name="ticket_checkpoints" min="1" max="20" value="1" required></label>
                <label>Download checkpoints <input type="number" name="download_checkpoints" min="0" max="20" value="0" required></label>
                <label>Session duration (minutes) <input type="number" name="session_minutes" min="5" max="10080" value="1440" required></label>
                <label>Key validity (minutes) <input type="number" name="ticket_minutes" min="5" max="10080" value="1440" required></label>
                <label>Download URL <input type="url" name="download_url" required placeholder="https://..."></label>
                <label>Application name <input name="application_name" maxlength="100"></label>
                <label>Application version <input name="application_version" maxlength="60"></label>
                <label>Download button label <input name="download_button" maxlength="40" value="Download" required></label>
                <label>Discord invite (optional) <input type="url" name="discord_invite_url" placeholder="https://discord.gg/..."></label>
                <button type="submit" class="btn btn-primary">Create package</button>
            </form>
        </section>
        <section class="panel shortlink-card">
            <h2>Existing packages</h2>
            @forelse($packages as $package)
                <details class="shortlink-package-editor">
                    <summary><strong>{{ $package->name }}</strong> · {{ $package->enabled ? 'Visible' : 'Hidden' }}</summary>
                    <form method="post" action="{{ route('shortlink.packages.update', $package) }}">
                        @csrf @method('PUT')
                        <label>Package name <input name="name" required maxlength="100" value="{{ $package->name }}"></label>
                        <label>Recipient name <input name="default_name" required maxlength="100" value="{{ $package->default_name }}"></label>
                        <label>Ticket checkpoints <input type="number" name="ticket_checkpoints" min="1" max="20" value="{{ $package->ticket_checkpoints }}" required></label>
                        <label>Download checkpoints <input type="number" name="download_checkpoints" min="0" max="20" value="{{ $package->download_checkpoints }}" required></label>
                        <label>Session duration (minutes) <input type="number" name="session_minutes" min="5" max="10080" value="{{ $package->session_minutes }}" required></label>
                        <label>Key validity (minutes) <input type="number" name="ticket_minutes" min="5" max="10080" value="{{ $package->ticket_minutes }}" required></label>
                        <label>Download URL <input type="url" name="download_url" required value="{{ $package->download_url }}"></label>
                        <label>Application name <input name="application_name" maxlength="100" value="{{ $package->application_name }}"></label>
                        <label>Application version <input name="application_version" maxlength="60" value="{{ $package->application_version }}"></label>
                        <label>Download button label <input name="download_button" maxlength="40" required value="{{ $package->download_button }}"></label>
                        <label>Discord invite <input type="url" name="discord_invite_url" value="{{ $package->discord_invite_url }}"></label>
                        <button type="submit" class="btn btn-primary">Save package</button>
                    </form>
                    <div class="shortlink-package-actions">
                        <form method="post" action="{{ route('shortlink.packages.toggle', $package) }}">@csrf
                            <button type="submit" class="btn btn-secondary">{{ $package->enabled ? 'Hide package' : 'Show package' }}</button>
                        </form>
                        <form method="post" action="{{ route('shortlink.packages.destroy', $package) }}" onsubmit="return confirm('Delete this package? Existing sessions, keys and Work.ink links will remain untouched.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger">Delete package</button>
                        </form>
                    </div>
                    <small>Work.ink link ID: {{ $package->provider_link_id }}</small>
                </details>
            @empty
                <p>No packages yet. Create your first package above.</p>
            @endforelse
        </section>
        <p><a href="{{ route('shortlink.settings') }}">Back to provider settings</a></p>
    </div>
</x-shortlink-admin>
