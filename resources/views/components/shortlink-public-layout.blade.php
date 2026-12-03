<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Free Access · KazuhaDev.</title>
    <link rel="icon" href="{{ asset('kz-brand.webp') }}" type="image/webp">
    <x-theme-head/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="shortlink-public-page">
    <a href="#main" class="skip-link">Lewati navigasi</a>
    <header class="topbar admin-topbar" data-no-ui-icon>
        <div class="admin-topbar-context">
            <a href="{{ route('home') }}" aria-label="KazuhaDev">
                <img class="brand-mark admin-brand-mark kz-brand-image" src="{{ asset('kz-brand.webp') }}" width="35" height="35" alt="">
            </a>
            <div class="admin-topbar-title">
                <span>KazuhaDev</span>
                <strong>Free Access</strong>
            </div>
        </div>
        <div class="admin-topbar-actions">
            <div class="admin-topbar-controls">
                <x-shortlink-language/>
                <x-theme-toggle/>
            </div>
        </div>
    </header>
    <main id="main">
        <x-flash-messages/>
        {{ $slot }}
        <footer class="footer">
            <span>© {{ now()->year }} KazuhaDev.</span>
            <a href="{{ route('shop') }}"><x-shortlink-text en="License catalog" id="Katalog lisensi"/></a>
        </footer>
    </main>
    <x-feedback/>
</body>
</html>
