<style>
    /* Philippines trivia (resources/views/trivia/*) */
    .tv-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .7rem; margin: 0 0 2rem; }
    @media (min-width: 768px) { .tv-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .tv-stat { display: flex; flex-direction: column; gap: .3rem; padding: 1rem 1.05rem; border-radius: 1.1rem; background: linear-gradient(160deg, #0f5788, #0b3a5c); color: #fff; }
    .tv-stat__big { font: 800 1.55rem/1.1 "Plus Jakarta Sans", Inter, sans-serif; color: #ffd36b; letter-spacing: -0.02em; }
    .tv-stat__label { font-size: .82rem; line-height: 1.45; color: rgba(255, 255, 255, .85); }
    .tv-intro p { font-size: 1.12rem; line-height: 1.8; color: #2b3a4e; margin: 0 0 1rem; }
    .tv-sec { margin: 2.6rem 0 1.5rem; }
    .tv-sec__intro p { margin: 0 0 1rem; line-height: 1.75; color: #334155; }
    .tv-items { list-style: none; margin: 1.2rem 0 0; padding: 0; display: grid; gap: .8rem; }
    .tv-items--cards { grid-template-columns: 1fr; }
    @media (min-width: 640px) { .tv-items--cards { grid-template-columns: 1fr 1fr; } }
    /* a section with a single card: one wide card, photo beside the text, no empty second column */
    @media (min-width: 640px) {
        .tv-items--cards.tv-items--one { grid-template-columns: 1fr; }
        .tv-items--one .tv-item { flex-direction: row; }
        .tv-items--one .tv-item__img { flex: 0 0 42%; max-width: 360px; aspect-ratio: auto; min-height: 200px; }
        .tv-items--one .tv-item__body { justify-content: center; padding: 1.25rem 1.5rem; }
    }
    .tv-item { display: flex; flex-direction: column; border: 1px solid #e3e9f0; border-radius: 1.1rem; background: #fff; overflow: hidden; scroll-margin-top: calc(var(--rg-header-h, 72px) + 4rem); }
    .tv-item:target { border-color: #ef5b3a; box-shadow: 0 0 0 3px rgba(239, 91, 58, .18); }
    .tv-items--ranked .tv-item, .tv-items--list .tv-item { flex-direction: row; }
    .tv-items--ranked .tv-item__img, .tv-items--list .tv-item__img { flex: 0 0 34%; max-width: 230px; }
    @media (max-width: 639px) { .tv-items--ranked .tv-item, .tv-items--list .tv-item { flex-direction: column; } .tv-items--ranked .tv-item__img, .tv-items--list .tv-item__img { max-width: none; } }
    /* list: long reference lists as compact rows, two across on wider screens */
    @media (min-width: 768px) { .tv-items--list { grid-template-columns: 1fr 1fr; } }
    .tv-items--list { gap: .55rem; }
    .tv-items--list .tv-item { border-radius: .85rem; }
    .tv-items--list .tv-item__body { padding: .75rem .9rem .8rem; gap: .2rem; }
    .tv-items--list .tv-item__name { font-size: .97rem; padding-top: 0; }
    .tv-items--list .tv-item__meta { font-size: .74rem; }
    .tv-items--list .tv-item__text { font-size: .86rem; line-height: 1.55; }
    .tv-items[data-tv-clip] .tv-item--more { display: none; }
    .tv-showall { margin-top: .9rem; display: inline-flex; align-items: center; gap: .4rem; padding: .6rem 1.1rem; border-radius: 999px; border: 1px solid #9cc3df; background: #fff; font-size: .86rem; font-weight: 800; color: #0f5788; cursor: pointer; }
    .tv-showall:hover { background: #f1f7fc; }
    .tv-showall svg { width: .9rem; height: .9rem; transform: rotate(90deg); }
    .tv-item__img { margin: 0; position: relative; aspect-ratio: 4 / 3; overflow: hidden; background: #eef3f8; }
    .tv-items--ranked .tv-item__img, .tv-items--list .tv-item__img { aspect-ratio: auto; min-height: 160px; }
    .tv-item__img img { width: 100%; height: 100%; object-fit: cover; }
    .tv-item__img figcaption { position: absolute; left: 0; right: 0; bottom: 0; padding: .9rem .6rem .35rem; font-size: .64rem; line-height: 1.3; color: rgba(255, 255, 255, .9); background: linear-gradient(transparent, rgba(0, 0, 0, .6)); }
    .tv-item__pcap { display: block; font-weight: 700; font-size: .7rem; color: #fff; }
    .tv-item__body { padding: 1rem 1.1rem 1.1rem; display: flex; flex-direction: column; gap: .35rem; flex: 1; min-width: 0; }
    .tv-item__head { display: flex; align-items: flex-start; gap: .65rem; }
    .tv-item__rank { flex: 0 0 auto; min-width: 2.1rem; height: 2.1rem; padding: 0 .5rem; border-radius: 999px; display: grid; place-items: center; font: 800 .8rem/1 "Plus Jakarta Sans", Inter, sans-serif; color: #fff; background: #ef5b3a; white-space: nowrap; }
    .tv-item__name { margin: 0; font: 800 1.08rem/1.35 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; padding-top: .2rem; }
    .tv-item__meta { margin: 0; display: flex; align-items: center; gap: .3rem; font-size: .8rem; font-weight: 700; color: #0f5788; }
    .tv-item__meta svg { width: .85rem; height: .85rem; color: #e2542f; flex: 0 0 auto; }
    .tv-item__text { margin: .15rem 0 0; font-size: .95rem; line-height: 1.65; color: #475569; }
    .tv-cite { font-size: .72rem; font-weight: 700; color: #0f5788; text-decoration: none; vertical-align: super; }
    .tv-cite:hover { text-decoration: underline; }
    .tv-item__link { margin-top: auto; padding-top: .45rem; display: inline-flex; align-items: center; gap: .35rem; font-size: .84rem; font-weight: 800; color: #e2542f; text-decoration: none; }
    .tv-item__link svg { width: .9rem; height: .9rem; }
    .tv-dyk { margin: 2.6rem 0; padding: 1.4rem 1.5rem; border-radius: 1.2rem; background: #fff8e6; border: 1px solid #fde7a8; }
    .tv-dyk__title { margin: 0 0 .7rem !important; font: 800 1.25rem/1.3 "Plus Jakarta Sans", Inter, sans-serif !important; color: #0b1b2b; }
    .tv-dyk ul { margin: 0; padding-left: 1.15rem; list-style: disc; }
    .tv-dyk li { margin: .45rem 0; line-height: 1.65; color: #4a3b10; }
    .tv-dyk li::marker { color: #e2a400; }
    .tv-faq { display: grid; gap: .6rem; }
    .tv-faq__item { border: 1px solid #e3e9f0; border-radius: 1rem; background: #fff; }
    .tv-faq__item summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.15rem; }
    .tv-faq__item summary::-webkit-details-marker { display: none; }
    .tv-faq__item summary h3 { margin: 0; font-size: 1.02rem; font-weight: 800; line-height: 1.4; }
    .tv-faq__icon { flex: 0 0 auto; width: 1.6rem; height: 1.6rem; border-radius: 999px; background: #f1f5f9; position: relative; }
    .tv-faq__icon::before, .tv-faq__icon::after { content: ""; position: absolute; left: 50%; top: 50%; width: .7rem; height: 2px; background: #0f5788; transform: translate(-50%, -50%); }
    .tv-faq__icon::after { transform: translate(-50%, -50%) rotate(90deg); transition: transform .2s; }
    .tv-faq__item[open] .tv-faq__icon::after { transform: translate(-50%, -50%) rotate(0deg); }
    .tv-faq__a { padding: 0 1.15rem 1.1rem; line-height: 1.7; color: #475569; }
    .tv-sources { margin-top: 3rem; padding-top: 1.5rem; border-top: 1px solid #e3e9f0; }
    .tv-sources h2 { font: 800 1rem/1.3 "Plus Jakarta Sans", Inter, sans-serif !important; color: #0b1b2b; margin: 0 0 .4rem !important; }
    .tv-sources__note { font-size: .85rem; color: #64748b; margin: 0 0 .7rem; }
    .tv-sources ol { margin: 0; padding-left: 1.3rem; list-style: decimal; font-size: .85rem; color: #64748b; }
    .tv-sources li { margin: .3rem 0; word-break: break-word; scroll-margin-top: calc(var(--rg-header-h, 72px) + 4rem); }
    .tv-sources li:target { background: #fff8e6; }
    .tv-sources a { color: #0f5788; }
    .tv-more { background: #f6f9fc; border-top: 1px solid #e3e9f0; padding: 3.5rem 0 4rem; }
    .tv-more__head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.6rem; }
    .tv-more__grid, .tv-hub__grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
    @media (min-width: 640px) { .tv-more__grid, .tv-hub__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .tv-more__grid, .tv-hub__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tv-card { display: flex; flex-direction: column; gap: .35rem; padding: 1.3rem 1.3rem 1.2rem; border-radius: 1.2rem; background: #fff; border: 1px solid #e3e9f0; text-decoration: none; transition: transform .2s, box-shadow .2s, border-color .2s; }
    .tv-card:hover { transform: translateY(-3px); border-color: #9cc3df; box-shadow: 0 18px 36px -22px rgba(11, 27, 43, .45); }
    .tv-card__img { display: block; margin: -1.3rem -1.3rem .7rem; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 1.2rem 1.2rem 0 0; }
    .tv-card__img img { width: 100%; height: 100%; object-fit: cover; }
    .tv-card__big { font: 800 1.7rem/1.05 "Plus Jakarta Sans", Inter, sans-serif; color: #ef5b3a; letter-spacing: -0.02em; }
    .tv-card__small { font-size: .78rem; color: #64748b; line-height: 1.4; }
    .tv-card__name { margin-top: .4rem; font: 800 1.12rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .tv-card__blurb { font-size: .9rem; line-height: 1.6; color: #475569; }
    .tv-card__go { margin-top: auto; padding-top: .6rem; display: inline-flex; align-items: center; gap: .35rem; font-size: .84rem; font-weight: 800; color: #0f5788; }
    .tv-card__go svg { width: .9rem; height: .9rem; }
    .tv-facts { list-style: none; margin: 1rem 0 0; padding: 0; display: grid; gap: .7rem; }
    @media (min-width: 768px) { .tv-facts { grid-template-columns: 1fr 1fr; } }
    .tv-fact { padding: 1rem 1.1rem; border-radius: 1rem; background: #fff8e6; border: 1px solid #fde7a8; line-height: 1.6; color: #4a3b10; }
    .tv-fact a { display: inline-block; margin-top: .35rem; font-size: .8rem; font-weight: 800; color: #b45309; text-decoration: none; }
</style>
