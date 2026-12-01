<x-layout title="Publikasi Discord" section="Pengaturan">
    <div class="page-heading">
        <div><span class="eyebrow">DISCORD / PUBLICATIONS</span><h1>Publikasi Discord</h1><p>Kirim pengumuman, rilis, roadmap, atau status layanan ke kanal resmi.</p></div>
        <a class="btn secondary" href="{{ route('discord.settings') }}">Pengaturan bot</a>
    </div>
    <form method="post" data-native-submit action="{{ route('discord.publications.store') }}" class="payment-settings-form">
        @csrf
        <section class="panel settings-payment">
            <div class="panel-heading"><div><h2>Pesan publik</h2><p>Publikasi tampil dalam bahasa Indonesia dan Inggris.</p></div></div>
            <div class="form-content">
                <label for="publication-channel">Kanal tujuan</label>
                <select id="publication-channel" name="channel">@foreach($channels as $channel)<option value="{{ $channel }}" @selected(old('channel') === $channel)>#{{ $channel }}</option>@endforeach</select>
                <label for="publication-type">Jenis</label>
                <select id="publication-type" name="type">@foreach($types as $type)<option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select>
                <label for="publication-title">Judul</label>
                <input id="publication-title" name="title" maxlength="100" value="{{ old('title') }}" required>
                <label for="publication-id">Indonesia</label>
                <textarea id="publication-id" name="indonesian" maxlength="1500" rows="6" required>{{ old('indonesian') }}</textarea>
                <label for="publication-en">English</label>
                <textarea id="publication-en" name="english" maxlength="1500" rows="6" required>{{ old('english') }}</textarea>
                <label class="switch-field"><input type="checkbox" name="confirm" value="1" required><span>Saya sudah meninjau konten untuk publikasi umum.</span></label>
                <button class="btn primary" type="submit">Publikasikan ke Discord</button>
            </div>
        </section>
    </form>
</x-layout>
