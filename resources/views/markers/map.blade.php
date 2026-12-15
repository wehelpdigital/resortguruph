{{-- The historical markers map (hub and province pages): every marker as a pin, grouped into
     numbered clusters while zoomed out, a search, and the list of the markers in view. Drawn with the
     Trace History map (history/map + history/engine), no library.
     Params: id, land (['d','labels'] or null: fetched with the pins), view [x0,y0,x1,y1] (first view),
     pins (array, or null to fetch pinsUrl when the map nears the screen), pinsUrl, count, label,
     heading, lede, eyebrow. --}}
@php
    use App\Services\HistoryTrails;
    $sid = $id ?? 'the-map';
    $lazy = $pins === null;
@endphp
<section class="ht mk pk-wrap py-8" id="{{ $sid }}" aria-labelledby="{{ $sid }}-h" data-mk
    @if($lazy) data-mk-land="{{ route('things-map.land', [], false) }}" data-mk-pins="{{ $pinsUrl }}" @endif
    style="scroll-margin-top: var(--rg-header-h, 76px)">
    @if(!empty($eyebrow))<p class="pk-eyebrow">{{ $eyebrow }}</p>@endif
    <h2 class="pk-h2 mt-1" id="{{ $sid }}-h">{{ $heading }}</h2>
    @if(!empty($lede))<p class="mt-2 mb-5 max-w-3xl text-slate-600 leading-relaxed">{{ $lede }}</p>@endif
    <div class="ht-hub mk-hub">
        <div class="min-w-0">
            @include('history.map', ['land' => $land ?? ['d' => '', 'labels' => []], 'view' => $view, 'label' => $label, 'bar' => false, 'fitLabel' => 'Show every marker', 'fitTitle' => 'Every marker'])
            <p class="mk-legend"><span class="mk-legend__dot mk-legend__dot--w"></span> Researched page <span class="mk-legend__dot"></span> Inscription and photo <span class="mk-legend__dot mk-legend__dot--cl">9</span> Several markers, tap to zoom in</p>
            <p class="ht-credit">Marker positions from Wikidata (CC0), as mapped by the Encyclopedia of Philippine Heritage. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
        </div>
        <div class="mk-side">
            <label class="mk-search">
                <span class="mk-search__label">Find a marker</span>
                <input type="search" data-mk-q placeholder="A hero, a church, a town" autocomplete="off">
            </label>
            <p class="mk-count" data-mk-count aria-live="polite"></p>
            <ul class="mk-list" data-mk-list></ul>
        </div>
    </div>
</section>
@if(!$lazy)
<script type="application/json" data-mk-data="{{ $sid }}">{!! json_encode(['pins' => $pins], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif

@once
@include('history.style')
@include('markers.style')
@include('history.engine')
<script>
window.MkMap = function (sec, P, labels) {
    var box = sec.querySelector('[data-ht-map]');
    var NS = 'http://www.w3.org/2000/svg';
    var arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function el(tag, attrs, parent) { var e = document.createElementNS(NS, tag); for (var k in attrs) e.setAttribute(k, attrs[k]); if (parent) parent.appendChild(e); return e; }
    // P: [x, y, name, place, url, year, written, photo]
    var stops = P.map(function (p) { return { x: p[0], y: p[1], title: p[2], name: p[2], place: p[3] }; });
    var bbox = box0(P.map(function (_, i) { return i; }));
    var pop = document.createElement('div');
    pop.className = 'ht-pop mk-pop'; pop.hidden = true; pop.setAttribute('role', 'dialog');
    box.appendChild(pop);
    var shown = P.map(function () { return true; }), q = '', popPin = -1, popCl = null;
    var m = HtMap(box, { stops: stops, labels: labels || [] }, {
        pinR: 5.5, numbers: false, labelMin: 70,
        insets: function () { return [24, 56, 24, 20]; },
        onPin: function (i) { openPin(i); },
        onFit: function () { closePop(); fitShown(); },
        onView: view
    });
    m.pins.forEach(function (p, i) { if (P[i][6]) p.g.classList.add('mk-pin--w'); });
    var gC = el('g', { 'class': 'mk-clusters' });
    m.svg.insertBefore(gC, m.svg.querySelector('[data-ht-tag]'));

    function box0(list) {
        var b = [1e9, 1e9, -1e9, -1e9];
        list.forEach(function (i) { b[0] = Math.min(b[0], P[i][0]); b[1] = Math.min(b[1], P[i][1]); b[2] = Math.max(b[2], P[i][0]); b[3] = Math.max(b[3], P[i][1]); });
        return b;
    }
    // clusters: markers closer than about 38 px on screen share one numbered circle; the grid is
    // rebuilt only when the zoom crosses a step, so panning keeps the same groups
    var cell = -1, busy = false, clusters = [], timer = 0;
    function view() {
        if (busy) return;
        var k = m.px(), c = Math.pow(2, Math.round(Math.log(k * 38) / Math.LN2 * 2) / 2);
        if (c !== cell) { cell = c; recluster(); }
        clusters.forEach(function (cl) { cl.g.setAttribute('transform', 'translate(' + cl.x.toFixed(2) + ' ' + cl.y.toFixed(2) + ') scale(' + k.toFixed(5) + ')'); });
        placePop();
        clearTimeout(timer); timer = setTimeout(list, 120);
    }
    function recluster() {
        var cells = {}, hide = P.map(function () { return true; }), k = m.px();
        P.forEach(function (p, i) { if (!shown[i]) return; var key = Math.floor(p[0] / cell) + ':' + Math.floor(p[1] / cell); (cells[key] = cells[key] || []).push(i); });
        var groups = Object.keys(cells).map(function (key) {
            var ids = cells[key], x = 0, y = 0;
            ids.forEach(function (i) { x += P[i][0]; y += P[i][1]; });
            return { ids: ids, x: x / ids.length, y: y / ids.length };
        });
        // circles of neighbouring cells can still overlap on screen: merge those until none do
        function rad(g) { return g.ids.length === 1 ? 7 : 14 + Math.min(9, Math.log(g.ids.length) / Math.LN2 * 2.2); }
        for (var pass = 0, merged = true; merged && pass < 8; pass++) {
            merged = false;
            for (var a = 0; a < groups.length; a++) {
                var A = groups[a];
                for (var b = groups.length - 1; b > a; b--) {
                    var B = groups[b];
                    if (Math.abs(A.x - B.x) / k > 60 || Math.abs(A.y - B.y) / k > 60) continue;
                    if (Math.hypot(A.x - B.x, A.y - B.y) / k >= rad(A) + rad(B) + 2) continue;
                    var na = A.ids.length, nb = B.ids.length;
                    A.x = (A.x * na + B.x * nb) / (na + nb); A.y = (A.y * na + B.y * nb) / (na + nb);
                    A.ids = A.ids.concat(B.ids);
                    groups.splice(b, 1);
                    merged = true;
                }
            }
        }
        gC.textContent = ''; clusters = [];
        groups.forEach(function (gr) {
            var ids = gr.ids;
            if (ids.length === 1) { hide[ids[0]] = false; return; }
            var x = gr.x, y = gr.y, w = 0;
            ids.forEach(function (i) { if (P[i][6]) w++; });
            var r = 10 + Math.min(9, Math.log(ids.length) / Math.LN2 * 2.2);
            var g = el('g', { 'class': 'mk-cl' + (w ? ' mk-cl--w' : ''), tabindex: '0', role: 'button', 'aria-label': ids.length + ' markers here, zoom in' }, gC);
            el('circle', { 'class': 'mk-cl__halo', r: (r + 4).toFixed(1) }, g);
            el('circle', { 'class': 'mk-cl__dot', r: r.toFixed(1) }, g);
            var t = el('text', { y: '.5' }, g); t.textContent = ids.length;
            var cl = { g: g, x: x, y: y, ids: ids };
            g.addEventListener('click', function () { openCluster(cl); });
            g.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openCluster(cl); } });
            clusters.push(cl);
        });
        busy = true;
        m.pins.forEach(function (p, i) { p.hide = hide[i]; });
        m.place();
        busy = false;
    }
    function openCluster(cl) {
        var b = box0(cl.ids), span = Math.max(b[2] - b[0], b[3] - b[1]);
        // markers at almost the same spot cannot be pulled apart by zooming: list them
        if (span < cell * .35 || m.vb()[2] < 9) { openList(cl); return; }
        closePop();
        m.fitTo(b, .25, Math.max(span * .6, 3));
    }

    function placeAt(x, y) {
        var xy = m.toScreen(x, y), w = box.clientWidth, h = box.clientHeight;
        if (xy[0] < 0 || xy[0] > w || xy[1] < 0 || xy[1] > h) { pop.hidden = true; return; }
        pop.hidden = false;
        var half = Math.min(pop.offsetWidth / 2, w / 2 - 8);
        pop.style.left = Math.max(half + 8, Math.min(w - half - 8, xy[0])) + 'px';
        var above = xy[1] - pop.offsetHeight - 22 > 0;
        pop.style.top = xy[1] + 'px';
        pop.style.transform = above ? 'translate(-50%, calc(-100% - 14px))' : 'translate(-50%, 14px)';
    }
    function placePop() {
        if (popPin >= 0) placeAt(P[popPin][0], P[popPin][1]);
        else if (popCl) placeAt(popCl.x, popCl.y);
    }
    var xBtn = '<button type="button" class="ht-pop__x" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>';
    function openPin(i) {
        var p = P[i];
        popPin = i; popCl = null;
        pop.classList.remove('mk-pop--list');
        pop.innerHTML = xBtn
            + (p[7] ? '<span class="mk-pop__img"><img src="' + esc(p[7]) + '" alt="" loading="lazy" decoding="async"></span>' : '')
            + '<p class="ht-pop__trail">' + esc([p[3], p[5]].filter(Boolean).join(' · ')) + '</p>'
            + '<p class="ht-pop__t">' + esc(p[2]) + '</p>'
            + '<a href="' + esc(p[4]) + '">' + (p[6] ? 'Read about this marker' : 'Read the inscription') + ' ' + arrow + '</a>';
        pop.querySelector('.ht-pop__x').addEventListener('click', closePop);
        m.pins.forEach(function (q, k) { q.g.classList.toggle('is-active', k === i); q.scale = k === i ? 1.6 : 1; });
        m.pins[i].g.parentNode.appendChild(m.pins[i].g);
        m.place();
        placePop();
        markRows();
    }
    function openList(cl) {
        popPin = -1; popCl = cl;
        pop.classList.add('mk-pop--list');
        var ids = cl.ids.slice().sort(function (a, b) { return P[b][6] - P[a][6] || (P[a][2] < P[b][2] ? -1 : 1); });
        pop.innerHTML = xBtn + '<p class="ht-pop__trail">' + ids.length + ' markers here</p>'
            + '<ul class="mk-pop__rows">' + ids.map(function (i) { var p = P[i]; return '<li' + (p[6] ? ' class="is-w"' : '') + '><a href="' + esc(p[4]) + '">' + esc(p[2]) + '</a><small>' + esc([p[3], p[5]].filter(Boolean).join(' · ')) + '</small></li>'; }).join('') + '</ul>';
        pop.querySelector('.ht-pop__x').addEventListener('click', closePop);
        placePop();
    }
    function closePop() {
        if (popPin < 0 && !popCl) return;
        popPin = -1; popCl = null; pop.hidden = true;
        m.pins.forEach(function (q) { q.g.classList.remove('is-active'); q.scale = 1; });
        m.place();
        markRows();
    }

    // the side list: markers matching the search, in view, researched ones first
    var listEl = sec.querySelector('[data-mk-list]'), count = sec.querySelector('[data-mk-count]'), input = sec.querySelector('[data-mk-q]');
    var MAX = 40;
    function list() {
        var vb = m.vb(), inView = [], total = 0;
        P.forEach(function (p, i) {
            if (!shown[i]) return;
            total++;
            if (p[0] >= vb[0] && p[0] <= vb[0] + vb[2] && p[1] >= vb[1] && p[1] <= vb[1] + vb[3]) inView.push(i);
        });
        inView.sort(function (a, b) { return P[b][6] - P[a][6] || (P[a][2] < P[b][2] ? -1 : 1); });
        listEl.innerHTML = inView.slice(0, MAX).map(function (i) {
            var p = P[i];
            return '<li><button type="button" class="mk-row' + (p[6] ? ' mk-row--w' : '') + (i === popPin ? ' is-on' : '') + '" data-mk-i="' + i + '"><span class="mk-row__dot" aria-hidden="true"></span><span class="mk-row__txt"><b>' + esc(p[2]) + '</b><small>' + esc([p[3], p[5]].filter(Boolean).join(' · ')) + '</small></span></button></li>';
        }).join('') || '<li class="mk-none">No marker in this part of the map' + (q ? ' matches “' + esc(q) + '”' : '') + '.</li>';
        count.textContent = (q ? total + ' match' + (total === 1 ? '' : 'es') + ' · ' : '') + inView.length + ' in view' + (inView.length > MAX ? ', the first ' + MAX + ' listed (zoom in for the rest)' : '');
    }
    function markRows() { listEl.querySelectorAll('.mk-row').forEach(function (b) { b.classList.toggle('is-on', +b.getAttribute('data-mk-i') === popPin); }); }
    listEl.addEventListener('click', function (e) {
        var b = e.target.closest('[data-mk-i]');
        if (!b) return;
        var i = +b.getAttribute('data-mk-i'), p = P[i];
        m.fitTo([p[0] - .6, p[1] - .6, p[0] + .6, p[1] + .6], .1, 4);
        setTimeout(function () { openPin(i); }, 950);
        var r = box.getBoundingClientRect();
        if (window.innerWidth < 1024 && (r.top < 0 || r.bottom > window.innerHeight)) box.scrollIntoView({ block: 'center', behavior: 'smooth' });
    });
    function norm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
    var hay = P.map(function (p) { return norm(p[2] + ' ' + p[3] + ' ' + p[5]); });
    var qt = 0;
    input.addEventListener('input', function () {
        clearTimeout(qt);
        qt = setTimeout(function () {
            q = input.value.trim();
            var words = norm(q).split(/\s+/).filter(Boolean);
            P.forEach(function (_, i) { shown[i] = words.every(function (w) { return hay[i].indexOf(w) >= 0; }); });
            closePop();
            cell = -1;
            if (q) fitShown(); else { view(); }
        }, 200);
    });
    function fitShown() {
        var ids = []; shown.forEach(function (s, i) { if (s) ids.push(i); });
        if (!ids.length) { view(); return; }
        var b = box0(ids);
        m.fitTo(b, .1, ids.length === 1 ? 6 : 40);
    }
    m.svg.addEventListener('click', function (e) { if ((popPin >= 0 || popCl) && !(e.target.closest && e.target.closest('.ht-pin, .mk-cl'))) closePop(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePop(); });

    m.setVB(m.fit(bbox, .04, 60));
    return m;
};
</script>
@endonce
<script>
(function () {
    var sec = document.getElementById(@json($sid));
    if (!sec || !window.MkMap) return;
    var inline = document.querySelector('[data-mk-data="' + sec.id + '"]');
    if (inline) { var d = JSON.parse(inline.textContent); if (d.pins.length) MkMap(sec, d.pins, @json(($land ?? [])['labels'] ?? [])); return; }
    var box = sec.querySelector('[data-ht-map]'), started = false;
    function start() {
        if (started || !window.fetch) return;
        started = true;
        box.classList.add('is-loading');
        Promise.all([sec.getAttribute('data-mk-land'), sec.getAttribute('data-mk-pins')].map(function (u) {
            return fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
        })).then(function (r) {
            box.classList.remove('is-loading');
            box.querySelector('.ht-land').setAttribute('d', r[0].d);
            if (r[1].pins && r[1].pins.length) MkMap(sec, r[1].pins, r[0].labels);
        }).catch(function () { box.classList.remove('is-loading'); started = false; });
    }
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) { if (es.some(function (e) { return e.isIntersecting; })) { io.disconnect(); start(); } }, { rootMargin: '600px 0px' });
        io.observe(sec);
    } else start();
})();
</script>
