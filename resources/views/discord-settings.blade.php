<x-layout title="Pengaturan Discord" section="Pengaturan">
    <div class="page-heading">
        <div><span class="eyebrow">INTEGRATIONS / DISCORD</span><h1>Bot Discord</h1><p>Kelola command guild dan notifikasi pembayaran KazuhaDev.</p></div>
        <span class="subtle-chip">{{ $enabled ? 'Notifikasi aktif' : 'Notifikasi nonaktif' }}</span>
    </div>

    <form method="post" data-native-submit action="{{ route('discord.settings.update') }}" class="payment-settings-form">
        @csrf
        @method('PUT')
        <div class="payment-environments">
            <section class="panel settings-payment">
                <div class="panel-heading"><div><h2>Koneksi bot</h2><p>Gunakan aplikasi Discord KazuhaDev yang sudah ada.</p></div><x-icon name="settings"/></div>
                <div class="form-content">
                    <label for="discord-token">Token bot</label>
                    <input id="discord-token" name="discord_bot_token" type="password" maxlength="256" autocomplete="new-password" placeholder="{{ $tokenConfigured ? 'Dikonfigurasi · kosongkan untuk mempertahankan' : 'Belum dikonfigurasi' }}">
                    <label for="discord-public-key">Public key aplikasi</label>
                    <input id="discord-public-key" name="public_key" type="text" maxlength="64" autocomplete="off" value="{{ old('public_key', $publicKey) }}">
                    <label for="discord-oauth-secret">OAuth2 Client Secret</label>
                    <input id="discord-oauth-secret" name="discord_oauth_client_secret" type="password" maxlength="256" autocomplete="new-password" placeholder="{{ $oauthConfigured ? 'Dikonfigurasi · kosongkan untuk mempertahankan' : 'Belum dikonfigurasi' }}">
                    <p class="field-help">Daftarkan Redirect URI ini pada Discord Developer Portal → OAuth2.</p>
                    <div class="endpoint-compact"><code>{{ route('discord.account.member.callback') }}</code></div>
                    <div class="endpoint-compact"><code>{{ route('discord.account.admin.callback') }}</code></div>
                    <label>Interactions Endpoint URL</label>
                    <div class="endpoint-compact"><code>{{ route('discord.interactions') }}</code></div>
                    <p class="field-help">Setelah penyimpanan, daftarkan URL ini di Discord Developer Portal dan tunggu verifikasi sebelum sinkronisasi command.</p>
                </div>
            </section>

            <section class="panel settings-payment">
                <div class="panel-heading"><div><h2>Notifikasi pembayaran</h2><p>Gunakan ID kanal privat di Business Intelligence.</p></div><x-icon name="wallet"/></div>
                <div class="form-content">
                    <label for="discord-production">ID 💳 payment-events</label>
                    <input id="discord-production" name="production" inputmode="numeric" maxlength="20" value="{{ old('production', $production) }}">
                    <label for="discord-sandbox">ID 🧪 sandbox-payments</label>
                    <input id="discord-sandbox" name="sandbox" inputmode="numeric" maxlength="20" value="{{ old('sandbox', $sandbox) }}">
                    <label class="switch-field"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled))><span>Aktifkan notifikasi untuk event pembayaran baru</span></label>
                    <p class="field-help">Simulasi dikirim ke sandbox. Catatan pembayaran tetap diproses di website bila Discord tidak tersedia.</p>
                </div>
            </section>
        </div>
        <section class="panel settings-payment">
            <div class="panel-heading"><div><h2>Join Application</h2><p>Permohonan untuk Community Member melalui /join.</p></div><a class="btn secondary" href="{{ route('discord.join.index') }}">Antrean review</a></div>
            <div class="form-content">
                <label class="switch-field"><input type="checkbox" name="join_enabled" value="1" @checked(old('join_enabled', $joinEnabled))><span>Buka pendaftaran anggota</span></label>
                <p class="field-help">Review dilakukan administrator. Role disinkronkan setelah persetujuan.</p>
            </div>
        </section>
        <section class="panel settings-payment">
            <div class="panel-heading"><div><h2>Support Center</h2><p>Tiket Discord dengan kanal privat, claim, dan prioritas.</p></div></div>
            <div class="form-content">
                <label class="switch-field"><input type="checkbox" name="tickets_enabled" value="1" @checked(old('tickets_enabled', $ticketsEnabled))><span>Aktifkan /ticket</span></label>
            </div>
        </section>
        <div class="settings-save"><button class="btn primary" type="submit">Simpan pengaturan <x-icon name="check" size="17"/></button></div>
    </form>

    <section class="panel settings-payment">
        <div class="panel-heading"><div><h2>Operasi bot</h2><a href="{{ route('discord.publications.create') }}">Publikasi Discord</a><a href="{{ route('discord.account.admin') }}">Tautkan identitas admin</a><p>Uji koneksi, sinkronkan command, dan lihat status pengiriman.</p></div></div>
        <div class="form-content">
            <span class="muted">Terkirim {{ $results['sent'] ?? 0 }} · Retry {{ $results['retry'] ?? 0 }} · Perlu ditinjau {{ ($results['failed'] ?? 0) + ($results['uncertain'] ?? 0) + ($results['sending'] ?? 0) }}</span>
            <form method="post" data-native-submit action="{{ route('discord.settings.test') }}">@csrf<button class="btn" type="submit">Verifikasi kanal dan kirim TEST</button></form>
            <form method="post" data-native-submit action="{{ route('discord.settings.commands') }}">@csrf<button class="btn" type="submit">Sinkronkan slash command</button></form>
        </div>
    </section>
</x-layout>
