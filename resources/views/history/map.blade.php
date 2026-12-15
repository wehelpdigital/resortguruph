{{-- The map of a Trace History page: sea, a degree grid, the provinces in `land` as one path, and
     empty layers the map script (history/engine) fills with labels, route lines, pins and the tag.
     Params: land ['d', 'labels'], view [x0, y0, x1, y1] (first view), label (aria), bar (bool: the
     stop-by-stop bar), cls (extra class), fitLabel / fitTitle (the "show all" button). --}}
@php
    use App\Services\HistoryTrails;

    $grat = '';
    [$gx0] = HistoryTrails::project(0, 110);
    [$gx1] = HistoryTrails::project(0, 135);
    [, $gy0] = HistoryTrails::project(24, 120);
    [, $gy1] = HistoryTrails::project(0, 120);
    for ($lon = 110; $lon <= 135; $lon++) { [$x] = HistoryTrails::project(10, $lon); $grat .= 'M' . $x . ' ' . $gy0 . 'V' . $gy1; }
    for ($lat = 0; $lat <= 24; $lat++) { [, $y] = HistoryTrails::project($lat, 120); $grat .= 'M' . $gx0 . ' ' . $y . 'H' . $gx1; }
    $vb = implode(' ', [$view[0], $view[1], round($view[2] - $view[0], 2), round($view[3] - $view[1], 2)]);
    $i = fn ($p) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
@endphp
<div class="ht-map {{ $cls ?? '' }}" data-ht-map>
    <svg viewBox="{{ $vb }}" preserveAspectRatio="xMidYMid slice" role="img" aria-label="{{ $label }}">
        <path class="ht-grat" d="{{ $grat }}"/>
        <path class="ht-land" d="{{ $land['d'] }}"/>
        <g data-ht-labels></g>
        <g data-ht-route></g>
        <g data-ht-pins></g>
        <g data-ht-tag></g>
    </svg>
    <p class="ht-hint" data-ht-hint aria-hidden="true"></p>
    <div class="ht-zoom" data-ht-ctl>
        <button type="button" data-ht-zoom="in" aria-label="Zoom in">{!! $i('<path d="M12 5v14M5 12h14"/>') !!}</button>
        <button type="button" data-ht-zoom="out" aria-label="Zoom out">{!! $i('<path d="M5 12h14"/>') !!}</button>
        <button type="button" data-ht-zoom="fit" aria-label="{{ $fitLabel ?? (!empty($bar) ? 'Show the whole trail' : 'Show every trail') }}" title="{{ $fitTitle ?? (!empty($bar) ? 'Whole trail' : 'Every trail') }}">{!! $i('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>') !!}</button>
    </div>
    @if(!empty($bar))
        <div class="ht-bar" data-ht-ctl>
            <button type="button" class="ht-bar__btn" data-ht-prev aria-label="Previous stop">{!! $i('<path d="m15 6-6 6 6 6"/>') !!}</button>
            <button type="button" class="ht-bar__btn ht-bar__play" data-ht-play aria-label="Play the trail">
                <svg class="ht-i-play" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
                <svg class="ht-i-pause" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                <span data-ht-playlabel>Play</span>
            </button>
            <button type="button" class="ht-bar__btn" data-ht-next aria-label="Next stop">{!! $i('<path d="m9 6 6 6-6 6"/>') !!}</button>
            <div class="ht-bar__now" aria-live="polite"><span class="ht-bar__k" data-ht-k></span><span class="ht-bar__t" data-ht-t></span></div>
        </div>
    @endif
</div>
