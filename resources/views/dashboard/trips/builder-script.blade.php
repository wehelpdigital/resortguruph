<script>
(function () {
    var root = document.querySelector('[data-tw]');
    if (!root) return;
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var LABELS = { beaches: 'Beaches', nature: 'Nature', heritage: 'Heritage', food: 'Food', culture: 'Culture', diving: 'Diving', family: 'Family', budget: 'Budget' };
    var COLORS = ['#ef5b3a', '#38bdf8', '#34d399', '#c084fc', '#fbbf24', '#f472b6', '#22d3ee', '#a3e635', '#fb923c', '#60a5fa'];
    var START_HOUR = { relaxed: 9, balanced: 8, packed: 7 };
    var MODE_LABEL = { car: 'By car or hired van', commute: 'By commute', moto: 'By motorbike' };
    var MODE_VEH = { car: 'car', commute: 'bus', moto: 'moto' };
    var DAY_STOPS = { relaxed: 3, balanced: 4, packed: 5 };
    var ICON = {
        car: '<svg viewBox="0 0 24 24"><path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/></svg>',
        boat: '<svg viewBox="0 0 24 24"><path d="M3 17l2 3h14l2-3z"/><path d="M12 3v11M12 4l6 9h-6"/></svg>',
        pin: '<svg viewBox="0 0 24 24"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>',
        clock: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        moon: '<svg viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>',
        plus: '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>'
    };
    var S = { step: 1, prov: null, days: 3, date: '', flexible: true, who: '', pace: 'balanced', transport: 'car', interests: [], titleTouched: false, busy: false, veh: 'car', foods: [], foodsInit: false, visit: {} };
    var D = { key: '', items: [], byKey: {}, bases: [], others: [], budget: 540, maxReturn: 150, k: { road: 1.35, kmh: 40, extra: 10, near: 10, boat: 28, boatExtra: 60, fly: 350 } };
    var R = null; // the route being built

    function $(s, el) { return (el || root).querySelector(s); }
    function $$(s, el) { return [].slice.call((el || root).querySelectorAll(s)); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
    function hint(t) { var h = $('[data-hint]'); if (h) h.innerHTML = t; }
    function month() { return (!S.flexible && S.date) ? +S.date.slice(5, 7) : null; }
    function defaultTitle() { return plural(S.days, 'day', 'days') + ' in ' + S.prov; }

    // ------------------------------------------------------------ travel time (same estimate as the server)
    function km(a, b) {
        var p = Math.PI / 180, h = Math.pow(Math.sin((b[0] - a[0]) * p / 2), 2) + Math.cos(a[0] * p) * Math.cos(b[0] * p) * Math.pow(Math.sin((b[1] - a[1]) * p / 2), 2);
        return 2 * 6371 * Math.asin(Math.min(1, Math.sqrt(h)));
    }
    function r5(m) { return Math.max(5, Math.round(m / 5) * 5); }
    function leg(a, b) {
        if (!a || !b || !a.ll || !b.ll) return [30, 'drive'];
        var d = km(a.ll, b.ll), K = D.k;
        if ((a.i || 'luzon') !== (b.i || 'luzon')) return d >= K.fly ? [r5(120 + d / 500 * 60 + 60), 'flight'] : [r5(d / K.boat * 60 + K.boatExtra), 'boat'];
        if (d < 1.5) return [K.near || 10, 'near'];
        return [r5(d * K.road / K.kmh * 60 + (K.extra == null ? 10 : K.extra)), 'drive'];
    }
    function label(m) {
        if (m < 60) return 'about ' + m + ' min';
        var h = Math.floor(m / 60), mm = Math.round((m % 60) / 15) * 15;
        if (mm === 60) { h++; mm = 0; }
        return 'about ' + h + ' h' + (mm ? ' ' + mm + ' min' : '');
    }
    function short(m) { return label(m).replace('about ', ''); }
    function clock(min) { var h = Math.floor(min / 60) % 24, m = Math.round(min % 60); var ap = h >= 12 ? 'PM' : 'AM'; var hh = h % 12 || 12; return hh + ':' + (m < 10 ? '0' : '') + m + ' ' + ap; }

    // ------------------------------------------------------------ steps
    var PROGRESS = [0, 10, 30, 50, 75, 100];
    function go(n) {
        if (n === S.step) return;
        var cur = $('[data-step="' + S.step + '"]'), next = $('[data-step="' + n + '"]');
        cur.classList.add('is-leaving');
        setTimeout(function () {
            cur.hidden = true; cur.classList.remove('is-leaving', 'is-active');
            next.hidden = false; next.classList.add('is-active');
            var top = root.getBoundingClientRect().top + window.scrollY - 90;
            if (window.scrollY > top) window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
            if (n === 5) preview();
        }, reduce ? 0 : 200);
        var from = S.step;
        S.step = n;
        if (n === 3 && S.who === 'Family with kids' && !S.interests.length) toggleInterest('family', true);
        if (n === 4 && from === 3) enterRoute();
        chrome();
    }
    function chrome() {
        $$('[data-step-dot]').forEach(function (li) { var k = +li.dataset.stepDot; li.classList.toggle('is-on', k === S.step); li.classList.toggle('is-done', k < S.step); });
        $('[data-progress]').style.width = PROGRESS[S.step] + '%';
        $('[data-back]').hidden = S.step === 1;
        var next = $('[data-next]'), lbl = $('[data-next-label]');
        next.classList.remove('is-ready');
        if (S.step === 1) { next.disabled = !S.prov; lbl.textContent = 'Next'; hint(S.prov ? esc(S.prov) + ' it is. Next: how long you are staying.' : 'Choose a destination to start.'); }
        if (S.step === 2) { next.disabled = false; lbl.textContent = 'Next'; hint(plural(S.days, 'day', 'days') + ' at a ' + S.pace + ' pace, ' + MODE_LABEL[S.transport].toLowerCase() + (S.who ? ', ' + esc(S.who.toLowerCase()) : '') + '.'); }
        if (S.step === 3) { next.disabled = false; lbl.textContent = 'Plan my route'; hint(S.interests.length ? S.interests.map(function (i) { return LABELS[i]; }).join(', ') : 'No preference: we will show the best of everything.'); }
        if (S.step === 4) {
            var stops = R ? R.days.reduce(function (n, d) { return n + d.stops.length; }, 0) : 0;
            next.disabled = !stops; lbl.textContent = 'See my route';
            next.classList.toggle('is-ready', stops > 0);
            if (!R || !R.start) hint('Choose where you start.');
            else hint('<b>Day ' + (R.d + 1) + ' of ' + S.days + '</b> · ' + plural(R.days[R.d].stops.length, 'stop', 'stops') + ' · ' + short(Math.max(0, D.budget - R.used)) + ' left on Day ' + (R.d + 1));
        }
        if (S.step === 5) { next.disabled = S.busy; lbl.textContent = 'Create my trip'; next.classList.add('is-ready'); hint('Looks good? Create it. You can still change anything afterwards.'); }
        $$('[data-dest-name]').forEach(function (e) { e.textContent = S.prov || ''; });
    }
    $('[data-next]').addEventListener('click', function () {
        if (S.step < 4) go(S.step + 1);
        else if (S.step === 4) finishRoute();
        else create();
    });
    $('[data-back]').addEventListener('click', function () { if (S.step > 1) go(S.step - 1); });
    $$('[data-step-dot]').forEach(function (li) { li.addEventListener('click', function () { var k = +li.dataset.stepDot; if (k < S.step) go(k); }); });

    // ------------------------------------------------------------ 1. destination
    $$('[data-region]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            $$('[data-region]').forEach(function (c) { c.classList.toggle('is-on', c === chip); });
            var r = chip.dataset.region, i = 0;
            $$('[data-dest]').forEach(function (d) {
                var show = !r || d.dataset.regionOf === r;
                d.classList.toggle('is-hidden', !show);
                if (show) { d.style.setProperty('--i', i++); d.style.animation = 'none'; void d.offsetWidth; d.style.animation = ''; }
            });
        });
    });
    $$('[data-dest]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            $$('[data-dest]').forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
            if (S.prov !== btn.dataset.dest) { S.prov = btn.dataset.dest; R = null; D.key = ''; S.foodsInit = false; }
            chrome();
            setTimeout(function () { if (S.step === 1) go(2); }, reduce ? 0 : 420);
        });
    });

    // ------------------------------------------------------------ 2. days and pace
    var daysOut = $('[data-days]');
    function setDays(n) {
        S.days = Math.max(1, Math.min(14, n));
        daysOut.textContent = S.days; daysOut.setAttribute('data-unit', S.days === 1 ? 'day' : 'days');
        daysOut.classList.remove('tw-bump'); void daysOut.offsetWidth; daysOut.classList.add('tw-bump');
        $$('[data-days-set]').forEach(function (c) { c.classList.toggle('is-on', +c.dataset.daysSet === S.days); });
        if (!S.titleTouched && S.prov) $$('[data-title]').forEach(function (t) { t.value = defaultTitle(); });
        chrome();
    }
    setDays(3);
    $$('[data-days-step]').forEach(function (b) { b.addEventListener('click', function () { setDays(S.days + +b.dataset.daysStep); }); });
    $$('[data-days-set]').forEach(function (b) { b.addEventListener('click', function () { setDays(+b.dataset.daysSet); }); });
    $('[data-date]').addEventListener('change', function (e) { S.date = e.target.value; S.flexible = !S.date; $('[data-flexible]').checked = S.flexible; });
    $('[data-flexible]').addEventListener('change', function (e) { S.flexible = e.target.checked; if (S.flexible) { $('[data-date]').value = ''; S.date = ''; } });
    $$('[data-who]').forEach(function (b) {
        b.addEventListener('click', function () {
            var on = b.getAttribute('aria-pressed') !== 'true';
            $$('[data-who]').forEach(function (x) { x.setAttribute('aria-pressed', x === b && on ? 'true' : 'false'); });
            S.who = on ? b.dataset.who : ''; chrome();
        });
    });
    $$('[data-transport]').forEach(function (b) {
        b.addEventListener('click', function () {
            $$('[data-transport]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            S.transport = b.dataset.transport; chrome();
        });
    });
    $$('[data-pace]').forEach(function (b) {
        b.addEventListener('click', function () {
            $$('[data-pace]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            S.pace = b.dataset.pace; chrome();
        });
    });

    // ------------------------------------------------------------ 3. interests
    function toggleInterest(k, force) {
        var on = force !== undefined ? force : S.interests.indexOf(k) === -1;
        S.interests = S.interests.filter(function (x) { return x !== k; });
        if (on) S.interests.push(k);
        var el = $('[data-int="' + k + '"]'); if (el) el.setAttribute('aria-pressed', on ? 'true' : 'false');
        chrome();
    }
    $$('[data-int]').forEach(function (b) { b.addEventListener('click', function () { toggleInterest(b.dataset.int); }); });

    // ------------------------------------------------------------ 4. route, stop by stop
    function query() {
        var p = new URLSearchParams({ prov: S.prov, days: S.days, pace: S.pace, transport: S.transport });
        S.interests.forEach(function (i) { p.append('interests[]', i); });
        if (month()) p.set('month', month());
        return p;
    }
    function enterRoute() {
        var key = query().toString();
        if (!S.titleTouched) $$('[data-title]').forEach(function (t) { t.value = defaultTitle(); });
        if (key === D.key && D.items.length) {
            if (R && R.days.length > S.days) R = null;
            if (R && R.start) renderPick(); else showStart();
            return;
        }
        D.key = key; R = null; S.foodsInit = false;
        showStart(true);
        fetch(root.dataset.recommend + '?' + key, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) {
                D.items = d.items || []; D.byKey = {}; D.items.forEach(function (i) { D.byKey[i.key] = i; });
                D.stays = d.stays || {};
                D.bases = d.bases || []; D.budget = d.budget || 540; D.maxReturn = d.max_return || 150; if (d.k) D.k = d.k;
                showStart();
            })
            .catch(function () { $('[data-r-starts]').innerHTML = '<p class="tw-empty">We could not load places just now. <button type="button" class="font-bold text-brand-700 underline" data-retry>Try again</button></p>'; });
    }

    // what kind of place a card is: an icon and a colour group for the type badge
    var TYPE_ICON = {
        food: '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10M17 3c-2 2-3 4.5-3 7.5h3V21"/>',
        market: '<path d="M4 9h16l-1.6 10.2a1 1 0 0 1-1 .8H6.6a1 1 0 0 1-1-.8zM8.5 9l3.5-5 3.5 5M9.5 13v3M14.5 13v3"/>',
        beach: '<path d="M12 4a8 8 0 0 1 8 8H4a8 8 0 0 1 8-8zM12 12v6M3 20.5c2 0 2-1 4.5-1s2.5 1 4.5 1 2-1 4.5-1 2.5 1 4.5 1"/>',
        island: '<path d="M12 20v-8M12 12c-1-3.5-4.5-4.5-8-3.5M12 12c1-3.5 4.5-4.5 8-3.5M12 12c-2.5-2-2.5-5.5 0-8M3 20.5h18"/>',
        dive: '<path d="M3 12c3-4.5 9-5.5 13 0-4 5.5-10 4.5-13 0zM16 12l5-3.5v7zM8 11.5h.01"/>',
        water: '<path d="M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z"/>',
        mountain: '<path d="M3 20l6.5-11 4 6.5 2.5-3.5 5 8z"/>',
        cave: '<path d="M3 20c0-8.5 4-14 9-14s9 5.5 9 14M9 20c0-3 1.4-5 3-5s3 2 3 5"/>',
        leaf: '<path d="M12 21V12M12 12c-4 0-7-3-7-7 4 0 7 3 7 7zM12 12c0-5 3-8 8-8 0 5-3 8-8 8z"/>',
        church: '<path d="M12 2v4M10 4h4M6 21V11l6-5 6 5v10M10 21v-4a2 2 0 0 1 4 0v4"/>',
        heritage: '<path d="M3 21h18M5 18h14M12 3l8 5H4zM6 8v10M10 8v10M14 8v10M18 8v10"/>',
        eye: '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        festival: '<path d="M12 3l2.2 5.4L20 9l-4.5 3.8L17 19l-5-3-5 3 1.5-6.2L4 9l5.8-.6z"/>',
        pin: '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>'
    };
    var TYPE_OF = {
        food: ['food', 'food'], market: ['market', 'food'], farm: ['leaf', 'food'],
        beach: ['beach', 'sea'], 'resort area': ['beach', 'sea'], island: ['island', 'sea'], 'dive site': ['dive', 'sea'],
        waterfall: ['water', 'nature'], river: ['water', 'nature'], lake: ['water', 'nature'], spring: ['water', 'nature'],
        mountain: ['mountain', 'nature'], cave: ['cave', 'nature'], park: ['leaf', 'nature'], viewpoint: ['eye', 'nature'],
        church: ['church', 'heritage'], heritage: ['heritage', 'heritage'], landmark: ['heritage', 'heritage'], museum: ['heritage', 'heritage'],
        festival: ['festival', 'fest']
    };
    function typeOf(c) { return c.kind === 'eat' ? TYPE_OF.food : (c.kind === 'festival' ? TYPE_OF.festival : (TYPE_OF[c.type] || ['pin', 'other'])); }
    function typeIcon(c, cls) { var t = typeOf(c); return '<svg class="' + (cls || 'tw-ticon') + '" viewBox="0 0 24 24" aria-hidden="true">' + TYPE_ICON[t[0]] + '</svg>'; }
    function typeBadge(c) { var t = typeOf(c); return '<span class="tw-card__type tw-tone--' + t[1] + '">' + typeIcon(c) + esc(c.type_label || 'Place') + '</span>'; }
    // groups for the cards that fit today
    var GROUP_OF = { market: 'food', farm: 'food', food: 'food', beach: 'sea', island: 'sea', 'dive site': 'sea', 'resort area': 'sea',
        waterfall: 'water', lake: 'water', river: 'water', spring: 'water', mountain: 'hills', cave: 'hills', viewpoint: 'hills', park: 'parks',
        church: 'church', museum: 'heritage', heritage: 'heritage', landmark: 'heritage' };
    var GROUP_LABEL = { food: 'Food stops and markets', sea: 'Beaches and islands', water: 'Waterfalls, lakes and rivers', hills: 'Mountains, caves and viewpoints',
        parks: 'Parks and plazas', church: 'Churches', heritage: 'Museums and heritage', fest: 'Festivals', other: 'More places' };
    var GROUP_TONE = { food: 'food', sea: 'sea', water: 'nature', hills: 'nature', parks: 'nature', church: 'heritage', heritage: 'heritage', fest: 'fest', other: 'other' };
    function groupOf(c) { return c.kind === 'eat' ? 'food' : (c.kind === 'festival' ? 'fest' : (GROUP_OF[c.type] || 'other')); }
    function foodTrip() { return S.interests.indexOf('food') !== -1; }
    // on a food trip the places to buy or eat the local food are stops too
    function places() { return D.items.filter(function (i) { return i.kind === 'place' || (i.kind === 'eat' && foodTrip()) || (i.kind === 'festival' && month() && i.month === month()); }); }
    function showStart(loading) {
        $('[data-r-start]').hidden = false; $('[data-r-pick]').hidden = true; $('[data-r-side]').hidden = true;
        $('[data-r-title]').textContent = 'Where do you start?';
        $('[data-r-lede]').textContent = 'Pick the town you arrive in or stay in. Then add stops one at a time; we only show places that still fit the hours left in your day.';
        if (loading) { chrome(); return; }
        var ps = places();
        var html = D.bases.slice(0, 6).map(function (b, n) {
            var img = (D.items.filter(function (i) { return i.town === b.k && i.image && i.kind === 'place'; })[0] || {}).image || '';
            var near = ps.filter(function (i) { return leg(b, i)[0] <= 60; }).length;
            return '<button type="button" class="tw-start" data-start="' + esc(b.k) + '" style="--i:' + n + '">'
                + (n === 0 ? '<span class="tw-start__tag">Most to see nearby</span>' : '')
                + '<span class="tw-start__img">' + (img ? '<img src="' + esc(img) + '" alt="" loading="lazy">' : '') + '</span>'
                + '<span class="tw-start__body"><strong>' + ICON.pin + esc(b.n) + '</strong><small>' + plural(near, 'place', 'places') + ' within an hour</small></span></button>';
        }).join('');
        $('[data-r-starts]').innerHTML = html || '<p class="tw-empty">No starting towns found here yet.</p>';
        var seen = {}, others = [];
        D.bases.forEach(function (b) { seen[b.k] = true; });
        ps.forEach(function (i) { if (i.town && !seen[i.town]) { seen[i.town] = true; others.push({ k: i.town, n: i.place, ll: i.ll, i: i.i }); } });
        others.sort(function (a, b) { return a.n.localeCompare(b.n); });
        D.others = others;
        $('[data-r-other]').hidden = !others.length;
        $('[data-r-other-list]').innerHTML = others.map(function (o) { return '<button type="button" class="tw-chip tw-chip--sm" data-start="' + esc(o.k) + '">' + esc(o.n) + '</button>'; }).join('');
        chrome();
    }
    function newDay() { return { stops: [], legs: [], night: null, moved: false, back: 0, nightPt: null }; }
    function startAt(pt) {
        var p = { ll: pt.ll, i: pt.i, n: pt.n, k: pt.k };
        R = { start: p, days: [newDay()], d: 0, cur: p, night: p, used: 0, open: false, history: [], tab: 'all', more: false, reordered: false };
        renderPick(true);
    }
    function picked() { var o = {}; R.days.forEach(function (d) { d.stops.forEach(function (k) { o[k] = true; }); }); return o; }
    function snapshot() { R.history.push(JSON.stringify({ days: R.days, d: R.d, visit: S.visit })); if (R.history.length > 80) R.history.shift(); }
    function ptOf(k) { var c = D.byKey[k]; return { ll: c.ll, i: c.i, n: c.place, k: c.town }; }
    // how long the traveler stays at a stop: their own choice (the - / + by each stop), else the usual time
    function vis(k) { var c = D.byKey[k]; return S.visit[k] != null ? S.visit[k] : (c ? c.visit : 0); }
    function visits(keys) { return keys.reduce(function (s, k) { return s + vis(k); }, 0); }
    var DUR_STEPS = [15, 30, 45, 60, 90, 120, 150, 180, 240, 300, 360, 480, 600];
    function stepDur(m, dir) {
        if (dir > 0) { for (var i = 0; i < DUR_STEPS.length; i++) if (DUR_STEPS[i] > m) return DUR_STEPS[i]; return m; }
        for (var j = DUR_STEPS.length - 1; j >= 0; j--) if (DUR_STEPS[j] < m) return DUR_STEPS[j];
        return m;
    }
    function dayUsed(d) { return d.legs.reduce(function (s, l) { return s + (l ? l[0] : 0); }, 0) + (d.moved ? 0 : (d.back || 0)) + visits(d.stops); }

    // ---- keeping each day in the order with the least travel
    function cost(start, keys, loop) {
        var t = 0, cur = start, legs = [];
        keys.forEach(function (k) { var p = ptOf(k), l = leg(cur, p); legs.push(l); t += l[0]; cur = p; });
        var back = (loop && keys.length) ? leg(cur, start)[0] : 0;
        return { drive: t + back, legs: legs, back: back };
    }
    function permutations(a) {
        if (a.length <= 1) return [a.slice()];
        var out = [];
        a.forEach(function (x, i) { permutations(a.slice(0, i).concat(a.slice(i + 1))).forEach(function (p) { out.push([x].concat(p)); }); });
        return out;
    }
    // every order is tried for up to 7 stops (ties go to the order that starts with the nearest place);
    // longer days: nearest place next, then untangled
    function bestOrder(start, keys, loop) {
        if (keys.length < 2) return keys.slice();
        if (keys.length <= 7) {
            var score = function (p) { var c = cost(start, p, loop); return c.drive + (c.legs[0] ? c.legs[0][0] / 1000 : 0); };
            var best = keys.slice(), bd = score(best);
            permutations(keys).forEach(function (p) { var d = score(p); if (d < bd - .0001) { bd = d; best = p; } });
            return best;
        }
        var left = keys.slice(), order = [], cur = start;
        while (left.length) {
            var bi = 0, bv = Infinity;
            left.forEach(function (k, i) { var v = leg(cur, ptOf(k))[0]; if (v < bv) { bv = v; bi = i; } });
            cur = ptOf(left[bi]); order.push(left.splice(bi, 1)[0]);
        }
        for (var pass = 0, better = true; better && pass < 20; pass++) {
            better = false;
            for (var i = 0; i < order.length - 1; i++) for (var j = i + 1; j < order.length; j++) {
                var trial = order.slice(0, i).concat(order.slice(i, j + 1).reverse(), order.slice(j + 1));
                if (cost(start, trial, loop).drive + .01 < cost(start, order, loop).drive) { order = trial; better = true; }
            }
        }
        return order;
    }

    // ---- days: where each one starts, and its plan
    // a day starts where the traveler slept: the last night away before it, else the starting town
    function dayStart(i) {
        for (var x = i - 1; x >= 0; x--) { var d = R.days[x]; if (d.moved && d.nightPt) return d.nightPt; }
        return R.start;
    }
    // mode: 'loop' (back to where you slept), 'open' (sleep near the last stop), 'auto' (loop unless the
    // way back is too long)
    function planFor(i, keys, mode) {
        var start = dayStart(i), fixed = !!(R.days[i] && R.days[i].manual);
        var order = function (loop) { return fixed ? keys.slice() : bestOrder(start, keys, loop); };
        if (mode !== 'open') {
            var lo = order(true), lc = cost(start, lo, true);
            if (mode === 'loop' || !keys.length || lc.back <= D.maxReturn) return { order: lo, legs: lc.legs, back: lc.back, used: lc.drive + visits(lo), open: false };
        }
        var oo = order(false), oc = cost(start, oo, false);
        return { order: oo, legs: oc.legs, back: 0, used: oc.drive + visits(oo), open: true };
    }
    function modeOf(d) { return d.night ? (d.moved ? 'open' : 'loop') : 'auto'; }
    // re-plan one day with its own choice of where to sleep (a later day may now start somewhere else)
    function replan(i) {
        var d = R.days[i];
        if (!d.stops.length) {
            d.legs = []; d.back = 0;
            if (d.moved) { d.moved = false; d.nightPt = null; }
            if (d.night) d.night = dayStart(i).n;
            return;
        }
        var p = planFor(i, d.stops, modeOf(d));
        d.stops = p.order; d.legs = p.legs; d.back = p.back;
        if (d.moved) { var e = ptOf(p.order[p.order.length - 1]); d.night = e.n; d.nightPt = e; }
        else if (d.night) d.night = dayStart(i).n;
    }
    function replanFrom(i) { for (var x = i; x < R.days.length; x++) replan(x); }
    // the day being edited: where it starts, the time it uses, where it ends
    function sync() {
        var d = R.days[R.d], p = planFor(R.d, d.stops, modeOf(d));
        R.night = dayStart(R.d); R.used = p.used; R.open = p.open;
        R.cur = d.stops.length ? ptOf(d.stops[d.stops.length - 1]) : R.night;
    }
    function switchDay(i) {
        if (!R || i === R.d || i < 0 || i >= R.days.length) return;
        R.d = i; R.tab = 'all'; R.more = false; R.gopen = {}; R.laterAll = false; R.reordered = false;
        sync();
        renderPick(true);
    }

    // what still fits today: each place is slotted where it adds the least travel
    function options() {
        var day = R.days[R.d], left = D.budget - R.used, taken = picked(), fits = [], later = [];
        var start = R.night, pts = [start].concat(day.stops.map(ptOf));
        places().forEach(function (c) {
            if (taken[c.key]) return;
            var cp = { ll: c.ll, i: c.i }, extra = Infinity;
            for (var i = 0; i < pts.length; i++) {
                var a = pts[i], b = i + 1 < pts.length ? pts[i + 1] : (R.open ? null : start);
                var ab = b ? (a === b ? 0 : leg(a, b)[0]) : 0;
                var d = leg(a, cp)[0] + (b ? leg(cp, b)[0] : 0) - ab;
                if (d < extra) extra = d;
            }
            var o = { c: c, extra: Math.max(0, extra), from: leg(start, cp), need: Math.max(0, extra) + vis(c.key), night: false };
            // too far to come back from today: going one way and sleeping near it may still fit
            if (R.used + o.need > D.budget && leg(cp, start)[0] > D.maxReturn && !(day.night && !day.moved)) {
                var oneWay = leg(R.cur, cp)[0], openNeed = oneWay + vis(c.key) - (R.open ? 0 : (day.back || 0));
                if (R.used + openNeed <= D.budget) { o.need = openNeed; o.night = true; o.extra = oneWay; }
            }
            o.rank = (c.score || 0) * 30 - o.extra;
            if (R.used + o.need <= D.budget) fits.push(o); else later.push(o);
        });
        fits.sort(function (a, b) { return b.rank - a.rank; });
        later.sort(function (a, b) { return a.need - b.need; });
        return { fits: fits, later: later, left: left };
    }
    function stopCard(o, n, dim) {
        var c = o.c, sea = o.from[1] === 'boat' || o.from[1] === 'flight', how = sea ? ICON.boat : (o.extra <= 12 ? ICON.pin : ICON.car);
        var tag = o.night ? short(o.extra) + ' one way' : (o.extra <= 12 ? 'on the way' : '+' + short(o.extra) + (sea ? ' by boat' : ' travel'));
        return '<article class="tw-card" data-key="' + esc(c.key) + '" style="--i:' + n + '">'
            + (dim ? '' : '<button type="button" class="tw-card__hit" data-go="' + esc(c.key) + '" aria-label="Add ' + esc(c.title) + ' to Day ' + (R.d + 1) + '"></button>')
            + '<div class="tw-card__img tw-tone--' + typeOf(c)[1] + '">' + (c.image ? '<img src="' + esc(c.image) + '" alt="" loading="lazy">' : typeIcon(c, 'tw-card__ph')) + typeBadge(c) + (c.credit ? '<span class="tw-card__credit" title="' + esc(c.credit) + '">' + esc(c.credit.replace(/^Photo:\s*/, '')) + '</span>' : '')
            + '<span class="tw-card__from">' + how + esc(tag) + '</span></div>'
            + '<span class="tw-card__add" aria-hidden="true">' + ICON.plus + '</span>'
            + '<div class="tw-card__body"><h4>' + esc(c.title) + '</h4><p class="tw-card__place">' + esc(c.place) + ' · ' + (c.place === R.night.n ? 'in town' : (o.from[0] <= 15 ? 'near ' + esc(R.night.n) : short(o.from[0]) + ' from ' + esc(R.night.n))) + '</p>'
            + (c.kind === 'eat' && c.where ? '<p class="tw-card__where">' + typeIcon({ type: 'market' }) + '<span><b>Where:</b> ' + esc(c.where) + '</span></p>' : '')
            + (c.blurb ? '<p class="tw-card__blurb">' + esc(c.blurb) + '</p>' : '')
            + '<div class="tw-card__meta"><span>' + ICON.clock + esc(S.visit[c.key] != null ? short(S.visit[c.key]) + ' there' : c.visit_label) + '</span>'
            + (dim ? '<span class="tw-card__why">Needs ' + short(o.need) + ' with the travel; ' + short(Math.max(0, D.budget - R.used)) + ' left on Day ' + (R.d + 1) + '</span>'
                   : (o.night ? '<span class="tw-card__fit is-night">' + ICON.moon + 'Stay nearby tonight</span>' : '<span class="tw-card__fit">Fits Day ' + (R.d + 1) + '</span>'))
            + (c.when ? '<span class="tw-card__when">' + esc(c.when) + '</span>' : '')
            + (c.match || []).slice(0, 2).map(function (m) { return '<span class="tw-card__match">' + esc(LABELS[m] || m) + '</span>'; }).join('')
            + (c.url ? '<a class="tw-card__link" href="' + esc(c.url) + '" target="_blank" rel="noopener">Guide</a>' : '')
            + '</div></div></article>';
    }
    function dayTabs() {
        var h = '';
        for (var i = 0; i < S.days; i++) {
            var d = R.days[i], open = !!d, done = d && d.night, col = COLORS[i % COLORS.length];
            h += '<button type="button" class="tw-daytab' + (i === R.d ? ' is-on' : '') + (done ? ' is-done' : '') + '" data-r-day-go="' + i + '"' + (open ? '' : ' disabled') + ' style="--c:' + col + '">'
                + '<i></i>Day ' + (i + 1)
                + (d && d.stops.length ? '<b>' + d.stops.length + '</b>' : '')
                + (done && d.moved ? '<span class="tw-daytab__moon" title="Night away">' + ICON.moon + '</span>' : (done ? '<span class="tw-daytab__ok" title="Planned">' + '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>' : ''))
                + '</button>';
        }
        $('[data-r-daytabs]').innerHTML = h;
    }
    function renderPick(fresh) {
        $('[data-r-start]').hidden = true; $('[data-r-pick]').hidden = false; $('[data-r-side]').hidden = false;
        var day = R.days[R.d], first = !day.stops.length, editing = !!day.night;
        $('[data-r-title]').textContent = 'Day ' + (R.d + 1) + ': ' + (editing ? 'change this day' : (first ? 'where to?' : 'what else today?'));
        $('[data-r-lede]').textContent = editing
            ? 'Day ' + (R.d + 1) + ' is planned. Add or remove stops, or change where you sleep; the days after it adjust on their own.'
            : (first
                ? 'Starting from ' + R.night.n + '. Add places in any order; we keep the day in the order with the least ' + (S.transport === 'car' ? 'driving' : 'travel') + ' and only show what fits the ' + short(D.budget) + ' you have today.'
                : 'Today is kept in the shortest order from ' + R.night.n + '. Each card shows the extra travel it adds; what no longer fits waits below for another day.');
        dayTabs();
        $('[data-r-here]').textContent = R.night.n;
        var o = options(), pct = Math.max(0, Math.round(o.left / D.budget * 100));
        $('[data-r-left]').textContent = o.left < 0 ? 'Day ' + (R.d + 1) + ' is ' + short(-o.left) + ' over' : short(o.left) + ' left on Day ' + (R.d + 1);
        $('[data-r-left]').classList.toggle('is-over', o.left < 0);
        var bar = $('[data-r-bar]'); bar.style.width = pct + '%'; bar.classList.toggle('is-low', pct < 25);
        if (fresh) { var t = $('[data-r-today]'); t.style.animation = 'none'; void t.offsetWidth; t.style.animation = ''; }
        var counts = {};
        o.fits.forEach(function (f) { (f.c.tags || []).forEach(function (t) { counts[t] = (counts[t] || 0) + 1; }); if (f.c.kind === 'festival') counts.festival = (counts.festival || 0) + 1; });
        var tabs = [['all', 'All']].concat(foodTrip() ? [['food', 'Food']] : []).concat([['beaches', 'Beaches'], ['nature', 'Nature'], ['heritage', 'Heritage'], ['diving', 'Diving'], ['family', 'Family'], ['festival', 'Festivals']])
            .filter(function (t) { return t[0] === 'all' || counts[t[0]]; });
        if (!tabs.some(function (t) { return t[0] === R.tab; })) R.tab = 'all';
        $('[data-r-tabs]').innerHTML = tabs.map(function (t) { return '<button type="button" class="tw-tab' + (R.tab === t[0] ? ' is-on' : '') + '" data-rtab="' + t[0] + '">' + t[1] + '<b>' + (t[0] === 'all' ? o.fits.length : counts[t[0]]) + '</b></button>'; }).join('');
        var list = o.fits.filter(function (f) { return R.tab === 'all' || (R.tab === 'festival' ? f.c.kind === 'festival' : (f.c.tags || []).indexOf(R.tab) !== -1); });
        // the places that fit, grouped by what they are (food, beaches, parks...), the most relevant group first
        var groups = {}, order = [];
        list.forEach(function (f) { var g = groupOf(f.c); if (!groups[g]) { groups[g] = []; order.push(g); } groups[g].push(f); });
        R.gopen = R.gopen || {};
        var gh = '', n = 0;
        order.forEach(function (g) {
            var items = groups[g], open = R.more || R.gopen[g], show = open ? items : items.slice(0, 6);
            gh += '<section class="tw-group tw-tone--' + (GROUP_TONE[g] || 'other') + '"><h3 class="tw-group__h">' + typeIcon(items[0].c) + esc(GROUP_LABEL[g]) + '<b>' + items.length + '</b></h3>'
                + '<div class="tw-cards">' + show.map(function (f) { return stopCard(f, n++, false); }).join('') + '</div>'
                + (items.length > show.length ? '<p class="tw-group__more"><button type="button" class="tw-soft" data-r-gmore="' + g + '">Show ' + (items.length - show.length) + ' more ' + esc(GROUP_LABEL[g].toLowerCase()) + '</button></p>' : '')
                + '</section>';
        });
        $('[data-r-list]').innerHTML = list.length
            ? gh
            : '<div class="tw-empty"><b>Nothing else fits on Day ' + (R.d + 1) + '.</b><br>' + (editing ? 'Remove a stop, or move on to the next day.' : 'End the day to rest or move on; tomorrow starts with a full day.') + '</div>';
        var later = $('[data-r-later]');
        later.hidden = !o.later.length;
        $('[data-r-later-sum]').textContent = plural(o.later.length, 'place does', 'places do') + ' not fit in what is left of Day ' + (R.d + 1);
        // every place that does not fit today stays findable (Hundred Islands needs a day of its own from Urdaneta)
        var lshown = R.laterAll ? o.later : o.later.slice(0, 12);
        $('[data-r-later-list]').innerHTML = lshown.map(function (f, n) { return stopCard(f, n, true); }).join('')
            + (o.later.length > lshown.length ? '<p class="tw-notyet__more"><button type="button" class="tw-soft" data-r-later-more>Show all ' + o.later.length + '</button></p>' : '');
        $('[data-r-end]').textContent = editing ? 'Change where you sleep' : 'End this day';
        if (!editing && (!o.fits.length || o.left < 40)) showEndDay(); else $('[data-r-endday]').hidden = true;
        renderSide();
        chrome();
    }
    function addStop(key, cardEl) {
        var c = D.byKey[key]; if (!c || !R) return;
        snapshot();
        var day = R.days[R.d], before = day.stops.concat([key]).join('|');
        if (day.manual && day.stops.length) {
            var st = dayStart(R.d), pts = [st].concat(day.stops.map(ptOf)), cp = ptOf(key), at = day.stops.length, best = Infinity;
            for (var i = 0; i < pts.length; i++) {
                var a = pts[i], b = i + 1 < pts.length ? pts[i + 1] : st;
                var extra = leg(a, cp)[0] + leg(cp, b)[0] - leg(a, b)[0];
                if (extra < best) { best = extra; at = i; }
            }
            day.stops = day.stops.slice(0, at).concat([key], day.stops.slice(at));
        } else day.stops = day.stops.concat([key]);
        replan(R.d);
        R.reordered = day.stops.length > 1 && day.stops.join('|') !== before;
        replanFrom(R.d + 1);
        sync();
        R.more = false;
        if (cardEl && !reduce) { cardEl.classList.add('is-going'); setTimeout(function () { renderPick(); }, 380); } else renderPick();
    }
    // more or less time at a stop: its day is re-planned (and the days after it, which may start elsewhere)
    function setDur(key, dir) {
        var cur = vis(key), next = stepDur(cur, dir);
        if (next === cur || !R) return;
        snapshot();
        S.visit[key] = next;
        for (var i = 0; i < R.days.length; i++) if (R.days[i].stops.indexOf(key) !== -1) { replanFrom(i); break; }
        sync();
        renderPick();
    }
    // the times the traveler changed, for the stops still on the route
    function routeVisits() {
        var out = {};
        R.days.forEach(function (d) { d.stops.forEach(function (k) { if (S.visit[k] != null) out[k] = S.visit[k]; }); });
        return out;
    }
    function removeStop(key) {
        if (!R) return;
        var day = R.days[R.d]; if (day.stops.indexOf(key) === -1) return;
        snapshot();
        day.stops = day.stops.filter(function (k) { return k !== key; });
        replanFrom(R.d);
        sync();
        R.reordered = false;
        renderPick();
    }
    function staysLine(k) {
        var list = (D.stays || {})[k] || [];
        return list.length ? '<span class="tw-endday__stays">Places to stay: ' + list.slice(0, 3).map(function (s) { return esc(s[0]); }).join(', ') + (list.length > 3 ? ' and more' : '') + '</span>' : '';
    }
    function showEndDay(force) {
        var box = $('[data-r-endday]'), day = R.days[R.d], left = D.budget - R.used, lastDay = R.d + 1 >= S.days, h = '';
        var start = R.night, cur = day.night ? (day.moved ? 'stay' : 'back') : '';
        var mark = function (k) { return k === cur ? ' class="is-chosen"' : ''; };
        if (!day.stops.length) {
            h += '<p>Nothing on Day ' + (R.d + 1) + ' yet.</p><button type="button" data-endday="free"' + mark('back') + '><strong>Keep Day ' + (R.d + 1) + ' free</strong><small>Rest, beach time, or room to wander</small></button>';
        } else {
            var lc = cost(start, bestOrder(start, day.stops, true), true);
            var oo = bestOrder(start, day.stops, false), end = ptOf(oo[oo.length - 1]);
            h += '<p>' + (cur ? 'Where you sleep after Day ' + (R.d + 1) + ':' : (left < 40 ? 'Day ' + (R.d + 1) + ' is full.' : 'Done for Day ' + (R.d + 1) + '?') + ' Where do you sleep tonight?') + '</p>';
            if (lc.back > 15) h += '<button type="button" data-endday="back"' + mark('back') + '><strong>Head back to ' + esc(start.n) + '</strong><small>' + esc(label(lc.back)) + ' back at the end of the day' + (lc.drive + visits(day.stops) > D.budget ? ', a long day' : '') + '</small>' + staysLine(start.k) + '</button>';
            else h += '<button type="button" data-endday="back"' + mark('back') + '><strong>Stay in ' + esc(start.n) + ' tonight</strong><small>The day ends close to where it started</small>' + staysLine(start.k) + '</button>';
            // a night in any town the day visits: the day is ordered to end there
            var towns = [], seenT = {};
            day.stops.forEach(function (k) { var c = D.byKey[k]; if (c && c.town && c.town !== start.k && !seenT[c.town]) { seenT[c.town] = true; var p = ptOf(k); towns.push({ t: c.town, n: c.place, far: leg(p, start)[0] }); } });
            towns.sort(function (a, b) { return b.far - a.far; });
            var nights = towns.filter(function (o) { return o.far >= 20; });
            nights.forEach(function (o) {
                var on = day.moved && day.night === o.n;
                h += '<button type="button" data-endday="stay:' + esc(o.t) + '"' + (on ? ' class="is-chosen"' : '') + '><strong>Stay overnight in ' + esc(o.n) + '</strong><small>' + esc(short(o.far)) + ' from ' + esc(start.n) + '; the day ends there' + (lastDay ? '' : ' and Day ' + (R.d + 2) + ' starts from there') + '</small>' + staysLine(o.t) + '</button>';
            });
            if (!nights.length) h += '<p class="tw-endday__note">Every stop on Day ' + (R.d + 1) + ' is close to ' + esc(start.n) + ', so the night is there. Add a stop farther away to sleep somewhere else.</p>';
        }
        box.innerHTML = h;
        box.hidden = false;
        if (force) {
            box.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
            box.classList.remove('is-flash'); void box.offsetWidth; box.classList.add('is-flash');
        }
    }
    function endDay(how) {
        snapshot();
        var day = R.days[R.d];
        if (how.indexOf('stay:') === 0 && day.stops.length) {
            // the stops in that town go last, the rest stay in the shortest order before them
            var town = how.slice(5), st = dayStart(R.d);
            var there = day.stops.filter(function (k) { return (D.byKey[k] || {}).town === town; });
            var rest = day.stops.filter(function (k) { return (D.byKey[k] || {}).town !== town; });
            var plain = bestOrder(st, day.stops, false).join('|');
            day.stops = bestOrder(st, rest, false).concat(there);
            // only a day that now differs from its shortest order counts as arranged by hand
            day.manual = day.stops.length > 1 && day.stops.join('|') !== plain; day.moved = true; day.night = 'x';
        } else if (how === 'stay' && day.stops.length) { day.moved = true; day.night = 'x'; }
        else { day.moved = false; day.nightPt = null; day.night = dayStart(R.d).n; }
        replanFrom(R.d);
        var next = R.d + 1;
        if (next >= S.days) { go(5); return; }
        if (next >= R.days.length) R.days.push(newDay());
        R.d = next; R.tab = 'all'; R.more = false; R.gopen = {}; R.reordered = false;
        sync();
        renderPick(true);
        window.scrollTo({ top: root.getBoundingClientRect().top + window.scrollY - 90, behavior: reduce ? 'auto' : 'smooth' });
    }
    function finishRoute() {
        if (!R) return;
        R.days.forEach(function (d, i) {
            if (d.night || !d.stops.length) return;
            var p = planFor(i, d.stops, 'auto');
            d.moved = p.open; d.night = 'x'; if (!p.open) d.nightPt = null;
            replanFrom(i);
        });
        // empty days at the end are simply free days
        go(5);
    }
    root.addEventListener('click', function (e) {
        if (e.target.closest('[data-retry]')) { D.key = ''; enterRoute(); return; }
        var st = e.target.closest('[data-start]');
        if (st) {
            var k = st.dataset.start, pt = D.bases.filter(function (x) { return x.k === k; })[0] || D.others.filter(function (x) { return x.k === k; })[0];
            if (pt) startAt(pt);
            return;
        }
        var dg = e.target.closest('[data-r-day-go]'); if (dg) { switchDay(+dg.dataset.rDayGo); return; }
        var t = e.target.closest('[data-rtab]'); if (t) { R.tab = t.dataset.rtab; R.more = false; renderPick(); return; }
        if (e.target.closest('[data-r-more]')) { R.more = true; renderPick(); return; }
        var gm = e.target.closest('[data-r-gmore]'); if (gm) { R.gopen = R.gopen || {}; R.gopen[gm.dataset.rGmore] = true; renderPick(); return; }
        if (e.target.closest('[data-r-later-more]')) { R.laterAll = true; renderPick(); var lt = $('[data-r-later]'); if (lt) lt.open = true; return; }
        var g = e.target.closest('[data-go]'); if (g) { addStop(g.dataset.go, g.closest('.tw-card')); return; }
        var b = e.target.closest('[data-endday]'); if (b) { endDay(b.dataset.endday); return; }
        var rm = e.target.closest('[data-r-remove]'); if (rm) { removeStop(rm.dataset.rRemove); return; }
        var ar = e.target.closest('[data-r-auto]'); if (ar) { autoArrangeDay(+ar.dataset.rAuto); return; }
        if (e.target.closest('[data-r-arrange]')) { autoArrangeAll(); return; }
        var du = e.target.closest('[data-dur]'); if (du) { setDur(du.closest('[data-dur-k]').dataset.durK, +du.dataset.dur); return; }
    });
    $('[data-r-undo]').addEventListener('click', function () {
        if (!R || !R.history.length) return;
        var s = JSON.parse(R.history.pop());
        R.days = s.days; R.d = s.d; R.reordered = false; if (s.visit) S.visit = s.visit;
        sync();
        renderPick(true);
    });
    $('[data-r-end]').addEventListener('click', function () {
        var box = $('[data-r-endday]'), editing = R && R.days[R.d] && !!R.days[R.d].night;
        if (editing && !box.hidden) { box.hidden = true; return; }
        showEndDay(true);
    });
    $('[data-r-suggest]').addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        var max = DAY_STOPS[S.pace] || 4;
        (function step() {
            var o = options(), day = R.days[R.d];
            var eats = day.stops.filter(function (k) { return (D.byKey[k] || {}).kind === 'eat'; }).length;
            var ok = o.fits.filter(function (f) { return !(f.c.kind === 'eat' && eats >= 2); });
            var pick = ok.filter(function (f) { return f.extra <= 90 && !f.night; })[0] || (day.stops.length ? null : ok[0]);
            if (!pick || day.stops.length >= max) { btn.disabled = false; showEndDay(true); return; }
            addStop(pick.c.key, root.querySelector('.tw-card[data-key="' + pick.c.key + '"]'));
            setTimeout(step, reduce ? 0 : 560);
        })();
    });

    // ------------------------------------------------------------ the route so far (side panel)
    // the route so far: one list per day. Stops can be dragged to another place in the day or to another
    // day; a day you reorder by hand keeps your order until you tap "Auto-arrange".
    var SORTS = [];
    function renderSide() {
        var h = '', verb = S.transport === 'car' ? 'drive' : 'ride';
        if (R.reordered) h += '<li class="tw-legs__note"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4v16M7 20l-3-3M7 20l3-3M17 20V4M17 4l-3 3M17 4l3 3"/></svg>Reordered for the shortest ' + (S.transport === 'car' ? 'drive' : 'trip') + '</li>';
        R.days.forEach(function (d, di) {
            var col = COLORS[di % COLORS.length], today = di === R.d;
            var start = dayStart(di).n;
            var over = d.stops.length ? dayUsed(d) - D.budget : 0;
            h += '<li class="tw-legs__day" style="color:' + col + '"><button type="button" data-r-day-go="' + di + '">Day ' + (di + 1) + ' · from ' + esc(start) + (di !== R.d ? ' <span>Edit</span>' : '') + '</button>'
                + (over > 0 ? '<em class="tw-legs__over">' + esc(short(over)) + ' over</em>' : '')
                + (d.manual && d.stops.length > 1 ? '<button type="button" class="tw-legs__auto" data-r-auto="' + di + '" title="Put this day back in the order with the least travel">Auto-arrange</button>' : '')
                + '</li>';
            h += '<li class="tw-legs__daylist"><ol class="tw-legs__stops" data-day-list="' + di + '">';
            d.stops.forEach(function (k, si) {
                var c = D.byKey[k]; if (!c) return;
                var l = d.legs[si] || [0, 'drive'];
                h += '<li class="tw-legs__stop" data-stop-k="' + esc(k) + '">'
                    + '<span class="tw-legs__grip" data-grip title="Drag to move" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg></span>'
                    + '<span class="tw-legs__n" style="background:' + col + '">' + (si + 1) + '</span>'
                    + '<span class="tw-legs__what">' + typeIcon(c, 'tw-ticon tw-tone-ink--' + typeOf(c)[1]) + esc(c.title)
                    + '<small>' + (l[1] === 'boat' ? 'Boat, ' : '') + esc(label(l[0])) + (si === 0 ? ' from ' + esc(start) : '') + '</small></span>'
                    + '<span class="tw-dur" data-dur-k="' + esc(k) + '"><button type="button" data-dur="-1" aria-label="Less time at ' + esc(c.title) + '">&minus;</button><b title="Time at this stop">' + esc(short(vis(k))) + '</b><button type="button" data-dur="1" aria-label="More time at ' + esc(c.title) + '">+</button></span>'
                    + (today ? '<button type="button" class="tw-legs__x" data-r-remove="' + esc(k) + '" aria-label="Remove ' + esc(c.title) + '">&times;</button>' : '') + '</li>';
            });
            h += '</ol></li>';
            if (d.night) h += '<li class="tw-legs__night">' + (d.moved ? 'Overnight in ' : 'Back to ') + esc(d.night) + '</li>';
            else if (today && d.stops.length && !d.night) h += '<li class="tw-legs__drive">' + (R.open ? 'Then sleep near ' + esc(R.cur.n) : 'Then ' + esc(label(d.back || 0)) + ' ' + verb + ' back to ' + esc(R.night.n)) + '</li>';
        });
        SORTS.forEach(function (s) { try { s.destroy(); } catch (e) {} });
        SORTS = [];
        $('[data-r-legs]').innerHTML = h;
        $('[data-r-undo]').hidden = !R.history.length;
        $('[data-r-arrange]').hidden = Object.keys(picked()).length < 2;
        if (window.Sortable) {
            $$('[data-day-list]').forEach(function (ol) {
                SORTS.push(Sortable.create(ol, { group: 'route', handle: '[data-grip]', animation: 160, forceFallback: true, fallbackTolerance: 3, ghostClass: 'is-ghost', chosenClass: 'is-chosen', onEnd: dropped }));
            });
        }
        drawMap($('[data-r-mini]'), { w: 400, h: 260, mini: true });
    }
    // a stop was dragged: read each changed day back from the lists, keep the order the traveler chose
    function dropped(ev) {
        var from = +ev.from.dataset.dayList, to = +ev.to.dataset.dayList;
        if (from === to && ev.oldIndex === ev.newIndex) return;
        var read = function (ol) { return [].map.call(ol.querySelectorAll('[data-stop-k]'), function (li) { return li.dataset.stopK; }); };
        snapshot();
        R.days[to].stops = read(ev.to);
        R.days[to].manual = R.days[to].stops.length > 1;
        if (from !== to) R.days[from].stops = read(ev.from);
        replanFrom(Math.min(from, to));
        sync();
        R.reordered = false;
        renderPick();
    }
    function autoArrangeDay(di) {
        var d = R.days[di]; if (!d) return;
        snapshot();
        d.manual = false;
        replanFrom(di);
        sync();
        R.reordered = false;
        renderPick();
    }
    // the whole trip, grouped by location: nearby places share a day, each day in the shortest order, and a
    // far cluster gets a night nearby (the same planner the server uses)
    function autoArrangeAll(btn) {
        var keys = []; R.days.forEach(function (d) { keys = keys.concat(d.stops); });
        if (keys.length < 2) return;
        btn = btn || $('[data-r-arrange]'); btn.disabled = true; btn.classList.add('is-busy');
        var body = { prov: S.prov, base: R.start.k, days: S.days, pace: S.pace, transport: S.transport, interests: S.interests, keys: keys, visits: routeVisits() };
        fetch(root.dataset.fit, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
            .then(function (r) { if (!r.ok) throw new Error('fit'); return r.json(); })
            .then(function (f) {
                var plan = (f.plan || []).filter(function (p) { return p.stops && p.stops.length; });
                if (!plan.length) throw new Error('empty');
                snapshot();
                R.days = plan.map(function (p) { return { stops: p.stops.filter(function (k) { return D.byKey[k]; }), legs: [], night: null, moved: !!p.moved, back: 0, nightPt: null, manual: false }; });
                // every arranged day is planned: it ends where the plan says you sleep
                R.days.forEach(function (d, i) {
                    if (d.moved) { var e = ptOf(d.stops[d.stops.length - 1]); d.night = e.n; d.nightPt = e; }
                    else d.night = dayStart(i).n;
                });
                replanFrom(0);
                R.d = Math.min(R.d, R.days.length - 1);
                sync();
                R.reordered = false;
                renderPick();
                if (S.step === 5) refreshPreview();
                var left = (f.overflow || []).length;
                hint(left ? plural(left, 'place does', 'places do') + ' not fit in ' + plural(S.days, 'day', 'days') + ' and went back to the list.' : 'Arranged by location: nearby places share a day, each day in the shortest order. Drag any stop to change it.');
            })
            .catch(function () { hint('<span style="color:#fca5a5;font-weight:700">Could not arrange the trip just now. Please try again.</span>'); })
            .then(function () { if (btn.isConnected) { btn.disabled = false; btn.classList.remove('is-busy'); } });
    }

    // ------------------------------------------------------------ map drawing
    var NS = 'http://www.w3.org/2000/svg';
    function el(name, attrs, parent) { var e = document.createElementNS(NS, name); for (var a in attrs) e.setAttribute(a, attrs[a]); if (parent) parent.appendChild(e); return e; }
    function nightPoint(di) {
        var d = R.days[di], c = D.byKey[d.stops[d.stops.length - 1]];
        return c ? { ll: c.ll, i: c.i, n: c.place } : R.start;
    }
    function pointOf(id) { if (id === 'S') return R.start; var c = D.byKey[id]; return c ? { ll: c.ll, i: c.i, n: c.place } : R.start; }
    function segments() {
        var out = [], cur = 'S', home = 'S';
        R.days.forEach(function (d, di) {
            d.stops.forEach(function (k, si) {
                if (!D.byKey[k]) return;
                var l = d.legs[si] || [30, 'drive'];
                out.push({ fromId: cur, toId: k, from: pointOf(cur), to: pointOf(k), day: di, key: k, mode: l[1], min: l[0], idx: si + 1 });
                cur = k;
            });
            if (d.moved && d.stops.length) home = cur;
            else if (d.night && d.stops.length && cur !== home) {
                var l2 = leg(pointOf(cur), pointOf(home));
                out.push({ fromId: cur, toId: home, from: pointOf(cur), to: pointOf(home), day: di, key: null, mode: l2[1], min: l2[0], home: true });
                cur = home;
            }
        });
        return out;
    }
    // places in the same town share a position: fan them out around it so every pin and label shows
    function layout(segs, P, mini, W, H) {
        var ids = ['S'], pos = {}, dir = {};
        segs.forEach(function (s) { if (s.key && ids.indexOf(s.key) === -1) ids.push(s.key); });
        ids.forEach(function (id) { pos[id] = P(pointOf(id)); });
        var thr = mini ? 12 : 26, rad = mini ? 16 : 46, done = {};
        // everything in one town so far: use the whole map for that town
        var spread = ids.every(function (o) { return Math.abs(pos[o][0] - pos.S[0]) < thr && Math.abs(pos[o][1] - pos.S[1]) < thr; });
        if (spread && ids.length > 1) rad = Math.min(W, H) * (mini ? .3 : .28);
        ids.forEach(function (id) {
            if (done[id]) return;
            var group = ids.filter(function (o) { return !done[o] && Math.abs(pos[o][0] - pos[id][0]) < thr && Math.abs(pos[o][1] - pos[id][1]) < thr; });
            group.forEach(function (o) { done[o] = true; });
            var c = pos[id].slice(), ring = group.filter(function (o) { return o !== 'S'; });
            if (group.length < 2) { dir[id] = [1, -.6]; return; }
            var n = ring.length, r = rad + Math.max(0, n - 5) * (mini ? 2 : 5);
            ring.forEach(function (o, k) {
                var a = -Math.PI / 2 + k * 2 * Math.PI / n + (group.indexOf('S') !== -1 ? Math.PI / n : 0);
                pos[o] = [c[0] + Math.cos(a) * r, c[1] + Math.sin(a) * r];
                dir[o] = [Math.cos(a), Math.sin(a)];
            });
            if (group.indexOf('S') !== -1) pos.S = c;
        });
        return { pos: pos, dir: dir };
    }
    function projector(pts, W, H, pad) {
        var lat0 = pts.reduce(function (s, p) { return s + p.ll[0]; }, 0) / pts.length, kx = Math.cos(lat0 * Math.PI / 180);
        var xs = pts.map(function (p) { return p.ll[1] * kx; }), ys = pts.map(function (p) { return -p.ll[0]; });
        var minx = Math.min.apply(null, xs), maxx = Math.max.apply(null, xs), miny = Math.min.apply(null, ys), maxy = Math.max.apply(null, ys);
        var sx = Math.max(maxx - minx, .03), sy = Math.max(maxy - miny, .03);
        var sc = Math.min((W - 2 * pad) / sx, (H - 2 * pad) / sy);
        var ox = (W - (maxx - minx) * sc) / 2, oy = (H - (maxy - miny) * sc) / 2;
        return function (p) { return [ox + (p.ll[1] * kx - minx) * sc, oy + (-p.ll[0] - miny) * sc]; };
    }
    // the road between two stops, drawn from pin to pin through the projected road shape
    function roadPath(a, b, line, P) {
        var pts = [a], last = a, len = 0;
        line.forEach(function (ll) { var q = P({ ll: ll }); if (Math.abs(q[0] - last[0]) + Math.abs(q[1] - last[1]) >= 1.2) { len += Math.abs(q[0] - last[0]) + Math.abs(q[1] - last[1]); pts.push(q); last = q; } });
        pts.push(b);
        if (len < 8) return null; // the road is too short to show at this zoom: the curve reads better
        return 'M' + pts.map(function (p) { return p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' L');
    }
    function curve(a, b, n) {
        var dx = b[0] - a[0], dy = b[1] - a[1], len = Math.sqrt(dx * dx + dy * dy) || 1, bend = Math.min(60, len * .16) * (n % 2 ? 1 : -1);
        var cx = (a[0] + b[0]) / 2 - dy / len * bend, cy = (a[1] + b[1]) / 2 + dx / len * bend;
        return 'M' + a[0].toFixed(1) + ' ' + a[1].toFixed(1) + ' Q' + cx.toFixed(1) + ' ' + cy.toFixed(1) + ' ' + b[0].toFixed(1) + ' ' + b[1].toFixed(1);
    }
    function vehicle(kind, parent) {
        var g = el('g', { 'class': 'rd-veh' }, parent);
        if (kind === 'boat') {
            el('path', { d: 'M-15 2 L15 2 L10 9 L-10 9 Z', fill: '#fff' }, g);
            el('path', { d: 'M-2 -12 L-2 2 M-2 -12 L9 1 L-2 1', stroke: '#fff', 'stroke-width': 2, fill: '#38bdf8' }, g);
        } else if (kind === 'moto') {
            el('circle', { cx: -10, cy: 5, r: 5, fill: 'none', stroke: '#fff', 'stroke-width': 2.4 }, g);
            el('circle', { cx: 11, cy: 5, r: 5, fill: 'none', stroke: '#fff', 'stroke-width': 2.4 }, g);
            el('path', { d: 'M-10 5 L-3 -4 L6 -4 L11 5 M-3 -4 L-6 -9 M4 -4 L6 -10 L10 -10', fill: 'none', stroke: '#ef5b3a', 'stroke-width': 3, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, g);
            el('circle', { cx: 1, cy: -12, r: 3.2, fill: '#ffc74a' }, g);
        } else if (kind === 'bus') {
            el('rect', { x: -17, y: -11, width: 34, height: 17, rx: 3.5, fill: '#ffc74a' }, g);
            for (var i = 0; i < 4; i++) el('rect', { x: -14 + i * 7.5, y: -8, width: 5.5, height: 5, rx: 1, fill: '#0b1b2b', opacity: .75 }, g);
            el('rect', { x: -17, y: 0, width: 34, height: 2, fill: '#ef5b3a' }, g);
            el('circle', { cx: -10, cy: 7, r: 3.2, fill: '#0b1b2b' }, g); el('circle', { cx: 10, cy: 7, r: 3.2, fill: '#0b1b2b' }, g);
        } else {
            el('path', { d: 'M-15 2 Q-15 -4 -9 -5 L-5 -11 Q-4 -12 -2 -12 L6 -12 Q8 -12 9 -10 L12 -5 Q16 -4 16 1 L16 4 L-15 4 Z', fill: '#ef5b3a' }, g);
            el('path', { d: 'M-3 -10 L5 -10 L8 -5 L-6 -5 Z', fill: '#bae6fd' }, g);
            el('circle', { cx: -8, cy: 5, r: 3.6, fill: '#0b1b2b', stroke: '#fff', 'stroke-width': 1.4 }, g);
            el('circle', { cx: 9, cy: 5, r: 3.6, fill: '#0b1b2b', stroke: '#fff', 'stroke-width': 1.4 }, g);
        }
        return g;
    }
    function drawMap(svg, opt) {
        if (!svg || !R || !R.start) return null;
        while (svg.firstChild) svg.removeChild(svg.firstChild);
        var W = opt.w, H = opt.h, mini = !!opt.mini, segs = segments(), pts = [R.start].concat(segs.map(function (s) { return s.to; }));
        var P = opt.P || projector(pts, W, H, mini ? 34 : 90), L = layout(segs, P, mini, W, H);
        var gRoads = el('g', {}, svg), gProg = el('g', {}, svg), gArrows = el('g', {}, svg), gPins = el('g', {}, svg), gLabels = el('g', {}, svg), gVeh = el('g', {}, svg);
        var drawn = [];
        segs.forEach(function (s, n) {
            var a = L.pos[s.fromId], b = L.pos[s.toId], col = COLORS[s.day % COLORS.length], sea = s.mode === 'boat' || s.mode === 'flight';
            var d = (!sea && opt.roads && opt.roads[n]) ? (roadPath(a, b, opt.roads[n], P) || curve(a, b, n)) : curve(a, b, n);
            if (sea) el('path', { d: d, 'class': 'rd-sea' }, gRoads);
            else { el('path', { d: d, 'class': 'rd-road', style: mini ? 'stroke-width:7' : '' }, gRoads); if (!mini) el('path', { d: d, 'class': 'rd-dash' }, gRoads); }
            var prog = el('path', { d: d, 'class': 'rd-prog', stroke: col, style: (mini ? 'stroke-width:3.5;' : '') + (s.home ? 'stroke-dasharray:2 8;opacity:.6;' : '') }, gProg);
            drawn.push({ s: s, path: prog, col: col });
        });
        // where you start
        var h0 = L.pos.S, hs = mini ? .8 : 1.15, home = el('g', { 'class': 'rd-home', transform: 'translate(' + h0[0] + ',' + h0[1] + ')' }, gPins);
        el('rect', { x: -13 * hs, y: -13 * hs, width: 26 * hs, height: 26 * hs, rx: 8 * hs }, home);
        el('path', { d: 'M' + (-7 * hs) + ' ' + hs + ' L0 ' + (-6 * hs) + ' L' + (7 * hs) + ' ' + hs + ' M' + (-5 * hs) + ' 0 V' + (7 * hs) + ' H' + (5 * hs) + ' V0' }, home);
        if (!mini) { var hl = el('text', { x: h0[0] + 20, y: h0[1] + 5, 'class': 'rd-label is-on' }, gLabels); hl.textContent = R.start.n; }
        // the stops
        drawn.forEach(function (o) {
            if (!o.s.key) return;
            var p = L.pos[o.s.key], r = mini ? 8 : 13;
            // the position sits on the outer group; the pop-in scale on the inner one (a CSS transform
            // on the same element would replace the SVG translate)
            var g = el('g', { transform: 'translate(' + p[0].toFixed(1) + ',' + p[1].toFixed(1) + ')' }, gPins);
            var inner = el('g', { 'class': 'rd-pin' + (opt.animate ? '' : ' is-on') }, g);
            el('circle', { r: r, fill: o.col }, inner);
            var t = el('text', { y: .5, style: mini ? 'font-size:9px' : '' }, inner); t.textContent = o.s.idx;
            if (!mini) {
                var dv = L.dir[o.s.key] || [1, -.6], right = dv[0] >= -.2 ? p[0] < W - 210 : p[0] < 210;
                var lb = el('text', { x: p[0] + (right ? 19 : -19), y: p[1] + (dv[1] > .3 ? 22 : (dv[1] < -.3 ? -14 : 5)), 'text-anchor': right ? 'start' : 'end', 'class': 'rd-label' + (opt.animate ? '' : ' is-on') }, gLabels);
                var nm = (D.byKey[o.s.key] || {}).title || ''; lb.textContent = nm.length > 28 ? nm.slice(0, 27) + '…' : nm;
                o.label = lb;
            }
            o.pin = inner;
        });
        // nights away from the start
        var moons = {};
        R.days.forEach(function (d, di) {
            if (!d.moved || !d.stops.length) return;
            var lastKey = d.stops[d.stops.length - 1]; if (!D.byKey[lastKey] || !L.pos[lastKey]) return;
            var p = L.pos[lastKey], m = el('g', { 'class': 'rd-moon' + (opt.animate ? '' : ' is-on'), transform: 'translate(' + (p[0] + (mini ? 9 : 15)) + ',' + (p[1] + (mini ? 7 : 13)) + ')' }, gPins);
            el('circle', { r: mini ? 6 : 10, fill: '#5b21b6', stroke: '#fff', 'stroke-width': 2 }, m);
            el('path', { d: mini ? 'M2 -2.5 A3.5 3.5 0 1 1 -2.5 2 A2.7 2.7 0 0 0 2 -2.5 Z' : 'M3.5 -4 A6 6 0 1 1 -4 3.5 A4.6 4.6 0 0 0 3.5 -4 Z', fill: '#fde68a' }, m);
            moons[di] = m;
        });
        // direction arrows half way along each leg
        drawn.forEach(function (o) {
            var len = o.path.getTotalLength(); o.len = len;
            if (len < 34) return;
            var a = o.path.getPointAtLength(len * .5), b = o.path.getPointAtLength(Math.min(len, len * .5 + 2)), ang = Math.atan2(b.y - a.y, b.x - a.x) * 180 / Math.PI;
            o.arrow = el('path', { d: mini ? 'M-3 -3.5 L3 0 L-3 3.5' : 'M-5 -6 L5 0 L-5 6', 'class': 'rd-arrow' + (opt.animate ? '' : ' is-on'), transform: 'translate(' + a.x + ',' + a.y + ') rotate(' + ang + ')', style: 'fill:none;stroke:#fff;stroke-width:' + (mini ? 1.8 : 2.6) + ';stroke-linecap:round;stroke-linejoin:round' }, gArrows);
            if (opt.animate && !o.s.home) { o.path.style.strokeDasharray = len; o.path.style.strokeDashoffset = len; }
            if (opt.animate && o.s.home) o.path.style.opacity = 0;
        });
        if (mini && drawn.length && !reduce) {
            var last = drawn[drawn.length - 1];
            if (!last.s.home) {
                var L = last.len || last.path.getTotalLength();
                last.path.style.strokeDasharray = L; last.path.style.strokeDashoffset = L;
                last.path.getBoundingClientRect();
                last.path.style.transition = 'stroke-dashoffset .8s cubic-bezier(.22,1,.36,1)';
                requestAnimationFrame(function () { requestAnimationFrame(function () { last.path.style.strokeDashoffset = 0; }); });
            }
        }
        return { drawn: drawn, veh: gVeh, moons: moons };
    }

    // ------------------------------------------------------------ 5. preview
    var MAP = null, playToken = 0, VIEW = 'anim', GDAY = 0, PLAYED = '';
    function preview() {
        if (!R || !R.start) { go(4); return; }
        $('[data-p-mode]').textContent = MODE_LABEL[S.transport];
        var box = $('[data-p-itin]');
        box.classList.add('is-fresh'); box.scrollTop = 0;
        setTimeout(function () { box.classList.remove('is-fresh'); }, 1200);
        itinerary();
        dayChips();
        foods();
        GDAY = 0;
        for (var i = 0; i < R.days.length; i++) if (R.days[i].stops.length) { GDAY = i; break; }
        showView(VIEW);
    }
    // the map panel: the animated route (on Google's map) or Google's road directions for a day
    function showView(v) {
        VIEW = v;
        $$('[data-p-view]').forEach(function (b) { var on = b.dataset.pView === v; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
        $$('[data-pday]').forEach(function (b) { b.classList.remove('is-on'); });
        $$('[data-seg-row]').forEach(function (r) { r.classList.remove('is-now'); });
        playToken++;
        GM.focus = null;
        setOpen(GDAY);
        if (v === 'roads') { layer('dir'); embedDay(GDAY); return; }
        replayBtn(true);
        if (GM.state === 'off' || GM.state === 'failed') {
            layer('sketch');
            setNote('Your route on Google Maps, stop by stop. The lines join your stops in order; for the actual roads, open Road directions. Times are estimates.');
            play();
            return;
        }
        layer('canvas');
        gmPlay();
    }
    // which layer of the map panel shows: the sketch over Google's map, the directions embed, or the Maps API canvas
    function layer(on) {
        $('[data-p-base]').hidden = on !== 'sketch'; $('[data-p-shield]').hidden = on !== 'sketch';
        $('[data-p-map]').toggleAttribute('hidden', on !== 'sketch');
        $('[data-p-dir]').hidden = on !== 'dir'; $('[data-p-canvas]').hidden = on !== 'canvas';
        $('[data-p-wait]').hidden = true;
    }
    function setNote(t) { var n = $('[data-p-note]'); if (n) n.innerHTML = t; }
    function replayBtn(on) { var b = $('[data-p-replay]'); if (b) b.hidden = !on; }
    // where each night is spent: the town key and name (the last stop's town after a night away, else where the day began)
    function nightOf(di) {
        var d = R.days[di];
        if (d.moved && d.stops.length) { var c = D.byKey[d.stops[d.stops.length - 1]]; return c ? { k: c.town, n: c.place } : null; }
        var st = dayStart(di); return st ? { k: st.k, n: st.n } : null;
    }
    // real places to stay in that town (OpenStreetMap), to pick one for the night
    function stayRow(di) {
        var nt = nightOf(di); if (!nt || !nt.k) return '';
        var list = (D.stays || {})[nt.k] || [];
        var more = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent('hotels and resorts in ' + nt.n + ', ' + S.prov);
        if (!list.length) return '<div class="tw-itin__stay"><span>Places to stay in ' + esc(nt.n) + ':</span> <a href="' + more + '" target="_blank" rel="noopener nofollow">see them on Google Maps</a></div>';
        var pick = (S.stay || {})[di];
        return '<div class="tw-itin__stay"><span>Places to stay in ' + esc(nt.n) + ' (tap one to add it to the trip):</span><div class="tw-stays">'
            + list.slice(0, 4).map(function (s, i) {
                return '<button type="button" class="tw-stay" data-stay="' + di + '|' + i + '" aria-pressed="' + (pick === i) + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 18V7M3 13h18v5M21 18v-4a3 3 0 0 0-3-3h-7v2"/><circle cx="7" cy="10" r="1.6"/></svg><b>' + esc(s[0]) + '</b><small>' + esc(s[1]) + (s[4] ? ' · ' + esc(s[4]) : '') + '</small></button>';
            }).join('')
            + '</div><a href="' + more + '" target="_blank" rel="noopener nofollow">More places to stay on Google Maps</a> <em>Listings from OpenStreetMap</em></div>';
    }
    function chosenStays() {
        var out = {};
        R.days.forEach(function (d, di) {
            var i = (S.stay || {})[di], nt = nightOf(di); if (i == null || !nt) return;
            var s = ((D.stays || {})[nt.k] || [])[i]; if (s) out[di] = { name: s[0], kind: s[1], town: nt.n, lat: s[2], lng: s[3] };
        });
        return out;
    }
    // ---- the plan, day by day: every stop is a card that can be dragged to another place in its day or to
    // another day; - / + sets the time there, x takes it out. Every change re-times the days and replays the map.
    var PSORTS = [], PFLASH = null, PREPLAY = 0;
    var PI = {
        home: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg>',
        moon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>',
        spark: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.8 4.7 4.7 1.8-4.7 1.8L12 16l-1.8-4.7-4.7-1.8 4.7-1.8z"/><path d="M19 15l.8 2.2 2.2.8-2.2.8L19 21l-.8-2.2-2.2-.8 2.2-.8z"/></svg>',
        undo: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/></svg>',
        grip: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>',
        walk: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="13" cy="4" r="2"/><path d="M10 21l2-6 3 3v3M8 12l3-4 4 3 3 1M11 8l-2 7"/></svg>',
        plane: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14l-7-2 1-2 8 .5L16 5a1.5 1.5 0 0 1 3 3l-5.5 4 .5 8-2 1-2-7z"/></svg>'
    };
    // the travel before a stop: a small pill on the line between two cards
    function legChip(l, from, back) {
        var m = l[1], verb = S.transport === 'car' ? 'Drive' : 'Ride';
        var icon = m === 'boat' ? ICON.boat : (m === 'flight' ? PI.plane : (m === 'near' ? PI.walk : ICON.car));
        var what = m === 'boat' ? 'Boat crossing, ' + short(l[0]) : (m === 'flight' ? 'Flight, ' + short(l[0]) : (m === 'near' ? 'A short hop, ' + short(l[0]) : verb + ' ' + short(l[0])));
        return '<div class="tw-pleg tw-pleg--' + m + '">' + icon + '<span>' + esc(what) + (from ? ' from ' + esc(from) : '') + (back ? ' back' : '') + '</span></div>';
    }
    function itinerary() {
        // every day of the trip gets a list, so a stop can be dragged into a free day too
        while (R.days.length < S.days) R.days.push(newDay());
        var h = '<div class="tw-plan__bar"><div class="tw-plan__intro"><h3>Your days</h3><p>Drag a card to change the order or move it to another day. Use <b>&minus;</b> and <b>+</b> for the time there.</p></div>'
            + '<div class="tw-plan__tools"><button type="button" class="tw-plan__undo" data-p-undo' + (R.history.length ? '' : ' hidden') + '>' + PI.undo + 'Undo</button>'
            + '<button type="button" class="tw-plan__auto" data-p-arrange title="Group nearby places on the same day, each day in the order with the least travel">' + PI.spark + '<span>Auto-arrange</span></button></div></div>'
            + '<div class="tw-plan__days">';
        R.days.forEach(function (d, di) {
            var col = COLORS[di % COLORS.length], t0 = (START_HOUR[S.pace] || 8) * 60, t = t0, drive = 0;
            var from = dayStart(di).n, towns = [], cards = '';
            d.stops.forEach(function (k) { var c = D.byKey[k]; if (c && towns.indexOf(c.place) === -1) towns.push(c.place); });
            d.stops.forEach(function (k, si) {
                var c = D.byKey[k]; if (!c) return;
                var l = d.legs[si] || [0, 'drive'], ty = typeOf(c);
                drive += l[0]; t += l[0];
                var a = t; t += vis(k);
                cards += '<li class="tw-pstop' + (PFLASH === k ? ' is-flash' : '') + '" data-stop-k="' + esc(k) + '" data-seg-row="' + di + '-' + esc(k) + '" style="--i:' + si + '">'
                    + legChip(l, si === 0 ? from : null)
                    + '<div class="tw-pstop__card">'
                    + '<span class="tw-pstop__grip" title="Drag to move">' + PI.grip + '</span>'
                    + '<span class="tw-pstop__img tw-tone--' + ty[1] + '">' + (c.image ? '<img src="' + esc(c.image) + '" alt="" loading="lazy" draggable="false">' : typeIcon(c, 'tw-pstop__ph')) + '<b>' + (si + 1) + '</b></span>'
                    + '<span class="tw-pstop__body"><span class="tw-pstop__time">' + clock(a) + ' to ' + clock(t) + '</span>'
                    + '<strong>' + esc(c.title) + '</strong>'
                    + '<span class="tw-pstop__meta tw-tone-ink--' + ty[1] + '">' + typeIcon(c, 'tw-ticon') + esc(c.type_label || 'Place') + '<em>' + esc(c.place) + '</em></span>'
                    + (c.kind === 'eat' && c.where ? '<span class="tw-itin__where">' + esc(c.where) + '</span>' : '') + '</span>'
                    + '<span class="tw-pstop__side"><span class="tw-dur" data-dur-k="' + esc(k) + '"><button type="button" data-pdur="-1" aria-label="Less time at ' + esc(c.title) + '">&minus;</button><b title="Time at this stop">' + esc(short(vis(k))) + '</b><button type="button" data-pdur="1" aria-label="More time at ' + esc(c.title) + '">+</button></span>'
                    + '<button type="button" class="tw-pstop__x" data-p-remove="' + esc(k) + '" title="Take it out of the trip" aria-label="Remove ' + esc(c.title) + '">&times;</button></span>'
                    + '</div></li>';
            });
            var end = '';
            if (d.stops.length) {
                if (d.moved) end = '<div class="tw-pday__end is-night"><time>' + clock(t) + '</time>' + PI.moon + '<span>Overnight in <b>' + esc(d.night) + '</b></span></div>';
                else {
                    var bk = d.back || 0; drive += bk;
                    end = (bk > 10 ? legChip([bk, 'drive'], null, true) : '') + '<div class="tw-pday__end"><time>' + clock(t + bk) + '</time>' + PI.home + '<span>Back in <b>' + esc(d.night || from) + '</b></span></div>';
                }
            }
            var used = d.stops.length ? dayUsed(d) : 0, over = used - D.budget, pct = Math.min(100, Math.round(used / D.budget * 100));
            h += '<section class="tw-pday' + (d.stops.length ? '' : ' is-free') + (over > 0 ? ' is-over' : '') + '" style="--c:' + col + '" data-pday-card="' + di + '">'
                + '<header class="tw-pday__h"><span class="tw-pday__n">Day<b>' + (di + 1) + '</b></span>'
                + '<span class="tw-pday__t"><b>' + (towns.length ? esc(towns.slice(0, 2).join(' and ')) + (towns.length > 2 ? ' +' + (towns.length - 2) : '') : 'Free day') + '</b>'
                + '<small>' + (d.stops.length ? plural(d.stops.length, 'stop', 'stops') + ' · ' + esc(short(drive)) + ' on the road' : 'Rest, swim or wander around ' + esc(from) + '. Or drag a stop here.') + '</small></span>'
                + (d.manual && d.stops.length > 1 ? '<button type="button" class="tw-pday__auto" data-p-auto="' + di + '" title="Put this day back in the order with the least travel">' + PI.spark + 'Shortest order</button>' : '')
                + '</header>'
                + (d.stops.length ? '<div class="tw-pday__meter' + (over > 0 ? ' is-over' : '') + '"><span><i style="width:' + pct + '%"></i></span><em>' + (over > 0 ? esc(short(over)) + ' over a ' + esc(short(D.budget)) + ' day' : esc(short(used)) + ' of ' + esc(short(D.budget))) + '</em></div>'
                    + '<div class="tw-pday__start"><time>' + clock(t0) + '</time>' + PI.home + '<span>Leave <b>' + esc(from) + '</b></span></div>' : '')
                + '<ol class="tw-pday__list" data-p-list="' + di + '">' + cards + '</ol>'
                + end + (d.stops.length ? stayRow(di) : '')
                + '</section>';
        });
        h += '</div>';
        $('[data-p-itin]').innerHTML = h;
        PFLASH = null;
        bindPlanSort();
    }
    function bindPlanSort() {
        PSORTS.forEach(function (s) { try { s.destroy(); } catch (e) {} });
        PSORTS = [];
        if (!window.Sortable) return;
        $$('[data-p-list]').forEach(function (ol) {
            PSORTS.push(Sortable.create(ol, {
                group: 'plan', draggable: '.tw-pstop', handle: '.tw-pstop__card', filter: 'button, .tw-dur', preventOnFilter: false,
                animation: 200, easing: 'cubic-bezier(.22, 1, .36, 1)', forceFallback: true, fallbackTolerance: 4, delay: 160, delayOnTouchOnly: true,
                emptyInsertThreshold: 36, scroll: true, scrollSensitivity: 90, scrollSpeed: 16, bubbleScroll: true,
                ghostClass: 'is-ghost', chosenClass: 'is-chosen', dragClass: 'is-drag', fallbackClass: 'tw-pstop--float',
                onStart: function () { root.classList.add('is-planning'); },
                onEnd: planDropped
            }));
        });
    }
    // a card was dropped: read the changed days back from the lists, keep the order the traveler chose
    function planDropped(ev) {
        root.classList.remove('is-planning');
        var from = +ev.from.dataset.pList, to = +ev.to.dataset.pList;
        if (from === to && ev.oldIndex === ev.newIndex) return;
        var read = function (ol) { return [].map.call(ol.querySelectorAll('[data-stop-k]'), function (li) { return li.dataset.stopK; }); };
        snapshot();
        R.days[to].stops = read(ev.to);
        R.days[to].manual = R.days[to].stops.length > 1;
        if (from !== to) R.days[from].stops = read(ev.from);
        settle(Math.min(from, to), ev.item.dataset.stopK);
    }
    function dayOf(k) { for (var i = 0; i < R.days.length; i++) if (R.days[i].stops.indexOf(k) !== -1) return i; return -1; }
    // after a change on the preview: re-plan from the first changed day, give every day with stops a place to
    // sleep (as "See my route" does), keep step 4 in step, then redraw the plan and replay the map
    function settle(fromDay, flashKey) {
        replanFrom(Math.max(0, fromDay));
        R.days.forEach(function (d, i) {
            if (!d.stops.length || d.night) return;
            var p = planFor(i, d.stops, 'auto');
            d.moved = p.open; d.night = 'x'; if (!p.open) d.nightPt = null;
            replanFrom(i);
        });
        R.d = Math.min(R.d, R.days.length - 1);
        sync();
        R.reordered = false;
        renderPick();
        PFLASH = flashKey || null;
        refreshPreview();
    }
    function dayChips() {
        $('[data-p-days]').innerHTML = R.days.map(function (d, di) {
            return d.stops.length ? '<button type="button" data-pday="' + di + '"><i style="background:' + COLORS[di % COLORS.length] + '"></i>Day ' + (di + 1) + '</button>' : '';
        }).join('');
    }
    function refreshPreview() {
        dayChips();
        itinerary();
        foods();
        var stops = R.days.reduce(function (n, d) { return n + d.stops.length; }, 0);
        if (!stops) { $('[data-next]').disabled = true; hint('No stops left. Go back to add some, or tap Undo.'); }
        else chrome();
        if (!GM.state || GM.state === 'off' || GM.state === 'failed' || !R.days[GDAY] || !R.days[GDAY].stops.length) {
            GDAY = 0; for (var i = 0; i < R.days.length; i++) if (R.days[i].stops.length) { GDAY = i; break; }
        }
        clearTimeout(PREPLAY);
        PREPLAY = setTimeout(function () { if (S.step === 5) showView(VIEW); }, reduce ? 0 : 450);
    }
    // hovering a card lights up its pin on the map
    function hotPin(k) {
        var list = (MAP && MAP.drawn || []).concat(GM.drawn || []);
        list.forEach(function (o) {
            if (!o.pin) return;
            var el = o.pin.el || o.pin, on = !!k && o.s.key === k;
            el.classList.toggle('is-hot', on);
            if (o.label) o.label.classList.toggle('is-hot', on);
        });
    }
    // the plan box follows the map animation without moving the page
    function focusRow(row) {
        var box = $('[data-p-itin]');
        if (!box || root.classList.contains('is-planning') || box.scrollHeight <= box.clientHeight + 4) return;
        var a = box.getBoundingClientRect(), b = row.getBoundingClientRect();
        box.scrollTo({ top: box.scrollTop + (b.top - a.top) - box.clientHeight / 2 + b.height / 2, behavior: reduce ? 'auto' : 'smooth' });
    }
    function foods() {
        var towns = {}, stops = [], eaten = {};
        R.days.forEach(function (d) { d.stops.forEach(function (k) { var c = D.byKey[k]; if (c) { towns[c.town] = true; stops.push(c); if (c.kind === 'eat') eaten[c.title + '|' + c.town] = true; } }); });
        var list = D.items.filter(function (i) {
            if (i.kind !== 'food' || !i.image || eaten[i.title + '|' + i.town]) return false;
            return towns[i.town] || stops.some(function (s) { return leg(s, i)[0] <= 30; });
        }).slice(0, 12);
        if (!S.foodsInit) { S.foods = list.slice(0, Math.min(3, list.length)).map(function (i) { return i.key; }); S.foodsInit = true; }
        S.foods = S.foods.filter(function (k) { return list.some(function (i) { return i.key === k; }); });
        $('[data-p-foods]').hidden = !list.length;
        $('[data-p-foods-list]').innerHTML = list.map(function (i) {
            var on = S.foods.indexOf(i.key) !== -1;
            return '<button type="button" class="tw-food" data-food="' + esc(i.key) + '" aria-pressed="' + on + '"' + (i.credit ? ' title="' + esc(i.credit) + '"' : '') + '><img src="' + esc(i.image) + '" alt="" loading="lazy">' + esc(i.title) + ' <small>' + esc(i.place) + '</small></button>';
        }).join('');
    }
    root.addEventListener('click', function (e) {
        if (S.step === 5 && R) {
            if (e.target.closest('[data-p-undo]')) {
                if (!R.history.length) return;
                var st = JSON.parse(R.history.pop());
                R.days = st.days; R.d = Math.min(st.d, R.days.length - 1); R.reordered = false; if (st.visit) S.visit = st.visit;
                sync(); renderPick(); refreshPreview(); return;
            }
            var pa = e.target.closest('[data-p-arrange]'); if (pa) { autoArrangeAll(pa); return; }
            var pau = e.target.closest('[data-p-auto]'); if (pau) { var ad = +pau.dataset.pAuto; snapshot(); R.days[ad].manual = false; settle(ad); return; }
            var pdu = e.target.closest('[data-pdur]'); if (pdu) {
                var dk = pdu.closest('[data-dur-k]').dataset.durK, cur = vis(dk), nx = stepDur(cur, +pdu.dataset.pdur);
                if (nx === cur) return;
                snapshot(); S.visit[dk] = nx; settle(dayOf(dk), dk); return;
            }
            var prm = e.target.closest('[data-p-remove]'); if (prm) {
                var rk = prm.dataset.pRemove, rd = dayOf(rk); if (rd < 0) return;
                var li = prm.closest('.tw-pstop');
                var go2 = function () { snapshot(); R.days[rd].stops = R.days[rd].stops.filter(function (x) { return x !== rk; }); settle(rd); hint('Taken out. Tap Undo to bring it back.'); };
                if (li && !reduce) { li.classList.add('is-leaving'); setTimeout(go2, 260); } else go2();
                return;
            }
        }
        var sy = e.target.closest('[data-stay]'); if (sy) {
            var parts = sy.dataset.stay.split('|'), sd = +parts[0], si = +parts[1];
            S.stay = S.stay || {};
            S.stay[sd] = S.stay[sd] === si ? null : si;
            root.querySelectorAll('[data-stay^="' + sd + '|"]').forEach(function (b) { b.setAttribute('aria-pressed', +b.dataset.stay.split('|')[1] === S.stay[sd] ? 'true' : 'false'); });
            return;
        }
        var f = e.target.closest('[data-food]'); if (f) {
            var k = f.dataset.food, on = S.foods.indexOf(k) === -1;
            S.foods = S.foods.filter(function (x) { return x !== k; }); if (on) S.foods.push(k);
            f.setAttribute('aria-pressed', on); return;
        }
        var v = e.target.closest('[data-veh]'); if (v) {
            S.veh = v.dataset.veh;
            $$('[data-veh]').forEach(function (b) { b.classList.toggle('is-on', b === v); b.setAttribute('aria-pressed', b === v); });
            play(); return;
        }
        var pv = e.target.closest('[data-p-view]'); if (pv) { if (pv.dataset.pView !== VIEW) showView(pv.dataset.pView); return; }
        var keyed = GM.state !== 'off' && GM.state !== 'failed';
        if (e.target.closest('[data-p-replay]')) { if (keyed) gmPlay(); else play(); return; }
        var gd = e.target.closest('[data-pday]');
        if (gd && VIEW === 'roads') { embedDay(+gd.dataset.pday); return; }
        if (gd && keyed) { gmFocus(+gd.dataset.pday); return; }
        var pd = gd; if (pd && MAP) {
            setOpen(pd.classList.contains('is-on') ? GDAY : +pd.dataset.pday);
            var di = +pd.dataset.pday, on2 = !pd.classList.contains('is-on');
            $$('[data-pday]').forEach(function (b) { b.classList.toggle('is-on', b === pd && on2); });
            MAP.drawn.forEach(function (o) {
                var dim = on2 && o.s.day !== di;
                o.path.classList.toggle('rd-dim', dim); if (o.pin) o.pin.classList.toggle('rd-dim', dim); if (o.label) o.label.classList.toggle('rd-dim', dim); if (o.arrow) o.arrow.classList.toggle('rd-dim', dim);
            });
        }
    });
    root.addEventListener('mouseover', function (e) {
        if (S.step !== 5) return;
        var c = e.target.closest('.tw-pstop'), k = c ? c.dataset.stopK : null;
        if (k === root._hot) return;
        root._hot = k; hotPin(k);
    });
    function ease(t) { return t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; }
    // Google's keyless map is shown at a centre and a whole zoom level, so the sketch is drawn with the same
    // Web Mercator maths (256 px tiles) and lines up with the towns under it
    function merc(ll) { var s = Math.sin(ll[0] * Math.PI / 180); return [(ll[1] + 180) / 360 * 256, (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * 256]; }
    function unmerc(x, y) { var n = Math.PI - 2 * Math.PI * y / 256; return [180 / Math.PI * Math.atan(0.5 * (Math.exp(n) - Math.exp(-n))), x / 256 * 360 - 180]; }
    function fitView(pts, W, H) {
        var ms = pts.filter(function (p) { return p && p.ll; }).map(function (p) { return merc(p.ll); });
        var xs = ms.map(function (m) { return m[0]; }), ys = ms.map(function (m) { return m[1]; });
        var minx = Math.min.apply(null, xs), maxx = Math.max.apply(null, xs), miny = Math.min.apply(null, ys), maxy = Math.max.apply(null, ys);
        var padX = Math.min(170, W * .2), padY = Math.min(90, H * .15);
        var z = Math.floor(Math.log(Math.min((W - 2 * padX) / Math.max(maxx - minx, 1e-6), (H - 2 * padY) / Math.max(maxy - miny, 1e-6))) / Math.LN2);
        z = Math.max(5, Math.min(13, z));
        var cx = (minx + maxx) / 2, cy = (miny + maxy) / 2, k = Math.pow(2, z);
        return { z: z, c: unmerc(cx, cy), P: function (p) { var m = merc(p.ll); return [(m[0] - cx) * k + W / 2, (m[1] - cy) * k + H / 2]; } };
    }
    // road shapes for the animated map: one request per run of road legs (a day's stops in order), cached
    // here and on the server; anything that fails falls back to the sketch's curves
    var ROADS = {};
    function roadsFor(segs) {
        var runs = [], at = [], cur = null;
        segs.forEach(function (s, n) {
            if (s.mode === 'boat' || s.mode === 'flight') { cur = null; return; }
            if (!cur || cur.day !== s.day || cur.last !== n - 1) { cur = { day: s.day, pts: [s.from.ll], last: n }; runs.push(cur); }
            cur.pts.push(s.to.ll); cur.last = n;
            at[n] = [runs.length - 1, cur.pts.length - 2];
        });
        if (!runs.length || !root.dataset.roads) return Promise.resolve([]);
        var body = runs.map(function (r) { return r.pts.map(function (p) { return [+(+p[0]).toFixed(5), +(+p[1]).toFixed(5)]; }); });
        var key = JSON.stringify(body);
        var done = function (res) { return segs.map(function (s, n) { var a = at[n], legs = a && res[a[0]]; return legs && legs[a[1]] ? legs[a[1]] : null; }); };
        if (ROADS[key]) return Promise.resolve(done(ROADS[key]));
        var call = fetch(root.dataset.roads, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ runs: body }) })
            .then(function (r) { if (!r.ok) throw new Error('roads'); return r.json(); })
            .then(function (d) { ROADS[key] = d.runs || []; return done(ROADS[key]); });
        var late = new Promise(function (ok) { setTimeout(function () { ok(null); }, 9000); });
        return Promise.race([call, late]).then(function (r) { return r || []; }, function () { return []; });
    }
    function play() {
        var token = ++playToken, box = $('[data-p-gm]'), svg = $('[data-p-map]'), wait = $('[data-p-wait]');
        var segs0 = segments();
        wait.textContent = 'Finding the roads…'; wait.hidden = reduce;
        roadsFor(segs0).then(function (roads) {
            if (token !== playToken) return;
            wait.hidden = true; wait.textContent = 'Loading Google Maps…';
            playOn(token, box, svg, segs0, roads);
        });
    }
    function playOn(token, box, svg, segs0, roads) {
        var W = Math.round(box.clientWidth) || 1000, H = Math.round(box.clientHeight) || 620;
        var fitPts = [R.start].concat(segs0.map(function (s) { return s.to; }));
        roads.forEach(function (line) { if (line) for (var j = 0; j < line.length; j += 12) fitPts.push({ ll: line[j] }); });
        var v = fitView(fitPts, W, H);
        var base = $('[data-p-base]'), src = 'https://maps.google.com/maps?ll=' + v.c[0].toFixed(6) + ',' + v.c[1].toFixed(6) + '&z=' + v.z + '&t=m&hl=en&output=embed';
        if (base.getAttribute('src') !== src) base.src = src;
        svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
        PLAYED = W + 'x' + H;
        var onRoads = roads.some(function (l) { return !!l; });
        setNote(onRoads
            ? 'Your route on Google Maps, stop by stop along the roads (road shapes from OpenStreetMap). For turn-by-turn directions, open Road directions. Times are estimates.'
            : 'Your route on Google Maps, stop by stop. The lines join your stops in order; for the actual roads, open Road directions. Times are estimates.');
        MAP = drawMap(svg, { w: W, h: H, animate: !reduce, P: v.P, roads: roads });
        if (!MAP || reduce) return;
        var segs = MAP.drawn, i = 0, veh = null, vehKind = '';
        $$('[data-seg-row]').forEach(function (r) { r.classList.remove('is-now'); });
        function placeVeh(o, t) {
            var len = o.len, p = o.path.getPointAtLength(len * t), q = o.path.getPointAtLength(Math.min(len, len * t + 1.5));
            var ang = Math.atan2(q.y - p.y, q.x - p.x) * 180 / Math.PI, flip = Math.abs(ang) > 90;
            veh.setAttribute('transform', 'translate(' + p.x.toFixed(1) + ',' + (p.y - 6).toFixed(1) + ') rotate(' + ang.toFixed(1) + ')' + (flip ? ' scale(1.55,-1.55)' : ' scale(1.55)'));
        }
        function next() {
            if (token !== playToken) return;
            if (i >= segs.length) { if (veh) { veh.style.transition = 'opacity .6s'; veh.style.opacity = 0; } return; }
            var o = segs[i], kind = (o.s.mode === 'boat' || o.s.mode === 'flight') ? 'boat' : MODE_VEH[S.transport];
            if (!veh || vehKind !== kind) { if (veh) veh.remove(); veh = vehicle(kind, MAP.veh); vehKind = kind; }
            if (o.s.home) o.path.style.opacity = .6;
            if (!o.len) { i++; next(); return; }
            var dur = Math.max(650, Math.min(2100, o.s.min * 14)), t0 = null;
            function frame(ts) {
                if (token !== playToken) return;
                if (!t0) t0 = ts;
                var t = Math.min(1, (ts - t0) / dur), e = ease(t);
                if (!o.s.home) o.path.style.strokeDashoffset = o.len * (1 - e);
                placeVeh(o, e);
                if (t > .5 && o.arrow) o.arrow.classList.add('is-on');
                if (t < 1) { requestAnimationFrame(frame); return; }
                if (o.pin) { o.pin.classList.add('is-on'); if (o.label) o.label.classList.add('is-on'); }
                $$('[data-seg-row]').forEach(function (r) { r.classList.remove('is-now'); });
                var row = o.s.key ? root.querySelector('[data-seg-row="' + o.s.day + '-' + o.s.key + '"]') : null;
                if (row) { row.classList.add('is-now'); focusRow(row); }
                var endOfDay = !segs[i + 1] || segs[i + 1].s.day !== o.s.day;
                if (endOfDay && MAP.moons[o.s.day]) MAP.moons[o.s.day].classList.add('is-on');
                i++;
                setTimeout(next, o.s.key ? (endOfDay ? 650 : 380) : 160);
            }
            requestAnimationFrame(frame);
        }
        setTimeout(next, 450);
    }

    // a new panel size needs a new zoom and centre for Google's map under the sketch
    var rsz = null;
    window.addEventListener('resize', function () {
        clearTimeout(rsz);
        rsz = setTimeout(function () {
            if (S.step !== 5 || VIEW !== 'anim' || (GM.state !== 'off' && GM.state !== 'failed')) return;
            var box = $('[data-p-gm]');
            if (Math.round(box.clientWidth) + 'x' + Math.round(box.clientHeight) !== PLAYED) play();
        }, 300);
    });

    // ------------------------------------------------------------ Google Maps
    // Without a key: Google's embedded directions map, one day at a time (real roads, no animation).
    // With GOOGLE_MAPS_KEY: the Maps JavaScript API draws every day along real roads with the vehicle
    // driving it; anything that fails (bad key, no route) falls back to the embed or a straight line.
    var GKEY = (root.dataset.gmapsKey || '').trim();
    var GM = { state: GKEY ? 'idle' : 'off', items: [], focus: null, drawn: [], p: null, Ov: null, map: null };
    var ROUTES = {};
    function placeName(id) { if (id === 'S') return R.start.n; var c = D.byKey[id]; return c ? c.place : R.start.n; }
    function placeQuery(id) {
        if (id === 'S') return R.start.n + ', ' + S.prov + ', Philippines';
        var c = D.byKey[id]; if (!c) return R.start.n + ', ' + S.prov + ', Philippines';
        var t = String(c.title || '').replace(/\s*\([^)]*\)\s*/g, ' ').replace(/\s+/g, ' ').trim();
        return t + (t.toLowerCase().indexOf(String(c.place).toLowerCase()) === -1 ? ', ' + c.place : '') + ', ' + S.prov + ', Philippines';
    }
    // the places a day visits, in order (a flight leg cuts the day: the map shows the part after landing)
    function dayRoute(di) {
        var segs = segments().filter(function (s) { return s.day === di; }), cut = 0;
        segs.forEach(function (s, k) { if (s.mode === 'flight') cut = k + 1; });
        var rest = segs.slice(cut), ids = rest.length ? [rest[0].fromId] : [];
        rest.forEach(function (s) { if (s.toId !== ids[ids.length - 1]) ids.push(s.toId); });
        return { ids: ids, flight: cut > 0 };
    }
    // Google's keyless embed fails the whole day when it cannot find one name, so it routes town to town
    // (town names always resolve); the numbered stops stay in the plan beside it
    function townQuery(id) { return placeName(id) + ', ' + S.prov + ', Philippines'; }
    function dayTowns(ids) {
        var out = [];
        ids.forEach(function (id) { var t = placeName(id); if (!out.length || out[out.length - 1] !== t) out.push(t); });
        return out;
    }
    function townList(t) {
        var back = t.length > 2 && t[t.length - 1] === t[0], list = (back ? t.slice(0, -1) : t).map(esc);
        return back ? list.join(', ') + ' and back to ' + list[0] : list.join(', ');
    }
    function embedSrc(ids) {
        var t = dayTowns(ids).map(function (n) { return n + ', ' + S.prov + ', Philippines'; });
        if (t.length < 2) return 'https://maps.google.com/maps?q=' + encodeURIComponent(t[0] || townQuery('S')) + '&z=13&hl=en&output=embed';
        return 'https://maps.google.com/maps?saddr=' + encodeURIComponent(t[0]) + '&daddr=' + t.slice(1).map(encodeURIComponent).join('+to:') + '&dirflg=d&hl=en&output=embed';
    }
    function openUrl(ids) {
        var q = ids.map(placeQuery), u = 'https://www.google.com/maps/dir/?api=1&origin=' + encodeURIComponent(q[0]) + '&destination=' + encodeURIComponent(q[q.length - 1]);
        if (q.length > 2) u += '&waypoints=' + encodeURIComponent(q.slice(1, -1).join('|'));
        return u + '&travelmode=driving';
    }
    function setOpen(di) {
        var a = $('[data-p-open]'); if (!a || !R) return;
        var r = dayRoute(di);
        if (r.ids.length < 2) { a.hidden = true; return; }
        a.hidden = false; a.href = openUrl(r.ids);
        a.firstChild.nodeValue = (R.days.filter(function (d) { return d.stops.length; }).length > 1 ? 'Open day ' + (di + 1) + ' in Google Maps' : 'Open in Google Maps');
    }
    function embedDay(di) {
        GDAY = di;
        var f = $('[data-p-dir]'), r = dayRoute(di), d = R.days[di];
        $$('[data-pday]').forEach(function (b) { b.classList.toggle('is-on', +b.dataset.pday === di); });
        replayBtn(false); setOpen(di);
        if (r.ids.length < 2) { f.src = embedSrc(['S']); setNote('Day ' + (di + 1) + ' is a free day.'); return; }
        f.title = 'Google map of day ' + (di + 1);
        var src = embedSrc(r.ids); if (f.getAttribute('src') !== src) f.src = src;
        var several = R.days.filter(function (x) { return x.stops.length; }).length > 1, towns = dayTowns(r.ids), n = plural(d.stops.length, 'stop', 'stops');
        var t = towns.length < 2
            ? 'Day ' + (di + 1) + ' stays around ' + esc(towns[0]) + ' (' + n + ').'
            : 'Day ' + (di + 1) + ' on Google Maps, town to town along real roads' + (r.flight ? ' after the flight' : '') + ': ' + townList(towns) + '. Your ' + n + ' are numbered in the plan.';
        setNote(t + (several ? ' Tap another day to see its route.' : '') + ' Times in your plan are our estimates.');
    }
    function loadGmaps() {
        if (GM.p) return GM.p;
        GM.state = 'loading';
        GM.p = new Promise(function (ok, fail) {
            window.gm_authFailure = function () { gmFail(); };
            window.__rgGmReady = function () { ok(); };
            var s = document.createElement('script');
            s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(GKEY) + '&v=weekly&loading=async&language=en&region=PH&callback=__rgGmReady';
            s.async = true; s.onerror = function () { fail(new Error('Google Maps did not load')); };
            document.head.appendChild(s);
            setTimeout(function () { fail(new Error('Google Maps timed out')); }, 15000);
        }).then(function () { return google.maps.importLibrary('maps'); }).then(function () { if (GM.state !== 'failed') GM.state = 'ready'; });
        GM.p.catch(gmFail);
        return GM.p;
    }
    function gmFail() {
        if (GM.state === 'failed') return;
        GM.state = 'failed'; playToken++;
        if (S.step === 5 && VIEW === 'anim') showView('anim');
    }
    function plainLL(p) { return typeof p.lat === 'function' ? { lat: p.lat(), lng: p.lng() } : { lat: +p.lat, lng: +p.lng }; }
    function llArr(id) { return pointOf(id).ll || R.start.ll || [12.5, 122.5]; }
    function llOf(id) { var a = llArr(id); return { lat: +a[0], lng: +a[1] }; }
    // one road route for a run of stops on the same day (Routes library first, the older DirectionsService next)
    function routeRun(ids) {
        var key = ids.map(function (id) { return llArr(id).join(','); }).join('|');
        if (ROUTES[key]) return ROUTES[key];
        var o = llOf(ids[0]), d = llOf(ids[ids.length - 1]), mid = ids.slice(1, -1).map(llOf);
        function legacy() {
            return new Promise(function (ok, fail) {
                if (!google.maps.DirectionsService) { fail(new Error('no directions')); return; }
                new google.maps.DirectionsService().route({ origin: o, destination: d, travelMode: 'DRIVING', waypoints: mid.map(function (m) { return { location: m, stopover: true }; }) }, function (res, status) {
                    if (status !== 'OK' || !res || !res.routes || !res.routes[0]) { fail(new Error(status)); return; }
                    ok(res.routes[0].legs.map(function (l) { var pts = []; l.steps.forEach(function (st) { (st.path || []).forEach(function (q) { pts.push(plainLL(q)); }); }); return pts; }));
                });
            });
        }
        var p = google.maps.importLibrary('routes').then(function (lib) {
            if (!lib || !lib.Route || !lib.Route.computeRoutes) return legacy();
            return lib.Route.computeRoutes({ origin: o, destination: d, intermediates: mid.map(function (m) { return { location: m }; }), travelMode: 'DRIVING', fields: ['path', 'legs'] })
                .then(function (res) {
                    var r = res && res.routes && res.routes[0];
                    if (!r || !r.legs || !r.legs.length) throw new Error('no route');
                    return r.legs.map(function (l) { return (l.path || []).map(plainLL); });
                });
        }).catch(function () { return legacy(); }).catch(function () { return null; });
        ROUTES[key] = p;
        return p;
    }
    function gmLegs() {
        var segs = segments(), paths = segs.map(function (s) { return [llOf(s.fromId), llOf(s.toId)]; }), road = {}, runs = [], cur = null;
        segs.forEach(function (s, n) {
            if (s.mode === 'boat' || s.mode === 'flight') { cur = null; return; }
            if (!cur || cur.day !== s.day || cur.last !== n - 1) { cur = { day: s.day, list: [] }; runs.push(cur); }
            cur.list.push(n); cur.last = n;
        });
        return Promise.all(runs.map(function (run) {
            var ids = [segs[run.list[0]].fromId].concat(run.list.map(function (n) { return segs[n].toId; }));
            return routeRun(ids).then(function (legs) {
                if (legs && legs.length === run.list.length) run.list.forEach(function (n, k) { if (legs[k] && legs[k].length > 1) { paths[n] = legs[k]; road[n] = true; } });
            });
        })).then(function () { return segs.map(function (s, n) { return { s: s, path: paths[n], road: !!road[n] }; }); });
    }
    function overlayClass() {
        if (GM.Ov) return GM.Ov;
        function Ov(pos, html, dx, dy) { this.pos = pos; this.dx = dx || 0; this.dy = dy || 0; this.div = document.createElement('div'); this.div.style.position = 'absolute'; this.div.innerHTML = html; this.el = this.div.firstElementChild; }
        Ov.prototype = new google.maps.OverlayView();
        Ov.prototype.onAdd = function () { this.getPanes().overlayMouseTarget.appendChild(this.div); };
        Ov.prototype.draw = function () {
            var pr = this.getProjection(); if (!pr) return;
            var p = pr.fromLatLngToDivPixel(new google.maps.LatLng(this.pos.lat, this.pos.lng)); if (!p) return;
            this.div.style.left = (p.x + this.dx) + 'px'; this.div.style.top = (p.y + this.dy) + 'px';
        };
        Ov.prototype.onRemove = function () { if (this.div.parentNode) this.div.parentNode.removeChild(this.div); };
        Ov.prototype.move = function (pos) { this.pos = pos; this.draw(); };
        GM.Ov = Ov;
        return Ov;
    }
    function gmClear() { GM.items.forEach(function (x) { x.setMap(null); }); GM.items = []; GM.drawn = []; GM.focus = null; }
    function gmPlay() {
        var token = ++playToken, wait = $('[data-p-wait]');
        replayBtn(true); setOpen(GDAY);
        $$('[data-pday]').forEach(function (b) { b.classList.remove('is-on'); });
        setNote('Your route on Google Maps, along real roads, day by day. Tap a day to focus on it. Times in your plan are our estimates.');
        if (!GM.map) wait.hidden = false;
        loadGmaps().then(gmLegs).then(function (legs) {
            if (token !== playToken || GM.state === 'failed') return;
            wait.hidden = true;
            var drives = legs.filter(function (l) { return l.s.mode !== 'boat' && l.s.mode !== 'flight' && l.s.min > 10; }), roads = drives.filter(function (l) { return l.road; }).length;
            if (drives.length && roads < drives.length) setNote((roads ? 'Your route on Google Maps, day by day. Google had no road route for some legs, so those are straight lines.' : 'Your stops on Google Maps, day by day. Lines join the stops in order; they are not the exact roads.') + ' Tap a day to focus on it.');
            gmDraw(legs, token);
        }).catch(function () { gmFail(); });
    }
    var HOME_SVG = '<svg viewBox="0 0 24 24"><path d="M4 11l8-7 8 7M6 10v9h12v-9"/></svg>';
    function cumul(path) {
        var c = [0];
        for (var j = 1; j < path.length; j++) c.push(c[j - 1] + km([path[j - 1].lat, path[j - 1].lng], [path[j].lat, path[j].lng]));
        return c;
    }
    function gmDraw(legs, token) {
        var maps = google.maps, canvas = $('[data-p-canvas]'), Ov = overlayClass();
        if (!GM.map || GM.map.getDiv() !== canvas) {
            GM.map = new maps.Map(canvas, { mapTypeControl: false, streetViewControl: false, fullscreenControl: true, clickableIcons: false, gestureHandling: 'cooperative',
                styles: [{ featureType: 'poi.business', stylers: [{ visibility: 'off' }] }] });
        }
        gmClear();
        var map = GM.map, bounds = new maps.LatLngBounds(), animate = !reduce;
        bounds.extend(llOf('S'));
        legs.forEach(function (l) { l.path.forEach(function (p) { bounds.extend(p); }); });
        map.fitBounds(bounds, 48);
        var home = new Ov(llOf('S'), '<div class="gm-home" title="' + esc(R.start.n) + '">' + HOME_SVG + '</div>'); home.setMap(map); GM.items.push(home);
        // stops in the same spot get a small fan so every pin shows
        var same = {};
        legs.forEach(function (l) { if (l.s.key) { var k = llArr(l.s.key).join(','); (same[k] = same[k] || []).push(l.s.key); } });
        var pinned = {};
        GM.drawn = legs.map(function (l) {
            var col = COLORS[l.s.day % COLORS.length], sea = l.s.mode === 'boat' || l.s.mode === 'flight';
            var base = new maps.Polyline({ map: map, path: l.path, clickable: false, geodesic: sea, strokeColor: sea ? '#0ea5e9' : '#0b1b2b', strokeOpacity: sea ? 0 : .18, strokeWeight: 8,
                icons: sea ? [{ icon: { path: 'M 0,-1 0,1', strokeOpacity: .9, strokeColor: '#0ea5e9', scale: 3 }, offset: '0', repeat: '14px' }] : [] });
            var line = new maps.Polyline({ map: map, path: animate ? [] : l.path, clickable: false, geodesic: sea, strokeColor: col, strokeOpacity: l.s.home ? .5 : .95, strokeWeight: 5, zIndex: 3 });
            GM.items.push(base, line);
            var o = { s: l.s, path: l.path, line: line, base: base, cum: cumul(l.path), k: 0, head: false };
            if (l.s.key && !pinned[l.s.key]) {
                pinned[l.s.key] = true;
                var grp = same[llArr(l.s.key).join(',')], gi = grp.indexOf(l.s.key), dx = 0, dy = 0;
                if (grp.length > 1) { var a = -Math.PI / 2 + gi * 2 * Math.PI / grp.length; dx = Math.cos(a) * 24; dy = Math.sin(a) * 24; }
                var nm = (D.byKey[l.s.key] || {}).title || '';
                o.pin = new Ov(llOf(l.s.key), '<div class="gm-pin' + (dx < -1 ? ' gm-pin--l' : '') + (animate ? '' : ' is-on') + '"><span class="gm-pin__dot" style="background:' + col + '"><b>' + l.s.idx + '</b></span><span class="gm-pin__label">' + esc(nm.length > 30 ? nm.slice(0, 29) + '…' : nm) + '</span></div>', dx, dy);
                o.pin.setMap(map); GM.items.push(o.pin);
            }
            return o;
        });
        if (!animate) return;
        var vsvg = document.createElementNS(NS, 'svg'); vsvg.setAttribute('viewBox', '-26 -26 52 52');
        var veh = new Ov(llOf('S'), '<div class="gm-veh"></div>'); veh.el.appendChild(vsvg); veh.setMap(map); GM.items.push(veh);
        var i = 0, vg = null, vehKind = '';
        function headAt(o, dist) {
            var c = o.cum, lo = 0, hi = c.length - 1;
            while (lo < hi - 1) { var mid = (lo + hi) >> 1; if (c[mid] <= dist) lo = mid; else hi = mid; }
            var a = o.path[lo], b = o.path[Math.min(hi, o.path.length - 1)], span = (c[hi] - c[lo]) || 1, f = Math.max(0, Math.min(1, (dist - c[lo]) / span));
            return { j: lo, p: { lat: a.lat + (b.lat - a.lat) * f, lng: a.lng + (b.lng - a.lng) * f }, ang: Math.atan2(-(b.lat - a.lat), (b.lng - a.lng) * Math.cos(a.lat * Math.PI / 180)) * 180 / Math.PI };
        }
        function grow(o, h) {
            var mv = o.line.getPath();
            if (o.head) mv.pop();
            while (o.k <= h.j) { mv.push(new maps.LatLng(o.path[o.k].lat, o.path[o.k].lng)); o.k++; }
            mv.push(new maps.LatLng(h.p.lat, h.p.lng)); o.head = true;
        }
        function arrive(o) {
            if (o.pin) o.pin.el.classList.add('is-on');
            $$('[data-seg-row]').forEach(function (r) { r.classList.remove('is-now'); });
            var row = o.s.key ? root.querySelector('[data-seg-row="' + o.s.day + '-' + o.s.key + '"]') : null;
            if (row) { row.classList.add('is-now'); focusRow(row); }
        }
        function next() {
            if (token !== playToken) return;
            if (i >= GM.drawn.length) { vsvg.style.opacity = 0; return; }
            var o = GM.drawn[i], kind = (o.s.mode === 'boat' || o.s.mode === 'flight') ? 'boat' : MODE_VEH[S.transport];
            if (kind !== vehKind) { while (vsvg.firstChild) vsvg.removeChild(vsvg.firstChild); vg = vehicle(kind, vsvg); vehKind = kind; }
            var total = o.cum[o.cum.length - 1];
            var endOfDay = !GM.drawn[i + 1] || GM.drawn[i + 1].s.day !== o.s.day;
            if (!total) { o.line.setPath(o.path); arrive(o); i++; setTimeout(next, 260); return; }
            var dur = Math.max(900, Math.min(2600, o.s.min * 16)), t0 = null;
            function frame(ts) {
                if (token !== playToken) return;
                if (!t0) t0 = ts;
                var t = Math.min(1, (ts - t0) / dur), h = headAt(o, ease(t) * total), flip = Math.abs(h.ang) > 90;
                grow(o, h); veh.move(h.p);
                vg.setAttribute('transform', 'rotate(' + h.ang.toFixed(1) + ')' + (flip ? ' scale(1.2,-1.2)' : ' scale(1.2)'));
                if (t < 1) { requestAnimationFrame(frame); return; }
                o.line.setPath(o.path); arrive(o); i++;
                setTimeout(next, o.s.key ? (endOfDay ? 650 : 380) : 160);
            }
            requestAnimationFrame(frame);
        }
        setTimeout(next, 700);
    }
    // a day chip on the animated Google map: focus that day, tap again to see the whole trip
    function gmFocus(di) {
        if (!GM.map || !GM.drawn.length) { GDAY = di; setOpen(di); return; }
        GM.focus = GM.focus === di ? null : di;
        $$('[data-pday]').forEach(function (b) { b.classList.toggle('is-on', +b.dataset.pday === GM.focus); });
        var bounds = new google.maps.LatLngBounds(), any = false;
        GM.drawn.forEach(function (o) {
            var on = GM.focus === null || o.s.day === GM.focus;
            o.line.setOptions({ strokeOpacity: on ? (o.s.home ? .5 : .95) : .15 });
            if (o.pin) o.pin.el.classList.toggle('is-dim', !on);
            if (on) { o.path.forEach(function (p) { bounds.extend(p); }); any = true; }
        });
        if (GM.focus === null) bounds.extend(llOf('S'));
        if (any) GM.map.fitBounds(bounds, 48);
        GDAY = GM.focus === null ? GDAY : GM.focus;
        setOpen(GDAY);
    }

    // ------------------------------------------------------------ create
    $$('[data-title]').forEach(function (t) { t.addEventListener('input', function () { S.titleTouched = true; $$('[data-title]').forEach(function (o) { if (o !== t) o.value = t.value; }); }); });
    function create() {
        if (!R || S.busy) return;
        S.busy = true; chrome();
        var overlay = $('[data-build]'), stepEl = $('[data-build-step]');
        var lines = ['Saving your stops in order', 'Adding the travel times', 'Marking where you sleep', 'Putting your days together'], li = 0;
        overlay.hidden = false;
        var spin = setInterval(function () { li = (li + 1) % lines.length; stepEl.style.opacity = 0; setTimeout(function () { stepEl.textContent = lines[li]; stepEl.style.opacity = 1; }, 200); }, 900);
        var started = Date.now(), title = ($('[data-step="5"] [data-title]').value || '').trim() || defaultTitle();
        var body = { prov: S.prov, base: R.start.k, days: S.days, pace: S.pace, transport: S.transport, interests: S.interests, title: title,
                     route: R.days.map(function (d) { return { stops: d.stops, night: d.night, moved: !!d.moved }; }),
                     visits: routeVisits(), stays: chosenStays(), foods: S.foods, start_date: (!S.flexible && S.date) ? S.date : null, travelers: S.who || null };
        if (month()) body.month = month();
        fetch(root.dataset.store, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
            .then(function (r) { return r.json().then(function (d) { if (!r.ok) throw d; return d; }); })
            .then(function (d) { setTimeout(function () { location.href = d.redirect; }, Math.max(0, (reduce ? 300 : 1900) - (Date.now() - started))); })
            .catch(function (err) {
                clearInterval(spin); overlay.hidden = true; S.busy = false; chrome();
                hint('<span style="color:#fca5a5;font-weight:700">' + esc((err && err.message) || 'Could not create the trip. Please try again.') + '</span>');
            });
    }

    chrome();
})();
</script>
