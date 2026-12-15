{{-- Map engine of the Trace History pages (no library): window.HtMap(box, data, options).
     data: stops [{x, y, n, title, name, place, c?}], edges [[from, to, colour?]], labels [[name, x, y, width]]
     options: pinR (px), numbers (bool), onPin(i), onUser(), onView(), insets() -> [top, right, bottom, left] px.
     A pin's `scale` and `hide` can be changed from outside; call place() after.
     Pins, labels and arrows keep their size on screen: each is scaled by the svg units per pixel (k),
     which also sits on the svg as --k for the stroke widths in history/style. --}}
<script>
window.HtMap = function (box, D, o) {
    var NS = 'http://www.w3.org/2000/svg';
    var svg = box.querySelector('svg');
    var gLabels = svg.querySelector('[data-ht-labels]'), gRoute = svg.querySelector('[data-ht-route]'), gPins = svg.querySelector('[data-ht-pins]'), gTag = svg.querySelector('[data-ht-tag]');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var hintEl = box.querySelector('[data-ht-hint]');
    var b0 = (svg.getAttribute('viewBox') || '0 0 1000 1753').split(/\s+/).map(Number);
    var vb = b0.slice(), anim = null, last = null, moved = false;
    o = o || {};

    function el(tag, attrs, parent) { var e = document.createElementNS(NS, tag); for (var k in attrs) e.setAttribute(k, attrs[k]); if (parent) parent.appendChild(e); return e; }
    function size() { var r = svg.getBoundingClientRect(); return [r.width || box.clientWidth || 1, r.height || box.clientHeight || 1]; }
    function px() { return vb[2] / size()[0]; }

    var labels = (D.labels || []).map(function (l) {
        var g = el('g', { 'class': 'ht-plabel' }, gLabels), t = el('text', {}, g);
        t.textContent = String(l[0]).toUpperCase();
        return { g: g, x: l[1], y: l[2], w: l[3], len: String(l[0]).length };
    }).sort(function (a, b) { return b.w - a.w; });

    var edges = (D.edges || []).map(function (e) {
        var a = D.stops[e[0]], b = D.stops[e[1]];
        var dx = b.x - a.x, dy = b.y - a.y, len = Math.hypot(dx, dy) || 1, bend = (o.bend || .14) * len;
        var cx = (a.x + b.x) / 2 - dy / len * bend, cy = (a.y + b.y) / 2 + dx / len * bend;
        var d = 'M' + a.x + ' ' + a.y + 'Q' + cx.toFixed(2) + ' ' + cy.toFixed(2) + ' ' + b.x + ' ' + b.y;
        var g = el('g', { 'class': 'ht-segs' + (o.segClass ? ' ' + o.segClass : '') }, gRoute);
        if (e[2]) g.style.setProperty('--ht-c', e[2]);
        var base = el('path', { d: d, 'class': 'ht-seg ht-seg--base' }, g);
        var on = el('path', { d: d, 'class': 'ht-seg ht-seg--on', pathLength: 1 }, g);
        var arrow = el('g', { 'class': 'ht-arrow' }, g);
        el('path', { d: 'M-4.5 -4.2L4.5 0L-4.5 4.2z' }, arrow);
        return { a: e[0], b: e[1], g: g, base: base, on: on, arrow: arrow, len: len, mx: .25 * a.x + .5 * cx + .25 * b.x, my: .25 * a.y + .5 * cy + .25 * b.y, ang: Math.atan2(dy, dx) * 180 / Math.PI };
    });

    var R = o.pinR || 12;
    var pins = D.stops.map(function (s, i) {
        var g = el('g', { 'class': 'ht-pin', tabindex: '0', role: 'button', 'aria-label': (o.numbers ? 'Stop ' + s.n + ': ' : '') + s.title + (s.place ? ', ' + s.place : '') }, gPins);
        if (s.c) g.style.setProperty('--ht-c', s.c);
        el('circle', { 'class': 'ht-pin__ring', r: R }, g);
        el('circle', { 'class': 'ht-pin__dot', r: R }, g);
        if (o.numbers) { var t = el('text', { y: '.5' }, g); t.textContent = s.n; }
        var tt = el('title', {}, g); tt.textContent = (o.numbers ? s.n + '. ' : '') + s.name + (s.place ? ', ' + s.place : '');
        g.addEventListener('click', function (ev) { if (moved) return; if (o.onPin) o.onPin(i, ev); });
        g.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); if (o.onPin) o.onPin(i, ev); } });
        return { g: g, s: s, scale: 1 };
    });

    var tagG = el('g', { 'class': 'ht-tag' }, gTag), tagT = el('text', {}, tagG), tagI = -1, tagW = 0;

    function inView(x, y, m) { m = m || 0; return x >= vb[0] - m && x <= vb[0] + vb[2] + m && y >= vb[1] - m && y <= vb[1] + vb[3] + m; }
    function place() {
        var k = px();
        svg.style.setProperty('--k', k.toFixed(5));
        // a pin with .hide set (the Things to Do maps' filters) is left out, also of the label check below
        pins.forEach(function (p) { p.g.style.display = p.hide ? 'none' : ''; if (!p.hide) p.g.setAttribute('transform', 'translate(' + p.s.x + ' ' + p.s.y + ') scale(' + (k * p.scale).toFixed(5) + ')'); });
        edges.forEach(function (e) {
            var show = e.len / k > 54 && inView(e.mx, e.my);
            e.arrow.style.display = show ? '' : 'none';
            if (show) e.arrow.setAttribute('transform', 'translate(' + e.mx.toFixed(2) + ' ' + e.my.toFixed(2) + ') rotate(' + e.ang.toFixed(1) + ') scale(' + k.toFixed(5) + ')');
        });
        // province names: the big ones first, none over a pin or another name
        var taken = pins.filter(function (p) { return !p.hide; }).map(function (p) { var r = R * p.scale + 3, x = (p.s.x - vb[0]) / k, y = (p.s.y - vb[1]) / k; return [x - r, y - r, x + r, y + r]; });
        labels.forEach(function (l) {
            var on = l.w / k > (o.labelMin || 90) && inView(l.x, l.y);
            if (on) {
                var x = (l.x - vb[0]) / k, y = (l.y - vb[1]) / k, hw = l.len * 3.7 + 4, rect = [x - hw, y - 9, x + hw, y + 5];
                for (var t = 0; t < taken.length; t++) { var q = taken[t]; if (rect[0] < q[2] && rect[2] > q[0] && rect[1] < q[3] && rect[3] > q[1]) { on = false; break; } }
                if (on) taken.push(rect);
            }
            l.g.style.display = on ? '' : 'none';
            if (on) l.g.setAttribute('transform', 'translate(' + l.x + ' ' + l.y + ') scale(' + k.toFixed(5) + ')');
        });
        if (tagI >= 0 && pins[tagI]) {
            // the name goes right of the pin, or left when it would run under the zoom buttons
            var p = pins[tagI], sx = (p.s.x - vb[0]) / k, gap = R * p.scale + 7, tw = tagW || 120;
            var right = sx + gap + tw < size()[0] - 58 || sx - gap - tw < 8;
            tagG.style.display = '';
            tagG.setAttribute('transform', 'translate(' + p.s.x + ' ' + p.s.y + ') scale(' + k.toFixed(5) + ')');
            tagT.setAttribute('x', right ? gap : -gap);
            tagT.setAttribute('y', 4.5);
            tagT.setAttribute('text-anchor', right ? 'start' : 'end');
        } else tagG.style.display = 'none';
        if (o.onView) o.onView();
    }
    function setVB(v) { vb = v; svg.setAttribute('viewBox', v.map(function (n) { return n.toFixed(2); }).join(' ')); place(); }

    // fly: the centre moves in a straight line, the zoom changes geometrically and backs out a little on long hops
    function animateVB(to, ms) {
        if (anim) cancelAnimationFrame(anim);
        anim = null;
        if (reduce || !ms) { setVB(to); return; }
        var from = vb.slice(), t0 = performance.now();
        var fc = [from[0] + from[2] / 2, from[1] + from[3] / 2], tc = [to[0] + to[2] / 2, to[1] + to[3] / 2];
        var dist = Math.hypot(tc[0] - fc[0], tc[1] - fc[1]), wmax = Math.max(from[2], to[2]);
        var bump = Math.min(1.4, Math.max(0, dist / wmax - .5)) * .55;
        if (bump > .1) ms += 350;
        function step(t) {
            var q = Math.min(1, (t - t0) / ms), e = q < .5 ? 4 * q * q * q : 1 - Math.pow(-2 * q + 2, 3) / 2, f = 1 + bump * Math.sin(Math.PI * e);
            var w = from[2] * Math.pow(to[2] / from[2], e) * f, h = from[3] * Math.pow(to[3] / from[3], e) * f;
            var cx = fc[0] + (tc[0] - fc[0]) * e, cy = fc[1] + (tc[1] - fc[1]) * e;
            setVB([cx - w / 2, cy - h / 2, w, h]);
            anim = q < 1 ? requestAnimationFrame(step) : null;
        }
        anim = requestAnimationFrame(step);
    }
    // a view box that shows box b (x0, y0, x1, y1) in the part of the map not covered by the controls
    function fit(b, pad, minExt) {
        var s = size(), ins = o.insets ? o.insets() : [0, 0, 0, 0];
        var aw = Math.max(80, s[0] - ins[1] - ins[3]), ah = Math.max(80, s[1] - ins[0] - ins[2]);
        var bw = Math.max(b[2] - b[0], minExt || 0) * (1 + 2 * pad), bh = Math.max(b[3] - b[1], (minExt || 0) * .7) * (1 + 2 * pad);
        var sc = Math.min(aw / bw, ah / bh, s[0] / 7);
        var cx = (b[0] + b[2]) / 2, cy = (b[1] + b[3]) / 2;
        return [cx - (ins[3] + aw / 2) / sc, cy - (ins[0] + ah / 2) / sc, s[0] / sc, s[1] / sc];
    }
    function fitTo(b, pad, minExt, ms) { last = [b, pad, minExt]; animateVB(fit(b, pad, minExt), ms == null ? 900 : ms); }

    function zoomBy(f, cx, cy) {
        if (cx == null) { cx = vb[0] + vb[2] / 2; cy = vb[1] + vb[3] / 2; }
        var nw = vb[2] / f, nh = vb[3] / f;
        if (nw < 5 || nw > 2600) return;
        animateVB([cx - (cx - vb[0]) / f, cy - (cy - vb[1]) / f, nw, nh], 280);
    }
    var hintT;
    function hint(t) { if (!hintEl) return; hintEl.textContent = t; hintEl.classList.add('is-on'); clearTimeout(hintT); hintT = setTimeout(function () { hintEl.classList.remove('is-on'); }, 1600); }
    box.querySelectorAll('[data-ht-zoom]').forEach(function (b) {
        b.addEventListener('click', function () {
            var a = b.getAttribute('data-ht-zoom');
            if (o.onUser) o.onUser();
            if (a === 'fit') { if (o.onFit) o.onFit(); return; }
            zoomBy(a === 'in' ? 1.7 : 1 / 1.7);
        });
    });
    box.addEventListener('wheel', function (e) {
        if (!e.ctrlKey && !e.metaKey) { hint('Hold Ctrl (or ⌘) and scroll to zoom'); return; }
        e.preventDefault();
        if (o.onUser) o.onUser();
        var r = svg.getBoundingClientRect();
        zoomBy(e.deltaY < 0 ? 1.3 : 1 / 1.3, vb[0] + (e.clientX - r.left) / r.width * vb[2], vb[1] + (e.clientY - r.top) / r.height * vb[3]);
    }, { passive: false });
    svg.addEventListener('dblclick', function (e) {
        e.preventDefault();
        var r = svg.getBoundingClientRect();
        zoomBy(1.8, vb[0] + (e.clientX - r.left) / r.width * vb[2], vb[1] + (e.clientY - r.top) / r.height * vb[3]);
    });
    // drag to pan with a mouse; on touch screens a swipe scrolls the page and the buttons zoom
    var drag = null;
    svg.addEventListener('pointerdown', function (e) {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        drag = { x: e.clientX, y: e.clientY, vb: vb.slice() }; moved = false;
    });
    window.addEventListener('pointermove', function (e) {
        if (!drag) return;
        var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
        if (!moved && Math.hypot(dx, dy) < 5) return;
        if (!moved) { moved = true; box.classList.add('is-drag'); if (o.onUser) o.onUser(); if (anim) { cancelAnimationFrame(anim); anim = null; } }
        var s = size();
        setVB([drag.vb[0] - dx / s[0] * drag.vb[2], drag.vb[1] - dy / s[1] * drag.vb[3], drag.vb[2], drag.vb[3]]);
    });
    window.addEventListener('pointerup', function () {
        if (!drag) return;
        drag = null; box.classList.remove('is-drag');
        setTimeout(function () { moved = false; }, 0);
    });
    var rw = 0;
    window.addEventListener('resize', function () {
        clearTimeout(rw);
        rw = setTimeout(function () { if (last) setVB(fit(last[0], last[1], last[2])); else place(); }, 120);
    });

    return {
        pins: pins, edges: edges, svg: svg,
        vb: function () { return vb; },
        px: px, place: place, fitTo: fitTo, setVB: setVB, fit: fit,
        tag: function (i, text) {
            // a short name: up to the first comma or bracket, at most 30 letters
            text = String(text || '').split(/\s*[,(]/)[0];
            if (text.length > 30) text = text.slice(0, 29).replace(/\s+\S*$/, '') + '\u2026';
            tagI = i; tagT.textContent = text; tagG.style.display = '';
            try { tagW = text ? tagT.getComputedTextLength() : 0; } catch (e) { tagW = text.length * 7; }
            place();
        },
        toScreen: function (x, y) { var s = size(); return [(x - vb[0]) / vb[2] * s[0], (y - vb[1]) / vb[3] * s[1]]; }
    };
};
</script>
