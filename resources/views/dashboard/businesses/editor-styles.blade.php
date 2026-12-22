{{-- Styles of the business editor (form, media, product-row). --}}
<style>
    html:not(.bf-js) .js-only { display: none !important; }

    /* checklist */
    .bf-bar { height: .55rem; border-radius: 99px; background: #e8eef4; overflow: hidden; }
    .bf-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #217db6, #10b981); transition: width .4s ease; }
    .bf-todo { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .8rem; border-radius: 999px; background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; font-size: .85rem; font-weight: 700; }
    .bf-todo:hover { background: #ffedd5; }

    /* layout: steps beside one panel */
    .bf-wrap { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    @media (min-width: 1024px) { .bf-wrap { grid-template-columns: 15.5rem minmax(0, 1fr); gap: 1.75rem; } }
    .bf-nav { display: flex; gap: .5rem; overflow-x: auto; padding: .25rem .1rem .5rem; margin: 0 -1rem; padding-left: 1rem; padding-right: 1rem; scrollbar-width: none; position: sticky; top: 3.5rem; z-index: 15; background: #f1f5f9; }
    .bf-nav::-webkit-scrollbar { display: none; }
    @media (min-width: 768px) { .bf-nav { margin: 0 -2rem; padding-left: 2rem; padding-right: 2rem; } }
    @media (min-width: 1024px) { .bf-nav { flex-direction: column; overflow: visible; margin: 0; padding: 0; top: 5rem; background: none; } }
    .bf-step { display: flex; align-items: center; gap: .7rem; flex: none; padding: .6rem .8rem; border-radius: .9rem; border: 1px solid #e3e9f0; background: #fff; color: #1d3047; transition: border-color .15s, box-shadow .15s; }
    .bf-step:hover { border-color: #afd5ec; }
    .bf-step strong { display: block; font-size: .88rem; font-weight: 700; line-height: 1.25; white-space: nowrap; }
    .bf-step small { display: block; font-size: .74rem; color: #64748b; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 11rem; }
    @media (max-width: 1023px) { .bf-step small { display: none; } .bf-step { padding: .5rem .75rem .5rem .55rem; } }
    .bf-step.is-on { border-color: #13669c; box-shadow: 0 0 0 3px rgba(33,125,182,.14); }
    .bf-step__mark { position: relative; width: 1.75rem; height: 1.75rem; flex: none; border-radius: 999px; display: grid; place-items: center; font-size: .78rem; font-weight: 800; background: #eef2f6; color: #475569; }
    .bf-step__ok { width: .95rem; height: .95rem; display: none; }
    .bf-step.is-done .bf-step__mark { background: #10b981; color: #fff; }
    .bf-step.is-done .bf-step__ok { display: block; }
    .bf-step.is-done .bf-step__n { display: none; }
    .bf-step.is-need .bf-step__mark { background: #fff7ed; color: #c2410c; box-shadow: inset 0 0 0 2px #fdba74; }
    .bf-step.is-on .bf-step__mark { outline: 2px solid #13669c; outline-offset: 2px; }
    .bf-nav__foot { display: none; }
    @media (min-width: 1024px) { .bf-nav__foot { display: flex; flex-direction: column; gap: .35rem; margin-top: .75rem; padding: .75rem .9rem; font-size: .84rem; font-weight: 600; } .bf-nav__foot a { color: #13669c; } .bf-nav__foot a:hover { text-decoration: underline; } }

    /* panels */
    .bf-panel { border-radius: 1.1rem; border: 1px solid #e3e9f0; background: #fff; scroll-margin-top: 7rem; }
    .bf-panel + .bf-panel { margin-top: 1.25rem; }
    .bf-tabs .bf-panel { display: none; margin-top: 0; }
    .bf-tabs .bf-panel.is-on { display: block; animation: bfIn .22s ease; }
    @keyframes bfIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
    .bf-panel__head { padding: 1.25rem 1.25rem 0; }
    @media (min-width: 768px) { .bf-panel__head { padding: 1.5rem 1.75rem 0; } }
    .bf-panel__head h2 { font-size: 1.35rem; font-weight: 800; color: #0b1b2b; }
    .bf-panel__head > p:last-child { margin-top: .2rem; color: #475569; font-size: .92rem; }
    .bf-kicker { font-size: .7rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #d9462a; margin-bottom: .25rem; }
    .bf-panel__body { padding: 1.25rem; }
    @media (min-width: 768px) { .bf-panel__body { padding: 1.5rem 1.75rem; } }
    .bf-panel__foot { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-top: 1px solid #eef2f6; background: #fafcfd; border-radius: 0 0 1.1rem 1.1rem; }
    @media (min-width: 768px) { .bf-panel__foot { padding: 1rem 1.75rem; } }
    .bf-back { font-size: .9rem; font-weight: 700; color: #475569; }
    .bf-back:hover { color: #0b1b2b; }
    html:not(.bf-js) .bf-back { visibility: hidden; }
    .bf-h3 { font-weight: 800; color: #0b1b2b; font-size: 1.02rem; }
    .bf-ideas { font-size: .85rem; color: #475569; }
    .bf-ideas summary { cursor: pointer; font-weight: 700; color: #13669c; width: max-content; }
    .bf-ideas ul { margin-top: .5rem; padding-left: 1.1rem; list-style: disc; display: grid; gap: .25rem; }
    .bf-count.is-short { color: #c2410c; font-weight: 600; }
    .bf-count.is-ok { color: #047857; font-weight: 600; }
    .bf-chip { display: flex; align-items: center; gap: .5rem; padding: .55rem .75rem; border-radius: .75rem; border: 1px solid #e3e9f0; cursor: pointer; font-size: .875rem; color: #1d3047; }
    .bf-chip:hover { background: #f8fafc; }
    .bf-chip:has(input:checked) { border-color: #7bb9de; background: #eef6fb; }
    .bf-day { display: grid; grid-template-columns: 6rem 1fr 1fr auto; align-items: center; gap: .6rem; }
    @media (min-width: 640px) { .bf-day { grid-template-columns: 7rem 1fr auto 1fr auto; } }
    .bf-day:has([data-closed]:checked) input[type=time] { opacity: .45; }
    .bf-danger { padding: 1.5rem .25rem 0; }

    /* photos */
    .bf-drop { display: flex; align-items: center; justify-content: center; gap: 1rem; padding: 2.25rem 1.25rem; border-radius: 1rem; border: 2px dashed #b8c7d6; background: #f8fbfd; color: #1d3047; cursor: pointer; text-align: left; transition: border-color .15s, background .15s; }
    .bf-drop:hover, .bf-drop.is-over { border-color: #217db6; background: #eef6fb; }
    .bf-drop:focus-within { outline: 3px solid #fbbf24; outline-offset: 2px; }
    .bf-drop.is-compact { padding: 1rem 1.25rem; justify-content: flex-start; }
    .bf-drop.is-full { opacity: .55; pointer-events: none; }
    .bf-drop__icon { width: 3rem; height: 3rem; flex: none; border-radius: 999px; display: grid; place-items: center; background: #217db6; color: #fff; }
    .bf-drop__icon svg { width: 1.4rem; height: 1.4rem; }
    .bf-drop.is-compact .bf-drop__icon { width: 2.4rem; height: 2.4rem; }
    .bf-drop__text { display: flex; flex-direction: column; font-size: .88rem; color: #475569; }
    .bf-drop__text strong { font-size: 1.02rem; color: #0b1b2b; }
    .bf-photos { display: grid; gap: .75rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 640px) { .bf-photos { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1280px) { .bf-photos { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .bf-photos:empty { display: none; }
    .bf-ph { position: relative; border-radius: .85rem; overflow: hidden; border: 1px solid #e3e9f0; background: #fff; touch-action: manipulation; }
    .bf-ph__img { position: relative; aspect-ratio: 4 / 3; background: #eef2f6; cursor: grab; }
    .bf-ph__img img { width: 100%; height: 100%; object-fit: cover; display: block; -webkit-user-drag: none; user-select: none; }
    .bf-ph__cover { display: none; position: absolute; top: .5rem; left: .5rem; font-size: .66rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; background: #fbbf24; color: #0b1b2b; border-radius: .4rem; padding: .2rem .45rem; box-shadow: 0 2px 6px rgba(0,0,0,.2); }
    .bf-ph:first-child .bf-ph__cover { display: block; }
    .bf-ph__tools { position: absolute; top: .45rem; right: .45rem; display: flex; gap: .3rem; }
    .bf-ph:first-child [data-cover] { display: none; }
    .bf-ib { width: 2rem; height: 2rem; border-radius: .6rem; display: grid; place-items: center; background: rgba(11,27,43,.72); color: #fff; backdrop-filter: blur(4px); }
    .bf-ib:hover { background: #0b1b2b; }
    .bf-ib svg { width: 1rem; height: 1rem; }
    .bf-ph .bf-ph__cap { width: 100%; border: 0; border-top: 1px solid #eef2f6; font-size: .8rem; padding: .55rem .65rem; }
    .bf-ph .bf-ph__cap:focus { border: 0; outline: none; box-shadow: inset 0 0 0 2px #7bb9de; }
    .bf-ph .bf-ph__cap.is-saved { background: #ecfdf5; transition: background .6s; }
    .bf-ph__confirm, .bf-ph__err { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .6rem; padding: .75rem; text-align: center; background: rgba(11,27,43,.86); color: #fff; font-size: .85rem; font-weight: 600; z-index: 2; }
    .bf-ph__confirm[hidden], .bf-ph__err[hidden] { display: none; }
    .bf-ph__confirm div { display: flex; gap: .4rem; }
    .bf-ph__confirm button, .bf-ph__err button { padding: .4rem .8rem; border-radius: .55rem; background: #fff; color: #0b1b2b; font-weight: 700; font-size: .8rem; }
    .bf-ph__confirm button.is-yes { background: #e11d48; color: #fff; }
    .bf-ph__err { background: rgba(159,18,57,.92); }
    .bf-ph__prog { display: none; position: absolute; left: .6rem; right: .6rem; bottom: 2.9rem; height: .4rem; border-radius: 99px; background: rgba(255,255,255,.75); overflow: hidden; }
    .bf-ph.is-uploading .bf-ph__prog { display: block; }
    .bf-ph.is-uploading .bf-ph__img img { opacity: .55; filter: saturate(.6); }
    .bf-ph.is-uploading .bf-ph__tools, .bf-ph.is-uploading .bf-ph__cover, .bf-ph.is-failed .bf-ph__tools { display: none; }
    .bf-ph.is-uploading .bf-ph__cap { pointer-events: none; opacity: .5; }
    .bf-ph__prog span { display: block; height: 100%; width: 0; background: #217db6; transition: width .2s; }
    .bf-ph.is-ghost { opacity: .35; }
    .bf-ph.is-chosen { box-shadow: 0 18px 36px -18px rgba(11,27,43,.55); }

    /* videos */
    .bf-vadd { display: flex; align-items: center; gap: .5rem; padding: .4rem .4rem .4rem .75rem; border-radius: 1rem; border: 1.5px solid #d5dde6; background: #fff; }
    .bf-vadd:focus-within { border-color: #217db6; box-shadow: 0 0 0 3px rgba(33,125,182,.14); }
    .bf-vadd__icon svg { width: 1.6rem; height: 1.6rem; color: #e11d48; }
    .bf-vadd .bf-vadd__input { flex: 1; min-width: 0; border: 0; padding: .45rem .25rem; font-size: .95rem; }
    .bf-vadd .bf-vadd__input:focus { outline: none; box-shadow: none; border: 0; }
    .bf-vadd.is-busy { opacity: .6; pointer-events: none; }
    @media (max-width: 479px) { .bf-vadd__icon { display: none; } }
    .bf-vids { display: grid; gap: .75rem; }
    .bf-vids:empty { display: none; }
    .bf-vid { position: relative; display: grid; grid-template-columns: auto 9rem minmax(0, 1fr) auto; align-items: center; gap: .75rem; padding: .6rem; border-radius: .9rem; border: 1px solid #e3e9f0; background: #fff; }
    @media (max-width: 639px) { .bf-vid { grid-template-columns: auto minmax(0, 1fr) auto; row-gap: .5rem; } .bf-vid__thumb { grid-column: 1 / -1; grid-row: 1; } .bf-vid__grip { grid-row: 2; } .bf-vid__body { grid-column: 2; grid-row: 2; } .bf-vid__rm { grid-row: 2; align-self: start; padding: .5rem; } .bf-vid .bf-vid__rm span { display: none; } .bf-vid .bf-vid__rm svg { width: 1.15rem; height: 1.15rem; } }
    .bf-vid__grip { width: 1.5rem; color: #94a3b8; cursor: grab; display: grid; place-items: center; }
    .bf-vid__grip svg { width: 1.2rem; height: 1.2rem; }
    .bf-vid__thumb { position: relative; display: block; width: 100%; aspect-ratio: 16 / 9; border-radius: .6rem; overflow: hidden; background: #0b1220; }
    .bf-vid__thumb img { width: 100%; height: 100%; object-fit: cover; }
    .bf-vid__thumb iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    .bf-vid__play { position: absolute; left: 50%; top: 50%; width: 2.4rem; height: 2.4rem; margin: -1.2rem 0 0 -1.2rem; border-radius: 999px; display: grid; place-items: center; background: #ef5b3a; color: #fff; border: 2px solid rgba(255,255,255,.9); }
    .bf-vid__play svg { width: 1.05rem; height: 1.05rem; fill: currentColor; stroke: none; margin-left: .12rem; }
    .bf-vid__badge { position: absolute; top: .35rem; left: .35rem; font-size: .62rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; background: #fff; color: #0b1b2b; border-radius: .35rem; padding: .1rem .35rem; }
    .bf-vid__badge[hidden] { display: none; }
    .bf-vid .bf-vid__title { width: 100%; border-radius: .55rem; border: 1px solid transparent; padding: .4rem .5rem; margin-left: -.5rem; font-weight: 700; color: #0b1b2b; font-size: .92rem; }
    .bf-vid .bf-vid__title:hover { border-color: #e3e9f0; }
    .bf-vid .bf-vid__title:focus { outline: none; border-color: #7bb9de; box-shadow: none; }
    .bf-vid .bf-vid__title.is-saved { background: #ecfdf5; transition: background .6s; }
    .bf-vid__rm { display: inline-flex; align-items: center; gap: .3rem; padding: .4rem .6rem; border-radius: .6rem; font-size: .8rem; font-weight: 700; color: #be123c; }
    .bf-vid__rm:hover { background: #fff1f2; }
    .bf-vid__rm svg { width: .95rem; height: .95rem; }
    .bf-vid .bf-ph__confirm { border-radius: .9rem; flex-direction: row; }
    .bf-vid.is-ghost { opacity: .35; }

    /* logo */
    .bf-logo { display: flex; align-items: center; gap: 1rem; padding: 1rem; border-radius: 1rem; border: 1px solid #e3e9f0; }
    .bf-logo__img { width: 5.5rem; height: 5.5rem; flex: none; border-radius: 1rem; overflow: hidden; border: 1px solid #e3e9f0; background: #f8fafc; display: grid; place-items: center; font-size: .72rem; color: #94a3b8; }
    .bf-logo__img img { width: 100%; height: 100%; object-fit: cover; }
    .bf-logo.is-busy { opacity: .6; }
    .bf-tips { border-radius: 1rem; background: #fdfaf5; border: 1px solid #f0e4cf; padding: 1rem 1.1rem; font-size: .86rem; color: #475569; }
    .bf-tips ul { list-style: disc; padding-left: 1.1rem; display: grid; gap: .2rem; }

    /* products */
    .bf-product.is-off { opacity: .45; }
    .bf-product__img { position: relative; width: 6rem; height: 6rem; border-radius: .75rem; overflow: hidden; background: #f1f5f9; border: 1.5px dashed #cbd5e1; display: grid; place-items: center; cursor: pointer; }
    .bf-product__img:hover { border-color: #217db6; }
    .bf-product__img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .bf-product__img img[hidden] { display: none; }
    .bf-product__add { display: flex; flex-direction: column; align-items: center; gap: .2rem; font-size: .72rem; font-weight: 700; color: #64748b; }
    .bf-product__add svg { width: 1.4rem; height: 1.4rem; }

    /* save bar and toast */
    .bf-savebar { position: fixed; z-index: 30; left: 50%; bottom: 1rem; transform: translateX(-50%); display: flex; align-items: center; gap: 1rem; padding: .6rem .6rem .6rem 1.1rem; border-radius: 1rem; background: #0b1b2b; color: #fff; box-shadow: 0 20px 40px -16px rgba(11,27,43,.6); font-size: .9rem; width: max-content; max-width: calc(100% - 2rem); }
    @media (min-width: 768px) { .bf-savebar { left: calc(50% + 8rem); } }
    .bf-savebar[hidden] { display: none; }
    .bf-toast { position: fixed; z-index: 40; left: 1rem; bottom: 1rem; max-width: min(24rem, calc(100% - 2rem)); padding: .7rem 1rem; border-radius: .9rem; background: #fff; color: #0b1b2b; border: 1px solid #e3e9f0; box-shadow: 0 16px 32px -16px rgba(11,27,43,.4); font-size: .88rem; font-weight: 600; }
    @media (min-width: 768px) { .bf-toast { left: 17rem; } }
    .bf-toast.is-bad { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
    .bf-toast.is-good { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .bf-toast[hidden] { display: none; }
    body.bf-has-bar main { padding-bottom: 6rem; }
</style>
