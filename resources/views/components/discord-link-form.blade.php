@props(['scope', 'configured', 'linked'])
<div class="page-heading"><div><span class="eyebrow">DISCORD</span><h1>Tautkan akun Discord</h1><p>Izinkan Discord memverifikasi identitas Anda untuk command KazuhaDev.</p></div></div>
<section class="panel settings-payment">
    <div class="form-content">
        @if($linked)
            <p>Akun {{ $scope === 'member' ? 'member' : 'administrator' }} tertaut.</p>
            <form method="post" data-native-submit action="{{ route('discord.account.'.$scope.'.unlink') }}">@csrf @method('DELETE')<button class="btn secondary" type="submit">Lepaskan tautan</button></form>
        @elseif($configured)
            <form method="post" data-native-submit action="{{ route('discord.account.'.$scope.'.authorize') }}">@csrf<button class="btn primary" type="submit">Lanjutkan dengan Discord</button></form>
        @else
            <p>Pengaitan menunggu konfigurasi aplikasi Discord.</p>
        @endif
    </div>
</section>
