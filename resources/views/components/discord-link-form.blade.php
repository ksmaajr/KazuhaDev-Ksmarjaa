@props(['scope', 'configured', 'linked'])
<div class="page-heading"><div><span class="eyebrow">DISCORD</span><h1>Tautkan akun Discord</h1><p>Izinkan Discord memverifikasi identitas Anda untuk command KazuhaDev.</p></div></div>
<section class="panel settings-payment">
    <div class="form-content">
        @if($linked)
            <p>Akun {{ $scope === 'member' ? 'member' : 'administrator' }} tertaut.</p>
            @if($scope === 'member')
                <p>Setelah role pelanggan tersinkron, channel member akan muncul di Discord.</p>
                <a class="btn primary" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ config('discord.member_panel.channel_id') }}">Buka dashboard Discord / Open Discord dashboard</a>
            @endif
            <form method="post" data-native-submit action="{{ route('discord.account.'.$scope.'.unlink') }}">@csrf @method('DELETE')<button class="btn secondary" type="submit">Lepaskan tautan</button></form>
        @elseif($configured)
            @if($scope === 'member')
                <p>License key sudah diverifikasi. Lanjutkan dengan akun Discord yang Anda gunakan di server KazuhaDev.</p>
            @endif
            <form method="post" data-native-submit action="{{ route('discord.account.'.$scope.'.authorize') }}">@csrf<button class="btn primary" type="submit">Lanjutkan dengan Discord</button></form>
        @else
            <p>Pengaitan menunggu konfigurasi aplikasi Discord.</p>
        @endif
    </div>
</section>
