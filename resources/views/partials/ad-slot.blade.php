{{-- One ad unit, ready for Google AdSense (App\Support\Ads has the settings).
     @include('partials.ad-slot', ['format' => 'leaderboard'|'rectangle'|'halfpage'|'inarticle'|'responsive', 'slot' => 'optional-name'])
     Optional: 'ad_class' (extra classes on the outer element), 'ad_band' => true (a full-width row with the
     page container inside, for use between page sections).
     rg_settings.ads_mode: placeholder (default) = a reserved box marked "Advertisement", no external request;
     adsense = a real unit (ads_client + ads_slot_{format}), the AdSense script loads once, async; off = nothing.
     Every format reserves its space (min-height) so a unit never moves the page when it fills.
     leaderboard 728x90 (phones 320x100) · rectangle 300x250 · halfpage 300x600, screens >= 1280px only ·
     inarticle fluid, fits a text column · responsive full width. --}}
@php
    $adFormat = \App\Support\Ads::format($format ?? null);
    $adMode = \App\Support\Ads::mode();
    $adUnit = $adMode === 'adsense' ? \App\Support\Ads::unit($adFormat) : null;
    // included views inherit the parent's variables: only take plain strings
    $adName = (isset($slot) && is_string($slot) && trim($slot) !== '') ? trim($slot) : $adFormat;
    $adClass = (isset($ad_class) && is_string($ad_class)) ? $ad_class : '';
    $adBand = ($ad_band ?? false) === true;
    $adShow = $adMode === 'placeholder' || ($adMode === 'adsense' && $adUnit);
    $adHint = \App\Support\Ads::HINTS[$adFormat];
@endphp
@if($adMode !== 'off')
@pushOnce('head', 'rg-ads-css')
<style>
    /* ---------- ad units (partials/ad-slot.blade.php, App\Support\Ads) ---------- */
    .rg-ad { display: block; width: 100%; text-align: center; clear: both; }
    .rg-ad--flow { margin: 2.5rem auto; }
    .rg-ad__slot { position: relative; width: 100%; margin: 0 auto; }
    .rg-ad__label { display: block; margin-bottom: .45rem; font: 700 .62rem/1 Inter, ui-sans-serif, system-ui, sans-serif; letter-spacing: .2em; text-transform: uppercase; color: #94a3b8; }
    .rg-ad__ins { display: block; width: 100%; min-height: inherit; }
    .rg-ad__box { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .4rem; width: 100%; min-height: inherit; border: 1px dashed #cbd5e1; border-radius: 1rem; background: #f8fafc; }
    .rg-ad__tag { font: 800 .64rem/1 Inter, ui-sans-serif, system-ui, sans-serif; letter-spacing: .22em; text-transform: uppercase; color: #64748b; }
    .rg-ad__size { font: 600 .78rem/1 Inter, ui-sans-serif, system-ui, sans-serif; color: #94a3b8; font-variant-numeric: tabular-nums; }
    .rg-ad__size--phone { display: none; }
    @media (max-width: 767px) { .rg-ad--leaderboard .rg-ad__size--phone { display: inline; } .rg-ad--leaderboard .rg-ad__size--desk { display: none; } }
    /* reserved space per format */
    .rg-ad--leaderboard .rg-ad__slot { max-width: 728px; min-height: 100px; }
    @media (min-width: 768px) { .rg-ad--leaderboard .rg-ad__slot { min-height: 90px; } }
    .rg-ad--rectangle .rg-ad__slot { max-width: 300px; min-height: 250px; }
    .rg-ad--halfpage { display: none; }
    @media (min-width: 1280px) { .rg-ad--halfpage { display: block; } .rg-ad--halfpage .rg-ad__slot { max-width: 300px; min-height: 600px; } }
    .rg-ad--inarticle .rg-ad__slot { min-height: 280px; }
    .rg-ad--responsive .rg-ad__slot { min-height: 280px; }
    @media (min-width: 768px) { .rg-ad--responsive .rg-ad__slot { min-height: 250px; } }
    .rg-ad-band { width: 100%; }
    /* sidebar rail (partials/page-aside): the page tools stick for most of the page, then a half-page unit takes over */
    .rg-ad-rail { display: none; }
    @media (min-width: 1280px) {
        .rg-ad-rail { display: flex; flex-direction: column; align-self: stretch; min-width: 0; }
        .rg-ad-rail__top { flex: 1 1 auto; min-height: 0; }
        .rg-ad-rail__end { display: none; flex: 0 0 auto; padding-top: 2rem; }
        .rg-ad-rail.is-long .rg-ad-rail__end { display: block; }
        .rg-ad-rail__stick { position: sticky; top: calc(var(--rg-header-h, 76px) + 1.5rem); }
    }
    .pk-aside .rg-ad--rectangle { flex-shrink: 0; }
    /* a unit marked --norail gives way on wide screens when the sidebar beside it shows its half-page unit */
    @media (min-width: 1280px) { .pk-grid:has(.rg-ad-rail.is-long) .rg-ad--norail { display: none; } }
</style>
@endPushOnce
@pushOnce('scripts', 'rg-ads-js')
<script>
(function () {
    // sidebar rail: show the half-page unit only beside a column long enough to give it room
    function rails() {
        var wide = window.matchMedia('(min-width: 1280px)').matches;
        document.querySelectorAll('.rg-ad-rail').forEach(function (r) {
            var end = r.querySelector('.rg-ad-rail__end'), aside = r.querySelector('.pk-aside');
            var main = r.parentNode ? r.parentNode.querySelector('[data-pk-main]') : null;
            var h = main ? main.offsetHeight : 0, a = aside ? aside.offsetHeight : 0;
            var e = Math.round(Math.min(1800, Math.max(720, h * 0.32)));
            var on = !!(wide && end && h - a >= e + 200);
            if (end) end.style.height = on ? e + 'px' : '';
            r.classList.toggle('is-long', on);
        });
        if (window.rgAdsFill) window.rgAdsFill();
    }
    var t;
    function later() { clearTimeout(t); t = setTimeout(rails, 150); }
    rails();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', rails);
    window.addEventListener('load', rails);
    window.addEventListener('resize', later);
    if (window.ResizeObserver) {
        var ro = new ResizeObserver(later);
        document.querySelectorAll('.rg-ad-rail').forEach(function (r) { var m = r.parentNode && r.parentNode.querySelector('[data-pk-main]'); if (m) ro.observe(m); });
    }
})();
</script>
@endPushOnce
@endif
@if($adMode === 'adsense' && $adUnit)
@pushOnce('head', 'rg-adsense-lib')
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adUnit['data-ad-client'] }}" crossorigin="anonymous"></script>
<script>
    // fill units as they become visible (the half-page unit only shows on wide screens)
    window.rgAdsFill = function () {
        document.querySelectorAll('ins.rg-ad__ins:not(.adsbygoogle)').forEach(function (el) {
            if (!el.offsetWidth) return;
            el.classList.add('adsbygoogle');
            try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {}
        });
    };
    document.addEventListener('DOMContentLoaded', function () { window.rgAdsFill(); });
</script>
@endPushOnce
@endif
@if($adShow)
@php $adInner = $adMode === 'adsense'
    ? '<span class="rg-ad__label">Advertisement</span><div class="rg-ad__slot"><ins class="rg-ad__ins"' . collect($adUnit)->map(fn ($v, $k) => ' ' . $k . '="' . e($v) . '"')->implode('') . '></ins></div>'
    : '<div class="rg-ad__slot"><div class="rg-ad__box"><span class="rg-ad__tag">Advertisement</span><span class="rg-ad__size rg-ad__size--desk">' . e($adHint[0]) . '</span><span class="rg-ad__size rg-ad__size--phone">' . e($adHint[1]) . '</span></div></div>'; @endphp
@if($adBand)
<div class="rg-ad-band {{ $adClass }}" data-pk-notoc><div class="pk-wrap"><div class="rg-ad rg-ad--{{ $adFormat }}" data-rg-ad="{{ $adName }}" @if($adMode === 'placeholder') aria-hidden="true" @endif>{!! $adInner !!}</div></div></div>
@else
<div class="rg-ad rg-ad--{{ $adFormat }} {{ $adFormat === 'inarticle' ? 'rg-ad--flow' : '' }} {{ $adClass }}" data-rg-ad="{{ $adName }}" data-pk-notoc @if($adMode === 'placeholder') aria-hidden="true" @endif>{!! $adInner !!}</div>
@endif
@endif
