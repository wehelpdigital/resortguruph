/*
 * TouristGuidePh visitor behavior (first-party). See App\Support\Behavior.
 *
 * Per page view: engaged seconds (tab in front and someone active in the last 30 s), the deepest
 * scroll, the seconds spent on each section (by its h2), clicks (where on which element, for the
 * heatmaps) and key actions (search, plan a trip, outbound links...). Sent to RGBH.u at load, every
 * 15 engaged seconds and when the page is hidden. No cookies: a random visitor id in local storage,
 * a visit ends after 30 idle minutes. ?rg_notrack=1 stops it for this browser (?rg_notrack=0: back on).
 *
 * The actions also go to GA4 (gtag), Tag Manager (dataLayer) and Clarity when those are on the page,
 * except on member pages (RGBH.p).
 * window.rgTrack(name, label, value) records an action from any script.
 *
 * window.RGBH_LIB (sections, pathOf, resolve) is shared with rg-bh-heat.js, the heatmap view.
 */
(function () {
    'use strict';
    var W = window, D = document, C = W.RGBH || {};
    if (W.__rgbh) return;
    W.__rgbh = 1;

    // ------------------------------------------------------------ shared helpers

    /** Element path: from the nearest unique id (or body), tag.n = n-th child of that tag. */
    function pathOf(el) {
        var parts = [], n = el, depth = 0;
        for (; n && n.nodeType === 1 && depth < 30; n = n.parentElement, depth++) {
            if (n === D.body) { parts.unshift('body'); break; }
            if (n.id && /^[A-Za-z][\w-]{0,60}$/.test(n.id) && D.getElementById(n.id) === n) { parts.unshift('#' + n.id); break; }
            var tag = n.tagName.toLowerCase(), i = 1, s = n;
            if (!/^[a-z][a-z0-9-]*$/.test(tag)) return '';
            while ((s = s.previousElementSibling)) if (s.tagName === n.tagName) i++;
            parts.unshift(tag + (i > 1 ? '.' + i : ''));
        }
        if (!parts.length || (parts[0] !== 'body' && parts[0].charAt(0) !== '#')) return '';
        var p = parts.join('>');
        return p.length <= 255 ? p : '';
    }

    function resolve(p) {
        if (!p) return null;
        var parts = p.split('>'), first = parts.shift(), n;
        if (first === 'body') n = D.body;
        else if (first.charAt(0) === '#') n = D.getElementById(first.slice(1));
        for (var i = 0; n && i < parts.length; i++) {
            var m = /^([a-z][a-z0-9-]*)(?:\.(\d+))?$/.exec(parts[i]);
            if (!m) return null;
            var k = +(m[2] || 1), c = n.firstElementChild, hit = null;
            for (; c; c = c.nextElementSibling) {
                if (c.tagName.toLowerCase() === m[1] && --k === 0) { hit = c; break; }
            }
            n = hit;
        }
        return n || null;
    }

    function clean(s, len) { return String(s == null ? '' : s).replace(/\s+/g, ' ').trim().slice(0, len); }

    /** Sections of the page: "Top of page", then one per visible h2 of the main content, with document tops. */
    function sections() {
        var main = D.querySelector('main') || D.body, out = [{ label: 'Top of page', top: 0 }], seen = {};
        var hs = main.querySelectorAll('h2');
        for (var i = 0; i < hs.length && out.length < 40; i++) {
            var h = hs[i];
            if (h.closest('header,footer,nav,aside,dialog,[aria-hidden="true"],[hidden],[data-rg-no-section]')) continue;
            var r = h.getBoundingClientRect();
            if (!r.width && !r.height) continue;
            var label = clean(h.textContent, 80);
            if (!label) continue;
            if (seen[label]) { seen[label]++; label = label.slice(0, 74) + ' (' + seen[label] + ')'; } else seen[label] = 1;
            out.push({ label: label, top: Math.max(0, Math.round(r.top + W.scrollY - 8)) });
        }
        out.sort(function (a, b) { return a.top - b.top; });
        return out;
    }

    function docH() { return Math.max(D.documentElement.scrollHeight, D.body ? D.body.scrollHeight : 0); }

    W.RGBH_LIB = { pathOf: pathOf, resolve: resolve, sections: sections, docH: docH };

    // ------------------------------------------------------------ actions (also forwarded to GA4 / GTM / Clarity)

    var evQ = [], flushSoon = null, recording = false;

    function forward(name, label, value) {
        // member pages: headings and labels can hold a name or a trip's text, so they stay first-party
        if (C.p) return;
        try {
            var p = { label: label, page_type: C.k };
            if (value != null) p.value = value;
            if (name === 'search') p.search_term = label;
            // rgGtag (App\Support\SiteTags) holds events until the page view is sent. GA4 gets inquiry_submit from the
            // thank-you page, once the inquiry is saved, not from the click on the button
            if (typeof W.gtag === 'function') { if (name !== 'inquiry_submit') { if (W.rgGtag) W.rgGtag(name, p); else W.gtag('event', name, p); } }
            else if (W.dataLayer && W.dataLayer.push) W.dataLayer.push({ event: 'rg_' + name, rg_label: label, rg_value: value });
            if (typeof W.clarity === 'function') W.clarity('event', name);
        } catch (e) {}
    }

    function track(name, label, value) {
        name = String(name || '');
        if (!/^[a-z][a-z0-9_]{1,39}$/.test(name)) return;
        label = clean(label, 160);
        value = value == null || value === '' || isNaN(+value) ? null : Math.round(+value);
        forward(name, label, value);
        if (!recording) return;
        evQ.push([name, label, value]);
        if (evQ.length >= 10) flush();
        else if (!flushSoon) flushSoon = setTimeout(function () { flushSoon = null; flush(); }, 4000);
    }

    // ------------------------------------------------------------ switches

    var q;
    try { q = new URLSearchParams(location.search); } catch (e) { q = { has: function () { return false; }, get: function () { return null; } }; }
    var LS = null;
    try { LS = W.localStorage; LS.setItem('rgbh_t', '1'); LS.removeItem('rgbh_t'); } catch (e) { LS = null; }
    if (LS && q.has('rg_notrack')) { if (q.get('rg_notrack') === '0') LS.removeItem('rgbh_off'); else LS.setItem('rgbh_off', '1'); }

    var framed = false;
    try { framed = W.top !== W.self; } catch (e) { framed = true; }
    if (C.hm || framed) {
        // the heatmap view (or any frame): measure nothing, keep rgTrack quiet
        W.rgTrack = function () {};
        return;
    }
    recording = !!C.u && !(LS && LS.getItem('rgbh_off')) && !navigator.webdriver;

    W.rgTrack = track;
    var queued = W.rgTrackQ || [];
    W.rgTrackQ = [];

    // ------------------------------------------------------------ ids

    function rid() {
        var a = new Uint8Array(16), s = '', chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        (W.crypto || W.msCrypto).getRandomValues(a);
        for (var i = 0; i < a.length; i++) s += chars.charAt(a[i] % 36);
        return s;
    }
    function lsGet(k) { try { return LS ? LS.getItem(k) : null; } catch (e) { return null; } }
    function lsSet(k, v) { try { if (LS) LS.setItem(k, v); } catch (e) {} }

    var vid = lsGet('rgbh_v'), newVisitor = 0;
    if (!vid || !/^[a-z0-9]{16}$/.test(vid)) { vid = rid(); newVisitor = 1; lsSet('rgbh_v', vid); }
    var S = null;
    try { S = JSON.parse(lsGet('rgbh_s') || 'null'); } catch (e) { S = null; }
    var now = Date.now();
    if (!S || !S.id || now - (S.t || 0) > 30 * 60 * 1000) S = { id: rid(), n: newVisitor };
    S.t = now;
    lsSet('rgbh_s', JSON.stringify(S));
    function touchSession() { S.t = Date.now(); lsSet('rgbh_s', JSON.stringify(S)); }

    // ------------------------------------------------------------ the page view

    var pid, engaged, maxScroll, secs, reached, secList, secAt, clicksQ, sentInfo, info, lastSent, milestones, readSent;

    function utm() {
        var o = {};
        ['utm_source', 'utm_medium', 'utm_campaign'].forEach(function (k) { var v = q.get(k); if (v) o[k] = clean(v, 120); });
        return o;
    }

    function startView(referrer) {
        pid = rid(); engaged = 0; maxScroll = 0; secs = {}; reached = {}; secList = []; secAt = 0;
        clicksQ = []; sentInfo = false; lastSent = ''; milestones = {}; readSent = 0;
        info = {
            u: location.pathname, t: clean(D.title, 200), k: C.k || '', r: referrer, l: navigator.language || '',
            sw: screen.width || 0, m: C.m ? 1 : 0, q: utm(), g: q.has('gclid') ? 1 : 0, f: q.has('fbclid') ? 1 : 0, lt: 0
        };
        try { if (typeof W.clarity === 'function') { W.clarity('set', 'page_type', C.k || 'other'); } } catch (e) {}
        measureScroll();
    }

    // ------------------------------------------------------------ engagement, scroll, sections

    var lastAct = Date.now();
    function act() { lastAct = Date.now(); }
    ['scroll', 'mousemove', 'mousedown', 'keydown', 'touchstart', 'wheel', 'pointerdown'].forEach(function (t) {
        W.addEventListener(t, act, { passive: true, capture: true });
    });

    function active() {
        if (D.visibilityState !== 'visible') return false;
        if (Date.now() - lastAct <= 30000) return true;
        var a = D.activeElement;
        return !!(a && a.tagName === 'IFRAME'); // a video playing in the page
    }

    function refreshSections() {
        secList = sections(); secAt = Date.now();
    }

    function measureScroll() {
        var h = docH(), y = W.scrollY + W.innerHeight;
        var p = h ? Math.min(100, Math.round(y / h * 100)) : 100;
        if (p > maxScroll) {
            maxScroll = p;
            [25, 50, 75, 100].forEach(function (m) {
                if (p >= m && !milestones[m]) { milestones[m] = 1; forward('scroll_depth', m + '%', m); }
            });
        }
        if (!secList.length || Date.now() - secAt > 5000) refreshSections();
        var bottom = W.scrollY + W.innerHeight;
        for (var i = 0; i < secList.length; i++) {
            var s = secList[i];
            if (s.top < bottom - 40 && !reached[s.label]) {
                reached[s.label] = 1;
                if (i > 0 && i <= 20) forward('section_view', s.label);
            }
        }
    }
    var scrollRaf = 0;
    W.addEventListener('scroll', function () {
        if (scrollRaf) return;
        scrollRaf = requestAnimationFrame(function () { scrollRaf = 0; measureScroll(); });
    }, { passive: true });

    function tick() {
        if (!active()) return;
        engaged++;
        if (!secList.length || Date.now() - secAt > 5000) refreshSections();
        var focus = W.scrollY + W.innerHeight * 0.4, cur = null;
        for (var i = 0; i < secList.length; i++) { if (secList[i].top <= focus) cur = secList[i]; }
        if (cur) secs[cur.label] = (secs[cur.label] || 0) + 1;
        if (!readSent && engaged >= 30 && maxScroll >= 50) { readSent = 1; forward('page_read', info.u); }
        if (engaged % 15 === 0) { touchSession(); flush(); }
    }

    function sectionArray() {
        var out = [], have = {};
        secList.forEach(function (s) { have[s.label] = 1; out.push([s.label, secs[s.label] || 0, reached[s.label] ? 1 : 0]); });
        Object.keys(secs).forEach(function (k) { if (!have[k] && out.length < 40) out.push([k, secs[k], reached[k] ? 1 : 0]); });
        return out.slice(0, 40);
    }

    // ------------------------------------------------------------ clicks

    var recent = [], raged = {};
    var CTA = [
        [/^\/dashboard\/trips\/new/, 'plan_trip_click'],
        [/^\/register/, 'sign_up_click'],
        [/^\/login/, 'sign_in_click'],
        [/^\/list-your-business/, 'list_business_click'],
        [/^\/create-your-adventure/, 'plan_trip_click']
    ];

    function onClick(e) {
        var t = e.target;
        if (!t || t.nodeType !== 1) t = t && t.parentElement;
        if (!t) return;
        var el = t.closest('a,button,[role="button"],input,select,textarea,label,summary,[data-rg-track]') || t;
        var r = el.getBoundingClientRect();
        var kb = !e.clientX && !e.clientY && e.detail === 0; // keyboard activation
        var cx = kb ? r.left + r.width / 2 : e.clientX, cy = kb ? r.top + r.height / 2 : e.clientY;
        var px = Math.round(cx + W.scrollX), py = Math.round(cy + W.scrollY);
        var rx = r.width ? Math.round(Math.max(0, Math.min(1, (cx - r.left) / r.width)) * 1000) : 500;
        var ry = r.height ? Math.round(Math.max(0, Math.min(1, (cy - r.top) / r.height)) * 1000) : 500;
        var tag = el.tagName.toLowerCase();
        var a = el.closest('a[href]'), href = '', host = '', path = '';
        if (a) {
            var raw = a.getAttribute('href') || '';
            if (/^tel:/i.test(raw)) href = 'tel:';
            else if (/^mailto:/i.test(raw)) href = 'mailto:';
            else if (raw.charAt(0) === '#') href = raw.slice(0, 120);
            else {
                try {
                    var u = new URL(raw, location.href);
                    if (u.origin === location.origin) { path = u.pathname; href = (u.pathname + u.hash).slice(0, 255); }
                    else if (/^https?:$/.test(u.protocol)) { host = u.hostname.replace(/^www\./, ''); href = (host + u.pathname).slice(0, 255); }
                } catch (err) {}
            }
        }
        var text = '';
        if (!C.p) {
            if (/^(input|textarea|select)$/.test(tag)) {
                var ty = (el.getAttribute('type') || '').toLowerCase();
                text = /^(submit|button|reset|checkbox|radio)$/.test(ty) ? (el.value || el.getAttribute('aria-label') || '') : (el.getAttribute('aria-label') || el.getAttribute('placeholder') || el.name || '');
            } else {
                text = el.getAttribute('aria-label') || el.innerText || el.getAttribute('title') || el.getAttribute('alt') || '';
                if (!clean(text, 5)) { var img = el.querySelector && el.querySelector('img[alt]'); if (img) text = img.getAttribute('alt'); }
            }
        }
        // rage: 3 clicks within 800 ms within 30 px
        var nowT = Date.now();
        recent = recent.filter(function (c) { return nowT - c[0] < 800; });
        recent.push([nowT, px, py]);
        var near = recent.filter(function (c) { return Math.abs(c[1] - px) < 30 && Math.abs(c[2] - py) < 30; }).length;
        var rage = near >= 3 ? 1 : 0;
        var sel = pathOf(el);
        if (rage && !raged[sel]) { raged[sel] = 1; track('rage_click', clean(text, 60) || sel.slice(-60)); }

        if (recording) {
            clicksQ.push([px, py, sel, rx, ry, tag.slice(0, 12), clean(text, 80), href, rage]);
            if (clicksQ.length >= 15) flush();
            else if (!flushSoon) flushSoon = setTimeout(function () { flushSoon = null; flush(); }, 4000);
        }

        // actions from the click
        var share = /facebook\.com\/sharer|facebook\.com\/dialog\/share|(twitter|x)\.com\/intent|pinterest\.[a-z.]+\/pin\/create|linkedin\.com\/sharing|wa\.me\/|whatsapp\.com\/send|t\.me\/share|reddit\.com\/submit|threads\.(net|com)\/intent/.exec(href);
        if (t.closest('[data-rg-copy],[data-pk-copy]')) track('share', 'copy link');
        else if (share) track('share', share[0].replace(/\\/g, '').split(/[./]/)[0]);
        else if (host) track('outbound', href);
        else if (href === 'tel:' || href === 'mailto:') track('contact_click', href === 'tel:' ? 'phone' : 'email');
        else if (path) {
            for (var i = 0; i < CTA.length; i++) if (CTA[i][0].test(path)) { track(CTA[i][1], clean(text, 80) || path); break; }
        }
        var tr = t.closest('[data-rg-track]');
        if (tr) { var parts = (tr.getAttribute('data-rg-track') || '').split('|'); track(parts[0], parts[1] || clean(text, 80)); }
        var pick = t.closest('[data-ta-panel] a');
        if (pick) {
            var box = pick.closest('[data-rg-typeahead]'), inp = box && box.querySelector('[data-ta-input]');
            if (inp) { clearTimeout(searchTimer); recordSearch(inp); }
            track('search_select', clean(pick.innerText, 120));
        }
        if (t.closest('[data-lv-play]')) track('video_play', (t.closest('[data-lv-play]').getAttribute('data-title') || '').slice(0, 160));
    }
    D.addEventListener('click', onClick, true);

    // searches typed in the search overlay, the homepage hero or any typeahead
    var lastSearch = '', searchTimer = null;
    function recordSearch(i) {
        var v = clean(i.value, 80).toLowerCase();
        if (v.length >= 2 && v !== lastSearch) { lastSearch = v; track('search', v); }
    }
    D.addEventListener('input', function (e) {
        var i = e.target;
        if (!i || !i.matches || !i.matches('[data-ta-input], input[type="search"]')) return;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { recordSearch(i); }, 1500);
    }, true);

    // forms sent: sign up, sign in, business inquiry, reviews, comments, contact
    var FORMS = [[/^\/register/, 'sign_up_submit'], [/^\/login/, 'sign_in_submit'], [/^\/list-your-business/, 'inquiry_submit'], [/review/, 'review_submit'], [/comment/, 'comment_submit'], [/contact/, 'contact_submit']];
    D.addEventListener('submit', function (e) {
        var f = e.target, action = '';
        try { action = new URL(f.getAttribute('action') || location.href, location.href).pathname; } catch (err) { return; }
        for (var i = 0; i < FORMS.length; i++) if (FORMS[i][0].test(action)) { track(FORMS[i][1], info.u); return; }
        if ((f.getAttribute('method') || 'get').toLowerCase() === 'post') track('form_submit', action);
    }, true);

    // ------------------------------------------------------------ sending

    function flush(final) {
        if (!recording || !pid) return;
        var d = { s: S.id, v: vid, n: S.n ? 1 : 0, p: pid, e: engaged, d: maxScroll, h: docH(), w: W.innerWidth, vh: W.innerHeight };
        if (!sentInfo) {
            if (!info.lt) {
                var nav = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || null;
                if (nav) info.lt = Math.round(nav.loadEventEnd || nav.domContentLoadedEventEnd || 0);
            }
            d.i = info;
        }
        if (clicksQ.length) d.c = clicksQ.splice(0, 40);
        if (evQ.length) d.x = evQ.splice(0, 30);
        var a = sectionArray();
        if (a.length) d.a = a;
        var sig = JSON.stringify([d.e, d.d, d.a, !!d.c, !!d.x, !!d.i]);
        if (sig === lastSent && !final) return;
        lastSent = sig;
        var body = JSON.stringify(d), sent = false;
        if (final && navigator.sendBeacon) {
            try { sent = navigator.sendBeacon(C.u, new Blob([body], { type: 'text/plain' })); } catch (e) { sent = false; }
            if (sent) { sentInfo = true; return; }
        }
        try {
            fetch(C.u, { method: 'POST', body: body, keepalive: body.length < 60000, credentials: 'omit', headers: { 'Content-Type': 'text/plain' } })
                .then(function (r) { if (r.ok) sentInfo = true; })
                .catch(function () {});
        } catch (e) {}
    }

    D.addEventListener('visibilitychange', function () {
        if (D.visibilityState === 'hidden') { touchSession(); flush(true); }
        else act();
    });
    W.addEventListener('pagehide', function () { flush(true); });
    // back/forward cache: the page comes back as a new view
    W.addEventListener('pageshow', function (e) {
        if (e.persisted && recording) { startView(''); setTimeout(function () { flush(); }, 600); }
    });

    function start() {
        startView(D.referrer || '');
        setInterval(tick, 1000);
        // the view itself: soon after load, once the layout has settled
        var go = function () { setTimeout(function () { measureScroll(); flush(); }, 800); };
        if (D.readyState === 'complete') go(); else W.addEventListener('load', go);
        for (var i = 0; i < queued.length; i++) track.apply(null, queued[i]);
    }
    if (D.prerendering) D.addEventListener('prerenderingchange', start, { once: true });
    else start();
})();
