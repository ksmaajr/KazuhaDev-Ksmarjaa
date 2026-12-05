@props(['items', 'kind', 'headingId'])
@php
    $isIndonesian = app()->getLocale() === 'id';
    $previousLabel = $kind === 'image' ? __('Previous image') : ($isIndonesian ? 'Video sebelumnya' : 'Previous video');
    $nextLabel = $kind === 'image' ? __('Next image') : ($isIndonesian ? 'Video berikutnya' : 'Next video');
    $single = $items->count() < 2;
@endphp
<div class="landing-media-stack" data-landing-stack data-kind="{{ $kind }}" data-single="{{ $single ? 'true' : 'false' }}" role="region" aria-roledescription="carousel" aria-labelledby="{{ $headingId }}" aria-describedby="{{ $kind }}-stack-instructions" tabindex="0">
  <p class="landing-media-stack__instructions visually-hidden" id="{{ $kind }}-stack-instructions">
    <span class="landing-media-stack__instructions--vertical">{{ $isIndonesian ? 'Gunakan tombol panah, indikator, atau usap ke atas dan bawah untuk berpindah. Shift dan roda mouse juga dapat digunakan.' : 'Use the arrow keys, navigation buttons, or swipe up and down to browse. Shift and the mouse wheel also navigate.' }}</span>
    <span class="landing-media-stack__instructions--horizontal">{{ $isIndonesian ? 'Gunakan tombol panah kiri dan kanan, indikator, atau usap ke kiri dan kanan untuk berpindah. Shift dan roda mouse juga dapat digunakan.' : 'Use the left and right arrow keys, navigation buttons, or swipe left and right to browse. Shift and the mouse wheel also navigate.' }}</span>
  </p>
  <button type="button" class="landing-media-stack__hint landing-media-stack__hint--up" data-stack-next aria-label="{{ $nextLabel }}" @disabled($single)>
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 14 7-7 7 7M5 21l7-7 7 7"/></svg>
    <span>{{ $isIndonesian ? 'Usap ke atas' : 'Swipe up' }}</span>
  </button>
  <div class="landing-media-stack__rail">
    <button type="button" class="landing-media-stack__arrow landing-media-stack__arrow--previous" data-stack-previous aria-label="{{ $previousLabel }}" @disabled($single)><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></button>
    <div class="landing-media-stack__stage" data-stack-stage>
      @foreach([-2, -1, 1, 2] as $depth)
      <div class="landing-media-card landing-media-card--echo" data-stack-echo="{{ $depth }}" style="--landing-offset:{{ $depth }};--landing-scale:{{ 1 - abs($depth) * 0.07 }};--landing-opacity:{{ abs($depth) === 1 ? '0.64' : '0.32' }};--landing-layer:{{ 10 - abs($depth) * 2 }}" aria-hidden="true">
        <img src="{{ $items->first()['poster'] }}" alt="" width="1280" height="720" loading="lazy" decoding="async" draggable="false">
      </div>
      @endforeach
      @foreach($items as $index => $item)
      <article class="landing-media-card {{ $index === 0 ? 'is-active' : '' }}" data-stack-card data-media-title="{{ $item['title'] }}" data-poster="{{ $item['poster'] }}" id="landing-{{ $kind }}-{{ $index }}" role="group" aria-roledescription="slide" aria-label="{{ $index + 1 }} / {{ $items->count() }} — {{ $item['title'] }}" @if($index !== 0) aria-hidden="true" inert @endif>
        @if($item['type'] === 'image')
        <button type="button" class="landing-media-card__image" data-lightbox-src="{{ $item['src'] }}" aria-label="{{ __('Zoom in') }} — {{ $item['title'] }}">
          <img src="{{ $item['src'] }}" alt="{{ $item['title'] }}" width="{{ $item['width'] }}" height="{{ $item['height'] }}" loading="lazy" decoding="async" draggable="false">
          <span class="landing-media-card__zoom" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg></span>
          @if($item['placeholder'])<span class="landing-media-card__badge">{{ __('Temporary illustration') }}</span>@endif
        </button>
        @elseif($item['type'] === 'video')
        <div class="landing-video-player" data-video-player data-state="idle">
          <video data-stack-video data-src="{{ $item['src'] }}" poster="{{ $item['poster'] }}" controls playsinline disableremoteplayback preload="none" aria-label="{{ $item['title'] }}"></video>
          <div class="landing-video-player__overlay">
            <button type="button" class="landing-video-player__main-play" data-video-play aria-label="{{ $isIndonesian ? 'Putar video' : 'Play video' }}" aria-pressed="false"><svg width="27" height="27" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 4 12 8-12 8z"/></svg></button>
          </div>
          <div class="landing-video-player__loading" role="status" hidden><span></span><span class="visually-hidden">{{ $isIndonesian ? 'Memuat video' : 'Buffering video' }}</span></div>
          <div class="landing-video-player__error" role="status" hidden>
            <p>{{ $isIndonesian ? 'Video belum dapat diputar. Silakan coba lagi.' : 'This video could not be played. Please try again.' }}</p>
            <button type="button" data-video-retry>{{ $isIndonesian ? 'Coba lagi' : 'Try again' }}</button>
          </div>
          <div class="landing-video-player__controls" data-video-controls hidden>
            <button type="button" class="landing-video-player__button" data-video-play aria-label="{{ $isIndonesian ? 'Putar video' : 'Play video' }}" aria-pressed="false">
              <svg data-play-icon width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 4 12 8-12 8z"/></svg>
              <svg data-pause-icon width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M6 4h4v16H6zm8 0h4v16h-4z"/></svg>
            </button>
            <span class="landing-video-player__time" data-video-current>0:00</span>
            <input class="landing-video-player__progress" data-video-seek type="range" min="0" max="100" step="0.1" value="0" disabled aria-label="{{ $isIndonesian ? 'Posisi pemutaran' : 'Playback position' }}" aria-valuetext="0:00">
            <span class="landing-video-player__time" data-video-duration>0:00</span>
            <button type="button" class="landing-video-player__button" data-video-mute aria-label="{{ $isIndonesian ? 'Bisukan video' : 'Mute video' }}" aria-pressed="false">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m11 4-6 5H2v6h3l6 5z"/><path data-volume-on d="M15 8a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14"/><path data-volume-off d="m16 9 6 6m0-6-6 6" hidden/></svg>
            </button>
            <button type="button" class="landing-video-player__button" data-video-fullscreen aria-label="{{ $isIndonesian ? 'Layar penuh' : 'Enter fullscreen' }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg></button>
          </div>
        </div>
        @else
        <div class="landing-video-player landing-video-player--embed" data-embed-player data-src="{{ $item['src'] }}" data-state="idle">
          <img class="landing-video-player__poster" src="{{ $item['poster'] }}" alt="" width="1280" height="720" loading="lazy" decoding="async" draggable="false">
          <div class="landing-video-player__overlay">
            <button type="button" class="landing-video-player__main-play" data-embed-play aria-label="{{ $isIndonesian ? 'Putar video' : 'Play video' }}"><svg width="27" height="27" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 4 12 8-12 8z"/></svg></button>
          </div>
          <div class="landing-video-player__error" role="status" hidden>
            <p>{{ $isIndonesian ? 'Pemutar eksternal tidak tersedia di halaman ini.' : 'The external player is unavailable on this page.' }}</p>
            <a href="{{ $item['src'] }}" target="_blank" rel="noopener noreferrer">{{ $isIndonesian ? 'Buka video' : 'Open video' }}</a>
          </div>
        </div>
        @endif
      </article>
      @endforeach
    </div>
    <button type="button" class="landing-media-stack__arrow landing-media-stack__arrow--next" data-stack-next aria-label="{{ $nextLabel }}" @disabled($single)><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg></button>
  </div>
  <div class="landing-media-stack__meta">
    <p class="landing-media-stack__caption" data-stack-caption>{{ $items->first()['title'] }}</p>
    <span class="landing-media-stack__counter" data-stack-counter aria-label="{{ $isIndonesian ? 'Media aktif' : 'Current media' }}">1 / {{ $items->count() }}</span>
  </div>
  <button type="button" class="landing-media-stack__hint landing-media-stack__hint--down" data-stack-previous aria-label="{{ $previousLabel }}" @disabled($single)>
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 3 7 7 7-7M5 10l7 7 7-7"/></svg>
    <span>{{ $isIndonesian ? 'Usap ke bawah' : 'Swipe down' }}</span>
  </button>
  <div class="landing-media-stack__navigation">
    <button type="button" class="landing-media-stack__mobile-arrow" data-stack-previous aria-label="{{ $previousLabel }}" @disabled($single)><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></button>
    <div class="landing-pagination" aria-label="{{ $kind === 'image' ? __('Visual Showcase') : __('Video Showcase') }}">
      @foreach($items as $index => $item)
      <button type="button" class="landing-pagination__dot {{ $index === 0 ? 'is-active' : '' }}" data-stack-dot="{{ $index }}" aria-controls="landing-{{ $kind }}-{{ $index }}" aria-label="{{ $index + 1 }} — {{ $item['title'] }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}"><span></span></button>
      @endforeach
    </div>
    <button type="button" class="landing-media-stack__mobile-arrow" data-stack-next aria-label="{{ $nextLabel }}" @disabled($single)><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg></button>
  </div>
  <p class="visually-hidden" data-stack-announcement aria-live="polite" aria-atomic="true"></p>
</div>
