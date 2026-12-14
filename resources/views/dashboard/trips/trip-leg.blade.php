{{-- The trip there (above Day 1) or home (after the last day): the rides saved in the builder. --}}
@php
    $icons = \App\Services\TravelGeo::STEP_ICONS;
    $modes = \App\Services\TravelGeo::STEP_MODES;
    $about = function ($m) {
        $m = (int) $m;
        if ($m < 60) return $m . ' min';
        $h = intdiv($m, 60); $mm = (int) round(($m % 60) / 15) * 15;
        if ($mm === 60) { $h++; $mm = 0; }
        return $h . ' h' . ($mm ? ' ' . $mm . ' min' : '');
    };
    $arrive = $which === 'arrive';
    $counted = !empty($leg['count']);
    $route = $arrive
        ? trim(($leg['from'] ?? '') . (!empty($leg['to']) ? ' to ' . $leg['to'] : ''))
        : 'Back to ' . ($leg['to'] ?? 'where you set off from');
@endphp
<section class="tp-go {{ $counted ? '' : 'is-off' }}" data-trip-go="{{ $which }}">
    <header class="tp-go__h">
        <svg viewBox="0 0 24 24" aria-hidden="true">{!! $arrive ? $icons['flight'] : '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>' !!}</svg>
        <div class="min-w-0">
            <small>{{ $arrive ? 'Getting there' : 'Heading home' }}@if(!empty($leg['label'])) · {{ $leg['label'] }}@endif</small>
            <b>{{ $route }}</b>
        </div>
        <em>about {{ $about($leg['min'] ?? 0) }}</em>
    </header>
    <ol class="tp-go__steps">
        @foreach((array) ($leg['steps'] ?? []) as $s)
            <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$s['m']] ?? $icons['other'] !!}</svg><span>{{ $s['t'] ?: ($modes[$s['m']] ?? 'Ride') }}</span><em>{{ $about($s['min'] ?? 0) }}</em></li>
        @endforeach
    </ol>
    <p class="tp-go__note">{{ $counted ? ($arrive ? 'Counted in Day 1.' : 'Counted in the last day.') : 'Not counted in the hours of the day.' }} Times are estimates: routes and schedules change, so check with the terminal or locals before you go.</p>
</section>
