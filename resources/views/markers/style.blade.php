<style>
    /* Historical markers (resources/views/markers/*). Researched pages are coral, the others ocean blue. */
    .mk { --ht-c: #0f5788; --mk-w: #e2542f; }
    .mk .ht-map.is-loading::after { content: ""; position: absolute; left: 50%; top: 50%; width: 2rem; height: 2rem; margin: -1rem 0 0 -1rem; border-radius: 999px; border: 3px solid #cfe0ee; border-top-color: #0f5788; animation: mk-spin .8s linear infinite; }
    @keyframes mk-spin { to { transform: rotate(360deg); } }
    .mk .ht-pin__dot { fill: #0f5788; }
    .mk .ht-pin.mk-pin--w .ht-pin__dot { fill: var(--mk-w); }
    .mk .ht-pin.is-active .ht-pin__dot { fill: #0b1b2b; }
    .mk-cl { cursor: pointer; outline: none; }
    .mk-cl__halo { fill: rgba(15, 87, 136, .18); }
    .mk-cl__dot { fill: #0f5788; stroke: #fff; stroke-width: 2.5px; }
    .mk-cl--w .mk-cl__halo { fill: rgba(226, 84, 47, .2); }
    .mk-cl--w .mk-cl__dot { fill: #0f5788; stroke: var(--mk-w); }
    .mk-cl text { font: 800 10.5px/1 "Plus Jakarta Sans", Inter, system-ui, sans-serif; fill: #fff; text-anchor: middle; dominant-baseline: central; pointer-events: none; }
    .mk-cl:hover .mk-cl__dot, .mk-cl:focus-visible .mk-cl__dot { fill: #0b1b2b; }
    .mk-legend { display: flex; flex-wrap: wrap; align-items: center; gap: .3rem .5rem; margin: .7rem .2rem 0; font-size: .74rem; font-weight: 600; color: #475569; }
    .mk-legend__dot { display: inline-grid; place-items: center; width: .8rem; height: .8rem; margin-left: .45rem; border-radius: 999px; background: #0f5788; box-shadow: 0 0 0 2px #fff, 0 0 0 3px #cbd5e1; }
    .mk-legend__dot:first-child { margin-left: 0; }
    .mk-legend__dot--w { background: var(--mk-w, #e2542f); }
    .mk-legend__dot--cl { width: 1.15rem; height: 1.15rem; font-size: .6rem; font-weight: 800; color: #fff; }
    .mk-side { min-width: 0; display: flex; flex-direction: column; gap: .6rem; }
    @media (min-width: 1024px) { .mk-side { max-height: clamp(420px, 70vh, 760px); } }
    .mk-search { display: flex; flex-direction: column; gap: .3rem; }
    .mk-search__label { font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #64748b; }
    .mk-search input { width: 100%; padding: .65rem .85rem; border: 1px solid #dbe4ee; border-radius: .8rem; background: #fff; font-size: .92rem; color: #0b1b2b; }
    .mk-search input:focus { outline: none; border-color: #0f5788; box-shadow: 0 0 0 3px rgba(15, 87, 136, .15); }
    .mk-count { margin: 0; font-size: .78rem; color: #64748b; }
    .mk-list { flex: 1 1 auto; min-height: 0; margin: 0; padding: 0 .3rem .5rem 0; list-style: none; display: flex; flex-direction: column; gap: .4rem; overflow-y: auto; scrollbar-width: thin; scrollbar-color: #c7d4e2 transparent; }
    @media (max-width: 1023px) { .mk-list { max-height: 26rem; } }
    .mk-row { display: flex; align-items: center; gap: .7rem; width: 100%; padding: .55rem .7rem; border: 1px solid #e3e9f0; border-radius: .85rem; background: #fff; text-align: left; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
    .mk-row:hover { border-color: #b9d3e6; }
    .mk-row.is-on { border-color: #0f5788; box-shadow: 0 0 0 3px rgba(15, 87, 136, .14); }
    .mk-row__dot { flex: 0 0 auto; width: .7rem; height: .7rem; border-radius: 999px; background: #0f5788; box-shadow: 0 0 0 2.5px #fff, 0 0 0 3.5px #0f5788; }
    .mk-row--w .mk-row__dot { background: var(--mk-w, #e2542f); box-shadow: 0 0 0 2.5px #fff, 0 0 0 3.5px var(--mk-w, #e2542f); }
    .mk-row__txt { flex: 1; min-width: 0; line-height: 1.3; }
    .mk-row__txt b { display: block; font-size: .86rem; color: #0b1b2b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mk-row__txt small { display: block; font-size: .73rem; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mk-none { padding: .8rem; font-size: .85rem; color: #64748b; }
    .mk-pop { width: min(17.5rem, calc(100% - 1.5rem)); border-top-color: #0f5788; }
    .mk-pop__img { display: block; margin: -.85rem -.95rem .7rem; height: 8.5rem; overflow: hidden; border-radius: .8rem .8rem 0 0; background: #e2e8f0; }
    .mk-pop__img img { width: 100%; height: 100%; object-fit: cover; }
    .mk-pop .ht-pop__trail { color: #0f5788; }
    .mk-pop__rows { margin: .45rem 0 0; padding: 0 .2rem 0 0; list-style: none; max-height: 16rem; overflow-y: auto; scrollbar-width: thin; }
    .mk-pop__rows li { padding: .45rem 0 .45rem .9rem; border-top: 1px solid #eef2f6; position: relative; }
    .mk-pop__rows li:first-child { border-top: 0; }
    .mk-pop__rows li::before { content: ""; position: absolute; left: 0; top: .85rem; width: .5rem; height: .5rem; border-radius: 999px; background: #0f5788; }
    .mk-pop__rows li.is-w::before { background: var(--mk-w, #e2542f); }
    .mk-pop .mk-pop__rows a { display: block; margin: 0; font-size: .86rem; font-weight: 800; color: #0b1b2b; }
    .mk-pop .mk-pop__rows a:hover { color: #e2542f; text-decoration: underline; }
    .mk-pop__rows small { display: block; font-size: .73rem; color: #64748b; }

    /* ---- cards and lists ---- */
    .mk-regions { columns: 1; column-gap: 2rem; }
    @media (min-width: 640px) { .mk-regions { columns: 2; } }
    @media (min-width: 1024px) { .mk-regions { columns: 3; } }
    .mk-region { break-inside: avoid; margin: 0 0 1.4rem; }
    .mk-region h3 { margin: 0 0 .45rem; font-size: .72rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #9a3412; }
    .mk-region ul { margin: 0; padding: 0; list-style: none; }
    .mk-region a { display: flex; justify-content: space-between; gap: 1rem; padding: .32rem 0; border-bottom: 1px dashed #e2e8f0; font-size: .92rem; font-weight: 600; color: #0b1b2b; text-decoration: none; }
    .mk-region a:hover { color: #e2542f; }
    .mk-region a span { color: #64748b; font-weight: 700; font-variant-numeric: tabular-nums; }
    .mk-cards { display: grid; gap: 1.1rem; grid-template-columns: repeat(auto-fill, minmax(15.5rem, 1fr)); }
    .mk-card { display: flex; flex-direction: column; border: 1px solid #e3e9f0; border-radius: 1.1rem; overflow: hidden; background: #fff; text-decoration: none; transition: transform .2s, box-shadow .2s; }
    .mk-card:hover { transform: translateY(-3px); box-shadow: 0 18px 36px -22px rgba(11, 27, 43, .45); }
    .mk-card__img { position: relative; aspect-ratio: 4 / 3; background: #e2e8f0; overflow: hidden; }
    .mk-card__img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .mk-card__body { display: flex; flex-direction: column; gap: .25rem; padding: .85rem 1rem 1rem; }
    .mk-card__kicker { font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #9a3412; }
    .mk-card__name { font: 800 1rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .mk-card__blurb { font-size: .84rem; line-height: 1.5; color: #526375; }
    .mk-town { margin: 0 0 1.6rem; }
    .mk-town h3 { margin: 0 0 .6rem; font: 800 1.05rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .mk-town h3 span { font: 700 .78rem/1 Inter, sans-serif; color: #64748b; margin-left: .35rem; }
    .mk-rows { display: grid; gap: .55rem; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); margin: 0; padding: 0; list-style: none; }
    .mk-item { display: flex; gap: .75rem; align-items: center; height: 100%; padding: .6rem; border: 1px solid #e3e9f0; border-radius: .9rem; background: #fff; text-decoration: none; transition: border-color .15s, box-shadow .15s; }
    .mk-item:hover { border-color: #b9d3e6; box-shadow: 0 10px 22px -18px rgba(11, 27, 43, .5); }
    .mk-item__img { flex: 0 0 auto; width: 3.6rem; height: 3.6rem; border-radius: .65rem; overflow: hidden; background: #e8eef4; display: grid; place-items: center; color: #94a3b8; }
    .mk-item__img img { width: 100%; height: 100%; object-fit: cover; }
    .mk-item__img svg { width: 1.4rem; height: 1.4rem; }
    .mk-item__txt { min-width: 0; line-height: 1.3; }
    .mk-item__txt b { display: block; font-size: .9rem; color: #0b1b2b; }
    .mk-item__txt small { display: block; margin-top: .15rem; font-size: .74rem; color: #64748b; }
    .mk-item__w { display: inline-block; margin-top: .25rem; padding: .1rem .45rem; border-radius: 999px; background: #fdeee9; color: #b4401f; font-size: .64rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }

    /* ---- marker page ---- */
    .mk-page { display: grid; gap: 2.2rem; }
    @media (min-width: 1024px) { .mk-page { grid-template-columns: minmax(0, 1fr) 22rem; align-items: start; } }
    .mk-side-col { display: flex; flex-direction: column; gap: 1.2rem; }
    @media (min-width: 1024px) { .mk-side-col { position: sticky; top: calc(var(--rg-header-h, 76px) + 1rem); } }
    .mk-photo { margin: 0; border-radius: 1.1rem; overflow: hidden; border: 1px solid #e3e9f0; background: #fff; }
    .mk-photo img { display: block; width: 100%; height: auto; }
    .mk-photo figcaption { padding: .55rem .8rem .65rem; font-size: .72rem; line-height: 1.45; color: #64748b; }
    .mk-photo figcaption a { color: inherit; text-decoration: underline; }
    .mk-facts { margin: 0; padding: 1rem 1.1rem; border: 1px solid #e3e9f0; border-radius: 1.1rem; background: #f8fafc; display: grid; gap: .7rem; }
    .mk-facts div { display: grid; gap: .1rem; }
    .mk-facts dt { font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #64748b; }
    .mk-facts dd { margin: 0; font-size: .9rem; line-height: 1.45; color: #0b1b2b; }
    .mk-facts dd a { color: #0f5788; text-decoration: underline; }
    .mk-hero { display: grid; gap: .15rem; margin-top: 1rem; padding: .95rem 1.1rem; border-radius: 1.1rem; background: linear-gradient(135deg, #fdf3e2, #fbe7c6); border: 1px solid #f1d39c; color: #4a2a06; text-decoration: none; transition: transform .2s, box-shadow .2s; }
    .mk-hero small { font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #b45309; }
    .mk-hero strong { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.05rem; color: #0b1b2b; }
    .mk-hero span { font-size: .85rem; line-height: 1.4; }
    .mk-hero:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -14px rgba(120, 60, 0, .5); }
    .mk-plaque { position: relative; margin: 0 0 1.4rem; padding: 1.6rem 1.5rem 1.5rem; border-radius: 1rem; background: linear-gradient(160deg, #1f2a2e 0%, #141c1f 100%); color: #e9e2cf; box-shadow: inset 0 0 0 2px #3b4a4f, inset 0 0 0 7px #1a2326, inset 0 0 0 8px #56656b, 0 18px 40px -26px rgba(0, 0, 0, .6); }
    .mk-plaque__title { margin: 0 0 .3rem; text-align: center; font: 800 1.15rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; letter-spacing: .06em; text-transform: uppercase; color: #f4ecd6; }
    .mk-plaque__sub { margin: 0 0 1rem; text-align: center; font-size: .78rem; letter-spacing: .08em; text-transform: uppercase; color: #c9bf9f; }
    .mk-plaque__text { font: 500 .98rem/1.7 Georgia, "Times New Roman", serif; color: #ece5d2; }
    .mk-plaque__text p { margin: 0 0 .8rem; }
    .mk-plaque__text p:last-child { margin-bottom: 0; }
    .mk-plaque__lang { position: absolute; top: .7rem; right: .9rem; font: 800 .6rem/1 Inter, sans-serif; letter-spacing: .14em; text-transform: uppercase; color: #9fb0b5; }
    .mk-tabs { display: flex; flex-wrap: wrap; gap: .4rem; margin: 0 0 .8rem; }
    .mk-tab { padding: .4rem .8rem; border-radius: 999px; border: 1px solid #dbe4ee; background: #fff; font-size: .78rem; font-weight: 800; color: #334155; cursor: pointer; }
    .mk-tab[aria-selected="true"] { background: #0b1b2b; border-color: #0b1b2b; color: #fff; }
    .mk-trans { margin: 0 0 1.6rem; padding: 1.1rem 1.25rem; border-left: 4px solid #e2542f; border-radius: 0 1rem 1rem 0; background: #fff7f4; }
    .mk-trans h3 { margin: 0 0 .5rem; font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #b4401f; }
    .mk-trans p { margin: 0 0 .7rem; font-size: .95rem; line-height: 1.7; color: #334155; }
    .mk-trans p:last-child { margin-bottom: 0; }
    .mk-sources { margin: 0; padding-left: 1.3rem; list-style: decimal; font-size: .82rem; line-height: 1.6; color: #475569; word-break: break-word; }
    .mk-sources a { color: #0f5788; }
    .mk-note { font-size: .82rem; line-height: 1.6; color: #64748b; }
    .mk-near .ht-map { height: clamp(240px, 36vh, 320px); }
    .mk-near .ht-pin.is-active .ht-pin__dot { fill: var(--mk-w); stroke: #fff; stroke-width: 2.5px; }
    .mk .ht-intro a, .mk-note a { color: #0f5788; font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
    .mk .ht-intro a:hover, .mk-note a:hover { color: #e2542f; }
</style>
