@props(['title', 'description', 'descriptionId' => null])
<x-layout :title="$title" section="ShortLink">
    <div class="overview-studio shortlink-surface">
        <header class="ov-hero shortlink-hero shortlink-admin-hero" data-no-ui-icon>
            <div class="ov-hero-copy">
                <div class="ov-kicker"><span></span> SHORTLINK</div>
                <h1>{{ $title }}<span>.</span></h1>
                <p><x-shortlink-text :en="$description" :id="$descriptionId ?? $description"/></p>
            </div>
            <div class="ov-actions"><x-shortlink-language/>
                @if(\App\Models\ShortlinkSetting::find(1)?->enabled)
                    <a class="btn secondary" href="{{ route('shortlink.free') }}"><x-icon name="globe" size="16"/> Free Access</a>
                @endif
            </div>
        </header>
        <nav class="shortlink-tabs shortlink-page-nav" aria-label="ShortLink" data-no-ui-icon>
            @foreach(['overview' => 'Overview', 'keys' => 'Access Keys', 'packages' => 'Manage Packages', 'settings' => 'Settings'] as $page => $label)
                @php($selected = request()->routeIs('shortlink.'.$page) || ($page === 'keys' && request()->routeIs('shortlink.ticket')))
                <a class="btn {{ $selected ? 'primary' : 'secondary' }}" href="{{ route('shortlink.'.$page) }}" @if($selected) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        {{ $slot }}
    </div>
</x-layout>
