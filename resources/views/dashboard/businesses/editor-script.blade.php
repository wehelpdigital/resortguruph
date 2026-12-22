{{-- Script of the business editor: steps, live checklist, unsaved-changes bar, and the photos / logo / videos that save on their own. --}}
<script>
(function () {
    document.documentElement.classList.add('bf-js');
    var TOWNS = @json($towns);
    var CSRF = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var form = $('#bfForm'), editor = $('#bfEditor'), nav = $('.bf-nav', editor), stepInput = $('[data-step-input]', form);
    var media = $('[data-panel=media]');
    var state = { photos: {{ $b->photos->count() }}, videos: {{ $b->videos->count() }}, logo: {{ $b->logo_path ? 'true' : 'false' }} };

    // ---------------------------------------------------------------- helpers
    function api(method, url, body, onProgress) {
        return new Promise(function (resolve) {
            var x = new XMLHttpRequest();
            x.open(method, url);
            x.setRequestHeader('X-CSRF-TOKEN', CSRF);
            x.setRequestHeader('Accept', 'application/json');
            x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            if (body && !(body instanceof FormData)) { x.setRequestHeader('Content-Type', 'application/json'); body = JSON.stringify(body); }
            if (onProgress && x.upload) x.upload.onprogress = function (e) { if (e.lengthComputable) onProgress(e.loaded / e.total); };
            x.onload = function () { var d = null; try { d = JSON.parse(x.responseText); } catch (e) {} resolve({ ok: x.status >= 200 && x.status < 300, status: x.status, data: d || {} }); };
            x.onerror = function () { resolve({ ok: false, status: 0, data: {} }); };
            x.send(body || null);
        });
    }
    function errMsg(r, fallback) {
        if (r.status === 0) return 'No connection. Check your internet and try again.';
        if (r.status === 419) return 'Your session ended. Reload the page and try again.';
        if (r.status === 429) return 'Too many changes in a short time. Wait a minute and try again.';
        if (r.status === 413) return 'That file is too big to upload. Pick a smaller one.';
        var d = r.data || {};
        if (d.errors) for (var k in d.errors) if (d.errors[k] && d.errors[k][0]) return d.errors[k][0];
        return (r.status === 422 && d.message) ? d.message : fallback;
    }
    var toastEl = $('[data-toast]'), toastT;
    function toast(msg, tone) {
        toastEl.textContent = msg;
        toastEl.className = 'bf-toast' + (tone ? ' is-' + tone : '');
        toastEl.hidden = false;
        clearTimeout(toastT);
        toastT = setTimeout(function () { toastEl.hidden = true; }, tone === 'bad' ? 7000 : 3200);
    }
    function flash(el) { el.classList.add('is-saved'); setTimeout(function () { el.classList.remove('is-saved'); }, 900); }
    function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }

    /** A smaller copy of a picture before it goes up (long side at most max px); the file itself when it is small or cannot be read. */
    function shrink(file, max) {
        return new Promise(function (done) {
            if (!/^image\/(jpeg|png|webp|heic|heif)$/i.test(file.type || '') || !window.URL || !document.createElement('canvas').toBlob) return done(file);
            var url = URL.createObjectURL(file), img = new Image();
            img.onload = function () {
                var w = img.naturalWidth, h = img.naturalHeight, s = Math.min(1, max / Math.max(w, h || 1));
                URL.revokeObjectURL(url);
                if (!w || !h || (s === 1 && file.size < 1500000 && /jpeg|png|webp/i.test(file.type))) return done(file);
                var c = document.createElement('canvas'), png = /png/i.test(file.type);
                c.width = Math.round(w * s); c.height = Math.round(h * s);
                var x = c.getContext('2d');
                if (!png) { x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); }
                x.drawImage(img, 0, 0, c.width, c.height);
                c.toBlob(function (blob) { done(blob && (blob.size < file.size || /heic|heif/i.test(file.type)) ? blob : file); }, png ? 'image/png' : 'image/jpeg', 0.86);
            };
            img.onerror = function () { URL.revokeObjectURL(url); done(file); };
            img.src = url;
        });
    }
    function fileName(file, blob) {
        var base = (file.name || 'photo').replace(/\.[^.]+$/, '');
        if (!blob || blob === file) return file.name || 'photo.jpg';
        return base + (/png/i.test(blob.type) ? '.png' : '.jpg');
    }

    // ---------------------------------------------------------------- steps
    var panels = {}, order = [];
    $$('[data-panel]', form).forEach(function (p) { panels[p.dataset.panel] = p; order.push(p.dataset.panel); });
    var links = {};
    $$('[data-step-link]', nav).forEach(function (a) { links[a.dataset.stepLink] = a; });
    var current = null;
    form.classList.add('bf-tabs');
    function open(step, scroll) {
        if (!panels[step]) step = order[0];
        current = step;
        order.forEach(function (s) {
            panels[s].classList.toggle('is-on', s === step);
            if (links[s]) { links[s].classList.toggle('is-on', s === step); if (s === step) links[s].setAttribute('aria-current', 'step'); else links[s].removeAttribute('aria-current'); }
        });
        stepInput.value = step;
        if (history.replaceState) history.replaceState(null, '', '#' + step);
        var l = links[step];
        if (l && nav.scrollWidth > nav.clientWidth) nav.scrollTo({ left: l.offsetLeft - nav.clientWidth / 2 + l.offsetWidth / 2, behavior: 'smooth' });
        if (scroll) {
            var top = editor.getBoundingClientRect().top + window.pageYOffset - 72;
            if (window.pageYOffset > top) window.scrollTo({ top: top, behavior: 'smooth' });
        }
    }
    document.addEventListener('click', function (e) {
        var a = e.target.closest('[data-step-link], [data-goto]');
        if (!a) return;
        var s = a.dataset.stepLink || a.dataset.goto;
        if (!panels[s]) return;
        e.preventDefault();
        open(s, true);
        var first = $('input:not([type=hidden]):not(.sr-only), select, textarea', panels[s]);
        if (a.dataset.goto && first && a.closest('[data-todo]')) setTimeout(function () { first.focus({ preventScroll: true }); }, 250);
    });
    var hash = (location.hash || '').replace(/^#(bf-)?/, '');
    var errStep = editor.dataset.open, firstErr = $('.bf-err', form);
    if (!errStep && firstErr && firstErr.closest('[data-panel]')) errStep = firstErr.closest('[data-panel]').dataset.panel;
    open(errStep || (panels[hash] ? hash : order[0]), false);
    window.addEventListener('hashchange', function () {
        var h = (location.hash || '').replace(/^#(bf-)?/, '');
        if (panels[h]) open(h, true);
    });

    // ---------------------------------------------------------------- live checklist
    var REQUIRED = ['basics', 'media', 'location', 'contact'];
    function val(id) { var e = document.getElementById(id); return e ? String(e.value || '').trim() : ''; }
    function doneNow() {
        return {
            basics: val('bf-name').length >= 2 && !!val('bf-type') && val('bf-short').length >= 20 && val('bf-desc').length >= 80,
            media: state.photos > 0 || state.logo,
            location: !!val('bf-prov') && !!val('bf-town'),
            contact: ['bf-phone', 'bf-email', 'bf-web', 'bf-fb', 'bf-msgr'].some(function (i) { return val(i) !== ''; })
        };
    }
    function setSub(step, text) { var el = $('[data-step-sub="' + step + '"]', nav); if (el) el.textContent = text; }
    function checklist() {
        var d = doneNow(), n = 0;
        REQUIRED.forEach(function (s) {
            if (d[s]) n++;
            var l = links[s];
            if (l) { l.classList.toggle('is-done', d[s]); l.classList.toggle('is-need', !d[s]); $('[data-step-state]', l).textContent = d[s] ? 'Done' : 'Needed'; }
            var li = $('[data-todo-item="' + s + '"]');
            if (li) li.hidden = d[s];
        });
        $('[data-prog-done]').textContent = n;
        $('[data-prog-bar]').style.width = Math.round(n / REQUIRED.length * 100) + '%';
        var live = $('#bf-status').dataset.status === 'published';
        $('[data-prog-note]').textContent = n < REQUIRED.length ? 'Needed to go live' : (live ? 'Everything needed is in' : (dirty ? 'Save to go live' : 'Everything needed is in'));
        $('[data-progress]').classList.toggle('hidden', live && n === REQUIRED.length);
        setSub('media', plural(state.photos, 'photo', 'photos') + ' · ' + plural(state.videos, 'video', 'videos'));
        var t = $('#bf-town');
        setSub('location', t && t.value ? t.options[t.selectedIndex].text : 'Town and map pin');
        var items = $$('[data-product]', form).filter(function (r) { var nm = $('input[name$="[name]"]', r); return nm && nm.value.trim() && !$('[data-remove-box]', r).checked; }).length;
        setSub('products', items ? plural(items, 'item', 'items') : 'Optional');
    }

    // ---------------------------------------------------------------- status line
    var statusBox = $('#bf-status');
    var PILLS = { published: ['Live', 'bg-emerald-100 text-emerald-800'], draft: ['Not live yet', 'bg-amber-100 text-amber-800'], hidden: ['Hidden by our team', 'bg-rose-100 text-rose-800'] };
    function applyState(d) {
        if (!d) return;
        if (typeof d.photos === 'number') state.photos = d.photos;
        if (typeof d.videos === 'number') state.videos = d.videos;
        if ('logo' in d) state.logo = !!d.logo;
        var was = statusBox.dataset.status, s = d.status;
        if (s && PILLS[s] && s !== was) {
            statusBox.dataset.status = s;
            var pill = $('[data-status-pill]');
            pill.textContent = PILLS[s][0];
            pill.className = 'text-xs font-bold px-2.5 py-1 rounded-full shrink-0 ' + PILLS[s][1];
            var txt = $('[data-status-text]');
            if (s === 'published') { txt.textContent = 'Your page is live. We are placing it on the guides near you.'; toast('Your page is live.', 'good'); }
            else if (s === 'draft' && was === 'published') { txt.textContent = 'Your page is off the site until the checklist is done again.'; toast('Your page needs a photo or a logo to stay live.', 'bad'); }
        } else if (d.pending && s === 'draft') {
            $('[data-status-text]').textContent = 'We are checking it now. It goes live in a minute or two when everything looks right.';
        }
        checklist();
    }

    // ---------------------------------------------------------------- unsaved changes
    var dirty = false, bar = $('[data-savebar]');
    var INSTANT = '[data-caption], [data-vtitle], [data-video-input], [data-photo-input], [data-logo-input], #bf-gmaps';
    function markDirty(e) {
        var t = e.target;
        if (!t.name || t.matches(INSTANT)) { if (t.matches('[data-check], select')) checklist(); return; }
        if (!dirty) { dirty = true; bar.hidden = false; document.body.classList.add('bf-has-bar'); }
        checklist();
    }
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    window.addEventListener('beforeunload', function (e) { if (dirty || busy()) { e.preventDefault(); e.returnValue = ''; } });
    function busy() { return queue.length > 0 || active > 0; }
    form.addEventListener('submit', function (e) {
        if (busy()) { e.preventDefault(); toast('Wait until the photos finish uploading, then save.', 'bad'); return; }
        dirty = false;
        stepInput.value = current || '';
        setTimeout(function () { var b = $('button', bar); if (b) { b.textContent = 'Saving...'; b.disabled = true; } }, 0);
    });
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.isComposing) return;
        var t = e.target;
        if (!t.matches('input') || /^(checkbox|radio|file|submit|button)$/.test(t.type)) return;
        e.preventDefault();
        if (t.matches('[data-caption], [data-vtitle]')) { t.blur(); return; }
        if (t.matches('[data-video-input]')) { addVideo(); return; }
        if (t.id === 'bf-gmaps') return;
        stepInput.value = current || '';
        if (busy()) { toast('Wait until the photos finish uploading, then save.', 'bad'); return; }
        dirty = false;
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
    });

    // ---------------------------------------------------------------- basics: counters
    $$('[data-count]', form).forEach(function (el) {
        var out = document.getElementById(el.dataset.count), max = +el.getAttribute('maxlength'), min = +(el.dataset.min || 0);
        function upd() {
            var n = el.value.trim().length;
            if (min && n < min) { out.textContent = plural(min - n, 'more character', 'more characters') + ' needed'; out.className = 'shrink-0 bf-count is-short'; }
            else { out.textContent = el.value.length + ' / ' + max; out.className = 'shrink-0 bf-count' + (min ? ' is-ok' : ''); }
        }
        el.addEventListener('input', upd); upd();
    });

    // ---------------------------------------------------------------- location
    var prov = $('#bf-prov'), town = $('#bf-town');
    function fillTowns(keep) {
        var list = TOWNS[prov.value] || [], want = keep ? town.dataset.value : '';
        town.innerHTML = '';
        var o = document.createElement('option'); o.value = ''; o.textContent = list.length ? 'Pick the town or city' : 'Pick the province first'; town.appendChild(o);
        list.forEach(function (t) { var x = document.createElement('option'); x.value = t[0]; x.textContent = t[1]; if (t[0] === want) x.selected = true; town.appendChild(x); });
    }
    prov.addEventListener('change', function () { fillTowns(false); });
    fillTowns(true);

    var lat = $('#bf-lat'), lng = $('#bf-lng'), map = $('#bf-map'), empty = $('#bf-map-empty'), msg = $('#bf-pin-msg');
    function showMap() {
        var a = parseFloat(lat.value), b = parseFloat(lng.value);
        if (isFinite(a) && isFinite(b) && a > 4 && a < 22 && b > 114 && b < 128) {
            var src = 'https://maps.google.com/maps?q=' + a.toFixed(6) + ',' + b.toFixed(6) + '&z=16&hl=en&output=embed';
            if (map.getAttribute('src') !== src) map.setAttribute('src', src);
            map.classList.remove('hidden'); empty.classList.add('hidden');
        } else { map.classList.add('hidden'); empty.classList.remove('hidden'); }
    }
    function setPin(a, b, note) {
        lat.value = (+a).toFixed(7); lng.value = (+b).toFixed(7); msg.textContent = note || ''; showMap();
        lat.dispatchEvent(new Event('change', { bubbles: true }));
    }
    lat.addEventListener('change', showMap); lng.addEventListener('change', showMap);
    $('#bf-clearpin').addEventListener('click', function () { lat.value = ''; lng.value = ''; msg.textContent = 'The pin is cleared. Save to keep it that way.'; showMap(); lat.dispatchEvent(new Event('change', { bubbles: true })); });
    $('#bf-locate').addEventListener('click', function () {
        if (!navigator.geolocation) { msg.textContent = 'This browser cannot share its location. Paste a Google Maps link instead.'; return; }
        msg.textContent = 'Finding your location...';
        navigator.geolocation.getCurrentPosition(function (p) { setPin(p.coords.latitude, p.coords.longitude, 'Pin set to where you are now. Check that the map shows your place.'); },
            function () { msg.textContent = 'We could not get your location. Paste a Google Maps link instead.'; }, { enableHighAccuracy: true, timeout: 12000 });
    });
    $('#bf-gmaps').addEventListener('input', function () {
        var s = this.value || '';
        try { s = decodeURIComponent(s); } catch (e) {}
        var m = s.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/) || s.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/) || s.match(/[?&](?:q|ll|query|destination)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || s.match(/^\s*(-?\d{1,2}\.\d+)\s*,\s*(-?\d{2,3}\.\d+)\s*$/);
        if (m) setPin(m[1], m[2], 'Pin taken from the link. Check the map.');
        else if (s.trim()) msg.textContent = /goo\.gl|maps\.app/.test(s) ? 'Short links cannot be read here. Open the link, then copy the long address from the address bar.' : 'No pin found in that link.';
    });
    showMap();

    // ---------------------------------------------------------------- hours
    $$('[data-closed]', form).forEach(function (cb) {
        cb.addEventListener('change', function () { $$('input[type=time]', cb.closest('[data-day]')).forEach(function (t) { t.disabled = cb.checked; }); });
    });
    function rows() { return $$('[data-day]', form); }
    $('#bf-copyhours').addEventListener('click', function () {
        var r = rows(), first = r[0], o = $('input[name$="[open]"]', first).value, c = $('input[name$="[close]"]', first).value, x = $('[data-closed]', first).checked;
        r.slice(1).forEach(function (row) { $('input[name$="[open]"]', row).value = o; $('input[name$="[close]"]', row).value = c; var cb = $('[data-closed]', row); cb.checked = x; cb.dispatchEvent(new Event('change', { bubbles: true })); });
        toast('Monday copied to every day. Save to keep it.');
    });
    $('#bf-clearhours').addEventListener('click', function () {
        rows().forEach(function (row) { $$('input[type=time]', row).forEach(function (t) { t.value = ''; }); var cb = $('[data-closed]', row); cb.checked = false; cb.dispatchEvent(new Event('change', { bubbles: true })); });
    });

    // ---------------------------------------------------------------- products
    var plist = $('#bf-product-list'), ptpl = $('#bf-product-tpl'), pn = 1000 + plist.children.length, pempty = $('#bf-products-empty');
    $('#bf-addproduct').addEventListener('click', function () {
        var wrap = document.createElement('div');
        wrap.innerHTML = ptpl.innerHTML.replace(/__I__/g, String(pn++)).trim();
        var row = wrap.firstElementChild;
        plist.appendChild(row);
        pempty.classList.add('hidden');
        var name = $('input[type=text]', row); if (name) name.focus();
    });
    plist.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-prod-remove]'); if (!btn) return;
        var row = btn.closest('[data-product]'), box = $('[data-remove-box]', row);
        if (!row.dataset.saved) { row.remove(); pempty.classList.toggle('hidden', plist.children.length > 0); checklist(); return; }
        box.checked = !box.checked; row.classList.toggle('is-off', box.checked);
        btn.textContent = box.checked ? 'Keep' : 'Remove';
        box.dispatchEvent(new Event('change', { bubbles: true }));
    });
    plist.addEventListener('change', function (e) {
        var inp = e.target.closest('[data-prod-photo]');
        if (!inp || !inp.files || !inp.files[0]) return;
        var row = inp.closest('[data-product]'), f = inp.files[0], img = $('.bf-product__img img', row), add = $('.bf-product__add', row);
        try { img.src = URL.createObjectURL(f); img.hidden = false; if (add) add.hidden = true; } catch (err) {}
        $('[data-prod-note]', row).classList.remove('hidden');
        if (window.DataTransfer && window.File) shrink(f, 1000).then(function (blob) {
            if (blob === f) return;
            try { var dt = new DataTransfer(); dt.items.add(new File([blob], fileName(f, blob), { type: blob.type })); inp.files = dt.files; } catch (err) {}
        });
    });

    // ---------------------------------------------------------------- photos
    var grid = $('[data-photo-grid]', media), drop = $('[data-drop]', media), pin = $('[data-photo-input]', media), phTpl = $('#bf-photo-tpl');
    var MAXP = +media.dataset.maxPhotos, queue = [], active = 0;
    function tiles() { return $$('.bf-ph:not(.is-failed)', grid); }
    function savedTiles() { return $$('.bf-ph', grid).filter(function (t) { return t.dataset.photo; }); }
    function mediaUi() {
        var n = tiles().length;
        $('[data-photo-count]', media).textContent = savedTiles().length;
        drop.classList.toggle('is-compact', n > 0);
        drop.classList.toggle('is-full', n >= MAXP);
        $('[data-sort-hint]', media).classList.toggle('hidden', savedTiles().length < 2);
        $('[data-video-count]', media).textContent = $$('[data-video]', vlist).filter(function (v) { return v.dataset.video; }).length;
    }
    function addFiles(list) {
        var files = Array.prototype.filter.call(list || [], function (f) { return /^image\//.test(f.type) || /\.(heic|heif|jpe?g|png|webp|gif)$/i.test(f.name || ''); });
        if (!files.length) { if (list && list.length) toast('Those files are not photos. Use JPG, PNG or WebP pictures.', 'bad'); return; }
        var room = MAXP - tiles().length;
        if (room <= 0) { toast('You have ' + MAXP + ' photos, the most a page can have. Remove one to add another.', 'bad'); return; }
        if (files.length > room) toast('Only ' + plural(room, 'more photo fits', 'more photos fit') + ', so the first ' + room + ' are being added.', 'bad');
        files.slice(0, room).forEach(function (f) {
            var tile = phTpl.content.firstElementChild.cloneNode(true);
            tile.classList.add('is-uploading');
            try { tile._url = URL.createObjectURL(f); $('img', tile).src = tile._url; } catch (e) {}
            grid.appendChild(tile);
            queue.push({ file: f, tile: tile });
        });
        mediaUi();
        pump();
    }
    function pump() {
        while (active < 2 && queue.length) {
            active++;
            upload(queue.shift()).then(function () { active--; mediaUi(); if (!queue.length && !active) checklist(); pump(); });
        }
    }
    function upload(job) {
        var tile = job.tile, barEl = $('.bf-ph__prog span', tile);
        return shrink(job.file, 1600).then(function (blob) {
            var fd = new FormData();
            fd.append('photo', blob, fileName(job.file, blob));
            return api('POST', media.dataset.photoUrl, fd, function (p) { barEl.style.width = Math.round(p * 100) + '%'; });
        }).then(function (r) {
            tile.classList.remove('is-uploading');
            if (!r.ok) { failTile(tile, errMsg(r, 'That photo could not be added. Try again.')); return; }
            var p = r.data.photo, img = $('img', tile), pre = new Image();
            tile.dataset.photo = p.id;
            pre.onload = function () { img.src = p.url; if (tile._url) URL.revokeObjectURL(tile._url); };
            pre.src = p.url;
            applyState(r.data);
        });
    }
    function failTile(tile, text) {
        tile.classList.add('is-failed');
        var box = $('.bf-ph__err', tile);
        $('p', box).textContent = text;
        box.hidden = false;
    }
    pin.addEventListener('change', function () { addFiles(pin.files); pin.value = ''; });
    function hasFiles(e) { return e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') >= 0; }
    ['dragenter', 'dragover'].forEach(function (t) {
        media.addEventListener(t, function (e) { if (!hasFiles(e)) return; e.preventDefault(); drop.classList.add('is-over'); });
    });
    ['dragleave', 'drop'].forEach(function (t) {
        media.addEventListener(t, function (e) { if (t === 'dragleave' && media.contains(e.relatedTarget)) return; drop.classList.remove('is-over'); });
    });
    media.addEventListener('drop', function (e) { if (!hasFiles(e)) return; e.preventDefault(); addFiles(e.dataTransfer.files); });
    // a photo dropped next to the box does not open in the browser
    window.addEventListener('dragover', function (e) { if (hasFiles(e)) e.preventDefault(); });
    window.addEventListener('drop', function (e) { if (hasFiles(e)) e.preventDefault(); });

    function saveOrder(note) {
        var ids = savedTiles().map(function (t) { return +t.dataset.photo; });
        api('POST', media.dataset.photoOrderUrl, { ids: ids }).then(function (r) {
            if (!r.ok) { toast(errMsg(r, 'The new order could not be saved. Try again.'), 'bad'); return; }
            applyState(r.data);
            toast(note || 'Order saved.');
        });
    }
    grid.addEventListener('click', function (e) {
        var btn = e.target.closest('button'); if (!btn) return;
        var tile = btn.closest('.bf-ph'), confirmBox = $('.bf-ph__confirm', tile);
        if (btn.hasAttribute('data-dismiss')) { if (tile._url) URL.revokeObjectURL(tile._url); tile.remove(); mediaUi(); return; }
        if (btn.hasAttribute('data-cover')) { grid.insertBefore(tile, grid.firstChild); saveOrder('Cover photo changed.'); return; }
        if (btn.hasAttribute('data-remove')) { confirmBox.hidden = false; $('[data-yes]', confirmBox).focus(); return; }
        if (btn.hasAttribute('data-no')) { confirmBox.hidden = true; return; }
        if (btn.hasAttribute('data-yes')) {
            btn.disabled = true;
            api('DELETE', media.dataset.photoBase + '/' + tile.dataset.photo).then(function (r) {
                btn.disabled = false;
                if (!r.ok && r.status !== 404) { toast(errMsg(r, 'The photo could not be removed. Try again.'), 'bad'); return; }
                tile.remove();
                applyState(r.data);
                mediaUi();
                toast('Photo removed.');
            });
        }
    });
    grid.addEventListener('change', function (e) {
        var inp = e.target.closest('[data-caption]'); if (!inp) return;
        var tile = inp.closest('.bf-ph'); if (!tile.dataset.photo) return;
        api('PATCH', media.dataset.photoBase + '/' + tile.dataset.photo, { caption: inp.value }).then(function (r) {
            if (r.ok) flash(inp); else toast(errMsg(r, 'The caption could not be saved. Try again.'), 'bad');
        });
    });
    if (window.Sortable) {
        Sortable.create(grid, {
            animation: 160, draggable: '.bf-ph', filter: '.is-uploading, .is-failed, input, button, .bf-ph__confirm', preventOnFilter: false,
            delay: 180, delayOnTouchOnly: true, ghostClass: 'is-ghost', chosenClass: 'is-chosen',
            onEnd: function (e) { if (e.oldIndex !== e.newIndex) saveOrder(); }
        });
    }

    // ---------------------------------------------------------------- logo
    var logoIn = $('[data-logo-input]', media), logoBox = $('[data-logo-box]', media), logoImg = $('[data-logo-img]', media), logoRm = $('[data-logo-remove]', media), logoArm = 0;
    function showLogo(url) {
        logoImg.innerHTML = '';
        if (url) { var i = new Image(); i.src = url; i.alt = 'Logo'; logoImg.appendChild(i); } else { var sp = document.createElement('span'); sp.textContent = 'No logo'; logoImg.appendChild(sp); }
        $('[data-logo-label]', media).textContent = url ? 'Change the logo' : 'Upload a logo';
        logoRm.classList.toggle('hidden', !url);
        logoRm.textContent = 'Remove';
    }
    logoIn.addEventListener('change', function () {
        var f = logoIn.files && logoIn.files[0]; logoIn.value = '';
        if (!f) return;
        logoBox.classList.add('is-busy');
        shrink(f, 800).then(function (blob) {
            var fd = new FormData(); fd.append('logo', blob, fileName(f, blob));
            return api('POST', media.dataset.logoUrl, fd);
        }).then(function (r) {
            logoBox.classList.remove('is-busy');
            if (!r.ok) { toast(errMsg(r, 'The logo could not be added. Try again.'), 'bad'); return; }
            showLogo(r.data.logo); applyState(r.data); toast('Logo saved.');
        });
    });
    logoRm.addEventListener('click', function () {
        if (!logoArm) { logoArm = setTimeout(function () { logoArm = 0; logoRm.textContent = 'Remove'; }, 4000); logoRm.textContent = 'Click again to remove'; return; }
        clearTimeout(logoArm); logoArm = 0;
        api('DELETE', media.dataset.logoUrl).then(function (r) {
            if (!r.ok) { toast(errMsg(r, 'The logo could not be removed. Try again.'), 'bad'); return; }
            showLogo(null); applyState(r.data); toast('Logo removed.');
        });
    });

    // ---------------------------------------------------------------- videos
    var vlist = $('[data-video-list]', media), vin = $('[data-video-input]', media), vbtn = $('[data-video-add]', media), vmsg = $('[data-video-msg]', media), vbox = $('.bf-vadd', media), vTpl = $('#bf-video-tpl');
    var MAXV = +media.dataset.maxVideos;
    function vnote(text, bad) { vmsg.textContent = text; vmsg.className = 'text-sm mt-2 ' + (text ? '' : 'hidden ') + (bad ? 'text-rose-700 font-semibold' : 'text-emerald-700'); }
    function videoTile(v) {
        var el = vTpl.content.firstElementChild.cloneNode(true);
        el.dataset.video = v.id;
        var th = $('.bf-vid__thumb', el), img = $('img', th);
        th.dataset.embed = v.embed;
        th.setAttribute('aria-label', 'Play ' + (v.title || 'the video'));
        th.classList.toggle('is-short', !!v.vertical);
        if (v.thumb) { img.src = v.thumb; img.hidden = false; }
        $('.bf-vid__badge', el).hidden = !v.vertical;
        $('[data-vtitle]', el).value = v.title || '';
        $('[data-vchannel]', el).textContent = v.channel ? 'By ' + v.channel + ' · ' : '';
        $('[data-vwatch]', el).href = v.watch;
        return el;
    }
    var adding = false;
    function addVideo() {
        var url = vin.value.trim();
        if (adding) return;
        if (!url) { vnote('Paste the link to a YouTube video first.', true); vin.focus(); return; }
        if ($$('[data-video]', vlist).length >= MAXV) { vnote('You have ' + MAXV + ' videos, the most a page can have. Remove one to add another.', true); return; }
        adding = true; vbox.classList.add('is-busy'); vbtn.textContent = 'Checking...'; vnote('', false);
        api('POST', media.dataset.videoUrl, { url: url }).then(function (r) {
            adding = false; vbox.classList.remove('is-busy'); vbtn.textContent = 'Add video';
            if (!r.ok) { vnote(errMsg(r, 'That video could not be added. Try again.'), true); vin.focus(); return; }
            vin.value = '';
            vlist.appendChild(videoTile(r.data.video));
            applyState(r.data); mediaUi();
            vnote(r.data.video.title ? 'Added: ' + r.data.video.title : 'Video added. Give it a title below.', false);
        });
    }
    vbtn.addEventListener('click', addVideo);
    vin.addEventListener('paste', function () { setTimeout(function () { if (/youtu\.?be/i.test(vin.value)) addVideo(); }, 0); });
    vlist.addEventListener('click', function (e) {
        var btn = e.target.closest('button'); if (!btn) return;
        var tile = btn.closest('.bf-vid'), confirmBox = $('.bf-ph__confirm', tile);
        if (btn.hasAttribute('data-play')) {
            var f = document.createElement('iframe');
            f.src = btn.dataset.embed; f.title = 'YouTube video';
            f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            f.setAttribute('allowfullscreen', ''); f.referrerPolicy = 'strict-origin-when-cross-origin';
            btn.innerHTML = ''; btn.appendChild(f); btn.removeAttribute('data-play');
            return;
        }
        if (btn.hasAttribute('data-remove')) { confirmBox.hidden = false; $('[data-yes]', confirmBox).focus(); return; }
        if (btn.hasAttribute('data-no')) { confirmBox.hidden = true; return; }
        if (btn.hasAttribute('data-yes')) {
            btn.disabled = true;
            api('DELETE', media.dataset.videoBase + '/' + tile.dataset.video).then(function (r) {
                btn.disabled = false;
                if (!r.ok && r.status !== 404) { toast(errMsg(r, 'The video could not be removed. Try again.'), 'bad'); return; }
                tile.remove(); applyState(r.data); mediaUi(); toast('Video removed.');
            });
        }
    });
    vlist.addEventListener('change', function (e) {
        var inp = e.target.closest('[data-vtitle]'); if (!inp) return;
        var tile = inp.closest('.bf-vid');
        api('PATCH', media.dataset.videoBase + '/' + tile.dataset.video, { title: inp.value }).then(function (r) {
            if (r.ok) { flash(inp); if (r.data.status) applyState(r.data); } else toast(errMsg(r, 'The title could not be saved. Try again.'), 'bad');
        });
    });
    if (window.Sortable) {
        Sortable.create(vlist, {
            animation: 160, handle: '.bf-vid__grip', ghostClass: 'is-ghost',
            onEnd: function (e) {
                if (e.oldIndex === e.newIndex) return;
                var ids = $$('[data-video]', vlist).map(function (v) { return +v.dataset.video; });
                api('POST', media.dataset.videoOrderUrl, { ids: ids }).then(function (r) { toast(r.ok ? 'Order saved.' : errMsg(r, 'The new order could not be saved.'), r.ok ? '' : 'bad'); });
            }
        });
    }

    // ---------------------------------------------------------------- delete dialog
    $$('[data-open-modal]').forEach(function (b) { b.addEventListener('click', function () { var m = document.getElementById(b.dataset.openModal); m.classList.remove('hidden'); m.classList.add('flex'); }); });
    $$('[data-close-modal]').forEach(function (b) { b.addEventListener('click', function () { var m = b.closest('[role=dialog]'); m.classList.add('hidden'); m.classList.remove('flex'); }); });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        $$('[role=dialog]').forEach(function (m) { m.classList.add('hidden'); m.classList.remove('flex'); });
        $$('.bf-ph__confirm').forEach(function (c) { c.hidden = true; });
    });

    mediaUi();
    checklist();
})();
</script>
