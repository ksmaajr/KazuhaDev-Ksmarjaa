@props(['en', 'id'])
<span {{ $attributes }} data-shortlink-en="{{ $en }}" data-shortlink-id="{{ $id }}">{{ app()->isLocale('id') ? $id : $en }}</span>
