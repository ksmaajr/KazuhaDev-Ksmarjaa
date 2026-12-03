@props(['id'=>'duration','seconds'=>604800,'label'=>'Durasi lisensi','restore'=>false,'name'=>null,'minMinutes'=>1,'maxHours'=>720,'days'=>[1,3,7,14,30]])
@php
    $hoursName = $name ? $name.'[hours]' : 'hours';
    $minutesName = $name ? $name.'[minutes]' : 'minutes';
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    if ($restore) {
        $hours = $name ? old($name.'.hours', $hours) : old('hours', old('days') !== null ? (int) old('days') * 24 : $hours);
        $minutes = old($name ? $name.'.minutes' : 'minutes', $minutes);

        // A failed submission may return empty strings from old input. Never
        // render empty required duration fields; fall back to the package value.
        if ($hours === null || $hours === '' || ! is_numeric($hours)) {
            $hours = intdiv($seconds, 3600);
        }
        if ($minutes === null || $minutes === '' || ! is_numeric($minutes)) {
            $minutes = intdiv($seconds % 3600, 60);
        }
    }
    $total = (int) $hours * 60 + (int) $minutes;
@endphp
<fieldset class="duration-picker" data-duration-picker @if($name) data-no-ui-icon @endif data-min-minutes="{{ $minMinutes }}" data-max-hours="{{ $maxHours }}">
    <legend>{{ $label }}</legend>
    <div class="duration-presets" role="group" aria-label="Pilihan durasi cepat">
        @foreach($days as $day)
            <button type="button" data-duration-hours="{{ $day * 24 }}" class="preset {{ $total === $day * 1440 ? 'chosen' : '' }}" aria-pressed="{{ $total === $day * 1440 ? 'true' : 'false' }}">@if($name)<x-shortlink-text :en="$day === 1 ? '1 day' : $day.' days'" :id="$day.' hari'"/>@else{{ $day }} hari @endif</button>
        @endforeach
    </div>
    <div class="duration-fields">
        <div class="duration-unit"><label for="{{ $id }}-hours">@if($name)<x-shortlink-text en="Hours" id="Jam"/>@else Jam @endif</label><input id="{{ $id }}-hours" name="{{ $hoursName }}" data-duration-unit="hours" type="number" min="0" max="{{ $maxHours }}" step="1" inputmode="numeric" value="{{ $hours }}" aria-describedby="{{ $id }}-help" required></div>
        <span class="duration-divider" aria-hidden="true">:</span>
        <div class="duration-unit"><label for="{{ $id }}-minutes">@if($name)<x-shortlink-text en="Minutes" id="Menit"/>@else Menit @endif</label><input id="{{ $id }}-minutes" name="{{ $minutesName }}" data-duration-unit="minutes" type="number" min="0" max="59" step="1" inputmode="numeric" value="{{ $minutes }}" aria-describedby="{{ $id }}-help" required></div>
    </div>
    <p class="field-help" id="{{ $id }}-help">@if($name)<x-shortlink-text :en="'Minimum '.$minMinutes.' min · Maximum '.$maxHours.' h'" :id="'Minimal '.$minMinutes.' menit · Maksimal '.$maxHours.' jam'"/>@else Atur durasi tepatnya · minimal 1 menit, maksimal 720 jam. @endif</p>
</fieldset>
