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
                var li = ol.lastElementChild; li.classList.add('ring-2', 'ring-coral-400');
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

    // AI: show progress, a plan can take a minute
    var ai = document.querySelector('[data-ai-form]');
    if (ai) ai.addEventListener('submit', function () {
        var b = ai.querySelector('button'); b.disabled = true; b.classList.add('opacity-70');
        ai.querySelector('[data-ai-label]').textContent = 'Planning your days...';
    });
})();
</script>
