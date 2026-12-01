<script>
(function () {
    var root = document.querySelector('[data-tw]');
    if (!root) return;
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var LABELS = { beaches: 'Beaches', nature: 'Nature', heritage: 'Heritage', food: 'Food', culture: 'Culture', diving: 'Diving', family: 'Family', budget: 'Budget' };
    var ICON = {
        car: '<svg viewBox="0 0 24 24"><path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/><circle cx="7.5" cy="20" r=".5"/><circle cx="16.5" cy="20" r=".5"/></svg>',
        boat: '<svg viewBox="0 0 24 24"><path d="M3 17l2 3h14l2-3z"/><path d="M12 3v11M12 4l6 9h-6"/></svg>',
        pin: '<svg viewBox="0 0 24 24"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>',
        clock: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        plus: '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>'
    };
    var S = { step: 1, prov: null, days: 3, date: '', flexible: true, who: '', pace: 'balanced', interests: [], base: null,
              items: [], byKey: {}, picked: [], fit: null, tab: 'all', bases: [], titleTouched: false, busy: false };

    function $(s, el) { return (el || root).querySelector(s); }
    function $$(s, el) { return [].slice.call((el || root).querySelectorAll(s)); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
    function isPicked(k) { return S.picked.indexOf(k) !== -1; }
    function hint(t) { $('[data-hint]').textContent = t; }
    function month() { return (!S.flexible && S.date) ? +S.date.slice(5, 7) : null; }
    function baseName() { var b = S.bases.filter(function (x) { return x.k === S.base; })[0]; return b ? b.n : 'your base'; }
    function defaultTitle() { return plural(S.days, 'day', 'days') + ' in ' + S.prov; }

    // ------------------------------------------------------------ steps
    function go(n) {
        if (n === S.step) return;
        var cur = $('[data-step="' + S.step + '"]'), next = $('[data-step="' + n + '"]');
        cur.classList.add('is-leaving');
        setTimeout(function () {
            cur.hidden = true; cur.classList.remove('is-leaving', 'is-active');
            next.hidden = false; next.classList.add('is-active');
            var top = root.getBoundingClientRect().top + window.scrollY - 90;
            if (window.scrollY > top) window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
        }, reduce ? 0 : 200);
        S.step = n;
        if (n === 4) { if (!S.titleTouched) $('[data-title]').value = defaultTitle(); load(false); }
        if (n === 3 && S.who === 'Family with kids' && !S.interests.length) toggleInterest('family', true);
        chrome();
    }
    function chrome() {
        $$('[data-step-dot]').forEach(function (li) { var k = +li.dataset.stepDot; li.classList.toggle('is-on', k === S.step); li.classList.toggle('is-done', k < S.step); });
        $('[data-progress]').style.width = [0, 12, 40, 68, 100][S.step] + '%';
        $('[data-back]').hidden = S.step === 1;
        $('[data-fit-wrap]').hidden = S.step !== 4;
        $('[data-hint]').hidden = S.step === 4;
        $('[data-days-open]').hidden = S.step !== 4;
        if (S.step !== 4) $('[data-days-panel]').hidden = true;
        var next = $('[data-next]'), label = $('[data-next-label]');
        if (S.step === 1) { next.disabled = !S.prov; label.textContent = 'Next'; hint(S.prov ? S.prov + ' it is. Next: how long you are staying.' : 'Choose a destination to start.'); }
        if (S.step === 2) { next.disabled = false; label.textContent = 'Next'; hint(plural(S.days, 'day', 'days') + ' at a ' + S.pace + ' pace' + (S.who ? ', ' + S.who.toLowerCase() : '') + '.'); }
        if (S.step === 3) { next.disabled = false; label.textContent = S.interests.length ? 'Show my places' : 'Skip, show the best'; hint(S.interests.length ? S.interests.map(function (i) { return LABELS[i]; }).join(', ') : 'No preference: we will mix the best of everything.'); }
        if (S.step === 4) { next.disabled = !S.picked.length || S.busy; label.textContent = 'Create my trip'; }
        next.classList.toggle('is-ready', S.step === 4 && S.picked.length > 0);
        $$('[data-dest-name]').forEach(function (e) { e.textContent = S.prov || ''; });
    }
    $('[data-next]').addEventListener('click', function () { if (S.step < 4) go(S.step + 1); else create(); });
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
            if (S.prov !== btn.dataset.dest) { S.prov = btn.dataset.dest; S.base = null; S.picked = []; }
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
        if (!S.titleTouched && S.prov) $('[data-title]').value = defaultTitle();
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

    // ------------------------------------------------------------ 4. places
    var reqId = 0;
    function query() {
        var p = new URLSearchParams({ prov: S.prov, days: S.days, pace: S.pace });
        if (S.base) p.set('base', S.base);
        S.interests.forEach(function (i) { p.append('interests[]', i); });
        if (month()) p.set('month', month());
        return p;
    }
    function skeleton() {
        var h = '<div class="tw-skel">';
        for (var i = 0; i < 6; i++) h += '<div class="tw-skel__card" style="--i:' + i + '"><span></span><i></i><i></i><i></i></div>';
        $('[data-results]').innerHTML = h + '</div>';
    }
    function load(keepPicks) {
        var id = ++reqId;
        skeleton();
        $('[data-fit-msg]').textContent = 'Finding places that fit your days...';
        fetch(root.dataset.recommend + '?' + query(), { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) {
                if (id !== reqId) return;
                S.items = d.items; S.byKey = {};
                d.items.forEach(function (i) { S.byKey[i.key] = i; });
                S.bases = d.bases; S.base = d.base ? d.base.k : null;
                S.picked = keepPicks ? S.picked.filter(function (k) { return S.byKey[k]; }) : d.picks.slice();
                S.fit = keepPicks ? S.fit : d.fit;
                render();
                if (keepPicks) refit(); else drawFit();
            })
            .catch(function () {
                if (id !== reqId) return;
                $('[data-results]').innerHTML = '<p class="tw-empty">We could not load places just now. <button type="button" class="font-bold text-brand-700 underline" data-retry>Try again</button></p>';
                $('[data-retry]').addEventListener('click', function () { load(keepPicks); });
            });
    }

    var BANDS = [
        ['near', function () { return 'In and around ' + baseName(); }, 'Short hops from where you stay', '#34d399'],
        ['hour', function () { return 'About an hour away'; }, 'An easy half-day or a stop on the way', '#a3e635'],
        ['two', function () { return 'One to two hours away'; }, 'Worth a full day out', '#fbbf24'],
        ['far', function () { return 'A long way out'; }, 'Best with a night nearby; the plan moves your bed when it makes sense', '#fb923c'],
        ['water', function () { return 'Across the water'; }, 'Needs a boat or a flight', '#38bdf8']
    ];
    function card(i, n) {
        var on = isPicked(i.key);
        var how = i.from_label.indexOf('boat') !== -1 || i.from_label.indexOf('flight') !== -1 ? ICON.boat : (i.from_label === 'in town' ? ICON.pin : ICON.car);
        return '<article class="tw-card' + (on ? ' is-picked' : '') + '" data-key="' + esc(i.key) + '" data-kind="' + esc(i.kind) + '" data-tags="' + esc((i.tags || []).join(' ')) + '" style="--i:' + n + '">'
            + '<button type="button" class="tw-card__hit" aria-pressed="' + on + '" aria-label="' + (on ? 'Remove ' : 'Add ') + esc(i.title) + '"></button>'
            + '<div class="tw-card__img">' + (i.image ? '<img src="' + esc(i.image) + '" alt="" loading="lazy">' : '')
            + '<span class="tw-card__type">' + esc(i.type_label) + '</span>'
            + (i.kind !== 'stay' && i.from_label ? '<span class="tw-card__from">' + how + esc(i.from_label) + '</span>' : '') + '</div>'
            + '<span class="tw-card__add" aria-hidden="true">' + ICON.plus + '</span>'
            + '<div class="tw-card__body"><h4>' + esc(i.title) + '</h4><p class="tw-card__place">' + esc(i.place) + '</p>'
            + (i.blurb ? '<p class="tw-card__blurb">' + esc(i.blurb) + '</p>' : '')
            + '<div class="tw-card__meta">'
            + (i.visit_label ? '<span>' + ICON.clock + esc(i.visit_label) + '</span>' : '')
            + (i.when ? '<span class="tw-card__when">' + esc(i.when) + '</span>' : '')
            + (i.match || []).slice(0, 2).map(function (m) { return '<span class="tw-card__match">' + esc(LABELS[m] || m) + '</span>'; }).join('')
            + (i.url ? '<a class="tw-card__link" href="' + esc(i.url) + '" target="_blank" rel="noopener">Guide</a>' : '')
            + '</div></div></article>';
    }
    function group(title, sub, color, list, offset) {
        if (!list.length) return '';
        return '<section class="tw-group" data-group><div class="tw-group__head">' + (color ? '<span class="tw-dot" style="background:' + color + '"></span>' : '')
            + '<h3>' + esc(title) + '</h3><span>' + esc(sub) + '</span></div><div class="tw-cards">'
            + list.map(function (i, n) { return card(i, n + offset); }).join('') + '</div></section>';
    }
    function render() {
        // where you stay
        var wrap = $('[data-base-wrap]');
        wrap.hidden = S.bases.length < 2;
        $('[data-bases]').innerHTML = S.bases.map(function (b) { return '<button type="button" class="tw-chip' + (b.k === S.base ? ' is-on' : '') + '" data-base="' + esc(b.k) + '">' + esc(b.n) + '</button>'; }).join('');
        // tabs
        var counts = { all: S.items.length, picked: S.picked.length };
        ['beaches', 'nature', 'heritage', 'diving', 'family'].forEach(function (t) { counts[t] = S.items.filter(function (i) { return (i.tags || []).indexOf(t) !== -1 && i.kind === 'place'; }).length; });
        counts.food = S.items.filter(function (i) { return i.kind === 'food'; }).length;
        counts.festival = S.items.filter(function (i) { return i.kind === 'festival'; }).length;
        counts.stay = S.items.filter(function (i) { return i.kind === 'stay'; }).length;
        var tabs = [['all', 'All'], ['picked', 'Your picks'], ['beaches', 'Beaches'], ['nature', 'Nature'], ['heritage', 'Heritage'], ['diving', 'Diving'], ['family', 'Family'], ['food', 'Food'], ['festival', 'Festivals'], ['stay', 'Stays']];
        $('[data-tabs]').innerHTML = tabs.filter(function (t) { return t[0] === 'all' || t[0] === 'picked' || counts[t[0]] > 0; })
            .map(function (t) { return '<button type="button" role="tab" class="tw-tab' + (S.tab === t[0] ? ' is-on' : '') + '" data-tab="' + t[0] + '">' + t[1] + '<b data-count="' + t[0] + '">' + counts[t[0]] + '</b></button>'; }).join('');
        // groups
        var html = '', n = 0;
        BANDS.forEach(function (b) {
            var list = S.items.filter(function (i) { return i.kind === 'place' && i.band === b[0]; });
            html += group(b[1](), b[2], b[3], list, n); n += list.length;
        });
        var food = S.items.filter(function (i) { return i.kind === 'food'; });
        html += group('Local food to try', 'Dishes this province is known for', '', food, n); n += food.length;
        var fests = S.items.filter(function (i) { return i.kind === 'festival'; });
        html += group('Festivals', month() ? 'Ones in your travel month are marked first' : 'Pick a travel date to see which fall on your trip', '', fests, n); n += fests.length;
        var stays = S.items.filter(function (i) { return i.kind === 'stay'; });
        html += group('Places to stay', 'Listed with us; they do not count against your days', '', stays, n);
        $('[data-results]').innerHTML = html || '<p class="tw-empty">No places with checked photos here yet.</p>';
        applyTab();
        counter();
    }
    function applyTab() {
        $$('[data-tab]').forEach(function (t) { t.classList.toggle('is-on', t.dataset.tab === S.tab); });
        $$('.tw-card').forEach(function (c) {
            var show = S.tab === 'all' || (S.tab === 'picked' ? c.classList.contains('is-picked')
                : (S.tab === 'food' || S.tab === 'festival' || S.tab === 'stay') ? c.dataset.kind === S.tab
                : (c.dataset.kind === 'place' && (' ' + c.dataset.tags + ' ').indexOf(' ' + S.tab + ' ') !== -1));
            c.classList.toggle('is-hidden', !show);
        });
        $$('[data-group]').forEach(function (g) { g.hidden = !g.querySelector('.tw-card:not(.is-hidden)'); });
    }
    function counter() {
        var places = S.picked.filter(function (k) { return S.byKey[k] && S.byKey[k].kind !== 'stay'; }).length;
        $('[data-pick-count]').textContent = S.picked.length ? plural(S.picked.length, 'pick', 'picks') + ' for ' + plural(S.days, 'day', 'days') + ' in ' + S.prov : 'Your places in ' + S.prov;
        var c = $('[data-count="picked"]'); if (c) c.textContent = S.picked.length;
        chrome();
        return places;
    }
    $('[data-results]').addEventListener('click', function (e) {
        var hit = e.target.closest('.tw-card__hit'); if (!hit) return;
        var cardEl = hit.closest('.tw-card'), k = cardEl.dataset.key, on = !isPicked(k);
        S.picked = S.picked.filter(function (x) { return x !== k; });
        if (on) S.picked.push(k);
        cardEl.classList.toggle('is-picked', on);
        hit.setAttribute('aria-pressed', on); hit.setAttribute('aria-label', (on ? 'Remove ' : 'Add ') + S.byKey[k].title);
        cardEl.classList.remove('just-picked'); void cardEl.offsetWidth; cardEl.classList.add('just-picked');
        if (S.tab === 'picked' && !on) applyTab();
        counter(); refit();
    });
    root.addEventListener('click', function (e) {
        var t = e.target.closest('[data-tab]'); if (t) { S.tab = t.dataset.tab; applyTab(); return; }
        var b = e.target.closest('[data-base]'); if (b && b.dataset.base !== S.base) { S.base = b.dataset.base; load(true); return; }
        if (e.target.closest('[data-add-day]')) { setDays(S.days + 1); refit(); return; }
    });
    $('[data-title]').addEventListener('input', function () { S.titleTouched = true; });

    // ------------------------------------------------------------ does it fit?
    var fitTimer, fitId = 0;
    function refit() {
        clearTimeout(fitTimer);
        $('[data-fit-msg]').textContent = 'Checking travel times...';
        fitTimer = setTimeout(function () {
            var id = ++fitId;
            var body = { prov: S.prov, base: S.base, days: S.days, pace: S.pace, keys: S.picked.filter(function (k) { return S.byKey[k] && S.byKey[k].kind !== 'stay'; }) };
            fetch(root.dataset.fit, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (f) { if (id === fitId) { S.fit = f; drawFit(); } })
                .catch(function () { if (id === fitId) $('[data-fit-msg]').textContent = 'Could not check travel times. Your picks are kept.'; });
        }, 260);
    }
    function drawFit() {
        var f = S.fit, segs = '', msg = $('[data-fit-msg]');
        var plan = (f && f.plan) || [], budget = (f && f.budget) || 540;
        for (var d = 0; d < S.days; d++) {
            var used = plan[d] ? plan[d].used : 0, pct = Math.min(100, Math.round(used / budget * 100));
            segs += '<span class="tw-seg' + (pct > 92 ? ' is-long' : '') + '" title="Day ' + (d + 1) + '"><i style="width:0" data-w="' + pct + '"></i></span>';
        }
        var extra = f ? Math.max(0, f.need - S.days) : 0;
        for (var x = 0; x < extra; x++) segs += '<span class="tw-seg is-over" title="Does not fit"></span>';
        $('[data-segs]').innerHTML = segs;
        requestAnimationFrame(function () { $$('[data-w]').forEach(function (i) { i.style.width = i.dataset.w + '%'; }); });

        var places = S.picked.filter(function (k) { return S.byKey[k] && S.byKey[k].kind !== 'stay' && S.byKey[k].kind !== 'food'; }).length;
        var dishes = S.picked.filter(function (k) { return S.byKey[k] && S.byKey[k].kind === 'food'; }).length;
        if (!places) msg.innerHTML = 'Pick a few places to see how your days fill up.';
        else if (f && f.overflow.length) {
            msg.innerHTML = '<span class="is-warn">This needs about ' + f.need + ' days; you have ' + S.days + '.</span> '
                + plural(f.overflow.length, 'place does', 'places do') + ' not fit. Remove one, or <button type="button" data-add-day>add a day</button>.';
        } else if (f) {
            var free = S.days - plan.length, moved = plan.filter(function (p) { return p.moved; }).length;
            msg.innerHTML = '<b>' + plural(places, 'stop', 'stops') + '</b> fit in ' + plan.length + ' of ' + S.days + ' days · ' + esc(f.drive_label) + ' on the road'
                + (moved ? ' · ' + plural(moved, 'night', 'nights') + ' away from ' + esc(baseName()) : '')
                + (dishes ? ' · ' + plural(dishes, 'dish', 'dishes') + ' to try' : '')
                + (free > 0 ? ' · <b>' + plural(free, 'free day', 'free days') + '</b>, room for more' : '');
        }
        if (!$('[data-days-panel]').hidden) drawDays();
        chrome();
    }
    function drawDays() {
        var f = S.fit, plan = (f && f.plan) || [], panel = $('[data-days-panel]'), h = '';
        plan.forEach(function (p, d) {
            h += '<div class="tw-day"><h5>Day ' + (d + 1) + (p.towns.length ? ' · <span>' + esc(p.towns.slice(0, 2).join(' and ')) + '</span>' : '') + '</h5>'
                + '<p>' + esc(p.drive_label) + ' on the road</p><ol>'
                + p.stops.map(function (k) { return '<li>' + esc(S.byKey[k] ? S.byKey[k].title : '') + '</li>'; }).join('') + '</ol>'
                + (p.moved ? '<span class="tw-night">Stay overnight in ' + esc(p.night) + '</span>' : '') + '</div>';
        });
        for (var d = plan.length; d < S.days; d++) h += '<div class="tw-day"><h5>Day ' + (d + 1) + ' · <span>Free</span></h5><p>Rest, or add another place.</p></div>';
        if (f && f.overflow.length) h += '<div class="tw-day tw-day--over"><h5>Does not fit</h5><p>Needs another day or a shorter list.</p><ol>'
            + f.overflow.map(function (k) { return '<li>' + esc(S.byKey[k] ? S.byKey[k].title : '') + '</li>'; }).join('') + '</ol></div>';
        panel.innerHTML = h || '<p class="text-sm text-slate-500">Pick a few places first.</p>';
    }
    $('[data-days-open]').addEventListener('click', function () {
        var p = $('[data-days-panel]'); p.hidden = !p.hidden;
        this.textContent = p.hidden ? 'See the days' : 'Hide the days';
        if (!p.hidden) drawDays();
    });

    // ------------------------------------------------------------ create
    function create() {
        if (!S.picked.length || S.busy) return;
        S.busy = true; chrome();
        var overlay = $('[data-build]'), stepEl = $('[data-build-step]');
        var lines = ['Placing your stops by town', 'Checking the travel times', 'Choosing where you sleep each night', 'Putting the days in order'], li = 0;
        overlay.hidden = false;
        var spin = setInterval(function () { li = (li + 1) % lines.length; stepEl.style.opacity = 0; setTimeout(function () { stepEl.textContent = lines[li]; stepEl.style.opacity = 1; }, 200); }, 900);
        var started = Date.now();
        var body = { prov: S.prov, base: S.base, days: S.days, pace: S.pace, interests: S.interests, keys: S.picked,
                     title: $('[data-title]').value.trim() || defaultTitle(), start_date: (!S.flexible && S.date) ? S.date : null, travelers: S.who || null };
        if (month()) body.month = month();
        fetch(root.dataset.store, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
            .then(function (r) { return r.json().then(function (d) { if (!r.ok) throw d; return d; }); })
            .then(function (d) { setTimeout(function () { location.href = d.redirect; }, Math.max(0, (reduce ? 300 : 1900) - (Date.now() - started))); })
            .catch(function (err) {
                clearInterval(spin); overlay.hidden = true; S.busy = false; chrome();
                $('[data-fit-msg]').innerHTML = '<span class="is-warn">' + esc((err && err.message) || 'Could not create the trip. Please try again.') + '</span>';
            });
    }

    chrome();
})();
</script>
