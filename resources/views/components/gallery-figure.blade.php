<figure class="showcase-card{{ isset($lead) && $lead ? ' is-lead' : '' }}" data-reveal-item>
  <div class="shot__media" data-lightbox-src="{{ $shot->imageUrl() }}">
    <img src="{{ $shot->imageUrl() }}" alt="{{ $shot->title ?: __('Rules Of Survival atmosphere') }}" width="{{ $shot->width ?? 1280 }}" height="{{ $shot->height ?? 720 }}" loading="lazy">
    <button type="button" class="shot__open" aria-label="{{ __('Perbesar foto') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg></button>
    @if($shot->is_placeholder)<span class="shot__badge"><x-icon name="info" size="12"/> {{ __('Temporary illustration') }}</span>@endif
  </div>
</figure>
