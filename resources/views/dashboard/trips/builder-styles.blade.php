<style>
    /* ===== trip builder ===== */
    .tw { --ink: #0b1b2b; --coral: #ef5b3a; --coral-d: #d9462a; --brand: #217db6; --sun: #ffc74a; --sand: #fbf6ee; --line: #e3e9f0;
          --ease: cubic-bezier(.22, 1, .36, 1); position: relative; max-width: 78rem; margin: 0 auto; padding-bottom: 1rem; }
    .tw svg { fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

    /* progress */
    .tw-progress { margin: -.25rem 0 1.75rem; }
    .tw-progress ol { display: flex; gap: .5rem; list-style: none; margin: 0; padding: 0; }
    .tw-progress li { flex: 1; display: flex; align-items: center; gap: .55rem; color: #94a3b8; font-size: .8rem; font-weight: 700; transition: color .3s; }
    .tw-progress__n { width: 1.7rem; height: 1.7rem; border-radius: 999px; display: grid; place-items: center; background: #eef2f6; color: #64748b; font-size: .78rem; transition: background .35s var(--ease), color .35s, transform .35s var(--ease); }
    .tw-progress li.is-on { color: var(--ink); }
    .tw-progress li.is-on .tw-progress__n { background: var(--ink); color: var(--sun); transform: scale(1.08); }
    .tw-progress li.is-done .tw-progress__n { background: #dcfce7; color: #15803d; }
    @media (max-width: 640px) { .tw-progress__label { display: none; } .tw-progress li.is-on .tw-progress__label { display: inline; } }
    .tw-progress__bar { margin-top: .8rem; height: .3rem; border-radius: 999px; background: #eef2f6; overflow: hidden; }
    .tw-progress__bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--coral), var(--sun)); transition: width .6s var(--ease); }

    /* steps */
    .tw-step { animation: twIn .55s var(--ease) both; }
    .tw-step.is-leaving { animation: twOut .25s ease both; }
    @keyframes twIn { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }
    @keyframes twOut { to { opacity: 0; transform: translateY(-10px); } }
    @keyframes twPop { 0% { opacity: 0; transform: translateY(14px) scale(.98); } 100% { opacity: 1; transform: none; } }
    .tw-head { margin-bottom: 1.4rem; }
    .tw-head--row { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; }
    .tw-eyebrow { font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: var(--coral); }
    .tw-title { margin-top: .35rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; letter-spacing: -.02em; color: var(--ink); font-size: clamp(1.6rem, 3vw, 2.3rem); line-height: 1.1; }
    .tw-lede { margin-top: .5rem; color: #526377; max-width: 44rem; line-height: 1.6; font-size: .95rem; }
    .tw-h3 { font-weight: 800; color: var(--ink); font-size: .95rem; }
    .tw-hint { margin-top: .5rem; font-size: .78rem; color: #64748b; }

    /* chips */
    .tw-chips, .tw-quick { display: flex; flex-wrap: wrap; gap: .45rem; margin-bottom: 1.1rem; }
    .tw-chip { border: 1px solid var(--line); background: #fff; color: #334155; border-radius: 999px; padding: .45rem .95rem; font-size: .82rem; font-weight: 700; transition: all .2s var(--ease); }
    .tw-chip:hover { border-color: #b9c6d4; transform: translateY(-1px); }
    .tw-chip.is-on { background: var(--ink); color: #fff; border-color: var(--ink); }
    .tw-chip--sm { padding: .35rem .75rem; font-size: .76rem; }

    /* destinations */
    .tw-dests { display: grid; gap: 1rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 900px) { .tw-dests { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1300px) { .tw-dests { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .tw-dest { position: relative; aspect-ratio: 4 / 3.2; border-radius: 1.25rem; overflow: hidden; text-align: left; background: #dbe7f0; isolation: isolate;
               animation: twPop .6s var(--ease) both; animation-delay: calc(var(--i) * 30ms); transition: transform .35s var(--ease), box-shadow .35s var(--ease); }
    .tw-dest:hover { transform: translateY(-4px); box-shadow: 0 26px 50px -28px rgba(11, 27, 43, .6); }
    .tw-dest img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 1.1s var(--ease); z-index: -2; }
    .tw-dest:hover img { transform: scale(1.07); }
    .tw-dest__shade { position: absolute; inset: 0; z-index: -1; background: linear-gradient(180deg, rgba(11, 27, 43, 0) 35%, rgba(11, 27, 43, .82) 100%); }
    .tw-dest__region { position: absolute; top: .75rem; left: .75rem; border-radius: 999px; padding: .2rem .6rem; font-size: .66rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; background: rgba(255, 255, 255, .88); color: var(--ink); }
    .tw-dest__body { position: absolute; left: 1rem; right: 1rem; bottom: .9rem; color: #fff; display: flex; flex-direction: column; gap: .15rem; }
    .tw-dest__body strong { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.25rem; font-weight: 800; letter-spacing: -.01em; line-height: 1.15; }
    .tw-dest__body span { font-size: .78rem; color: rgba(255, 255, 255, .85); font-weight: 600; }
    .tw-dest[aria-pressed="true"] { box-shadow: 0 0 0 3px #fff, 0 0 0 6px var(--coral); }
    .tw-dest.is-hidden { display: none; }

    /* tick badge */
    .tw-tick { position: absolute; top: .7rem; right: .7rem; width: 1.9rem; height: 1.9rem; border-radius: 999px; display: grid; place-items: center; background: var(--coral); color: #fff;
               opacity: 0; transform: scale(.4); transition: opacity .25s, transform .4s cubic-bezier(.34, 1.56, .64, 1); box-shadow: 0 8px 18px -6px rgba(239, 91, 58, .7); }
    .tw-tick svg { width: 1.05rem; height: 1.05rem; stroke-width: 3; }
    [aria-pressed="true"] > .tw-tick { opacity: 1; transform: scale(1); }

    /* panels and options */
    .tw-grid2 { display: grid; gap: 1.25rem; }
    @media (min-width: 1024px) { .tw-grid2 { grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); } }
    .tw-panel { border: 1px solid var(--line); background: #fff; border-radius: 1.25rem; padding: 1.4rem 1.5rem; }
    .tw-stepper { display: flex; align-items: center; gap: 1.1rem; margin: .8rem 0 1rem; }
    .tw-stepper__btn { width: 3rem; height: 3rem; border-radius: 999px; border: 1px solid var(--line); display: grid; place-items: center; color: var(--ink); background: #fff; transition: all .2s var(--ease); }
    .tw-stepper__btn:hover { background: var(--ink); color: #fff; border-color: var(--ink); }
    .tw-stepper__btn svg { width: 1.2rem; height: 1.2rem; }
    .tw-stepper__n { min-width: 4.5rem; text-align: center; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 3.2rem; font-weight: 800; color: var(--ink); line-height: 1; }
    .tw-stepper__n::after { content: attr(data-unit); display: block; font-size: .78rem; font-weight: 700; color: #64748b; margin-top: .25rem; letter-spacing: .04em; }
    .tw-bump { animation: twBump .35s cubic-bezier(.34, 1.56, .64, 1); }
    @keyframes twBump { 0% { transform: scale(.75); opacity: .4; } 100% { transform: scale(1); opacity: 1; } }
    .tw-when { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-top: .6rem; }
    .tw-input { border: 1px solid #d5dde6; border-radius: .8rem; padding: .6rem .8rem; font-size: .9rem; color: var(--ink); background: #fff; }
    .tw-input:focus { outline: none; border-color: var(--brand); box-shadow: 0 0 0 3px rgba(33, 125, 182, .15); }
    .tw-toggle { display: inline-flex; align-items: center; gap: .5rem; font-size: .85rem; font-weight: 600; color: #334155; cursor: pointer; }
    .tw-toggle input { width: 1.1rem; height: 1.1rem; border-radius: .3rem; border-color: #b9c6d4; color: var(--coral); }
    .tw-opts { display: grid; gap: .6rem; margin-top: .8rem; }
    .tw-opts--4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 640px) { .tw-opts--4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .tw-opts--3 { grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 640px) { .tw-opts--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tw-opt { border: 1.5px solid var(--line); border-radius: 1rem; background: #fff; padding: .9rem .8rem; display: flex; flex-direction: column; align-items: center; gap: .4rem; text-align: center;
              font-weight: 700; font-size: .84rem; color: #334155; transition: all .25s var(--ease); }
    .tw-opt svg { width: 1.7rem; height: 1.7rem; color: #64748b; transition: color .25s, transform .35s var(--ease); }
    .tw-opt small { font-weight: 500; font-size: .74rem; color: #64748b; line-height: 1.35; }
    .tw-opt:hover { border-color: #b9c6d4; transform: translateY(-2px); }
    .tw-opt[aria-pressed="true"] { border-color: var(--coral); background: #fff6f3; color: var(--ink); box-shadow: 0 12px 26px -18px rgba(239, 91, 58, .8); }
    .tw-opt[aria-pressed="true"] svg { color: var(--coral); transform: scale(1.12); }

    /* interests */
    .tw-interests { display: grid; gap: .8rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 900px) { .tw-interests { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .tw-int { position: relative; text-align: left; border: 1.5px solid var(--line); background: #fff; border-radius: 1.2rem; padding: 1.1rem 1.1rem 1.2rem; display: flex; flex-direction: column; gap: .3rem;
              animation: twPop .55s var(--ease) both; animation-delay: calc(var(--i) * 40ms); transition: all .3s var(--ease); }
    .tw-int:hover { transform: translateY(-3px); border-color: #b9c6d4; }
    .tw-int__icon { width: 2.8rem; height: 2.8rem; border-radius: .9rem; display: grid; place-items: center; background: #eef6fb; color: var(--brand); margin-bottom: .4rem; transition: all .35s var(--ease); }
    .tw-int__icon svg { width: 1.5rem; height: 1.5rem; }
    .tw-int strong { color: var(--ink); font-size: .95rem; }
    .tw-int small { color: #64748b; font-size: .78rem; line-height: 1.4; }
    .tw-int[aria-pressed="true"] { border-color: var(--coral); background: linear-gradient(160deg, #fff, #fff4ef); box-shadow: 0 16px 30px -22px rgba(239, 91, 58, .9); }
    .tw-int[aria-pressed="true"] .tw-int__icon { background: var(--coral); color: #fff; transform: rotate(-6deg) scale(1.05); }

    /* step 4: base, tabs, results */
    .tw-name { display: flex; flex-direction: column; gap: .3rem; font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #64748b; min-width: min(100%, 20rem); }
    .tw-name .tw-input { font-size: 1rem; font-weight: 700; letter-spacing: 0; text-transform: none; }
    .tw-base { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; padding: .75rem .9rem; border-radius: 1rem; background: var(--sand); border: 1px solid #f0e4cf; margin-bottom: 1rem; }
    .tw-base__label { display: inline-flex; align-items: center; gap: .4rem; font-weight: 800; font-size: .82rem; color: var(--ink); }
    .tw-base__label svg { width: 1.05rem; height: 1.05rem; color: var(--coral); }
    .tw-base__chips { display: flex; flex-wrap: wrap; gap: .4rem; }
    .tw-base__chips .tw-chip { background: #fff; padding: .35rem .8rem; font-size: .78rem; }
    .tw-base__chips .tw-chip.is-on { background: var(--coral); border-color: var(--coral); color: #fff; }
    .tw-tabs { display: flex; gap: .35rem; overflow-x: auto; padding-bottom: .3rem; margin-bottom: .6rem; scrollbar-width: none; }
    .tw-tab { white-space: nowrap; border-radius: 999px; padding: .45rem .9rem; font-size: .8rem; font-weight: 700; color: #475569; background: #f1f5f9; transition: all .2s; }
    .tw-tab b { margin-left: .3rem; font-weight: 800; color: #94a3b8; }
    .tw-tab.is-on { background: var(--ink); color: #fff; }
    .tw-tab.is-on b { color: var(--sun); }
    .tw-group { margin-top: 1.6rem; }
    .tw-group__head { display: flex; align-items: baseline; gap: .6rem; margin-bottom: .8rem; }
    .tw-group__head h3 { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; color: var(--ink); font-size: 1.1rem; }
    .tw-group__head span { font-size: .78rem; color: #64748b; }
    .tw-group__head .tw-dot { width: .6rem; height: .6rem; border-radius: 99px; flex: none; align-self: center; }
    .tw-cards { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 700px) { .tw-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1200px) { .tw-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tw-card { position: relative; display: flex; flex-direction: column; border-radius: 1.2rem; overflow: hidden; background: #fff; border: 1.5px solid var(--line);
               animation: twPop .5s var(--ease) both; animation-delay: calc(var(--i) * 28ms); transition: border-color .25s, box-shadow .35s var(--ease), transform .35s var(--ease); }
    .tw-card:hover { transform: translateY(-3px); box-shadow: 0 22px 40px -28px rgba(11, 27, 43, .55); }
    .tw-card.is-picked { border-color: var(--coral); box-shadow: 0 0 0 1px var(--coral), 0 20px 36px -26px rgba(239, 91, 58, .9); }
    .tw-card.is-hidden { display: none; }
    .tw-card__hit { position: absolute; inset: 0; z-index: 1; border-radius: inherit; }
    .tw-card__hit:focus-visible { outline: 3px solid var(--brand); outline-offset: 2px; }
    .tw-card__img { position: relative; aspect-ratio: 16 / 10; background: linear-gradient(135deg, #e0f0fa, #fdf3e3); overflow: hidden; }
    .tw-card__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .9s var(--ease); }
    .tw-card:hover .tw-card__img img { transform: scale(1.05); }
    .tw-card__type { position: absolute; left: .65rem; top: .65rem; display: inline-flex; align-items: center; gap: .3rem; border-radius: 999px; padding: .2rem .6rem .2rem .45rem; font-size: .66rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; background: rgba(255, 255, 255, .94); color: var(--ink); box-shadow: 0 4px 12px -6px rgba(11, 27, 43, .5); }
    .tw-card__type .tw-ticon { width: .9rem; height: .9rem; }
    /* type colours: food, sea, nature, heritage, festivals */
    .tw-card__type.tw-tone--food { background: #fff3e6; color: #9a3412; }
    .tw-card__type.tw-tone--sea { background: #e6f6fd; color: #075985; }
    .tw-card__type.tw-tone--nature { background: #e8f8ef; color: #166534; }
    .tw-card__type.tw-tone--heritage { background: #f1ecfd; color: #5b21b6; }
    .tw-card__type.tw-tone--fest { background: #fde8ef; color: #9f1239; }
    .tw-card__img.tw-tone--food { background: linear-gradient(135deg, #fed7aa, #fde68a); }
    .tw-card__img.tw-tone--sea { background: linear-gradient(135deg, #bae6fd, #a7f3d0); }
    .tw-card__img.tw-tone--nature { background: linear-gradient(135deg, #bbf7d0, #d9f99d); }
    .tw-card__img.tw-tone--heritage { background: linear-gradient(135deg, #ddd6fe, #fde68a); }
    .tw-card__ph { position: absolute; left: 50%; top: 52%; width: 3.4rem; height: 3.4rem; transform: translate(-50%, -50%); fill: none; stroke: rgba(11, 27, 43, .35); stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round; }
    .tw-ticon { display: inline-block; flex: none; width: 1em; height: 1em; vertical-align: -.15em; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .tw-tone-ink--food { color: #ea580c; } .tw-tone-ink--sea { color: #0284c7; } .tw-tone-ink--nature { color: #16a34a; }
    .tw-tone-ink--heritage { color: #7c3aed; } .tw-tone-ink--fest { color: #e11d48; } .tw-tone-ink--other { color: #64748b; }
    .tw-legs__stop .tw-ticon { margin-right: .3rem; }
    .tw-card__where { display: flex; gap: .35rem; align-items: flex-start; font-size: .78rem; line-height: 1.4; color: #9a3412; background: #fff7ed; border-radius: .6rem; padding: .35rem .5rem; }
    .tw-card__where .tw-ticon { margin-top: .12rem; }
    /* the long where notes of the Things to Do guides and markers: three lines on the card */
    .tw-card__where > span { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .tw-itin__where { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-size: .72rem; color: #9a3412; margin-top: .1rem; }
    /* real places to stay for each night */
    .tw-itin__stay { margin-top: .7rem; padding: .6rem .7rem; border-radius: .9rem; background: #f8fafc; font-size: .74rem; color: #475569; }
    .tw-itin__stay a { font-weight: 700; color: var(--brand); }
    .tw-itin__stay em { font-style: normal; font-size: .66rem; color: #94a3b8; margin-left: .3rem; }
    .tw-stays { display: grid; grid-template-columns: repeat(auto-fill, minmax(10.5rem, 1fr)); gap: .4rem; margin: .4rem 0; }
    .tw-stay { display: grid; grid-template-columns: auto 1fr; column-gap: .45rem; align-items: center; text-align: left; border-radius: .7rem; border: 1.5px solid var(--line); background: #fff; padding: .4rem .55rem; transition: border-color .2s, background .2s; }
    .tw-stay svg { grid-row: span 2; width: 1.1rem; height: 1.1rem; fill: none; stroke: #0369a1; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .tw-stay b { font-size: .76rem; color: var(--ink); line-height: 1.25; }
    .tw-stay small { font-size: .66rem; color: #64748b; text-transform: capitalize; }
    .tw-stay:hover { border-color: #7dd3fc; }
    .tw-stay[aria-pressed="true"] { border-color: #34d399; background: #ecfdf5; }
    .tw-stay[aria-pressed="true"] b::after { content: " · added"; color: #047857; font-weight: 700; }
    .tw-endday__stays { display: block; margin-top: .25rem; font-size: .7rem; color: #0369a1; }
    .tw-card__from { position: absolute; left: .65rem; bottom: .65rem; display: inline-flex; align-items: center; gap: .3rem; border-radius: 999px; padding: .22rem .6rem; font-size: .72rem; font-weight: 700; background: rgba(11, 27, 43, .78); color: #fff; backdrop-filter: blur(4px); }
    .tw-card__from svg { width: .85rem; height: .85rem; }
    .tw-card__credit { position: absolute; right: .45rem; bottom: .5rem; max-width: 42%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; border-radius: .4rem; padding: .1rem .35rem; font-size: .56rem; font-weight: 600; color: rgba(255, 255, 255, .92); background: rgba(11, 27, 43, .5); }
    .tw-card__body { padding: .9rem 1rem 1rem; display: flex; flex-direction: column; gap: .3rem; flex: 1; }
    .tw-card__body h4 { font-weight: 800; color: var(--ink); line-height: 1.25; font-size: .98rem; padding-right: 2.4rem; }
    .tw-card__place { font-size: .76rem; color: #64748b; font-weight: 600; }
    .tw-card__blurb { font-size: .82rem; color: #475569; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .tw-card__meta { margin-top: auto; padding-top: .45rem; display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; font-size: .72rem; color: #64748b; }
    .tw-card__meta span { display: inline-flex; align-items: center; gap: .25rem; }
    .tw-card__meta svg { width: .8rem; height: .8rem; }
    .tw-card__match { border-radius: 999px; background: #fff4ef; color: var(--coral-d); font-weight: 700; padding: .1rem .5rem; }
    .tw-card__when { border-radius: 999px; background: #fef3c7; color: #92400e; font-weight: 700; padding: .1rem .5rem; }
    .tw-card__link { position: relative; z-index: 2; font-weight: 700; color: var(--brand); }
    .tw-card__trail { display: flex; gap: .4rem; align-items: flex-start; margin: .35rem 0 0; font-size: .78rem; line-height: 1.45; color: #7c2d12; }
    .tw-card__trail .tw-ticon { flex: 0 0 auto; width: .95rem; height: .95rem; margin-top: .1rem; }
    .tw-card__trail a { position: relative; z-index: 2; font-weight: 700; color: #9a3412; text-decoration: underline; text-underline-offset: 2px; }
    .tw-card__link:hover { text-decoration: underline; }
    .tw-card__add { position: absolute; z-index: 2; top: .65rem; right: .65rem; width: 2.2rem; height: 2.2rem; border-radius: 999px; display: grid; place-items: center; background: #fff; color: var(--ink);
                    box-shadow: 0 6px 16px -6px rgba(11, 27, 43, .45); transition: transform .35s cubic-bezier(.34, 1.56, .64, 1), background .2s; pointer-events: none; }
    .tw-card__add svg { width: 1.1rem; height: 1.1rem; stroke-width: 2.6; transition: transform .35s var(--ease); }
    .tw-card.is-picked .tw-card__add { background: var(--coral); color: #fff; transform: scale(1.08); }
    .tw-card.is-picked .tw-card__add svg { transform: rotate(45deg); }
    .tw-card.just-picked .tw-card__add { animation: twBump .45s cubic-bezier(.34, 1.56, .64, 1); }
    .tw-empty { padding: 2rem; text-align: center; color: #64748b; border: 1.5px dashed var(--line); border-radius: 1.2rem; }

    /* skeleton */
    .tw-skel { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); }
    .tw-skel__card { border-radius: 1.2rem; border: 1px solid var(--line); overflow: hidden; background: #fff; padding-bottom: 1rem; animation: twPop .5s var(--ease) both; animation-delay: calc(var(--i) * 60ms); }
    .tw-skel__card span, .tw-skel__card i { display: block; background: linear-gradient(90deg, #eef2f6 25%, #f8fafc 50%, #eef2f6 75%); background-size: 200% 100%; animation: twShimmer 1.2s linear infinite; }
    .tw-skel__card span { aspect-ratio: 16 / 10; }
    .tw-skel__card i { height: .75rem; margin: .8rem 1rem 0; border-radius: 99px; }
    .tw-skel__card i:last-child { width: 55%; }
    @keyframes twShimmer { to { background-position: -200% 0; } }

    /* dock */
    .tw-dock { position: sticky; bottom: 0; z-index: 30; margin-top: 2rem; }
    .tw-dock__in { display: flex; align-items: center; gap: 1rem; padding: .85rem 1rem; border-radius: 1.2rem; background: rgba(11, 27, 43, .96); color: #fff; box-shadow: 0 24px 50px -24px rgba(11, 27, 43, .8); backdrop-filter: blur(8px); }
    .tw-dock__hint { flex: 1; font-size: .85rem; color: #cbd5e1; }
    .tw-dock__go { display: flex; gap: .5rem; margin-left: auto; }
    .tw-back, .tw-ghost { display: inline-flex; align-items: center; gap: .3rem; border-radius: .8rem; padding: .6rem .8rem; font-weight: 700; font-size: .85rem; color: #e2e8f0; transition: background .2s; }
    .tw-back:hover, .tw-ghost:hover { background: rgba(255, 255, 255, .1); }
    .tw-back svg { width: 1rem; height: 1rem; }
    .tw-ghost { border: 1px solid rgba(255, 255, 255, .22); }
    .tw-next { display: inline-flex; align-items: center; gap: .4rem; border-radius: .85rem; padding: .7rem 1.2rem; font-weight: 800; font-size: .92rem; background: var(--coral); color: #fff; transition: all .25s var(--ease); }
    .tw-next:hover:not(:disabled) { background: var(--coral-d); transform: translateY(-1px); }
    .tw-next:disabled, .tw-next[aria-disabled="true"], .tw-next[aria-disabled="true"]:hover { background: #334155; color: #cbd5e1; transform: none; }
    .tw-next:disabled { cursor: not-allowed; }
    /* a tap on Next while a choice is missing points at the choice */
    .tw-nudge { animation: twNudge .7s ease 2; border-radius: 1.2rem; }
    .tw-dock__hint.tw-nudge { color: var(--sun); border-radius: .5rem; }
    @keyframes twNudge { 0%, 100% { box-shadow: 0 0 0 0 rgba(239, 91, 58, 0); } 50% { box-shadow: 0 0 0 5px rgba(239, 91, 58, .5); } }
    .tw-next svg { width: 1.05rem; height: 1.05rem; stroke-width: 2.6; }
    .tw-next.is-ready { animation: twGlow 2.2s ease-in-out infinite; }
    @keyframes twGlow { 0%, 100% { box-shadow: 0 0 0 0 rgba(239, 91, 58, .55); } 50% { box-shadow: 0 0 0 8px rgba(239, 91, 58, 0); } }
    .tw-fit { flex: 1; min-width: 0; }
    .tw-fit__segs { display: flex; gap: .3rem; }
    .tw-seg { flex: 1; height: .5rem; border-radius: 99px; background: rgba(255, 255, 255, .14); overflow: hidden; }
    .tw-seg i { display: block; height: 100%; width: 0; border-radius: inherit; background: linear-gradient(90deg, #34d399, #a3e635); transition: width .6s var(--ease), background .3s; }
    .tw-seg.is-long i { background: linear-gradient(90deg, var(--sun), #fb923c); }
    .tw-seg.is-over { background: repeating-linear-gradient(45deg, rgba(248, 113, 113, .55) 0 6px, rgba(248, 113, 113, .25) 6px 12px); }
    .tw-fit__msg { margin-top: .45rem; font-size: .82rem; color: #e2e8f0; line-height: 1.4; }
    .tw-fit__msg b { color: #fff; }
    .tw-fit__msg .is-warn { color: #fca5a5; font-weight: 700; }
    .tw-fit__msg button { color: var(--sun); font-weight: 800; text-decoration: underline; }
    .tw-days { margin-top: .5rem; max-height: min(50vh, 26rem); overflow: auto; border-radius: 1.2rem; background: #fff; border: 1px solid var(--line); box-shadow: 0 24px 50px -24px rgba(11, 27, 43, .5); padding: 1rem;
               animation: twIn .4s var(--ease) both; display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
    .tw-day { border-radius: 1rem; background: #f8fafc; padding: .85rem .95rem; }
    .tw-day h5 { font-weight: 800; color: var(--ink); font-size: .9rem; }
    .tw-day h5 span { color: var(--coral); }
    .tw-day p { font-size: .74rem; color: #64748b; margin-top: .15rem; }
    .tw-day ol { margin-top: .5rem; display: grid; gap: .3rem; font-size: .8rem; color: #334155; counter-reset: s; }
    .tw-day li { display: flex; gap: .4rem; }
    .tw-day li::before { counter-increment: s; content: counter(s); flex: none; width: 1.15rem; height: 1.15rem; border-radius: 99px; background: var(--ink); color: var(--sun); font-size: .66rem; font-weight: 800; display: grid; place-items: center; margin-top: .1rem; }
    .tw-day .tw-night { display: inline-flex; margin-top: .5rem; border-radius: 99px; background: #ede9fe; color: #5b21b6; font-size: .7rem; font-weight: 800; padding: .15rem .55rem; }
    .tw-day--over { background: #fef2f2; }
    @media (max-width: 700px) {
        .tw-dock__in { flex-wrap: wrap; gap: .55rem; padding: .7rem .75rem; border-radius: 1rem; }
        .tw-fit { order: -1; flex-basis: 100%; }
        .tw-fit__msg { font-size: .76rem; margin-top: .35rem; }
        .tw-dock__hint { font-size: .78rem; }
        .tw-back { padding: .55rem; } .tw-back span { display: none; }
        .tw-dock__go { flex: 1; justify-content: flex-end; }
        .tw-ghost { padding: .55rem .7rem; font-size: .78rem; }
        .tw-next { padding: .6rem 1rem; font-size: .86rem; }
        .tw-dest__region { display: none; }
        .tw-dest__body strong { font-size: 1.05rem; }
    }

    /* building overlay */
    .tw-build { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; background: rgba(11, 27, 43, .55); backdrop-filter: blur(6px); animation: twFade .3s ease both; }
    @keyframes twFade { from { opacity: 0; } }
    .tw-build__card { width: min(22rem, 90vw); border-radius: 1.5rem; background: #fff; padding: 1.75rem 1.5rem 1.5rem; text-align: center; box-shadow: 0 40px 80px -30px rgba(0, 0, 0, .5); animation: twPop .5s var(--ease) both; }
    .tw-build__route { width: 100%; height: 6rem; overflow: visible; }
    .tw-build__path { stroke: var(--coral); stroke-width: 3; stroke-dasharray: 6 8; fill: none; stroke-dashoffset: 300; animation: twDraw 1.8s var(--ease) infinite; }
    @keyframes twDraw { to { stroke-dashoffset: 0; } }
    .tw-build__pin { fill: var(--ink); stroke: #fff; stroke-width: 3; transform-box: fill-box; transform-origin: center; animation: twPin 1.8s ease-in-out infinite; }
    .tw-build__pin--b { animation-delay: .3s; } .tw-build__pin--c { animation-delay: .6s; fill: var(--coral); }
    @keyframes twPin { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.35); } }
    .tw-build__title { margin-top: .6rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; font-size: 1.2rem; color: var(--ink); }
    .tw-build__step { margin-top: .25rem; color: #64748b; font-size: .88rem; min-height: 1.3rem; transition: opacity .25s; }

    /* ===== step 4: route, stop by stop ===== */
    .tw-route { display: grid; gap: 1.25rem; align-items: start; }
    @media (min-width: 1100px) { .tw-route { grid-template-columns: minmax(0, 1fr) 21.5rem; } }
    .tw-starts { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr)); }
    .tw-start { position: relative; text-align: left; border-radius: 1.2rem; overflow: hidden; background: #fff; border: 1.5px solid var(--line); animation: twPop .5s var(--ease) both; animation-delay: calc(var(--i) * 40ms); transition: transform .3s var(--ease), box-shadow .3s; }
    .tw-start:hover { transform: translateY(-3px); box-shadow: 0 22px 40px -28px rgba(11, 27, 43, .55); }
    .tw-start__img { display: block; aspect-ratio: 16 / 9; background: linear-gradient(135deg, #e0f0fa, #fdf3e3); overflow: hidden; }
    .tw-start__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .9s var(--ease); }
    .tw-start:hover .tw-start__img img { transform: scale(1.06); }
    .tw-start__body { display: block; padding: .8rem .95rem .95rem; }
    .tw-start__body strong { display: flex; align-items: center; gap: .4rem; font-weight: 800; color: var(--ink); font-size: 1.02rem; }
    .tw-start__body strong svg { width: 1rem; height: 1rem; color: var(--coral); }
    .tw-start__body small { display: block; margin-top: .15rem; font-size: .76rem; color: #64748b; }
    .tw-start__tag { position: absolute; top: .6rem; left: .6rem; border-radius: 99px; padding: .2rem .55rem; font-size: .64rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; background: var(--sun); color: var(--ink); }
    .tw-other { margin-top: 1rem; }
    .tw-other summary { cursor: pointer; font-weight: 700; font-size: .85rem; color: var(--brand); list-style: none; }
    .tw-other__list { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .7rem; }
    .tw-today { position: sticky; top: calc(var(--dh, 64px) + .5rem); z-index: 5; border-radius: 1.1rem; padding: .85rem 1rem; background: var(--ink); color: #fff; margin-bottom: .9rem; box-shadow: 0 18px 36px -24px rgba(11, 27, 43, .8); animation: twIn .45s var(--ease) both; }
    .tw-daytabs { display: flex; gap: .35rem; overflow-x: auto; scrollbar-width: none; margin: -.15rem 0 .65rem; padding-bottom: .1rem; }
    .tw-daytab { position: relative; display: inline-flex; align-items: center; gap: .4rem; flex: none; border-radius: .75rem; padding: .38rem .7rem; font-size: .78rem; font-weight: 800; color: #cbd5e1; background: rgba(255, 255, 255, .07); border: 1px solid rgba(255, 255, 255, .08); transition: background .2s, color .2s, transform .2s; }
    .tw-daytab i { width: .55rem; height: .55rem; border-radius: 99px; background: var(--c); }
    .tw-daytab b { min-width: 1.15rem; height: 1.15rem; border-radius: 99px; display: grid; place-items: center; font-size: .66rem; background: rgba(255, 255, 255, .14); color: #fff; }
    .tw-daytab:hover:not(:disabled) { background: rgba(255, 255, 255, .14); color: #fff; transform: translateY(-1px); }
    .tw-daytab.is-on { background: #fff; color: var(--ink); border-color: #fff; }
    .tw-daytab.is-on b { background: var(--ink); color: var(--sun); }
    .tw-daytab:disabled { opacity: .4; cursor: not-allowed; }
    .tw-daytab__ok svg, .tw-daytab__moon svg { width: .85rem; height: .85rem; }
    .tw-daytab__ok { color: #34d399; display: inline-flex; } .tw-daytab__ok svg { stroke-width: 3; }
    .tw-daytab__moon { color: #c4b5fd; display: inline-flex; }
    .tw-daytab.is-on .tw-daytab__ok { color: #059669; } .tw-daytab.is-on .tw-daytab__moon { color: #6d28d9; }
    .tw-legs .tw-legs__day button { font: inherit; color: inherit; letter-spacing: inherit; text-transform: inherit; display: inline-flex; gap: .4rem; align-items: center; }
    .tw-legs .tw-legs__day button span { border-radius: 99px; padding: .05rem .45rem; background: #f1f5f9; color: var(--brand); letter-spacing: .04em; }
    .tw-legs .tw-legs__day button:hover span { background: #e0f2fe; }
    .tw-endday button.is-chosen { border-color: #34d399; background: #ecfdf5; }
    .tw-endday button.is-chosen strong::after { content: " · chosen"; color: #047857; font-weight: 700; font-size: .74rem; }
    .tw-today__top { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .9rem; font-size: .86rem; }
    .tw-today__day { border-radius: 99px; background: var(--sun); color: var(--ink); font-weight: 800; padding: .15rem .65rem; font-size: .8rem; }
    .tw-today__where { display: inline-flex; align-items: center; gap: .35rem; color: #cbd5e1; }
    .tw-today__where svg { width: .95rem; height: .95rem; color: var(--coral); }
    .tw-today__where b { color: #fff; }
    .tw-today__left { margin-left: auto; font-weight: 800; }
    .tw-today__bar { margin-top: .6rem; height: .4rem; border-radius: 99px; background: rgba(255, 255, 255, .15); overflow: hidden; }
    .tw-today__bar i { display: block; height: 100%; width: 100%; border-radius: inherit; background: linear-gradient(90deg, #34d399, #a3e635); transition: width .6s var(--ease), background .3s; }
    .tw-today__bar i.is-low { background: linear-gradient(90deg, var(--sun), #fb923c); }
    .tw-card__fit { display: inline-flex; align-items: center; gap: .3rem; border-radius: 99px; background: #ecfdf5; color: #047857; font-weight: 700; padding: .1rem .5rem; }
    .tw-card__fit.is-night { background: #ede9fe; color: #5b21b6; }
    .tw-cards--dim .tw-card { opacity: .62; filter: saturate(.6); }
    /* cards grouped by what they are */
    .tw-group + .tw-group { margin-top: 1.6rem; }
    .tw-group__h { display: flex; align-items: center; gap: .45rem; margin-bottom: .7rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; font-size: 1rem; color: var(--ink); }
    .tw-group__h .tw-ticon { width: 1.25rem; height: 1.25rem; padding: .2rem; border-radius: .5rem; box-sizing: content-box; }
    .tw-group__h b { border-radius: 99px; background: #f1f5f9; color: #64748b; font-size: .72rem; padding: .05rem .5rem; }
    .tw-tone--food .tw-group__h .tw-ticon { background: #fff3e6; color: #c2410c; } .tw-tone--sea .tw-group__h .tw-ticon { background: #e6f6fd; color: #0369a1; }
    .tw-tone--nature .tw-group__h .tw-ticon { background: #e8f8ef; color: #15803d; } .tw-tone--heritage .tw-group__h .tw-ticon { background: #f1ecfd; color: #6d28d9; }
    .tw-tone--fest .tw-group__h .tw-ticon { background: #fde8ef; color: #be123c; } .tw-tone--other .tw-group__h .tw-ticon { background: #f1f5f9; color: #475569; }
    /* local businesses (free business profiles) offered as stops */
    .tw-tone--biz .tw-group__h .tw-ticon { background: #fdf1ee; color: #b4361f; }
    .tw-card__type.tw-tone--biz { background: #fdf1ee; color: #b4361f; }
    .tw-card__img.tw-tone--biz { background: linear-gradient(135deg, #fbded7, #fde68a); }
    .tw-pstop__img.tw-tone--biz { background: linear-gradient(135deg, #fbded7, #fde68a); }
    .tw-group__more { margin-top: .8rem; text-align: center; }
    .tw-notyet__more { grid-column: 1 / -1; text-align: center; margin-top: .25rem; }
    .tw-cards--dim .tw-card:hover { opacity: 1; filter: none; }
    .tw-cards--dim .tw-card__add { display: none; }
    .tw-card__why { font-size: .72rem; color: #b45309; font-weight: 700; }
    .tw-notyet { margin-top: 1.4rem; }
    .tw-notyet summary { cursor: pointer; list-style: none; font-weight: 800; color: #475569; font-size: .9rem; padding: .7rem .9rem; border-radius: .9rem; background: #f1f5f9; }
    .tw-notyet[open] summary { margin-bottom: .9rem; }
    .tw-card.is-going { animation: twGo .55s var(--ease) both; }
    @keyframes twGo { 40% { transform: scale(1.04); box-shadow: 0 0 0 4px var(--coral); } 100% { transform: scale(.6) translateX(30%); opacity: 0; } }
    .tw-route__side { position: sticky; top: calc(var(--dh, 64px) + .5rem); max-height: calc(100vh - var(--dh, 64px) - 7.5rem); overflow-y: auto; overscroll-behavior: contain; border-radius: 1.2rem; scrollbar-width: thin; }
    @media (max-width: 1099px) { .tw-route__side { position: static; order: -1; max-height: none; } }
    .tw-side { border-radius: 1.2rem; background: #fff; border: 1px solid var(--line); padding: 1rem; box-shadow: 0 22px 44px -34px rgba(11, 27, 43, .6); }
    .tw-side__head { display: flex; align-items: center; justify-content: space-between; }
    .tw-side__head h3 { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; color: var(--ink); }
    .tw-link { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; font-weight: 700; color: var(--brand); }
    .tw-link svg { width: .9rem; height: .9rem; }
    .tw-mini { width: 100%; height: auto; margin-top: .6rem; border-radius: .9rem; background: radial-gradient(circle at 30% 20%, #eef6fb, #f8fafc 70%); }
    .tw-legs { margin-top: .7rem; display: grid; gap: .1rem; max-height: min(62vh, 32rem); overflow: auto; font-size: .8rem; }
    .tw-legs li { display: flex; align-items: flex-start; gap: .5rem; padding: .3rem .2rem; animation: twIn .4s var(--ease) both; }
    .tw-legs .tw-legs__day { margin-top: .4rem; font-size: .68rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #64748b; }
    .tw-legs .tw-legs__drive { padding: 0 .2rem 0 1.85rem; font-size: .7rem; color: #94a3b8; }
    .tw-legs .tw-legs__n { flex: none; width: 1.35rem; height: 1.35rem; border-radius: 99px; display: grid; place-items: center; font-size: .66rem; font-weight: 800; color: #fff; }
    .tw-legs .tw-legs__night { color: #5b21b6; font-weight: 700; }
    .tw-legs .tw-legs__note { display: flex; align-items: center; gap: .35rem; border-radius: 99px; background: #ecfdf5; color: #047857; font-size: .72rem; font-weight: 800; padding: .3rem .65rem; margin-bottom: .2rem; animation: twNote 2.4s var(--ease) both; }
    @keyframes twNote { 0% { opacity: 0; transform: translateY(-6px) scale(.96); } 12% { opacity: 1; transform: none; } 80% { opacity: 1; } 100% { opacity: .75; } }
    .tw-legs .tw-legs__stop { align-items: center; }
    .tw-legs__x { margin-left: auto; width: 1.4rem; height: 1.4rem; border-radius: 99px; color: #94a3b8; font-size: 1rem; line-height: 1; display: grid; place-items: center; flex: none; }
    .tw-legs__x:hover { background: #fee2e2; color: #b91c1c; }
    /* time at each stop: - / + */
    /* one list per day; stops drag with the grip */
    .tw-legs .tw-legs__daylist { display: block; padding: 0; animation: none; }
    .tw-legs__stops { display: grid; gap: .1rem; min-height: 1.6rem; border-radius: .6rem; transition: background .2s; }
    .tw-legs__stops:empty { border: 1.5px dashed #cbd5e1; margin: .15rem 0 .3rem; }
    .tw-legs__stops:empty::after { content: "Drop a stop here"; display: block; padding: .3rem .6rem; font-size: .68rem; color: #94a3b8; }
    .tw-legs .tw-legs__stop { align-items: center; border-radius: .6rem; background: #fff; }
    .tw-legs__grip { flex: none; width: .9rem; color: #cbd5e1; cursor: grab; touch-action: none; }
    .tw-legs__grip:hover { color: #64748b; }
    .tw-legs__grip svg { width: .9rem; height: .9rem; fill: currentColor; }
    .tw-legs__what { flex: 1 1 auto; min-width: 0; }
    .tw-legs__what small { display: block; font-size: .66rem; color: #94a3b8; }
    .tw-legs .is-ghost { opacity: .35; background: #e0f2fe; }
    .tw-legs .is-chosen { box-shadow: 0 10px 24px -14px rgba(11, 27, 43, .7); }
    .tw-legs .tw-legs__day .tw-legs__auto { margin-left: auto; flex: none; display: inline-block; line-height: 1.5; border-radius: 99px; padding: .1rem .5rem; background: #e0f2fe; color: var(--brand); font-size: .64rem; letter-spacing: .02em; text-transform: none; font-weight: 800; }
    .tw-legs .tw-legs__day .tw-legs__auto:hover { background: #bae6fd; }
    [data-r-arrange].is-busy { opacity: .6; cursor: progress; }
    .tw-dur { flex: none; margin-left: auto; display: inline-flex; align-items: center; border-radius: 99px; background: #f1f5f9; }
    .tw-dur button { width: 1.35rem; height: 1.35rem; border-radius: 99px; display: grid; place-items: center; font-size: .9rem; font-weight: 800; line-height: 1; color: #475569; }
    .tw-dur button:hover { background: #e0f2fe; color: var(--brand); }
    .tw-dur b { flex: none; min-width: 2.9rem; padding: 0 .15rem; text-align: center; font-size: .7rem; font-weight: 800; color: var(--ink); white-space: nowrap; }
    .tw-dur button { flex: none; }
    .tw-legs__dur + .tw-legs__x, .tw-dur + .tw-legs__x { margin-left: .15rem; }
    .tw-legs__over { margin-left: .4rem; font-style: normal; border-radius: 99px; background: #fee2e2; color: #b91c1c; padding: .05rem .45rem; letter-spacing: .02em; text-transform: none; font-size: .66rem; }
    .tw-today__left.is-over { color: #fca5a5; }
    .tw-side__hint { margin-top: .35rem; font-size: .72rem; color: #64748b; line-height: 1.4; }
    .tw-mode { display: inline-flex; align-items: center; border-radius: .75rem; padding: .4rem .7rem; background: rgba(255, 255, 255, .1); font-size: .76rem; font-weight: 800; color: #fff; }
    .tw-side__actions { margin-top: .8rem; display: grid; gap: .45rem; }
    .tw-soft { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: .8rem; padding: .6rem .85rem; font-weight: 700; font-size: .84rem; background: #f1f5f9; color: var(--ink); transition: background .2s, transform .2s; }
    .tw-soft:hover { background: #e2e8f0; }
    .tw-soft svg { width: 1rem; height: 1rem; }
    .tw-soft--ink { background: var(--ink); color: #fff; }
    .tw-soft--ink:hover { background: #1d3047; }
    .tw-soft:disabled { opacity: .45; cursor: not-allowed; }
    .tw-endday { margin-top: .8rem; display: grid; gap: .5rem; animation: twIn .4s var(--ease) both; }
    .tw-endday p { font-size: .8rem; color: #475569; }
    .tw-endday .tw-endday__note { border-radius: .8rem; background: #f8fafc; padding: .55rem .7rem; font-size: .76rem; }
    .tw-endday.is-flash { animation: twFlash 1.1s var(--ease); }
    @keyframes twFlash { 0% { box-shadow: 0 0 0 0 rgba(239, 91, 58, .45); } 40% { box-shadow: 0 0 0 8px rgba(239, 91, 58, .12); } 100% { box-shadow: 0 0 0 0 rgba(239, 91, 58, 0); } }
    .tw-endday { border-radius: 1rem; }
    .tw-endday button { text-align: left; border-radius: .9rem; border: 1.5px solid var(--line); padding: .65rem .8rem; background: #fff; transition: border-color .2s, background .2s; }
    .tw-endday button:hover { border-color: var(--coral); background: #fff6f3; }
    .tw-endday button strong { display: block; font-size: .86rem; color: var(--ink); }
    .tw-endday button small { display: block; font-size: .74rem; color: #64748b; margin-top: .1rem; }

    /* ===== step 5: animated route ===== */
    .tw-preview { display: grid; gap: 1.25rem; align-items: start; }
    @media (min-width: 1100px) { .tw-preview { grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr); } }
    .tw-map { border-radius: 1.3rem; overflow: hidden; background: #0f2236; color: #fff; box-shadow: 0 30px 60px -36px rgba(11, 27, 43, .9); }
    .tw-map__bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; padding: .75rem .9rem; }
    .tw-map__days { display: flex; flex-wrap: wrap; gap: .35rem; }
    .tw-map__days button { display: inline-flex; align-items: center; gap: .35rem; border-radius: 99px; padding: .25rem .65rem; font-size: .74rem; font-weight: 800; background: rgba(255, 255, 255, .08); color: #e2e8f0; transition: background .2s; }
    .tw-map__days button i { width: .6rem; height: .6rem; border-radius: 99px; }
    .tw-map__days button.is-on { background: rgba(255, 255, 255, .2); color: #fff; }
    .tw-map__ctl { display: flex; gap: .4rem; }
    .tw-map__ctl .tw-soft { background: rgba(255, 255, 255, .1); color: #fff; padding: .45rem .7rem; font-size: .78rem; }
    .tw-map__ctl .tw-soft:hover { background: rgba(255, 255, 255, .2); }
    .tw-seg-toggle { display: inline-flex; border-radius: .75rem; background: rgba(255, 255, 255, .08); padding: .2rem; }
    .tw-seg-toggle button { width: 2.1rem; height: 1.9rem; border-radius: .55rem; display: grid; place-items: center; color: #cbd5e1; }
    .tw-seg-toggle button svg { width: 1.05rem; height: 1.05rem; }
    .tw-seg-toggle button.is-on { background: #fff; color: var(--ink); }
    .tw-map__svg { display: block; width: 100%; height: auto; background:
        radial-gradient(circle at 20% 15%, rgba(33, 125, 182, .35), transparent 45%),
        radial-gradient(circle at 85% 80%, rgba(239, 91, 58, .18), transparent 40%),
        repeating-linear-gradient(0deg, rgba(255, 255, 255, .035) 0 1px, transparent 1px 40px),
        repeating-linear-gradient(90deg, rgba(255, 255, 255, .035) 0 1px, transparent 1px 40px), #12304a; }
    .tw-map__note { padding: .55rem .9rem .75rem; font-size: .7rem; color: #94a3b8; }
    .rd-road { fill: none; stroke: #415a72; stroke-width: 15; stroke-linecap: round; stroke-linejoin: round; }
    .rd-dash { fill: none; stroke: rgba(255, 255, 255, .55); stroke-width: 2; stroke-dasharray: 9 12; stroke-linecap: round; }
    .rd-sea { fill: none; stroke: #38bdf8; stroke-width: 3; stroke-dasharray: 3 9; stroke-linecap: round; opacity: .75; }
    .rd-prog { fill: none; stroke-width: 6; stroke-linecap: round; filter: drop-shadow(0 0 6px rgba(255, 255, 255, .25)); }
    .rd-arrow { fill: #fff; opacity: 0; transition: opacity .4s; }
    .rd-arrow.is-on { opacity: .9; }
    .rd-pin { transform-box: fill-box; transform-origin: 50% 100%; transform: scale(0); transition: transform .5s cubic-bezier(.34, 1.56, .64, 1); }
    .rd-pin.is-on { transform: scale(1); }
    .rd-pin circle { stroke: #fff; stroke-width: 3; }
    .rd-pin text { font: 800 13px Inter, sans-serif; fill: #fff; text-anchor: middle; dominant-baseline: central; }
    .rd-label { font: 700 13px Inter, sans-serif; fill: #fff; paint-order: stroke; stroke: rgba(11, 27, 43, .85); stroke-width: 4px; stroke-linejoin: round; opacity: 0; transition: opacity .5s; }
    .rd-label.is-on { opacity: 1; }
    .rd-home rect { fill: var(--sun); }
    .rd-home path { fill: none; stroke: var(--ink); stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
    .rd-moon { opacity: 0; transition: opacity .5s; }
    .rd-moon.is-on { opacity: 1; }
    .rd-veh { filter: drop-shadow(0 4px 6px rgba(0, 0, 0, .45)); }
    .rd-dim { opacity: .18; transition: opacity .4s; }
    /* Google Maps view */
    .tw-seg-toggle--text button { width: auto; height: auto; padding: .38rem .7rem; font-size: .74rem; font-weight: 800; white-space: nowrap; }
    .tw-map__ctl { flex-wrap: wrap; align-items: center; }
    .tw-map__gm { position: relative; aspect-ratio: 1000 / 620; overflow: hidden; background:
        radial-gradient(circle at 20% 15%, rgba(33, 125, 182, .35), transparent 45%),
        repeating-linear-gradient(0deg, rgba(255, 255, 255, .035) 0 1px, transparent 1px 40px),
        repeating-linear-gradient(90deg, rgba(255, 255, 255, .035) 0 1px, transparent 1px 40px), #12304a; }
    .tw-map__gm .tw-map__svg { position: absolute; inset: 0; width: 100%; height: 100%; background: none; pointer-events: none; }
    /* keeps Google's map under the sketch still (a dragged map would slide away from the drawing); its attribution and "Open in Maps" stay clickable */
    .tw-gm__shield { position: absolute; left: 0; right: 0; top: 0; bottom: 26px; clip-path: polygon(0 60px, 160px 60px, 160px 0, 100% 0, 100% 100%, 0 100%); }
    .tw-gm__shield[hidden] { display: none; }
    .tw-map__gm .rd-road { stroke: rgba(255, 255, 255, .9); stroke-width: 10; }
    .tw-map__gm .rd-dash { display: none; }
    .tw-map__gm .rd-sea { stroke: #0284c7; opacity: .9; }
    .tw-map__gm .rd-prog { filter: drop-shadow(0 1px 2px rgba(11, 27, 43, .35)); }
    .tw-map__gm .rd-label { fill: #0b1b2b; stroke: rgba(255, 255, 255, .95); stroke-width: 4.5px; }
    .tw-map__gm iframe, .tw-map__gm .tw-gm__canvas { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    .tw-map__gm[hidden], .tw-map__svg[hidden] { display: none; }
    .tw-gm__wait { position: absolute; inset: 0; display: grid; place-items: center; font-size: .8rem; font-weight: 700; color: #cbd5e1; }
    .tw-map__foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .3rem .8rem; padding: .55rem .9rem .75rem; }
    .tw-map__foot .tw-map__note { padding: 0; flex: 1 1 16rem; }
    .tw-map__open { display: inline-flex; align-items: center; gap: .3rem; font-size: .74rem; font-weight: 800; color: #7dd3fc; white-space: nowrap; }
    .tw-map__open:hover { color: #fff; }
    .tw-map__open svg { width: .85rem; height: .85rem; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
    .tw-map__open[hidden], .tw-map__ctl [hidden] { display: none; }
    @media (max-width: 640px) { .tw-map__gm { aspect-ratio: 4 / 5; } }
    /* pins, the start and the vehicle drawn over the Google map */
    .gm-pin { position: absolute; left: 0; top: 0; transform: translate(-50%, -50%); }
    .gm-pin__dot { display: grid; place-items: center; width: 1.7rem; height: 1.7rem; border-radius: 99px; border: 3px solid #fff; box-shadow: 0 6px 14px -4px rgba(11, 27, 43, .7); transform: translateY(-16px) scale(.3); opacity: 0; transition: transform .55s cubic-bezier(.34, 1.56, .64, 1), opacity .3s; }
    .gm-pin__dot b { font: 800 .72rem/1 Inter, sans-serif; color: #fff; }
    .gm-pin.is-on .gm-pin__dot { transform: none; opacity: 1; }
    .gm-pin__label { position: absolute; left: calc(100% + .35rem); top: 50%; transform: translateY(-50%); white-space: nowrap; font: 700 .7rem/1.2 Inter, sans-serif; color: var(--ink); background: rgba(255, 255, 255, .94); border-radius: .4rem; padding: .15rem .4rem; box-shadow: 0 4px 10px -6px rgba(11, 27, 43, .6); opacity: 0; transition: opacity .4s; pointer-events: none; }
    .gm-pin.is-on .gm-pin__label { opacity: 1; }
    .gm-pin--l .gm-pin__label { left: auto; right: calc(100% + .35rem); }
    .gm-pin.is-dim { opacity: .25; }
    .gm-home { position: absolute; transform: translate(-50%, -50%); width: 1.9rem; height: 1.9rem; border-radius: .6rem; background: var(--sun); display: grid; place-items: center; box-shadow: 0 6px 14px -4px rgba(11, 27, 43, .7); border: 2px solid #fff; }
    .gm-home svg { width: 1.05rem; height: 1.05rem; fill: none; stroke: var(--ink); stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
    .gm-veh { position: absolute; width: 0; height: 0; pointer-events: none; z-index: 5; }
    .gm-veh svg { position: absolute; left: -26px; top: -26px; width: 52px; height: 52px; overflow: visible; filter: drop-shadow(0 4px 6px rgba(0, 0, 0, .45)); transition: opacity .5s; }
    /* ---- step 5: the plan as cards (drag to reorder or move to another day) */
    .tw-itin { position: relative; border-radius: 1.4rem; background: linear-gradient(180deg, #f8fafc, #eef3f8); border: 1px solid var(--line); padding: 0 .85rem 1rem; }
    @media (min-width: 1100px) { .tw-itin { max-height: min(54rem, calc(100vh - 7rem)); overflow: auto; overscroll-behavior: contain; scrollbar-width: thin; } }
    .tw-itin.is-fresh .tw-pday { animation: twPop .55s var(--ease) both; }
    .tw-itin.is-fresh .tw-pday:nth-child(2) { animation-delay: .07s; } .tw-itin.is-fresh .tw-pday:nth-child(3) { animation-delay: .14s; } .tw-itin.is-fresh .tw-pday:nth-child(n+4) { animation-delay: .2s; }
    .tw-plan__bar { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; margin: 0 -.85rem; padding: .95rem .85rem .8rem; border-bottom: 1px solid var(--line); border-radius: 1.4rem 1.4rem 0 0; background: rgba(248, 250, 252, .94); }
    @media (min-width: 1100px) { .tw-plan__bar { position: sticky; top: 0; z-index: 4; backdrop-filter: blur(8px); } }
    .tw-plan__intro h3 { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; color: var(--ink); font-size: 1.05rem; letter-spacing: -.01em; }
    .tw-plan__intro p { margin-top: .15rem; font-size: .74rem; line-height: 1.45; color: #64748b; max-width: 21rem; }
    .tw-plan__intro p b { display: inline-grid; place-items: center; width: 1.05rem; height: 1.05rem; border-radius: 99px; background: #e2e8f0; color: #334155; font-size: .7rem; }
    .tw-plan__tools { display: flex; flex: none; flex-wrap: wrap; justify-content: flex-end; gap: .4rem; }
    .tw-plan__auto, .tw-plan__undo { display: inline-flex; align-items: center; gap: .35rem; border-radius: 99px; padding: .5rem .85rem; font-size: .76rem; font-weight: 800; white-space: nowrap; transition: transform .2s var(--ease), box-shadow .2s, background .2s, opacity .2s; }
    .tw-plan__auto { color: #fff; background: linear-gradient(135deg, var(--brand), #6d28d9); box-shadow: 0 8px 18px -10px rgba(109, 40, 217, .85); }
    .tw-plan__auto:hover { transform: translateY(-1px); box-shadow: 0 12px 24px -10px rgba(109, 40, 217, .95); }
    .tw-plan__auto:disabled { opacity: .7; transform: none; }
    .tw-plan__auto svg, .tw-plan__undo svg, .tw-pday__auto svg { width: .95rem; height: .95rem; }
    .tw-plan__auto.is-busy svg { animation: twSpin 1s linear infinite; }
    @keyframes twSpin { to { transform: rotate(360deg); } }
    .tw-plan__undo { color: #334155; background: #fff; border: 1px solid var(--line); }
    .tw-plan__undo:hover { border-color: #94a3b8; }
    .tw-plan__days { display: grid; gap: .85rem; margin-top: .9rem; }

    .tw-pday { position: relative; border-radius: 1.15rem; background: #fff; border: 1px solid var(--line); padding: .85rem .8rem .9rem .95rem; box-shadow: 0 1px 2px rgba(11, 27, 43, .04), 0 10px 26px -24px rgba(11, 27, 43, .6); transition: border-color .25s, box-shadow .25s; }
    .tw-pday::before { content: ""; position: absolute; left: 0; top: .95rem; bottom: .95rem; width: 4px; border-radius: 0 4px 4px 0; background: var(--c); }
    .tw.is-planning .tw-pday { border-color: #cbd5e1; }
    .tw.is-planning .tw-pday:hover { border-color: var(--c); box-shadow: 0 0 0 3px rgba(33, 125, 182, .08); }
    .tw-pday.is-free { background: #fbfdff; }
    .tw-pday__h { display: flex; align-items: center; gap: .7rem; }
    .tw-pday__n { flex: none; display: grid; place-items: center; align-content: center; width: 2.7rem; height: 2.7rem; border-radius: .9rem; background: var(--c); color: rgba(255, 255, 255, .85); font-size: .52rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; line-height: 1; box-shadow: 0 8px 16px -10px var(--c); }
    .tw-pday__n b { font-family: "Plus Jakarta Sans", Inter, sans-serif; color: #fff; font-size: 1.15rem; letter-spacing: 0; margin-top: .1rem; }
    .tw-pday.is-free .tw-pday__n { background: #cbd5e1; box-shadow: none; }
    .tw-pday__t { flex: 1; min-width: 0; }
    .tw-pday__t b { display: block; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; color: var(--ink); font-size: .95rem; line-height: 1.25; }
    .tw-pday__t small { display: block; margin-top: .1rem; font-size: .72rem; color: #64748b; }
    .tw-pday__auto { flex: none; display: inline-flex; align-items: center; gap: .3rem; border-radius: 99px; padding: .35rem .65rem; font-size: .7rem; font-weight: 800; color: #6d28d9; background: #f3e8ff; transition: background .2s; }
    .tw-pday__auto:hover { background: #e9d5ff; }
    .tw-pday__meter { display: flex; align-items: center; gap: .55rem; margin: .75rem 0 .15rem; }
    .tw-pday__meter span { flex: 1; height: .38rem; border-radius: 99px; background: #eef2f6; overflow: hidden; }
    .tw-pday__meter i { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #34d399, #10b981); transition: width .6s var(--ease); }
    .tw-pday__meter em { font-style: normal; font-size: .68rem; font-weight: 700; color: #64748b; white-space: nowrap; }
    .tw-pday__meter.is-over i { background: linear-gradient(90deg, #fb923c, #ef4444); }
    .tw-pday__meter.is-over em { color: #dc2626; }
    .tw-pday__start, .tw-pday__end { display: flex; align-items: center; gap: .5rem; margin-top: .55rem; font-size: .8rem; color: #334155; }
    .tw-pday__start svg, .tw-pday__end svg { flex: none; width: 1.05rem; height: 1.05rem; color: var(--c); }
    .tw-pday__end.is-night svg { color: #7c3aed; }
    .tw-pday time { flex: none; min-width: 4.3rem; font-size: .72rem; font-weight: 800; color: var(--c); font-variant-numeric: tabular-nums; }
    .tw-pday__end.is-night time { color: #7c3aed; }
    .tw-pday__start b, .tw-pday__end b { color: var(--ink); }

    .tw-pday__list { list-style: none; margin: 0; padding: 0; min-height: .4rem; }
    .tw-pday__list:empty { min-height: 3.4rem; margin-top: .7rem; border: 2px dashed #dbe3ec; border-radius: .9rem; background: repeating-linear-gradient(45deg, #fafcff, #fafcff 8px, #f4f7fb 8px, #f4f7fb 16px); transition: border-color .2s, background .2s; }
    .tw-pday__list:empty::before { content: "Drop a stop here"; display: grid; place-items: center; height: 3.1rem; font-size: .74rem; font-weight: 700; color: #94a3b8; }
    .tw.is-planning .tw-pday__list:empty { border-color: var(--c); background: #f0f9ff; }
    .tw-pleg { display: flex; align-items: center; gap: .4rem; margin: 0 0 0 1.55rem; padding: .45rem 0 .45rem .85rem; border-left: 2px dashed #d5dee8; font-size: .7rem; font-weight: 600; color: #64748b; }
    .tw-pleg svg { flex: none; width: .95rem; height: .95rem; color: #94a3b8; }
    .tw-pleg--boat svg, .tw-pleg--flight svg { color: #0284c7; }
    .tw-pleg--boat span, .tw-pleg--flight span { color: #0369a1; font-weight: 700; }
    .tw-pstop__card { position: relative; display: flex; align-items: center; gap: .6rem; padding: .5rem .5rem .5rem .3rem; border-radius: 1rem; background: #fff; border: 1px solid var(--line);
                      box-shadow: 0 1px 2px rgba(11, 27, 43, .05), 0 8px 18px -16px rgba(11, 27, 43, .55); cursor: grab; user-select: none; transition: transform .25s var(--ease), box-shadow .25s, border-color .25s, background .3s; }
    .tw-pstop__card:hover { border-color: #b8c6d6; transform: translateY(-1px); box-shadow: 0 2px 4px rgba(11, 27, 43, .05), 0 16px 28px -18px rgba(11, 27, 43, .6); }
    .tw-pstop__card:active { cursor: grabbing; }
    .tw-pstop__grip { flex: none; width: 1rem; color: #cbd5e1; transition: color .2s; }
    .tw-pstop__grip svg { width: 1rem; height: 1rem; fill: currentColor; stroke: none; }
    .tw-pstop__card:hover .tw-pstop__grip { color: #64748b; }
    .tw-pstop__img { position: relative; flex: none; display: grid; place-items: center; width: 3.7rem; height: 3.7rem; border-radius: .8rem; overflow: hidden; background: #e2e8f0; }
    .tw-pstop__img.tw-tone--food { background: linear-gradient(135deg, #fed7aa, #fde68a); } .tw-pstop__img.tw-tone--sea { background: linear-gradient(135deg, #bae6fd, #a7f3d0); }
    .tw-pstop__img.tw-tone--nature { background: linear-gradient(135deg, #bbf7d0, #d9f99d); } .tw-pstop__img.tw-tone--heritage { background: linear-gradient(135deg, #ddd6fe, #fde68a); }
    .tw-pstop__img img { width: 100%; height: 100%; object-fit: cover; pointer-events: none; transition: transform .5s var(--ease); }
    .tw-pstop__card:hover .tw-pstop__img img { transform: scale(1.07); }
    .tw-pstop__ph { width: 1.6rem; height: 1.6rem; fill: none; stroke: rgba(11, 27, 43, .4); stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
    .tw-pstop__img b { position: absolute; left: .22rem; top: .22rem; display: grid; place-items: center; min-width: 1.3rem; height: 1.3rem; padding: 0 .25rem; border-radius: 99px; background: var(--c); color: #fff; font-size: .66rem; font-weight: 800; border: 2px solid #fff; box-shadow: 0 2px 6px -2px rgba(11, 27, 43, .6); }
    .tw-pstop__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: .12rem; }
    .tw-pstop__time { font-size: .68rem; font-weight: 800; color: var(--c); font-variant-numeric: tabular-nums; }
    .tw-pstop__body strong { font-size: .86rem; font-weight: 800; line-height: 1.25; color: var(--ink); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .tw-pstop__meta { display: flex; align-items: center; gap: .25rem; min-width: 0; font-size: .68rem; font-weight: 700; }
    .tw-pstop__meta em { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-style: normal; font-weight: 600; color: #94a3b8; }
    .tw-pstop__meta em::before { content: "·"; margin-right: .25rem; }
    .tw-pstop__body .tw-itin__where { margin-top: .1rem; }
    .tw-pstop__side { flex: none; display: flex; flex-direction: column; align-items: flex-end; gap: .3rem; }
    .tw-pstop__side .tw-dur { margin-left: 0; }
    .tw-pstop__x { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 99px; color: #94a3b8; font-size: 1.05rem; line-height: 1; transition: background .2s, color .2s; }
    .tw-pstop__x:hover { background: #fee2e2; color: #dc2626; }
    .tw-pstop.is-now .tw-pstop__card { border-color: var(--c); background: #fffbf3; box-shadow: 0 0 0 3px rgba(255, 199, 74, .35), 0 14px 26px -18px rgba(11, 27, 43, .55); }
    .tw-pstop.is-flash .tw-pstop__card { animation: twFlash 1.2s var(--ease); }
    @keyframes twFlash { 0% { box-shadow: 0 0 0 0 rgba(33, 125, 182, .5); background: #eef7ff; } 100% { box-shadow: 0 0 0 16px rgba(33, 125, 182, 0); background: #fff; } }
    .tw-pstop.is-leaving { opacity: 0; transform: translateX(28px) scale(.96); transition: opacity .25s, transform .25s; }
    .tw-pstop.is-ghost .tw-pstop__card { opacity: .45; border: 2px dashed var(--c); background: #f8fafc; box-shadow: none; }
    .tw-pstop.is-ghost .tw-pleg { visibility: hidden; }
    .tw-pstop--float { opacity: 1 !important; list-style: none; }
    .tw-pstop--float .tw-pleg { display: none; }
    .tw-pstop--float .tw-pstop__card { transform: rotate(-1.5deg) scale(1.03); border-color: var(--c, #94a3b8); box-shadow: 0 26px 44px -18px rgba(11, 27, 43, .6); cursor: grabbing; }
    @media (max-width: 480px) { .tw-pstop__img { width: 3rem; height: 3rem; } .tw-plan__bar { flex-direction: column; } .tw-plan__tools { justify-content: flex-start; } }
    /* the map answers: the hovered card's pin grows */
    .rd-pin.is-on.is-hot { transform: scale(1.45); }
    .rd-label.is-hot { font-weight: 800; }
    .gm-pin.is-hot { z-index: 6; }
    .gm-pin.is-hot .gm-pin__dot { transform: scale(1.35); }
    .tw-foods { margin-top: 1.25rem; border-radius: 1.2rem; background: var(--sand); border: 1px solid #f0e4cf; padding: 1rem 1.1rem; }
    .tw-foods__list { margin-top: .7rem; display: flex; flex-wrap: wrap; gap: .5rem; }
    .tw-food { display: inline-flex; align-items: center; gap: .5rem; border-radius: 99px; padding: .3rem .8rem .3rem .3rem; background: #fff; border: 1.5px solid #f0e4cf; font-size: .8rem; font-weight: 700; color: var(--ink); transition: all .25s var(--ease); }
    .tw-food img { width: 1.9rem; height: 1.9rem; border-radius: 99px; object-fit: cover; }
    .tw-food small { font-weight: 500; color: #64748b; }
    .tw-food[aria-pressed="true"] { border-color: var(--coral); background: #fff6f3; box-shadow: 0 8px 18px -12px rgba(239, 91, 58, .9); }

    /* ===== step 1: where the traveler sets off from ===== */
    .tw-origin { max-width: 44rem; }
    .tw-origin__bar { display: flex; flex-wrap: wrap; gap: .6rem; align-items: stretch; }
    .tw-origin__search { flex: 1 1 18rem; display: flex; align-items: center; gap: .6rem; border-radius: 1rem; border: 1.5px solid var(--line); background: #fff; padding: 0 .95rem; transition: border-color .2s, box-shadow .2s; }
    .tw-origin__search:focus-within { border-color: var(--brand); box-shadow: 0 0 0 4px rgba(33, 125, 182, .12); }
    .tw-origin__search svg { flex: none; width: 1.15rem; height: 1.15rem; color: #94a3b8; }
    .tw-origin__search input { flex: 1; min-width: 0; border: 0; padding: .85rem 0; font-size: .95rem; background: transparent; color: var(--ink); }
    .tw-origin__search input:focus { outline: none; box-shadow: none; }
    .tw-origin__list { display: grid; gap: .45rem; margin: .8rem 0 0; }
    .tw-origin__list:empty { display: none; }
    .tw-otown { display: flex; align-items: center; gap: .7rem; text-align: left; border-radius: .9rem; border: 1px solid var(--line); background: #fff; padding: .6rem .8rem; animation: twPop .4s var(--ease) both; animation-delay: calc(var(--i) * 25ms); transition: border-color .2s, transform .2s var(--ease), background .2s; }
    .tw-otown:hover, .tw-otown:focus-visible { border-color: var(--coral); background: #fff6f3; transform: translateX(3px); }
    .tw-otown svg { flex: none; width: 1.05rem; height: 1.05rem; color: var(--coral); }
    .tw-otown b { display: block; font-size: .9rem; color: var(--ink); }
    .tw-otown small { display: block; font-size: .74rem; color: #64748b; }
    [data-o-popular-box] { margin-top: 1.3rem; }
    [data-o-popular-box] .tw-chips { margin-top: .6rem; }
    .tw-chip:disabled { opacity: .5; cursor: default; transform: none; }
    .tw-origin__picked { display: flex; align-items: center; gap: .8rem; margin-top: 1.1rem; border-radius: 1.1rem; padding: .85rem 1rem; background: var(--ink); color: #fff; animation: twPop .45s var(--ease) both; }
    .tw-origin__pin { flex: none; display: grid; place-items: center; width: 2.4rem; height: 2.4rem; border-radius: .8rem; background: var(--coral); }
    .tw-origin__pin svg { width: 1.2rem; height: 1.2rem; }
    .tw-origin__picked > span:nth-child(2) { flex: 1; min-width: 0; }
    .tw-origin__picked small { display: block; font-size: .68rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--sun); }
    .tw-origin__picked b { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.15rem; }
    .tw-origin__picked em { font-style: normal; color: #cbd5e1; font-size: .82rem; margin-left: .35rem; }
    .tw-origin__picked .tw-link { color: #bae6fd; }
    .tw-origin__skip { margin-top: 1rem; }
    .tw-dest__from { display: inline-flex; align-self: flex-start; margin-top: .3rem; border-radius: 99px; padding: .12rem .55rem; background: rgba(255, 255, 255, .9); color: var(--ink) !important; font-size: .68rem !important; font-weight: 800 !important; }
    .tw-start__from { color: #0369a1 !important; font-weight: 700; }

    /* hours a day */
    .tw-hours .tw-stepper { margin: .5rem 0 .3rem; }
    .tw-stepper--sm .tw-stepper__btn { width: 2.4rem; height: 2.4rem; }
    .tw-stepper--sm .tw-stepper__n { min-width: 3.6rem; font-size: 2.2rem; }

    /* step 5 of 6: the trip there and the food tip */
    .tw-today__trip { margin-top: .55rem; font-size: .76rem; color: #cbd5e1; }
    .tw-ftip { display: flex; gap: .7rem; align-items: flex-start; margin: .5rem 0 .2rem 1.55rem; padding: .65rem .75rem; border-radius: .95rem; background: linear-gradient(135deg, #fff7ed, #fffbeb); border: 1px solid #fde4c4; animation: twIn .4s var(--ease) both; }
    .tw-ftip.is-r { margin: 0 0 1rem; box-shadow: 0 16px 30px -26px rgba(194, 65, 12, .8); }
    .tw-ftip__img { flex: none; width: 3.2rem; height: 3.2rem; border-radius: .75rem; object-fit: cover; }
    .tw-ftip__body { flex: 1; min-width: 0; }
    .tw-ftip__body p { font-size: .8rem; color: #431407; line-height: 1.45; }
    .tw-ftip__body p b:first-child { color: #c2410c; }
    .tw-ftip__body small { display: block; margin-top: .15rem; font-size: .72rem; color: #9a3412; }
    .tw-ftip__btns { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .45rem; }
    .tw-ftip__add { display: inline-flex; align-items: center; gap: .3rem; border-radius: 99px; padding: .3rem .75rem; font-size: .74rem; font-weight: 800; background: var(--coral); color: #fff; transition: background .2s, transform .2s var(--ease); }
    .tw-ftip__add:hover { background: var(--coral-d); transform: translateY(-1px); }
    .tw-ftip__add svg { width: .85rem; height: .85rem; stroke-width: 2.6; }
    .tw-ftip__no { border-radius: 99px; padding: .3rem .7rem; font-size: .74rem; font-weight: 700; color: #9a3412; }
    .tw-ftip__no:hover { background: #ffedd5; }
    .tw-card__force { position: absolute; right: .6rem; bottom: .6rem; z-index: 2; display: inline-flex; align-items: center; gap: .3rem; border-radius: 99px; padding: .3rem .7rem; font-size: .72rem; font-weight: 800; background: #fff; color: #b45309; border: 1.5px solid #fcd34d; box-shadow: 0 8px 18px -12px rgba(180, 83, 9, .8); transition: background .2s, color .2s; }
    .tw-card__force:hover { background: #b45309; color: #fff; border-color: #b45309; }
    .tw-card__force svg { width: .85rem; height: .85rem; stroke-width: 2.6; }
    .tw-cards--dim .tw-card { padding-bottom: 2.4rem; }
    .tw-legs li.tw-legs__trip { align-items: center; color: #0369a1; font-weight: 700; font-size: .74rem; }
    .tw-legs__trip svg { flex: none; width: .95rem; height: .95rem; }

    /* the trip there and home, ride by ride */
    .tw-pgo { margin: .55rem 0 .2rem; border-radius: 1rem; border: 1px solid #dbeafe; background: linear-gradient(180deg, #f5faff, #fff); padding: .7rem .75rem .6rem; }
    .tw-pgo.is-off { border-style: dashed; background: #fbfdff; }
    .tw-pgo__h { display: flex; align-items: center; gap: .6rem; }
    .tw-pgo__h > svg { flex: none; width: 2.1rem; height: 2.1rem; padding: .45rem; border-radius: .7rem; background: #e0f2fe; color: #0369a1; box-sizing: border-box; }
    .tw-pgo__h span { flex: 1; min-width: 0; }
    .tw-pgo__h small { display: block; font-size: .62rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #0369a1; }
    .tw-pgo__h b { display: block; font-size: .86rem; color: var(--ink); line-height: 1.25; }
    .tw-pgo__h em { flex: none; font-style: normal; font-size: .74rem; font-weight: 800; color: var(--ink); background: #fff; border: 1px solid #dbeafe; border-radius: 99px; padding: .15rem .55rem; }
    .tw-pgo__count { display: flex; align-items: center; gap: .45rem; margin-top: .55rem; font-size: .74rem; font-weight: 700; color: #475569; cursor: pointer; }
    .tw-pgo__count input { width: 1rem; height: 1rem; border-radius: .3rem; color: var(--brand); }
    .tw-pday__start.is-arrive svg { color: #0369a1; }

    .tw-cm { margin-top: .55rem; }
    .tw-pleg + .tw-cm, .tw-pstop > .tw-cm { margin: .2rem 0 .5rem 1.55rem; border-radius: .95rem; border: 1px solid #dbeafe; background: #f8fbff; padding: .6rem .65rem; }
    .tw-cm__opts { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .55rem; }
    .tw-cm__opt { display: inline-flex; flex-direction: column; align-items: flex-start; border-radius: .7rem; padding: .3rem .6rem; border: 1.5px solid var(--line); background: #fff; font-size: .74rem; font-weight: 800; color: var(--ink); line-height: 1.2; transition: border-color .2s, background .2s; }
    .tw-cm__opt small { font-size: .64rem; font-weight: 600; color: #64748b; }
    .tw-cm__opt:hover { border-color: #93c5fd; }
    .tw-cm__opt[aria-pressed="true"] { border-color: var(--brand); background: #eff6ff; box-shadow: 0 0 0 2px rgba(33, 125, 182, .12); }
    .tw-cm__opt.is-own { cursor: default; }
    .tw-cm__steps { list-style: none; margin: 0; padding: 0; display: grid; gap: .3rem; counter-reset: cm; }
    .tw-cm__step { position: relative; display: flex; align-items: center; gap: .5rem; padding: .2rem 0 .2rem 1.4rem; font-size: .78rem; color: #334155; counter-increment: cm; }
    .tw-cm__step::before { content: counter(cm); position: absolute; left: 0; top: 50%; transform: translateY(-50%); width: 1.05rem; height: 1.05rem; border-radius: 99px; display: grid; place-items: center; background: #e2e8f0; color: #475569; font-size: .6rem; font-weight: 800; }
    .tw-cm__step + .tw-cm__step::after { content: ""; position: absolute; left: .5rem; top: -.45rem; height: .45rem; border-left: 2px dotted #cbd5e1; }
    .tw-cm__ic { flex: none; width: 1.05rem; height: 1.05rem; color: #0369a1; }
    .tw-cm__step > span { flex: 1; min-width: 0; }
    .tw-cm__step > em { flex: none; font-style: normal; font-weight: 800; font-size: .72rem; color: var(--ink); }
    .tw-cm__step.is-edit { flex-wrap: wrap; padding-top: .35rem; padding-bottom: .35rem; border-bottom: 1px solid #eef2f6; }
    .tw-cm__step select { flex: 0 1 11rem; min-width: 8rem; border-radius: .6rem; border: 1px solid var(--line); padding: .3rem 1.8rem .3rem .5rem; font-size: .76rem; background-position: right .3rem center; }
    .tw-cm__step input { flex: 1 1 10rem; min-width: 8rem; border-radius: .6rem; border: 1px solid var(--line); padding: .3rem .55rem; font-size: .76rem; }
    .tw-cm__step .tw-dur { margin-left: 0; }
    .tw-cm__del { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 99px; color: #94a3b8; font-size: 1rem; }
    .tw-cm__del:hover:not(:disabled) { background: #fee2e2; color: #dc2626; }
    .tw-cm__del:disabled { opacity: .35; }
    .tw-cm__foot { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-top: .5rem; }
    .tw-cm__foot .tw-soft { padding: .35rem .7rem; font-size: .74rem; }
    .tw-cm__foot .tw-soft svg { width: .8rem; height: .8rem; }
    .tw-cm__edit, .tw-cm__done { font-size: .74rem; font-weight: 800; color: var(--brand); border-radius: 99px; padding: .3rem .6rem; }
    .tw-cm__edit:hover, .tw-cm__done:hover { background: #e0f2fe; }
    .tw-cm__done { background: var(--ink); color: #fff; }
    .tw-cm__done:hover { background: #1d3047; }
    .tw-cm__total { margin-left: auto; font-size: .72rem; font-weight: 800; color: #475569; }
    .tw-cm__note { margin-top: .4rem; font-size: .68rem; color: #64748b; line-height: 1.45; }
    .tw-pleg--cm { width: calc(100% - 1.55rem); text-align: left; cursor: pointer; border-radius: 0 .7rem .7rem 0; transition: background .2s; }
    .tw-pleg--cm:hover, .tw-pleg--cm.is-open { background: #f0f7ff; }
    .tw-pleg--cm > span:nth-child(2) { flex: 1; min-width: 0; }
    .tw-pleg--cm em { flex: none; font-style: normal; font-weight: 800; font-size: .66rem; color: var(--brand); border-radius: 99px; padding: .1rem .5rem; background: #e0f2fe; margin-right: .3rem; }
    .tw-pleg__rides { display: inline-flex; align-items: center; gap: .1rem; }
    .tw-pleg__rides i { font-style: normal; color: #cbd5e1; font-size: .7rem; }
    .tw-pleg__rides .tw-cm__ic { width: .95rem; height: .95rem; }

    /* the safety net: a long day is flagged, never blocked */
    .tw-pday__warn { margin: .55rem 0 .1rem; border-radius: .9rem; border: 1px solid #fed7aa; background: #fff7ed; padding: .6rem .75rem; font-size: .76rem; color: #7c2d12; line-height: 1.45; }
    .tw-pday__warn b { color: #c2410c; }
    .tw-pday__warnbtns { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .45rem; }
    .tw-pday__warnbtns .tw-soft { padding: .35rem .7rem; font-size: .74rem; background: #fff; border: 1px solid #fed7aa; }
    .tw-pday__warnbtns .tw-soft:hover { background: #ffedd5; }
    .tw-pday__meter.is-long i { background: linear-gradient(90deg, #fbbf24, #f59e0b); }
    .tw-pday__meter.is-long em { color: #b45309; }
    .tw-pday__chip { flex: none; border-radius: 99px; padding: .15rem .55rem; font-size: .66rem; font-weight: 800; background: #fef3c7; color: #92400e; }
    .tw-pday__end.is-home svg, .tw-pday__end.is-home time { color: #0369a1; }

    /* the ask dialog */
    .tw-ask { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 1.2rem; background: rgba(11, 27, 43, .55); backdrop-filter: blur(3px); animation: twFade .2s ease both; }
    .tw-ask[hidden] { display: none; }
    @keyframes twFade { from { opacity: 0; } to { opacity: 1; } }
    .tw-ask__card { width: min(26rem, 100%); border-radius: 1.3rem; background: #fff; padding: 1.4rem 1.4rem 1.2rem; box-shadow: 0 40px 80px -30px rgba(11, 27, 43, .8); animation: twPop .35s var(--ease) both; }
    .tw-ask__icon { display: grid; place-items: center; width: 2.8rem; height: 2.8rem; border-radius: .95rem; background: #fef3c7; color: #b45309; }
    .tw-ask__icon svg { width: 1.4rem; height: 1.4rem; }
    .tw-ask__card h3 { margin-top: .8rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; font-size: 1.2rem; color: var(--ink); }
    .tw-ask__msg { margin-top: .4rem; font-size: .88rem; color: #475569; line-height: 1.55; }
    .tw-ask__msg b { color: var(--ink); }
    .tw-ask__btns { display: flex; justify-content: flex-end; gap: .5rem; margin-top: 1.1rem; }

    /* step 1: what kind of trip */
    .tw-progress li[hidden] { display: none; }
    .tw-kinds { display: grid; gap: .8rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 900px) { .tw-kinds { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tw-kind { position: relative; text-align: left; border: 1.5px solid var(--line); background: #fff; border-radius: 1.2rem; padding: 1.1rem 1.1rem 1.15rem; display: flex; flex-direction: column; gap: .3rem;
               animation: twPop .55s var(--ease) both; animation-delay: calc(var(--i) * 40ms); transition: all .3s var(--ease); }
    .tw-kind:hover { transform: translateY(-3px); border-color: #b9c6d4; }
    .tw-kind__icon { width: 2.8rem; height: 2.8rem; border-radius: .9rem; display: grid; place-items: center; background: #eef6fb; color: var(--brand); margin-bottom: .4rem; transition: all .35s var(--ease); }
    .tw-kind__icon svg { width: 1.5rem; height: 1.5rem; }
    .tw-kind strong { color: var(--ink); font-size: .98rem; line-height: 1.25; padding-right: 1.6rem; }
    .tw-kind small { color: #64748b; font-size: .8rem; line-height: 1.4; }
    .tw-kind__n { margin-top: auto; padding-top: .35rem; font-size: .72rem; font-weight: 800; letter-spacing: .04em; color: var(--brand); }
    .tw-kind[aria-pressed="true"] { border-color: var(--coral); background: linear-gradient(160deg, #fff, #fff4ef); box-shadow: 0 16px 30px -22px rgba(239, 91, 58, .9); }
    .tw-kind[aria-pressed="true"] .tw-kind__icon { background: var(--coral); color: #fff; transform: rotate(-6deg) scale(1.05); }
    /* the custom trip: a row of its own under the themes */
    .tw-kind[data-kind="custom"] { grid-column: 1 / -1; flex-direction: row; flex-wrap: wrap; align-items: center; column-gap: .9rem; row-gap: .1rem; padding: .85rem 1.1rem; border-style: dashed; }
    .tw-kind[data-kind="custom"] .tw-kind__icon { margin: 0; width: 2.4rem; height: 2.4rem; }
    .tw-kind[data-kind="custom"] small { flex-basis: 100%; padding-left: 3.3rem; margin-top: -.35rem; }
    @media (min-width: 640px) { .tw-kind[data-kind="custom"] small { flex-basis: auto; padding-left: 0; margin-top: 0; } }
    .tw-kind[data-kind="custom"][aria-pressed="true"] { border-style: solid; }
    .tw-kpanel { margin-top: 1.5rem; border: 1px solid var(--line); background: #fff; border-radius: 1.25rem; padding: 1.2rem 1.25rem 1.3rem; animation: twIn .45s var(--ease) both; scroll-margin-top: 6rem; }
    .tw-kpanel[hidden] { display: none; }
    .tw-kpanel__h { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; color: var(--ink); font-size: 1.15rem; margin-bottom: .8rem; }
    .tw-kpanel .tw-hint { margin: -.45rem 0 .8rem; }
    .tw-kpanel--where { border-color: #f6c7b9; background: #fffaf7; }
    .tw-trails { display: grid; gap: .7rem; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 640px) { .tw-trails { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1100px) { .tw-trails { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tw-trail, .tw-hero { position: relative; display: flex; align-items: center; gap: .8rem; text-align: left; border: 1.5px solid var(--line); background: #fff; border-radius: 1rem; padding: .55rem .7rem .55rem .55rem; transition: all .25s var(--ease); }
    .tw-trail:hover, .tw-hero:hover { border-color: #b9c6d4; transform: translateY(-2px); }
    .tw-trail.is-hidden { display: none; }
    .tw-trail__img { flex: none; width: 5rem; height: 4rem; border-radius: .7rem; overflow: hidden; background: linear-gradient(135deg, #e0f0fa, #fdf3e3); }
    .tw-trail__img img { width: 100%; height: 100%; object-fit: cover; }
    .tw-trail__body, .tw-hero__body { min-width: 0; display: flex; flex-direction: column; gap: .1rem; padding-right: 1.6rem; }
    .tw-trail__body small, .tw-hero__body small { font-size: .7rem; font-weight: 700; color: #94a3b8; }
    .tw-trail__body strong, .tw-hero__body strong { color: var(--ink); font-size: .88rem; line-height: 1.25; }
    .tw-trail__body span, .tw-hero__body span { font-size: .74rem; color: #64748b; line-height: 1.35; }
    .tw-trail .tw-tick, .tw-hero .tw-tick { top: 50%; right: .55rem; margin-top: -.95rem; }
    .tw-trail[aria-pressed="true"], .tw-hero[aria-pressed="true"] { border-color: var(--coral); background: #fff6f3; box-shadow: 0 12px 26px -18px rgba(239, 91, 58, .8); }
    .tw-heroes { display: grid; gap: .7rem; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 520px) { .tw-heroes { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1000px) { .tw-heroes { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tw-hero__face { flex: none; width: 3.4rem; height: 3.4rem; border-radius: 999px; overflow: hidden; display: grid; place-items: center; background: #eef2f6; color: #475569; font-weight: 800; font-size: 1.2rem; }
    .tw-hero__face img { width: 100%; height: 100%; object-fit: cover; object-position: 50% 20%; }
    .tw-where { margin-bottom: 0; }
    .tw-where .tw-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .5rem .95rem; }
    .tw-where .tw-chip b { font-weight: 700; font-size: .74rem; color: #94a3b8; }
    .tw-where .tw-chip.is-on b { color: var(--sun); }
    /* destinations on a food, beach or nature trip: their number of stops */
    .tw-dest__body .tw-dest__theme { align-self: flex-start; margin-top: .3rem; border-radius: 999px; padding: .12rem .55rem; background: var(--sun); color: var(--ink); font-size: .7rem; font-weight: 800; }
    .tw-dest__body .tw-dest__theme[hidden] { display: none; }
    /* the route step on a trail, hero or markers trip */
    .tw-theme { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem .9rem; margin: 0 0 .9rem; padding: .8rem .95rem; border-radius: 1rem; background: var(--sand); border: 1px solid #f0e4cf; animation: twIn .4s var(--ease) both; }
    .tw-theme[hidden] { display: none; }
    .tw-theme__icon { flex: none; width: 2.3rem; height: 2.3rem; border-radius: .75rem; display: grid; place-items: center; background: var(--ink); color: var(--sun); }
    .tw-theme__icon svg { width: 1.2rem; height: 1.2rem; }
    .tw-theme p { flex: 1 1 14rem; min-width: 0; font-size: .86rem; color: #334155; line-height: 1.45; }
    .tw-theme p b { color: var(--ink); }
    .tw-theme__go { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem .9rem; }
    .tw-theme__go .tw-soft.is-busy { opacity: .6; cursor: progress; }

    @media (prefers-reduced-motion: reduce) {
        .tw *, .tw *::before, .tw *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    }
</style>
