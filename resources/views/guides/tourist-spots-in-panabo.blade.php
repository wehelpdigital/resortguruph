@extends('layouts.public')

{{-- Panabo guide (/tourist-spots-in-panabo), a hand-written page on the travel guide layout, like guides/tourist-spots-in-baguio.
     Facts: the sources listed at the end and tools/destination-research/data/davao-del-norte-1.json. No prices (house rule).
     No photo: the media library has none of Panabo, so the hero is the plain one.
     After an edit: set $changed here and the entry in database/data/page_meta.php (sitemap lastmod) to that day. --}}
@php
    $url = route('guide.panabo');
    $changed = '2026-12-29';
    $h1 = 'Tourist Spots in Panabo City, Davao del Norte';
    $desc = 'Five tourist spots in Panabo City: the mangrove boardwalk, Mabunao Eco-Park, Agriya, the museum and Freedom Park, and how to get there from Davao City.';
    $faq = [
        ['question' => 'What are the tourist spots in Panabo?', 'answer' => 'The Mangrove Forest Boardwalk in Barangay J.P. Laurel, Mabunao Eco-Park, the Agriya farm estate, Museo Panabo and Freedom Park.'],
        ['question' => 'Is there an entrance fee at the Panabo mangrove boardwalk?', 'answer' => 'We found no current fee published by the city. An older visitor report says entry was free. Ask the Panabo city tourism office before you go.'],
        ['question' => 'How far is Panabo from Davao City?', 'answer' => 'Panabo borders Davao City. Buses and vans bound for Tagum take about 45 minutes to an hour from downtown, depending on traffic.'],
        ['question' => 'Why is Panabo called the Banana Capital of the Philippines?', 'answer' => 'Banana growing and export are the base of its economy. TADECO, founded in 1950, runs a very large Cavendish banana plantation here.'],
        ['question' => 'Can you stay overnight at Mabunao Eco-Park?', 'answer' => 'No. The park is open to day visitors only. Most travelers stay in Davao City or Tagum.'],
    ];
    $links = \App\Support\GuideExtras::live([
        'tourist-spots-in-davao-del-norte' => 'Tourist spots in Davao del Norte',
        'tourist-spots-in-davao-city-davao-del-sur' => 'Tourist spots in Davao City, next to Panabo',
        'tourist-spots-in-island-garden-city-of-samal-davao-del-norte' => 'Samal Island: beaches and tourist spots',
    ]);
    $sg = app(\App\Services\SchemaGenerator::class);
    $article = [
        "\x40context" => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $h1,
        'description' => $desc,
        'url' => $url,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'inLanguage' => 'en-PH',
        'datePublished' => '2026-12-29',
        'dateModified' => $changed,
        'author' => $sg->publisher(),
        'publisher' => $sg->publisher(),
        'isPartOf' => $sg->websiteRef(),
    ];
@endphp

@section('title')Tourist Spots in Panabo: 5 Places and How to Get There @endsection
@section('meta_description'){{ $desc }}@endsection
@section('canonical'){{ $url }}@endsection
@section('og_image'){{ asset(\App\Support\SocialImage::DEFAULT) }}@endsection
@section('rg_page_type', 'guide')
@section('jsonld')
{!! $sg->emit($article) !!}
{!! $sg->emit($sg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => 'Destinations', 'url' => route('destinations.index')], ['name' => 'Tourist Spots in Panabo', 'url' => $url]])) !!}
{!! $sg->emit($sg->faqPage($faq)) !!}
@endsection

@section('content')
@include('partials.page-hero', [
    'slides' => [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Destinations', route('destinations.index')], ['Tourist Spots in Panabo', null]],
    'kicker' => 'Panabo City, Davao del Norte',
    'title' => $h1,
    'lede' => 'The main tourist spots in Panabo are the Mangrove Forest Boardwalk in Barangay J.P. Laurel, Mabunao Eco-Park, the Agriya farm estate, Museo Panabo and Freedom Park. The city is next to Davao City, about 45 minutes to an hour by bus or van, so one day is enough to see them.',
    'chips' => [
        ['icon' => 'pin', 'text' => 'Panabo City, Davao del Norte'],
        ['icon' => 'clock', 'text' => 'Half a day to one day'],
        ['icon' => 'sun', 'text' => 'Go early in the morning'],
    ],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid">
        <article class="pk-main pk-guide te-guide" data-pk-main>
            <div class="te-summary" data-pk-notoc>
                <p class="te-summary__title">Quick facts</p>
                <ul>
                    <li><strong>Where:</strong> on the Maharlika Highway between Davao City and Tagum.</li>
                    <li><strong>How to get there:</strong> any bus or van from Davao City bound for Tagum, about 45 minutes to an hour.</li>
                    <li><strong>Getting around:</strong> tricycles and jeepneys.</li>
                    <li><strong>Entrance fees:</strong> we found no current fees published for these places. Ask the city tourism office first.</li>
                    <li><strong>Festivals:</strong> Araw ng Panabo on March 31 and the Binulig Festival in October.</li>
                </ul>
            </div>

            <section id="list" class="te-sec">
                <h2>What are the tourist spots in Panabo?</h2>
                <p>These five places are the ones to choose from. The table shows what we know about entrance fees and the way to each one.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">Place</th><th scope="col">Known for</th><th scope="col">Entrance fee</th><th scope="col">How to get there</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Mangrove Forest Boardwalk</th><td>A 585-meter walk through mangroves</td><td>Free in an older visitor report. Confirm first.</td><td>Tricycle to Barangay J.P. Laurel</td></tr>
                        <tr><th scope="row">Mabunao Eco-Park</th><td>Trees, 282 steps and city views</td><td>No published fee found</td><td>Tricycle to Mabunao</td></tr>
                        <tr><th scope="row">Agriya</th><td>Farm estate with 67 banana varieties</td><td>No published fee found. Ask Agriya.</td><td>Ask Agriya for the way in from the highway</td></tr>
                        <tr><th scope="row">Museo Panabo</th><td>The history of the city</td><td>No published fee found</td><td>In the city center, across from Rizal Park</td></tr>
                        <tr><th scope="row">Freedom Park</th><td>A banana-themed fountain</td><td>Public park</td><td>In the city center</td></tr>
                    </tbody>
                </table>
                <p class="te-note">Fees and opening days change. Message the Panabo city tourism office before a special trip.</p>
            </section>

            <section id="nature" class="te-sec">
                <h2>Where can you see nature in Panabo?</h2>
                <p>Go to the mangrove boardwalk for the coast and to Mabunao Eco-Park for trees and a view. Both are cooler early in the morning or late in the afternoon.</p>
                <h3>Mangrove Forest Boardwalk</h3>
                <p>A 585-meter concrete boardwalk through a 94-hectare mangrove forest in Barangay J.P. Laurel. Seventeen of the 40 mangrove species found in the Philippines grow here. Bring insect repellent.</p>
                <h3>Mabunao Eco-Park</h3>
                <p>A 7.6-hectare park planted with pine, narra and mahogany. A stairway of 282 steps leads to views over the city. Wear good shoes and bring water. It is open to day visitors only.</p>
            </section>

            <section id="farm" class="te-sec">
                <h2>What can you do at Agriya?</h2>
                <p>Agriya is an 88-hectare farm tourism estate by Damosa Land, known for its collection of 67 banana varieties. Activities include fishing, boating, horseback riding and feeding farm animals. Check which ones are open before you go.</p>
            </section>

            <section id="city" class="te-sec">
                <h2>What is there to see in the city center?</h2>
                <p>Museo Panabo and Freedom Park are both in the center, so you can see them in one stop.</p>
                <h3>Museo Panabo</h3>
                <p>The city museum covers the history and culture of Panabo. It is across from Rizal Park.</p>
                <h3>Freedom Park</h3>
                <p>A public park with a banana-themed fountain by artist Kublai Millan and an open fitness area. Come in the late afternoon, when it is cooler.</p>
            </section>

            <section id="getting-there" class="te-sec">
                <h2>How do you get to Panabo?</h2>
                <p>From Davao City, take any bus or van bound for Tagum and get off at the Panabo city center. From Manila, fly to Davao City first.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">From</th><th scope="col">Ride</th><th scope="col">Travel time</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Davao City</th><td>Bus or van bound for Tagum</td><td>About 45 minutes to 1 hour</td></tr>
                        <tr><th scope="row">Tagum</th><td>Bus or jeepney toward Davao City</td><td>About 30 to 45 minutes</td></tr>
                    </tbody>
                </table>
            </section>

            <section id="itinerary" class="te-sec">
                <h2>What is a good one-day plan for Panabo?</h2>
                <p>Start on the coast, go inland, then finish in the city center.</p>
                <ul>
                    <li><strong>Early morning:</strong> the Mangrove Forest Boardwalk.</li>
                    <li><strong>Late morning:</strong> Mabunao Eco-Park, or Agriya if you travel with children.</li>
                    <li><strong>Late afternoon:</strong> Museo Panabo and Freedom Park, then the bus back.</li>
                </ul>
            </section>

            <section id="when" class="te-sec">
                <h2>When are the festivals in Panabo?</h2>
                <p>Araw ng Panabo, the cityhood anniversary, is on March 31. The <a href="{{ url('/fiestas/binulig-festival') }}">Binulig Festival</a>, the city's harvest celebration, is in October. The city tourism code sets it for the second week, but in 2026 it was held from October 26 to 30, so check the dates each year.</p>
            </section>

            <section id="faq" class="te-sec">
                <h2>Frequently asked questions</h2>
                <div class="te-faq">
                    @foreach($faq as $i => $f)
                        <details @if($i === 0) open @endif>
                            <summary>{{ $f['question'] }}</summary>
                            <p>{{ $f['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>

            <section id="next" class="te-sec">
                <h2>Where can you go after Panabo?</h2>
                <p>Panabo is an easy stop on a longer Davao trip.</p>
                <ul>
                    @foreach($links as $l)
                        <li><a href="{{ url($l['slug']) }}">{{ $l['label'] }}</a></li>
                    @endforeach
                </ul>
                <p>
                    @accounts
                        <a href="{{ route('dashboard.trips.create', ['prov' => 'Davao del Norte']) }}" class="rg-btn rg-btn--coral">Plan your Panabo trip for free</a>
                    @else
                        <a href="{{ route('contact') }}" class="rg-btn rg-btn--coral">Ask us about this trip</a>
                    @endaccounts
                </p>
            </section>

            <section class="te-sources" data-pk-notoc>
                <p class="te-sources__title">Sources</p>
                <p class="te-sources__note">Checked in December 2026. Fees, hours and routes change, so confirm with the place before you go.</p>
                <ul>
                    <li><a href="https://panabocity.gov.ph/mangrove-forest-boardwalk-experience/" target="_blank" rel="noopener nofollow">City Government of Panabo: Mangrove Forest Boardwalk</a></li>
                    <li><a href="https://panabocity.gov.ph/mabunao-eco-park" target="_blank" rel="noopener nofollow">City Government of Panabo: Mabunao Eco-Park</a></li>
                    <li><a href="https://renztvinfo.blogspot.com/2021/08/mangrove-forest-boardwalk-panabo-city.html" target="_blank" rel="noopener nofollow">Renz TV Info: Mangrove Forest Boardwalk visit</a></li>
                    <li><a href="https://mb.com.ph/2025/07/31/panabo-city-the-heart-of-mindanaos-agri-innovation" target="_blank" rel="noopener nofollow">Manila Bulletin: Panabo City and its farms</a></li>
                    <li><a href="https://www.sunstar.com.ph/davao/panabo-moves-binulig-festival-to-oct-26-30" target="_blank" rel="noopener nofollow">SunStar Davao: Binulig Festival dates in 2026</a></li>
                    <li><a href="https://en.wikipedia.org/wiki/Panabo" target="_blank" rel="noopener nofollow">Wikipedia: Panabo</a></li>
                </ul>
            </section>
        </article>
        @include('partials.page-aside', [
            'shareTitle' => $h1,
            'shareUrl' => $url,
            'plan' => ['title' => 'Plan your Panabo trip', 'url' => route('dashboard.trips.create', ['prov' => 'Davao del Norte']),
                'text' => 'Start a Davao del Norte trip with the free planner and add the boardwalk, a food stop and a place to stay.'],
        ])
    </div>
</div>
@endsection

@push('head')
@include('travel.parts.styles')
<style>
    .te-guide .te-sec > .te-table { margin-top: 1.25rem; }
    .te-guide .te-sec > .te-table + p:not(.te-note) { margin-top: 1rem; }
</style>
@endpush
