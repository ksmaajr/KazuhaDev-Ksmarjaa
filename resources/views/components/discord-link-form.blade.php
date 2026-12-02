@props(['scope', 'configured', 'linked'])
@if($scope === 'member')
    <div class="page-heading"><div><span class="eyebrow">DISCORD</span><h1>Tautkan akun Discord</h1><p>Izinkan Discord memverifikasi identitas Anda untuk command KazuhaDev.</p></div></div>
@endif
<section class="panel settings-payment">
    @if($scope === 'admin')
        <div class="panel-heading"><div><h2>Connection status</h2><p>Staff access also requires the applicable Discord role.</p></div><span class="discord-ops-status" data-status="{{ $linked ? 'sent' : 'queued' }}">{{ $linked ? 'Connected' : ($configured ? 'Ready to connect' : 'Setup required') }}</span></div>
    @endif
    <div @class(['form-content', 'discord-ops-fields' => $scope === 'admin'])>
        @if($linked)
            <p>{{ $scope === 'member' ? 'Akun member tertaut.' : 'Your Discord account is connected.' }}</p>
            @if($scope === 'member')
                <p>Setelah role pelanggan tersinkron, channel member akan muncul di Discord.</p>
                <a class="btn primary" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ config('discord.member_panel.channel_id') }}">Buka dashboard Discord / Open Discord dashboard</a>
            @endif
            <form method="post" data-native-submit action="{{ route('discord.account.'.$scope.'.unlink') }}">@csrf @method('DELETE')<button class="btn secondary" type="submit">{{ $scope === 'admin' ? 'Disconnect Discord' : 'Lepaskan tautan' }}</button></form>
        @elseif($configured)
            @if($scope === 'member')
                <p>License key sudah diverifikasi. Lanjutkan dengan akun Discord yang Anda gunakan di server KazuhaDev.</p>
            @endif
            <form method="post" data-native-submit action="{{ route('discord.account.'.$scope.'.authorize') }}">@csrf<button class="btn primary" type="submit"><x-icon name="link" size="16"/> {{ $scope === 'admin' ? 'Continue with Discord' : 'Lanjutkan dengan Discord' }}</button></form>
        @else
            <p>{{ $scope === 'member' ? 'Pengaitan menunggu konfigurasi aplikasi Discord.' : 'Configure the OAuth2 Client Secret in Bot Settings before connecting.' }}</p>
        @endif
    </div>
</section>
