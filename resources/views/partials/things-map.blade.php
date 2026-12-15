{{-- A Things to Do map (App\Services\ThingsMap): one pin per place the page's items name, filter chips
     (categories, or months for the fiestas), a picker for one item, the list of places and a popover
     per pin. Drawn with the Trace History map (history/map + history/engine), no library.
     Params: map (ThingsMap::hub() / fiestas()), kind (activities | buys | cultures | foods | fiestas),
     wrap (bool: add the page column), id (section id, default "on-the-map"). Styles and script are
     inline: hub pages render their blocks to a string, so a @push would be lost. --}}
@php
    use App\Services\HistoryTrails;
    use App\Services\ThingsMap;

    $t = ThingsMap::TEXT[$kind] ?? ThingsMap::TEXT['activities'];
    $sid = $id ?? 'on-the-map';
    // the outlines and the places come from ThingsMapController when the map nears the screen
    $land = ['d' => '', 'labels' => []];
    $used = [];
    foreach ($map['places'] as $pl) foreach ($pl['rows'] as $r) $used[$map['items'][$r[0]]['f']] = true;
@endphp
@if(!empty($map['places']))
<section class="ht tm {{ !empty($wrap) ? 'pk-wrap' : '' }} py-8" id="{{ $sid }}" aria-labelledby="{{ $sid }}-h" data-tm data-tm-land="{{ route('things-map.land', [], false) }}" data-tm-data="{{ route('things-map.data', $kind, false) }}" style="scroll-margin-top: var(--rg-header-h, 76px)">
    <p class="pk-eyebrow">{{ number_format($map['count']) }} places on the map</p>
    <h2 class="pk-h2 mt-1" id="{{ $sid }}-h">{{ $t['h'] }}</h2>
    <p class="mt-2 mb-5 max-w-3xl text-slate-600 leading-relaxed">{{ $t['lede'] }}</p>
    <div class="tm-filters" role="group" aria-label="Show on the map">
        <button type="button" class="tm-chip is-on" data-tm-f="-1" aria-pressed="true">All</button>
        @foreach($map['filters'] as $fi => $f)
            @if(isset($used[$fi]))
                <button type="button" class="tm-chip" data-tm-f="{{ $fi }}" aria-pressed="false" style="--tm-c: {{ $f['color'] }}"><span class="tm-chip__dot" aria-hidden="true"></span>{{ $f['label'] }}</button>
            @endif
        @endforeach
    </div>
    <div class="ht-hub tm-hub">
        <div class="min-w-0">
            @include('history.map', ['land' => $land, 'view' => HistoryTrails::grow($map['bbox'], .05, 100), 'label' => 'Map of the Philippines with ' . $map['count'] . ' places', 'bar' => false, 'fitLabel' => 'Show every place', 'fitTitle' => 'Every place'])
            <p class="ht-credit">A pin stands for the town or site the guide names; where only a province is named, the pin sits at its centre. Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
        </div>
        <div class="tm-side">
            <label class="tm-pick">
                <span class="tm-pick__label">Show one {{ $t['noun'][0] }}</span>
                <select data-tm-item><option value="-1">{{ $t['pick'] }}</option></select>
            </label>
            <p class="tm-count" data-tm-count aria-live="polite"></p>
            <ul class="tm-list" data-tm-list></ul>
            <button type="button" class="tm-more" data-tm-more hidden></button>
        </div>
    </div>
</section>

@include('history.style')
<style>
    .tm .ht-map { --ht-c: #0f5788; }
    .tm .ht-map.is-loading::after { content: ""; position: absolute; left: 50%; top: 50%; width: 2rem; height: 2rem; margin: -1rem 0 0 -1rem; border-radius: 999px; border: 3px solid #cfe0ee; border-top-color: #0f5788; animation: tm-spin .8s linear infinite; }
    @keyframes tm-spin { to { transform: rotate(360deg); } }
    .tm-filters { display: flex; flex-wrap: wrap; gap: .45rem; margin: 0 0 1rem; }
    .tm-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .45rem .85rem; border-radius: 999px; border: 1px solid #dbe4ee; background: #fff; font-size: .8rem; font-weight: 700; color: #334155; cursor: pointer; transition: border-color .15s, background .15s, color .15s; }
    .tm-chip:hover { border-color: #b9d3e6; }
    .tm-chip.is-on { border-color: var(--tm-c, #0b1b2b); background: var(--tm-c, #0b1b2b); color: #fff; }
    .tm-chip__dot { width: .6rem; height: .6rem; border-radius: 999px; background: var(--tm-c); }
    .tm-chip.is-on .tm-chip__dot { background: #fff; }
    .tm-side { min-width: 0; display: flex; flex-direction: column; gap: .6rem; }
    @media (min-width: 1024px) { .tm-side { max-height: clamp(420px, 70vh, 760px); } }
    .tm-pick { display: flex; flex-direction: column; gap: .3rem; }
    .tm-pick__label { font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #64748b; }
    .tm-pick select { width: 100%; padding: .6rem 2.2rem .6rem .8rem; border: 1px solid #dbe4ee; border-radius: .8rem; background-color: #fff; font-size: .9rem; color: #0b1b2b; }
    .tm-count { margin: 0; font-size: .8rem; color: #64748b; }
    .tm-list { flex: 1 1 auto; min-height: 0; margin: 0; padding: 0 .3rem .5rem 0; list-style: none; display: flex; flex-direction: column; gap: .4rem; overflow-y: auto; scrollbar-width: thin; scrollbar-color: #c7d4e2 transparent; }
    @media (max-width: 1023px) { .tm-list { overflow: visible; } }
    .tm-row { display: flex; align-items: center; gap: .7rem; width: 100%; padding: .55rem .7rem; border: 1px solid #e3e9f0; border-radius: .85rem; background: #fff; text-align: left; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
    .tm-row:hover { border-color: #b9d3e6; }
    .tm-row.is-on { border-color: var(--tm-c, #0f5788); box-shadow: 0 0 0 3px color-mix(in srgb, var(--tm-c, #0f5788) 16%, transparent); }
    .tm-row__dot { flex: 0 0 auto; width: .75rem; height: .75rem; border-radius: 999px; background: var(--tm-c, #0f5788); box-shadow: 0 0 0 2.5px #fff, 0 0 0 4px var(--tm-c, #0f5788); }
    .tm-row__txt { flex: 1; min-width: 0; line-height: 1.3; }
    .tm-row__txt b { display: block; font-size: .88rem; color: #0b1b2b; }
    .tm-row__txt small { display: block; font-size: .74rem; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tm-more { align-self: flex-start; padding: .5rem .9rem; border: 1px solid #dbe4ee; border-radius: 999px; background: #fff; font-size: .8rem; font-weight: 800; color: #0f5788; cursor: pointer; }
    .tm .ht-pop { width: min(19rem, calc(100% - 1.5rem)); }
    .tm-pop__rows { margin: .45rem 0 0; padding: 0 .2rem 0 0; list-style: none; max-height: 15rem; overflow-y: auto; scrollbar-width: thin; }
    .tm-pop__rows li { display: grid; grid-template-columns: .55rem 1fr; gap: .1rem .5rem; padding: .4rem 0; border-top: 1px solid #eef2f6; }
    .tm-pop__rows li:first-child { border-top: 0; }
    .tm-pop__dot { width: .55rem; height: .55rem; margin-top: .38rem; border-radius: 999px; background: var(--tm-c); }
    .tm .ht-pop .tm-pop__rows a { display: inline; margin: 0; font-size: .86rem; font-weight: 800; color: #0b1b2b; text-decoration: none; }
    .tm .ht-pop .tm-pop__rows a:hover { color: #e2542f; text-decoration: underline; }
    .tm-pop__rows small { grid-column: 2; font-size: .74rem; line-height: 1.45; color: #64748b; }
</style>

@include('history.engine')
<script>
(function () {
    var sec = document.getElementById(@json($sid));
    var box = sec && sec.querySelector('[data-ht-map]');
    if (!box || !window.HtMap || !window.fetch) return;
    var started = false;
    function start() {
        if (started) return;
        started = true;
        box.classList.add('is-loading');
        Promise.all([sec.getAttribute('data-tm-land'), sec.getAttribute('data-tm-data')].map(function (u) {
            return fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
        })).then(function (r) {
            box.classList.remove('is-loading');
            box.querySelector('.ht-land').setAttribute('d', r[0].d);
            r[1].labels = r[0].labels;
            if (r[1].places && r[1].places.length) init(r[1]);
        }).catch(function () { box.classList.remove('is-loading'); started = false; });
    }
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) { if (es.some(function (e) { return e.isIntersecting; })) { io.disconnect(); start(); } }, { rootMargin: '700px 0px' });
        io.observe(sec);
    } else start();

function init(D) {
    var arrowSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function plural(n) { return n + ' ' + D.noun[n === 1 ? 0 : 1]; }
    var F = -1, IT = -1, popI = -1, listAll = false, vis = [];
    var stops = D.places.map(function (p) { return { x: p.x, y: p.y, title: p.name, name: p.name, place: '' }; });
    var pop = document.createElement('div');
    pop.className = 'ht-pop'; pop.hidden = true; pop.setAttribute('role', 'dialog');
    box.appendChild(pop);
    var m = HtMap(box, { stops: stops, labels: D.labels }, {
        pinR: 6, numbers: false, labelMin: 70,
        insets: function () { return [24, 56, 24, 20]; },
        onPin: function (i) { open(i); },
        onFit: function () { closePop(); fitVisible(); },
        onView: function () { placePop(); }
    });

    function rowsOf(i) {
        return D.places[i].rows.filter(function (r) { return (IT < 0 || r[0] === IT) && (F < 0 || D.items[r[0]].f === F); });
    }
    // the pin takes the colour of the kind most of its rows are
    function colourOf(rows) {
        var n = {}, best = -1, bc = 0;
        rows.forEach(function (r) { var f = D.items[r[0]].f; n[f] = (n[f] || 0) + 1; if (n[f] > bc) { bc = n[f]; best = f; } });
        return best >= 0 && D.filters[best] ? D.filters[best].color : '#0f5788';
    }
    function apply(fit) {
        vis = [];
        m.pins.forEach(function (p, i) {
            var rows = rowsOf(i);
            p.hide = !rows.length;
            p.rows = rows.length;
            p.scale = (i === popI ? 1.5 : 1) * (.85 + Math.min(rows.length, 8) * .07);
            p.c = colourOf(rows);
            p.g.style.setProperty('--ht-c', p.c);
            if (rows.length) vis.push(i);
        });
        vis.sort(function (a, b) { return m.pins[b].rows - m.pins[a].rows || (D.places[a].name < D.places[b].name ? -1 : 1); });
        if (popI >= 0 && m.pins[popI].hide) closePop();
        m.place();
        list();
        var nItems = {};
        vis.forEach(function (i) { rowsOf(i).forEach(function (r) { nItems[r[0]] = 1; }); });
        count.textContent = vis.length + ' place' + (vis.length === 1 ? '' : 's') + ' · ' + plural(Object.keys(nItems).length);
        if (fit) fitVisible();
        if (popI >= 0) open(popI, true);
    }
    function fitVisible() {
        if (!vis.length) return;
        var xs = vis.map(function (i) { return D.places[i].x; }), ys = vis.map(function (i) { return D.places[i].y; });
        m.fitTo([Math.min.apply(0, xs), Math.min.apply(0, ys), Math.max.apply(0, xs), Math.max.apply(0, ys)], .08, 70);
    }

    var listEl = sec.querySelector('[data-tm-list]'), more = sec.querySelector('[data-tm-more]'), count = sec.querySelector('[data-tm-count]');
    var SHORT = 12;
    function list() {
        var show = listAll || window.innerWidth >= 1024 ? vis : vis.slice(0, SHORT);
        listEl.innerHTML = show.map(function (i) {
            var p = D.places[i], rows = rowsOf(i);
            var names = rows.slice(0, 3).map(function (r) { return D.items[r[0]].n; }).join(', ') + (rows.length > 3 ? ' and ' + (rows.length - 3) + ' more' : '');
            return '<li><button type="button" class="tm-row' + (i === popI ? ' is-on' : '') + '" data-tm-place="' + i + '" style="--tm-c:' + m.pins[i].c + '">'
                + '<span class="tm-row__dot" aria-hidden="true"></span><span class="tm-row__txt"><b>' + esc(p.name) + (p.area ? (p.name === 'Metro Manila' ? ', all cities' : ' province') : '') + '</b><small>' + esc(names) + '</small></span></button></li>';
        }).join('');
        more.hidden = show.length >= vis.length;
        more.textContent = 'Show all ' + vis.length + ' places';
    }
    more.addEventListener('click', function () { listAll = true; list(); });
    listEl.addEventListener('click', function (e) {
        var b = e.target.closest('[data-tm-place]');
        if (!b) return;
        var i = +b.getAttribute('data-tm-place'), p = D.places[i];
        m.fitTo([p.x - 1, p.y - 1, p.x + 1, p.y + 1], .1, 90);
        open(i);
        var r = box.getBoundingClientRect();
        if (window.innerWidth < 1024 && (r.top < 0 || r.bottom > window.innerHeight)) box.scrollIntoView({ block: 'center', behavior: 'smooth' });
    });

    function placePop() {
        if (popI < 0) return;
        var s = D.places[popI], xy = m.toScreen(s.x, s.y), w = box.clientWidth, h = box.clientHeight;
        if (xy[0] < 0 || xy[0] > w || xy[1] < 0 || xy[1] > h) { pop.hidden = true; return; }
        pop.hidden = false;
        var half = Math.min(pop.offsetWidth / 2, w / 2 - 8);
        pop.style.left = Math.max(half + 8, Math.min(w - half - 8, xy[0])) + 'px';
        var above = xy[1] - pop.offsetHeight - 22 > 0;
        pop.style.top = xy[1] + 'px';
        pop.style.transform = above ? 'translate(-50%, calc(-100% - 14px))' : 'translate(-50%, 14px)';
    }
    function open(i, keep) {
        var p = D.places[i], rows = rowsOf(i);
        if (!rows.length) return;
        popI = i;
        pop.style.setProperty('--ht-c', m.pins[i].c);
        pop.innerHTML = '<button type="button" class="ht-pop__x" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>'
            + '<p class="ht-pop__trail">' + esc(plural(rows.length)) + (p.area ? (p.name === 'Metro Manila' ? ' · across the region' : ' · across the province') : '') + '</p>'
            + '<p class="ht-pop__t">' + esc(p.name) + '</p>'
            + '<ul class="tm-pop__rows">' + rows.map(function (r) {
                var it = D.items[r[0]], c = D.filters[it.f] ? D.filters[it.f].color : '#0f5788';
                return '<li style="--tm-c:' + c + '"><span class="tm-pop__dot" aria-hidden="true"></span><a href="' + esc(it.u) + '">' + esc(it.n) + '</a>' + (r[1] ? '<small>' + esc(r[1]) + '</small>' : '') + '</li>';
            }).join('') + '</ul>';
        pop.querySelector('.ht-pop__x').addEventListener('click', closePop);
        m.pins.forEach(function (q, k) { q.g.classList.toggle('is-active', k === i); q.scale = (k === i ? 1.5 : 1) * (.85 + Math.min(q.rows || 0, 8) * .07); });
        m.pins[i].g.parentNode.appendChild(m.pins[i].g);
        m.place();
        placePop();
        listEl.querySelectorAll('.tm-row').forEach(function (b) { b.classList.toggle('is-on', +b.getAttribute('data-tm-place') === i); });
    }
    function closePop() {
        if (popI < 0) return;
        popI = -1; pop.hidden = true;
        m.pins.forEach(function (q) { q.g.classList.remove('is-active'); q.scale = .85 + Math.min(q.rows || 0, 8) * .07; });
        m.place();
        listEl.querySelectorAll('.tm-row.is-on').forEach(function (b) { b.classList.remove('is-on'); });
    }

    // the item picker lists the items of the chosen kind
    var sel = sec.querySelector('[data-tm-item]'), firstOpt = sel.options[0].text;
    var placed = {};
    D.places.forEach(function (p) { p.rows.forEach(function (r) { placed[r[0]] = 1; }); });
    function fillPicker() {
        var opts = D.items.map(function (it, k) { return [it.n, k]; }).filter(function (o) { return placed[o[1]] && (F < 0 || D.items[o[1]].f === F); });
        opts.sort(function (a, b) { return a[0].localeCompare(b[0]); });
        sel.innerHTML = '<option value="-1">' + esc(firstOpt) + '</option>' + opts.map(function (o) { return '<option value="' + o[1] + '"' + (o[1] === IT ? ' selected' : '') + '>' + esc(o[0]) + '</option>'; }).join('');
    }
    sel.addEventListener('change', function () { IT = +sel.value; closePop(); apply(true); });
    sec.querySelectorAll('[data-tm-f]').forEach(function (b) {
        b.addEventListener('click', function () {
            F = +b.getAttribute('data-tm-f');
            sec.querySelectorAll('[data-tm-f]').forEach(function (o) { var on = o === b; o.classList.toggle('is-on', on); o.setAttribute('aria-pressed', on ? 'true' : 'false'); });
            if (IT >= 0 && F >= 0 && D.items[IT].f !== F) IT = -1;
            fillPicker();
            listAll = false;
            apply(true);
        });
    });
    m.svg.addEventListener('click', function (e) { if (popI >= 0 && !(e.target.closest && e.target.closest('.ht-pin'))) closePop(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && popI >= 0) closePop(); });
    var rw = 0;
    window.addEventListener('resize', function () { clearTimeout(rw); rw = setTimeout(list, 150); });

    fillPicker();
    m.setVB(m.fit(D.bbox, .04, 100));
    apply(false);
}
})();
</script>
@endif
