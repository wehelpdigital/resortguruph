/*
 * Local business card numbers for the owners' Insights (App\Services\BusinessBeacon, POST /bz/b).
 *
 * Markup: an element with data-bz="<business id>" data-bz-s="keyword|trip|business" data-bz-p="page:<id>|prov:<Province>|".
 * - impression: at least half of the card on screen for one second, once per page view per card
 *   (data-bz-noimp turns it off, as on the business page itself, whose views the server counts)
 * - click: a click anywhere in the card, once per page view per card; inside an element with
 *   data-bz-c="call|website|facebook|directions|email" it counts as that contact. A business page has one
 *   hidden marker with data-bz-page; its contact buttons anywhere on the page count for that business.
 * Batches go out with sendBeacon (text/plain JSON) every few seconds and when the page is hidden.
 * Cards added later (the trip builder redraws its cards) are picked up on their own.
 */
(function () {
    'use strict';
    if (window.__rgBz) return;
    window.__rgBz = true;

    var URL_ = '/bz/b', MAX = 60;
    var pv = (Math.random().toString(36).slice(2) + Date.now().toString(36) + Math.random().toString(36).slice(2)).replace(/[^a-z0-9]/gi, '').slice(0, 24);
    var queue = [], sent = {}, timers = new WeakMap(), watched = new WeakSet();

    function info(el) {
        return { b: parseInt(el.getAttribute('data-bz'), 10) || 0, s: el.getAttribute('data-bz-s') || '', p: el.getAttribute('data-bz-p') || '' };
    }
    function push(t, el, c) {
        var d = info(el);
        if (!d.b || !d.s) return;
        var key = t + '|' + d.b + '|' + d.s + '|' + d.p + '|' + (c || '');
        if (sent[key]) return;
        sent[key] = 1;
        var e = { t: t, b: d.b, s: d.s, p: d.p };
        if (c) e.c = c;
        queue.push(e);
    }
    function flush() {
        while (queue.length) {
            var batch = queue.splice(0, MAX), body = JSON.stringify({ v: 1, pv: pv, e: batch });
            var ok = false;
            try { ok = navigator.sendBeacon && navigator.sendBeacon(URL_, new Blob([body], { type: 'text/plain' })); } catch (err) { ok = false; }
            if (!ok) {
                try { fetch(URL_, { method: 'POST', body: body, keepalive: true, credentials: 'omit', headers: { 'Content-Type': 'text/plain' } }); } catch (err2) { /* nothing to do */ }
            }
        }
    }

    // impressions
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            var el = en.target;
            if (en.isIntersecting && en.intersectionRatio >= 0.5) {
                if (!timers.has(el)) timers.set(el, setTimeout(function () { timers.delete(el); push('i', el); io.unobserve(el); }, 1000));
            } else if (timers.has(el)) {
                clearTimeout(timers.get(el)); timers.delete(el);
            }
        });
    }, { threshold: [0, 0.5, 1] }) : null;

    function scan(root) {
        if (!root || !root.querySelectorAll) return;
        var list = root.matches && root.matches('[data-bz]') ? [root] : [];
        list = list.concat(Array.prototype.slice.call(root.querySelectorAll('[data-bz]')));
        list.forEach(function (el) {
            if (watched.has(el)) return;
            watched.add(el);
            if (io && !el.hasAttribute('data-bz-noimp')) {
                var d = info(el);
                if (!sent['i|' + d.b + '|' + d.s + '|' + d.p + '|']) io.observe(el);
            }
        });
    }

    // clicks (capture: counted before the page moves on)
    document.addEventListener('click', function (ev) {
        var t = ev.target && ev.target.closest ? ev.target : null;
        if (!t) return;
        var sub = t.closest('[data-bz-c]'), kind = sub ? sub.getAttribute('data-bz-c') : '';
        // a card, or (for the contact buttons anywhere on a business page) the page's own marker
        var card = t.closest('[data-bz]') || (sub && document.querySelector('[data-bz-page]'));
        if (!card) return;
        if (card.hasAttribute('data-bz-noimp')) {
            if (kind && kind !== 'open') push('c', card, kind);
        } else {
            push('c', card);
        }
        flush();
    }, true);

    function start() {
        scan(document.body);
        if ('MutationObserver' in window) {
            new MutationObserver(function (muts) {
                muts.forEach(function (m) { Array.prototype.forEach.call(m.addedNodes, function (n) { if (n.nodeType === 1) scan(n); }); });
            }).observe(document.body, { childList: true, subtree: true });
        }
        setInterval(function () { if (queue.length) flush(); }, 5000);
        document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') flush(); });
        window.addEventListener('pagehide', flush);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
