@extends('layouts.public')

{{-- Sindangan guide (/tourist-spots-in-sindangan), a hand-written page on the travel guide layout, like guides/tourist-spots-in-baguio.
     Facts: the sources listed at the end and tools/destination-research/data/zamboanga-del-norte-2.json. No prices (house rule).
     After an edit: set $changed here and the entry in database/data/page_meta.php (sitemap lastmod) to that day. --}}
@php
    $url = route('guide.sindangan');
    $changed = '2026-12-29';
    $h1 = 'Tourist Spots in Sindangan, Zamboanga del Norte';
    $desc = 'Six tourist spots in Sindangan: the Divine Mercy shrine in Siari, the Shinyo Maru marker, the river boardwalk and more, and how to get there.';
    $heroSrc = '/storage/rg-media/places/port-of-sindangan-sindangan.jpg';
    $faq = [
        ['question' => 'What are the tourist spots in Sindangan?', 'answer' => 'The Diocesan Shrine of the Divine Mercy in Siari, the Shinyo Maru Marker, St. Joseph the Worker Parish Church, the Sindangan River Esplanade, the Port of Sindangan and the Cultural and Sports Complex.'],
        ['question' => 'Is there an entrance fee at the Divine Mercy shrine in Siari?', 'answer' => 'A travel blog that visited in 2019 says entry is free. The motorcycle ride up from the highway arch is paid separately. Confirm with the shrine before you go.'],
        ['question' => 'How far is Sindangan from Dipolog?', 'answer' => 'About 86 km on the national highway, roughly 2 to 3 hours by bus or van.'],
        ['question' => 'Can you take a ferry to Sindangan?', 'answer' => 'Yes. Since June 2022 the Port of Sindangan has had RORO trips to Dumaguete and Cebu. Check the schedule with the shipping line, because trips change.'],
        ['question' => 'When is the Sindangan fiesta?', 'answer' => 'May 1, the feast of St. Joseph the Worker. Linggo ng Sindangan, the charter week, runs from December 17 to 22.'],
    ];
    $links = \App\Support\GuideExtras::live([
        'tourist-spots-in-zamboanga-del-norte' => 'Tourist spots in Zamboanga del Norte',
        'tourist-spots-in-dipolog-zamboanga-del-norte' => 'Tourist spots in Dipolog',
        'tourist-spots-in-dapitan-zamboanga-del-norte' => 'Tourist spots in Dapitan, where Rizal lived in exile',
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
        'image' => $sg->image($heroSrc, 'Aerial view of the Port of Sindangan on Sindangan Bay'),
    ];
@endphp

@section('title')Tourist Spots in Sindangan: 6 Places and How to Get There @endsection
@section('meta_description'){{ $desc }}@endsection
@section('canonical'){{ $url }}@endsection
@section('og_image'){{ url($heroSrc) }}@endsection
@section('rg_page_type', 'guide')
@section('jsonld')
{!! $sg->emit($article) !!}
{!! $sg->emit($sg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => 'Destinations', 'url' => route('destinations.index')], ['name' => 'Tourist Spots in Sindangan', 'url' => $url]])) !!}
{!! $sg->emit($sg->faqPage($faq)) !!}
@endsection

@section('content')
@include('partials.page-hero', [
    'slides' => [\App\Http\Controllers\TravelEssentialsController::slide($heroSrc, 'Aerial view of the Port of Sindangan on Sindangan Bay')],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Destinations', route('destinations.index')], ['Tourist Spots in Sindangan', null]],
    'kicker' => 'Sindangan, Zamboanga del Norte',
    'title' => $h1,
    'lede' => 'The main tourist spots in Sindangan are the hilltop Divine Mercy shrine in Siari, the Shinyo Maru Marker on the beach at R. Macias, the river boardwalk, the parish church, the port and the sports complex. The town is about 86 km from Dipolog, 2 to 3 hours by bus or van.',
    'chips' => [
        ['icon' => 'pin', 'text' => 'Sindangan, Zamboanga del Norte'],
        ['icon' => 'calendar', 'text' => 'Less rain from November to April'],
        ['icon' => 'clock', 'text' => 'One day'],
    ],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid">
        <article class="pk-main pk-guide te-guide" data-pk-main>
            <div class="te-summary" data-pk-notoc>
                <p class="te-summary__title">Quick facts</p>
                <ul>
                    <li><strong>Where:</strong> on Sindangan Bay, about 86 km from Dipolog on the national highway.</li>
                    <li><strong>How to get there:</strong> bus or van from Dipolog, about 2 to 3 hours, to the terminal in Barangay Goleo.</li>
                    <li><strong>Getting around:</strong> tricycles, trisikads and habal-habal.</li>
                    <li><strong>Entrance fees:</strong> the Divine Mercy shrine was free in a 2019 report. We found no published fees for the other places.</li>
                    <li><strong>Dress code:</strong> no shorts or sleeveless tops at the shrine.</li>
                </ul>
            </div>

            <section id="list" class="te-sec">
                <h2>What are the tourist spots in Sindangan?</h2>
                <p>These six places are the ones to choose from. The table shows what we know about entrance fees and the way to each one.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">Place</th><th scope="col">Known for</th><th scope="col">Entrance fee</th><th scope="col">How to get there</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Diocesan Shrine of the Divine Mercy</th><td>Hilltop chapel with sea views</td><td>Free in a 2019 report. The ride up is paid.</td><td>Get off at the arch on the highway in Siari, then habal-habal</td></tr>
                        <tr><th scope="row">Shinyo Maru Marker</th><td>A 1944 rescue of prisoners of war</td><td>No published fee found</td><td>On the beach in Barangay R. Macias, before town if you come from Dipolog</td></tr>
                        <tr><th scope="row">St. Joseph the Worker Parish Church</th><td>The town's parish, founded in 1936</td><td>A parish church, open for Mass</td><td>Tricycle in town</td></tr>
                        <tr><th scope="row">Sindangan River Esplanade</th><td>Sunset walks by the river</td><td>Public boardwalk</td><td>From Barangay Goleo, where the bus terminal is</td></tr>
                        <tr><th scope="row">Port of Sindangan</th><td>Sunsets and RORO ships</td><td>Ask at the gate</td><td>Tricycle to Barangay Calatunan</td></tr>
                        <tr><th scope="row">Cultural and Sports Complex</th><td>Olympic-size pool and musical fountain</td><td>Ask about the pool</td><td>Tricycle in town</td></tr>
                    </tbody>
                </table>
                <p class="te-note">Fees and opening hours change. Ask the municipal tourism office before a special trip.</p>
            </section>

            <section id="shrine" class="te-sec">
                <h2>How do you visit the Divine Mercy shrine in Siari?</h2>
                <p>Take a bus or van on the road between Dipolog and Sindangan and get off at the shrine's entrance arch. Habal-habal drivers wait there to take you up the hill. Wear long pants or a skirt and a top with sleeves.</p>
                <p>The white chapel has glass walls that face the sea, and a large Divine Mercy statue stands on the roof deck. The Healing Walk, done barefoot and in silence, passes more than 30 statues of saints. Go early in the morning or late in the afternoon, when the roof deck is cooler.</p>
            </section>

            <section id="shinyo-maru" class="te-sec">
                <h2>What happened at the Shinyo Maru Marker?</h2>
                <p>On September 7, 1944, an American submarine torpedoed the Japanese ship Shinyo Maru off Sindangan Point. About 750 prisoners of war were on board and 83 reached the shore. Residents led by Don Ramon Macias hid and fed the survivors until they were picked up.</p>
                <p>The marker stands under coconut trees facing the bay in Barangay R. Macias. It was dedicated in 2014, on the 70th anniversary.</p>
            </section>

            <section id="town" class="te-sec">
                <h2>What can you see in Sindangan town?</h2>
                <p>See the parish church, then walk the river boardwalk in the late afternoon for the sunset.</p>
                <h3>St. Joseph the Worker Parish Church</h3>
                <p>The parish dates to 1936, the year Sindangan became a municipality. Its feast on May 1 is the town fiesta.</p>
                <h3>Sindangan River Esplanade</h3>
                <p>A boardwalk along the river, also called the People's Boardwalk or the Sindangan Sunset Boulevard. The first phase runs from Barangay Goleo to southern Lawis.</p>
                <h3>Port of Sindangan</h3>
                <p>The port in Barangay Calatunan has RORO trips to Dumaguete and Cebu. It is also a local place to watch the sun set over the bay.</p>
                <h3>Cultural and Sports Complex</h3>
                <p>The complex has an Olympic-size pool with a diving board, a musical fountain, and basketball and tennis courts. Ask about public swimming hours before you bring a swimsuit.</p>
            </section>

            <section id="getting-there" class="te-sec">
                <h2>How do you get to Sindangan?</h2>
                <p>The simplest way is a bus or van from Dipolog, which has the nearest airport. You can also come by sea from Dumaguete or Cebu.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">From</th><th scope="col">Ride</th><th scope="col">Good to know</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Dipolog</th><td>Bus or van on the national highway</td><td>About 2 to 3 hours, to the terminal in Barangay Goleo</td></tr>
                        <tr><th scope="row">Dumaguete or Cebu</th><td>RORO ship to the Port of Sindangan</td><td>Check the schedule with the shipping line</td></tr>
                        <tr><th scope="row">Pagadian</th><td>Inland road by Mahayag, Dumingag and Siayan</td><td>A route for travelers with a car</td></tr>
                    </tbody>
                </table>
            </section>

            <section id="eat" class="te-sec">
                <h2>What should you eat in Sindangan?</h2>
                <p>Eat fish. Sindangan is known as the fishing capital of the province.</p>
                <ul>
                    <li><strong>Sutukil:</strong> fish cooked three ways, grilled, in soup and cured in vinegar, at the sutukil restaurants in town.</li>
                    <li><strong>Dried fish:</strong> from the public market, good to take home.</li>
                </ul>
            </section>

            <section id="when" class="te-sec">
                <h2>When is the best time to visit Sindangan?</h2>
                <p>November to April is easier for travel, because the rain is heaviest from May to October. These are the big dates in town:</p>
                <ul>
                    <li><strong>Third Sunday of January:</strong> the Santo Niño feast in Barangay Siari.</li>
                    <li><strong>May 1:</strong> the town fiesta of St. Joseph the Worker.</li>
                    <li><strong>December 17 to 22:</strong> Linggo ng Sindangan, with trade fairs, motocross and fireworks.</li>
                </ul>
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
                <h2>Where can you go after Sindangan?</h2>
                <p>Most travelers pair Sindangan with Dipolog and Dapitan, up the coast.</p>
                <ul>
                    @foreach($links as $l)
                        <li><a href="{{ url($l['slug']) }}">{{ $l['label'] }}</a></li>
                    @endforeach
                </ul>
                <p>
                    @accounts
                        <a href="{{ route('dashboard.trips.create', ['prov' => 'Zamboanga del Norte']) }}" class="rg-btn rg-btn--coral">Plan your Sindangan trip for free</a>
                    @else
                        <a href="{{ route('contact') }}" class="rg-btn rg-btn--coral">Ask us about this trip</a>
                    @endaccounts
                </p>
            </section>

            <section class="te-sources" data-pk-notoc>
                <p class="te-sources__title">Sources</p>
                <p class="te-sources__note">Checked in December 2026. Fees, hours and routes change, so confirm with the place before you go.</p>
                <ul>
                    <li><a href="https://benjielayug.com/?p=16820" target="_blank" rel="noopener nofollow">Benjie Layug: Diocesan Shrine of the Divine Mercy</a></li>
                    <li><a href="https://www.traveling-up.com/70th-shinyo-maru-commemoration-in-sindangan" target="_blank" rel="noopener nofollow">Traveling Up: the Shinyo Maru commemoration in Sindangan</a></li>
                    <li><a href="https://langyaw.com/2014/09/23/known-historic-sindangan-beach/" target="_blank" rel="noopener nofollow">Langyaw: the historic beach in Sindangan</a></li>
                    <li><a href="https://region9.dilg.gov.ph/sindangan/" target="_blank" rel="noopener nofollow">DILG Region 9: Sindangan</a></li>
                    <li><a href="https://en.wikipedia.org/wiki/Sindangan" target="_blank" rel="noopener nofollow">Wikipedia: Sindangan</a></li>
                </ul>
            </section>
        </article>
        @include('partials.page-aside', [
            'shareTitle' => $h1,
            'shareUrl' => $url,
            'plan' => ['title' => 'Plan your Sindangan trip', 'url' => route('dashboard.trips.create', ['prov' => 'Zamboanga del Norte']),
                'text' => 'Start a Zamboanga del Norte trip with the free planner and add the shrine, a food stop and a place to stay.'],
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
