<x-shortlink-admin title="Settings" description="Configure Work.ink verification and FREE download access." description-id="Atur verifikasi Work.ink dan akses unduhan GRATIS.">
    <form method="post" action="{{ route('shortlink.save') }}" class="shortlink-settings-form" data-no-ui-icon data-shortlink-settings data-confirm="Save the configuration? Changes to the provider or download URL end existing Free Access sessions.">
        @csrf @method('PATCH')
        <nav class="shortlink-section-nav" aria-label="Settings sections" data-no-ui-icon>
            @foreach(['provider' => 'Provider','checkpoints' => 'Checkpoints','keys' => 'Access Keys','download' => 'Download','session' => 'Session','security' => 'Security'] as $section => $label)
                <a href="#shortlink-{{ $section }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="shortlink-admin-grid">
            <section class="panel shortlink-card" id="shortlink-provider">
                <h2>Provider</h2>
                <input type="hidden" name="enabled" value="0">
                <label class="shortlink-toggle">
                    <x-shortlink-text en="Enable Free Access" id="Aktifkan Free Access"/>
                    <input type="checkbox" role="switch" name="enabled" value="1" @checked(old('enabled', $settings?->enabled))>
                </label>
                <p><x-shortlink-text en="Turn off Free Access to hide the public page and end active sessions." id="Matikan Free Access untuk menyembunyikan halaman publik dan mengakhiri sesi aktif."/></p>
                <label>Work.ink API key <input type="password" name="provider_api_key" maxlength="512" autocomplete="new-password" placeholder="{{ $settings?->provider_api_key ? '••••••••••••' : '' }}"></label>
                <p><x-shortlink-text en="Leave the key blank to keep the saved credential." id="Kosongkan key untuk memakai kredensial yang tersimpan."/></p>
                @if($settings?->provider_link_url && $settings?->provider_link_id)
                    <div class="shortlink-host-policy">
                        <h3><x-shortlink-text en="Work.ink link" id="Link Work.ink"/></h3>
                        <code>{{ $settings->provider_link_url }}</code>
                        <p>Link ID: {{ $settings->provider_link_id }}</p>
                    </div>
                @else
                    <p><x-shortlink-text en="Work.ink generates the link and ID when you enable Free Access and save." id="Work.ink membuat link dan ID saat Free Access diaktifkan dan pengaturan disimpan."/></p>
                @endif
            </section>
            <section class="panel shortlink-card" id="shortlink-checkpoints">
                <h2>Checkpoints</h2>
                @foreach([
                    ['ticket_checkpoints', 'Checkpoints required for the key', 'Jumlah checkpoint untuk key', 1, 1],
                    ['download_checkpoints', 'Additional checkpoints for download', 'Checkpoint tambahan untuk unduhan', 0, 0],
                ] as [$field, $en, $id, $min, $default])
                    @php($value = max($min, min(20, (int) old($field, $settings?->{$field} ?? $default))))
                    <div class="shortlink-range" data-shortlink-range>
                        <div class="shortlink-card-title">
                            <label for="shortlink-{{ $field }}"><x-shortlink-text :en="$en" :id="$id"/></label>
                            <output for="shortlink-{{ $field }}">{{ $value }}</output>
                        </div>
                        <input type="range" id="shortlink-{{ $field }}" name="{{ $field }}" min="{{ $min }}" max="20" step="1" value="{{ $value }}">
                        <div class="shortlink-card-title" aria-hidden="true"><small>{{ $min }}</small><small>20</small></div>
                    </div>
                @endforeach
                <p><x-shortlink-text en="A value of zero unlocks the download when the key is issued." id="Nilai nol membuka unduhan saat key terbit."/></p>
            </section>
            <section class="panel shortlink-card" id="shortlink-keys">
                <h2>Access Keys</h2>
                <label><x-shortlink-text en="Default recipient" id="Nama penerima default"/><input maxlength="100" required name="default_name" value="{{ old('default_name', $settings?->default_name ?? 'Free User') }}"></label>
                <label><x-shortlink-text en="Package name" id="Nama paket"/><input maxlength="100" required name="package_name" value="{{ old('package_name', $settings?->package_name ?? 'Free 1 Day') }}"></label>
                <x-duration-picker id="shortlink-ticket-duration" name="ticket_duration" label="Access key validity" :seconds="($settings?->ticket_minutes ?? 1440) * 60" :restore="true" :min-minutes="5" :max-hours="168" :days="[1,3,7]"/>
            </section>
            <section class="panel shortlink-card" id="shortlink-download">
                <h2>Download</h2>
                <label><x-shortlink-text en="Custom HTTPS URL" id="URL HTTPS kustom"/><input type="url" name="download_url" maxlength="2048" value="{{ old('download_url', $settings?->download_url) }}"></label>
                <label><x-shortlink-text en="Application name" id="Nama aplikasi"/><input name="application_name" maxlength="100" value="{{ old('application_name', $settings?->application_name) }}"></label>
                <label><x-shortlink-text en="Version" id="Versi"/><input name="application_version" maxlength="60" value="{{ old('application_version', $settings?->application_version) }}"></label>
                <label><x-shortlink-text en="Button label" id="Teks tombol"/><input required name="download_button" maxlength="40" value="{{ old('download_button', $settings?->download_button ?? 'Download') }}"></label>
            </section>
            <section class="panel shortlink-card" id="shortlink-session">
                <h2>Session</h2>
                <x-duration-picker id="shortlink-session-duration" name="session_duration" label="Session validity" :seconds="($settings?->session_minutes ?? 1440) * 60" :restore="true" :min-minutes="5" :max-hours="168" :days="[1,3,7]"/>
                <p><x-shortlink-text en="Visitors resume progress in the same browser while their session remains valid." id="Pengunjung melanjutkan progres di browser yang sama selama sesi berlaku."/></p>
            </section>
            <section class="panel shortlink-card" id="shortlink-security">
                <h2>Security</h2>
                <div class="shortlink-host-policy">
                    <h3><x-shortlink-text en="Approved download hosts" id="Host unduhan yang diizinkan"/></h3>
                    @if($downloadHosts)
                        <ul class="shortlink-host-list">
                            @foreach($downloadHosts as $host)
                                <li><code>{{ $host }}</code></li>
                            @endforeach
                        </ul>
                    @else
                        <p><x-shortlink-text en="No hosts configured. Set this variable in the server environment:" id="Belum ada host yang diatur. Isi variabel ini di environment server:"/></p>
                        <code>SHORTLINK_DOWNLOAD_HOSTS</code>
                    @endif
                </div>
            </section>
        </div>
        <div class="shortlink-save">
            <div class="shortlink-save-status" role="status">
                <span hidden data-shortlink-dirty><x-shortlink-text en="Unsaved changes" id="Belum disimpan"/></span>
            </div>
            <button type="submit" class="btn primary"><x-icon name="check" size="16"/> <x-shortlink-text en="Save settings" id="Simpan pengaturan"/></button>
        </div>
    </form>
</x-shortlink-admin>
