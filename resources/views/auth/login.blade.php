<x-auth-layout title="Masuk · KazuhaDev">
    <header class="auth-header">
        <a class="brand" href="{{ route('home') }}" aria-label="KazuhaDev, beranda">
            <span class="brand__mark"><x-icon name="lock" size="18"/></span>
            <span class="brand__name">KazuhaDev<small>ADMIN WORKSPACE</small></span>
        </a>
    </header>

    <main class="auth-main">
        <div class="auth-card">
            <div class="auth-card__head">
                <span class="auth-eyebrow">{{ __('Admin sign in') }}</span>
                <h1 class="auth-title">{{ __('Selamat datang.') }}</h1>
                <p class="auth-desc">{{ __('Masuk untuk melanjutkan ke workspace Anda.') }}</p>
            </div>

            <x-flash-messages/>

            <form method="post" action="{{ route('login.store') }}" class="auth-form">
                @csrf
                <div class="auth-field">
                    <label class="auth-label" for="email">{{ __('Alamat email') }}</label>
                    <div class="auth-input auth-input--icon @if($errors->has('email')) auth-input--error @endif">
                        <span class="auth-input__icon"><x-icon name="users" size="18"/></span>
                        <input id="email" name="email" type="email" placeholder="admin@domain.com" value="{{ old('email') }}" autocomplete="username" maxlength="255" required data-auth-autofocus @if($errors->has('email')) aria-invalid="true" @endif>
                    </div>
                    @error('email')<p class="auth-error">{{ $message }}</p>@enderror
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">{{ __('Password') }}</label>
                    <div class="auth-input auth-input--icon auth-input--toggle @if($errors->has('password')) auth-input--error @endif">
                        <span class="auth-input__icon"><x-icon name="lock" size="18"/></span>
                        <input id="password" name="password" type="password" placeholder="{{ __('Masukkan password Anda') }}" autocomplete="current-password" maxlength="255" required @if($errors->has('password')) aria-invalid="true" @endif>
                        <button type="button" class="auth-toggle" data-auth-toggle="password" aria-pressed="false" aria-label="{{ __('Tampilkan password') }}"><x-icon name="eye" size="18"/></button>
                    </div>
                    @error('password')<p class="auth-error">{{ $message }}</p>@enderror
                </div>

                <div class="auth-row">
                    <label class="auth-checkbox"><input type="checkbox" name="remember" value="1" @checked(old('remember'))>{{ __('Ingat saya selama 30 hari') }}</label>
                </div>

                <button type="submit" class="btn btn--primary btn--block auth-submit">{{ __('Masuk ke dashboard') }}</button>
            </form>

            <div class="auth-alt">
                <p>{{ __('Masuk dengan license key?') }} <a href="{{ route('member.login') }}">{{ __('Buka member portal') }}</a></p>
                <p><a href="{{ route('home') }}">{{ __('Kembali ke toko') }}</a></p>
            </div>
        </div>
    </main>

    <footer class="auth-footer">© {{ now()->year }} KazuhaDev · <a href="{{ route('home') }}">{{ __('Kembali ke toko') }}</a></footer>
</x-auth-layout>
