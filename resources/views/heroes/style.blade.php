<style>
    /* Philippine heroes (resources/views/heroes/*), on top of history/style and trivia/style. */
    .hr-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .6rem; margin: 0 0 1.1rem; }
    .hr-facts > div { padding: .8rem .95rem; border-radius: 1rem; background: #fff; border: 1px solid #e3eaf1; }
    .hr-facts .hr-facts__wide { grid-column: 1 / -1; }
    /* portrait beside the born / died facts */
    .hr-profile { display: grid; grid-template-columns: 10.5rem minmax(0, 1fr); gap: .8rem; align-items: start; margin: 0 0 1.1rem; }
    .hr-profile--plain { display: block; }
    .hr-profile .hr-facts { margin: 0; grid-template-columns: minmax(0, 1fr); }
    .hr-profile--plain .hr-facts { grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); }
    .hr-portrait { margin: 0; padding: .45rem; border-radius: 1.1rem; background: #fff; border: 1px solid #e3eaf1; }
    .hr-portrait img { display: block; width: 100%; height: auto; aspect-ratio: 4 / 5; object-fit: cover; object-position: 50% 18%; border-radius: .75rem; background: #eef2f6; }
    .hr-portrait figcaption { margin: .45rem .15rem .1rem; font-size: .74rem; font-weight: 600; line-height: 1.35; color: #334155; }
    .hr-portrait figcaption span { display: block; margin-top: .2rem; font-size: .66rem; font-weight: 500; color: #7a8a9b; }
    .hr-portrait figcaption a { color: inherit; text-decoration: underline; text-decoration-color: #cbd5e1; }
    @media (max-width: 479px) { .hr-profile { grid-template-columns: 8rem minmax(0, 1fr); } }
    /* the portrait on a hub card */
    .hr-face { position: absolute; right: .8rem; bottom: .8rem; z-index: 2; width: 4.6rem; height: 4.6rem; border-radius: 999px; overflow: hidden; border: 3px solid #fff; box-shadow: 0 6px 16px -6px rgba(11, 27, 43, .45); background: #eef2f6; }
    .ht-card__img .hr-face img { width: 100%; height: 100%; object-fit: cover; object-position: 50% 18%; transform: none; }
    .hr-facts dt { margin: 0 0 .2rem; font-size: .66rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: var(--ht-c); }
    .hr-facts dd { margin: 0; font: 800 1rem/1.35 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .hr-facts dd span { display: block; margin-top: .15rem; font: 500 .86rem/1.45 Inter, sans-serif; color: #526375; }

    .hr-stop__n--off { cursor: default; background: #fff; color: var(--ht-c); border: 2px dashed currentColor; }
    .hr-stop__n--off svg { width: 1.05rem; height: 1.05rem; }
    .hr-abroad .ht-stop__card { background: #fbfcfe; border-style: dashed; }
    .hr-abroad__tag { display: inline-block; margin-left: .5rem; padding: .1rem .45rem; border-radius: 999px; font-size: .62rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #526375; background: #eef3f8; vertical-align: middle; }

    .hr-head { max-width: 46rem; margin-bottom: 1.4rem; }
    .hr-head p:not(.pk-eyebrow) { margin: .5rem 0 0; font-size: .95rem; line-height: 1.65; color: #526375; }

    /* ---- places to visit ---- */
    .hr-visit { padding: 3rem 0 3.2rem; background: #fff; border-bottom: 1px solid #e6edf3; }
    .hr-map { margin: 0 0 1.4rem; }
    .hr-map .ht-map { height: clamp(280px, 48vh, 440px); }
    .hr-places { display: grid; gap: 1.1rem; grid-template-columns: 1fr; }
    @media (min-width: 640px) { .hr-places { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .hr-places { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    /* No empty columns: a lone last card takes the whole row, lying on its side (photo beside the
       text); from 3 columns up the grid has 6 tracks so two last cards share their row. */
    @media (min-width: 640px) and (max-width: 1023.98px) {
        .hr-place:nth-child(2n+1):last-child { grid-column: 1 / -1; }
        .hr-place:nth-child(2n+1):last-child:not(.hr-place--text) { flex-direction: row; }
        .hr-place:nth-child(2n+1):last-child:not(.hr-place--text) > .hr-place__img { flex: 0 0 46%; min-height: 15rem; }
        .hr-place:nth-child(2n+1):last-child:not(.hr-place--text) > .hr-place__body { flex: 1 1 auto; justify-content: center; }
    }
    @media (min-width: 1024px) {
        .hr-places { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .hr-place { grid-column: span 2; }
        .hr-place:nth-child(3n+1):nth-last-child(2), .hr-place:nth-child(3n+1):nth-last-child(2) + .hr-place { grid-column: span 3; }
        .hr-place:nth-child(3n+1):last-child { grid-column: 1 / -1; }
        .hr-place:nth-child(3n+1):last-child:not(.hr-place--text) { flex-direction: row; }
        .hr-place:nth-child(3n+1):last-child:not(.hr-place--text) > .hr-place__img { flex: 0 0 44%; min-height: 16rem; }
        .hr-place:nth-child(3n+1):last-child:not(.hr-place--text) > .hr-place__body { flex: 1 1 auto; justify-content: center; padding: 1.4rem 1.6rem; }
        .hr-place:nth-child(3n+1):last-child.hr-place--text > .hr-place__body > p { max-width: 75ch; }
    }
    .hr-place { scroll-margin-top: calc(var(--rg-header-h, 76px) + 4.5rem); }
    .hr-place:target { border-color: #ef5b3a; box-shadow: 0 0 0 3px rgba(239, 91, 58, .18); }
    .hr-place { display: flex; flex-direction: column; border-radius: 1.25rem; overflow: hidden; background: #fff; border: 1px solid #e3eaf1; box-shadow: 0 10px 28px -22px rgba(11, 27, 43, .45); transition: box-shadow .2s, border-color .2s; }
    .hr-place.is-on { border-color: var(--ht-c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--ht-c) 22%, transparent), 0 14px 30px -20px rgba(11, 27, 43, .5); }
    .hr-place__img { position: relative; min-height: 11.5rem; background: linear-gradient(135deg, #0f5788, #1d7fb8 55%, #f2b544); overflow: hidden; }
    .hr-place__img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: 50% 30%; }
    .hr-place__ph { position: absolute; inset: 0; display: grid; place-items: center; color: rgba(255, 255, 255, .55); }
    .hr-place__ph svg { width: 2.6rem; height: 2.6rem; }
    .hr-place__kind { position: absolute; left: .7rem; bottom: .7rem; padding: .25rem .6rem; border-radius: 999px; font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #0b1b2b; background: rgba(255, 255, 255, .92); }
    .hr-place__no { position: absolute; top: .7rem; left: .7rem; display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 999px; border: 2px solid #fff; background: var(--ht-c); color: #fff; font: 800 .8rem/1 "Plus Jakarta Sans", Inter, sans-serif; cursor: pointer; box-shadow: 0 6px 16px -8px rgba(11, 27, 43, .6); }
    .hr-place.is-on .hr-place__no { background: #ef5b3a; }
    .hr-place__body { display: flex; flex-direction: column; gap: .45rem; padding: 1rem 1.1rem 1.1rem; }
    .hr-place__body h3 { margin: 0; font: 800 1.08rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .hr-place__body p { margin: 0; font-size: .9rem; line-height: 1.6; color: #334155; }
    .hr-place__where { display: flex; gap: .35rem; align-items: flex-start; font-size: .8rem !important; font-weight: 700; color: #526375 !important; }
    .hr-place__where svg { flex: 0 0 auto; width: .95rem; height: .95rem; margin-top: .1rem; color: var(--ht-c); }
    .hr-place__today { padding: .55rem .7rem; border-radius: .75rem; background: #f5f8fb; }
    .hr-place__credit { font-size: .68rem !important; color: #7a8a9b !important; }
    .hr-place__foot { display: flex; flex-wrap: wrap; gap: .4rem .9rem; align-items: center; margin-top: auto; padding-top: .35rem; font-size: .8rem; font-weight: 700; }
    .hr-place__foot a { display: inline-flex; gap: .3rem; align-items: center; color: var(--ht-c); text-decoration: none; }
    .hr-place__foot a:hover { text-decoration: underline; }
    .hr-place__foot svg { width: .85rem; height: .85rem; }
    .hr-place--text { background: linear-gradient(180deg, color-mix(in srgb, var(--ht-c) 7%, #fff), #fff 9rem); }
    .hr-place__top { display: flex; gap: .55rem; align-items: center; }
    .hr-place__top .hr-place__no, .hr-place__top .hr-place__kind { position: static; }
    .hr-place__top .hr-place__kind { background: #fff; border: 1px solid #e3eaf1; }

    /* ---- markers ---- */
    .hr-markers { padding: 3rem 0 3.2rem; background: #f5f8fb; border-bottom: 1px solid #e6edf3; }
    .hr-mk { list-style: none; margin: 0; padding: 0; display: grid; gap: .7rem; grid-template-columns: 1fr; }
    @media (min-width: 640px) { .hr-mk { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .hr-mk { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .hr-mk__card { display: flex; gap: .8rem; align-items: center; height: 100%; padding: .55rem; border-radius: 1rem; background: #fff; border: 1px solid #e3eaf1; text-decoration: none; transition: border-color .15s, transform .15s; }
    .hr-mk__card:hover { border-color: var(--ht-c); transform: translateY(-1px); }
    .hr-mk__img { flex: 0 0 auto; display: grid; place-items: center; width: 4.4rem; height: 3.3rem; border-radius: .7rem; overflow: hidden; background: linear-gradient(135deg, #0f5788, #1d7fb8); color: rgba(255, 255, 255, .7); }
    .hr-mk__img img { width: 100%; height: 100%; object-fit: cover; }
    .hr-mk__img svg { width: 1.4rem; height: 1.4rem; }
    .hr-mk__img--year { display: flex; flex-direction: column; gap: .1rem; background: linear-gradient(135deg, color-mix(in srgb, var(--ht-c) 88%, #000), var(--ht-c)); color: #fff; }
    .hr-mk__img--year svg { width: .95rem; height: .95rem; opacity: .7; }
    .hr-mk__img--year b { font: 800 .95rem/1 "Plus Jakarta Sans", Inter, sans-serif; letter-spacing: .02em; }
    .hr-mk__txt { min-width: 0; display: flex; flex-direction: column; gap: .15rem; }
    .hr-mk__txt b { font: 800 .9rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .hr-mk__txt span { font-size: .76rem; color: #526375; }
    .hr-mk__more { margin-top: .7rem; }
    .hr-mk__more > summary { display: inline-flex; cursor: pointer; margin-bottom: .7rem; padding: .55rem 1rem; border-radius: 999px; border: 1px solid #cddbe6; background: #fff; font-size: .85rem; font-weight: 800; color: #0f5788; list-style: none; }
    .hr-mk__more > summary::-webkit-details-marker { display: none; }
    .hr-mk__more[open] > summary { display: none; }
    .hr-mk__all { margin: 1.2rem 0 0; font-size: .88rem; font-weight: 800; }
    .hr-mk__all a { display: inline-flex; gap: .35rem; align-items: center; color: #0f5788; text-decoration: none; }
    .hr-mk__all svg { width: .9rem; height: .9rem; }

    /* ---- history trails ---- */
    .hr-trails { display: grid; gap: .8rem; grid-template-columns: 1fr; }
    @media (min-width: 640px) { .hr-trails { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .hr-trail { display: flex; flex-direction: column; gap: .3rem; padding: 1rem 1.1rem; border-radius: 1.1rem; border: 1px solid #e3eaf1; border-left: 4px solid var(--ht-c); background: #fff; text-decoration: none !important; transition: transform .15s, box-shadow .15s; }
    .hr-trail:hover { transform: translateY(-1px); box-shadow: 0 12px 26px -20px rgba(11, 27, 43, .5); }
    .hr-trail__k { font-size: .66rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--ht-c); }
    .hr-trail b { font: 800 1rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .hr-trail__stops { font-size: .85rem; line-height: 1.5; color: #526375; }
    .hr-trail__go { display: inline-flex; gap: .3rem; align-items: center; margin-top: .2rem; font-size: .8rem; font-weight: 800; color: var(--ht-c); }
    .hr-trail__go svg { width: .85rem; height: .85rem; }

    /* ---- hub ---- */
    .hr-hub-intro { max-width: 46rem; }
    .hr-hub-intro p { margin: 0 0 1rem; font-size: 1rem; line-height: 1.7; color: #334155; }
    .hr-group { margin-top: 2.6rem; }
    .hr-group__h { margin: 0 0 1rem; font: 800 1.25rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    /* each group fills its row: two cards share it, four sit side by side */
    @media (min-width: 1024px) { .hr-group .ht-cards { grid-template-columns: repeat(auto-fit, minmax(16.5rem, 1fr)); } }
    .hr-card__counts { display: block; margin-top: .35rem; font-size: .75rem; font-weight: 700; color: #526375; }
</style>
