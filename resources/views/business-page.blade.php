@extends('layouts.public')

@php
    use App\Models\RgBusiness;
    $where = $b->placeLabel();
    $title = $b->name . ($b->town ? ', ' . $b->town : '') . ($b->province && $b->province !== $b->town ? ', ' . $b->province : '');
    $desc = $b->short_description ?: \Illuminate\Support\Str::limit(preg_replace('~\s+~', ' ', (string) $b->description), 155);
    $desc = $desc ?: ($b->typeLabel() . ($where ? ' in ' . $where : '') . ' on Tourist Guide PH.');
    $now = now('Asia/Manila');
    $today = strtolower($now->format('D'));
    $hours = (array) $b->hours;
    $th = $hours[$today] ?? null;
    $openNow = null;
    if ($th) {
        if (!empty($th['closed'])) $openNow = false;
        elseif (!empty($th['open']) && !empty($th['close'])) {
            $t = $now->format('H:i');
            $openNow = $th['close'] > $th['open'] ? ($t >= $th['open'] && $t < $th['close']) : ($t >= $th['open'] || $t < $th['close']);
        }
    }
    $fmt = fn ($hm) => $hm ? \Illuminate\Support\Carbon::createFromFormat('H:i', $hm)->format('g:i A') : '';
    $mapQ = $b->lat && $b->lng ? $b->lat . ',' . $b->lng : trim($b->name . ', ' . $where);
    $dirUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($mapQ);
    $tel = $b->phone ? preg_replace('~[^0-9+]~', '', $b->phone) : null;
    $msgr = $b->messenger ?: null;
    $slides = [];
    foreach ($b->photos->take(6) as $ph) $slides[] = ['src' => $ph->url(), 'alt' => $ph->caption ?: ($b->name . ($b->town ? ' in ' . $b->town : '')), 'title' => $ph->caption];
    if (!$slides && $b->logoUrl()) $slides[] = ['src' => $b->logoUrl(), 'alt' => $b->name . ' logo'];
    $actions = [];
    if ($tel) $actions[] = ['label' => 'Call', 'url' => 'tel:' . $tel, 'style' => 'coral', 'attrs' => 'data-bz-c="call"'];
    elseif ($msgr) $actions[] = ['label' => 'Message on Messenger', 'url' => $msgr, 'style' => 'coral', 'attrs' => 'target="_blank" rel="noopener nofollow" data-bz-c="facebook"'];
    elseif ($b->email) $actions[] = ['label' => 'Send an email', 'url' => 'mailto:' . $b->email, 'style' => 'coral', 'attrs' => 'data-bz-c="email"'];
    $actions[] = ['label' => 'Get directions', 'url' => $dirUrl, 'style' => 'glass', 'attrs' => 'target="_blank" rel="noopener nofollow" data-bz-c="directions"'];
    if (\App\Support\Phase::accountsOpen()) $actions[] = ['label' => 'Add to my trip', 'url' => '#save-trip', 'style' => 'white', 'attrs' => 'data-kind="' . e($b->tripKind()) . '" data-source-type="business" data-source-id="' . $b->id . '"'];
    $price = fn ($v) => '₱' . (fmod((float) $v, 1.0) == 0.0 ? number_format((float) $v) : number_format((float) $v, 2));
    $hasPrices = $b->products->contains(fn ($p) => $p->price !== null);
    $gallery = $b->photos->slice(1)->values();
    $galleryShown = 12;
@endphp

@section('title') {{ $title }} | Tourist Guide Ph @endsection
@section('meta_description') {{ $desc }} @endsection
@section('canonical') {{ $b->url() }} @endsection
@if($preview) @section('robots') noindex, nofollow @endsection @endif
@if($b->coverUrl()) @section('og_image'){{ $b->coverUrl() }}@endsection @endif

@push('head')
    {{-- the Save to trip button reads the town and province from here --}}
    <meta name="rg-place" content="{{ $b->town ?: $b->province }}" data-province="{{ $b->town ? $b->province : '' }}">
    @if($b->coverUrl())<meta name="rg-photo" content="{{ $b->coverUrl() }}">@endif
    <style>
        .bp-sec h2 { margin-bottom: 1.1rem; }
        .bp-kicker { display: flex; align-items: center; gap: .75rem; margin-bottom: .9rem; font: 800 .72rem/1 Inter, sans-serif; letter-spacing: .16em; text-transform: uppercase; color: #d9462a; }
        .bp-kicker::before { content: ""; width: 2.5rem; height: 3px; border-radius: 99px; background: #ef5b3a; }
        .bp-text { color: #334155; font-size: 1.02rem; line-height: 1.75; }
        .bp-text p + p { margin-top: 1rem; }
        .bp-products { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
        .bp-product { display: flex; gap: .85rem; padding: .85rem; border-radius: 1rem; border: 1px solid #e3e9f0; background: #fff; }
        .bp-product__img { width: 4.75rem; height: 4.75rem; border-radius: .75rem; flex: none; overflow: hidden; background: linear-gradient(135deg, #fbded7, #fde68a); }
        .bp-product__img img { width: 100%; height: 100%; object-fit: cover; }
        .bp-product h3 { font: 700 .98rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
        .bp-product p { font-size: .85rem; line-height: 1.45; color: #475569; margin-top: .2rem; }
        .bp-price { margin-top: .35rem; font: 800 .9rem/1 Inter, sans-serif; color: #11527f; }
        .bp-price small { font-weight: 600; color: #64748b; }
        .bp-note { font-size: .78rem; color: #64748b; margin-top: .9rem; }
        .bp-gallery { display: grid; gap: .6rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .bp-gallery a:nth-child(2n+1):last-child { grid-column: 1 / -1; aspect-ratio: 16 / 9; }
        @media (min-width: 640px) {
            .bp-gallery { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .bp-gallery a:nth-child(2n+1):last-child { grid-column: auto; aspect-ratio: 4 / 3; }
            .bp-gallery a:nth-child(3n+1):last-child { grid-column: 1 / -1; aspect-ratio: 21 / 9; }
            .bp-gallery a:nth-child(3n+2):last-child { grid-column: span 2; aspect-ratio: auto; }
        }
        .bp-gallery a { display: block; border-radius: .9rem; overflow: hidden; aspect-ratio: 4 / 3; background: #e2e8f0; }
        .bp-gallery img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
        .bp-gallery a:hover img { transform: scale(1.04); }
        .bp-gallery a.is-more { display: none; }
        .bp-gallery.is-all a.is-more { display: block; }
        .bp-more { margin-top: 1rem; display: inline-flex; align-items: center; gap: .4rem; padding: .6rem 1rem; border-radius: 999px; border: 1px solid #d5dde6; background: #fff; font-weight: 700; font-size: .9rem; color: #0b1b2b; }
        .bp-more:hover { background: #f4f7fa; }
        .bp-videos { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); align-items: start; }
        .bp-videos.is-one { grid-template-columns: 1fr; }
        .bp-vid { margin: 0; }
        .bp-vid__frame { position: relative; aspect-ratio: 16 / 9; border-radius: 1rem; overflow: hidden; background: #0b1220; }
        .bp-vid.is-short .bp-vid__frame { aspect-ratio: 9 / 16; max-height: 34rem; margin: 0 auto; }
        .bp-vid__btn { position: absolute; inset: 0; display: block; cursor: pointer; }
        .bp-vid__btn img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s ease; }
        .bp-vid__btn::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(11,18,32,0) 50%, rgba(11,18,32,.35)); }
        .bp-vid__btn:hover img { transform: scale(1.03); }
        .bp-vid__btn:focus-visible { outline: 3px solid #fbbf24; outline-offset: -3px; }
        .bp-vid__play { position: absolute; z-index: 1; left: 50%; top: 50%; width: 4rem; height: 4rem; margin: -2rem 0 0 -2rem; border-radius: 999px; display: grid; place-items: center; background: #ef5b3a; color: #fff; border: 3px solid rgba(255,255,255,.92); box-shadow: 0 10px 30px -6px rgba(0,0,0,.55); transition: transform .25s; }
        .bp-vid__play svg { width: 1.7rem; height: 1.7rem; fill: currentColor; margin-left: .15rem; }
        .bp-vid__btn:hover .bp-vid__play { transform: scale(1.08); }
        .bp-vid__frame iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .bp-vid figcaption { margin-top: .6rem; font-size: .9rem; font-weight: 700; color: #0b1b2b; line-height: 1.4; }
        .bp-vid figcaption span { display: block; font-weight: 500; font-size: .8rem; color: #64748b; }
        .bp-lb { position: fixed; inset: 0; z-index: 80; display: none; align-items: center; justify-content: center; background: rgba(6,12,20,.96); padding: 3.5rem 1rem 4.5rem; }
        .bp-lb.is-open { display: flex; }
        .bp-lb figure { margin: 0; max-width: min(72rem, 100%); max-height: 100%; display: flex; flex-direction: column; align-items: center; }
        .bp-lb img { max-width: 100%; max-height: calc(100vh - 9rem); border-radius: .75rem; object-fit: contain; }
        .bp-lb figcaption { margin-top: .75rem; color: #e2e8f0; font-size: .92rem; text-align: center; }
        .bp-lb button { position: absolute; width: 3rem; height: 3rem; border-radius: 999px; display: grid; place-items: center; background: rgba(255,255,255,.12); color: #fff; }
        .bp-lb button:hover { background: rgba(255,255,255,.24); }
        .bp-lb button svg { width: 1.4rem; height: 1.4rem; }
        .bp-lb [data-lb-close] { top: .75rem; right: .75rem; }
        .bp-lb [data-lb-prev] { left: .75rem; top: 50%; margin-top: -1.5rem; }
        .bp-lb [data-lb-next] { right: .75rem; top: 50%; margin-top: -1.5rem; }
        .bp-lb__n { position: absolute; bottom: 1.25rem; left: 0; right: 0; text-align: center; color: #94a3b8; font-size: .8rem; }
        @media (max-width: 639px) { .bp-lb [data-lb-prev], .bp-lb [data-lb-next] { top: auto; bottom: .75rem; margin-top: 0; } }
        .bp-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .bp-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .5rem .8rem; border-radius: 999px; border: 1px solid #e3e9f0; background: #fff; font-size: .86rem; font-weight: 600; color: #1d3047; }
        .bp-chip svg { width: 1rem; height: 1rem; color: #13669c; }
        .bp-map { aspect-ratio: 16 / 9; border-radius: 1rem; overflow: hidden; border: 1px solid #e3e9f0; }
        .bp-card { border-radius: 1.25rem; border: 1px solid #e3e9f0; background: #fff; padding: 1.25rem; }
        .bp-card h3 { font: 800 1rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; margin-bottom: .9rem; }
        .bp-contact a, .bp-contact span { display: flex; align-items: center; gap: .65rem; padding: .55rem 0; font-size: .92rem; color: #13466a; word-break: break-word; }
        .bp-contact a:hover { color: #d9462a; }
        .bp-contact svg { width: 1.05rem; height: 1.05rem; flex: none; color: #64748b; }
        .bp-hours { width: 100%; font-size: .88rem; }
        .bp-hours td { padding: .3rem 0; color: #334155; }
        .bp-hours td + td { text-align: right; }
        .bp-hours tr.is-today td { font-weight: 800; color: #0b1b2b; }
        .bp-open { display: inline-block; font: 800 .72rem/1 Inter, sans-serif; letter-spacing: .06em; text-transform: uppercase; padding: .3rem .55rem; border-radius: 999px; margin-left: .4rem; vertical-align: middle; }
        .bp-open.is-open { background: #d1fae5; color: #065f46; } .bp-open.is-closed { background: #ffe4e6; color: #9f1239; }
        .bp-guides a { display: block; padding: .55rem 0; font-size: .9rem; font-weight: 600; color: #13466a; border-top: 1px solid #f1f5f9; }
        .bp-guides a:first-of-type { border-top: 0; }
        .bp-guides a:hover { color: #d9462a; }
        .bp-preview { border-radius: 1rem; background: #fffbeb; border: 1px solid #fde68a; color: #78350f; padding: .9rem 1.1rem; font-size: .92rem; }
        .bp-preview a { font-weight: 700; text-decoration: underline; }
        @media (min-width: 1024px) { .bp-side { position: sticky; top: calc(var(--rg-header-h, 76px) + 1.5rem); } }
    </style>
@endpush

@section('jsonld')
{!! $jsonld !!}
@endsection

@section('content')
@include('partials.page-hero', [
    'slides' => $slides,
    'size' => 'md',
    'crumbs' => array_values(array_filter([['Home', url('/')], $b->province ? [$b->province, null] : null, [$b->name, null]])),
    'kicker' => $b->typeLabel() . ($b->priceLabel() ? ' · ' . (RgBusiness::PRICE_RANGES[$b->price_range][1] ?? '') : ''),
    'title' => $b->name,
    'lede' => $b->short_description,
    'chips' => [
        ['icon' => 'pin', 'text' => $where],
        ['icon' => 'clock', 'text' => $openNow === null ? '' : ($openNow ? 'Open now' : 'Closed now')],
        ['icon' => 'tag', 'text' => $b->products->count() ? $b->products->count() . ' ' . \Illuminate\Support\Str::plural('product', $b->products->count()) . ' and services' : ''],
    ],
    'actions' => $actions,
])
<span hidden data-bz="{{ $b->id }}" data-bz-s="business" data-bz-p="" data-bz-noimp data-bz-page></span>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-8">
    @if($preview)
        <div class="bp-preview mb-6">
            @if($b->status === 'hidden')
                This page is hidden by our team, so travelers cannot open it. Only you see this preview.
            @elseif(!$b->isPublished())
                Preview: this page goes live once the checklist is done. Only you see it for now.
            @else
                Preview: business pages are not open to travelers yet.
            @endif
            @if($isOwner) <a href="{{ route('dashboard.businesses.edit', $b) }}">Edit the business</a>@endif
        </div>
    @endif
    @include('partials.social-share', ['url' => $b->url(), 'title' => $b->name . ' | Tourist Guide Ph', 'align' => 'start'])
</div>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-8 mb-16 grid lg:grid-cols-3 gap-10">
    <div class="lg:col-span-2 space-y-12">
        @if($b->description)
            <section class="bp-sec">
                <p class="bp-kicker">About</p>
                <h2 class="pk-h2">About {{ $b->name }}</h2>
                <div class="bp-text">
                    @foreach(preg_split("~\n{2,}~", trim($b->description)) as $para)
                        <p>{!! nl2br(e($para)) !!}</p>
                    @endforeach
                </div>
            </section>
        @endif

        @if($b->products->isNotEmpty())
            <section class="bp-sec">
                <p class="bp-kicker">What they offer</p>
                <h2 class="pk-h2">Products and services</h2>
                <div class="bp-products">
                    @foreach($b->products as $p)
                        <div class="bp-product">
                            <div class="bp-product__img">@if($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="{{ $p->name }} at {{ $b->name }}" loading="lazy">@endif</div>
                            <div class="min-w-0">
                                <h3>{{ $p->name }}</h3>
                                @if($p->description)<p>{{ $p->description }}</p>@endif
                                @if($p->price !== null)<p class="bp-price">{{ $price($p->price) }} @if($p->price_note)<small>{{ $p->price_note }}</small>@endif</p>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($hasPrices)<p class="bp-note">Prices are set by the business and can change. Ask them for the latest before you go.</p>@endif
            </section>
        @endif

        @if($gallery->isNotEmpty())
            <section class="bp-sec" id="photos">
                <p class="bp-kicker">Photos</p>
                <h2 class="pk-h2">See the place</h2>
                <div class="bp-gallery" data-bp-gallery>
                    @foreach($gallery as $gi => $ph)
                        <a href="{{ $ph->url() }}" target="_blank" rel="noopener" data-lb="{{ $gi }}" data-caption="{{ $ph->caption }}" @class(['is-more' => $gi >= $galleryShown])><img src="{{ $ph->url() }}" alt="{{ $ph->caption ?: $b->name . ($b->town ? ' in ' . $b->town : '') }}" loading="lazy"></a>
                    @endforeach
                </div>
                @if($gallery->count() > $galleryShown)
                    <button type="button" class="bp-more" data-bp-more>Show all {{ $gallery->count() }} photos</button>
                @endif
            </section>
        @endif

        @if($b->videos->isNotEmpty())
            <section class="bp-sec" id="videos">
                <p class="bp-kicker">Videos</p>
                <h2 class="pk-h2">See it on video</h2>
                <div class="bp-videos {{ $b->videos->count() === 1 ? 'is-one' : '' }}">
                    @foreach($b->videos as $v)
                        @php $vt = $v->label($b->name); @endphp
                        <figure class="bp-vid {{ $v->vertical ? 'is-short' : '' }}">
                            <div class="bp-vid__frame">
                                <a href="{{ $v->watchUrl() }}" class="bp-vid__btn" data-lv-play data-src="{{ $v->embedUrl() }}" data-title="{{ $vt }}" target="_blank" rel="noopener nofollow" aria-label="Play video: {{ $vt }}">
                                    @if($v->thumbUrl())<img src="{{ $v->thumbUrl() }}" alt="" loading="lazy" decoding="async">@endif
                                    <span class="bp-vid__play" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.04-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14z"/></svg></span>
                                </a>
                            </div>
                            <figcaption>{{ $vt }}@if($v->channel)<span>By {{ $v->channel }} on YouTube</span>@endif</figcaption>
                        </figure>
                    @endforeach
                </div>
                <p class="bp-note">The videos play here. Nothing loads from YouTube until you press play.</p>
            </section>
        @endif

        @if($b->amenities)
            <section class="bp-sec">
                <p class="bp-kicker">Good to know</p>
                <h2 class="pk-h2">Amenities and services</h2>
                <div class="bp-chips">
                    @foreach((array) $b->amenities as $a)
                        @if(isset(RgBusiness::AMENITIES[$a]))
                            <span class="bp-chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>{{ RgBusiness::AMENITIES[$a] }}</span>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <section class="bp-sec">
            <p class="bp-kicker">Finding the place</p>
            <div class="flex items-center justify-between flex-wrap gap-3 mb-5">
                <h2 class="pk-h2 !mb-0">Location</h2>
                <a href="{{ $dirUrl }}" target="_blank" rel="noopener nofollow" data-bz-c="directions" class="text-sm font-semibold text-brand-700 hover:underline">Get directions</a>
            </div>
            @if($b->address || $b->barangay)
                <p class="text-slate-700 mb-4">{{ implode(', ', array_filter([$b->address, $b->barangay ? 'Barangay ' . preg_replace('~^(barangay|brgy\.?)\s+~i', '', $b->barangay) : null, $b->town, $b->province])) }}</p>
            @endif
            <div class="bp-map">
                <iframe class="w-full h-full" loading="lazy" title="Map of {{ $b->name }}" src="https://www.google.com/maps?q={{ urlencode($mapQ) }}&z={{ $b->lat ? 16 : 14 }}&output=embed"></iframe>
            </div>
            @unless($b->lat && $b->lng)<p class="bp-note">The map shows the town; ask the business for the exact spot.</p>@endunless
        </section>
    </div>

    <aside class="space-y-4">
        <div class="bp-side space-y-4">
            <div class="bp-card bp-contact">
                <h3>Contact {{ $b->name }}</h3>
                @if($tel)<a href="tel:{{ $tel }}" data-bz-c="call"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372a1.125 1.125 0 0 0-.872-1.097l-5.156-1.146a1.125 1.125 0 0 0-1.221.439L13.05 17.66a18.005 18.005 0 0 1-6.71-6.71l1.21-1.456a1.125 1.125 0 0 0 .438-1.22l-1.146-5.156A1.125 1.125 0 0 0 5.745 2.25H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>{{ $b->phone }}</a>@endif
                @if($msgr)<a href="{{ $msgr }}" target="_blank" rel="noopener nofollow" data-bz-c="facebook"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12z"/></svg>Message on Messenger</a>@endif
                @if($b->facebook)<a href="{{ $b->facebook }}" target="_blank" rel="noopener nofollow" data-bz-c="facebook"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z"/></svg>Facebook page</a>@endif
                @if($b->website)<a href="{{ $b->website }}" target="_blank" rel="noopener nofollow" data-bz-c="website"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg>{{ \Illuminate\Support\Str::limit(preg_replace('~^https?://(www\.)?~', '', rtrim($b->website, '/')), 40) }}</a>@endif
                @if($b->email)<a href="mailto:{{ $b->email }}" data-bz-c="email"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>{{ $b->email }}</a>@endif
                <a href="{{ $dirUrl }}" target="_blank" rel="noopener nofollow" data-bz-c="directions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>Directions on Google Maps</a>
            </div>

            @if($hours)
                <div class="bp-card">
                    <h3>Opening hours @if($openNow !== null)<span class="bp-open {{ $openNow ? 'is-open' : 'is-closed' }}">{{ $openNow ? 'Open now' : 'Closed now' }}</span>@endif</h3>
                    <table class="bp-hours">
                        @foreach(RgBusiness::DAYS as $d => $dl)
                            @php $h = $hours[$d] ?? null; @endphp
                            <tr class="{{ $d === $today ? 'is-today' : '' }}">
                                <td>{{ $dl }}</td>
                                <td>{{ !$h ? 'Not given' : (!empty($h['closed']) ? 'Closed' : trim($fmt($h['open'] ?? null) . (!empty($h['close']) ? ' to ' . $fmt($h['close']) : ''))) }}</td>
                            </tr>
                        @endforeach
                    </table>
                    <p class="bp-note">Philippine time. Holidays can change these hours.</p>
                </div>
            @endif

            @if($guides->isNotEmpty())
                <div class="bp-card bp-guides">
                    <h3>Recommended in these guides</h3>
                    @foreach($guides as $g)<a href="{{ url('/' . $g->slug) }}">{{ $g->h1 ?: $g->title }}</a>@endforeach
                </div>
            @endif

            <p class="text-xs text-slate-500 px-1">The details on this page are written and kept up to date by the business. Tourist Guide PH does not handle bookings or payments for it.@if(\App\Support\Phase::businessesOpen()) Own a business? <a href="{{ \App\Support\Phase::businessSignUpUrl() }}" class="font-semibold text-brand-700 underline">Add it for free</a>.@endif</p>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/rg-bz.js') }}" defer></script>
@if($gallery->isNotEmpty() || $b->videos->isNotEmpty())
<div class="bp-lb" data-bp-lb role="dialog" aria-modal="true" aria-label="Photos of {{ $b->name }}" hidden>
    <button type="button" data-lb-close aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <button type="button" data-lb-prev aria-label="Previous photo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
    <figure><img src="" alt=""><figcaption></figcaption></figure>
    <button type="button" data-lb-next aria-label="Next photo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    <p class="bp-lb__n"></p>
</div>
<script>
(function () {
    // the photo viewer: arrows, swipe, Esc; "Show all" opens the rest of the gallery
    var g = document.querySelector('[data-bp-gallery]'), lb = document.querySelector('[data-bp-lb]');
    var more = document.querySelector('[data-bp-more]');
    if (more) more.addEventListener('click', function () { g.classList.add('is-all'); more.remove(); });
    if (g && lb) {
        var items = Array.prototype.slice.call(g.querySelectorAll('[data-lb]')), at = 0, img = lb.querySelector('img'), cap = lb.querySelector('figcaption'), n = lb.querySelector('.bp-lb__n'), back = null;
        function show(i) {
            at = (i + items.length) % items.length;
            var a = items[at], im = a.querySelector('img');
            img.src = a.getAttribute('href'); img.alt = im ? im.alt : '';
            cap.textContent = a.getAttribute('data-caption') || '';
            n.textContent = (at + 1) + ' of ' + items.length;
        }
        function close() { lb.classList.remove('is-open'); lb.hidden = true; document.documentElement.style.overflow = ''; if (back) back.focus(); }
        g.addEventListener('click', function (e) {
            var a = e.target.closest('[data-lb]');
            if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
            e.preventDefault(); back = a;
            show(items.indexOf(a)); lb.hidden = false; lb.classList.add('is-open'); document.documentElement.style.overflow = 'hidden';
            lb.querySelector('[data-lb-close]').focus();
        });
        lb.addEventListener('click', function (e) {
            if (e.target.closest('[data-lb-prev]')) show(at - 1);
            else if (e.target.closest('[data-lb-next]')) show(at + 1);
            else if (e.target.closest('[data-lb-close]') || e.target === lb) close();
        });
        document.addEventListener('keydown', function (e) {
            if (lb.hidden) return;
            if (e.key === 'Escape') close(); else if (e.key === 'ArrowLeft') show(at - 1); else if (e.key === 'ArrowRight') show(at + 1);
        });
        var x0 = null;
        lb.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
        lb.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 50) show(at + (dx < 0 ? 1 : -1)); x0 = null; });
    }
    // videos: the youtube-nocookie player replaces the thumbnail on play (same as partials/location-video)
    if (window.__rgLv) return; window.__rgLv = 1;
    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-lv-play]') : null;
        if (!b || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) return;
        e.preventDefault();
        var f = document.createElement('iframe');
        f.src = b.getAttribute('data-src');
        f.title = b.getAttribute('data-title') || 'YouTube video';
        f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        f.setAttribute('allowfullscreen', '');
        f.referrerPolicy = 'strict-origin-when-cross-origin';
        b.parentNode.replaceChild(f, b);
        f.focus();
    });
})();
</script>
@endif
@endpush
