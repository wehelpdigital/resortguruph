{{-- The places a resort / hotel / restaurant guide is about (App\Support\KeywordPlaces): named places to stay or eat
     from OpenStreetMap, by area (a town), by town (a province) or around a mall or district, each with a map link.
     No ratings, prices or ranking. Args: $d (KeywordPlaces::forPage), $kw (the page's keyword, as its title says it). --}}
@php
    $KP = \App\Support\KeywordPlaces::class;
    $isStay = $d['kind'] === 'stay';
    $heading = $KP::noun($d) . ' ' . $KP::where($d);
    $groups = $d['groups'];
    // a town's long list reads better by area: the areas with 2+ places, then the rest
    if ($d['scope'] === 'town' && $d['shown'] > 12) {
        $byArea = [];
        foreach ($groups[0]['items'] as $it) $byArea[$it[4] !== '' ? $it[4] : ''][] = $it;
        uksort($byArea, fn ($a, $b) => $a === '' ? 1 : ($b === '' ? -1 : count($byArea[$b]) <=> count($byArea[$a])));
        $groups = []; $rest = [];
        foreach ($byArea as $a => $list) {
            if ($a !== '' && count($list) >= 2 && count($groups) < 6) $groups[] = ['label' => $a, 'items' => $list];
            else $rest = array_merge($rest, $list);
        }
        if ($rest) $groups[] = ['label' => $groups ? 'Elsewhere in ' . $d['label'] : '', 'items' => $rest];
    }
    foreach ($groups as &$g) usort($g['items'], fn ($a, $b) => strcasecmp($a[0], $b[0]));
    unset($g);
    $townName = fn ($t) => trim(preg_replace(['~\s*\(.*?\)~', '~^City of (.+)$~'], ['', '$1'], (string) $t));
    $prov = $d['scope'] === 'prov' ? $d['label'] : (str_contains($d['full'], ', ') ? trim(substr($d['full'], strrpos($d['full'], ',') + 1)) : '');
    $mapUrl = fn ($it) => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($it[0] . ', ' . $townName($it[5] ?? '') . ($prov !== '' && $prov !== 'Metro Manila' ? ', ' . $prov : ''));
    $pin = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg>';
    $n = 0;
    $total = (int) $d['total'];
    $shown = (int) $d['shown'];
    $areas = $KP::topAreas($d);
    $lede = $isStay
        ? ($total > $shown
            ? number_format($total) . ' places to stay are mapped ' . ($d['scope'] === 'site' || $d['scope'] === 'near' ? $KP::where($d) : 'in ' . $d['full']) . '. Here are ' . $shown . ' of them' . ($d['scope'] === 'prov' ? ', in the towns with the most' : ($d['scope'] === 'town' ? ', by area' : '')) . ', each with a map link.'
            : 'The ' . $shown . ' places to stay mapped ' . ($d['scope'] === 'site' || $d['scope'] === 'near' ? $KP::where($d) : 'in ' . $d['full']) . ', each with a map link.')
        : ($total > $shown
            ? number_format($total) . ' places to eat are mapped ' . $KP::where($d) . '. Here are ' . $shown . ' of them, each with a map link.'
            : 'The ' . $shown . ' places to eat mapped ' . $KP::where($d) . ', each with a map link.');
@endphp
<div class="kp" data-kp>
    <p class="pk-eyebrow">{{ $isStay ? 'Where to stay' : 'Where to eat' }}</p>
    <h2 class="pk-h2">{{ $heading }}</h2>
    <p class="kp-lede">{{ $lede }} {{ $isStay ? 'We do not rank them and nobody paid to be here: read the reviews on the map, then book with the place.' : 'We do not rank them and nobody paid to be here: open the map for the reviews, menus and hours.' }}</p>
    @if($areas && $d['scope'] === 'town')
        <p class="kp-areas">Most are in {{ count($areas) > 1 ? implode(', ', array_slice($areas, 0, -1)) . ' and ' . end($areas) : $areas[0] }}.</p>
    @endif

    @foreach($groups as $g)
        <div class="kp-group">
            @if($g['label'] !== '')
                <h3 class="kp-gh">
                    <span>{{ $g['label'] }}</span>
                    @if($d['scope'] === 'prov' && !empty($g['town']))
                        @php $tp = $KP::pageFor($d['kind'], $g['town'], $d['label']); @endphp
                        @if($tp && $tp !== ($page->slug ?? ''))<a href="{{ url($tp) }}" class="kp-more-link">{{ $isStay ? 'Where to stay in ' : 'Where to eat in ' }}{{ $g['label'] }} &rarr;</a>@endif
                    @endif
                </h3>
            @endif
            <ul class="kp-grid">
                @foreach($g['items'] as $it)
                    @php $n++; @endphp
                    <li class="kp-card{{ $n > 12 ? ' kp-x' : '' }}">
                        <span class="kp-name">{{ $it[0] }}</span>
                        <span class="kp-meta">{{ $KP::kindLabel($it[0], $it[1]) }}@if($d['scope'] !== 'site' && $it[4] !== '' && $it[4] !== $g['label']) · {{ $it[4] }}@endif @if($d['scope'] === 'site' || $d['scope'] === 'near') · {{ $townName($it[5] ?? '') }}@endif</span>
                        <a class="kp-map" href="{{ $mapUrl($it) }}" target="_blank" rel="nofollow noopener" aria-label="{{ $it[0] }} on the map">{!! $pin !!}<span>Map</span></a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
    @if($n > 12)
        <button type="button" class="kp-toggle" data-kp-toggle aria-expanded="false">Show all {{ $n }}</button>
    @endif
    <p class="kp-src">Places from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> &copy; OpenStreetMap contributors (ODbL), as mapped. Check that a place is open before you go.</p>
</div>
<style>
    .kp-lede { margin-top: .9rem; max-width: 46rem; color: #475569; line-height: 1.65; }
    .kp-areas { margin-top: .4rem; color: #64748b; font-size: .92rem; }
    .kp-group { margin-top: 1.6rem; }
    .kp-gh { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .4rem 1rem; font-weight: 800; font-size: 1.05rem; color: #0b1b2b; margin-bottom: .7rem; }
    .kp-more-link { font-size: .85rem; font-weight: 700; color: #13669c; }
    .kp-more-link:hover { text-decoration: underline; }
    /* a wrapping row, not a grid: the cards of a short last row share it instead of leaving empty columns */
    .kp-grid { display: flex; flex-wrap: wrap; gap: .6rem; }
    .kp-card { flex: 1 1 15.5rem; position: relative; display: flex; flex-direction: column; gap: .15rem; padding: .8rem 5.3rem .8rem .95rem; background: #fff; border: 1px solid #e7e0d2; border-radius: .9rem; min-height: 4.1rem; }
    .kp-name { font-weight: 700; color: #0b1b2b; line-height: 1.3; }
    .kp-meta { font-size: .8rem; color: #64748b; }
    .kp-map { position: absolute; top: 50%; right: .7rem; transform: translateY(-50%); display: inline-flex; align-items: center; gap: .25rem; padding: .35rem .6rem; border-radius: 999px; background: #eef6fb; color: #13669c; font-size: .78rem; font-weight: 700; }
    .kp-map svg { width: .95rem; height: .95rem; }
    .kp-map:hover { background: #13669c; color: #fff; }
    .kp:not(.is-open) .kp-x { display: none; }
    .kp:not(.is-open) .kp-group:not(:has(.kp-card:not(.kp-x))) { display: none; }
    .kp-toggle { margin-top: 1.1rem; padding: .6rem 1.1rem; border-radius: 999px; border: 1px solid #cbd5e1; background: #fff; font-weight: 700; color: #0b1b2b; }
    .kp-toggle:hover { border-color: #13669c; color: #13669c; }
    .kp-src { margin-top: 1.1rem; font-size: .78rem; color: #94a3b8; }
    .kp-src a { text-decoration: underline; }
</style>
<script>
    document.querySelectorAll('[data-kp-toggle]').forEach(function (b) {
        b.addEventListener('click', function () {
            var box = b.closest('[data-kp]'), open = !box.classList.contains('is-open');
            box.classList.toggle('is-open', open);
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
            b.textContent = open ? 'Show fewer' : 'Show all ' + box.querySelectorAll('.kp-card').length;
            if (!open) box.scrollIntoView({ block: 'start' });
        });
    });
</script>
