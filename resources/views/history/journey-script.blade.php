{{-- The scroll-driven journey map of a Trace History page (history/show) and a hero page (heroes/show):
     the first [data-ht-map] on the page follows the [data-ht-step] cards of .ht-list (sticky beside them on
     desktop, above them on phones), with Play, previous and next. Param: mapData (kind, title, bbox, stops,
     edges, labels). --}}
@include('history.engine')
<script>
(function () {
    var D = @json($mapData);
    var box = document.querySelector('[data-ht-map]'), mapcol = document.querySelector('[data-ht-mapcol]');
    if (!box || !window.HtMap || !D.stops.length) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var journey = D.kind === 'journey', N = D.stops.length;
    var cards = [].slice.call(document.querySelectorAll('[data-ht-step]'));
    var list = document.querySelector('.ht-list');
    var bar = box.querySelector('.ht-bar'), kEl = box.querySelector('[data-ht-k]'), tEl = box.querySelector('[data-ht-t]');
    var playBtn = box.querySelector('[data-ht-play]'), playLabel = box.querySelector('[data-ht-playlabel]');
    var prevBtn = box.querySelector('[data-ht-prev]'), nextBtn = box.querySelector('[data-ht-next]');
    var active = -2, auto = false, autoT = 0, playing = false, playT = 0;

    var m = HtMap(box, D, {
        pinR: 12, numbers: true,
        insets: function () { return [34, 60, (bar ? bar.offsetHeight : 0) + 34, 26]; },
        onPin: function (i) { stopPlay(); go(i); },
        onUser: stopPlay,
        onFit: function () { stopPlay(); go(-1); }
    });

    function camera(i, ms) {
        if (i < 0) { m.fitTo(D.bbox, .1, journey ? 30 : 80, ms); return; }
        var s = D.stops[i], pts = [s];
        if (journey) s.from.forEach(function (f) { pts.push(D.stops[f]); });
        var b = [Infinity, Infinity, -Infinity, -Infinity];
        pts.forEach(function (q) { b = [Math.min(b[0], q.x), Math.min(b[1], q.y), Math.max(b[2], q.x), Math.max(b[3], q.y)]; });
        m.fitTo(b, journey ? .32 : .25, journey ? (pts.length > 1 ? 10 : 26) : 90, ms);
    }
    function activate(i, ms) {
        if (i === active) return;
        var back = i < active;
        active = i;
        m.pins.forEach(function (p, k) {
            p.g.classList.toggle('is-active', k === i);
            p.g.classList.toggle('is-future', journey && i >= 0 && k > i);
            p.scale = k === i ? 1.3 : 1;
        });
        if (i >= 0) m.pins[i].g.parentNode.appendChild(m.pins[i].g);
        m.edges.forEach(function (e, k) {
            var on = journey && (i < 0 || e.b <= i);
            e.on.style.transitionDelay = i < 0 && on && !back ? (k * 0.09).toFixed(2) + 's' : '0s';
            e.on.classList.toggle('is-on', on);
            e.arrow.classList.toggle('is-on', on);
        });
        m.tag(i, i >= 0 ? D.stops[i].name : '');
        cards.forEach(function (c, k) { c.classList.toggle('is-active', k === i); });
        if (kEl) kEl.textContent = i < 0 ? (D.allLabel || (journey ? 'The whole route' : 'All the places')) + ' · ' + (D.total || N) + ' stops' : 'Stop ' + (D.stops[i].n || i + 1) + ' of ' + (D.total || N) + (D.stops[i].date ? ' · ' + D.stops[i].date : '');
        if (tEl) tEl.textContent = i < 0 ? D.title : D.stops[i].title;
        if (prevBtn) prevBtn.disabled = i < 0;
        if (nextBtn) nextBtn.disabled = i >= N - 1;
        camera(i, ms);
    }

    // the stop whose card has crossed the focus line is the active one (above all cards: the whole trail)
    function phone() { return window.innerWidth < 1024; }
    function focusLine() {
        if (phone()) { var r = mapcol.getBoundingClientRect(); return Math.max(r.bottom, 0) + (window.innerHeight - Math.max(r.bottom, 0)) * .3; }
        return window.innerHeight * .42;
    }
    function sync() {
        var fl = focusLine(), cur = -1;
        for (var k = 0; k < cards.length; k++) { if (cards[k].getBoundingClientRect().top <= fl) cur = k; else break; }
        activate(cur);
    }
    var ticking = false;
    window.addEventListener('scroll', function () {
        if (auto) { clearTimeout(autoT); autoT = setTimeout(function () { auto = false; }, 200); return; }
        if (!ticking) { ticking = true; requestAnimationFrame(function () { ticking = false; sync(); }); }
    }, { passive: true });

    function topOffset() {
        var top = parseFloat(getComputedStyle(mapcol).top) || 70;
        return phone() ? top + mapcol.offsetHeight + 14 : top + 8;
    }
    function go(i) {
        i = Math.max(-1, Math.min(N - 1, i));
        activate(i);
        var target = i < 0 ? list : cards[i];
        var y = target.getBoundingClientRect().top + window.pageYOffset - topOffset();
        if (Math.abs(y - window.pageYOffset) < 4) return;
        auto = true; clearTimeout(autoT);
        autoT = setTimeout(function () { auto = false; }, 700);
        window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
    }

    function stopPlay() {
        if (!playing) return;
        playing = false; clearTimeout(playT);
        if (playBtn) { playBtn.classList.remove('is-playing'); playBtn.setAttribute('aria-label', 'Play the trail'); }
        if (playLabel) playLabel.textContent = 'Play';
    }
    function schedule() {
        clearTimeout(playT);
        playT = setTimeout(function () {
            if (!playing) return;
            if (active >= N - 1) { stopPlay(); return; }
            go(active + 1); schedule();
        }, 5200);
    }
    if (playBtn) playBtn.addEventListener('click', function () {
        if (playing) { stopPlay(); return; }
        playing = true;
        playBtn.classList.add('is-playing'); playBtn.setAttribute('aria-label', 'Pause');
        if (playLabel) playLabel.textContent = 'Pause';
        go(active >= N - 1 ? 0 : active + 1);
        schedule();
    });
    if (prevBtn) prevBtn.addEventListener('click', function () { stopPlay(); go(active - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { stopPlay(); go(active + 1); });
    document.querySelectorAll('[data-ht-go]').forEach(function (b) { b.addEventListener('click', function () { stopPlay(); go(+b.getAttribute('data-ht-go')); }); });
    ['wheel', 'touchstart', 'keydown'].forEach(function (ev) {
        window.addEventListener(ev, function (e) { if (playing && !(e.target && e.target.closest && e.target.closest('[data-ht-ctl]'))) stopPlay(); }, { passive: true });
    });

    // first view: the whole trail, the route drawing itself in
    m.setVB(m.fit(D.bbox, .1, journey ? 30 : 80));
    requestAnimationFrame(function () { sync(); if (active === -2) activate(-1, 0); });
})();
</script>
