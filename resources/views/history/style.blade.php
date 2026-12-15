<style>
    /* Trace Philippine History (resources/views/history/*). --ht-c is the trail's colour. */
    .ht { --ht-c: #0f5788; --ht-top: calc(var(--rg-header-h, 64px) + .5rem); }
    /* trail names are written in sentence case ("Katipunan trail, 1892 to 1897"), not "1892 To 1897" */
    .pk-crumbs [aria-current] { text-transform: none; }

    /* ---- map ---- */
    .ht-map { position: relative; height: clamp(230px, 40vh, 340px); border-radius: 1.25rem; overflow: hidden; border: 1px solid #cddbe6; background: #d6e6f0; background-image: radial-gradient(120% 90% at 30% 20%, #e4eff6 0%, #d2e3ee 55%, #c6dbe9 100%); touch-action: pan-y; -webkit-user-select: none; user-select: none; }
    .ht-map svg { display: block; width: 100%; height: 100%; }
    .ht-map.is-drag { cursor: grabbing; }
    @media (pointer: fine) { .ht-map svg { cursor: grab; } }
    .ht-land { fill: #f8f3e7; stroke: #cbbd9c; stroke-width: calc(var(--k, 1) * .7px); stroke-linejoin: round; }
    .ht-grat { fill: none; stroke: rgba(15, 87, 136, .1); stroke-width: calc(var(--k, 1) * 1px); }
    .ht-plabel text { font: 700 9.5px/1 Inter, system-ui, sans-serif; letter-spacing: .16em; fill: #a3916a; text-anchor: middle; paint-order: stroke; stroke: #f8f3e7; stroke-width: 3px; stroke-linejoin: round; pointer-events: none; }
    .ht-seg { fill: none; stroke-linecap: round; }
    .ht-seg--base { stroke: var(--ht-c); stroke-opacity: .3; stroke-width: calc(var(--k, 1) * 2px); stroke-dasharray: calc(var(--k, 1) * 5px) calc(var(--k, 1) * 5px); }
    .ht-seg--on { stroke: #ef5b3a; stroke-width: calc(var(--k, 1) * 3.2px); stroke-dasharray: 1 1; stroke-dashoffset: 1; transition: stroke-dashoffset 1.1s cubic-bezier(.45, 0, .2, 1); }
    .ht-seg--on.is-on { stroke-dashoffset: 0; }
    .ht-arrow path { fill: var(--ht-c); fill-opacity: .45; }
    .ht-arrow.is-on path { fill: #ef5b3a; fill-opacity: 1; }
    .ht-pin { cursor: pointer; outline: none; }
    .ht-pin__dot { fill: var(--ht-c); stroke: #fff; stroke-width: 2.5px; transition: fill .25s, stroke .25s; }
    .ht-pin text { font: 800 11px/1 "Plus Jakarta Sans", Inter, system-ui, sans-serif; fill: #fff; text-anchor: middle; dominant-baseline: central; pointer-events: none; transition: fill .25s; }
    .ht-pin.is-future .ht-pin__dot { fill: #fff; stroke: var(--ht-c); stroke-width: 2px; }
    .ht-pin.is-future text { fill: var(--ht-c); }
    .ht-pin.is-active .ht-pin__dot { fill: #ef5b3a; stroke: #fff; stroke-width: 2.5px; }
    .ht-pin.is-active text { fill: #fff; }
    .ht-pin:focus-visible .ht-pin__dot { stroke: #0b1b2b; stroke-width: 3px; }
    .ht-pin__ring { fill: none; stroke: #ef5b3a; stroke-width: 2px; opacity: 0; transform-box: fill-box; transform-origin: center; }
    .ht-pin.is-active .ht-pin__ring { animation: htPulse 1.9s ease-out infinite; }
    @keyframes htPulse { from { opacity: .75; transform: scale(1); } to { opacity: 0; transform: scale(2.3); } }
    @media (prefers-reduced-motion: reduce) { .ht-pin.is-active .ht-pin__ring { animation: none; } .ht-seg--on { transition: none; } }
    .ht-tag text { font: 800 12.5px/1 Inter, system-ui, sans-serif; fill: #0b1b2b; paint-order: stroke; stroke: rgba(255, 255, 255, .95); stroke-width: 4.5px; stroke-linejoin: round; pointer-events: none; }
    .ht-zoom { position: absolute; top: .7rem; right: .7rem; display: flex; flex-direction: column; gap: .35rem; z-index: 2; }
    .ht-zoom button, .ht-bar__btn { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: .75rem; border: 1px solid #d9e3ec; background: rgba(255, 255, 255, .95); color: #0b1b2b; box-shadow: 0 6px 16px -10px rgba(11, 27, 43, .45); cursor: pointer; transition: background .15s, transform .15s; }
    .ht-zoom button:hover, .ht-bar__btn:hover { background: #fff; transform: translateY(-1px); }
    .ht-zoom svg, .ht-bar__btn svg { width: 1.05rem; height: 1.05rem; }
    .ht-hint { position: absolute; top: .8rem; left: .8rem; right: 3.6rem; margin: 0; font-size: .72rem; font-weight: 700; color: #3e5872; pointer-events: none; opacity: 0; transition: opacity .3s; }
    .ht-hint.is-on { opacity: 1; }
    .ht-bar { position: absolute; left: .6rem; right: .6rem; bottom: .6rem; z-index: 2; display: flex; align-items: center; gap: .45rem; padding: .4rem; border-radius: 1rem; background: rgba(255, 255, 255, .95); -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); box-shadow: 0 12px 30px -16px rgba(11, 27, 43, .55); }
    .ht-bar__btn { flex: 0 0 auto; border-radius: 999px; box-shadow: none; background: #f1f5f9; border-color: transparent; }
    .ht-bar__btn[disabled] { opacity: .35; cursor: default; transform: none; }
    .ht-bar__play { width: auto; padding: 0 .9rem 0 .7rem; display: inline-flex; gap: .35rem; background: #ef5b3a; color: #fff; font: 800 .8rem/1 Inter, system-ui, sans-serif; }
    .ht-bar__play:hover { background: #e2542f; }
    .ht-bar__play .ht-i-pause { display: none; }
    .ht-bar__play.is-playing .ht-i-pause { display: block; }
    .ht-bar__play.is-playing .ht-i-play { display: none; }
    .ht-bar__now { flex: 1; min-width: 0; padding: 0 .3rem; line-height: 1.25; }
    .ht-bar__k { display: block; font-size: .64rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #e2542f; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ht-bar__t { display: block; font-size: .84rem; font-weight: 700; color: #0b1b2b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    @media (max-width: 479px) { .ht-bar__play span { display: none; } .ht-bar__play { padding: 0; width: 2.25rem; } }
    .ht-credit { margin: .55rem .2rem 0; font-size: .7rem; line-height: 1.5; color: #7a8a9b; }

    /* ---- trail explorer: sticky map beside (desktop) or above (phones) the stops ---- */
    .ht-ex { padding: 2.6rem 0 3.5rem; background: linear-gradient(180deg, #fff 0, #f5f8fb 18rem, #f5f8fb 100%); border-bottom: 1px solid #e6edf3; }
    .ht-ex__head { max-width: 46rem; margin-bottom: 1.4rem; }
    .ht-ex__head h2 { margin: .35rem 0 .45rem; font: 800 clamp(1.5rem, 2.6vw, 2rem)/1.2 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; letter-spacing: -.01em; }
    .ht-ex__head p { margin: 0; font-size: .95rem; line-height: 1.65; color: #526375; }
    .ht-ex__mapcol { position: sticky; top: var(--ht-top); z-index: 20; margin: 0 -1rem 1.2rem; padding: .5rem 1rem .6rem; background: rgba(245, 248, 251, .97); -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
    @media (min-width: 640px) { .ht-ex__mapcol { margin: 0 -1.5rem 1.2rem; padding: .5rem 1.5rem .6rem; } }
    .ht-ex__mapcol .ht-credit { display: none; }
    @media (min-width: 1024px) {
        .ht-ex__grid { display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr); gap: 2.6rem; align-items: start; }
        .ht-ex__mapcol { margin: 0; padding: 0; background: none; -webkit-backdrop-filter: none; backdrop-filter: none; }
        .ht-ex__mapcol .ht-credit { display: block; }
        .ht-ex .ht-map { height: calc(100vh - var(--ht-top) - 2.6rem); min-height: 460px; max-height: 860px; }
    }
    .ht-ex__credit { margin: 1rem 0 0; font-size: .74rem; line-height: 1.5; color: #7a8a9b; }
    @media (min-width: 1024px) { .ht-ex__credit { display: none; } }

    .ht-intro p { margin: 0 0 1rem; font-size: 1.04rem; line-height: 1.78; color: #2b3a4e; }
    .ht-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; margin: 0 0 1.4rem; }
    .ht-stat { display: flex; flex-direction: column; gap: .3rem; padding: .9rem 1rem; border-radius: 1rem; background: linear-gradient(160deg, #0f5788, #0b3a5c); color: #fff; }
    .ht-stat b { font: 800 1.3rem/1.1 "Plus Jakarta Sans", Inter, sans-serif; color: #ffd36b; letter-spacing: -.01em; }
    .ht-stat span { font-size: .78rem; line-height: 1.45; color: rgba(255, 255, 255, .86); }

    .ht-stops { list-style: none; margin: 1.6rem 0 0; padding: 0; position: relative; }
    .ht-stops::before { content: ""; position: absolute; left: 1.1rem; top: 1rem; bottom: 1rem; width: 2px; background: repeating-linear-gradient(180deg, var(--ht-c) 0 6px, transparent 6px 12px); opacity: .35; }
    .ht-stop { position: relative; padding-left: 3rem; margin: 0 0 1.3rem; scroll-margin-top: calc(var(--ht-top) + clamp(230px, 40vh, 340px) + 1.6rem); }
    @media (min-width: 1024px) { .ht-stop { scroll-margin-top: calc(var(--ht-top) + .5rem); } }
    .ht-stop__n { position: absolute; left: 0; top: .9rem; z-index: 1; display: grid; place-items: center; width: 2.25rem; height: 2.25rem; padding: 0; border-radius: 999px; border: 2px solid var(--ht-c); background: #fff; color: var(--ht-c); font: 800 .84rem/1 "Plus Jakarta Sans", Inter, sans-serif; cursor: pointer; transition: background .25s, color .25s, border-color .25s, box-shadow .25s, transform .25s; }
    .ht-stop.is-active .ht-stop__n { background: #ef5b3a; border-color: #ef5b3a; color: #fff; transform: scale(1.08); box-shadow: 0 0 0 5px rgba(239, 91, 58, .16); }
    .ht-stop__card { border: 1px solid #e3e9f0; border-radius: 1.15rem; background: #fff; overflow: hidden; transition: border-color .25s, box-shadow .25s; }
    .ht-stop.is-active .ht-stop__card { border-color: #f4b8a8; box-shadow: 0 20px 44px -30px rgba(11, 27, 43, .55); }
    .ht-stop__img { position: relative; margin: 0; aspect-ratio: 16 / 9; overflow: hidden; background: #eef3f8; }
    .ht-stop__img img { width: 100%; height: 100%; object-fit: cover; }
    .ht-stop__img figcaption { position: absolute; left: 0; right: 0; bottom: 0; padding: 1.4rem .8rem .5rem; font-size: .66rem; line-height: 1.35; color: rgba(255, 255, 255, .88); background: linear-gradient(rgba(0, 0, 0, 0), rgba(0, 0, 0, .6) 38%, rgba(0, 0, 0, .86)); text-shadow: 0 1px 2px rgba(0, 0, 0, .5); }
    .ht-stop__img figcaption b { display: block; font-size: .74rem; color: #fff; }
    .ht-stop__img figcaption a { color: inherit; text-decoration: underline; text-decoration-color: rgba(255, 255, 255, .4); }
    .ht-stop__body { padding: 1.05rem 1.2rem 1.15rem; }
    .ht-stop__when { margin: 0 0 .3rem; font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #e2542f; }
    .ht-stop__title { margin: 0; font: 800 1.17rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .ht-stop__where { display: flex; align-items: flex-start; gap: .35rem; margin: .4rem 0 0; font-size: .84rem; font-weight: 700; line-height: 1.4; color: #0f5788; }
    .ht-stop__where svg { flex: 0 0 auto; width: .95rem; height: .95rem; margin-top: .1rem; color: #e2542f; }
    .ht-stop__leg { display: flex; gap: .55rem; margin: .8rem 0 0; padding: .6rem .75rem; border-radius: .8rem; background: #f0f6fb; font-size: .86rem; line-height: 1.55; color: #33465a; }
    .ht-stop__leg svg { flex: 0 0 auto; width: 1rem; height: 1rem; margin-top: .15rem; color: #0f5788; }
    .ht-stop__leg b { color: #0f5788; }
    .ht-stop__story p { margin: .8rem 0 0; font-size: .97rem; line-height: 1.72; color: #334155; }
    .ht-stop__today { margin: .9rem 0 0; padding: .7rem .85rem; border-left: 3px solid #f5c04a; border-radius: 0 .8rem .8rem 0; background: #fffaeb; font-size: .9rem; line-height: 1.6; color: #4a3b10; }
    .ht-stop__today b { display: block; margin-bottom: .15rem; font-size: .68rem; letter-spacing: .12em; text-transform: uppercase; color: #b45309; }
    .ht-people { display: flex; flex-wrap: wrap; gap: .35rem; margin: .85rem 0 0; padding: 0; list-style: none; }
    .ht-people li { padding: .25rem .6rem; border-radius: 999px; background: #f1f5f9; font-size: .75rem; font-weight: 700; color: #334155; }
    .ht-people a { color: #b45309; text-decoration: underline; text-decoration-color: rgba(180, 83, 9, .35); text-underline-offset: 2px; }
    .ht-people a:hover { text-decoration-color: currentColor; }
    .ht-stop__foot { display: flex; flex-wrap: wrap; align-items: center; gap: .45rem 1rem; margin-top: .9rem; padding-top: .75rem; border-top: 1px dashed #e3e9f0; font-size: .8rem; }
    .ht-cites { color: #64748b; }
    .ht-cite { font-weight: 700; color: #0f5788; text-decoration: none; }
    .ht-cite:hover { text-decoration: underline; }
    .ht-approx { display: inline-flex; align-items: center; gap: .3rem; color: #64748b; }
    .ht-approx svg, .ht-guide svg { width: .9rem; height: .9rem; }
    .ht-guide { display: inline-flex; align-items: center; gap: .3rem; font-weight: 800; color: #e2542f; text-decoration: none; }
    .ht-guide:hover { text-decoration: underline; }
    .ht-pictured { margin: .7rem 0 0; font-size: .76rem; font-weight: 700; color: #64748b; }

    /* ---- article below the map ---- */
    .ht-art h2 { scroll-margin-top: calc(var(--rg-header-h, 64px) + 1rem); }
    .ht-sec__body p { margin: 0 0 1rem; line-height: 1.78; color: #334155; }
    .ht-tips { list-style: none; margin: 1rem 0 0; padding: 0; display: grid; gap: .6rem; }
    .ht-tips li { position: relative; padding: .8rem 1rem .8rem 2.6rem; border-radius: .95rem; background: #f3f8f5; border: 1px solid #dcebe2; line-height: 1.62; color: #24402f; }
    .ht-tips li::before { content: ""; position: absolute; left: .95rem; top: 1.05rem; width: .95rem; height: .95rem; border-radius: 999px; background: #15803d url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 12 5 5 9-10'/%3E%3C/svg%3E") center / 70% no-repeat; }

    /* ---- cards (hub and "more trails") ---- */
    .ht-cards { display: grid; grid-template-columns: 1fr; gap: 1rem; }
    @media (min-width: 640px) { .ht-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .ht-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .ht-card { position: relative; display: flex; flex-direction: column; border-radius: 1.2rem; border: 1px solid #e3e9f0; background: #fff; overflow: hidden; text-decoration: none; transition: transform .2s, box-shadow .2s, border-color .2s; }
    .ht-card:hover { transform: translateY(-3px); border-color: #b9d3e6; box-shadow: 0 20px 40px -26px rgba(11, 27, 43, .5); }
    .ht-card__img { position: relative; display: block; aspect-ratio: 16 / 9; overflow: hidden; background: linear-gradient(135deg, #0f5788, #0b3a5c); }
    .ht-card__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s; }
    .ht-card:hover .ht-card__img img { transform: scale(1.04); }
    .ht-card__period { position: absolute; left: .7rem; bottom: .7rem; padding: .3rem .65rem; border-radius: 999px; background: rgba(11, 27, 43, .78); color: #fff; font-size: .72rem; font-weight: 800; letter-spacing: .02em; }
    .ht-card__body { display: flex; flex: 1; flex-direction: column; gap: .4rem; padding: 1rem 1.15rem 1.1rem; border-top: 4px solid var(--ht-c); }
    .ht-card__era { font-size: .68rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: var(--ht-c); }
    .ht-card__name { font: 800 1.12rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .ht-card__blurb { font-size: .9rem; line-height: 1.6; color: #475569; }
    .ht-card__go { margin-top: auto; padding-top: .55rem; display: inline-flex; align-items: center; gap: .35rem; font-size: .82rem; font-weight: 800; color: #0f5788; }
    .ht-card__go svg { width: .9rem; height: .9rem; }
    .ht-more { padding: 3.5rem 0 4rem; background: #f6f9fc; border-top: 1px solid #e3e9f0; }
    .ht-more__head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; }

    /* ---- hub: every trail on one map ---- */
    .ht-hub { display: grid; gap: 1.2rem; }
    @media (min-width: 1024px) { .ht-hub { grid-template-columns: minmax(0, 1.25fr) minmax(0, .75fr); align-items: stretch; } }
    .ht-hub .ht-map { height: clamp(420px, 70vh, 760px); touch-action: pan-y; }
    .ht-trails { min-width: 0; }
    .ht-trails__ul { display: flex; flex-direction: column; gap: .45rem; margin: 0; padding: 0; list-style: none; }
    .ht-trails__h { margin: 1rem 0 .45rem .35rem; font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #64748b; }
    .ht-trails__h:first-child { margin-top: 0; }
    @media (min-width: 640px) and (max-width: 1023px) { .ht-trails__ul { display: grid; grid-template-columns: 1fr 1fr; } }
    @media (min-width: 1024px) { .ht-trails { max-height: clamp(420px, 70vh, 760px); overflow-y: auto; padding: 0 .4rem 1.5rem 0; scrollbar-width: thin; scrollbar-color: #c7d4e2 transparent; } }
    .ht-group { margin: 2.2rem 0 1rem; font-family: 'Plus Jakarta Sans', Inter, system-ui, sans-serif; font-size: 1.2rem; font-weight: 800; color: #0b1b2b; letter-spacing: -.01em; }
    .ht-group:first-of-type { margin-top: .5rem; }
    .ht-trail { display: flex; align-items: center; gap: .35rem; padding: .3rem .7rem .3rem .3rem; border-radius: .95rem; border: 1px solid #e3e9f0; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .ht-trail:hover { border-color: #b9d3e6; }
    .ht-trail.is-on { border-color: var(--ht-c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--ht-c) 18%, transparent); }
    .ht-trail__pick { display: flex; flex: 1; min-width: 0; align-items: center; gap: .75rem; padding: .4rem .45rem; border: 0; border-radius: .7rem; background: none; text-align: left; cursor: pointer; }
    .ht-trail__dot { flex: 0 0 auto; width: .8rem; height: .8rem; border-radius: 999px; background: var(--ht-c); box-shadow: 0 0 0 3px #fff, 0 0 0 4.5px var(--ht-c); }
    .ht-trail__txt { flex: 1; min-width: 0; line-height: 1.3; }
    .ht-trail__txt b { display: block; font-size: .9rem; color: #0b1b2b; }
    .ht-trail__txt small { display: block; font-size: .74rem; color: #64748b; }
    .ht-trail__go { flex: 0 0 auto; display: inline-flex; align-items: center; gap: .25rem; padding: .35rem .6rem; border-radius: 999px; font-size: .76rem; font-weight: 800; color: #0f5788; background: #f1f6fb; text-decoration: none; }
    .ht-trail.is-on .ht-trail__go { color: #fff; background: #ef5b3a; }
    .ht-trail__go svg { width: .85rem; height: .85rem; }
    .ht-map.has-sel .ht-pin:not(.is-sel), .ht-map.has-sel .ht-hubseg:not(.is-sel) { opacity: .14; }
    .ht-map.has-sel .ht-pin:not(.is-sel) { pointer-events: none; }
    .ht-hubseg { transition: opacity .3s; }
    .ht-hubseg .ht-seg--on { stroke: var(--ht-c); stroke-width: calc(var(--k, 1) * 2.4px); }
    .ht-hubseg .ht-arrow path { fill: var(--ht-c); fill-opacity: 1; }
    .ht-pop { position: absolute; z-index: 3; width: min(17rem, calc(100% - 1.5rem)); padding: .85rem .95rem .9rem; border-radius: 1rem; background: #fff; box-shadow: 0 18px 40px -16px rgba(11, 27, 43, .5); border-top: 4px solid var(--ht-c); transform: translate(-50%, calc(-100% - 16px)); }
    .ht-pop[hidden] { display: none; }
    .ht-pop__trail { font-size: .66rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--ht-c); }
    .ht-pop__t { margin: .25rem 0 .2rem; font: 800 .98rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .ht-pop__m { font-size: .78rem; line-height: 1.45; color: #64748b; }
    .ht-pop a { display: inline-flex; align-items: center; gap: .3rem; margin-top: .55rem; font-size: .8rem; font-weight: 800; color: #e2542f; text-decoration: none; }
    .ht-pop a svg { width: .85rem; height: .85rem; }
    .ht-pop__x { position: absolute; top: .45rem; right: .45rem; width: 1.6rem; height: 1.6rem; display: grid; place-items: center; border-radius: 999px; border: 0; background: #f1f5f9; color: #334155; cursor: pointer; }
    .ht-pop__x svg { width: .8rem; height: .8rem; }
</style>
