{{-- "Save to trip" on public pages: a small + button on spot, attraction and food cards, and the
     page's own "Save to trip" action (href="#save-trip"). Signed-in users pick a trip (or start one);
     everyone else goes to sign in and comes back to the same page. --}}
@php
    $stLogin = route('dashboard.trips.return', ['to' => request()->getRequestUri()]);
@endphp
<style>
    .st-btn { position: absolute; right: .7rem; top: .7rem; z-index: 3; display: inline-flex; align-items: center; gap: .3rem; border-radius: 999px; padding: .35rem .7rem; font: 700 .75rem/1 Inter, sans-serif; color: #0b1b2b; background: rgba(255,255,255,.94); box-shadow: 0 6px 16px -8px rgba(0,0,0,.45); border: 0; cursor: pointer; }
    .st-btn:hover { background: #fff; color: #d9462a; }
    .st-btn svg { width: .85rem; height: .85rem; }
    .st-btn.is-saved { background: #047857; color: #fff; }
    .st-pop { position: fixed; z-index: 90; width: 17rem; max-width: calc(100vw - 2rem); border-radius: 1rem; background: #fff; box-shadow: 0 24px 60px -20px rgba(11,27,43,.5); border: 1px solid #e3e9f0; padding: .6rem; font: 500 .88rem/1.35 Inter, sans-serif; color: #0b1b2b; }
    .st-pop p { margin: .2rem .4rem .5rem; font-size: .72rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #64748b; }
    .st-pop button { display: block; width: 100%; text-align: left; border: 0; background: none; border-radius: .6rem; padding: .55rem .6rem; cursor: pointer; color: inherit; font: inherit; }
    .st-pop button:hover { background: #f1f5f9; }
    .st-pop .st-new { color: #d9462a; font-weight: 700; }
    .st-toast { position: fixed; left: 50%; bottom: 1.5rem; transform: translateX(-50%); z-index: 95; background: #0b1b2b; color: #fff; border-radius: 999px; padding: .75rem 1.1rem; font: 600 .9rem/1.2 Inter, sans-serif; box-shadow: 0 18px 40px -16px rgba(0,0,0,.6); }
    .st-toast a { color: #ffc74a; margin-left: .6rem; text-decoration: underline; }
    @media print { .st-btn { display: none; } }
</style>
<script>
(function () {
    var AUTH = {{ auth()->check() ? 'true' : 'false' }};
    var LOGIN = @json($stLogin), MINE = @json(route('dashboard.trips.mine')), ADD = @json(route('dashboard.trips.quick-add'));
    var metaPlace = document.querySelector('meta[name="rg-place"]');
    var PLACE = metaPlace ? metaPlace.content : '', PROV = metaPlace ? (metaPlace.getAttribute('data-province') || '') : '';
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>';
    var cards = [
        ['.gh-spot', '.gh-spot__name', '.gh-spot__img', 'place'],
        ['.gx-spot', '.gx-spot__name', '.gx-spot__img', 'place'],
        ['.gh-food', '.gh-food__name', '.gh-food__img', 'food'],
    ];
    cards.forEach(function (c) {
        document.querySelectorAll(c[0]).forEach(function (card) {
            var name = card.querySelector(c[1]); if (!name) return;
            var host = card.querySelector(c[2]) || card;
            if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
            var img = card.querySelector('img');
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'st-btn'; b.innerHTML = ICON + 'Save';
            b.dataset.payload = JSON.stringify({ kind: c[3], title: name.textContent.trim(), place: PLACE || null, province: PROV || null,
                url: location.pathname, image: img ? (img.getAttribute('src') || '').replace(/^https?:\/\/[^/]+(\/storage\/)/, '$1') : null, source_type: 'custom' });
            host.appendChild(b);
        });
    });
    // the page itself (hero action "Save to trip")
    document.querySelectorAll('a[href="#save-trip"]').forEach(function (a) {
        // the page photo itself (rg-photo), not its 1200 x 630 share card (og:image)
        var h1 = document.querySelector('h1'), og = document.querySelector('meta[name="rg-photo"]') || document.querySelector('meta[property="og:image"]');
        // a page can name what it is (a local business page: data-source-type="business" data-source-id="12")
        var sid = parseInt(a.getAttribute('data-source-id') || '', 10);
        a.dataset.payload = JSON.stringify({ kind: a.getAttribute('data-kind') || 'guide', title: (h1 ? h1.textContent : document.title).trim().slice(0, 200), place: PLACE || null, province: PROV || null,
            url: location.pathname, image: og && og.content ? og.content.replace(/^https?:\/\/[^/]+(\/storage\/)/, '$1') : null,
            source_type: a.getAttribute('data-source-type') || 'custom', source_id: sid > 0 ? sid : null });
    });

    var pop = null;
    function close() { if (pop) { pop.remove(); pop = null; } }
    function toast(html) {
        var t = document.createElement('div'); t.className = 'st-toast'; t.innerHTML = html; document.body.appendChild(t);
        setTimeout(function () { t.remove(); }, 5000);
    }
    function save(btn, payload, tripId) {
        close();
        payload.trip_id = tripId;
        fetch(ADD, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '' }, body: JSON.stringify(payload) })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (res) {
                if (btn.classList.contains('st-btn')) { btn.classList.add('is-saved'); btn.innerHTML = 'Saved'; }
                if (window.rgTrack) window.rgTrack('save_to_trip', payload.title || '');
                var t = document.createElement('span'); t.textContent = 'Saved to ' + res.trip.title;
                toast(t.outerHTML + '<a href="' + res.trip.url + '">View trip</a>');
            })
            .catch(function () { toast('Could not save. Please try again.'); });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.st-btn, a[href="#save-trip"]');
        if (!btn) { if (pop && !e.target.closest('.st-pop')) close(); return; }
        e.preventDefault(); e.stopPropagation();
        if (!AUTH) { location.href = LOGIN; return; }
        var payload = JSON.parse(btn.dataset.payload || '{}');
        fetch(MINE, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
            close();
            pop = document.createElement('div'); pop.className = 'st-pop';
            var html = '<p>Save to</p>';
            (d.trips || []).forEach(function (t) { html += '<button type="button" data-trip="' + t.id + '"></button>'; });
            html += '<button type="button" class="st-new" data-trip="new">+ New trip' + (PLACE ? ' to ' : '') + '</button>';
            pop.innerHTML = html;
            (d.trips || []).forEach(function (t, i) { pop.querySelectorAll('[data-trip]')[i].textContent = t.title; });
            if (PLACE) pop.querySelector('.st-new').textContent = '+ New trip to ' + PLACE;
            document.body.appendChild(pop);
            var r = btn.getBoundingClientRect(), w = pop.offsetWidth, h = pop.offsetHeight;
            pop.style.left = Math.max(12, Math.min(window.innerWidth - w - 12, r.right - w)) + 'px';
            pop.style.top = (r.bottom + h + 12 < window.innerHeight ? r.bottom + 8 : Math.max(12, r.top - h - 8)) + 'px';
            pop.addEventListener('click', function (ev) { var b = ev.target.closest('[data-trip]'); if (b) save(btn, payload, b.dataset.trip); });
        });
    });
    window.addEventListener('scroll', close, { passive: true });
})();
</script>
