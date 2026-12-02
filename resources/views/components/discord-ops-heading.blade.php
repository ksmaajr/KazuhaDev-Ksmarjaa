@props(['title', 'description', 'icon'])
<header class="discord-ops-heading">
    <span class="discord-ops-heading-icon"><x-icon :name="$icon" size="24"/></span>
    <div>
        <span class="eyebrow">Discord Operations</span>
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
    </div>
    @if(!$slot->isEmpty())<div class="discord-ops-heading-actions">{{ $slot }}</div>@endif
</header>
