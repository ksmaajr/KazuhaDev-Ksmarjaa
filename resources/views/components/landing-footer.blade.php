@props(['whatsapp' => null, 'logoUrl' => null])
@php($brandLogo = $logoUrl ?: asset('images/brand/IMG_3671.PNG'))
<footer class="footer">
  <div class="container">
    <div class="footer__grid">
      <div class="footer__brand">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('KazuhaDev — back to home') }}"><img class="brand__img" src="{{ $brandLogo }}" alt="" width="110" height="32"><span class="brand__word">KazuhaDev</span></a>
        <p class="footer__desc">{{ __('Game access packages for Rules of Survival. Activation starts when your license key is first used.') }}</p>
        <a href="https://www.youtube.com/@KazuhaDev" class="footer__social" target="_blank" rel="noopener noreferrer" aria-label="{{ __('KazuhaDev on YouTube') }}"><x-icon name="youtube" size="17"/> {{ __('YouTube') }}</a>
      </div>
      <nav aria-label="{{ __('Footer navigation') }}">
        <h3 class="footer__title">{{ __('Navigation') }}</h3>
        <ul class="footer__links">
          <li><a href="{{ route('home') }}#beranda">{{ __('Home') }}</a></li>
          <li><a href="{{ route('home') }}#katalog">{{ __('Catalog') }}</a></li>
          <li><a href="{{ route('home') }}#cara-beli">{{ __('How to Buy') }}</a></li>
          <li><a href="{{ route('home') }}#faq">{{ __('FAQ') }}</a></li>
        </ul>
      </nav>
      <div>
        <h3 class="footer__title">{{ __('Support & Legal') }}</h3>
        @if($whatsapp)
          <a href="https://wa.me/{{ $whatsapp }}" class="footer__wa" target="_blank" rel="noopener noreferrer"><x-icon name="message" size="16"/> WhatsApp Admin</a>
        @else
          <p class="footer__desc">{{ __('Contact admin via the member portal for assistance.') }}</p>
        @endif
        <ul class="footer__links footer__legal">
          <li><a href="{{ route('terms') }}">{{ __('Terms of Service') }}</a></li>
        </ul>
      </div>
    </div>
    <div class="footer__bottom">
      <span>&copy; {{ now()->year }} KazuhaDev Store. {{ __('All rights reserved.') }}</span>
      <span>{{ __('License duration starts at first activation.') }}</span>
    </div>
  </div>
</footer>
