{{-- Interactive Philippines map (/philippines-map), App\Http\Controllers\MapController.
     Shapes: database/data/ph_map.json (tools/map/build_ph_map.php). Province data: database/data/map/
     (php artisan rg:map-data), fetched from /philippines-map/data/{slug}.json when a province is opened. --}}
@extends('layouts.public')

@php
    $W = (int) $shapes['w'];
    $H = (float) $shapes['h'];
    $byKey = collect($rows)->keyBy('key');
    $title = 'Philippines Map: Click a Province to See What to Do There';
    $metaTitle = 'Interactive Philippines Map: Tourist Spots by Province';
    $metaDesc = 'Click any of the 82 provinces on our Philippines map to see its tourist spots, town guides, festivals and local food, with photos and links to each guide.';
    $totals = [
        'towns' => collect($rows)->sum('towns'),
        'places' => collect($rows)->sum('places'),
        'fiestas' => collect($rows)->sum('fiestas'),
    ];
    // one tint per region, in three families: Luzon blue-green, Visayas amber, Mindanao rose-violet
    $tint = [
        'CAR' => '#a3d9c0', 'I' => '#b3dcf0', 'II' => '#95cbe4', 'III' => '#b9e0b5', 'NCR' => '#6fb7de', 'IV-A' => '#a2d2ec',
        'IV-B' => '#a9e0cf', 'V' => '#94cdb9',
        'VI' => '#f7d08f', 'VII' => '#f3c27d', 'VIII' => '#f9dba3', 'NIR' => '#f1ca93',
        'IX' => '#e9b8d4', 'X' => '#d9b3e6', 'XI' => '#f0c0b0', 'XII' => '#c9b8ec', 'XIII' => '#f2c9de', 'BARMM' => '#bfc6ef',
    ];
    $groups = [];
    foreach ($rows as $r) $groups[$r['island']][$r['region']][] = $r;
    $islandOrder = ['Luzon', 'Visayas', 'Mindanao'];
    $rowsJson = collect($rows)->map(fn ($r) => array_intersect_key($r, array_flip(['key', 'slug', 'name', 'region', 'rcode', 'island', 'places', 'towns', 'fiestas', 'foods', 'guide'])))->values();
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@section('og_image', asset(\App\Support\SocialImage::MAP))

@push('head')
<style>
    .mx-hero { background: linear-gradient(180deg, #f2f8fc 0%, #fff 100%); border-bottom: 1px solid #e8eef3; }
    .mx-hero__in { max-width: 80rem; margin: 0 auto; padding: 1.6rem 1rem 1.4rem; }
    @media (min-width: 640px) { .mx-hero__in { padding: 2rem 1.5rem 1.6rem; } }
    @media (min-width: 1024px) { .mx-hero__in { padding: 2.4rem 2rem 1.8rem; } }
    .mx-crumbs { display: flex; gap: .4rem; font-size: .8rem; color: #64748b; }
    .mx-crumbs a:hover { color: var(--rg-ocean); }
    .mx-kicker { margin-top: .9rem; font-size: .72rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: var(--rg-coral); }
    .mx-h1 { margin-top: .35rem; font-family: 'Plus Jakarta Sans', Inter, sans-serif; font-weight: 800; font-size: clamp(1.6rem, 3.4vw, 2.5rem); line-height: 1.12; color: #0b1b2b; letter-spacing: -.02em; max-width: 48rem; }
    .mx-lede { margin-top: .7rem; color: #475569; max-width: 46rem; font-size: 1.02rem; line-height: 1.6; }
    .mx-stats { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
    .mx-stat { display: inline-flex; align-items: baseline; gap: .35rem; padding: .35rem .75rem; border-radius: 999px; background: #fff; border: 1px solid #e2e8f0; font-size: .82rem; color: #475569; }
    .mx-stat b { color: #0b1b2b; font-size: .95rem; }

    .mx-app { max-width: 80rem; margin: 0 auto; padding: 1rem; display: grid; gap: 1rem; }
    @media (min-width: 640px) { .mx-app { padding: 1.25rem 1.5rem; } }
    @media (min-width: 1024px) { .mx-app { grid-template-columns: minmax(0, 1fr) 380px; padding: 1.5rem 2rem 2rem; gap: 1.5rem; align-items: start; } }
    .mx-mapcol { position: relative; }
    @media (min-width: 1024px) { .mx-mapcol { position: sticky; top: calc(var(--rg-header-h) + 12px); } }
    .mx-tools { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: .6rem; }
    .mx-search { position: relative; flex: 1 1 14rem; }
    .mx-search input { width: 100%; height: 2.6rem; padding: 0 .9rem 0 2.3rem; border: 1px solid #d5dee6; border-radius: .8rem; font-size: .92rem; background: #fff; }
    .mx-search input:focus { outline: none; border-color: var(--rg-ocean); box-shadow: 0 0 0 3px rgba(19, 102, 156, .15); }
    .mx-search svg { position: absolute; left: .75rem; top: 50%; width: 1rem; height: 1rem; transform: translateY(-50%); color: #94a3b8; }
    .mx-tabs { display: inline-flex; padding: .2rem; border-radius: .8rem; background: #eef3f7; gap: .15rem; }
    .mx-tab { padding: .45rem .8rem; border-radius: .6rem; font-size: .82rem; font-weight: 700; color: #475569; }
    .mx-tab.is-on { background: #fff; color: var(--rg-ocean); box-shadow: var(--rg-shadow-sm); }

    .mx-map { position: relative; overflow: hidden; border-radius: 1.25rem; border: 1px solid #dfe8ef;
        background: radial-gradient(1200px 600px at 30% 20%, #eaf5fb 0%, #dcecf6 55%, #cfe4f2 100%); height: min(78vh, 900px); min-height: 420px; touch-action: pan-y; user-select: none; -webkit-user-select: none; }
    @media (max-width: 1023px) { .mx-map { height: 64vh; } }
    .mx-map.is-zoomed { touch-action: none; }
    .mx-map svg { width: 100%; height: 100%; display: block; cursor: grab; }
    .mx-map.is-drag svg { cursor: grabbing; }
    .mx-prov { stroke: #fff; stroke-width: .6; stroke-linejoin: round; vector-effect: non-scaling-stroke; transition: fill .18s ease, opacity .25s ease; cursor: pointer; fill-rule: evenodd; }
    .mx-prov:hover, .mx-prov.is-hover { fill: #ffcf5c !important; }
    .mx-prov.is-on { fill: var(--rg-coral) !important; stroke: #fff; stroke-width: 1.2; }
    .mx-prov.is-dim { opacity: .28; }
    .mx-prov:focus { outline: none; fill: #ffcf5c !important; }
    .mx-pin { transition: r .15s ease; pointer-events: none; }
    .mx-pin.is-big { stroke-width: 2; }
    .mx-zoom { position: absolute; right: .75rem; top: .75rem; display: flex; flex-direction: column; gap: .35rem; z-index: 2; }
    .mx-zoom button { width: 2.4rem; height: 2.4rem; display: grid; place-items: center; border-radius: .7rem; background: #fff; color: #0b1b2b; box-shadow: var(--rg-shadow-md); border: 1px solid #e2e8f0; }
    .mx-zoom button:hover { color: var(--rg-ocean); }
    .mx-zoom svg { width: 1.1rem; height: 1.1rem; }
    .mx-hint { position: absolute; left: .75rem; bottom: .75rem; z-index: 2; padding: .4rem .7rem; border-radius: .6rem; background: rgba(255, 255, 255, .9); font-size: .75rem; color: #475569; box-shadow: var(--rg-shadow-sm); pointer-events: none; }
    .mx-tip { position: absolute; z-index: 3; pointer-events: none; min-width: 11rem; max-width: 15rem; padding: .55rem .7rem; border-radius: .75rem; background: #0b1b2b; color: #fff; font-size: .78rem; line-height: 1.35; box-shadow: 0 12px 30px -10px rgba(11, 27, 43, .5); opacity: 0; transform: translateY(4px); transition: opacity .12s ease, transform .12s ease; }
    .mx-tip.is-on { opacity: 1; transform: none; }
    .mx-tip b { display: block; font-size: .9rem; }
    .mx-tip span { color: #a9c3d6; }
    .mx-credit { margin-top: .5rem; font-size: .7rem; color: #94a3b8; }

    .mx-list { background: #fff; border: 1px solid #e5ecf2; border-radius: 1.25rem; padding: .5rem; }
    @media (min-width: 1024px) { .mx-list { max-height: calc(100vh - var(--rg-header-h) - 36px); overflow: auto; position: sticky; top: calc(var(--rg-header-h) + 12px); } }
    .mx-isl { padding: .7rem .7rem .2rem; font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: #94a3b8; }
    .mx-reg { margin: .2rem 0 .1rem; padding: .35rem .7rem; font-size: .8rem; font-weight: 700; color: #0b1b2b; display: flex; align-items: center; gap: .45rem; }
    .mx-reg i { width: .7rem; height: .7rem; border-radius: .2rem; display: inline-block; border: 1px solid rgba(11,27,43,.12); }
    .mx-row { display: flex; align-items: center; gap: .4rem; border-radius: .7rem; }
    .mx-row:hover, .mx-row.is-hover { background: #f1f7fb; }
    .mx-row button { flex: 1; min-width: 0; text-align: left; padding: .45rem .7rem; }
    .mx-row button strong { display: block; font-size: .9rem; color: #0b1b2b; font-weight: 600; }
    .mx-row button small { display: block; font-size: .74rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mx-row a { flex: none; margin-right: .4rem; font-size: .72rem; font-weight: 700; color: var(--rg-ocean); padding: .25rem .5rem; border-radius: .5rem; }
    .mx-row a:hover { background: #e3f0f8; }
    .mx-row.is-hide, .mx-regbox.is-hide, .mx-islbox.is-hide { display: none; }
    .mx-empty { padding: 1rem; font-size: .85rem; color: #64748b; }

    /* modal */
    .mx-modal { position: fixed; inset: 0; z-index: 80; visibility: hidden; }
    .mx-modal.is-open { visibility: visible; }
    .mx-modal__bg { position: absolute; inset: 0; background: rgba(11, 27, 43, .38); opacity: 0; transition: opacity .3s ease; backdrop-filter: blur(1.5px); }
    .mx-modal.is-open .mx-modal__bg { opacity: 1; }
    @media (min-width: 1024px) { .mx-modal__bg { background: linear-gradient(90deg, rgba(11, 27, 43, .05) 0%, rgba(11, 27, 43, .28) 60%); backdrop-filter: none; } }
    .mx-panel { position: absolute; left: 0; right: 0; bottom: 0; height: 88vh; background: #fff; border-radius: 1.4rem 1.4rem 0 0; box-shadow: 0 -20px 60px -20px rgba(11, 27, 43, .45);
        display: flex; flex-direction: column; overflow: hidden; transform: translateY(100%); transition: transform .45s cubic-bezier(.2, .8, .2, 1); }
    .mx-modal.is-open .mx-panel { transform: none; }
    @media (min-width: 1024px) {
        .mx-panel { left: auto; right: 1rem; top: calc(var(--rg-header-h) + 12px); bottom: 1rem; height: auto; width: min(700px, 50vw); border-radius: 1.4rem;
            transform: translateX(40px) scale(.94); opacity: 0; transform-origin: var(--ox, 0%) var(--oy, 50%); transition: transform .5s cubic-bezier(.2, .8, .2, 1), opacity .3s ease; }
        .mx-modal.is-open .mx-panel { transform: none; opacity: 1; }
    }
    .mx-grab { display: block; width: 2.6rem; height: .3rem; border-radius: 1rem; background: #cbd5e1; margin: .55rem auto 0; flex: none; }
    @media (min-width: 1024px) { .mx-grab { display: none; } }
    .mx-scroll { overflow: auto; flex: 1; overscroll-behavior: contain; }
    .mx-cover { position: relative; min-height: 11rem; background: linear-gradient(135deg, #13669c, #0b1b2b); color: #fff; display: flex; align-items: flex-end; }
    .mx-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .mx-cover::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(11, 27, 43, .05) 0%, rgba(11, 27, 43, .25) 40%, rgba(11, 27, 43, .85) 100%); }
    .mx-cover__in { position: relative; z-index: 1; padding: 3.5rem 1.25rem 1.1rem; width: 100%; }
    @media (min-width: 640px) { .mx-cover { min-height: 14rem; } .mx-cover__in { padding: 4.5rem 1.6rem 1.25rem; } }
    .mx-chiprow { display: flex; flex-wrap: wrap; gap: .35rem; }
    .mx-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .6rem; border-radius: 999px; font-size: .7rem; font-weight: 700; background: rgba(255, 255, 255, .18); backdrop-filter: blur(4px); color: #fff; }
    .mx-name { margin-top: .4rem; font-family: 'Plus Jakarta Sans', Inter, sans-serif; font-weight: 800; font-size: clamp(1.6rem, 4vw, 2.2rem); line-height: 1.05; letter-spacing: -.02em; }
    .mx-credit-c { position: absolute; right: .6rem; top: .6rem; z-index: 1; font-size: .62rem; color: rgba(255, 255, 255, .85); background: rgba(11, 27, 43, .45); padding: .15rem .45rem; border-radius: .4rem; max-width: 60%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mx-x { position: absolute; z-index: 3; left: .75rem; top: .75rem; width: 2.4rem; height: 2.4rem; display: grid; place-items: center; border-radius: 999px; background: rgba(255, 255, 255, .92); color: #0b1b2b; box-shadow: var(--rg-shadow-md); }
    .mx-x svg { width: 1.1rem; height: 1.1rem; }
    .mx-body { padding: 1.1rem 1.25rem 1.5rem; }
    @media (min-width: 640px) { .mx-body { padding: 1.25rem 1.6rem 1.75rem; } }
    .mx-sum { color: #334155; line-height: 1.6; font-size: .95rem; }
    .mx-counts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .5rem; margin-top: 1rem; }
    .mx-count { padding: .6rem .5rem; border-radius: .9rem; background: #f4f8fb; text-align: center; }
    .mx-count b { display: block; font-size: 1.2rem; font-weight: 800; color: #0b1b2b; font-family: 'Plus Jakarta Sans', Inter, sans-serif; }
    .mx-count span { font-size: .7rem; color: #64748b; }
    .mx-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
    .mx-ptabs { position: sticky; top: 0; z-index: 2; display: flex; gap: .2rem; overflow-x: auto; padding: .6rem 1.25rem; background: rgba(255, 255, 255, .96); border-bottom: 1px solid #edf2f6; backdrop-filter: blur(6px); scrollbar-width: none; }
    @media (min-width: 640px) { .mx-ptabs { padding: .6rem 1.6rem; } }
    .mx-ptab { flex: none; padding: .45rem .8rem; border-radius: 999px; font-size: .8rem; font-weight: 700; color: #475569; }
    .mx-ptab.is-on { background: #0b1b2b; color: #fff; }
    .mx-ptab small { opacity: .65; margin-left: .2rem; }
    .mx-sec { display: none; }
    .mx-sec.is-on { display: block; }
    .mx-filters { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .8rem; }
    .mx-f { padding: .3rem .65rem; border-radius: 999px; font-size: .74rem; font-weight: 700; border: 1px solid #e2e8f0; color: #475569; background: #fff; }
    .mx-f.is-on { border-color: var(--rg-ocean); color: var(--rg-ocean); background: #eef6fb; }
    .mx-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
    @media (min-width: 640px) { .mx-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .mx-card { display: flex; flex-direction: column; border-radius: 1rem; overflow: hidden; background: #fff; border: 1px solid #e8eef3; transition: transform .2s ease, box-shadow .2s ease; animation: mxUp .45s both cubic-bezier(.2, .8, .2, 1); }
    a.mx-card:hover, .mx-card.is-hover { transform: translateY(-2px); box-shadow: var(--rg-shadow-md); }
    .mx-card__img { position: relative; aspect-ratio: 4 / 3; background: linear-gradient(135deg, #e3f0f8, #f6efe2); overflow: hidden; }
    .mx-card__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s ease; }
    a.mx-card:hover .mx-card__img img { transform: scale(1.05); }
    .mx-card__ph { position: absolute; inset: 0; display: grid; place-items: center; color: #8fb3c9; }
    .mx-card__ph svg { width: 2rem; height: 2rem; }
    .mx-type { position: absolute; left: .45rem; top: .45rem; padding: .15rem .5rem; border-radius: 999px; font-size: .64rem; font-weight: 800; background: rgba(255, 255, 255, .93); color: #0b1b2b; }
    .mx-card__b { padding: .6rem .7rem .7rem; display: flex; flex-direction: column; gap: .15rem; flex: 1; }
    .mx-card__t { font-weight: 700; font-size: .86rem; color: #0b1b2b; line-height: 1.25; }
    .mx-card__s { font-size: .72rem; color: #64748b; }
    .mx-card__p { font-size: .74rem; color: #475569; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; margin-top: .15rem; }
    .mx-card__c { margin-top: auto; padding-top: .35rem; font-size: .6rem; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mx-more { margin-top: .9rem; width: 100%; padding: .65rem; border-radius: .8rem; border: 1px dashed #c7d6e2; font-size: .82rem; font-weight: 700; color: var(--rg-ocean); }
    .mx-more:hover { background: #f4f9fc; }
    .mx-rows { display: grid; gap: .5rem; }
    .mx-lrow { display: flex; gap: .75rem; align-items: center; padding: .65rem .75rem; border-radius: .9rem; border: 1px solid #e8eef3; animation: mxUp .45s both cubic-bezier(.2, .8, .2, 1); }
    a.mx-lrow:hover { border-color: #b9d7ea; background: #f7fbfd; }
    .mx-lrow__img { width: 3.6rem; height: 3.6rem; border-radius: .7rem; overflow: hidden; flex: none; background: linear-gradient(135deg, #fdf0dc, #f7e3e0); display: grid; place-items: center; color: #d08b53; }
    .mx-lrow__img img { width: 100%; height: 100%; object-fit: cover; }
    .mx-lrow__img svg { width: 1.4rem; height: 1.4rem; }
    .mx-lrow__b { min-width: 0; flex: 1; }
    .mx-lrow__t { display: block; font-weight: 700; font-size: .9rem; color: #0b1b2b; }
    .mx-lrow__s { display: block; font-size: .74rem; color: #64748b; }
    .mx-lrow__p { display: block; font-size: .78rem; color: #475569; line-height: 1.45; margin-top: .15rem; }
    .mx-lrow > svg { width: 1rem; height: 1rem; color: #94a3b8; flex: none; }
    .mx-month svg { width: 1.4rem; height: 1.4rem; }
    .mx-month { width: 3.6rem; height: 3.6rem; border-radius: .8rem; flex: none; display: grid; place-items: center; background: #fdeef5; color: #be185d; font-weight: 800; font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; }
    .mx-known { display: flex; flex-wrap: wrap; gap: .45rem; }
    .mx-known a { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .75rem; border-radius: 999px; border: 1px solid #e2e8f0; font-size: .8rem; font-weight: 600; color: #0b1b2b; animation: mxUp .4s both; }
    .mx-known a:hover { border-color: var(--rg-ocean); color: var(--rg-ocean); }
    .mx-known small { font-size: .66rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: #94a3b8; }
    .mx-h3 { font-family: 'Plus Jakarta Sans', Inter, sans-serif; font-weight: 800; font-size: 1.02rem; color: #0b1b2b; margin: 0 0 .7rem; }
    .mx-note { font-size: .8rem; color: #64748b; margin: -.3rem 0 .8rem; }
    .mx-skel { height: 6rem; border-radius: 1rem; background: linear-gradient(90deg, #f1f5f9 0%, #e2e8f0 50%, #f1f5f9 100%); background-size: 200% 100%; animation: mxSk 1.2s infinite; }
    @keyframes mxUp { from { opacity: 0; transform: translateY(10px); } }
    @keyframes mxSk { to { background-position: -200% 0; } }
    @media (prefers-reduced-motion: reduce) { .mx-panel, .mx-card, .mx-lrow, .mx-known a, .mx-prov { transition: none !important; animation: none !important; } }

    .mx-text { max-width: 80rem; margin: 0 auto; padding: 1rem 1rem 3rem; }
    @media (min-width: 1024px) { .mx-text { padding: 1rem 2rem 4rem; } }
    .mx-text h2 { font-family: 'Plus Jakarta Sans', Inter, sans-serif; font-weight: 800; font-size: 1.35rem; color: #0b1b2b; margin: 1.5rem 0 .6rem; }
    .mx-text p { color: #475569; line-height: 1.7; max-width: 48rem; margin: .5rem 0; }
</style>
@endpush

@section('content')
@php
    $home = url('/');
    $ld = ["\x40context" => 'https://schema.org', '@graph' => [
        [
            '@type' => 'WebPage', 'name' => $title, 'description' => $metaDesc, 'url' => $url, 'inLanguage' => 'en-PH',
            'isPartOf' => app(\App\Services\SchemaGenerator::class)->websiteRef(),
            'about' => ['@type' => 'Country', 'name' => 'Philippines'],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Destinations', 'item' => route('destinations.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Philippines map', 'item' => $url],
            ],
        ],
    ]];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<section class="mx-hero">
    <div class="mx-hero__in">
        <nav class="mx-crumbs" aria-label="Breadcrumb"><a href="{{ url('/') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('destinations.index') }}">Destinations</a><span aria-hidden="true">/</span><span>Philippines map</span></nav>
        <p class="mx-kicker">Interactive map</p>
        <h1 class="mx-h1">{{ $title }}</h1>
        <p class="mx-lede">Tap a province to open what our guides cover there: tourist spots with photos, town guides, festivals and the food to look for. Drag to move around and zoom in on the smaller islands.</p>
        <div class="mx-stats">
            <span class="mx-stat"><b>{{ count($rows) }}</b> provinces</span>
            @if($totals['towns'])<span class="mx-stat"><b>{{ number_format($totals['towns']) }}</b> town guides</span>@endif
            @if($totals['places'])<span class="mx-stat"><b>{{ number_format($totals['places']) }}</b> places with photos</span>@endif
            @if($totals['fiestas'])<span class="mx-stat"><b>{{ number_format($totals['fiestas']) }}</b> festivals</span>@endif
        </div>
    </div>
</section>

<div class="mx-app" data-mx>
    <div class="mx-mapcol">
        <div class="mx-tools">
            <label class="mx-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7.5"/><path d="m20.5 20.5-4-4"/></svg>
                <input type="search" placeholder="Find a province or region" aria-label="Find a province or region" data-mx-q autocomplete="off">
            </label>
            <div class="mx-tabs" role="group" aria-label="Island group">
                @foreach(['All', 'Luzon', 'Visayas', 'Mindanao'] as $i => $isl)
                    <button type="button" class="mx-tab {{ $i === 0 ? 'is-on' : '' }}" data-mx-island="{{ $i === 0 ? '' : $isl }}">{{ $isl }}</button>
                @endforeach
            </div>
        </div>
        <div class="mx-map" data-mx-map>
            <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Map of the provinces of the Philippines">
                <g data-mx-provs>
                    @foreach($shapes['provinces'] as $p)
                        @php $r = $byKey[$p['key']] ?? null; @endphp
                        <path class="mx-prov" d="{{ $p['d'] }}" fill="{{ $tint[$p['rcode']] ?? '#dbe7ef' }}" data-k="{{ \App\Services\MapExplorer::slug($p['key']) }}" data-b="{{ implode(',', $p['b']) }}" tabindex="0" role="button" aria-label="{{ $p['key'] }}{{ $p['part'] && $p['key'] !== $p['part'] && $p['key'] !== 'Metro Manila' ? ' (' . $p['part'] . ')' : '' }}, {{ $p['region'] }}"><title>{{ $p['key'] }}</title></path>
                    @endforeach
                </g>
                <g data-mx-pins></g>
            </svg>
            <div class="mx-zoom">
                <button type="button" data-mx-zoom="in" aria-label="Zoom in"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></button>
                <button type="button" data-mx-zoom="out" aria-label="Zoom out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14"/></svg></button>
                <button type="button" data-mx-zoom="reset" aria-label="Show the whole country"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
            </div>
            <p class="mx-hint" data-mx-hint>Click a province · drag to move · Ctrl + scroll to zoom</p>
            <div class="mx-tip" data-mx-tip role="status" aria-live="polite"></div>
        </div>
        <p class="mx-credit">{{ $shapes['credit'] ?? '' }}. Province borders are for travel orientation only.</p>
    </div>

    <aside class="mx-list" aria-label="Provinces">
        @foreach($islandOrder as $isl)
            @continue(empty($groups[$isl]))
            <div class="mx-islbox" data-mx-islbox="{{ $isl }}">
                <p class="mx-isl">{{ $isl }}</p>
                @foreach($groups[$isl] as $region => $list)
                    <div class="mx-regbox" data-mx-regbox>
                        <p class="mx-reg"><i style="background: {{ $tint[$list[0]['rcode']] ?? '#dbe7ef' }}"></i>{{ $region }}</p>
                        @foreach($list as $r)
                            <div class="mx-row" data-mx-row="{{ $r['slug'] }}" data-q="{{ strtolower($r['name'] . ' ' . $r['region'] . ' ' . $r['rcode']) }}">
                                <button type="button" data-mx-open="{{ $r['slug'] }}">
                                    <strong>{{ $r['name'] }}</strong>
                                    <small>{{ collect([$r['places'] ? $r['places'] . ' places' : null, $r['towns'] ? $r['towns'] . ' towns' : null, $r['fiestas'] ? $r['fiestas'] . ' festivals' : null])->filter()->implode(' · ') ?: 'Guides on the way' }}</small>
                                </button>
                                @if(!empty($r['guide']))<a href="{{ url($r['guide']) }}">Guide</a>@endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endforeach
        <p class="mx-empty" data-mx-empty hidden>No province matches that name.</p>
    </aside>
</div>

<section class="mx-text">
    <h2>How to use the map</h2>
    <p>The map shows all 82 provinces, colored by region. Click or tap a province, or pick it from the list, and a panel opens with what our guides cover there: the tourist spots we have photographed, a guide for each town, the festivals with their months and the dishes the province is known for. Every place links to the guide that describes it, so the map works as a starting point for planning a trip one province at a time.</p>
    <p>Photos on the map come from Wikimedia Commons and similar free sources and carry their photographers' credits. Places without a photo we could check are still listed in the town guides. The map is updated as new town guides and festival pages are published.</p>
</section>

<div class="mx-modal" data-mx-modal aria-hidden="true">
    <div class="mx-modal__bg" data-mx-close></div>
    <div class="mx-panel" role="dialog" aria-modal="true" aria-labelledby="mxName" data-mx-panel>
        <span class="mx-grab" aria-hidden="true"></span>
        <button type="button" class="mx-x" data-mx-close aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        <div class="mx-scroll" data-mx-body></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var ROWS = @json($rowsJson);
    var PROJ = @json($shapes['proj']);
    var W = {{ $W }}, H = {{ $H }};
    var DATA_URL = @json(url('/philippines-map/data')) + '/';
    var GROUP_LABEL = @json(\App\Services\MapExplorer::GROUP_LABEL);
    var GROUP_COLOR = { sea: '#0e7490', water: '#0f766e', hills: '#4d7c0f', heritage: '#b45309', church: '#7c3aed', parks: '#15803d', food: '#c2410c', other: '#475569' };
    var MONTHS = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var ICON = {
        pin: '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>',
        bowl: '<path d="M4 11h16a8 8 0 0 1-16 0z"/><path d="M9 7V4M12 7V4M15 7V4"/>',
        arrow: '<path d="M5 12h14M13 5l7 7-7 7"/>',
        town: '<path d="M3 21h18M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/>',
        fest: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>'
    };
    function svg(k, cls) { return '<svg' + (cls ? ' class="' + cls + '"' : '') + ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICON[k] + '</svg>'; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return [].slice.call((r || document).querySelectorAll(s)); }
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

    var byslug = {}; ROWS.forEach(function (r) { byslug[r.slug] = r; });
    var mapBox = $('[data-mx-map]'), svgEl = $('svg', mapBox), pinsG = $('[data-mx-pins]'), tip = $('[data-mx-tip]');
    var paths = $$('.mx-prov', svgEl);
    var shapesOf = {}; paths.forEach(function (p) { (shapesOf[p.dataset.k] = shapesOf[p.dataset.k] || []).push(p); });
    function bboxOf(slug) {
        var b = null;
        (shapesOf[slug] || []).forEach(function (p) { var v = p.dataset.b.split(',').map(Number); b = b ? [Math.min(b[0], v[0]), Math.min(b[1], v[1]), Math.max(b[2], v[2]), Math.max(b[3], v[3])] : v; });
        return b;
    }

    // ---- view box: animate, fit, zoom, pan
    var vb = [0, 0, W, H], anim = null;
    // zoomed out, a one-finger swipe scrolls the page (touch-action pan-y); zoomed in, it moves the map
    function setVB(v) { vb = v; svgEl.setAttribute('viewBox', v.map(function (n) { return n.toFixed(2); }).join(' ')); sizePins(); mapBox.classList.toggle('is-zoomed', v[2] < home()[2] * 0.92); }
    function animateVB(to, ms) {
        if (anim) cancelAnimationFrame(anim);
        if (reduce || !ms) { setVB(to); return; }
        var from = vb.slice(), t0 = performance.now();
        function step(t) {
            var k = Math.min(1, (t - t0) / ms), e = k < .5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2;
            setVB(from.map(function (f, i) { return f + (to[i] - f) * e; }));
            if (k < 1) anim = requestAnimationFrame(step);
        }
        anim = requestAnimationFrame(step);
    }
    // the part of the map box not covered by the open panel (desktop)
    function visibleRect() {
        var r = mapBox.getBoundingClientRect(), w = r.width, h = r.height, left = 0;
        var panel = $('[data-mx-panel]');
        if (modal.classList.contains('is-open') && window.innerWidth >= 1024) {
            var pl = panel.getBoundingClientRect().left;
            w = Math.max(160, Math.min(r.right, pl - 16) - r.left);
        }
        return { w: w, h: h, left: left, full: r.width };
    }
    function fit(b, pad) {
        var vr = visibleRect(), boxW = vr.full, boxH = vr.h;
        var bw = Math.max(b[2] - b[0], 8), bh = Math.max(b[3] - b[1], 8);
        // scale so the bbox fits the visible part; the view box keeps the box's aspect
        var s = Math.min((vr.w * (1 - pad)) / bw, (boxH * (1 - pad)) / bh);
        s = Math.min(s, boxW / 30); // do not zoom in past about 30 units across
        var vw = boxW / s, vh = boxH / s;
        var cx = (b[0] + b[2]) / 2, cy = (b[1] + b[3]) / 2;
        // centre the bbox in the visible part (left side when the panel is open)
        var x = cx - (vr.w / 2) / s, y = cy - vh / 2;
        return [x, y, vw, vh];
    }
    function home() {
        var r = mapBox.getBoundingClientRect(), s = Math.min(r.width / W, r.height / H), vw = r.width / s, vh = r.height / s;
        return [(W - vw) / 2, (H - vh) / 2, vw, vh];
    }
    function zoomBy(f, cx, cy) {
        var nw = vb[2] / f, nh = vb[3] / f;
        if (cx == null) { cx = vb[0] + vb[2] / 2; cy = vb[1] + vb[3] / 2; }
        var hv = home();
        if (nw > hv[2] * 1.35) { animateVB(hv, 300); return; }
        if (nw < 18) return;
        animateVB([cx - (cx - vb[0]) / f, cy - (cy - vb[1]) / f, nw, nh], 260);
    }
    function toSvg(e) { var r = mapBox.getBoundingClientRect(); return [vb[0] + (e.clientX - r.left) / r.width * vb[2], vb[1] + (e.clientY - r.top) / r.height * vb[3]]; }
    $$('[data-mx-zoom]').forEach(function (b) { b.addEventListener('click', function () {
        var a = b.dataset.mxZoom; if (a === 'reset') animateVB(home(), 450); else zoomBy(a === 'in' ? 1.6 : 1 / 1.6);
    }); });
    mapBox.addEventListener('wheel', function (e) {
        if (!e.ctrlKey && !e.metaKey) { hint('Hold Ctrl (or ⌘) and scroll to zoom'); return; }
        e.preventDefault(); var p = toSvg(e); zoomBy(e.deltaY < 0 ? 1.25 : 0.8, p[0], p[1]);
    }, { passive: false });
    var hintEl = $('[data-mx-hint]'), hintT;
    function hint(t) { hintEl.textContent = t; clearTimeout(hintT); hintT = setTimeout(function () { hintEl.textContent = 'Click a province · drag to move · Ctrl + scroll to zoom'; }, 1800); }

    // drag to pan, pinch to zoom; a tap that does not move is a click
    var pointers = {}, drag = null, moved = false;
    svgEl.addEventListener('pointerdown', function (e) {
        pointers[e.pointerId] = [e.clientX, e.clientY]; moved = false;
        drag = { x: e.clientX, y: e.clientY, vb: vb.slice(), dist: null };
        // no pointer capture yet: a captured pointer sends the click to the svg, not the province
    });
    function capture(id) { try { svgEl.setPointerCapture(+id); } catch (x) {} }
    svgEl.addEventListener('pointermove', function (e) {
        if (!pointers[e.pointerId] || !drag) return;
        pointers[e.pointerId] = [e.clientX, e.clientY];
        var ids = Object.keys(pointers), r = mapBox.getBoundingClientRect();
        if (ids.length === 2) {
            var a = pointers[ids[0]], b = pointers[ids[1]], d = Math.hypot(a[0] - b[0], a[1] - b[1]);
            if (!drag.dist) { drag.dist = d; drag.vb = vb.slice(); ids.forEach(capture); return; }
            var f = d / drag.dist, cx = (a[0] + b[0]) / 2, cy = (a[1] + b[1]) / 2;
            var px = drag.vb[0] + (cx - r.left) / r.width * drag.vb[2], py = drag.vb[1] + (cy - r.top) / r.height * drag.vb[3];
            var nw = Math.max(18, Math.min(home()[2] * 1.35, drag.vb[2] / f)), k = drag.vb[2] / nw;
            setVB([px - (px - drag.vb[0]) / k, py - (py - drag.vb[1]) / k, nw, drag.vb[3] / k]); moved = true; return;
        }
        var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
        if (!moved && Math.hypot(dx, dy) < 6) return;
        if (!moved) capture(e.pointerId);
        moved = true; mapBox.classList.add('is-drag'); hideTip();
        setVB([drag.vb[0] - dx / r.width * drag.vb[2], drag.vb[1] - dy / r.height * drag.vb[3], drag.vb[2], drag.vb[3]]);
    });
    function endPointer(e) { delete pointers[e.pointerId]; if (!Object.keys(pointers).length) { drag = null; mapBox.classList.remove('is-drag'); } else if (drag) { drag.dist = null; } }
    svgEl.addEventListener('pointerup', endPointer); svgEl.addEventListener('pointercancel', endPointer);
    svgEl.addEventListener('dblclick', function (e) { e.preventDefault(); var p = toSvg(e); zoomBy(1.8, p[0], p[1]); });

    // ---- hover card
    function rowLine(r) { var a = []; if (r.places) a.push(r.places + ' places'); if (r.towns) a.push(r.towns + ' town guides'); if (r.fiestas) a.push(r.fiestas + ' festivals'); return a.join(' · ') || 'Guides on the way'; }
    function showTip(slug, e) {
        var r = byslug[slug]; if (!r) return;
        tip.innerHTML = '<b>' + esc(r.name) + '</b><span>' + esc(r.region) + '</span><br>' + esc(rowLine(r));
        var box = mapBox.getBoundingClientRect(), x = e.clientX - box.left + 14, y = e.clientY - box.top + 14;
        if (x + 240 > box.width) x = e.clientX - box.left - 250;
        if (y + 90 > box.height) y = e.clientY - box.top - 90;
        tip.style.left = x + 'px'; tip.style.top = y + 'px'; tip.classList.add('is-on');
    }
    function hideTip() { tip.classList.remove('is-on'); }
    function hoverRow(slug, on) { var row = $('[data-mx-row="' + slug + '"]'); if (row) row.classList.toggle('is-hover', on); (shapesOf[slug] || []).forEach(function (p) { p.classList.toggle('is-hover', on); }); }
    paths.forEach(function (p) {
        p.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse' && !drag) showTip(p.dataset.k, e); });
        p.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') hoverRow(p.dataset.k, true); });
        p.addEventListener('pointerleave', function () { hideTip(); hoverRow(p.dataset.k, false); });
        p.addEventListener('click', function (e) { if (moved) return; open(p.dataset.k, e.clientX, e.clientY); });
        p.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); var r = p.getBoundingClientRect(); open(p.dataset.k, r.left + r.width / 2, r.top + r.height / 2); } });
    });
    $$('[data-mx-row]').forEach(function (row) {
        row.addEventListener('mouseenter', function () { hoverRow(row.dataset.mxRow, true); });
        row.addEventListener('mouseleave', function () { hoverRow(row.dataset.mxRow, false); });
    });
    $$('[data-mx-open]').forEach(function (b) { b.addEventListener('click', function (e) { open(b.dataset.mxOpen, e.clientX, e.clientY); }); });

    // ---- search and island filter
    var q = $('[data-mx-q]'), island = '';
    function applyFilter(zoom) {
        var term = (q.value || '').trim().toLowerCase(), shown = 0, keep = {};
        $$('[data-mx-row]').forEach(function (row) {
            var r = byslug[row.dataset.mxRow];
            var ok = (!island || r.island === island) && (!term || row.dataset.q.indexOf(term) !== -1);
            row.classList.toggle('is-hide', !ok); if (ok) { shown++; keep[r.slug] = 1; }
        });
        $$('[data-mx-regbox]').forEach(function (b) { b.classList.toggle('is-hide', !$('[data-mx-row]:not(.is-hide)', b)); });
        $$('[data-mx-islbox]').forEach(function (b) { b.classList.toggle('is-hide', !$('[data-mx-row]:not(.is-hide)', b)); });
        $('[data-mx-empty]').hidden = shown > 0;
        var filtering = !!(term || island);
        paths.forEach(function (p) { p.classList.toggle('is-dim', filtering && !keep[p.dataset.k]); });
        if (zoom && filtering && shown) {
            var b = null; Object.keys(keep).forEach(function (s) { var v = bboxOf(s); if (v) b = b ? [Math.min(b[0], v[0]), Math.min(b[1], v[1]), Math.max(b[2], v[2]), Math.max(b[3], v[3])] : v; });
            if (b) animateVB(fit(b, .12), 500);
        } else if (zoom && !filtering) animateVB(home(), 450);
        return keep;
    }
    var qT;
    q.addEventListener('input', function () { clearTimeout(qT); qT = setTimeout(function () { applyFilter(true); }, 220); });
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var first = $('[data-mx-row]:not(.is-hide)'); if (first) open(first.dataset.mxRow); } });
    $$('[data-mx-island]').forEach(function (b) { b.addEventListener('click', function () {
        island = b.dataset.mxIsland; $$('[data-mx-island]').forEach(function (x) { x.classList.toggle('is-on', x === b); }); applyFilter(true);
    }); });

    // ---- pins for the open province
    function project(ll) {
        var lat = ll[0] * Math.PI / 180, top = Math.log(Math.tan(Math.PI / 4 + PROJ.lat1 * Math.PI / 360));
        return [(ll[1] - PROJ.lon0) * Math.PI / 180 * PROJ.k, (top - Math.log(Math.tan(Math.PI / 4 + lat / 2))) * PROJ.k];
    }
    var pinEls = [];
    function drawPins(places) {
        pinsG.innerHTML = ''; pinEls = [];
        (places || []).forEach(function (p, i) {
            if (!p.ll) return;
            var xy = project(p.ll), c = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            c.setAttribute('cx', xy[0].toFixed(2)); c.setAttribute('cy', xy[1].toFixed(2));
            c.setAttribute('fill', GROUP_COLOR[p.group] || GROUP_COLOR.other); c.setAttribute('stroke', '#fff'); c.setAttribute('class', 'mx-pin');
            c.dataset.i = i; pinsG.appendChild(c); pinEls[i] = c;
        });
        sizePins();
    }
    function sizePins() {
        if (!pinEls.length) return;
        var px = vb[2] / (mapBox.getBoundingClientRect().width || 1); // svg units per screen pixel
        pinEls.forEach(function (c) { if (!c) return; var big = c.classList.contains('is-big'); c.setAttribute('r', ((big ? 8 : 4.5) * px).toFixed(3)); c.setAttribute('stroke-width', ((big ? 2.5 : 1.4) * px).toFixed(3)); });
    }
    function bigPin(i, on) { var c = pinEls[i]; if (!c) return; c.classList.toggle('is-big', on); if (on) pinsG.appendChild(c); sizePins(); }

    // ---- modal
    var modal = $('[data-mx-modal]'), body = $('[data-mx-body]'), panel = $('[data-mx-panel]'), lastFocus = null, current = null, cache = {};
    function open(slug, x, y) {
        var r = byslug[slug]; if (!r) return;
        current = slug; hideTip();
        lastFocus = document.activeElement;
        paths.forEach(function (p) { p.classList.toggle('is-on', p.dataset.k === slug); });
        // the panel grows from the side of the click
        if (x != null) { var ox = Math.max(0, Math.min(100, (x - (window.innerWidth - Math.min(700, window.innerWidth * .5) - 16)) / Math.min(700, window.innerWidth * .5) * 100)); panel.style.setProperty('--ox', ox + '%'); panel.style.setProperty('--oy', Math.round(y / window.innerHeight * 100) + '%'); }
        body.innerHTML = skeleton(r);
        modal.classList.add('is-open'); modal.setAttribute('aria-hidden', 'false'); document.documentElement.classList.add('rg-lock');
        setTimeout(function () { var b = bboxOf(slug); if (b) animateVB(fit(b, .18), 650); }, 30);
        setTimeout(function () { var c = $('.mx-x', panel); if (c) c.focus({ preventScroll: true }); }, 80);
        try { history.replaceState(null, '', location.pathname + '?province=' + slug); } catch (e) {}
        if (window.rgTrack) window.rgTrack('map_province', r.name);
        (cache[slug] ? Promise.resolve(cache[slug]) : fetch(DATA_URL + slug + '.json', { headers: { Accept: 'application/json' } }).then(function (res) { if (!res.ok) throw new Error(res.status); return res.json(); }))
            .then(function (d) { cache[slug] = d; if (current !== slug) return; render(d, r); drawPins(d.places); })
            .catch(function () { if (current === slug) body.innerHTML = '<div class="mx-body"><p class="mx-sum">This province could not be loaded. Please try again.</p></div>'; });
    }
    function close() {
        if (!modal.classList.contains('is-open')) return;
        modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true'); document.documentElement.classList.remove('rg-lock');
        current = null; pinsG.innerHTML = ''; pinEls = [];
        paths.forEach(function (p) { p.classList.remove('is-on'); });
        try { history.replaceState(null, '', location.pathname); } catch (e) {}
        if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
        // keep the zoom where the province is, so the next click is close by
    }
    $$('[data-mx-close]').forEach(function (b) { b.addEventListener('click', close); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    // swipe the sheet down to close it (phones)
    (function () {
        var y0 = null;
        panel.addEventListener('touchstart', function (e) { var sc = $('.mx-scroll', panel); y0 = (sc && sc.scrollTop > 0) ? null : e.touches[0].clientY; }, { passive: true });
        panel.addEventListener('touchend', function (e) { if (y0 != null && e.changedTouches[0].clientY - y0 > 90 && window.innerWidth < 1024) close(); y0 = null; }, { passive: true });
    })();

    function skeleton(r) {
        return '<div class="mx-cover"><div class="mx-cover__in"><div class="mx-chiprow"><span class="mx-chip">' + esc(r.region) + '</span></div><h2 class="mx-name" id="mxName">' + esc(r.name) + '</h2></div></div>'
            + '<div class="mx-body"><div class="mx-skel"></div><div class="mx-cards" style="margin-top:1rem"><div class="mx-skel"></div><div class="mx-skel"></div><div class="mx-skel"></div></div></div>';
    }
    function img(p, alt, eager) { return p && p.src ? '<img src="' + esc(p.img || p.src) + '" alt="' + esc(alt) + '"' + (eager ? '' : ' loading="lazy"') + ' decoding="async">' : ''; }
    function credit(p) { return p && p.credit ? '<span class="mx-card__c" title="' + esc(p.credit) + '">Photo: ' + esc(p.credit) + '</span>' : ''; }
    function delay(i) { return ' style="animation-delay:' + Math.min(i, 14) * 40 + 'ms"'; }

    function render(d, r) {
        var tabs = [
            ['see', 'See and do', d.places.length], ['towns', 'Towns', d.towns.length], ['fest', 'Festivals', d.fiestas.length],
            ['food', 'Food', d.foods.length], ['known', 'Known for', d.known.length]
        ].filter(function (t) { return t[2] > 0; });
        var h = '<div class="mx-cover">' + (d.cover ? img(d.cover, d.name, true) + (d.cover.credit ? '<span class="mx-credit-c">Photo: ' + esc(d.cover.credit) + '</span>' : '') : '')
            + '<div class="mx-cover__in"><div class="mx-chiprow"><span class="mx-chip">' + esc(d.region || r.region) + '</span><span class="mx-chip">' + esc(r.island) + '</span></div>'
            + '<h2 class="mx-name" id="mxName">' + esc(d.name) + '</h2></div></div>';
        h += '<div class="mx-body"><p class="mx-sum">' + esc(d.summary) + '</p>'
            + '<div class="mx-counts">' + [[d.places.length, 'places'], [d.towns.length, 'town guides'], [d.fiestas.length, 'festivals'], [d.foods.length, 'dishes']].map(function (c) { return '<div class="mx-count"><b>' + c[0] + '</b><span>' + c[1] + '</span></div>'; }).join('') + '</div>'
            + '<div class="mx-actions">' + (d.guide ? '<a class="rg-btn rg-btn--coral" href="' + esc(d.guide) + '">Open the ' + esc(d.name) + ' guide' + svg('arrow') + '</a>' : '')
            + '<a class="rg-btn rg-btn--outline" href="' + esc(@json(route('fiestas.index'))) + '">Festival calendar</a></div></div>';
        if (!tabs.length) { body.innerHTML = h + '<div class="mx-body"><p class="mx-note">Our guides for ' + esc(d.name) + ' are on the way.</p></div>'; return; }
        h += '<div class="mx-ptabs" role="tablist">' + tabs.map(function (t, i) { return '<button type="button" role="tab" class="mx-ptab' + (i ? '' : ' is-on') + '" data-tab="' + t[0] + '" aria-selected="' + (i ? 'false' : 'true') + '">' + t[1] + '<small>' + t[2] + '</small></button>'; }).join('') + '</div>';
        h += '<div class="mx-body">';
        tabs.forEach(function (t, i) { h += '<section class="mx-sec' + (i ? '' : ' is-on') + '" data-sec="' + t[0] + '" role="tabpanel">' + section(t[0], d) + '</section>'; });
        h += '</div>';
        body.innerHTML = h; body.scrollTop = 0;
        $$('.mx-ptab', body).forEach(function (b) { b.addEventListener('click', function () {
            $$('.mx-ptab', body).forEach(function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
            $$('.mx-sec', body).forEach(function (s) { s.classList.toggle('is-on', s.dataset.sec === b.dataset.tab); });
            var tabsEl = $('.mx-ptabs', body); if (tabsEl && body.scrollTop > tabsEl.offsetTop) body.scrollTop = tabsEl.offsetTop;
        }); });
        wirePlaces(d);
    }

    function section(k, d) {
        if (k === 'see') {
            var groups = {}; d.places.forEach(function (p) { groups[p.group] = (groups[p.group] || 0) + 1; });
            var keys = Object.keys(GROUP_LABEL).filter(function (g) { return groups[g]; });
            return '<h3 class="mx-h3">Tourist spots in ' + esc(d.name) + '</h3>'
                + (keys.length > 1 ? '<div class="mx-filters"><button type="button" class="mx-f is-on" data-g="">All</button>' + keys.map(function (g) { return '<button type="button" class="mx-f" data-g="' + g + '">' + esc(GROUP_LABEL[g]) + ' <span style="opacity:.6">' + groups[g] + '</span></button>'; }).join('') + '</div>' : '')
                + '<div class="mx-cards" data-cards></div><button type="button" class="mx-more" data-more hidden></button>';
        }
        if (k === 'towns') {
            return '<h3 class="mx-h3">Town guides in ' + esc(d.name) + '</h3><div class="mx-rows">' + d.towns.map(function (t, i) {
                return '<a class="mx-lrow" href="' + esc(t.url) + '"' + delay(i) + '><span class="mx-lrow__img" style="background:#e9f3f9;color:#13669c">' + svg('town') + '</span><span class="mx-lrow__b"><span class="mx-lrow__t">' + esc(t.name) + '</span><span class="mx-lrow__s">' + (t.spots ? t.spots + ' places with photos' : 'Town guide') + '</span>' + (t.blurb ? '<span class="mx-lrow__p">' + esc(t.blurb) + '</span>' : '') + '</span>' + svg('arrow') + '</a>';
            }).join('') + '</div>';
        }
        if (k === 'fest') {
            return '<h3 class="mx-h3">Festivals in ' + esc(d.name) + '</h3><div class="mx-rows">' + d.fiestas.map(function (f, i) {
                return '<a class="mx-lrow" href="' + esc(f.url) + '"' + delay(i) + '>' + (f.photo ? '<span class="mx-lrow__img">' + img(f.photo, f.title) + '</span>' : (MONTHS[f.month] ? '<span class="mx-month">' + MONTHS[f.month] + '</span>' : '<span class="mx-month mx-month--icon">' + svg('fest') + '</span>')) + '<span class="mx-lrow__b"><span class="mx-lrow__t">' + esc(f.title) + '</span><span class="mx-lrow__s">' + esc([f.town, f.when || MONTHS[f.month]].filter(Boolean).join(' · ')) + '</span>' + (f.blurb ? '<span class="mx-lrow__p">' + esc(f.blurb) + '</span>' : '') + '</span>' + svg('arrow') + '</a>';
            }).join('') + '</div>';
        }
        if (k === 'food') {
            return '<h3 class="mx-h3">Food to look for in ' + esc(d.name) + '</h3><p class="mx-note">From our town guides. Dishes with their own page are linked.</p><div class="mx-rows">' + d.foods.map(function (f, i) {
                var inner = '<span class="mx-lrow__img">' + (f.photo ? img(f.photo, f.title) : svg('bowl')) + '</span><span class="mx-lrow__b"><span class="mx-lrow__t">' + esc(f.title) + '</span><span class="mx-lrow__s">' + esc(f.town) + '</span>' + (f.blurb ? '<span class="mx-lrow__p">' + esc(f.blurb) + '</span>' : '') + '</span>';
                return f.url ? '<a class="mx-lrow" href="' + esc(f.url) + '"' + delay(i) + '>' + inner + svg('arrow') + '</a>' : '<div class="mx-lrow"' + delay(i) + '>' + inner + '</div>';
            }).join('') + '</div>';
        }
        if (k === 'known') {
            return '<h3 class="mx-h3">Guides that mention ' + esc(d.name) + '</h3><div class="mx-known">' + d.known.map(function (x, i) { return '<a href="' + esc(x.url) + '"' + delay(i) + '><small>' + esc(x.kind) + '</small>' + esc(x.title) + '</a>'; }).join('') + '</div>';
        }
        return '';
    }

    function wirePlaces(d) {
        var wrap = $('[data-cards]', body), more = $('[data-more]', body); if (!wrap) return;
        var group = '', limit = 12;
        function list() { return d.places.map(function (p, i) { return [p, i]; }).filter(function (x) { return !group || x[0].group === group; }); }
        function draw() {
            var items = list(), shown = items.slice(0, limit);
            wrap.innerHTML = shown.map(function (x, n) {
                var p = x[0], tag = p.url ? 'a' : 'div';
                return '<' + tag + ' class="mx-card"' + (p.url ? ' href="' + esc(p.url) + '"' : '') + ' data-pi="' + x[1] + '"' + delay(n) + '>'
                    + '<span class="mx-card__img">' + (p.photo ? img(p.photo, p.title + ', ' + p.town) : '<span class="mx-card__ph">' + svg('pin') + '</span>') + '<span class="mx-type">' + esc(p.label) + '</span></span>'
                    + '<span class="mx-card__b"><span class="mx-card__t">' + esc(p.title) + '</span><span class="mx-card__s">' + esc(p.town) + '</span>' + (p.blurb ? '<span class="mx-card__p">' + esc(p.blurb) + '</span>' : '') + credit(p.photo) + '</span></' + tag + '>';
            }).join('');
            more.hidden = items.length <= limit;
            more.textContent = 'Show all ' + items.length + ' places';
            $$('[data-pi]', wrap).forEach(function (c) {
                c.addEventListener('mouseenter', function () { bigPin(+c.dataset.pi, true); });
                c.addEventListener('mouseleave', function () { bigPin(+c.dataset.pi, false); });
            });
        }
        $$('.mx-f', body).forEach(function (b) { b.addEventListener('click', function () {
            group = b.dataset.g; limit = 12; $$('.mx-f', body).forEach(function (x) { x.classList.toggle('is-on', x === b); }); draw();
        }); });
        more.addEventListener('click', function () { limit = 1000; draw(); });
        draw();
    }

    // ---- start: fit the country, open a linked province
    function start() {
        setVB(home());
        var m = /[?&]province=([a-z0-9-]+)/.exec(location.search);
        if (m && byslug[m[1]]) open(m[1]);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
    var rT; window.addEventListener('resize', function () { clearTimeout(rT); rT = setTimeout(function () { if (!current) setVB(home()); else sizePins(); }, 150); }, { passive: true });
})();
</script>
@endpush
