<script>
(function () {
    var root = document.querySelector('[data-trip]');
    if (!root) return;
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    function req(method, url, body) {
        return fetch(url, { method: method, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : null })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
    }
    function lists() { return [].slice.call(document.querySelectorAll('[data-day-list]')); }
    function saveOrder() {
        var order = [];
        lists().forEach(function (ol) {
            [].slice.call(ol.querySelectorAll(':scope > [data-item]')).forEach(function (li, i) { order.push({ id: +li.dataset.item, day: +ol.dataset.dayList, position: i + 1 }); });
        });
        refresh();
        if (typeof times === 'function') times();
        return req('POST', root.dataset.reorder, { order: order }).catch(function () { alert('Could not save the new order. Please reload the page.'); });
    }
    function refresh() {
        var n = document.querySelectorAll('[data-item]').length, c = document.querySelector('[data-te-count]');
        if (c) c.textContent = n + (n === 1 ? ' stop' : ' stops');
        document.querySelectorAll('[data-day-card]').forEach(function (card) {
            var link = card.querySelector('[data-route-link]'); if (!link) return;
            var stops = [].slice.call(card.querySelectorAll('[data-item]')).map(function (li) { return li.dataset.map; }).filter(Boolean);
            if (!stops.length) { link.style.display = 'none'; return; }
            link.style.display = '';
            if (stops.length === 1) { link.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(stops[0]); return; }
            var mid = stops.slice(1, -1).slice(0, 8);
            link.href = 'https://www.google.com/maps/dir/?api=1&origin=' + encodeURIComponent(stops[0]) + '&destination=' + encodeURIComponent(stops[stops.length - 1]) + (mid.length ? '&waypoints=' + encodeURIComponent(mid.join('|')) : '');
        });
        if (typeof times === 'function') times();
    }
    lists().forEach(function (ol) {
        Sortable.create(ol, { group: 'trip', handle: '[data-handle]', animation: 150, ghostClass: 'opacity-40', onEnd: saveOrder });
    });
    refresh();
    // full share link (the page may hold a root-relative one)
    var su = document.querySelector('[data-share-url]');
    if (su) su.value = new URL(su.value, location.origin).href;

    // remove, inline edits
    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]'); if (!btn) return;
        var li = btn.closest('[data-item]');
        req('DELETE', li.dataset.delete).then(function () { li.remove(); refresh(); });
    });
    var timers = {};
    root.addEventListener('input', function (e) {
        var f = e.target.closest('[data-field]'); if (!f) return;
        var li = f.closest('[data-item]'), key = li.dataset.item + f.dataset.field;
        // the time at a stop changes the day's hours right away
        if (f.dataset.field === 'visit_minutes') {
            li.dataset.visit = f.value ? f.value : (li.dataset.usual || li.dataset.visit);
            times();
        }
        clearTimeout(timers[key]);
        timers[key] = setTimeout(function () { var b = {}; b[f.dataset.field] = f.value; req('PATCH', li.dataset.update, b); }, 600);
    });

    // add from search results and suggestions
    function addPayload(payload, day) {
        payload.day = day || 0;
        return req('POST', root.dataset.items, payload).then(function (res) {
            var ol = document.querySelector('[data-day-list="' + payload.day + '"]');
            if (res.html && ol && !document.querySelector('[data-item="' + res.item.id + '"]')) {
                ol.insertAdjacentHTML('beforeend', res.html);
                var li = ol.lastElementChild; li.classList.add('ring-2', 'ring-coral-400', 'tp-new');
                if (typeof times === 'function') setTimeout(times, 0);
                setTimeout(function () { li.classList.remove('ring-2', 'ring-coral-400'); }, 1500);
            }
            refresh();
            return res;
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-add]'); if (!btn) return;
        var box = btn.closest('[data-result]'), payload = JSON.parse(box.getAttribute('data-result'));
        btn.disabled = true; btn.textContent = 'Adding';
        addPayload(payload, 0).then(function () { btn.textContent = 'Added'; btn.classList.remove('bg-ink-900'); btn.classList.add('bg-emerald-600'); })
            .catch(function () { btn.disabled = false; btn.textContent = 'Add'; });
    });

    // search our guides
    var input = document.querySelector('[data-search]'), out = document.querySelector('[data-results]'), t;
    if (input) input.addEventListener('input', function () {
        clearTimeout(t);
        var q = input.value.trim();
        if (q.length < 2) { out.innerHTML = ''; return; }
        t = setTimeout(function () {
            out.innerHTML = '<p class="text-xs text-slate-500 p-2">Searching...</p>';
            fetch(input.dataset.search + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
                .then(function (d) { out.innerHTML = d.html || '<p class="text-xs text-slate-500 p-2">No match in our guides yet. Use Add your own below.</p>'; });
        }, 300);
    });

    // add your own
    var custom = document.querySelector('[data-custom]');
    if (custom) custom.addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(custom);
        addPayload({ kind: fd.get('kind'), title: fd.get('title'), place: fd.get('place') || null, source_type: 'custom' }, +fd.get('day')).then(function () { custom.reset(); });
    });

    // ---------------------------------------------------------------- travel times
    var G = {};
    try { G = JSON.parse((document.getElementById('tripGeo') || {}).textContent || '{}'); } catch (e) { G = {}; }
    var K = G.k || { road: 1.35, kmh: 40, boat: 28, boatExtra: 60, fly: 350 };
    function km(a, b) {
        var p = Math.PI / 180, h = Math.pow(Math.sin((b[0] - a[0]) * p / 2), 2) + Math.cos(a[0] * p) * Math.cos(b[0] * p) * Math.pow(Math.sin((b[1] - a[1]) * p / 2), 2);
        return 2 * 6371 * Math.asin(Math.min(1, Math.sqrt(h)));
    }
    function r5(m) { return Math.max(5, Math.round(m / 5) * 5); }
    function leg(a, b) {
        if (!a || !b || !a.ll || !b.ll) return [30, 'drive'];
        var d = km(a.ll, b.ll);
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
    var CAR = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/></svg>';
    var BOAT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l2 3h14l2-3z"/><path d="M12 3v11M12 4l6 9h-6"/></svg>';
    function point(li) { var ll = (li.dataset.ll || '').split(',').map(Number); return ll.length === 2 && !isNaN(ll[0]) ? { ll: ll, i: li.dataset.isl || 'luzon', n: li.dataset.town || '' } : null; }
    // the rides picked in the builder for a leg (when commuting): shown while the stop still follows the same place
    var ICONS = G.icons || {};
    var RIDE = { walk: 'Walk', tricycle: 'Tricycle', habal: 'Habal-habal', jeepney: 'Jeepney', van: 'Van', bus: 'Bus', taxi: 'Taxi or Grab', train: 'Train', ferry: 'Ferry', bangka: 'Bangka', flight: 'Flight', car: 'Drive', moto: 'Motorbike', other: 'Other' };
    function svgOf(m) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (ICONS[m] || ICONS.other || '') + '</svg>'; }
    function cmSlot(slot, c, from, open) {
        slot.className = 'tp-leg is-cm';
        slot.innerHTML = '<details class="tp-cm"' + (open ? ' open' : '') + '><summary>' + c.steps.map(function (s) { return svgOf(s.m); }).join('<i aria-hidden="true">›</i>')
            + '<span>' + c.steps.length + (c.steps.length === 1 ? ' step, ' : ' steps, ') + label(+c.min || 0) + (from ? ' from ' + escH(from) : '') + '</span><b>Steps</b></summary>'
            + '<ol class="tp-cm__steps">' + c.steps.map(function (s) { return '<li>' + svgOf(s.m) + '<span>' + escH(s.t || RIDE[s.m] || 'Ride') + '</span><em>' + label(+s.min || 0).replace('about ', '') + '</em></li>'; }).join('') + '</ol></details>';
    }
    function times() {
        if (!G || !G.budget) return;
        var cm = G.commute || {}, hours = G.hours || Math.round(G.budget / 60), kept = G.long || [];
        document.querySelectorAll('[data-day-card]').forEach(function (card) {
            var d = +card.dataset.dayCard, start = (G.starts && G.starts[d]) || G.base, cur = start, used = 0, stops = 0, prevId = null;
            // the trip there counts in Day 1, the trip home in the last day (when the traveler said so)
            var arriveOn = d === 1 && G.arrive && G.arrive.count, homeOn = d === (G.days || 0) && G.home && G.home.count;
            if (arriveOn) used += +G.arrive.min || 0;
            card.querySelectorAll('[data-item]').forEach(function (li) {
                var slot = li.querySelector('[data-leg]'); if (!slot) return;
                var pt = point(li), kind = li.dataset.kind, wasOpen = !!slot.querySelector('details[open]');
                slot.hidden = true; slot.className = 'tp-leg';
                if (!pt || kind === 'note' || kind === 'stay') return;
                if (d === 0) {
                    if (G.base && G.base.ll) { var l0 = leg(G.base, pt); slot.innerHTML = (l0[1] === 'boat' ? BOAT : CAR) + (l0[0] <= 15 ? 'In ' + G.base.n : label(l0[0]) + ' from ' + G.base.n); slot.hidden = false; }
                    return;
                }
                if (kind === 'food') {
                    var here = [].some.call(card.querySelectorAll('[data-item]'), function (o) { return o !== li && o.dataset.kind !== 'food' && o.dataset.town === pt.n; });
                    slot.innerHTML = here ? 'Try it while you are in ' + pt.n : 'A ' + pt.n + ' specialty: look for it at markets and pasalubong shops';
                    slot.hidden = false; return;
                }
                var l = leg(cur, pt), c = cm[li.dataset.item];
                if (c && c.steps && c.steps.length && (c.from === 'start' ? stops === 0 : String(c.from) === String(prevId))) {
                    cmSlot(slot, c, cur === start && start ? start.n : null, wasOpen);
                    l = [+c.min || 0, 'cm'];
                } else {
                    slot.innerHTML = (l[1] === 'boat' || l[1] === 'flight' ? BOAT : CAR) + (l[0] <= 10 ? 'Short walk or ride' : label(l[0]) + (l[1] === 'boat' ? ' by boat' : '')) + (cur === start && start ? ' from ' + start.n : '');
                    if (l[1] === 'boat' || l[1] === 'flight') slot.classList.add('is-boat'); else if (l[0] > 120) slot.classList.add('is-far');
                }
                slot.hidden = false;
                used += l[0] + (+li.dataset.visit || 0); cur = pt; stops++; prevId = li.dataset.item;
            });
            var meter = card.querySelector('[data-meter]'); if (!meter) return;
            if (d === 0 || (!stops && !arriveOn && !homeOn)) { meter.hidden = true; return; }
            var back = homeOn || !stops ? 0 : leg(cur, start)[0], extra = homeOn ? (+G.home.min || 0) : (back > 150 ? 0 : back), total = used + extra;
            var over = total > G.budget * 1.08, keep = kept.indexOf(d) !== -1, pct = Math.min(100, Math.round(total / G.budget * 100));
            meter.hidden = false;
            meter.classList.toggle('is-long', !over && total > G.budget * .9);
            meter.classList.toggle('is-over', over && !keep);
            meter.classList.toggle('is-kept', over && keep);
            meter.querySelector('[data-meter-fill]').style.width = pct + '%';
            meter.querySelector('[data-meter-text]').textContent = over
                ? (keep ? 'A long day you chose to keep: ' + label(total) + ' with travel.' : 'A long day: ' + label(total) + ' with travel, past your ' + hours + ' hours. Fine if the place is worth it, or move a stop to another day.')
                : label(total).replace('about ', 'About ') + ' with travel' + (homeOn ? ', the trip home included' : (arriveOn ? ', the trip there included' : (back > 150 ? ', then stay nearby' : '')));
        });
    }
    times();

    // ---------------------------------------------------------------- recommendations
    var recs = document.querySelector('[data-recs]'), recItems = [], recTab = 'all';
    function escH(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function drawRecs() {
        var list = recs.querySelector('[data-rec-list]');
        var shown = recItems.filter(function (i) {
            if (recTab === 'all') return i.kind === 'place';
            if (recTab === 'near') return i.kind === 'place' && i.from <= 60;
            // a dish with a known place to get it shows once, as the food stop
            if (recTab === 'food') return i.kind === 'eat' || (i.kind === 'food' && !recItems.some(function (o) { return o.kind === 'eat' && o.title === i.title && o.place === i.place; }));
            return i.kind === recTab;
        }).slice(0, 24);
        list.innerHTML = shown.map(function (i, n) {
            return '<div class="tp-rec" data-rec="' + escH(i.key) + '" style="--i:' + n + '">' + (i.image ? '<img src="' + escH(i.image) + '" alt="" loading="lazy">' : '<span></span>')
                + '<div><strong>' + escH(i.title) + '</strong><small>' + escH(i.place) + (i.from_label ? ' · ' + escH(i.from_label) : '') + (i.visit_label ? ' · ' + escH(i.visit_label) : '') + '</small>' + (i.kind === 'eat' && i.where ? '<small class="tp-rec__where">Where: ' + escH(i.where) + '</small>' : '') + '</div>'
                + '<button type="button" data-rec-add aria-label="Add ' + escH(i.title) + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></button></div>';
        }).join('') || '<p class="text-xs text-slate-500 p-2">Nothing more to suggest here. Try another tab, or search below.</p>';
    }
    if (recs) {
        fetch(recs.dataset.url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
            recItems = d.items || [];
            var has = function (k) { return recItems.some(function (i) { return i.kind === k; }); };
            var tabs = [['all', 'For you'], ['near', 'Near your base']].concat(has('food') || has('eat') ? [['food', 'Food']] : []).concat(has('festival') ? [['festival', 'Festivals']] : []).concat(has('stay') ? [['stay', 'Stays']] : []);
            recs.querySelector('[data-rec-tabs]').innerHTML = tabs.map(function (t) { return '<button type="button" data-rec-tab="' + t[0] + '" class="' + (t[0] === recTab ? 'is-on' : '') + '">' + t[1] + '</button>'; }).join('');
            drawRecs();
        }).catch(function () { recs.querySelector('[data-rec-list]').innerHTML = '<p class="text-xs text-slate-500 p-2">Recommendations could not load. Search below instead.</p>'; });
        recs.addEventListener('click', function (e) {
            var t = e.target.closest('[data-rec-tab]');
            if (t) { recTab = t.dataset.recTab; recs.querySelectorAll('[data-rec-tab]').forEach(function (b) { b.classList.toggle('is-on', b === t); }); drawRecs(); return; }
            var btn = e.target.closest('[data-rec-add]'); if (!btn) return;
            var row = btn.closest('[data-rec]'), key = row.dataset.rec;
            btn.disabled = true;
            addPayload({ rec_key: key, rec_prov: recs.dataset.prov, kind: 'place', title: 'x' }, 0).then(function () {
                row.classList.add('is-added');
                btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
                recItems = recItems.filter(function (i) { return i.key !== key; });
                setTimeout(function () { row.style.transition = 'opacity .3s, transform .3s'; row.style.opacity = 0; row.style.transform = 'translateX(12px)'; setTimeout(drawRecs, 320); }, 900);
                var a = document.querySelector('[data-arrange-btn]'); if (a) a.classList.add('ring-4', 'ring-coral-100');
            }).catch(function () { btn.disabled = false; });
        });
    }

    // AI: show progress, a plan can take a minute
    var ai = document.querySelector('[data-ai-form]');
    if (ai) ai.addEventListener('submit', function () {
        var b = ai.querySelector('button'); b.disabled = true; b.classList.add('opacity-70');
        ai.querySelector('[data-ai-label]').textContent = 'Planning your days...';
    });
})();
</script>
