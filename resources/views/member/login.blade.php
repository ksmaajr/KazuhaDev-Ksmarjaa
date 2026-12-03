<x-auth-layout title="Member login · KazuhaDev">
    <header class="auth-header">
        <a class="brand" href="{{ route('home') }}" aria-label="KazuhaDev, beranda">
            <span class="brand__mark"><x-icon name="key" size="18"/></span>
            <span class="brand__name">KazuhaDev<small>MEMBER PORTAL</small></span>
        </a>
    </header>

    <main class="auth-main">
        <div class="auth-card">
            <div class="auth-card__head">
                <span class="auth-eyebrow">{{ __('Member Portal') }}</span>
                <h1 class="auth-title">{{ __('Selamat datang.') }}</h1>
                <p class="auth-desc">{{ __('Masukkan license key Anda untuk mengakses dashboard member.') }}</p>
            </div>

            <x-flash-messages/>

            <form method="post" action="{{ route('member.authenticate') }}" class="auth-form">
                @csrf
                <div class="auth-field">
                    <label class="auth-label" for="key">{{ __('License key') }}</label>
                    <div class="auth-input auth-input--icon auth-input--toggle @if($errors->has('key')) auth-input--error @endif">
                        <span class="auth-input__icon"><x-icon name="key" size="18"/></span>
                        <input id="key" name="key" type="password" placeholder="KF-XXXXXXXX-XXXXXXXX-XXXXXXXX-XXXXXXXX" maxlength="80" autocomplete="off" required data-auth-autofocus @if($errors->has('key')) aria-invalid="true" @endif>
                        <button type="button" class="auth-toggle" data-auth-toggle="key" aria-pressed="false" aria-label="{{ __('Tampilkan key') }}"><x-icon name="eye" size="18"/></button>
                    </div>
                    @error('key')<p class="auth-error">{{ $message }}</p>@enderror
                    <p class="auth-help"><x-icon name="info" size="13"/> {{ __('Gunakan key dari pembelian atau admin. Login portal tidak memulai masa berlaku lisensi.') }}</p>
                </div>

                <button type="submit" class="btn btn--primary btn--block auth-submit">{{ __('Masuk sebagai member') }}</button>
            </form>

            <div class="auth-alt">
                <p>{{ __('Belum memiliki license key?') }} <a href="{{ route('shop') }}">{{ __('Lihat paket lisensi') }}</a></p>
                <p><a href="{{ route('home') }}">{{ __('Kembali ke toko') }}</a></p>
            </div>
        </div>
    </main>

    <footer class="auth-footer">© {{ now()->year }} KazuhaDev · <a href="{{ route('home') }}">{{ __('Kembali ke toko') }}</a></footer>
</x-auth-layout>
