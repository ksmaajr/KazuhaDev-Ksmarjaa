<x-landing-layout :title="__('KazuhaDev — Game Access for Rules of Survival')">
@php
    $currency = $currency ?? \App\Support\CurrencyContext::current();
    $durLabel = fn($p) => $p->is_lifetime ? __('Lifetime') : \App\Support\LicenseDuration::localizedLabel($p->duration_seconds ?? $p->days * 86400, app()->getLocale());
@endphp
<a class="skip-link" href="#katalog">{{ __('Skip to catalog') }}</a>
<header class="header" data-header>
  <div class="container header__inner">
    <a href="{{ route('home') }}" class="brand" aria-label="{{ __('KazuhaDev — back to home') }}">
      <img class="brand__img" src="{{ $logoUrl }}" alt="" width="110" height="32">
      <span class="brand__word">KazuhaDev</span>
    </a>
    <nav class="nav" aria-label="{{ __('Primary navigation') }}" data-nav>
      <a href="#beranda" class="nav__link" aria-current="true">{{ __('Home') }}</a>
      <a href="#katalog" class="nav__link">{{ __('Catalog') }}</a>
      <a href="#cara-beli" class="nav__link">{{ __('How to Buy') }}</a>
      <a href="#faq" class="nav__link">{{ __('FAQ') }}</a>
    </nav>
    <div class="header__actions">
      <div class="lang-switch" role="group" aria-label="{{ __('Change language') }}">
        @php $currentUri = request()->getRequestUri(); @endphp
        <a class="lang-switch__link {{ app()->getLocale() === 'id' ? 'is-active' : '' }}" href="{{ route('lang.switch', ['lang' => 'id', 'return' => $currentUri]) }}" aria-current="{{ app()->getLocale() === 'id' ? 'true' : 'false' }}">ID</a>
        <a class="lang-switch__link {{ app()->getLocale() === 'en' ? 'is-active' : '' }}" href="{{ route('lang.switch', ['lang' => 'en', 'return' => $currentUri]) }}" aria-current="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">EN</a>
      </div>
      <div class="currency-switch" role="group" aria-label="{{ __('Change currency') }}">
        <a class="currency-switch__link {{ $currency === 'IDR' ? 'is-active' : '' }}" href="{{ route('currency.switch', ['currency' => 'idr', 'return' => $currentUri]) }}" aria-current="{{ $currency === 'IDR' ? 'true' : 'false' }}">IDR</a>
        <a class="currency-switch__link {{ $currency === 'USD' ? 'is-active' : '' }}" href="{{ route('currency.switch', ['currency' => 'usd', 'return' => $currentUri]) }}" aria-current="{{ $currency === 'USD' ? 'true' : 'false' }}">USD</a>
      </div>
      <button type="button" class="btn btn--primary btn--sm" data-open-auth="member" aria-label="{{ __('Member Area') }}"><x-icon name="lock" size="14"/><span class="member-btn__label">{{ __('Member Area') }}</span></button>
    </div>
  </div>
</header>
<main id="main">
  <section class="hero" id="beranda" aria-labelledby="hero-title">
    <canvas class="hero__particles" data-hero-particles aria-hidden="true"></canvas>
    <div class="container hero__inner">
      <div class="hero__content">
        <span class="hero__eyebrow"><x-icon name="gamepad" size="12"/> {{ __('Rules of Survival Cheats') }}</span>
        <h1 class="hero__title" id="hero-title" data-hero-title>
          <span class="hero__line">{{ __('Dominate the lobby.') }}</span>
          <span class="hero__rotate" data-hero-rotate>
            <span class="hero__rotate-item is-active">{{ __('Instant activation.') }}</span>
            <span class="hero__rotate-item">{{ __('One key per device.') }}</span>
            <span class="hero__rotate-item">{{ __('Climb the ranks faster.') }}</span>
          </span>
        </h1>
        <p class="hero__desc">{{ __('Rules of Survival cheats by KazuhaDev. Choose your access duration—your license starts at first activation.') }}</p>
        <div class="hero__cta">
          <a href="#katalog" class="btn btn--primary">{{ __('View packages') }} <x-icon name="arrow" size="16"/></a>
          <a href="{{ route('shortlink.free') }}" class="btn btn--ghost" data-free-access><x-icon name="sparkles" size="16"/> {{ __('Try for free') }}</a>
        </div>
        <p class="hero__note"><x-icon name="check" size="16"/> {{ __('Your access period starts when you first activate your key.') }}</p>
      </div>
    </div>
    @php
        $heroSlides = [
            ['src' => asset('images/hero/ros-netease-1.jpg'), 'pos' => '50% 50%'],
            ['src' => asset('images/hero/ros-netease-2.jpg'), 'pos' => '50% 50%'],
            ['src' => asset('images/hero/ros-netease-3.jpg'), 'pos' => '50% 50%'],
        ];
    @endphp
    <div class="hero__media" data-hero-carousel role="region" aria-roledescription="carousel" aria-label="{{ __('Hero gallery') }}" data-autoplay-interval="5500">
      <div class="hero__carousel">
        @foreach($heroSlides as $i => $slide)
        <div class="hero__slide {{ $i === 0 ? 'is-active' : '' }}" data-slide="{{ $i }}" role="group" aria-roledescription="slide" aria-label="{{ __('View') }} {{ $i + 1 }} {{ __('of') }} {{ count($heroSlides) }}" @if($i !== 0) aria-hidden="true" inert @endif>
          <img class="hero__media-img" src="{{ $slide['src'] }}" alt="" width="1920" height="1080" loading="{{ $i === 0 ? 'eager' : 'lazy' }}" fetchpriority="{{ $i === 0 ? 'high' : 'auto' }}" style="object-position:{{ $slide['pos'] }}">
        </div>
        @endforeach
      </div>
      <button type="button" class="hero__nav hero__nav--prev" data-carousel-prev aria-label="{{ __('Previous image') }}"><x-icon name="chevron" size="20"/></button>
      <button type="button" class="hero__nav hero__nav--next" data-carousel-next aria-label="{{ __('Next image') }}"><x-icon name="chevron" size="20"/></button>
      <div class="hero__controls">
        <div class="hero__dots" data-carousel-dots>
          @foreach($heroSlides as $i => $slide)
          <button type="button" class="hero__dot {{ $i === 0 ? 'is-active' : '' }}" data-dot="{{ $i }}" aria-label="{{ __('Go to view') }} {{ $i + 1 }}">
            <span class="hero__dot-fill"></span>
          </button>
          @endforeach
        </div>
        <button type="button" class="hero__anim-toggle" data-hero-anim-toggle aria-pressed="false" data-pause-label="{{ __('Pause animations') }}" data-play-label="{{ __('Play animations') }}">{{ __('Pause animations') }}</button>
      </div>
      <div class="hero__scrim"></div>
    </div>
    <div class="hero-marquee" aria-hidden="true">
      <div class="hero-marquee__track">
        <span>KAZUHADEV</span>
        <span>RULES OF SURVIVAL</span>
        <span>EXTERNAL</span>
        <span>UNDETECTED</span>
        <span>INSTANT ACTIVATION</span>
        <span>KAZUHADEV</span>
        <span>RULES OF SURVIVAL</span>
        <span>EXTERNAL</span>
        <span>UNDETECTED</span>
        <span>INSTANT ACTIVATION</span>
      </div>
    </div>
  </section>
  <section class="stats" id="statistik" aria-labelledby="statistik-title">
    <div class="container stats__inner">
      <div class="stats__item" data-reveal="up">
        <span class="stats__icon" aria-hidden="true"><x-icon name="users" size="24"/></span>
        <span class="stats__body">
          <span class="stats__value">{{ number_format($stats['members'] ?? 0, 0, ',', '.') }}</span>
          <span class="stats__label">{{ __('Total Members') }}</span>
          <span class="stats__badge"><span class="dot" aria-hidden="true"></span>{{ __('Live') }}</span>
        </span>
      </div>
      <div class="stats__item" data-reveal="up">
        <span class="stats__icon" aria-hidden="true"><x-icon name="shield" size="24"/></span>
        <span class="stats__body">
          <span class="stats__value">{{ number_format($stats['active_licenses'] ?? 0, 0, ',', '.') }}</span>
          <span class="stats__label">{{ __('Active Licenses') }}</span>
          <span class="stats__badge"><span class="dot" aria-hidden="true"></span>{{ __('Live') }}</span>
        </span>
      </div>
    </div>
  </section>

  @if($featuresEnabled && $features->isNotEmpty())
  <section class="section features" id="fitur" aria-labelledby="fitur-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="section-eyebrow" data-reveal="up">{{ $featuresEyebrow }}</span>
        <h2 class="section-title" id="fitur-title" data-motion-text="words">{{ $featuresTitle }}</h2>
        @if($featuresIntro)
          <p class="section-desc" data-reveal="up">{{ $featuresIntro }}</p>
        @endif
      </div>

      <div class="features__grid" data-reveal-group="features">
        @foreach($features as $group)
        <article class="feature" data-reveal-item>
          @if($group->icon)
            <span class="feature__icon" aria-hidden="true"><x-icon :name="$group->icon" size="18"/></span>
          @else
            <span class="feature__icon feature__icon--plain" aria-hidden="true"></span>
          @endif
          <h3 class="feature__title">{{ $group->title }}</h3>
          @if($group->description)
            <p class="feature__desc">{{ $group->description }}</p>
          @endif
          @if($group->highlights->isNotEmpty())
            <div class="feature__tags">
              @foreach($group->highlights->take(5) as $highlight)
                <span class="feature__tag">{{ $highlight->text }}</span>
              @endforeach
            </div>
          @endif
        </article>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  <section class="section" id="katalog" aria-labelledby="katalog-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="section-eyebrow" data-reveal="up">{{ __('Catalog') }}</span>
        <h2 class="section-title" id="katalog-title" data-motion-text="words">{{ __('Choose a License Package') }}</h2>
        <p class="section-desc" data-reveal="up">{{ __('Every package unlocks full access with different durations. Search or filter by your favorite game.') }}</p>
      </div>

      <div class="catalog__toolbar">
        <div class="field catalog__search">
          <span class="field-icon" aria-hidden="true"><x-icon name="search" size="16"/></span>
          <label class="visually-hidden" for="search-input">{{ __('Search license packages') }}</label>
          <input type="search" id="search-input" class="input" data-search placeholder="{{ __('Search license packages…') }}" autocomplete="off">
        </div>
        <div class="catalog__filters" role="group" aria-label="{{ __('Filter by game') }}" data-filter-group>
          <button type="button" class="chip" data-game-filter="" aria-pressed="false">{{ __('All') }}</button>
          @foreach($games as $game)
          <button type="button" class="chip" data-game-filter="{{ $game->id }}" aria-pressed="false">{{ $game->name }}</button>
          @endforeach
        </div>
      </div>

      <div class="catalog__meta">
        <p class="catalog__count" data-result-count aria-live="polite"></p>
        <button type="button" class="catalog__reset" data-reset><x-icon name="reset" size="14"/> {{ __('Reset filters') }}</button>
      </div>

      @if($errors->any() && old('product_id'))
        <div id="checkout-error-anchor" data-dialog="checkout-product-{{ old('product_id') }}"></div>
      @endif

      <div class="package-grid" data-package-grid data-reveal-group="catalog">
        @forelse($products as $product)
          @php
              $coverGame = $games->get($product->game_ids[0] ?? 0);
              $tier = match(true){ str_contains($product->name,'Starter') => ['starter', __('Starter')], str_contains($product->name,'Standar') || str_contains($product->name,'Standard') => ['standard', __('Standard')], default => ['premium', __('Premium')] };
              $gameCount = count((array) $product->game_ids);
              $hasTier = (bool) preg_match('/Starter|Standar|Standard|Premium/i', $product->name);
              $cp = \App\Support\CatalogPrice::for($product, $currency);
          @endphp
          <article class="pkg pkg--{{ $tier[0] }}" data-reveal-item data-games="{{ implode(' ', array_map('intval', (array) $product->game_ids)) }}" data-haystack="{{ mb_strtolower($product->name.' '.$product->description) }}">
            <div class="pkg__media">
              @if($coverGame && $coverGame->artworkUrl('banner'))<img src="{{ $coverGame->artworkUrl('banner') }}" alt="{{ $coverGame->name }} banner" loading="lazy">
              @else<span class="pkg__media-placeholder"><x-icon name="gamepad" size="40"/></span>@endif
              <span class="pkg__scrim"></span>
              @if($coverGame)
              <span class="pkg__game"><x-icon name="gamepad" size="12"/> {{ $coverGame->name }}</span>
              @endif
            </div>
            <div class="pkg__body">
              <div class="pkg__title-row">
                <h3 class="pkg__name">{{ $product->name }}</h3>
                @if($hasTier)<span class="pkg__tier">{{ $tier[1] }}</span>@endif
              </div>
              @php $descPoints = \App\Support\PackageText::points((string) $product->description); @endphp
              @if(count($descPoints) === 1)
              <p class="pkg__desc">{{ $descPoints[0] }}</p>
              @elseif(count($descPoints) > 1)
              <ul class="pkg__features">
                @foreach($descPoints as $point)<li>{{ $point }}</li>@endforeach
              </ul>
              @endif
              <div class="pkg__specs">
                <span class="spec"><x-icon name="clock" size="14"/> {{ $durLabel($product) }}</span>
                <span class="spec__sep" aria-hidden="true">·</span>
                <span class="spec"><x-icon name="grid" size="14"/> {{ $gameCount }} {{ __($gameCount > 1 ? 'games' : 'game') }}</span>
              </div>
            </div>
            <div class="pkg__foot">
              <div class="pkg__price-row">
                @if($cp['available'])
                  @if($cp['has_discount'])<span class="pkg__price-old">{{ \App\Support\Money::format($cp['base'], $cp['currency']) }}</span>@endif
                  <span class="pkg__price">{{ \App\Support\Money::format($cp['final'], $cp['currency']) }}</span>
                @else
                  <span class="pkg__price-unavailable">{{ __('Harga USD belum tersedia') }}</span>
                @endif
              </div>
              <p class="pkg__activation"><x-icon name="shield" size="13"/> {{ __('From first activation') }}</p>
              <button type="button" class="btn btn--primary btn--block" data-open-dialog="checkout-product-{{ $product->id }}" {{ $cp['available'] ? '' : 'disabled' }}>{{ __('Choose Package') }} <x-icon name="arrow" size="16"/></button>
            </div>
          </article>
        @empty
        @endforelse
      </div>

      <div class="empty" data-empty data-visible="{{ $products->isEmpty() ? 'true' : 'false' }}" role="status">
        <span class="empty__icon" aria-hidden="true"><x-icon name="search" size="24"/></span>
        <h3 class="empty__title">{{ __('No matching packages') }}</h3>
        <p class="empty__desc">{{ __('Try a different keyword or reset the filters to see all available packages.') }}</p>
      </div>

      @forelse($products as $product)
        @php
            $isErrorTarget = (string) old('product_id') === (string) $product->id;
            $cp = \App\Support\CatalogPrice::for($product, $currency);
        @endphp
        <dialog id="checkout-product-{{ $product->id }}" class="modal">
          <form method="post" action="{{ route('checkout.store') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="currency" value="{{ $currency }}">
            <input type="hidden" name="idempotency_key" value="{{ Illuminate\Support\Str::uuid() }}">
            <div class="modal-heading">
              <div>
                <span class="section-eyebrow">{{ __('Buyer Details') }}</span>
                <h2>{{ __('Confirm package') }}</h2>
              </div>
              <button type="button" class="icon-btn" data-close-dialog aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
            </div>
            <div class="checkout-summary">
              <span>{{ $product->name }}<small>{{ $durLabel($product) }}</small></span>
              @if($cp['available'])
              <strong>@if($cp['has_discount'])<s>{{ \App\Support\Money::format($cp['base'], $cp['currency']) }}</s> @endif{{ \App\Support\Money::format($cp['final'], $cp['currency']) }}</strong>
              @else
              <strong>{{ __('Harga USD belum tersedia') }}</strong>
              @endif
            </div>
            @if($isErrorTarget && $errors->any())
              <div class="form-alert"><x-icon name="info" size="16"/><span>{{ __('Please review the details below before continuing.') }}</span></div>
            @endif
            <label for="buyer-name-{{ $product->id }}">{{ __('License owner name') }}</label>
            <input id="buyer-name-{{ $product->id }}" name="member_name" value="{{ old('member_name') }}" maxlength="100" autocomplete="name" required class="@if($isErrorTarget)@error('member_name') field-input-error @enderror @endif">
            @if($isErrorTarget)@error('member_name')<p class="field-error">{{ $message }}</p>@enderror @endif
            <label for="buyer-contact-{{ $product->id }}">{{ __('WhatsApp / buyer contact') }}</label>
            <input id="buyer-contact-{{ $product->id }}" name="customer_contact" value="{{ old('customer_contact') }}" maxlength="100" autocomplete="tel" required placeholder="{{ __('A reachable number') }}" class="@if($isErrorTarget)@error('customer_contact') field-input-error @enderror @endif">
            @if($isErrorTarget)@error('customer_contact')<p class="field-error">{{ $message }}</p>@enderror @endif
            <label for="buyer-email-{{ $product->id }}">{{ __('Email (optional)') }}</label>
            <input id="buyer-email-{{ $product->id }}" name="customer_email" value="{{ old('customer_email') }}" type="email" maxlength="255" autocomplete="email" class="@if($isErrorTarget)@error('customer_email') field-input-error @enderror @endif">
            @if($isErrorTarget)@error('customer_email')<p class="field-error">{{ $message }}</p>@enderror @endif
            <p class="field-help"><x-icon name="shield" size="13"/> {{ __('Keep this order page. Access to your purchase is tied to this browser session.') }}</p>
            <div class="modal-actions">
              <button type="button" class="btn btn--ghost" data-close-dialog>{{ __('Cancel') }}</button>
              <button class="btn btn--primary" type="submit">{{ __('Proceed to Payment') }} <x-icon name="arrow" size="16"/></button>
            </div>
          </form>
        </dialog>
      @empty
      @endforelse
    </div>
  </section>

  <section class="section" id="galeri" aria-labelledby="galeri-title">
    <div class="container">
      <div class="section-head">
        <span class="section-eyebrow" data-reveal="left">{{ __('Visual Showcase') }}</span>
        <h2 class="section-title" id="galeri-title" data-motion-text="words">{{ __('See the Game') }}</h2>
        <p class="section-desc" data-reveal="up">{{ __('A visual gallery of Rules Of Survival — screenshots and supporting illustrations.') }}</p>
      </div>
      @if($screenshots->isEmpty())
      <div class="gallery-empty" role="status">
        <span class="gallery-empty__icon" aria-hidden="true"><x-icon name="image" size="26"/></span>
        <h3 class="gallery-empty__title">{{ __('Gallery coming soon') }}</h3>
        <p class="gallery-empty__desc">{{ __('Screenshots will appear here once they are added.') }}</p>
      </div>
      @else
      <div class="showcase-grid" data-layout="{{ $galleryLayout }}" data-reveal-group="gallery">
        @php
          $galleryLandscape = $screenshots->filter(fn($s) => ($s->height ?? 0) <= 0 || $s->width >= $s->height)->values();
          $galleryPortrait = $screenshots->filter(fn($s) => ($s->height ?? 0) > 0 && $s->width < $s->height)->values();
          $galleryLead = $galleryLandscape->take(1);
          $galleryPairs = $galleryLandscape->slice(1)->chunk(2);
          $galleryRest = $galleryLandscape->slice(1)->merge($galleryPortrait)->values();
        @endphp
        @if($galleryLayout === 'uniform')
        <div class="showcase-col showcase-col--uniform">
          @foreach($screenshots as $shot)
          <x-gallery-figure :shot="$shot"/>
          @endforeach
        </div>
        @elseif($galleryLayout === 'banner')
        <div class="showcase-banner">
          @foreach($galleryLead as $shot)
          <x-gallery-figure :shot="$shot" :lead="true"/>
          @endforeach
        </div>
        @if($galleryRest->isNotEmpty())
        <div class="showcase-col showcase-col--uniform">
          @foreach($galleryRest as $shot)
          <x-gallery-figure :shot="$shot"/>
          @endforeach
        </div>
        @endif
        @else
        @if($galleryLandscape->isNotEmpty())
        <div class="showcase-col showcase-col--main">
          @foreach($galleryLead as $shot)
          <x-gallery-figure :shot="$shot" :lead="true"/>
          @endforeach
          @foreach($galleryPairs as $pair)
          <div class="showcase-pair">
            @foreach($pair as $shot)
            <x-gallery-figure :shot="$shot"/>
            @endforeach
          </div>
          @endforeach
        </div>
        @endif
        @if($galleryPortrait->isNotEmpty())
        <div class="showcase-col showcase-col--side">
          @foreach($galleryPortrait as $shot)
          <x-gallery-figure :shot="$shot"/>
          @endforeach
        </div>
        @endif
        @endif
      </div>
      @endif
    </div>
  </section>

  <section class="section section--tight" id="video-showcase" aria-labelledby="video-showcase-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="section-eyebrow" data-reveal="left">{{ __('Video Showcase') }}</span>
        <h2 class="section-title" id="video-showcase-title" data-motion-text="words">{{ __('Watch the Action') }}</h2>
        <p class="section-desc" data-reveal="up">{{ $videos->isEmpty() ? __('Experience the thrill of Rules Of Survival on video. Videos are on the way.') : __('Watch Rules Of Survival gameplay footage in the score below.') }}</p>
      </div>
      @if($videos->isEmpty())
      <div class="showcase-video" data-reveal-group="video">
        <div class="showcase-video__item" data-reveal-item>
          <div class="showcase-video__frame">
            <iframe src="https://www.youtube.com/embed/TZtpXz3NYl8" loading="lazy" title="Rules of Survival gameplay" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
          </div>
          <p class="showcase-video__caption">{{ __('Gameplay preview') }}</p>
        </div>
      </div>
      @else
      <div class="showcase-video" data-reveal-group="video">
        @foreach($videos as $video)
        <div class="showcase-video__item" data-reveal-item>
          <div class="showcase-video__frame">
            @if($video->isFile())
              <video src="{{ $video->displayUrl() }}" controls preload="metadata"></video>
            @else
              <iframe src="{{ $video->embedUrl() }}" loading="lazy" title="{{ $video->title ?: 'Video' }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            @endif
          </div>
          @if($video->title)<p class="showcase-video__caption">{{ $video->title }}</p>@endif
        </div>
        @endforeach
      </div>
      @endif
    </div>
  </section>

  <section class="section section--tight" id="cara-beli" aria-labelledby="cara-beli-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="section-eyebrow" data-reveal="left">{{ __('Purchase Flow') }}</span>
        <h2 class="section-title" id="cara-beli-title" data-motion-text="words">{{ __('Start here.') }}</h2>
        <p class="section-desc" data-reveal="up">{{ __('Pick a ROS package, complete payment, then follow the activation guide.') }}</p>
      </div>
      <div class="steps" data-steps data-reveal-group="steps">
        <div class="steps__connector" aria-hidden="true"><span class="steps__connector-fill"></span></div>
        <article class="step" data-reveal-item><span class="step__num" aria-hidden="true">01</span><h3 class="step__title">{{ __('Choose a ROS package') }}</h3><p class="step__desc">{{ __('Browse features and durations, then pick the package that fits your needs.') }}</p></article>
        <article class="step" data-reveal-item><span class="step__num" aria-hidden="true">02</span><h3 class="step__title">{{ __('Complete payment') }}</h3><p class="step__desc">{{ __('Follow the payment instructions provided at checkout.') }}</p></article>
        <article class="step" data-reveal-item><span class="step__num" aria-hidden="true">03</span><h3 class="step__title">{{ __('Receive your access') }}</h3><p class="step__desc">{{ __('Once payment is confirmed, a license key is issued. Enter it in the injector and follow the activation guide — your duration starts at first activation.') }}</p></article>
      </div>
    </div>
  </section>

  <section class="section section--tight" id="lisensi" aria-labelledby="lisensi-title">
    <div class="container">
      <div class="section-head">
        <span class="section-eyebrow" data-reveal="right">{{ __('License Info') }}</span>
        <h2 class="section-title" id="lisensi-title" data-reveal="left">{{ __('Good to Know') }}</h2>
        <p class="section-desc" data-reveal="right">{{ __('License rules that apply to every KazuhaDev Store package.') }}</p>
      </div>
      <div class="license">
        <article class="license__item" data-reveal="up"><span class="license__icon" aria-hidden="true"><x-icon name="device" size="18"/></span><div><h3 class="license__title">{{ __('One key, one device') }}</h3><p class="license__desc">{{ __('Each license key is tied to a single device via HWID.') }}</p></div></article>
        <article class="license__item" data-reveal="up"><span class="license__icon" aria-hidden="true"><x-icon name="clock" size="18"/></span><div><h3 class="license__title">{{ __('Duration starts at activation') }}</h3><p class="license__desc">{{ __('Your duration is counted from first use of the key, not from purchase.') }}</p></div></article>
        <article class="license__item" data-reveal="up"><span class="license__icon" aria-hidden="true"><x-icon name="key" size="18"/></span><div><h3 class="license__title">{{ __('Unactivated keys never expire') }}</h3><p class="license__desc">{{ __('A key that is not activated yet has no time limit — safe to store.') }}</p></div></article>
        <article class="license__item" data-reveal="up"><span class="license__icon" aria-hidden="true"><x-icon name="reset" size="18"/></span><div><h3 class="license__title">{{ __('HWID reset via admin') }}</h3><p class="license__desc">{{ __('Switch devices with an HWID reset through admin. Your duration keeps running.') }}</p></div></article>
        <article class="license__item" data-reveal="up"><span class="license__icon" aria-hidden="true"><x-icon name="plus" size="18"/></span><div><h3 class="license__title">{{ __('Renewals add duration') }}</h3><p class="license__desc">{{ __('A renewal adds new duration on top of your active period.') }}</p></div></article>
      </div>
    </div>
  </section>

  <section class="section" id="faq" aria-labelledby="faq-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="section-eyebrow" data-reveal="down">{{ __('FAQ') }}</span>
        <h2 class="section-title" id="faq-title" data-motion-text="words">{{ __('Frequently Asked Questions') }}</h2>
        <p class="section-desc" data-reveal="up">{{__('Haven\'t found your answer? Contact admin via WhatsApp below.') }}</p>
      </div>
      <div class="faq" data-faq>
        <div class="faq__item" data-open="false"><button type="button" class="faq__question" aria-expanded="false">{{ __('When does the duration start?') }} <x-icon class="faq__chevron" name="chevron" size="18"/></button><div class="faq__answer"><div class="faq__answer-inner"><p>{{ __('The duration starts at first activation — that is, when the license key is first used in the injector. A purchased key that has not been activated yet has no time limit, so it is safe to store until you are ready.') }}</p></div></div></div>
        <div class="faq__item" data-open="false"><button type="button" class="faq__question" aria-expanded="false">{{ __('How many devices per key?') }} <x-icon class="faq__chevron" name="chevron" size="18"/></button><div class="faq__answer"><div class="faq__answer-inner"><p>{{ __('One license key works on a single device only. The key automatically binds to the first device that uses it via HWID and cannot be used on another device at the same time.') }}</p></div></div></div>
        <div class="faq__item" data-open="false"><button type="button" class="faq__question" aria-expanded="false">{{ __('What if I change devices?') }} <x-icon class="faq__chevron" name="chevron" size="18"/></button><div class="faq__answer"><div class="faq__answer-inner"><p>{{ __('An HWID reset can be requested through admin. Keep in mind: your license duration keeps running during the process, so the clock does not pause or move to the new device.') }}</p></div></div></div>
        <div class="faq__item" data-open="false"><button type="button" class="faq__question" aria-expanded="false">{{ __('How do I renew?') }} <x-icon class="faq__chevron" name="chevron" size="18"/></button><div class="faq__answer"><div class="faq__answer-inner"><p>{{ __('Buy a renewal package in the catalog, then contact admin for processing. A renewal adds new duration on top of your current active period — your remaining time is not lost.') }}</p></div></div></div>
        <div class="faq__item" data-open="false"><button type="button" class="faq__question" aria-expanded="false">{{ __('How do I contact admin?') }} <x-icon class="faq__chevron" name="chevron" size="18"/></button><div class="faq__answer"><div class="faq__answer-inner"><p>{{ __('All communication — purchases, activation, HWID resets, and renewals — is handled via admin WhatsApp. The link is available in the footer of this page.') }}</p></div></div></div>
      </div>
    </div>
  </section>

<div class="lightbox" data-lightbox role="dialog" aria-modal="true" aria-label="{{ __('Preview image') }}" hidden>
  <button type="button" class="lightbox__close" data-lightbox-close aria-label="{{ __('Close') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
  <figure class="lightbox__frame"><img src="" alt="" data-lightbox-img></figure>
</div>
</main>

@if($errors->any() && in_array(old('auth_panel'), ['member', 'admin'], true))
<span id="auth-error-anchor" data-open-auth="{{ old('auth_panel') }}" hidden></span>
@endif
<dialog id="auth-dialog" class="modal" aria-label="{{ __('Sign in') }}">
  <div class="auth-panel" data-auth-panel="member" data-active>
    <button type="button" class="icon-btn auth-close" data-close-dialog aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
    <div class="auth-head">
      <span class="section-eyebrow">{{ __('Member Portal') }}</span>
      <h2 class="auth-title">{{ __('Sign in to your member area') }}</h2>
      <p class="auth-desc">{{ __('Use your license key to view your active period and game access.') }}</p>
    </div>
    @if($errors->any() && old('auth_panel') === 'member')
    <div class="form-alert" role="alert"><x-icon name="info" size="16"/><span>{{ __('Please check your license key below.') }}</span></div>
    @endif
    <form method="post" action="{{ route('member.authenticate') }}" novalidate>
      @csrf
      <input type="hidden" name="auth_panel" value="member">
      <label for="member-key">{{ __('License key') }}</label>
      <div class="auth-field">
        <input id="member-key" name="key" type="password" placeholder="KF-XXXXXXXX-XXXXXXXX-XXXXXXXX-XXXXXXXX" maxlength="80" autocomplete="off" required data-auth-autofocus class="@error('key') field-input-error @enderror" aria-invalid="{{ $errors->has('key') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('key') ? 'member-key-error' : '' }}">
        <button type="button" class="auth-toggle" data-auth-toggle="member-key" aria-pressed="false" aria-label="{{ __('Show key') }}"><x-icon name="eye" size="18"/></button>
      </div>
      @error('key')<p class="field-error" id="member-key-error">{{ $message }}</p>@enderror
      <p class="field-help"><x-icon name="info" size="13"/> {{ __('Signing in does not start your duration. It only runs on first activation via the injector.') }}</p>
      <button type="submit" class="btn btn--primary btn--block modal-submit">{{ __('Sign in as member') }}</button>
    </form>
    <div class="auth-alt">
      <p><button type="button" class="linklike" data-auth-goto-catalog>{{ __('Don\'t have a key? View packages') }}</button></p>
      <p><button type="button" class="linklike" data-close-dialog>{{ __('Back to home') }}</button></p>
    </div>
  </div>

  <div class="auth-panel" data-auth-panel="admin" hidden>
    <button type="button" class="icon-btn auth-close" data-close-dialog aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
    <div class="auth-head">
      <span class="section-eyebrow">{{ __('Welcome back.') }}</span>
      <h2 class="auth-title">{{ __('Admin sign in') }}</h2>
      <p class="auth-desc">{{ __('Use your admin account to manage KazuhaDev.') }}</p>
    </div>
    @if($errors->any() && old('auth_panel') === 'admin')
    <div class="form-alert" role="alert"><x-icon name="info" size="16"/><span>{{ __('Please check your email or password.') }}</span></div>
    @endif
    <form method="post" action="{{ route('login.store') }}" novalidate>
      @csrf
      <input type="hidden" name="auth_panel" value="admin">
      <label for="admin-email">{{ __('Email address') }}</label>
      <div class="auth-field">
        <input id="admin-email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@domain.com" autocomplete="username" required data-auth-autofocus class="@error('email') field-input-error @enderror" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('email') ? 'admin-email-error' : '' }}">
      </div>
      @error('email')<p class="field-error" id="admin-email-error">{{ $message }}</p>@enderror
      <label for="admin-password">{{ __('Password') }}</label>
      <div class="auth-field">
        <input id="admin-password" name="password" type="password" placeholder="{{ __('Enter password') }}" autocomplete="current-password" required class="@error('password') field-input-error @enderror" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('password') ? 'admin-password-error' : '' }}">
        <button type="button" class="auth-toggle" data-auth-toggle="admin-password" aria-pressed="false" aria-label="{{ __('Show password') }}"><x-icon name="eye" size="18"/></button>
      </div>
      @error('password')<p class="field-error" id="admin-password-error">{{ $message }}</p>@enderror
      <div class="auth-row">
        <label class="auth-checkbox"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label>
        <span class="auth-note"><x-icon name="shield" size="13"/> {{ __('Admin access only') }}</span>
      </div>
      <button type="submit" class="btn btn--primary btn--block modal-submit">{{ __('Sign in to dashboard') }}</button>
    </form>
    <div class="auth-alt">
      <p>{{ __('Have a license key?') }} <button type="button" class="linklike" data-auth-switch="member">{{ __('Sign in as member') }}</button></p>
      <p><button type="button" class="linklike" data-auth-goto-catalog>{{ __('Don\'t have a key? View packages') }}</button></p>
      <p><button type="button" class="linklike" data-close-dialog>{{ __('Back to home') }}</button></p>
    </div>
  </div>
</dialog>

<a class="discord-fab" href="https://discord.gg/BE9kGSKQP" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Join our Discord server') }}">
  <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.317 4.369a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028c.462-.63.874-1.295 1.226-1.994a.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/></svg>
  <span class="discord-fab__label">{{ __('Join Discord') }}</span>
</a>

<footer class="footer">
  <div class="container">
    <div class="footer__grid">
      <div class="footer__brand">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('KazuhaDev — back to home') }}"><img class="brand__img" src="{{ $logoUrl }}" alt="" width="110" height="32"><span class="brand__word">KazuhaDev</span></a>
        <p class="footer__desc">{{ __('Game access packages for Rules of Survival. Activation starts when your license key is first used.') }}</p>
      </div>
      <nav aria-label="{{ __('Footer navigation') }}">
        <h3 class="footer__title">{{ __('Navigation') }}</h3>
        <ul class="footer__links">
          <li><a href="#beranda">{{ __('Home') }}</a></li>
          <li><a href="#katalog">{{ __('Catalog') }}</a></li>
          <li><a href="#cara-beli">{{ __('How to Buy') }}</a></li>
          <li><a href="#faq">{{ __('FAQ') }}</a></li>
        </ul>
      </nav>
      <div>
        <h3 class="footer__title">{{ __('Support') }}</h3>
        @if($whatsapp)
        <a href="https://wa.me/{{ $whatsapp }}" class="footer__wa" target="_blank" rel="noopener noreferrer"><x-icon name="message" size="16"/> WhatsApp Admin</a>
        @else
        <p class="footer__desc">{{ __('Contact admin via the member portal for assistance.') }}</p>
        @endif
      </div>
    </div>
    <div class="footer__bottom">
      <span>&copy; {{ now()->year }} KazuhaDev Store. {{ __('All rights reserved.') }}</span>
      <span>{{ __('License duration starts at first activation.') }}</span>
    </div>
  </div>
</footer>

</x-landing-layout>
