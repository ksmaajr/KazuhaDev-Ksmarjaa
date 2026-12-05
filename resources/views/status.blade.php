<x-landing-layout :title="__('Loader Service Status — KazuhaDev')">
  <a class="skip-link" href="#status-content">{{ __('Skip to content') }}</a>

  <header class="header" data-header>
    <div class="container header__inner">
      <a href="{{ route('home') }}" class="brand" aria-label="{{ __('KazuhaDev — back to home') }}">
        <img class="brand__img" src="{{ $logoUrl }}" alt="" width="110" height="32">
        <span class="brand__word">KazuhaDev</span>
      </a>
    </div>
  </header>

  @php
    $summaryLabel = match ($status['summary']) {
        'operational' => __('Operational'),
        'degraded' => __('Degraded'),
        'unavailable' => __('Unavailable'),
        default => __('Unknown'),
    };
    $componentNames = [
        'license_api' => __('Authentication / License service'),
        'loader_download' => __('Loader download (DLL)'),
    ];
  @endphp

  <main id="main">
    <section class="status" id="status-content" aria-labelledby="status-title">
      <div class="container">
        <p class="terms__eyebrow">{{ __('Service') }}</p>
        <h1 class="status-title" id="status-title">{{ __('Loader Service Status') }}</h1>
        <p class="status-desc">{{ __('Check the availability of KazuhaDev loader services.') }}</p>

        <div class="status-panel">
          <div class="status-summary">
            <span class="status-badge status-badge--{{ $status['summary'] }}">
              <span class="status-dot" aria-hidden="true"></span>{{ $summaryLabel }}
            </span>
            <span class="status-item__meta">
              {{ __('Last checked') }}: {{ $status['checked_at']->timezone('Asia/Jakarta')->format('d M Y H:i T') }}
            </span>
          </div>

          <div class="status-list" role="list">
            @foreach ($status['components'] as $key => $check)
              @php
                $label = $componentNames[$key] ?? $key;
                $checkLabel = match ($check['status']) {
                    'operational' => __('Operational'),
                    'degraded' => __('Degraded'),
                    'unavailable' => __('Unavailable'),
                    default => __('Unknown'),
                };
                $checkedAt = $check['checked_at']->timezone('Asia/Jakarta')->format('d M Y H:i T');
              @endphp
              <div class="status-item" role="listitem">
                <div class="status-item__head">
                  <span class="status-item__name">{{ $label }}</span>
                  <span class="status-badge status-badge--{{ $check['status'] }}">
                    <span class="status-dot" aria-hidden="true"></span>{{ $checkLabel }}
                  </span>
                </div>
                <p class="status-item__desc">{{ __($check['detail_key'], $check['data']) }}</p>
                <span class="status-item__meta">{{ __('Last checked') }}: {{ $checkedAt }} (WIB)</span>
              </div>
            @endforeach
          </div>

          <div class="status-actions">
            <form method="POST" action="{{ route('status.refresh') }}">
              @csrf
              <button type="submit" class="btn btn--primary">{{ __('Check again') }}</button>
            </form>
            <a href="{{ route('home') }}" class="btn btn--ghost">{{ __('Back to home') }}</a>
            <a href="https://discord.gg/BE9kGSKQP" target="_blank" rel="noopener noreferrer" class="btn btn--ghost">{{ __('Join Discord') }}</a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <x-landing-footer :whatsapp="$whatsapp" :logoUrl="$logoUrl" />
</x-landing-layout>
