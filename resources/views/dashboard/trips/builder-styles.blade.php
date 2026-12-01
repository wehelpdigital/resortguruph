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
    .tw-card__type { position: absolute; left: .65rem; top: .65rem; border-radius: 999px; padding: .18rem .55rem; font-size: .66rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; background: rgba(255, 255, 255, .92); color: var(--ink); }
    .tw-card__from { position: absolute; left: .65rem; bottom: .65rem; display: inline-flex; align-items: center; gap: .3rem; border-radius: 999px; padding: .22rem .6rem; font-size: .72rem; font-weight: 700; background: rgba(11, 27, 43, .78); color: #fff; backdrop-filter: blur(4px); }
    .tw-card__from svg { width: .85rem; height: .85rem; }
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
    .tw-next:disabled { background: #334155; color: #94a3b8; cursor: not-allowed; }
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

    @media (prefers-reduced-motion: reduce) {
        .tw *, .tw *::before, .tw *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    }
</style>
