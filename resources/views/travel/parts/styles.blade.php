<style>
    /* Travel essentials (.te-*) */
    .te-guide .te-sec { margin-top: 3.25rem; scroll-margin-top: calc(var(--rg-header-h, 76px) + 4.5rem); }
    .te-guide .te-sec:first-of-type { margin-top: 2.25rem; }
    .te-guide .te-sec > h2 { margin-bottom: 1rem; }
    .te-guide .te-sec > p, .te-guide .te-sec > ul, .te-guide .te-sec > ol { color: #3b4a5e; }
    .te-guide .te-sec > p + p, .te-guide .te-sec > p + ul, .te-guide .te-sec > ul + p, .te-guide .te-sec > p + ol { margin-top: 1rem; }
    .te-guide .te-sec > ul, .te-guide .te-sec > ol { display: grid; gap: .6rem; padding-left: 0; list-style: none; }
    .te-guide .te-sec > ul > li, .te-guide .te-sec > ol > li { position: relative; padding-left: 1.5rem; line-height: 1.7; }
    .te-guide .te-sec > ul > li::before { content: ""; position: absolute; left: .2rem; top: .7rem; width: .45rem; height: .45rem; border-radius: 999px; background: #ef5b3a; }
    .te-guide .te-sec > ol { counter-reset: te; }
    .te-guide .te-sec > ol > li { counter-increment: te; padding-left: 2.1rem; }
    .te-guide .te-sec > ol > li::before { content: counter(te); position: absolute; left: 0; top: .1rem; width: 1.5rem; height: 1.5rem; border-radius: 999px; background: #fdeee9; color: #c2410c; font: 800 .78rem/1.5rem "Plus Jakarta Sans", Inter, sans-serif; text-align: center; }
    .te-guide strong { color: #0b1b2b; }
    .te-guide a:not(.te-card):not([class*="rg-btn"]) { color: #0f5788; text-decoration: underline; text-underline-offset: 2px; }
    .te-guide h3 { font-size: 1.15rem; font-weight: 800; margin: 1.6rem 0 .5rem; }

    .te-summary { position: relative; border-radius: 1.25rem; background: #fbf6ee; border: 1px solid #f0e4cf; padding: 1.3rem 1.4rem 1.3rem 1.6rem; overflow: hidden; }
    .te-summary::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: linear-gradient(180deg, #ef5b3a, #ffc74a); }
    .te-summary__title { font-size: .72rem; font-weight: 800; letter-spacing: .18em; text-transform: uppercase; color: #c2410c; }
    .te-summary ul { margin-top: .7rem; display: grid; gap: .5rem; }
    .te-summary li { position: relative; padding-left: 1.4rem; color: #0b1b2b; line-height: 1.6; }
    .te-summary li::before { content: ""; position: absolute; left: .15rem; top: .55rem; width: .5rem; height: .5rem; border-radius: 2px; transform: rotate(45deg); background: #ef5b3a; }

    .te-callout { margin-top: 1.25rem; border-radius: 1.1rem; border: 1px solid #cfe3f1; background: #f2f8fc; padding: 1rem 1.15rem; color: #234; line-height: 1.65; }
    .te-callout--warn { border-color: #f6d9a8; background: #fff8ec; }
    .te-callout strong { display: block; margin-bottom: .2rem; }

    /* tabs + tables */
    .te-phr { margin-top: 1.25rem; }
    .te-tabs { display: flex; gap: .4rem; overflow-x: auto; padding-bottom: .35rem; scrollbar-width: thin; }
    .te-tab { flex: none; border-radius: 999px; border: 1px solid #e2e8f0; background: #fff; padding: .45rem .9rem; font-size: .85rem; font-weight: 700; color: #334155; }
    .te-tab.is-on { background: #0b1b2b; border-color: #0b1b2b; color: #fff; }
    .te-panel { display: none; margin-top: .75rem; }
    .te-panel.is-on { display: block; }
    @media print { .te-tabs { display: none; } .te-panel { display: block; } }
    .te-table { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #e3e9f0; border-radius: 1.1rem; overflow: hidden; font-size: .95rem; }
    .te-table th, .te-table td { padding: .7rem .9rem; text-align: left; vertical-align: top; border-top: 1px solid #edf1f5; }
    .te-table thead th { border-top: 0; background: #f6f8fb; font-size: .72rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #64748b; }
    .te-table tbody th { font-weight: 600; color: #0b1b2b; width: 34%; }
    .te-table td { color: #0f5788; font-weight: 600; }
    @media (max-width: 640px) {
        .te-table thead { display: none; }
        .te-table tr { display: grid; grid-template-columns: 1fr 1fr; border-top: 1px solid #edf1f5; }
        .te-table tbody tr:first-child { border-top: 0; }
        .te-table tbody th { grid-column: 1 / -1; width: auto; border-top: 0; padding-bottom: .15rem; }
        .te-table td { border-top: 0; padding-top: .15rem; }
        .te-table td::before { display: block; font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #94a3b8; }
        .te-table td[lang="tl"]::before { content: "Tagalog"; }
        .te-table td[lang="ceb"]::before { content: "Bisaya"; }
    }
    .te-note { margin-top: .75rem; font-size: .88rem; color: #64748b; }

    .te-thanks { margin-top: 1.25rem; display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(12.5rem, 1fr)); }
    .te-thanks__item { border-radius: 1.1rem; border: 1px solid #e3e9f0; background: #fff; padding: 1rem 1.1rem; }
    .te-thanks__lang { font-size: .7rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #64748b; }
    .te-thanks__word { margin-top: .35rem; font: 800 1.3rem/1.2 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .te-thanks__sub { margin-top: .45rem; font-size: .85rem; color: #0f5788; }
    .te-thanks__sub span { color: #64748b; }
    .te-thanks__where { margin-top: .35rem; font-size: .8rem; color: #64748b; line-height: 1.5 !important; }

    /* visa checker */
    .te-vc { margin-top: 1.25rem; border-radius: 1.25rem; border: 1px solid #e3e9f0; background: #fff; overflow: hidden; }
    .te-vc__bar { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; padding: 1rem; background: #f6f8fb; border-bottom: 1px solid #e3e9f0; }
    .te-vc__search { flex: 1 1 100%; min-width: 0; border-radius: .8rem; border: 1px solid #cbd5e1; padding: .65rem .9rem; font-size: 1rem; }
    .te-vc__filters { display: flex; gap: .35rem; flex-wrap: wrap; }
    .te-vc__f { border-radius: 999px; border: 1px solid #e2e8f0; background: #fff; padding: .35rem .75rem; font-size: .8rem; font-weight: 700; color: #334155; }
    .te-vc__f.is-on { background: #0b1b2b; border-color: #0b1b2b; color: #fff; }
    .te-vc__list { max-height: 26rem; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
    .te-vc__row { display: flex; justify-content: space-between; gap: .75rem; align-items: baseline; padding: .6rem 1rem; border-bottom: 1px solid #f1f5f9; }
    .te-vc__row[hidden] { display: none; }
    .te-vc__c { font-weight: 600; color: #0b1b2b; min-width: 0; }
    .te-vc__n { display: block; margin-top: .15rem; font-size: .76rem; font-weight: 500; color: #64748b; line-height: 1.4; }
    .te-vc__s { flex: none; border-radius: 999px; padding: .15rem .6rem; font-size: .75rem; font-weight: 800; }
    .te-vc__s--free { background: #e6f6ee; color: #047857; }
    .te-vc__s--long { background: #e0efff; color: #0f5788; }
    .te-vc__s--cond { background: #fff3db; color: #b45309; }
    .te-vc__s--visa { background: #fdeceb; color: #c0392b; }
    .te-vc__empty { padding: 1rem; color: #64748b; }
    .te-vc__foot { padding: .75rem 1rem; font-size: .8rem; color: #64748b; background: #fbfcfd; border-top: 1px solid #eef2f6; }

    /* visa type cards */
    .te-vt { margin-top: 1.25rem; display: grid; gap: .85rem; }
    .te-vt__item { border-radius: 1.15rem; border: 1px solid #e3e9f0; background: #fff; padding: 1.1rem 1.2rem; }
    .te-vt__head { display: flex; gap: .75rem; align-items: baseline; flex-wrap: wrap; }
    .te-vt__code { flex: none; border-radius: .55rem; background: #0b1b2b; color: #fff; padding: .15rem .55rem; font: 800 .8rem/1.4 "Plus Jakarta Sans", Inter, sans-serif; }
    .te-vt__name { font: 800 1.08rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .te-vt__for { margin-top: .45rem; color: #3b4a5e; line-height: 1.65 !important; }
    .te-vt__meta { margin-top: .6rem; display: grid; gap: .3rem; font-size: .9rem; color: #3b4a5e; }
    .te-vt__meta b { color: #0b1b2b; }

    /* faq + sources */
    .te-faq { display: grid; gap: .6rem; }
    .te-faq details { border-radius: 1rem; border: 1px solid #e3e9f0; background: #fff; padding: .95rem 1.1rem; }
    .te-faq summary { cursor: pointer; font-weight: 700; color: #0b1b2b; list-style: none; display: flex; justify-content: space-between; gap: 1rem; }
    .te-faq summary::-webkit-details-marker { display: none; }
    .te-faq summary::after { content: "+"; font-weight: 800; color: #ef5b3a; }
    .te-faq details[open] summary::after { content: "\2212"; }
    .te-faq details p { margin-top: .6rem; color: #3b4a5e; }
    .te-sources { margin-top: 3rem; border-top: 1px solid #e3e9f0; padding-top: 1.5rem; font-size: .9rem; }
    .te-sources__title { font-size: .72rem; font-weight: 800; letter-spacing: .18em; text-transform: uppercase; color: #64748b; }
    .te-sources__note { margin-top: .4rem; color: #64748b; }
    .te-sources ul { margin-top: .6rem; display: grid; gap: .35rem; }

    /* cards */
    .te-cards { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); }
    .te-cards:has(> :only-child) { grid-template-columns: minmax(0, 34rem); }
    .te-card { display: flex; flex-direction: column; border-radius: 1.25rem; border: 1px solid #e3e9f0; background: #fff; overflow: hidden; transition: box-shadow .2s, transform .2s; }
    .te-card:hover { box-shadow: 0 18px 40px -22px rgba(11, 27, 43, .45); transform: translateY(-2px); }
    .te-card__img { aspect-ratio: 16 / 9; overflow: hidden; background: #e2e8f0; }
    .te-card__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
    .te-card:hover .te-card__img img { transform: scale(1.04); }
    .te-card__body { display: flex; flex-direction: column; gap: .35rem; padding: 1.1rem 1.2rem 1.25rem; flex: 1; }
    .te-card__kicker { font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: #c2410c; }
    .te-card__title { font: 800 1.15rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .te-card__text { font-size: .9rem; color: #475569; line-height: 1.55; }
    .te-card__more { margin-top: auto; padding-top: .5rem; display: inline-flex; align-items: center; gap: .35rem; font-size: .85rem; font-weight: 700; color: #0f5788; }
    .te-card__more svg { width: 1rem; height: 1rem; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-te-tabs]').forEach(function (box) {
        box.querySelectorAll('[data-te-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                box.querySelectorAll('[data-te-tab]').forEach(function (b) { var on = b === btn; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
                box.querySelectorAll('[data-te-panel]').forEach(function (p) { p.classList.toggle('is-on', p.getAttribute('data-te-panel') === btn.getAttribute('data-te-tab')); });
            });
        });
    });
    document.querySelectorAll('[data-te-vc]').forEach(function (box) {
        var input = box.querySelector('[data-te-vc-q]'), rows = [].slice.call(box.querySelectorAll('[data-te-vc-row]')), empty = box.querySelector('[data-te-vc-empty]'), mode = 'all';
        function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
        function apply() {
            var q = norm(input.value.trim()), shown = 0;
            rows.forEach(function (r) { var ok = (!q || norm(r.getAttribute('data-name')).indexOf(q) !== -1) && (mode === 'all' || r.getAttribute('data-kind') === mode); r.hidden = !ok; if (ok) shown++; });
            empty.hidden = shown > 0;
        }
        input.addEventListener('input', apply);
        box.querySelectorAll('[data-te-vc-f]').forEach(function (b) {
            b.addEventListener('click', function () { mode = b.getAttribute('data-te-vc-f'); box.querySelectorAll('[data-te-vc-f]').forEach(function (x) { x.classList.toggle('is-on', x === b); }); apply(); });
        });
    });
});
</script>
