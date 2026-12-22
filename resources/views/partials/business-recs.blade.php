{{-- "Recommended near {place}": local businesses (free business profiles) the AI placed on this guide
     (App\Services\BusinessRecs::forPage). Kept apart from the sponsored listings, best match first with
     a fair rotation. Each card reports when it is seen and opened (public/js/rg-bz.js).
     Params: recs (cards), place (string), pageId (int), tone ('' | 'sand') --}}
@if(!empty($recs))
<section id="nearby" class="gx-sec bz-recs py-14 md:py-20 {{ ($tone ?? '') === 'sand' ? 'bg-sand-100' : '' }}" aria-labelledby="bz-recs-h">
    <style>
        .bz-recs__head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.75rem; }
        .bz-recs__kicker { font: 800 .72rem/1 Inter, sans-serif; letter-spacing: .16em; text-transform: uppercase; color: #d9462a; margin-bottom: .6rem; }
        .bz-recs__lede { color: #475569; max-width: 40rem; margin-top: .5rem; font-size: .95rem; line-height: 1.55; }
        .bz-recs__grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
        .bz-card { position: relative; border-radius: 1.1rem; background: #fff; border: 1px solid #e3e9f0; overflow: hidden; transition: box-shadow .2s, transform .2s, border-color .2s; }
        .bz-card:hover { box-shadow: 0 18px 40px -24px rgba(11,27,43,.45); transform: translateY(-2px); border-color: #c9d6e3; }
        .bz-card__link { display: flex; flex-direction: column; height: 100%; color: inherit; text-decoration: none; }
        .bz-card__img { position: relative; aspect-ratio: 16 / 10; background: linear-gradient(135deg, #fbded7, #fde68a); overflow: hidden; }
        .bz-card__img img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .bz-card__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font: 800 1.6rem/1 "Plus Jakarta Sans", Inter, sans-serif; color: rgba(180,54,31,.55); }
        .bz-card__logo { position: absolute; left: .75rem; bottom: -1.1rem; width: 2.6rem; height: 2.6rem; border-radius: .7rem; background: #fff; border: 2px solid #fff; box-shadow: 0 6px 16px -8px rgba(0,0,0,.4); overflow: hidden; }
        .bz-card__logo img { width: 100%; height: 100%; object-fit: cover; }
        .bz-card__body { padding: 1rem 1rem 1.1rem; display: flex; flex-direction: column; gap: .3rem; flex: 1; }
        .bz-card__img + .bz-card__body { padding-top: 1.1rem; }
        .bz-card__type { font: 700 .7rem/1 Inter, sans-serif; letter-spacing: .08em; text-transform: uppercase; color: #b4361f; }
        .bz-card h3 { font: 800 1.02rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
        .bz-card__place { font-size: .8rem; color: #64748b; }
        .bz-card__blurb { font-size: .86rem; line-height: 1.45; color: #334155; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .bz-card__more { margin-top: auto; padding-top: .4rem; font: 700 .82rem/1 Inter, sans-serif; color: #13669c; }
        .bz-recs__foot { margin-top: 1.5rem; font-size: .85rem; color: #475569; }
        .bz-recs__foot a { color: #13669c; font-weight: 700; text-decoration: underline; }
    </style>
    <div class="pk-wrap">
        <div class="bz-recs__head">
            <div>
                <p class="bz-recs__kicker">Local businesses</p>
                <h2 id="bz-recs-h" class="pk-h2">Recommended near {{ $place }}</h2>
                <p class="bz-recs__lede">Local owners who added their business to Tourist Guide PH, matched to this guide by where they are and what they offer.</p>
            </div>
        </div>
        <div class="bz-recs__grid">
            @foreach($recs as $r)
                <article class="bz-card" data-bz="{{ $r['id'] }}" data-bz-s="keyword" data-bz-p="page:{{ (int) $pageId }}">
                    <a href="{{ $r['url'] }}" class="bz-card__link" data-bz-c="open">
                        <div class="bz-card__img">
                            @if($r['image'])
                                <img src="{{ $r['image'] }}" alt="{{ $r['name'] }}, {{ $r['type_label'] }} in {{ $r['town'] ?: $place }}" loading="lazy" decoding="async">
                            @else
                                <span class="bz-card__ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($r['name'], 0, 1)) }}</span>
                            @endif
                            @if($r['logo'] && $r['image'] && $r['logo'] !== $r['image'])
                                <span class="bz-card__logo"><img src="{{ $r['logo'] }}" alt="" loading="lazy"></span>
                            @endif
                        </div>
                        <div class="bz-card__body">
                            <span class="bz-card__type">{{ $r['type_label'] }}</span>
                            <h3>{{ $r['name'] }}</h3>
                            <p class="bz-card__place">{{ $r['place'] }}@if($r['price']) · {{ $r['price'] }}@endif</p>
                            @if($r['blurb'])<p class="bz-card__blurb">{{ $r['blurb'] }}</p>@endif
                            <span class="bz-card__more">See the business</span>
                        </div>
                    </a>
                </article>
            @endforeach
        </div>
        @if(\App\Support\Phase::businessesOpen())
            <p class="bz-recs__foot">Run a business around {{ $place }}? <a href="{{ \App\Support\Phase::businessSignUpUrl() }}">Add it for free</a> and it can show up here.</p>
        @endif
    </div>
    <script src="{{ asset('js/rg-bz.js') }}" defer></script>
</section>
@endif
