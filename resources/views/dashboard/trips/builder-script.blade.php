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
    // the hours a day holds by pace, until the traveler sets their own
    var PACE_HOURS = { relaxed: 7, balanced: 9, packed: 11 };
    var ICON = {
        car: '<svg viewBox="0 0 24 24"><path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/></svg>',
        boat: '<svg viewBox="0 0 24 24"><path d="M3 17l2 3h14l2-3z"/><path d="M12 3v11M12 4l6 9h-6"/></svg>',
        pin: '<svg viewBox="0 0 24 24"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>',
        clock: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        moon: '<svg viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>',
        plus: '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>'
    };
    var S = { step: 0, prov: null, days: 3, date: '', flexible: true, who: '', pace: 'balanced', transport: 'car', interests: [], titleTouched: false, busy: false, veh: 'car', foods: [], foodsInit: false, visit: {},
              // where the traveler sets off from; whether the trip there and home count in the first and last day
              origin: null, arrive: { count: true }, home: { count: true },
              // the most hours a day should hold (a warning past it, never a block)
              hours: 9, hoursTouched: false,
              // commute steps picked per leg ("from>to" ids), the leg whose steps are open, dishes the traveler said no to
              cm: {}, cmOpen: null, noFood: {}, noTip: {},
              // the kind of trip (step 1): kind, its trail or hero, its province, and the theme once complete
              kind: '', kSlug: '', kProv: '', theme: null, autoInt: null, provByKind: false, daysTouched: false };
    var D = { key: '', items: [], byKey: {}, bases: [], others: [], budget: 540, maxReturn: 150, k: { road: 1.35, kmh: 40, extra: 10, near: 10, boat: 28, boatExtra: 60, fly: 350 },
              hubs: null, oHubs: null, towns: null, airports: [] };
    var R = null; // the route being built

    // the steps by name (a trail, hero or markers trip skips the destination and interests steps)
    var ST = { kind: 0, origin: 1, dest: 2, days: 3, ints: 4, route: 5, preview: 6 };
    var STEP_LABELS = ['Trip type', 'Starting point', 'Destination', 'Days and pace', 'Interests', 'Your route', 'Preview'];
    // the kinds of trip (App\Services\TripThemes): trails and heroes with the provinces of their stops, the
    // provinces with markers, and the food, beach and nature stops per province
    var TH = (function () { try { return JSON.parse((document.getElementById('twThemes') || {}).textContent || '{}'); } catch (e) { return {}; } })();
    var KIND_INT = { trail: 'heritage', hero: 'heritage', markers: 'heritage', food: 'food', beaches: 'beaches', nature: 'nature' };
    var KIND_NAME = { trail: 'History trail', hero: 'Hero trip', markers: 'Historical markers', food: 'Food trip', beaches: 'Beaches and islands', nature: 'Nature and adventure', custom: 'Custom trip' };
    var FIXED = { trail: true, hero: true, markers: true };
    var UNIT = { food: ['food stop', 'food stops'], beaches: ['beach or island', 'beaches and islands'], nature: ['nature spot', 'nature spots'], markers: ['marker', 'markers'] };
    var trailBy = {}, heroBy = {};
    (TH.trails || []).forEach(function (t) { trailBy[t.slug] = t; });
    (TH.heroes || []).forEach(function (h) { heroBy[h.slug] = h; });

    function $(s, el) { return (el || root).querySelector(s); }
    function $$(s, el) { return [].slice.call((el || root).querySelectorAll(s)); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
    function hint(t) { var h = $('[data-hint]'); if (h) h.innerHTML = t; }
    function month() { return (!S.flexible && S.date) ? +S.date.slice(5, 7) : null; }
    // the town a town guide's link filled in (?prov=Laguna&town=Santa Cruz), while its province is the one picked
    function linkTown() { return S.town && S.prov === S.townProv ? S.town : ''; }
    function isLinkTown(name) { var t = function (s) { return fold(s).replace(/ (city|town)$/, ''); }; return !!linkTown() && t(name) === t(linkTown()); }
    function defaultTitle() {
        var th = S.theme, p = S.prov;
        if (th && th.kind === 'trail') return p + ': ' + th.t;
        if (th && th.kind === 'hero') return 'In the footsteps of ' + th.short + ' in ' + p;
        if (th && th.kind === 'markers') return 'Historical markers of ' + p;
        if (th && th.kind === 'food') return 'Food trip in ' + p;
        if (th && th.kind === 'beaches') return 'Beaches and islands of ' + p;
        if (th && th.kind === 'nature') return 'Nature trip in ' + p;
        return plural(S.days, 'day', 'days') + ' in ' + (linkTown() || p);
    }

    // ------------------------------------------------------------ travel time (same estimate as the server)
    function km(a, b) {
        var p = Math.PI / 180, h = Math.pow(Math.sin((b[0] - a[0]) * p / 2), 2) + Math.cos(a[0] * p) * Math.cos(b[0] * p) * Math.pow(Math.sin((b[1] - a[1]) * p / 2), 2);
        return 2 * 6371 * Math.asin(Math.min(1, Math.sqrt(h)));
    }
    function r5(m) { return Math.max(5, Math.round(m / 5) * 5); }
    // a leg between two known points ("from>to" ids): the steps the traveler picked count instead of the
    // estimate (commute legs, and the trip there and home for every way of getting around)
    var legMemo = {};
    function leg(a, b) {
        if (a && b && a.id && b.id && a.ll && b.ll && a.id !== b.id) {
            var pair = a.id + '>' + b.id, own = S.cm[pair], ends = a.id === 'O' || b.id === 'O';
            // by car or motorbike only the trip there and home are worked out ride by ride
            if (!ends && S.transport !== 'commute') return legRaw(a, b);
            if (own && own.steps && own.steps.length) return [Math.max(5, stepsMin(own.steps)), stepsKind(own.steps)];
            if (!legMemo[pair]) { var o = legOptions(a, b, a.n, b.n, cmKind(pair))[0]; legMemo[pair] = o ? [o.total, stepsKind(o.steps)] : legRaw(a, b); }
            return legMemo[pair];
        }
        return legRaw(a, b);
    }
    function cmKind(pair) { return /^O>/.test(pair) ? 'arrive' : (/>O$/.test(pair) ? 'home' : 'leg'); }
    function legRaw(a, b) {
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

    // ------------------------------------------------------------ commute steps
    // How each ride is timed: road speed, the usual wait (a van leaves when it is full, a ferry wants you at the
    // port an hour early, a flight about two hours with the airport). Estimates, shown as "about".
    var CM = {
        walk: { l: 'Walk', kmh: 4.5, wait: 0, road: 1.2 }, tricycle: { l: 'Tricycle', kmh: 20, wait: 5 }, habal: { l: 'Habal-habal (motorbike taxi)', kmh: 25, wait: 5 },
        jeepney: { l: 'Jeepney', kmh: 24, wait: 10 }, van: { l: 'Van (UV Express)', kmh: 45, wait: 25 }, bus: { l: 'Bus', kmh: 38, wait: 20 },
        taxi: { l: 'Taxi or Grab', kmh: 25, wait: 10 }, train: { l: 'Train (LRT, MRT or PNR)', kmh: 30, wait: 10 }, ferry: { l: 'Ferry or fast craft', kmh: 28, wait: 60, road: 1 },
        bangka: { l: 'Bangka (outrigger boat)', kmh: 18, wait: 20, road: 1 }, flight: { l: 'Flight', kmh: 450, wait: 120, road: 1 }, car: { l: 'Drive', kmh: 40, wait: 10 },
        moto: { l: 'Motorbike', kmh: 35, wait: 5 }, other: { l: 'Other', kmh: 25, wait: 5 }
    };
    var CM_ORDER = ['walk', 'tricycle', 'habal', 'jeepney', 'van', 'bus', 'taxi', 'train', 'ferry', 'bangka', 'flight', 'car', 'moto', 'other'];
    var CM_ICON = {
        walk: '<circle cx="13" cy="4" r="2"/><path d="M10 21l2-6 3 3v3M8 12l3-4 4 3 3 1M11 8l-2 7"/>',
        tricycle: '<circle cx="5.5" cy="17" r="2.5"/><circle cx="18.5" cy="17" r="2.5"/><path d="M8 17h8M3 13h9V7H7l-4 6zM12 13l3-5h4l2 9"/>',
        habal: '<circle cx="5.5" cy="17" r="3"/><circle cx="18.5" cy="17" r="3"/><path d="M5.5 17l4-7h5l4 7M12 10l-1.5-4H8"/>',
        jeepney: '<path d="M3 15V9l2-3h12l4 4v5z"/><path d="M3 11h18M8 6v5M13 6v5"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
        van: '<path d="M2 16V8a2 2 0 0 1 2-2h11l5 5v5z"/><path d="M2 11h18"/><circle cx="6.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/>',
        bus: '<rect x="4" y="3" width="16" height="14" rx="2"/><path d="M4 10h16M8 20v-3M16 20v-3"/>',
        taxi: '<path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/><path d="M10 8h4l.5 3h-5z"/>',
        train: '<rect x="5" y="3" width="14" height="14" rx="3"/><path d="M5 11h14M9 21l1.5-4M15 21l-1.5-4"/>',
        ferry: '<path d="M3 17l2 3h14l2-3z"/><path d="M6 17V11h12v6M9 11V7h6v4"/>', bangka: '<path d="M2 15c4 3 16 3 20 0M5 15V9h14v6M12 9V4"/>',
        flight: '<path d="M10 14l-7-2 1-2 8 .5L16 5a1.5 1.5 0 0 1 3 3l-5.5 4 .5 8-2 1-2-7z"/>',
        car: '<path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/>', moto: '<circle cx="5.5" cy="17" r="3"/><circle cx="18.5" cy="17" r="3"/><path d="M5.5 17l4-7h5l4 7"/>',
        other: '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>'
    };
    function cmIcon(m) { return '<svg class="tw-cm__ic" viewBox="0 0 24 24" aria-hidden="true">' + (CM_ICON[m] || CM_ICON.other) + '</svg>'; }
    // long rides run mostly on highways
    var CM_FAST = { car: 60, bus: 50, van: 55, moto: 45, taxi: 50 };
    function stepMin(m, dist) {
        var c = CM[m] || CM.other, kmh = c.kmh, road = c.road || 1.35;
        if (dist > 80 && CM_FAST[m]) { kmh = CM_FAST[m]; road = 1.25; }
        return r5(c.wait + dist * road / kmh * 60);
    }
    function stepsMin(list) { return list.reduce(function (t, x) { return t + (+x.min || 0); }, 0); }
    function stepsKind(list) {
        if (list.some(function (x) { return x.m === 'flight'; })) return 'flight';
        if (list.some(function (x) { return x.m === 'ferry' || x.m === 'bangka'; })) return 'boat';
        return list.length && list.every(function (x) { return x.m === 'walk'; }) ? 'near' : 'drive';
    }
    function st(m, dist, t) { dist = Math.max(.5, dist); return { m: m, km: Math.round(dist * 10) / 10, min: stepMin(m, dist), t: t }; }
    // hubs from the server: terminals by town key, ports and airports with their island
    function hubsFrom(h) {
        return {
            terms: h.terms || {},
            ports: (h.ports || []).map(function (p) { return { n: hubName(p[0], p[4]), ll: [p[1], p[2]], i: p[3], town: p[4] }; })
        };
    }
    function airportsFrom(list) { return (list || []).map(function (a) { return { n: a[0], s: a[1], ll: [a[2], a[3]], i: a[4] }; }); }
    function nearest(list, ll, isl, max) {
        var best = null, bd = max;
        (list || []).forEach(function (h) { if (isl && h.i !== isl) return; var d = km(ll, h.ll); if (d < bd) { bd = d; best = h; } });
        return best ? { h: best, km: bd } : null;
    }
    function allPorts() { return (D.hubs ? D.hubs.ports : []).concat(D.oHubs ? D.oHubs.ports : []); }
    // a terminal in the point's town (a bus or van one for that kind of ride)
    function termOf(pt, kind) {
        var H = pt.p === S.prov ? D.hubs : (S.origin && pt.p === S.origin.p ? D.oHubs : null);
        var tk = pt.k ? String(pt.k).slice(String(pt.k).indexOf('|') + 1) : '';
        var list = (H && tk && H.terms[tk]) || [];
        var hit = list.filter(function (t) { return t[3] === kind; })[0] || (kind === 'bus' ? list.filter(function (t) { return t[3] !== 'jeep'; })[0] : null);
        return hit ? { n: hubName(hit[0], pt.n), ll: [hit[1], hit[2]] } : null;
    }
    // "Bus station" or "Port" alone says little: name the town
    function hubName(n, town) {
        n = String(n || '').trim();
        if (!n || /^(the )?(bus|van|jeep(ney)?|uv express|integrated)?\s*(station|terminal|stop|port|pier|wharf|seaport|ferry terminal|passenger terminal)$/i.test(n)) return 'the ' + (n ? n.toLowerCase().replace(/^the /, '') : 'terminal') + (town ? ' in ' + town : '');
        return n;
    }
    /**
     * The usual ways to make one leg, best first: each a list of steps (ride, distance, minutes, what to do).
     * kind: 'leg' between two stops, 'arrive' for the trip there, 'home' for the trip back.
     */
    function legOptions(a, b, an, bn, kind) {
        var d = km(a.ll, b.ll), same = (a.i || 'luzon') === (b.i || 'luzon'), T = S.transport, opts = [];
        var drive = T === 'car' || T === 'moto', dm = T === 'moto' ? 'moto' : 'car', far = kind !== 'leg';
        var aTown = a.n || an, bTown = b.n || bn;
        if (b.t) bn = b.t; // a stop: "Tricycle to Blood Compact Shrine", not to its town
        var air = function () {
            if (d < 250) return null;
            var A = nearest(D.airports, a.ll, a.i, 170), B = nearest(D.airports, b.ll, b.i, 170);
            if (!A || !B || A.h === B.h || km(A.h.ll, B.h.ll) < 200) return null;
            var first = A.km < 12 ? st('taxi', A.km, 'Tricycle or taxi to ' + A.h.n) : st(drive ? 'car' : 'bus', A.km, (drive ? 'Drive to ' : 'Bus or van to ') + A.h.n);
            var fly = st('flight', km(A.h.ll, B.h.ll), 'Flight from ' + A.h.s + ' to ' + B.h.s);
            var last = B.km < 8 ? st('tricycle', B.km, 'Tricycle from the airport to ' + bn) : st(drive ? 'car' : 'van', B.km, (drive ? 'Rent a car or hire a van at the airport to ' : 'Van or bus from the airport to ') + bn);
            return { id: 'fly', label: 'Fly', steps: [first, fly, last], note: 'Not every pair of airports has a direct flight; some go through Manila or Cebu.' };
        };
        if (!same) {
            var fl = d >= 250 ? air() : null;
            var PA = nearest(allPorts(), a.ll, a.i, 120), PB = nearest(allPorts(), b.ll, b.i, 120);
            var sea = PA && PB ? km(PA.h.ll, PB.h.ll) : d;
            if (d < 700) {
                var s1;
                if (drive) s1 = [st(dm, PA ? PA.km : 5, 'Drive to ' + (PA ? PA.h.n : 'the port')), st('ferry', sea, 'RoRo ferry with your ' + (T === 'moto' ? 'motorbike' : 'car') + (PB ? ' to ' + PB.h.n : '')), st(dm, PB ? PB.km : 5, 'Drive to ' + bn)];
                else s1 = [
                    PA && PA.km < 6 ? st('tricycle', PA.km, 'Tricycle to ' + PA.h.n) : st('jeepney', PA ? PA.km : 4, 'Jeepney or van to ' + (PA ? PA.h.n : 'the port')),
                    st(sea < 25 ? 'bangka' : 'ferry', sea, (sea < 25 ? 'Bangka or ferry' : 'Ferry or fast craft') + (PA && PB ? ' from ' + PA.h.n + ' to ' + PB.h.n : ' across to ' + bTown)),
                    PB && PB.km < 6 ? st('tricycle', PB.km, 'Tricycle to ' + bn) : st('jeepney', PB ? PB.km : 4, 'Jeepney or van to ' + bn)
                ];
                opts.push({ id: 'sea', label: drive ? 'Drive and ferry' : 'By boat', steps: s1 });
            }
            if (fl) opts.push(fl);
            // across the water the quicker way comes first
            opts.forEach(function (o) { o.total = stepsMin(o.steps); });
            opts.sort(function (x, y) { return x.total - y.total; });
        } else if (drive) {
            opts.push({ id: 'drive', label: T === 'moto' ? 'Ride' : 'Drive', steps: [st(dm, d, (T === 'moto' ? 'Ride to ' : 'Drive to ') + bn)] });
            var f2 = far ? air() : null;
            if (f2) { if (d >= 450) opts.unshift(f2); else opts.push(f2); }
        } else if (d < 1.5) {
            opts.push({ id: 'trike', label: 'Tricycle', steps: [st('tricycle', Math.max(d, 2), 'Tricycle to ' + bn)] });
            opts.push({ id: 'walk', label: 'Walk', steps: [st('walk', Math.max(d, .8), 'Walk to ' + bn)] });
        } else if (d < 8) {
            opts.push({ id: 'trike', label: 'Tricycle', steps: [st('tricycle', d, 'Tricycle to ' + bn)] });
            opts.push({ id: 'jeep', label: 'Jeepney', steps: [st('jeepney', d, 'Jeepney toward ' + bTown), st('walk', .4, 'Walk to ' + bn)] });
            opts.push({ id: 'habal', label: 'Habal-habal', steps: [st('habal', d, 'Habal-habal (motorbike taxi) to ' + bn)] });
        } else if (d < 45) {
            var tj = termOf(a, 'jeep'), tv = termOf(a, 'van');
            opts.push({ id: 'jeep', label: 'Jeepney', steps: [st('tricycle', tj ? km(a.ll, tj.ll) : 1.5, 'Tricycle to ' + (tj ? tj.n : 'the jeepney stop in ' + aTown)), st('jeepney', d, 'Jeepney to ' + bTown), st('tricycle', 2, 'Tricycle to ' + bn)] });
            opts.push({ id: 'van', label: 'Van', steps: [st('tricycle', tv ? km(a.ll, tv.ll) : 1.5, 'Tricycle to ' + (tv ? tv.n : 'the van terminal in ' + aTown)), st('van', d, 'Van (UV Express) to ' + bTown), st('tricycle', 2, 'Tricycle to ' + bn)] });
            if (d < 20) opts.push({ id: 'trike', label: 'Tricycle all the way', steps: [st('tricycle', d, 'Tricycle to ' + bn)] });
            else opts.push({ id: 'habal', label: 'Habal-habal', steps: [st('habal', d, 'Habal-habal (motorbike taxi) to ' + bn)] });
        } else {
            var ta = termOf(a, 'bus'), tb = termOf(b, 'bus'), va = termOf(a, 'van');
            opts.push({ id: 'bus', label: 'Bus', steps: [
                st('tricycle', ta ? km(a.ll, ta.ll) : 2, 'Tricycle to ' + (ta ? ta.n : 'the bus terminal in ' + aTown)),
                st('bus', tb && ta ? km(ta.ll, tb.ll) : d, 'Bus to ' + (tb ? tb.n : bTown)),
                st('tricycle', tb ? km(tb.ll, b.ll) : 2, 'Tricycle to ' + bn)] });
            opts.push({ id: 'van', label: 'Van', steps: [
                st('tricycle', va ? km(a.ll, va.ll) : 2, 'Tricycle to ' + (va ? va.n : 'the van terminal in ' + aTown)),
                st('van', d, 'Van (UV Express) to ' + bTown), st('tricycle', 2, 'Tricycle to ' + bn)] });
            var f3 = far ? air() : null;
            if (f3) { if (d >= 500) opts.unshift(f3); else opts.push(f3); }
        }
        opts.forEach(function (o, i) { o.total = stepsMin(o.steps); o.rec = i === 0; });
        return opts;
    }

    // ------------------------------------------------------------ steps
    function fixedProv() { return !!(S.theme && FIXED[S.theme.kind]); }
    function flow() { return [0, 1, 2, 3, 4, 5, 6].filter(function (n) { return !(fixedProv() && (n === ST.dest || n === ST.ints)); }); }
    function nextOf(n) { var f = flow(), i = f.indexOf(n); return i !== -1 && i + 1 < f.length ? f[i + 1] : n; }
    function prevOf(n) { var f = flow(), i = f.indexOf(n); return i > 0 ? f[i - 1] : (i === -1 ? f.filter(function (x) { return x < n; }).pop() : n); }
    function go(n) {
        if (n === S.step) return;
        var cur = $('[data-step="' + S.step + '"]'), next = $('[data-step="' + n + '"]');
        cur.classList.add('is-leaving');
        setTimeout(function () {
            cur.hidden = true; cur.classList.remove('is-leaving', 'is-active');
            next.hidden = false; next.classList.add('is-active');
            var top = root.getBoundingClientRect().top + window.scrollY - 90;
            if (window.scrollY > top) window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
            if (n === ST.preview) preview();
        }, reduce ? 0 : 200);
        var from = S.step;
        S.step = n; S.movedAt = Date.now();
        // the funnel counts the steps after the kind of trip as before: Destination 1 ... Preview 5
        if (window.rgTrack && n > from) {
            // the tap itself was counted in pickKind(); this adds its trail, hero or province, or a kind a link picked
            if (from === ST.kind && S.kind && (S.kSlug || S.kProv || S.kindSent !== S.kind)) window.rgTrack('planner_kind', S.kind + (S.kSlug ? ' ' + S.kSlug : '') + (S.kProv ? ' (' + S.kProv + ')' : ''), 0);
            if (n > ST.kind) window.rgTrack('planner_step', STEP_LABELS[n] || ('Step ' + (n + 1)), n - 1);
            if (n === ST.days && S.prov) window.rgTrack('planner_destination', S.prov);
        }
        if (n === ST.ints && S.who === 'Family with kids' && !S.interests.length) toggleInterest('family', true);
        if (n === ST.route && from < ST.route) enterRoute();
        chrome();
    }
    // Next always answers a tap: while a choice is missing it only looks inactive, and a tap shows what to pick
    function setNext(on) { var b = $('[data-next]'); b.disabled = false; b.setAttribute('aria-disabled', on ? 'false' : 'true'); }
    function nudge() {
        var el = null, h = $('[data-hint]');
        if (S.step === ST.kind) el = !S.kind ? $('.tw-kinds') : $('[data-k-panel="' + (S.kind === 'markers' || S.kSlug ? 'where' : S.kind) + '"]');
        if (S.step === ST.dest) el = $('.tw-dests');
        if (S.step === ST.route) { el = R && R.start ? $('[data-r-list]') : $('[data-r-starts]'); if (R && R.start) hint('Add at least one stop first.'); }
        scrollToPanel(el);
        [el, h].forEach(function (x) { if (!x) return; x.classList.remove('tw-nudge'); void x.offsetWidth; x.classList.add('tw-nudge'); });
    }
    function chrome() {
        // the steps this trip uses, numbered in order (a trail trip has no destination or interests step)
        var f = flow(), pos = f.indexOf(S.step);
        $$('[data-step-dot]').forEach(function (li) {
            var k = +li.dataset.stepDot, at = f.indexOf(k), n = li.querySelector('.tw-progress__n');
            li.hidden = at === -1;
            li.classList.toggle('is-on', k === S.step); li.classList.toggle('is-done', at !== -1 && at < pos);
            if (n && at !== -1) n.textContent = at + 1;
        });
        $$('[data-step-of]').forEach(function (e) { var k = +e.closest('[data-step]').dataset.step, at = f.indexOf(k); e.textContent = 'Step ' + (at === -1 ? k + 1 : at + 1) + ' of ' + f.length; });
        $('[data-progress]').style.width = Math.round(6 + 94 * Math.max(0, pos) / (f.length - 1)) + '%';
        $('[data-back]').hidden = S.step === ST.kind;
        var next = $('[data-next]'), lbl = $('[data-next-label]');
        next.classList.remove('is-ready');
        if (S.step === ST.kind) { setNext(kindReady()); lbl.textContent = 'Next'; next.classList.toggle('is-ready', kindReady()); hint(kindHint()); }
        if (S.step === ST.origin) { setNext(true); lbl.textContent = S.origin ? 'Next' : 'Skip'; hint(S.origin ? 'Setting off from <b>' + esc(S.origin.n) + '</b>. Next: ' + (fixedProv() ? 'how long you are staying.' : 'where you are headed.') : 'Choose where you set off from, or skip it.'); }
        if (S.step === ST.dest) { setNext(!!S.prov); lbl.textContent = 'Next'; hint(S.prov ? esc((linkTown() ? linkTown() + ', ' : '') + S.prov) + ' it is. Next: how long you are staying.' : 'Choose a destination to start.'); }
        if (S.step === ST.days) { setNext(true); lbl.textContent = 'Next'; hint(plural(S.days, 'day', 'days') + ' at a ' + S.pace + ' pace, up to ' + plural(S.hours, 'hour', 'hours') + ' a day, ' + MODE_LABEL[S.transport].toLowerCase() + (S.who ? ', ' + esc(S.who.toLowerCase()) : '') + '.'); }
        if (S.step === ST.ints) { setNext(true); lbl.textContent = 'Plan my route'; hint(S.interests.length ? S.interests.map(function (i) { return LABELS[i]; }).join(', ') : 'No preference: we will show the best of everything.'); }
        if (S.step === ST.days && fixedProv()) lbl.textContent = 'Plan my route';
        if (S.step === ST.route) {
            var stops = R ? R.days.reduce(function (n, d) { return n + d.stops.length; }, 0) : 0;
            setNext(stops > 0); lbl.textContent = 'See my route';
            next.classList.toggle('is-ready', stops > 0);
            if (!R || !R.start) hint('Choose where you start.');
            else hint('<b>Day ' + (R.d + 1) + ' of ' + S.days + '</b> · ' + plural(R.days[R.d].stops.length, 'stop', 'stops') + ' · ' + short(Math.max(0, D.budget - R.used)) + ' left on Day ' + (R.d + 1));
        }
        if (S.step === ST.preview) { setNext(true); next.disabled = S.busy; lbl.textContent = 'Create my trip'; next.classList.add('is-ready'); hint(root.hasAttribute('data-guest') ? 'Looks good? Create it. Next we ask for a free account, so your trip is saved.' : 'Looks good? Create it. You can still change anything afterwards.'); }
        $$('[data-dest-name]').forEach(function (e) { e.textContent = (linkTown() ? linkTown() + ', ' : '') + (S.prov || ''); });
        $$('[data-origin-name]').forEach(function (e) { e.textContent = S.origin ? ' · from ' + S.origin.n : ''; });
        $$('[data-kind-name]').forEach(function (e) { e.textContent = S.theme ? ' · ' + themeName() : ''; });
    }
    $('[data-next]').addEventListener('click', function () {
        // the second tap of a double tap must not jump over the step that just opened
        if (S.movedAt && Date.now() - S.movedAt < 400) return;
        if (this.getAttribute('aria-disabled') === 'true') { nudge(); return; }
        if (S.step === ST.origin) S.originTouched = true;
        if (S.step < ST.route) go(nextOf(S.step));
        else if (S.step === ST.route) finishRoute();
        else create();
    });
    $('[data-back]').addEventListener('click', function () { if (S.step > ST.kind) go(prevOf(S.step)); });
    $$('[data-step-dot]').forEach(function (li) { li.addEventListener('click', function () { var k = +li.dataset.stepDot, f = flow(); if (f.indexOf(k) !== -1 && f.indexOf(k) < f.indexOf(S.step)) go(k); }); });

    // ------------------------------------------------------------ 0. what kind of trip
    function kindReady() { return !!S.kind && (!FIXED[S.kind] || (!!S.kProv && (S.kind === 'markers' || !!S.kSlug))); }
    function themeName() {
        var th = S.theme; if (!th) return '';
        return th.kind === 'trail' ? th.t : (th.kind === 'hero' ? th.t : KIND_NAME[th.kind]);
    }
    // the provinces a trail, a hero or a markers trip can go to: [[province, stops], ...], most first
    function whereList() {
        if (S.kind === 'trail') return (trailBy[S.kSlug] || {}).provs || [];
        if (S.kind === 'hero') return (heroBy[S.kSlug] || {}).provs || [];
        if (S.kind === 'markers') return TH.markers || [];
        return [];
    }
    function whereCount() { var n = 0; whereList().forEach(function (w) { if (w[0] === S.kProv) n = w[1]; }); return n; }
    function kindUnit() { return S.kind === 'markers' ? UNIT.markers : (S.kind === 'hero' ? ['place', 'places'] : ['stop', 'stops']); }
    function kindHint() {
        if (!S.kind) return 'Choose the kind of trip you want.';
        if (S.kind === 'custom') return '<b>Custom trip</b>: you choose the place and what you like. Next: where you set off from.';
        if (!FIXED[S.kind]) return '<b>' + esc(KIND_NAME[S.kind]) + '</b>. Next: where you set off from' + (S.prov ? '.' : ', then where you are headed.');
        if (S.kind !== 'markers' && !S.kSlug) return S.kind === 'trail' ? 'Pick a trail.' : 'Pick a hero.';
        var name = S.kind === 'trail' ? trailBy[S.kSlug].t : (S.kind === 'hero' ? heroBy[S.kSlug].t : 'Historical markers');
        if (!S.kProv) return '<b>' + esc(name) + '</b>. Now pick ' + (S.kind === 'markers' ? 'a province.' : 'where you want to go.');
        var u = kindUnit();
        return '<b>' + esc(name) + '</b> in ' + esc(S.kProv) + ': ' + plural(whereCount(), u[0], u[1]) + '. Next: where you set off from.';
    }
    function themeFor() {
        if (!kindReady() || S.kind === 'custom') return null;
        var th = { kind: S.kind, prov: FIXED[S.kind] ? S.kProv : null }, t;
        if (S.kind === 'trail') { t = trailBy[S.kSlug]; th.slug = t.slug; th.t = t.t; th.u = t.u; }
        if (S.kind === 'hero') { t = heroBy[S.kSlug]; th.slug = t.slug; th.t = t.t; th.short = t.short; th.u = t.u; }
        if (S.kind === 'markers') (TH.markers || []).forEach(function (m) { if (m[0] === S.kProv) th.u = m[2] || ''; });
        return th;
    }
    // a few days for a few stops: two by default, more for a long trail (until the traveler sets the days)
    function suggestDays() {
        var n = whereCount();
        return S.kind === 'markers' ? Math.max(2, Math.min(3, Math.ceil(n / 8))) : Math.max(2, Math.min(5, Math.ceil(n / 3)));
    }
    function applyKind(advance) {
        S.theme = themeFor();
        // the kind's interest is on; one an earlier pick turned on goes off again
        var want = KIND_INT[S.kind] || null;
        if (S.autoInt && S.autoInt !== want) { toggleInterest(S.autoInt, false); S.autoInt = null; }
        if (want && S.interests.indexOf(want) === -1) { toggleInterest(want, true); S.autoInt = want; }
        if (fixedProv()) {
            S.prov = S.kProv; S.provByKind = true;
            $$('[data-dest]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.dest === S.prov ? 'true' : 'false'); });
            if (!S.daysTouched) setDays(suggestDays());
        } else if (S.provByKind) {
            // the province came with a trail: a food, beach, nature or custom trip picks its own
            S.prov = null; S.provByKind = false;
            $$('[data-dest]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
        }
        if (!S.titleTouched && S.prov) $$('[data-title]').forEach(function (t) { t.value = defaultTitle(); });
        destTheme();
        chrome();
        if (advance && kindReady()) setTimeout(function () { if (S.step === ST.kind && kindReady()) go(nextOf(ST.kind)); }, reduce ? 0 : 480);
    }
    function showPanels() {
        $$('[data-k-panel]').forEach(function (p) {
            var k = p.dataset.kPanel;
            p.hidden = k === 'where' ? !(FIXED[S.kind] && (S.kind === 'markers' || S.kSlug)) : k !== S.kind;
        });
        $$('[data-trail]').forEach(function (b) { b.setAttribute('aria-pressed', S.kind === 'trail' && b.dataset.trail === S.kSlug ? 'true' : 'false'); });
        $$('[data-hero]').forEach(function (b) { b.setAttribute('aria-pressed', S.kind === 'hero' && b.dataset.hero === S.kSlug ? 'true' : 'false'); });
        var box = $('[data-k-where]');
        if (!box) return;
        var list = whereList(), u = kindUnit();
        $('[data-k-where-h]').textContent = S.kind === 'markers' ? 'Which province?' : (S.kind === 'hero' ? 'Where do you want to go?' : 'Where do you want to follow it?');
        $('[data-k-where-sub]').textContent = S.kind === 'markers' ? 'The provinces with the most markers come first.'
            : (list.length > 1 ? 'Its ' + u[1] + ' are spread over ' + list.length + ' provinces. A trip covers one; the most ' + u[1] + ' come first.' : '');
        box.innerHTML = list.map(function (w) {
            var on = w[0] === S.kProv;
            return '<button type="button" class="tw-chip' + (on ? ' is-on' : '') + '" data-k-prov="' + esc(w[0]) + '" aria-pressed="' + on + '">' + esc(w[0]) + '<b>' + plural(w[1], u[0], u[1]) + '</b></button>';
        }).join('');
    }
    function scrollToPanel(el) {
        if (!el || el.hidden) return;
        var top = el.getBoundingClientRect().top + window.scrollY - 90;
        if (top > window.scrollY + window.innerHeight * .55 || top < window.scrollY) window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
    }
    function pickKind(k, user) {
        if (!KIND_NAME[k]) return;
        if (S.kind !== k) { S.kSlug = ''; S.kProv = ''; }
        S.kind = k;
        // "Picked a kind of trip" counts the tap, not only the move to the next step
        if (user && S.kindSent !== k) { S.kindSent = k; if (window.rgTrack) window.rgTrack('planner_kind', k, 0); }
        $$('[data-kind]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.kind === k ? 'true' : 'false'); });
        showPanels();
        applyKind(user && !FIXED[k]);
        if (user && FIXED[k]) scrollToPanel($('[data-k-panel="' + (k === 'markers' ? 'where' : k) + '"]'));
    }
    function pickSlug(slug, prov, user) {
        S.kSlug = slug;
        var list = whereList();
        S.kProv = prov && list.some(function (w) { return w[0] === prov; }) ? prov : (list.length === 1 ? list[0][0] : '');
        showPanels();
        applyKind(false);
        if (user && !S.kProv) scrollToPanel($('[data-k-panel="where"]'));
    }
    function pickProv(prov, user) {
        if (!whereList().some(function (w) { return w[0] === prov; })) return;
        S.kProv = prov;
        showPanels();
        applyKind(user);
    }
    $$('[data-kind]').forEach(function (b) { b.addEventListener('click', function () { pickKind(b.dataset.kind, true); }); });
    $$('[data-trail]').forEach(function (b) { b.addEventListener('click', function () { pickSlug(b.dataset.trail, null, true); }); });
    $$('[data-hero]').forEach(function (b) { b.addEventListener('click', function () { pickSlug(b.dataset.hero, null, true); }); });
    root.addEventListener('click', function (e) {
        var w = e.target.closest('[data-k-prov]'); if (w) { pickProv(w.dataset.kProv, true); return; }
        var er = e.target.closest('[data-k-era]');
        if (er) {
            $$('[data-k-era]').forEach(function (c) { c.classList.toggle('is-on', c === er); });
            $$('[data-trail]').forEach(function (t) { t.classList.toggle('is-hidden', !!er.dataset.kEra && t.dataset.eraOf !== er.dataset.kEra); });
        }
    });
    // a food, beach or nature trip: the destinations with the most of them first, with their number
    var destLede = $('[data-step="' + ST.dest + '"] .tw-lede'), destLedeText = destLede ? destLede.textContent : '';
    function destTheme() {
        var k = S.theme && UNIT[S.theme.kind] && !FIXED[S.theme.kind] ? S.theme.kind : null, counts = TH.counts || {};
        var box = $('.tw-dests'); if (!box) return;
        var cards = $$('[data-dest]', box);
        cards.forEach(function (c) {
            var n = k ? ((counts[c.dataset.dest] || {})[k] || 0) : 0, line = $('[data-dest-theme]', c);
            c.dataset.tn = n;
            if (line) { line.hidden = !n; line.textContent = n ? plural(n, UNIT[k][0], UNIT[k][1]) : ''; }
        });
        cards.sort(function (a, b) { return (k ? +b.dataset.tn - +a.dataset.tn : 0) || (+a.dataset.n - +b.dataset.n); });
        cards.forEach(function (c) { box.appendChild(c); });
        if (destLede) destLede.textContent = k ? 'Pick a province. The ones with the most ' + UNIT[k][1] + ' come first.' : destLedeText;
    }

    // ------------------------------------------------------------ 0. where the traveler sets off from
    // every town we know (key, name, province, lat, lng, island, city), loaded once
    function loadTowns() {
        if (D.townsP) return D.townsP;
        D.townsP = fetch(root.dataset.places, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) {
                D.towns = (d.towns || []).map(function (t) { return { k: t[0], n: t[1], p: t[2], ll: [t[3], t[4]], i: t[5], c: !!t[6], q: fold(t[1] + ' ' + t[2]) }; });
                D.townBy = {}; D.towns.forEach(function (t) { D.townBy[t.k] = t; });
                D.airports = airportsFrom(d.airports);
                $$('[data-o-pick]').forEach(function (b) { var t = D.townBy[b.dataset.oPick]; if (t) b.textContent = t.n; else b.hidden = true; });
                // Manila is filled in as the starting point until the traveler picks another town or skips it
                if (!S.origin && !S.originTouched && S.step <= ST.origin && D.townBy['Metro Manila|manila']) setOrigin(D.townBy['Metro Manila|manila']);
                return D.towns;
            })
            .catch(function () { D.townsP = null; oStatus('We could not load the towns just now. You can skip this step.'); return []; });
        return D.townsP;
    }
    function fold(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
    function oStatus(t) { var e = $('[data-o-status]'); e.hidden = !t; e.textContent = t || ''; }
    function oSearch() {
        var q = fold($('[data-o-q]').value), box = $('[data-o-list]');
        if (q.length < 2 || !D.towns) { box.innerHTML = ''; $('[data-o-popular-box]').hidden = false; return; }
        var words = q.split(' '), hits = [];
        D.towns.forEach(function (t) {
            if (!words.every(function (w) { return t.q.indexOf(w) !== -1; })) return;
            var n = fold(t.n), score = (n === q ? 0 : (n.indexOf(q) === 0 ? 1 : 2)) - (t.c ? .5 : 0);
            hits.push({ t: t, s: score });
        });
        hits.sort(function (a, b) { return a.s - b.s || a.t.n.localeCompare(b.t.n); });
        $('[data-o-popular-box]').hidden = hits.length > 0;
        box.innerHTML = hits.slice(0, 8).map(function (h, n) {
            return '<button type="button" class="tw-otown" role="option" data-o-pick="' + esc(h.t.k) + '" style="--i:' + n + '">' + ICON.pin + '<span><b>' + esc(h.t.n) + '</b><small>' + esc(h.t.p) + '</small></span></button>';
        }).join('') || '<p class="tw-empty">No town by that name yet. Try the nearest city.</p>';
    }
    function setOrigin(t) {
        S.origin = t ? { k: t.k, n: t.n, p: t.p, ll: t.ll, i: t.i, id: 'O' } : null;
        D.oHubs = null; S.cm = {}; legMemo = {};
        var box = $('[data-o-picked]');
        box.hidden = !t;
        $$('.tw-chip[data-o-pick]').forEach(function (b) { b.classList.toggle('is-on', !!t && b.dataset.oPick === t.k); });
        if (t) {
            box.innerHTML = '<span class="tw-origin__pin">' + ICON.pin + '</span><span><small>Setting off from</small><b>' + esc(t.n) + '</b><em>' + esc(t.p) + '</em></span><button type="button" class="tw-link" data-o-change>Change</button>';
            $('[data-o-list]').innerHTML = ''; $('[data-o-q]').value = '';
            // terminals and ports around home, for the first steps of the trip there
            fetch(root.dataset.hubs + '?prov=' + encodeURIComponent(t.p), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; }).then(function (h) { if (h && S.origin && S.origin.k === t.k) { D.oHubs = hubsFrom(h); legMemo = {}; destFrom(); } }).catch(function () {});
        }
        destFrom();
        if (R && R.start) { replanFrom(0); sync(); }
        chrome();
    }
    $('[data-o-q]').addEventListener('input', function () { loadTowns().then(oSearch); });
    $('[data-o-q]').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { var first = $('[data-o-list] [data-o-pick]'); if (first) { e.preventDefault(); first.click(); } }
    });
    $('[data-o-locate]').addEventListener('click', function () {
        if (!navigator.geolocation) { oStatus('Your browser cannot share a location. Type your town instead.'); return; }
        oStatus('Finding the nearest town…');
        navigator.geolocation.getCurrentPosition(function (pos) {
            loadTowns().then(function (towns) {
                var here = [pos.coords.latitude, pos.coords.longitude], best = null, bd = 60;
                towns.forEach(function (t) { var d = km(here, t.ll); if (d < bd) { bd = d; best = t; } });
                if (!best) { oStatus('You seem to be outside the towns we cover. Type the town you set off from.'); return; }
                oStatus(''); setOrigin(best);
            });
        }, function () { oStatus('We could not get your location. Type your town instead.'); }, { maximumAge: 600000, timeout: 12000 });
    });
    $('[data-o-skip]').addEventListener('click', function () { S.originTouched = true; setOrigin(null); go(nextOf(ST.origin)); });
    root.addEventListener('click', function (e) {
        var o = e.target.closest('[data-o-pick]');
        if (o && S.step === ST.origin) {
            S.originTouched = true;
            $$('.tw-chip[data-o-pick]').forEach(function (b) { b.classList.toggle('is-on', b === o); }); // answers the tap while the towns load
            loadTowns().then(function () {
                var t = D.townBy && D.townBy[o.dataset.oPick]; if (!t) return;
                setOrigin(t);
                setTimeout(function () { if (S.step === ST.origin) go(nextOf(ST.origin)); }, reduce ? 0 : 520);
            });
            return;
        }
        if (e.target.closest('[data-o-change]')) { S.originTouched = true; setOrigin(null); var q = $('[data-o-q]'); if (q) q.focus(); }
    });
    loadTowns();
    // on the destination cards: about how long it takes to get there from home
    function destFrom() {
        $$('[data-dest]').forEach(function (card) {
            var out = card.querySelector('[data-dest-from]'); if (!out) return;
            var ll = (card.dataset.ll || '').split(',').map(Number);
            if (!S.origin || ll.length !== 2 || isNaN(ll[0])) { out.hidden = true; return; }
            var opt = legOptions(S.origin, { ll: ll, i: card.dataset.isl || 'luzon', n: card.dataset.dest, p: card.dataset.dest }, S.origin.n, card.dataset.dest, 'arrive')[0];
            if (!opt) { out.hidden = true; return; }
            out.hidden = false;
            out.textContent = (km(S.origin.ll, ll) < 25 ? 'Close to home' : short(opt.total) + ' from ' + S.origin.n) + (opt.id === 'fly' ? ' with a flight' : (opt.id === 'sea' ? ' with a boat' : ''));
        });
    }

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
            setTimeout(function () { if (S.step === ST.dest) go(ST.days); }, reduce ? 0 : 420);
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
    $$('[data-days-step]').forEach(function (b) { b.addEventListener('click', function () { S.daysTouched = true; setDays(S.days + +b.dataset.daysStep); }); });
    $$('[data-days-set]').forEach(function (b) { b.addEventListener('click', function () { S.daysTouched = true; setDays(+b.dataset.daysSet); }); });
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
            if (S.transport !== b.dataset.transport) { S.cm = {}; legMemo = {}; }
            S.transport = b.dataset.transport; chrome();
        });
    });
    $$('[data-pace]').forEach(function (b) {
        b.addEventListener('click', function () {
            $$('[data-pace]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            S.pace = b.dataset.pace;
            if (!S.hoursTouched) setHours(PACE_HOURS[S.pace] || 9);
            chrome();
        });
    });
    var hoursOut = $('[data-hours]');
    function setHours(n, touched) {
        S.hours = Math.max(4, Math.min(16, n));
        if (touched) S.hoursTouched = true;
        hoursOut.textContent = S.hours; hoursOut.setAttribute('data-unit', S.hours === 1 ? 'hour' : 'hours');
        hoursOut.classList.remove('tw-bump'); void hoursOut.offsetWidth; hoursOut.classList.add('tw-bump');
        chrome();
    }
    setHours(PACE_HOURS[S.pace] || 9);
    $$('[data-hours-step]').forEach(function (b) { b.addEventListener('click', function () { setHours(S.hours + +b.dataset.hoursStep, true); }); });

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
        var p = new URLSearchParams({ prov: S.prov, days: S.days, pace: S.pace, transport: S.transport, hours: S.hours });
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
        // local businesses on Tourist Guide PH (free business profiles) placed in this province: extra stops
        var biz = root.dataset.businesses
            ? fetch(root.dataset.businesses + '?prov=' + encodeURIComponent(S.prov), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { items: [] }; }).catch(function () { return { items: [] }; })
            : Promise.resolve({ items: [] });
        fetch(root.dataset.recommend + '?' + key, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) { return biz.then(function (b) { d.biz = (b.items || []).filter(function (c) { return c.ll && c.key; }); return d; }); })
            .then(function (d) {
                D.items = (d.items || []).concat(d.biz); D.byKey = {}; D.items.forEach(function (i) { D.byKey[i.key] = i; });
                D.stays = d.stays || {};
                D.bases = d.bases || []; D.budget = d.budget || S.hours * 60; D.maxReturn = d.max_return || 150; if (d.k) D.k = d.k;
                D.hubs = hubsFrom(d.hubs || {}); if (d.hubs && d.hubs.airports) D.airports = airportsFrom(d.hubs.airports); legMemo = {};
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
        festival: ['festival', 'fest'], business: ['shop', 'biz'],
        // a historical marker, and the places our Things to Do guides name
        marker: ['marker', 'heritage'], activity: ['activity', 'nature'], shop: ['shop', 'food'], culture: ['culture', 'fest']
    };
    TYPE_ICON.shop = '<path d="M4 10h16v10H4zM3 10l1.5-5h15L21 10M9 20v-5h6v5"/>';
    TYPE_ICON.marker = '<path d="M5 4h14v11H5zM9 8h6M9 11h4M12 15v6M8 21h8"/>';
    TYPE_ICON.activity = '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>';
    TYPE_ICON.culture = '<circle cx="8" cy="8" r="3"/><circle cx="16.5" cy="9" r="2.5"/><path d="M2.5 20c.5-3.5 2.7-5.5 5.5-5.5s5 2 5.5 5.5M14 14.6c.8-.4 1.6-.6 2.5-.6 2.5 0 4.3 1.8 4.8 5"/>';
    TYPE_ICON.hero = '<circle cx="12" cy="7" r="3.5"/><path d="M5 21c.6-4.4 3.3-7 7-7s6.4 2.6 7 7"/>';
    TYPE_ICON.bulb = '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.6 10.8c.7.6 1.1 1.4 1.1 2.2h5c0-.8.4-1.6 1.1-2.2A6 6 0 0 0 12 3z"/>';
    function typeOf(c) { return c.kind === 'eat' ? TYPE_OF.food : (c.kind === 'festival' ? TYPE_OF.festival : (TYPE_OF[c.type] || ['pin', 'other'])); }
    function typeIcon(c, cls) { var t = typeOf(c); return '<svg class="' + (cls || 'tw-ticon') + '" viewBox="0 0 24 24" aria-hidden="true">' + TYPE_ICON[t[0]] + '</svg>'; }
    function typeBadge(c) { var t = typeOf(c); return '<span class="tw-card__type tw-tone--' + t[1] + '">' + typeIcon(c) + esc(c.type_label || 'Place') + '</span>'; }
    // groups for the cards that fit today
    var GROUP_OF = { market: 'food', farm: 'food', food: 'food', beach: 'sea', island: 'sea', 'dive site': 'sea', 'resort area': 'sea',
        waterfall: 'water', lake: 'water', river: 'water', spring: 'water', mountain: 'hills', cave: 'hills', viewpoint: 'hills', park: 'parks',
        church: 'church', museum: 'heritage', heritage: 'heritage', landmark: 'heritage', marker: 'markers',
        activity: 'things', shop: 'shop', culture: 'culture' };
    var GROUP_LABEL = { food: 'Food stops and markets', sea: 'Beaches and islands', water: 'Waterfalls, lakes and rivers', hills: 'Mountains, caves and viewpoints',
        parks: 'Parks and plazas', church: 'Churches', heritage: 'Museums and heritage', history: 'History and heroes', markers: 'Historical markers', things: 'Things to do',
        shop: 'Pasalubong and crafts', culture: 'Cultures and peoples', fest: 'Festivals', biz: 'Local businesses nearby', other: 'More places' };
    var GROUP_TONE = { food: 'food', sea: 'sea', water: 'nature', hills: 'nature', parks: 'nature', church: 'heritage', heritage: 'heritage', history: 'heritage',
        markers: 'heritage', things: 'nature', shop: 'food', culture: 'fest', fest: 'fest', biz: 'biz', other: 'other', theme: 'heritage' };
    // places on our Trace History trails and hero pages have a group of their own and name their trail or hero; local businesses too
    function groupOf(c) { return c.biz ? 'biz' : (c.kind === 'eat' ? 'food' : (c.kind === 'festival' ? 'fest' : ((c.trails && c.trails.length) || (c.heroes && c.heroes.length) ? 'history' : (GROUP_OF[c.type] || 'other')))); }
    // what our other guides say about a card: its heroes, trails, markers, Things to Do guides and trivia (two lines at most)
    var THING_LABEL = { activity: 'Things to do', shop: 'Pasalubong', culture: 'Culture' };
    function storyLine(icon, label, list, one, many) {
        var t = list[0], more = list.length - 1;
        return '<p class="tw-card__trail">' + '<svg class="tw-ticon" viewBox="0 0 24 24" aria-hidden="true">' + TYPE_ICON[icon] + '</svg>'
            + '<span><b>' + esc(label) + '</b> <a href="' + esc(t.u) + '" target="_blank" rel="noopener">' + esc(t.t) + '</a>'
            + (more > 0 ? ' and ' + more + ' more' + (more === 1 ? (one ? ' ' + one : '') : (many ? ' ' + many : '')) : '') + '</span></p>';
    }
    function storyLines(c) {
        var out = [];
        if (c.heroes && c.heroes.length) out.push(c.heroes.length === 2
            ? '<p class="tw-card__trail"><svg class="tw-ticon" viewBox="0 0 24 24" aria-hidden="true">' + TYPE_ICON.hero + '</svg><span><b>Heroes:</b> ' + c.heroes.map(function (h) { return '<a href="' + esc(h.u) + '" target="_blank" rel="noopener">' + esc(h.t) + '</a>'; }).join(' and ') + '</span></p>'
            : storyLine('hero', c.heroes.length > 1 ? 'Heroes:' : 'Hero:', c.heroes, '', ''));
        if (c.trails && c.trails.length) out.push(storyLine('heritage', 'History:', c.trails, 'trail', 'trails'));
        if (c.markers && c.markers.length && c.type !== 'marker') out.push(storyLine('marker', c.markers.length > 1 ? 'Markers:' : 'Marker:', c.markers, '', ''));
        if (c.things && c.things.length) out.push(storyLine(c.things[0].h || 'activity', (THING_LABEL[c.things[0].h] || 'Things to do') + ':', c.things, '', ''));
        (c.trivia || []).forEach(function (t) { out.push(storyLine('bulb', t.f ? 'Did you know?' : 'On our list:', [t], '', '')); });
        return out.slice(0, 2).join('');
    }
    // where to eat, buy or find it, from our guides ("Where:"), or where a marker stands
    function whereLine(c) {
        if (!c.where || !(c.kind === 'eat' || c.origin)) return '';
        return '<p class="tw-card__where">' + typeIcon({ type: c.origin === 'marker' ? 'marker' : (c.origin === 'thing' ? c.type : 'market') }) + '<span>' + (c.origin === 'marker' ? '' : '<b>Where:</b> ') + esc(c.where) + '</span></p>';
    }
    function foodTrip() { return S.interests.indexOf('food') !== -1; }
    // the stops of the kind of trip: a trail's or a hero's (their page in the card's tags), markers, food, beaches, nature
    function inTheme(c) {
        var th = S.theme; if (!th || !c) return false;
        var tagged = function (list) { return (list || []).some(function (t) { return th.u && (t.u === th.u || String(t.u).indexOf(th.u + '#') === 0); }); };
        if (th.kind === 'trail') return tagged(c.trails);
        if (th.kind === 'hero') return tagged(c.heroes);
        if (th.kind === 'markers') return c.kind === 'place' && (c.type === 'marker' || !!(c.markers && c.markers.length));
        if (th.kind === 'food') return c.kind === 'eat' || (c.kind === 'place' && (c.tags || []).indexOf('food') !== -1);
        return c.kind === 'place' && (c.tags || []).indexOf(th.kind) !== -1;
    }
    // a stop's place on its trail or hero page (#stop-3), for the story order
    function themeNo(c) {
        var th = S.theme, list = th && th.kind === 'trail' ? c.trails : (th && th.kind === 'hero' ? c.heroes : null), n = 999;
        (list || []).forEach(function (t) { var m = String(t.u).match(/#(?:stop|place)-(\d+)$/); if (m && String(t.u).indexOf(th.u + '#') === 0) n = Math.min(n, +m[1]); });
        return n;
    }
    function themeCards() { return S.theme ? places().filter(inTheme) : []; }
    function themeTab() { return !S.theme ? 'all' : (FIXED[S.theme.kind] ? 'theme' : S.theme.kind); }
    function themeTabLabel() { var th = S.theme; return th.kind === 'trail' ? 'The trail' : (th.kind === 'hero' ? th.short : 'Markers'); }
    function themeUnit() { var th = S.theme; return th.kind === 'trail' ? ['stop on the trail', 'stops on the trail'] : (th.kind === 'hero' ? ['place of ' + th.short, 'places of ' + th.short] : UNIT[th.kind]); }
    // the box above the cards on a trail, hero or markers trip: how many of its stops are on the route, and a
    // button that plans the rest into the days
    function renderTheme() {
        var box = $('[data-r-theme]'); if (!box) return;
        var th = S.theme;
        if (!th || !FIXED[th.kind] || !R) { box.hidden = true; return; }
        var all = themeCards(), taken = picked(), on = all.filter(function (c) { return taken[c.key]; }).length, left = all.length - on;
        if (!all.length) { box.hidden = true; return; }
        var what = th.kind === 'trail' ? '<b>' + esc(th.t) + '</b> in ' + esc(S.prov) + ': ' + plural(all.length, 'stop', 'stops')
            : (th.kind === 'hero' ? '<b>' + esc(th.t) + '</b> in ' + esc(S.prov) + ': ' + plural(all.length, 'place', 'places')
            : '<b>' + plural(all.length, 'historical marker', 'historical markers') + '</b> in ' + esc(S.prov));
        var state = !on ? '.' : (left ? ', ' + on + ' on your route.' : (all.length > 1 ? ', all on your route.' : ', on your route.'));
        var go = left ? '<button type="button" class="tw-soft tw-soft--ink" data-r-theme-go>' + ICON.plus
            + (th.kind === 'markers' ? 'Fill my days with markers' : (th.kind === 'trail' ? (on ? 'Add the rest of the trail' : 'Add the trail to my days') : (on ? 'Add the other places' : 'Add these places to my days'))) + '</button>' : '';
        var link = th.u ? '<a class="tw-link" href="' + esc(th.u) + '" target="_blank" rel="noopener">' + (th.kind === 'trail' ? 'Read the trail' : (th.kind === 'hero' ? 'About ' + esc(th.short) : 'The markers of ' + esc(S.prov))) + '</a>' : '';
        box.innerHTML = '<span class="tw-theme__icon" aria-hidden="true"><svg viewBox="0 0 24 24">' + TYPE_ICON[th.kind === 'markers' ? 'marker' : (th.kind === 'hero' ? 'hero' : 'heritage')] + '</svg></span>'
            + '<p>' + what + state + (left && th.kind !== 'markers' ? ' We fit them into your days by location.' : '') + '</p><div class="tw-theme__go">' + go + link + '</div>';
        box.hidden = false;
    }
    function planTheme(btn) {
        if (!R || !S.theme) return;
        var taken = picked(), cs = themeCards().filter(function (c) { return !taken[c.key]; });
        if (S.theme.kind === 'trail' || S.theme.kind === 'hero') cs.sort(function (a, b) { return themeNo(a) - themeNo(b); });
        var keys = cs.map(function (c) { return c.key; });
        if (!keys.length) return;
        if (Object.keys(taken).length + keys.length < 2) { addStop(keys[0], root.querySelector('.tw-card[data-key="' + keys[0] + '"]')); return; }
        autoArrangeAll(btn, keys);
    }
    // on a food trip the places to buy or eat the local food are stops too
    function places() { return D.items.filter(function (i) { return i.kind === 'place' || (i.kind === 'eat' && foodTrip()) || (i.kind === 'festival' && month() && i.month === month()); }); }
    function showStart(loading) {
        $('[data-r-start]').hidden = false; $('[data-r-pick]').hidden = true; $('[data-r-side]').hidden = true;
        $('[data-r-title]').textContent = 'Where do you start?';
        $('[data-r-lede]').textContent = 'Pick the town you arrive in or stay in. Then add stops one at a time; we only show places that still fit the hours left in your day.';
        if (loading) { chrome(); return; }
        var ps = places(), tcs = themeCards(), bases = D.bases.slice();
        if (tcs.length) {
            // a themed trip starts near its stops: their towns join the usual ones, the most stops within an hour first
            var seenB = {};
            bases.forEach(function (b) { seenB[b.k] = true; });
            tcs.forEach(function (c) { if (c.town && !seenB[c.town]) { seenB[c.town] = true; bases.push({ k: c.town, n: c.place, ll: c.ll, i: c.i }); } });
            bases = bases.map(function (b, i) { return { b: b, o: i, tn: tcs.filter(function (c) { return leg(b, c)[0] <= 60; }).length }; })
                .sort(function (x, y) { return (y.tn - x.tn) || (x.o - y.o); }).map(function (x) { x.b.tn = x.tn; return x.b; });
            $('[data-r-lede]').textContent = 'Pick the town you arrive in or stay in. The towns with the most ' + themeUnit()[1] + ' within an hour come first.';
        }
        // the town of the guide the traveler came from is the first one offered
        if (linkTown()) {
            var mine = bases.filter(function (b) { return isLinkTown(b.n); })[0];
            if (!mine) ps.forEach(function (i) { if (!mine && i.town && isLinkTown(i.place)) mine = { k: i.town, n: i.place, ll: i.ll, i: i.i, tn: tcs.filter(function (c) { return leg(i, c)[0] <= 60; }).length }; });
            if (mine) bases = [mine].concat(bases.filter(function (b) { return b !== mine; }));
        }
        var html = bases.slice(0, 6).map(function (b, n) {
            var img = (D.items.filter(function (i) { return i.town === b.k && i.image && i.kind === 'place'; })[0] || {}).image || '';
            var near = ps.filter(function (i) { return leg(b, i)[0] <= 60; }).length;
            var tu = tcs.length ? themeUnit() : null;
            var fromHome = S.origin ? (legOptions(S.origin, { ll: b.ll, i: b.i, n: b.n, k: b.k, p: S.prov }, S.origin.n, b.n, 'arrive')[0] || null) : null;
            return '<button type="button" class="tw-start" data-start="' + esc(b.k) + '" style="--i:' + n + '">'
                + (n === 0 ? '<span class="tw-start__tag">' + (isLinkTown(b.n) ? 'The town you picked' : tu && b.tn ? (FIXED[S.theme.kind] ? (S.theme.kind === 'markers' ? 'Most markers nearby' : 'Closest to the stops') : 'Most ' + tu[1] + ' nearby') : 'Most to see nearby') + '</span>' : '')
                + '<span class="tw-start__img">' + (img ? '<img src="' + esc(img) + '" alt="" loading="lazy">' : '') + '</span>'
                + '<span class="tw-start__body"><strong>' + ICON.pin + esc(b.n) + '</strong><small>' + (tu ? plural(b.tn, tu[0], tu[1]) + ', ' + plural(near, 'place', 'places') + ' in all' : plural(near, 'place', 'places')) + ' within an hour</small>'
                + (fromHome ? '<small class="tw-start__from">' + esc(short(fromHome.total)) + ' from ' + esc(S.origin.n) + (fromHome.id === 'fly' ? ' with a flight' : (fromHome.id === 'sea' ? ' with a boat' : '')) + '</small>' : '') + '</span></button>';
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
        var p = { ll: pt.ll, i: pt.i, n: pt.n, k: pt.k, p: S.prov, id: 'S' };
        // a new place to start: the trip there is worked out again (unless the traveler set its steps for this town)
        if (S.cm['O>S'] && S.cm['O>S'].to !== pt.k) delete S.cm['O>S'];
        legMemo = {};
        R = { start: p, days: [newDay()], d: 0, cur: p, night: p, used: 0, open: false, history: [], tab: themeTab(), more: false, reordered: false };
        sync();
        renderPick(true);
    }
    function picked() { var o = {}; R.days.forEach(function (d) { d.stops.forEach(function (k) { o[k] = true; }); }); return o; }
    function snapshot() { R.history.push(JSON.stringify({ days: R.days, d: R.d, visit: S.visit, cm: S.cm })); if (R.history.length > 80) R.history.shift(); }
    function ptOf(k) { var c = D.byKey[k]; return { ll: c.ll, i: c.i, n: c.place, t: c.title, k: c.town, p: S.prov, id: k }; }
    // how long the traveler stays at a stop: their own choice (the - / + by each stop), else the usual time
    function vis(k) { var c = D.byKey[k]; return S.visit[k] != null ? S.visit[k] : (c ? c.visit : 0); }
    function visits(keys) { return keys.reduce(function (s, k) { return s + vis(k); }, 0); }
    var DUR_STEPS = [15, 30, 45, 60, 90, 120, 150, 180, 240, 300, 360, 480, 600];
    function stepDur(m, dir) {
        if (dir > 0) { for (var i = 0; i < DUR_STEPS.length; i++) if (DUR_STEPS[i] > m) return DUR_STEPS[i]; return m; }
        for (var j = DUR_STEPS.length - 1; j >= 0; j--) if (DUR_STEPS[j] < m) return DUR_STEPS[j];
        return m;
    }
    function dayUsed(d, di) {
        return d.legs.reduce(function (s, l) { return s + (l ? l[0] : 0); }, 0) + (d.moved ? 0 : (d.back || 0)) + visits(d.stops)
            + (di === 0 ? arriveMin() : 0) + (homeDay(di) ? homeMin(di, d.stops) : 0);
    }
    // the trip there counts in the first day, the trip home in the last one (unless the traveler said not to)
    function arriveLeg() { return (S.origin && R && R.start) ? leg(S.origin, R.start)[0] : 0; }
    function arriveMin() { return S.arrive.count ? arriveLeg() : 0; }
    function homeDay(i) { return !!(S.origin && S.home.count && R && i === S.days - 1); }
    function homeFrom(i, order) { return order && order.length ? ptOf(order[order.length - 1]) : dayStart(i); }
    function homeMin(i, order) { return homeDay(i) ? leg(homeFrom(i, order), S.origin)[0] : 0; }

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
        var start = dayStart(i), fixed = !!(R.days[i] && R.days[i].manual), pre = i === 0 ? arriveMin() : 0;
        var order = function (loop) { return fixed ? keys.slice() : bestOrder(start, keys, loop); };
        // the last day ends at home: no way back to the base, the trip home instead
        if (homeDay(i)) {
            var ho = order(false), hc = cost(start, ho, false), hm = homeMin(i, ho);
            return { order: ho, legs: hc.legs, back: 0, used: pre + hc.drive + visits(ho) + hm, open: false, home: hm };
        }
        if (mode !== 'open') {
            var lo = order(true), lc = cost(start, lo, true);
            if (mode === 'loop' || !keys.length || lc.back <= D.maxReturn) return { order: lo, legs: lc.legs, back: lc.back, used: pre + lc.drive + visits(lo), open: false };
        }
        var oo = order(false), oc = cost(start, oo, false);
        return { order: oo, legs: oc.legs, back: 0, used: pre + oc.drive + visits(oo), open: true };
    }
    function modeOf(d) { return d.night ? (d.moved ? 'open' : 'loop') : 'auto'; }
    // re-plan one day with its own choice of where to sleep (a later day may now start somewhere else)
    function replan(i) {
        var d = R.days[i];
        if (!d.stops.length) {
            d.legs = []; d.back = 0;
            if (d.moved) { d.moved = false; d.nightPt = null; }
            if (d.night) d.night = homeDay(i) ? 'home' : dayStart(i).n;
            return;
        }
        var p = planFor(i, d.stops, modeOf(d));
        d.stops = p.order; d.legs = p.legs; d.back = p.back;
        if (homeDay(i)) { d.moved = false; d.nightPt = null; if (d.night) d.night = 'home'; return; }
        if (d.moved) { var e = ptOf(p.order[p.order.length - 1]); d.night = e.n; d.nightPt = e; }
        else if (d.night) d.night = dayStart(i).n;
    }
    function replanFrom(i) { for (var x = i; x < R.days.length; x++) replan(x); }
    // the day being edited: where it starts, the time it uses, where it ends
    function sync() {
        var d = R.days[R.d], p = planFor(R.d, d.stops, modeOf(d));
        R.night = dayStart(R.d); R.used = p.used; R.open = p.open; R.endPt = homeDay(R.d) ? S.origin : null;
        R.cur = d.stops.length ? ptOf(d.stops[d.stops.length - 1]) : R.night;
    }
    function switchDay(i) {
        if (!R || i === R.d || i < 0 || i >= R.days.length) return;
        R.d = i; R.tab = themeTab(); R.more = false; R.gopen = {}; R.laterAll = false; R.reordered = false; R.tipFor = null;
        sync();
        renderPick(true);
    }

    // what still fits today: each place is slotted where it adds the least travel
    function options() {
        var day = R.days[R.d], left = D.budget - R.used, taken = picked(), fits = [], later = [];
        var start = R.night, pts = [start].concat(day.stops.map(ptOf)), endPt = R.endPt || null, homeD = homeDay(R.d);
        places().forEach(function (c) {
            if (taken[c.key]) return;
            var cp = ptOf(c.key), extra = Infinity;
            for (var i = 0; i < pts.length; i++) {
                var a = pts[i], b = i + 1 < pts.length ? pts[i + 1] : (endPt || (R.open ? null : start));
                var ab = b ? (a === b ? 0 : leg(a, b)[0]) : 0;
                var d = leg(a, cp)[0] + (b ? leg(cp, b)[0] : 0) - ab;
                if (d < extra) extra = d;
            }
            var o = { c: c, extra: Math.max(0, extra), from: leg(start, cp), need: Math.max(0, extra) + vis(c.key), night: false };
            // too far to come back from today: going one way and sleeping near it may still fit
            if (!homeD && R.used + o.need > D.budget && leg(cp, start)[0] > D.maxReturn && !(day.night && !day.moved)) {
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
        return '<article class="tw-card' + (c.biz ? ' tw-card--biz' : '') + '" data-key="' + esc(c.key) + '" style="--i:' + n + '"'
            + (c.biz ? ' data-bz="' + c.biz + '" data-bz-s="trip" data-bz-p="prov:' + esc(S.prov) + '"' : '') + '>'
            + (dim ? '' : '<button type="button" class="tw-card__hit" data-go="' + esc(c.key) + '" aria-label="Add ' + esc(c.title) + ' to Day ' + (R.d + 1) + '"></button>')
            + '<div class="tw-card__img tw-tone--' + typeOf(c)[1] + '">' + (c.image ? '<img src="' + esc(c.image) + '" alt="" loading="lazy">' : typeIcon(c, 'tw-card__ph')) + typeBadge(c) + (c.credit ? '<span class="tw-card__credit" title="' + esc(c.credit) + '">' + esc(c.credit.replace(/^Photo:\s*/, '')) + '</span>' : '')
            + '<span class="tw-card__from">' + how + esc(tag) + '</span></div>'
            + '<span class="tw-card__add" aria-hidden="true">' + ICON.plus + '</span>'
            + '<div class="tw-card__body"><h4>' + esc(c.title) + '</h4><p class="tw-card__place">' + esc(c.place) + ' · ' + (c.place === R.night.n ? 'in town' : (o.from[0] <= 15 ? 'near ' + esc(R.night.n) : short(o.from[0]) + ' from ' + esc(R.night.n))) + '</p>'
            + whereLine(c)
            + (c.blurb ? '<p class="tw-card__blurb">' + esc(c.blurb) + '</p>' : '')
            + storyLines(c)
            + '<div class="tw-card__meta"><span>' + ICON.clock + esc(S.visit[c.key] != null ? short(S.visit[c.key]) + ' there' : c.visit_label) + '</span>'
            + (dim ? '<span class="tw-card__why">Needs ' + short(o.need) + ' with the travel; ' + short(Math.max(0, D.budget - R.used)) + ' left on Day ' + (R.d + 1) + '</span>'
                   : (o.night ? '<span class="tw-card__fit is-night">' + ICON.moon + 'Stay nearby tonight</span>' : '<span class="tw-card__fit">Fits Day ' + (R.d + 1) + '</span>'))
            + (c.when ? '<span class="tw-card__when">' + esc(c.when) + '</span>' : '')
            + (c.match || []).slice(0, 2).map(function (m) { return '<span class="tw-card__match">' + esc(LABELS[m] || m) + '</span>'; }).join('')
            + (c.url ? '<a class="tw-card__link" href="' + esc(c.url) + '" target="_blank" rel="noopener"' + (c.biz ? ' data-bz-c="open"' : '') + '>' + (c.biz ? 'See the business' : 'Guide') + '</a>' : '')
            + '</div>' + (dim ? '<button type="button" class="tw-card__force" data-force="' + esc(c.key) + '">' + ICON.plus + 'Add anyway</button>' : '') + '</div></article>';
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
        var tr = $('[data-r-trip]'), tl = '';
        if (S.origin && R.d === 0) tl = 'The trip from ' + S.origin.n + ' (' + short(arriveLeg()) + ') ' + (S.arrive.count ? 'counts in Day 1.' : 'is not counted in Day 1.');
        if (homeDay(R.d)) tl += (tl ? ' ' : '') + 'Day ' + (R.d + 1) + ' ends with the trip home to ' + S.origin.n + ' (' + short(homeMin(R.d, R.days[R.d].stops)) + ').';
        if (tr) { tr.hidden = !tl; tr.textContent = tl; }
        var tipF = renderTip();
        var o = options(), pct = Math.max(0, Math.round(o.left / D.budget * 100));
        // the dish in the "Did you know?" box is not also a card below it (one card per thing)
        if (tipF) {
            var tipT = fold(tipF.title), notTip = function (f) { return f.c.key !== tipF.key && fold(f.c.title) !== tipT; };
            o.fits = o.fits.filter(notTip); o.later = o.later.filter(notTip);
        }
        $('[data-r-left]').textContent = o.left < 0 ? 'Day ' + (R.d + 1) + ' is ' + short(-o.left) + ' over' : short(o.left) + ' left on Day ' + (R.d + 1);
        $('[data-r-left]').classList.toggle('is-over', o.left < 0);
        var bar = $('[data-r-bar]'); bar.style.width = pct + '%'; bar.classList.toggle('is-low', pct < 25);
        if (fresh) { var t = $('[data-r-today]'); t.style.animation = 'none'; void t.offsetWidth; t.style.animation = ''; }
        var counts = {};
        o.fits.forEach(function (f) { (f.c.tags || []).forEach(function (t) { counts[t] = (counts[t] || 0) + 1; }); if (f.c.kind === 'festival') counts.festival = (counts.festival || 0) + 1; });
        if (S.theme && FIXED[S.theme.kind]) counts.theme = o.fits.filter(function (f) { return inTheme(f.c); }).length;
        var tabs = (S.theme && FIXED[S.theme.kind] ? [['theme', themeTabLabel()]] : []).concat([['all', 'All']]).concat(foodTrip() ? [['food', 'Food']] : []).concat([['beaches', 'Beaches'], ['nature', 'Nature'], ['heritage', 'Heritage'], ['culture', 'Culture'], ['diving', 'Diving'], ['family', 'Family'], ['festival', 'Festivals']])
            .filter(function (t) { return t[0] === 'all' || counts[t[0]]; });
        if (!tabs.some(function (t) { return t[0] === R.tab; })) R.tab = 'all';
        $('[data-r-tabs]').innerHTML = tabs.map(function (t) { return '<button type="button" class="tw-tab' + (R.tab === t[0] ? ' is-on' : '') + '" data-rtab="' + t[0] + '">' + t[1] + '<b>' + (t[0] === 'all' ? o.fits.length : counts[t[0]]) + '</b></button>'; }).join('');
        var list = o.fits.filter(function (f) { return R.tab === 'all' || (R.tab === 'theme' ? inTheme(f.c) : (R.tab === 'festival' ? f.c.kind === 'festival' : (f.c.tags || []).indexOf(R.tab) !== -1)); });
        // a trail or a hero in the order of the story
        if (R.tab === 'theme' && S.theme.kind !== 'markers') list.sort(function (a, b) { return themeNo(a.c) - themeNo(b.c); });
        GROUP_LABEL.theme = R.tab === 'theme' ? (S.theme.kind === 'markers' ? 'Historical markers' : (S.theme.kind === 'hero' ? 'The places of ' + S.theme.t : S.theme.t)) : '';
        // the places that fit, grouped by what they are (food, beaches, parks...), the most relevant group first
        var groups = {}, order = [];
        list.forEach(function (f) { var g = R.tab === 'theme' ? 'theme' : groupOf(f.c); if (!groups[g]) { groups[g] = []; order.push(g); } groups[g].push(f); });
        R.gopen = R.gopen || {};
        var gh = '', n = 0;
        order.forEach(function (g) {
            // every stop of a trail or a hero shows: they are the story
            var items = groups[g], open = R.more || R.gopen[g] || (g === 'theme' && S.theme.kind !== 'markers'), show = open ? items : items.slice(0, 6);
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
        renderTheme();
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
        R.tipFor = (c.kind === 'eat' || c.kind === 'food') ? null : key;
        if (cardEl && !reduce) { cardEl.classList.add('is-going'); setTimeout(function () { renderPick(); tipInView(); }, 380); } else { renderPick(); tipInView(); }
    }
    // a new "Did you know?" box sits above the cards: bring it into view under the sticky day bar
    function tipInView() {
        var box = $('[data-r-tip]'), bar = $('[data-r-today]');
        if (!box || box.hidden) return;
        var top = box.getBoundingClientRect().top, cover = (bar ? bar.getBoundingClientRect().bottom : 0) + 12;
        if (top >= cover && top < window.innerHeight - 120) return;
        window.scrollTo({ top: Math.max(0, window.scrollY + top - cover), behavior: reduce ? 'auto' : 'smooth' });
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
        if (homeDay(R.d)) {
            // the last day ends at home
            var hf = homeFrom(R.d, day.stops);
            h += '<p>' + (day.stops.length ? (left < 40 ? 'Day ' + (R.d + 1) + ' is full.' : 'Done for Day ' + (R.d + 1) + '?') : 'Nothing on Day ' + (R.d + 1) + ' yet.') + ' It is the last day of the trip.</p>'
                + '<button type="button" data-endday="home"' + (day.night === 'home' ? ' class="is-chosen"' : '') + '><strong>Head home to ' + esc(S.origin.n) + '</strong><small>' + esc(label(homeMin(R.d, day.stops))) + ' from ' + esc(hf.n) + ', counted in Day ' + (R.d + 1) + '</small></button>'
                + '<button type="button" data-endday="nohome"><strong>Leave the trip home out of Day ' + (R.d + 1) + '</strong><small>For a late flight or one more night; it still shows in your plan</small></button>';
        } else if (!day.stops.length) {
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
        if (how === 'nohome') {
            S.home.count = false;
            replanFrom(R.d); sync(); renderPick(); showEndDay(true);
            return;
        }
        if (how === 'home') { day.moved = false; day.nightPt = null; day.night = 'home'; }
        else if (how.indexOf('stay:') === 0 && day.stops.length) {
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
        if (next >= S.days) { go(ST.preview); return; }
        if (next >= R.days.length) R.days.push(newDay());
        R.d = next; R.tab = themeTab(); R.more = false; R.gopen = {}; R.reordered = false; R.tipFor = null;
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
        // empty days at the end are simply free days; with the trip home counted, the last of them ends at home
        if (S.origin && S.home.count) {
            while (R.days.length < S.days) R.days.push(newDay());
            var ld = R.days[S.days - 1]; if (!ld.night) ld.night = 'home';
            replanFrom(0); sync();
        }
        go(ST.preview);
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
        var fo = e.target.closest('[data-force]'); if (fo) {
            var fk = fo.dataset.force, fc = D.byKey[fk], fl = options().later.filter(function (x) { return x.c.key === fk; })[0];
            var past = fl ? Math.max(5, R.used + fl.need - D.budget) : 0, fd = R.d;
            ask('A long Day ' + (fd + 1), 'With <b>' + esc(fc.title) + '</b>, Day ' + (fd + 1) + ' runs about <b>' + esc(short(past)) + '</b> past the ' + plural(S.hours, 'hour', 'hours') + ' you set. Some places are good at night too, so it is your call.',
                function () { addStop(fk, fo.closest('.tw-card')); if (R.days[fd]) R.days[fd].long = true; }, 'Add it anyway');
            return;
        }
        var b = e.target.closest('[data-endday]'); if (b) { endDay(b.dataset.endday); return; }
        var rm = e.target.closest('[data-r-remove]'); if (rm) { removeStop(rm.dataset.rRemove); return; }
        var ar = e.target.closest('[data-r-auto]'); if (ar) { autoArrangeDay(+ar.dataset.rAuto); return; }
        if (e.target.closest('[data-r-arrange]')) { autoArrangeAll(); return; }
        var tg = e.target.closest('[data-r-theme-go]'); if (tg) { planTheme(tg); return; }
        var du = e.target.closest('[data-dur]'); if (du) { setDur(du.closest('[data-dur-k]').dataset.durK, +du.dataset.dur); return; }
    });
    $('[data-r-undo]').addEventListener('click', function () {
        if (!R || !R.history.length) return;
        var s = JSON.parse(R.history.pop());
        R.days = s.days; R.d = s.d; R.reordered = false; if (s.visit) S.visit = s.visit; if (s.cm) S.cm = s.cm;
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
            if (S.theme) ok = ok.filter(function (f) { return inTheme(f.c); }).concat(ok.filter(function (f) { return !inTheme(f.c); }));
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
        if (S.origin) h += '<li class="tw-legs__trip">' + PI.home + '<span>From ' + esc(S.origin.n) + ' to ' + esc(R.start.n) + ', ' + esc(label(arriveLeg())) + (S.arrive.count ? '' : ' (not counted)') + '</span></li>';
        R.days.forEach(function (d, di) {
            var col = COLORS[di % COLORS.length], today = di === R.d;
            var start = dayStart(di).n;
            var over = (d.stops.length || homeDay(di)) ? dayUsed(d, di) - D.budget : 0;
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
            if (homeDay(di) && (d.night || today)) h += '<li class="tw-legs__trip">' + PI.home + '<span>Then home to ' + esc(S.origin.n) + ', ' + esc(label(homeMin(di, d.stops))) + '</span></li>';
            else if (d.night && d.night !== 'home') h += '<li class="tw-legs__night">' + (d.moved ? 'Overnight in ' : 'Back to ') + esc(d.night) + '</li>';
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
    function autoArrangeAll(btn, extra) {
        var keys = []; R.days.forEach(function (d) { keys = keys.concat(d.stops); });
        (extra || []).forEach(function (k) { if (keys.indexOf(k) === -1) keys.push(k); });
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
                // the server does not know the local businesses: each goes back in next to its nearest stop
                keys.filter(function (k) { return D.byKey[k] && D.byKey[k].biz; }).forEach(function (k) {
                    var c = D.byKey[k], best = null;
                    R.days.forEach(function (d, di) {
                        d.stops.forEach(function (s, si) {
                            var o = D.byKey[s]; if (!o || !o.ll || o.biz) return;
                            var dk = km(c.ll, o.ll); if (!best || dk < best[0]) best = [dk, di, si];
                        });
                    });
                    if (best) R.days[best[1]].stops.splice(best[2] + 1, 0, k);
                    else if (R.days.length) R.days[0].stops.push(k);
                });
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
                if (S.step === ST.preview) refreshPreview();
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
            else if (d.night && d.night !== 'home' && d.stops.length && cur !== home) {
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
        if (!R || !R.start) { go(ST.route); return; }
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
        if (R.days[di] && R.days[di].night === 'home' && homeDay(di)) return '';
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
            var i = (S.stay || {})[di], nt = nightOf(di); if (i == null || !nt || homeDay(di)) return;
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
    function tlabel(c) { return (c.kind === 'eat' || c.kind === 'food') ? 'Food stop' : (c.type_label || 'Place'); }
    function itinerary() {
        // every day of the trip gets a list, so a stop can be dragged into a free day too
        while (R.days.length < S.days) R.days.push(newDay());
        var commute = S.transport === 'commute', tipped = {};
        var h = '<div class="tw-plan__bar"><div class="tw-plan__intro"><h3>Your days</h3><p>Drag a card to change the order or move it to another day. Use <b>&minus;</b> and <b>+</b> for the time there.' + (commute ? ' Tap the rides between two stops to pick how you get there, step by step.' : '') + '</p></div>'
            + '<div class="tw-plan__tools"><button type="button" class="tw-plan__undo" data-p-undo' + (R.history.length ? '' : ' hidden') + '>' + PI.undo + 'Undo</button>'
            + '<button type="button" class="tw-plan__auto" data-p-arrange title="Group nearby places on the same day, each day in the order with the least travel">' + PI.spark + '<span>Auto-arrange</span></button></div></div>'
            + '<div class="tw-plan__days">';
        R.days.forEach(function (d, di) {
            var col = COLORS[di % COLORS.length], t0 = (START_HOUR[S.pace] || 8) * 60, t = t0, drive = 0;
            var first = di === 0 && !!S.origin, last = di === S.days - 1 && !!S.origin, home = homeDay(di);
            if (first && S.arrive.count) t += arriveLeg();
            var startPt = dayStart(di), from = startPt.n, towns = [], cards = '', prev = startPt;
            d.stops.forEach(function (k) { var c = D.byKey[k]; if (c && towns.indexOf(c.place) === -1) towns.push(c.place); });
            d.stops.forEach(function (k, si) {
                var c = D.byKey[k]; if (!c) return;
                var l = d.legs[si] || [0, 'drive'], ty = typeOf(c), pt = ptOf(k);
                drive += l[0]; t += l[0];
                var a = t; t += vis(k);
                cards += '<li class="tw-pstop' + (PFLASH === k ? ' is-flash' : '') + '" data-stop-k="' + esc(k) + '" data-seg-row="' + di + '-' + esc(k) + '" style="--i:' + si + '">'
                    + (commute ? cmChip(prev.id + '>' + k, prev, pt, l, si === 0 ? from : null) : legChip(l, si === 0 ? from : null))
                    + '<div class="tw-pstop__card">'
                    + '<span class="tw-pstop__grip" title="Drag to move">' + PI.grip + '</span>'
                    + '<span class="tw-pstop__img tw-tone--' + ty[1] + '">' + (c.image ? '<img src="' + esc(c.image) + '" alt="" loading="lazy" draggable="false">' : typeIcon(c, 'tw-pstop__ph')) + '<b>' + (si + 1) + '</b></span>'
                    + '<span class="tw-pstop__body"><span class="tw-pstop__time">' + clock(a) + ' to ' + clock(t) + '</span>'
                    + '<strong>' + esc(c.title) + '</strong>'
                    + '<span class="tw-pstop__meta tw-tone-ink--' + ty[1] + '">' + typeIcon(c, 'tw-ticon') + esc(tlabel(c)) + '<em>' + esc(c.place) + '</em></span>'
                    + ((c.kind === 'eat' || c.kind === 'food' || c.origin === 'thing') && c.where ? '<span class="tw-itin__where">' + esc(c.where) + '</span>' : '') + '</span>'
                    + '<span class="tw-pstop__side"><span class="tw-dur" data-dur-k="' + esc(k) + '"><button type="button" data-pdur="-1" aria-label="Less time at ' + esc(c.title) + '">&minus;</button><b title="Time at this stop">' + esc(short(vis(k))) + '</b><button type="button" data-pdur="1" aria-label="More time at ' + esc(c.title) + '">+</button></span>'
                    + '<button type="button" class="tw-pstop__x" data-p-remove="' + esc(k) + '" title="Take it out of the trip" aria-label="Remove ' + esc(c.title) + '">&times;</button></span>'
                    + '</div>' + foodTip(k, tipped) + '</li>';
                prev = pt;
            });
            var end = '';
            if (home) {
                end = tripBox('home', di) + '<div class="tw-pday__end is-home"><time>' + clock(t + homeMin(di, d.stops)) + '</time>' + PI.home + '<span>Home in <b>' + esc(S.origin.n) + '</b></span></div>';
            } else if (d.stops.length) {
                if (d.moved) end = '<div class="tw-pday__end is-night"><time>' + clock(t) + '</time>' + PI.moon + '<span>Overnight in <b>' + esc(d.night) + '</b></span></div>';
                else {
                    var bk = d.back || 0; drive += bk;
                    end = (bk > 10 ? legChip([bk, 'drive'], null, true) : '') + '<div class="tw-pday__end"><time>' + clock(t + bk) + '</time>' + PI.home + '<span>Back in <b>' + esc(d.night && d.night !== 'home' ? d.night : from) + '</b></span></div>';
                }
            }
            if (last && !home) end += tripBox('home', di);
            var used = dayUsed(d, di), over = used - D.budget, busy = used > 0, pct = Math.min(100, Math.round(used / D.budget * 100));
            var hrs = plural(S.hours, 'hour', 'hours');
            // the safety net: a day past the hours set is flagged, never blocked
            var warn = over > 0 && !d.long
                ? '<div class="tw-pday__warn" role="note"><p><b>Day ' + (di + 1) + ' runs ' + esc(short(over)) + ' past your ' + hrs + '.</b> That is your call: some places are worth seeing at night. Keep it as it is, or spread the stops over your days.</p>'
                  + '<div class="tw-pday__warnbtns"><button type="button" class="tw-soft" data-long-keep="' + di + '">Keep the long day</button><button type="button" class="tw-soft" data-p-arrange>Auto-arrange</button></div></div>'
                : '';
            var meter = busy ? '<div class="tw-pday__meter' + (over > 0 ? (d.long ? ' is-long' : ' is-over') : '') + '"><span><i style="width:' + pct + '%"></i></span><em>'
                + (over > 0 ? (d.long ? 'Long day you kept: ' + esc(short(over)) + ' past ' + hrs : esc(short(over)) + ' over a ' + hrs + ' day') : esc(short(used)) + ' of ' + esc(short(D.budget))) + '</em></div>' : '';
            var leave = '<div class="tw-pday__start"><time>' + clock(t0) + '</time>' + PI.home + '<span>Leave <b>' + esc(from) + '</b></span></div>';
            var startHtml = d.stops.length ? leave : '';
            if (first) {
                startHtml = S.arrive.count
                    ? '<div class="tw-pday__start"><time>' + clock(t0) + '</time>' + PI.home + '<span>Leave <b>' + esc(S.origin.n) + '</b></span></div>' + tripBox('arrive', di)
                      + '<div class="tw-pday__start is-arrive"><time>' + clock(t0 + arriveLeg()) + '</time>' + ICON.pin + '<span>Arrive in <b>' + esc(R.start.n) + '</b></span></div>'
                    : tripBox('arrive', di) + (d.stops.length ? leave : '');
            }
            var freeTxt = home ? 'A free morning around ' + esc(from) + ', then the trip home. Or drag a stop here.' : 'Rest, swim or wander around ' + esc(from) + '. Or drag a stop here.';
            h += '<section class="tw-pday' + (d.stops.length ? '' : ' is-free') + (over > 0 ? (d.long ? ' is-long' : ' is-over') : '') + '" style="--c:' + col + '" data-pday-card="' + di + '">'
                + '<header class="tw-pday__h"><span class="tw-pday__n">Day<b>' + (di + 1) + '</b></span>'
                + '<span class="tw-pday__t"><b>' + (towns.length ? esc(towns.slice(0, 2).join(' and ')) + (towns.length > 2 ? ' +' + (towns.length - 2) : '') : (home ? 'Heading home' : 'Free day')) + '</b>'
                + '<small>' + (d.stops.length ? plural(d.stops.length, 'stop', 'stops') + ' · ' + esc(short(drive)) + ' on the road' : freeTxt) + '</small></span>'
                + (d.long && over > 0 ? '<span class="tw-pday__chip">Long day</span>' : '')
                + (d.manual && d.stops.length > 1 ? '<button type="button" class="tw-pday__auto" data-p-auto="' + di + '" title="Put this day back in the order with the least travel">' + PI.spark + 'Shortest order</button>' : '')
                + '</header>'
                + meter + warn + startHtml
                + '<ol class="tw-pday__list" data-p-list="' + di + '">' + cards + '</ol>'
                + end + (d.stops.length ? stayRow(di) : '')
                + '</section>';
        });
        h += '</div>';
        R.tipped = tipped;
        $('[data-p-itin]').innerHTML = h;
        PFLASH = null;
        bindPlanSort();
    }

    // ---- getting around, ride by ride (the trip there and home, and every leg when commuting)
    function cmPoint(id) { if (id === 'O') return S.origin; if (id === 'S') return R.start; return D.byKey[id] ? ptOf(id) : null; }
    function cmPts(pair) { var ab = pair.split('>'), a = cmPoint(ab[0]), b = cmPoint(ab[1]); return a && b ? [a, b] : null; }
    function cmSteps(pair, a, b, kind) {
        var own = S.cm[pair]; if (own && own.steps && own.steps.length) return own.steps;
        var o = legOptions(a, b, a.n, b.n, kind)[0]; return o ? o.steps : [];
    }
    function cmClean(s) { return { m: CM[s.m] ? s.m : 'other', t: String(s.t || '').slice(0, 160), min: Math.max(0, Math.min(2880, Math.round(+s.min || 0))) }; }
    function cmBox(pair, a, b, kind, edit) {
        var opts = legOptions(a, b, a.n, b.n, kind), own = S.cm[pair], cur = own ? own.opt : (opts[0] ? opts[0].id : ''), steps = cmSteps(pair, a, b, kind);
        var curOpt = opts.filter(function (o) { return o.id === cur; })[0];
        var h = '<div class="tw-cm' + (edit ? ' is-edit' : '') + '" data-cm="' + esc(pair) + '">';
        if (opts.length > 1 || (own && own.opt === 'own')) {
            h += '<div class="tw-cm__opts" role="group" aria-label="Ways to get there">' + opts.map(function (o) {
                return '<button type="button" class="tw-cm__opt" data-cm-opt="' + esc(o.id) + '" aria-pressed="' + (cur === o.id) + '">' + esc(o.label) + '<small>' + esc(short(o.total)) + (o.rec ? ' · suggested' : '') + '</small></button>';
            }).join('') + (own && own.opt === 'own' ? '<span class="tw-cm__opt is-own" aria-pressed="true">Your steps<small>' + esc(short(stepsMin(steps))) + '</small></span>' : '') + '</div>';
        }
        h += '<ol class="tw-cm__steps">' + steps.map(function (s, i) {
            var mode = CM[s.m] || CM.other;
            if (!edit) return '<li class="tw-cm__step">' + cmIcon(s.m) + '<span>' + esc(s.t || mode.l) + '</span><em>' + esc(short(s.min || 0)) + '</em></li>';
            return '<li class="tw-cm__step is-edit">' + cmIcon(s.m)
                + '<select data-cm-mode="' + i + '" aria-label="Ride ' + (i + 1) + '">' + CM_ORDER.map(function (m) { return '<option value="' + m + '"' + (m === s.m ? ' selected' : '') + '>' + esc(CM[m].l) + '</option>'; }).join('') + '</select>'
                + '<input type="text" maxlength="160" data-cm-text="' + i + '" value="' + esc(s.t || '') + '" placeholder="Where to, or a note" aria-label="Step ' + (i + 1) + ': where to">'
                + '<span class="tw-dur"><button type="button" data-cm-min="' + i + '|-5" aria-label="5 minutes less">&minus;</button><b>' + esc(short(s.min || 0)) + '</b><button type="button" data-cm-min="' + i + '|5" aria-label="5 minutes more">+</button></span>'
                + '<button type="button" class="tw-cm__del" data-cm-del="' + i + '" aria-label="Remove step ' + (i + 1) + '"' + (steps.length < 2 ? ' disabled' : '') + '>&times;</button></li>';
        }).join('') + '</ol>'
            + '<div class="tw-cm__foot">' + (edit
                ? (steps.length < 10 ? '<button type="button" class="tw-soft" data-cm-add>' + ICON.plus + 'Add a step</button>' : '') + '<button type="button" class="tw-cm__done" data-cm-done>Done</button>'
                : '<button type="button" class="tw-cm__edit" data-cm-edit>Change the steps</button>')
            + '<span class="tw-cm__total">' + esc(label(stepsMin(steps))) + ' in all</span></div>'
            + (curOpt && curOpt.note && !(own && own.opt === 'own') ? '<p class="tw-cm__note">' + esc(curOpt.note) + '</p>' : '')
            + (edit ? '<p class="tw-cm__note">Times are estimates. Routes and schedules change, so ask at the terminal or check with locals before you go.</p>' : '')
            + '</div>';
        return h;
    }
    // between two stops when commuting: the rides in a row, tap to see and change them
    function cmChip(pair, a, b, l, from) {
        var steps = cmSteps(pair, a, b, 'leg'), open = S.cmOpen === pair;
        return '<button type="button" class="tw-pleg tw-pleg--cm' + (open ? ' is-open' : '') + '" data-cm-toggle="' + esc(pair) + '" aria-expanded="' + open + '">'
            + '<span class="tw-pleg__rides">' + steps.map(function (s) { return cmIcon(s.m); }).join('<i aria-hidden="true">›</i>') + '</span>'
            + '<span>' + esc(plural(steps.length, 'step', 'steps') + ', ' + short(l[0])) + (from ? ' from ' + esc(from) : '') + '</span><em>' + (open ? 'Close' : 'Steps') + '</em></button>'
            + (open ? cmBox(pair, a, b, 'leg', true) : '');
    }
    // the trip there (top of Day 1) and home (end of the last day)
    function tripBox(w, di) {
        var arrive = w === 'arrive', a = arrive ? S.origin : homeFrom(di, R.days[di].stops), b = arrive ? R.start : S.origin;
        var pair = a.id + '>' + b.id, on = arrive ? S.arrive.count : S.home.count;
        return '<div class="tw-pgo tw-pgo--' + w + (on ? '' : ' is-off') + '"><div class="tw-pgo__h">' + (arrive ? PI.plane : PI.home)
            + '<span><small>' + (arrive ? 'Getting there' : 'Heading home') + '</small><b>' + esc(a.n) + ' to ' + esc(b.n) + '</b></span><em>' + esc(label(leg(a, b)[0])) + '</em></div>'
            + cmBox(pair, a, b, w, S.cmOpen === pair)
            + '<label class="tw-pgo__count"><input type="checkbox" data-cm-count="' + w + '"' + (on ? ' checked' : '') + '> Count it in Day ' + (di + 1) + (on ? '' : ' (not counted now)') + '</label></div>';
    }
    function cmOwn(pair) {
        var own = S.cm[pair];
        if (own && own.opt === 'own') return own;
        var pp = cmPts(pair); if (!pp) return null;
        var steps = (own && own.steps) || ((legOptions(pp[0], pp[1], pp[0].n, pp[1].n, cmKind(pair))[0] || {}).steps || []);
        S.cm[pair] = { opt: 'own', steps: steps.map(cmClean), to: pair === 'O>S' ? R.start.k : undefined };
        return S.cm[pair];
    }
    function cmDayOf(pair) { var k = cmKind(pair); if (k === 'arrive') return 0; if (k === 'home') return S.days - 1; return dayOf(pair.split('>')[1]); }
    // a leg's rides changed: its day keeps its order (the rides belong to these two stops) and every time moves
    function cmChanged(pair) {
        var di = cmDayOf(pair);
        if (cmKind(pair) === 'leg' && di >= 0 && R.days[di].stops.length > 1) R.days[di].manual = true;
        settle(Math.max(0, di), null, true);
    }
    function cmPick(pair, id) {
        var pp = cmPts(pair); if (!pp) return;
        var o = legOptions(pp[0], pp[1], pp[0].n, pp[1].n, cmKind(pair)).filter(function (x) { return x.id === id; })[0]; if (!o) return;
        snapshot();
        S.cm[pair] = { opt: id, steps: o.steps.map(cmClean), to: pair === 'O>S' ? R.start.k : undefined };
        cmChanged(pair);
    }
    function cmEdit(pair, fn) { snapshot(); var own = cmOwn(pair); if (!own) return; fn(own.steps); cmChanged(pair); }

    // ---- a local dish near a stop, offered as a side trip
    function foodNear(k) {
        var c = D.byKey[k]; if (!c || c.kind === 'eat' || c.kind === 'food' || S.noTip[k]) return null;
        var taken = picked(), eaten = {}, best = null, bv = Infinity, p = ptOf(k);
        Object.keys(taken).forEach(function (x) { var y = D.byKey[x]; if (y && (y.kind === 'eat' || y.kind === 'food')) eaten[fold(y.title)] = true; });
        D.items.forEach(function (i) {
            if ((i.kind !== 'eat' && i.kind !== 'food') || taken[i.key] || !i.ll || S.noFood[fold(i.title)] || eaten[fold(i.title)]) return;
            var dk = i.town === c.town ? 0 : km(p.ll, i.ll);
            if (dk > 15 || (i.i || 'luzon') !== (c.i || 'luzon')) return;
            var v = dk + (i.kind === 'eat' ? 0 : 2);
            if (v < bv) { bv = v; best = i; }
        });
        return best;
    }
    // the time a food stop right after a stop adds to the day
    function foodExtra(fk, k) {
        var di = dayOf(k), d = R.days[di], at = d ? d.stops.indexOf(k) : -1, a = ptOf(k), f = ptOf(fk);
        var nx = d && at + 1 < d.stops.length ? ptOf(d.stops[at + 1]) : null;
        var add = leg(a, f)[0] + (nx ? leg(f, nx)[0] - leg(a, nx)[0] : 0);
        return Math.max(0, add) + vis(fk);
    }
    function foodTipInner(f, k) {
        var c = D.byKey[k], di = dayOf(k);
        return (f.image ? '<img class="tw-ftip__img" src="' + esc(f.image) + '" alt="" loading="lazy">' : '')
            + '<div class="tw-ftip__body"><p><b>Did you know?</b> You can eat <b>' + esc(f.title) + '</b> ' + (f.place === c.place ? 'in ' : 'nearby in ') + esc(f.place) + '. Add it to Day ' + (di + 1) + ' after ' + esc(c.title) + '?</p>'
            + (f.where ? '<small>Where: ' + esc(f.where) + '</small>' : '')
            + '<span class="tw-ftip__btns"><button type="button" class="tw-ftip__add" data-tip-add="' + esc(f.key) + '|' + esc(k) + '">' + ICON.plus + 'Add it, ' + esc(short(foodExtra(f.key, k))) + '</button>'
            + '<button type="button" class="tw-ftip__no" data-tip-no="' + esc(f.key) + '" data-tip-for="' + esc(k) + '">No thanks</button></span></div>';
    }
    function foodTip(k, tipped) {
        var f = foodNear(k); if (!f || tipped[fold(f.title)]) return '';
        tipped[fold(f.title)] = true;
        return '<div class="tw-ftip">' + foodTipInner(f, k) + '</div>';
    }
    // step 4: right after a stop is added
    function renderTip() {
        var box = $('[data-r-tip]'); if (!box) return;
        var k = R && R.tipFor, f = k && dayOf(k) !== -1 ? foodNear(k) : null;
        box.hidden = !f;
        box.innerHTML = f ? '<div class="tw-ftip is-r">' + foodTipInner(f, k) + '</div>' : '';
        return f;
    }
    function addFood(fk, k) {
        var di = dayOf(k); if (di < 0 || !D.byKey[fk]) return;
        snapshot();
        var d = R.days[di], at = d.stops.indexOf(k) + 1;
        d.stops = d.stops.slice(0, at).concat([fk], d.stops.slice(at));
        d.manual = true;
        R.tipFor = null;
        var msg = 'Added ' + esc(D.byKey[fk].title) + ' after ' + esc((D.byKey[k] || {}).title || 'that stop') + '. Tap Undo to take it out.';
        if (S.step === ST.preview) { settle(di, fk); hint(msg); return; }
        replanFrom(di); sync(); renderPick(); hint(msg);
    }

    // ---- a warning the traveler can override
    var ASK = null;
    function ask(title, msg, ok, okLabel, noLabel) {
        $('[data-ask-title]').textContent = title; $('[data-ask-msg]').innerHTML = msg;
        $('[data-ask-ok]').textContent = okLabel || 'Keep it'; $('[data-ask-no]').textContent = noLabel || 'Cancel';
        ASK = ok; $('[data-ask]').hidden = false;
        setTimeout(function () { $('[data-ask-ok]').focus(); }, 30);
    }
    function closeAsk() { $('[data-ask]').hidden = true; ASK = null; }
    $('[data-ask-ok]').addEventListener('click', function () { var f = ASK; closeAsk(); if (f) f(); });
    $('[data-ask-no]').addEventListener('click', closeAsk);
    $('[data-ask]').addEventListener('click', function (e) { if (e.target === this) closeAsk(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !$('[data-ask]').hidden) closeAsk(); });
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
    function settle(fromDay, flashKey, quiet) {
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
        if (quiet) { itinerary(); foods(); chrome(); return; }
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
        if (!stops) { setNext(false); hint('No stops left. Go back to add some, or tap Undo.'); }
        else chrome();
        if (!GM.state || GM.state === 'off' || GM.state === 'failed' || !R.days[GDAY] || !R.days[GDAY].stops.length) {
            GDAY = 0; for (var i = 0; i < R.days.length; i++) if (R.days[i].stops.length) { GDAY = i; break; }
        }
        clearTimeout(PREPLAY);
        PREPLAY = setTimeout(function () { if (S.step === ST.preview) showView(VIEW); }, reduce ? 0 : 450);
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
        R.days.forEach(function (d) { d.stops.forEach(function (k) { var c = D.byKey[k]; if (c) { towns[c.town] = true; stops.push(c); if (c.kind === 'eat' || c.kind === 'food') eaten[fold(c.title)] = true; } }); });
        var list = D.items.filter(function (i) {
            if (i.kind !== 'food' || !i.image || eaten[fold(i.title)] || (R.tipped || {})[fold(i.title)]) return false;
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
        if (!R) return;
        var ta = e.target.closest('[data-tip-add]'); if (ta) { var tp = ta.dataset.tipAdd.split('|'); addFood(tp[0], tp[1]); return; }
        var tn = e.target.closest('[data-tip-no]'); if (tn) {
            var fi = D.byKey[tn.dataset.tipNo]; if (fi) S.noFood[fold(fi.title)] = true;
            if (tn.dataset.tipFor) S.noTip[tn.dataset.tipFor] = true;
            R.tipFor = null;
            if (S.step === ST.preview) { itinerary(); foods(); } else renderTip();
            return;
        }
        if (S.step !== ST.preview) return;
        var lk = e.target.closest('[data-long-keep]'); if (lk) { var ld = R.days[+lk.dataset.longKeep]; if (ld) ld.long = true; itinerary(); hint('Kept. A long day is fine when the place is worth it; leave a little room for the trip back.'); return; }
        var tg = e.target.closest('[data-cm-toggle]'); if (tg) { S.cmOpen = S.cmOpen === tg.dataset.cmToggle ? null : tg.dataset.cmToggle; itinerary(); return; }
        var cmb = e.target.closest('[data-cm]'); if (cmb) {
            var pair = cmb.dataset.cm;
            if (e.target.closest('[data-cm-edit]')) { S.cmOpen = pair; itinerary(); return; }
            if (e.target.closest('[data-cm-done]')) { S.cmOpen = null; itinerary(); return; }
            var op = e.target.closest('[data-cm-opt]'); if (op) { cmPick(pair, op.dataset.cmOpt); return; }
            var mn = e.target.closest('[data-cm-min]'); if (mn) { var q = mn.dataset.cmMin.split('|'); cmEdit(pair, function (st) { var x = st[+q[0]]; if (x) x.min = Math.max(0, Math.min(1440, (+x.min || 0) + +q[1])); }); return; }
            var dl = e.target.closest('[data-cm-del]'); if (dl) { cmEdit(pair, function (st) { if (st.length > 1) st.splice(+dl.dataset.cmDel, 1); }); return; }
            if (e.target.closest('[data-cm-add]')) { cmEdit(pair, function (st) { if (st.length < 10) st.push({ m: 'tricycle', t: '', min: 15 }); }); return; }
        }
    });
    root.addEventListener('change', function (e) {
        if (!R || S.step !== ST.preview) return;
        var cc = e.target.closest('[data-cm-count]'); if (cc) {
            if (cc.dataset.cmCount === 'arrive') S.arrive.count = cc.checked;
            else {
                S.home.count = cc.checked;
                var ld = R.days[S.days - 1]; if (ld && cc.checked) { ld.moved = false; ld.nightPt = null; ld.night = 'home'; }
            }
            settle(0, null, true);
            return;
        }
        var cmb = e.target.closest('[data-cm]'); if (!cmb) return;
        var pair = cmb.dataset.cm;
        if (e.target.matches('[data-cm-mode]')) {
            var i = +e.target.dataset.cmMode, m = e.target.value;
            cmEdit(pair, function (st) { if (st[i] && CM[m]) st[i].m = m; });
            return;
        }
        if (e.target.matches('[data-cm-text]')) { var own = cmOwn(pair), j = +e.target.dataset.cmText; if (own && own.steps[j]) own.steps[j].t = e.target.value.trim().slice(0, 160); }
    });
    root.addEventListener('click', function (e) {
        if (S.step === ST.preview && R) {
            if (e.target.closest('[data-p-undo]')) {
                if (!R.history.length) return;
                var st = JSON.parse(R.history.pop());
                R.days = st.days; R.d = Math.min(st.d, R.days.length - 1); R.reordered = false; if (st.visit) S.visit = st.visit; if (st.cm) S.cm = st.cm;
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
        if (S.step !== ST.preview) return;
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
            if (S.step !== ST.preview || VIEW !== 'anim' || (GM.state !== 'off' && GM.state !== 'failed')) return;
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
        if (S.step === ST.preview && VIEW === 'anim') showView('anim');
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
    function tripOut(w) {
        var li = Math.min(S.days, R.days.length) - 1;
        var a = w === 'arrive' ? S.origin : homeFrom(li, R.days[li].stops), b = w === 'arrive' ? R.start : S.origin;
        var pair = a.id + '>' + b.id, own = S.cm[pair], opts = legOptions(a, b, a.n, b.n, w);
        var chosen = own ? opts.filter(function (o) { return o.id === own.opt; })[0] : opts[0];
        return { count: w === 'arrive' ? !!S.arrive.count : !!S.home.count, label: own && own.opt === 'own' ? 'Your own steps' : (chosen ? chosen.label : ''),
                 steps: cmSteps(pair, a, b, w).slice(0, 10).map(cmClean) };
    }
    function commuteOut() {
        var out = {};
        if (S.transport !== 'commute') return out;
        R.days.forEach(function (d, di) {
            var prev = dayStart(di);
            d.stops.forEach(function (k) {
                if (!D.byKey[k]) return;
                var b = ptOf(k), steps = cmSteps(prev.id + '>' + k, prev, b, 'leg');
                if (steps.length) out[k] = { from: prev.id === 'S' ? 'start' : String(prev.id).slice(0, 20), steps: steps.slice(0, 10).map(function (s) { var c = cmClean(s); c.min = Math.min(1440, c.min); return c; }) };
                prev = b;
            });
        });
        return out;
    }
    function create(sure) {
        if (!R || S.busy) return;
        // the safety net: days past the hours set are named once; the traveler can keep them
        var longs = [];
        R.days.forEach(function (d, i) { if (!d.long && dayUsed(d, i) > D.budget) longs.push(i); });
        if (!sure && longs.length) {
            var names = longs.map(function (i) { return 'Day ' + (i + 1); }), list = names.length > 1 ? names.slice(0, -1).join(', ') + ' and ' + names[names.length - 1] : names[0];
            ask('Long days in your trip', '<b>' + esc(list) + '</b> ' + (longs.length > 1 ? 'run' : 'runs') + ' past the ' + plural(S.hours, 'hour', 'hours') + ' a day you set. Keep ' + (longs.length > 1 ? 'them' : 'it') + ' if you want (some places are good at night), or go back and move a stop or two.',
                function () { longs.forEach(function (i) { R.days[i].long = true; }); create(true); }, 'Create it anyway', 'Go back');
            return;
        }
        S.busy = true; chrome();
        var overlay = $('[data-build]'), stepEl = $('[data-build-step]');
        var lines = ['Saving your stops in order', 'Adding the travel times', 'Marking where you sleep', 'Putting your days together'], li = 0;
        overlay.hidden = false;
        var spin = setInterval(function () { li = (li + 1) % lines.length; stepEl.style.opacity = 0; setTimeout(function () { stepEl.textContent = lines[li]; stepEl.style.opacity = 1; }, 200); }, 900);
        var started = Date.now(), title = ($('[data-step="' + ST.preview + '"] [data-title]').value || '').trim() || defaultTitle();
        var body = { prov: S.prov, base: R.start.k, days: S.days, pace: S.pace, transport: S.transport, interests: S.interests, title: title,
                     route: R.days.map(function (d) { return { stops: d.stops, night: d.night, moved: !!d.moved }; }),
                     visits: routeVisits(), stays: chosenStays(), foods: S.foods, start_date: (!S.flexible && S.date) ? S.date : null, travelers: S.who || null,
                     hours: S.hours, long: R.days.map(function (d, i) { return d.long && dayUsed(d, i) > D.budget ? i : -1; }).filter(function (i) { return i >= 0; }) };
        if (S.origin) { body.origin = S.origin.k; body.arrive = tripOut('arrive'); body.home = tripOut('home'); }
        if (S.theme) body.theme = { kind: S.theme.kind, slug: S.theme.slug || null };
        var cmo = commuteOut(); if (Object.keys(cmo).length) body.commute = cmo;
        if (month()) body.month = month();
        fetch(root.dataset.store, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
            .then(function (r) { return r.json().then(function (d) { if (!r.ok) throw d; return d; }); })
            .then(function (d) {
                // signed out: the plan is kept while they make an account or sign in, and the trip is created (and counted) after that
                if (d.signup) {
                    window.addEventListener('pageshow', function () { clearInterval(spin); overlay.hidden = true; S.busy = false; chrome(); }, { once: true });
                    location.href = d.redirect; return;
                }
                if (window.rgTrack) window.rgTrack('trip_created', S.prov, S.days); if (window.rgGtag) window.rgGtag('trip_created'); else if (window.gtag) window.gtag('event', 'trip_created'); setTimeout(function () { location.href = d.redirect; }, Math.max(0, (reduce ? 300 : 1900) - (Date.now() - started))); })
            .catch(function (err) {
                clearInterval(spin); overlay.hidden = true; S.busy = false; chrome();
                hint('<span style="color:#fca5a5;font-weight:700">' + esc((err && err.message) || 'Could not create the trip. Please try again.') + '</span>');
            });
    }

    // a link from a guide: "?trail=slug&prov=Cavite" (a history trail's plan card), "?hero=slug&prov=",
    // "?kind=markers&prov=", or "?prov=Cavite&interest=culture" (a fiesta, a Things to Do item): the kind of
    // trip, its province and interest are picked; the traveler still starts at step 1 to see them
    (function () {
        var q = new URLSearchParams(location.search), pv = q.get('prov'), it = q.get('interest'), tr = q.get('trail'), hr = q.get('hero'), kd = q.get('kind');
        if (tr && trailBy[tr] && $('[data-kind="trail"]')) { pickKind('trail', false); pickSlug(tr, pv, false); return; }
        if (hr && heroBy[hr] && $('[data-kind="hero"]')) { pickKind('hero', false); pickSlug(hr, pv, false); return; }
        if (kd === 'markers' && $('[data-kind="markers"]')) { pickKind('markers', false); if (pv) pickProv(pv, false); return; }
        if (pv) $$('[data-dest]').forEach(function (b) { if (b.dataset.dest === pv) { b.setAttribute('aria-pressed', 'true'); S.prov = pv; } });
        if (S.prov && q.get('town')) { S.town = q.get('town').slice(0, 80); S.townProv = S.prov; }
        if (it && LABELS[it]) toggleInterest(it, true);
        var k = kd && KIND_NAME[kd] && !FIXED[kd] ? kd : ({ food: 'food', beaches: 'beaches', nature: 'nature' })[it];
        if (k || pv || it) pickKind(k || 'custom', false);
    })();
    chrome();
})();
</script>
