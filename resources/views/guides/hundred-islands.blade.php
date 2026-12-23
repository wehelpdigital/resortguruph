@extends('layouts.public')

{{-- Hundred Islands guide (/hundred-islands-alaminos-pangasinan), a hand-written page on the travel guide layout.
     Facts: the sources listed at the end and tools/destination-research/data/pangasinan-1.json. No prices (house rule).
     After an edit: set $changed here and the entry in database/data/page_meta.php (sitemap lastmod) to that day. --}}
@php
    $url = route('guide.hundred-islands');
    $changed = '2026-12-23';
    $h1 = 'Hundred Islands, Alaminos Pangasinan: How to Get There, Fees and Itinerary';
    $desc = 'Plan a Hundred Islands trip: the way from Manila, the fees at Lucap Wharf, which islands to see, a 1-day itinerary, the best months and where to stay.';
    $heroSrc = '/storage/rg-media/spots/alaminos-hundred-islands-hundred-islands-national-park.jpg';
    $cityPage = 'https://www.alaminoscity.gov.ph/I-Choose-Hundred-Islands/hundred-islands-national-park.html';
    $faq = [
        ['question' => 'How many islands are in the Hundred Islands?', 'answer' => 'There are 124 islands at low tide and 123 at high tide, spread over about 1,844 hectares of the Lingayen Gulf. Only a few are developed for visitors.'],
        ['question' => 'Can you visit the Hundred Islands in one day from Manila?', 'answer' => 'Yes, with a very early start. The trip takes about 5 to 6 hours each way by bus, so many visitors travel overnight or sleep in Alaminos before the boat trip.'],
        ['question' => 'Which of the Hundred Islands is best for kids?', 'answer' => 'Children\'s Island. It has calm, shallow water and picnic sheds. The cave on Cuenco Island is also gentle enough for children.'],
        ['question' => 'Do you pay for the boat per person?', 'answer' => 'No. You hire the whole boat, and the rate depends on its size and whether you go for a day or overnight. A group that fills the boat pays less each.'],
        ['question' => 'Is there food on the islands?', 'answer' => 'Facilities are basic, so bring your own food and drinking water. Quezon Island has the most facilities.'],
    ];
    $links = \App\Support\GuideExtras::live([
        'tourist-spots-in-alaminos-city-pangasinan' => 'Tourist spots in Alaminos City',
        'tourist-spots-in-pangasinan' => 'Tourist spots in Pangasinan',
        'resort-in-hundred-islands' => 'Resorts near the Hundred Islands',
        'resort-in-alaminos-pangasinan' => 'Resorts in Alaminos, Pangasinan',
        'beach-resorts-in-pangasinan' => 'Beach resorts in Pangasinan, by town',
        'restaurant-in-alaminos-pangasinan' => 'Where to eat in Alaminos, Pangasinan',
    ]);
    $links = array_merge(array_map(fn ($l) => ['url' => url($l['slug']), 'label' => $l['label']], $links),
        [['url' => url('/fiestas/hundred-islands-festival'), 'label' => 'Hundred Islands Festival in March']]);
    // a photo with its caption and credit from the media library
    $figure = function (string $src, string $alt, string $caption) {
        $m = \App\Support\GuideHtml::mediaMeta($src) ?: [];
        $credit = trim((string) ($m['credit'] ?? ''));
        $page = trim((string) ($m['source_url'] ?? ''));
        if ($credit !== '') $credit = preg_match('~^https?://~i', $page) ? '<a href="' . e($page) . '" target="_blank" rel="noopener nofollow">' . e($credit) . '</a>' : e($credit);
        return '<figure class="hi-fig">' . \App\Support\Img::tag($src, $alt, ['sizes' => 'content'])
            . '<figcaption>' . e($caption) . ($credit !== '' ? ' ' . $credit : '') . '</figcaption></figure>';
    };
    $sg = app(\App\Services\SchemaGenerator::class);
    $article = [
        "\x40context" => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $h1,
        'description' => $desc,
        'url' => $url,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'inLanguage' => 'en-PH',
        'datePublished' => '2026-12-23',
        'dateModified' => $changed,
        'author' => $sg->publisher(),
        'publisher' => $sg->publisher(),
        'isPartOf' => $sg->websiteRef(),
        'image' => $sg->image($heroSrc, 'Outrigger boat in the Hundred Islands, Alaminos, Pangasinan'),
    ];
@endphp

@section('title')Hundred Islands, Alaminos Pangasinan: Itinerary and Fees @endsection
@section('meta_description'){{ $desc }}@endsection
@section('canonical'){{ $url }}@endsection
@section('og_image'){{ url($heroSrc) }}@endsection
@section('rg_page_type', 'guide')
@section('jsonld')
{!! $sg->emit($article) !!}
{!! $sg->emit($sg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => 'Destinations', 'url' => route('destinations.index')], ['name' => 'Hundred Islands', 'url' => $url]])) !!}
{!! $sg->emit($sg->faqPage($faq)) !!}
@endsection

@section('content')
@include('partials.page-hero', [
    'slides' => [\App\Http\Controllers\TravelEssentialsController::slide($heroSrc, 'Outrigger boat in clear, shallow water in the Hundred Islands, Alaminos, Pangasinan')],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Destinations', route('destinations.index')], ['Hundred Islands', null]],
    'kicker' => 'Alaminos City, Pangasinan',
    'title' => $h1,
    'lede' => 'The Hundred Islands are 124 small limestone islands off Alaminos City, Pangasinan, about 5 to 6 hours from Manila by bus. Boats leave from Lucap Wharf, where you register, pay the park fees and hire a boat. One full day is enough for the main islands.',
    'chips' => [
        ['icon' => 'pin', 'text' => 'Lucap Wharf, Alaminos City'],
        ['icon' => 'calendar', 'text' => 'Best from November to May'],
        ['icon' => 'clock', 'text' => 'One full day'],
    ],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid">
        <article class="pk-main pk-guide te-guide" data-pk-main>
            <div class="te-summary" data-pk-notoc>
                <p class="te-summary__title">In short</p>
                <ul>
                    <li>Take a bus from Cubao or Pasay to Alaminos City, then a tricycle to Lucap Wharf.</li>
                    <li>You pay a registration fee per person and rent the boat as a group.</li>
                    <li>First-timers usually see Governor's, Quezon and Children's islands. Ask for Marcos, Cuenco or Pilgrimage before you leave the wharf.</li>
                    <li>Bring food, water and sun protection.</li>
                </ul>
            </div>

            <section id="getting-there" class="te-sec">
                <h2>How do you get to the Hundred Islands from Manila?</h2>
                <p>Take a bus to Alaminos City, about 5 to 6 hours from Cubao or Pasay, then a tricycle to Lucap Wharf, another 10 to 15 minutes. By car the trip is about 5 hours.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">From</th><th scope="col">How</th><th scope="col">Travel time</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Cubao or Pasay</th><td>Bus to Alaminos City. Five Star and Victory Liner serve the route.</td><td>About 5 to 6 hours</td></tr>
                        <tr><th scope="row">Manila by car</th><td>NLEX and SCTEX to the Luisita exit in Tarlac, then the road through Camiling, Mangatarem, Aguilar, Bugallon, Labrador and Sual.</td><td>About 5 hours</td></tr>
                        <tr><th scope="row">Dagupan</th><td>Bus or van to Alaminos City.</td><td>About 1.5 hours</td></tr>
                        <tr><th scope="row">Baguio</th><td>Bus or van to Alaminos City.</td><td>About 3 hours</td></tr>
                    </tbody>
                </table>
                <p class="te-note">Bus schedules change. Ask the bus company about the day's trips, and about the last bus back, before you travel.</p>
                {!! $figure('/storage/rg-media/places/lucap-wharf-alaminos-hundred-islands.jpg', 'Outrigger boats at Lucap Wharf in Alaminos, with the Hundred Islands on the horizon', 'Boats wait at Lucap Wharf in Alaminos, with the islands on the horizon.') !!}
            </section>

            <section id="fees" class="te-sec">
                <h2>What are the Hundred Islands entrance and boat fees?</h2>
                <p>There are two main payments, both made at Lucap Wharf: a registration fee for each person and the rent of the boat for the group. The city sets the rates and can change them, so we list what you pay for, not the amounts.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">Fee</th><th scope="col">Who pays</th><th scope="col">What it covers</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Registration</th><td>Each person</td><td>The environmental fee, the park entrance fee and insurance. Overnight visitors pay more than day visitors.</td></tr>
                        <tr><th scope="row">Boat rent</th><td>The group, per boat</td><td>A small, medium or large boat, for one day or two.</td></tr>
                        <tr><th scope="row">Activities</th><td>Only if you join</td><td>Zipline, kayak, snorkel gear and helmet diving are paid separately.</td></tr>
                        <tr><th scope="row">Tables and rooms</th><td>Only if you use them</td><td>Picnic tables, sheds and overnight rooms have their own rates.</td></tr>
                    </tbody>
                </table>
                <p>Senior citizens and persons with disability should bring their ID, because the city's guide lists a discount on the environmental and entrance fees. For the current amounts, see the <a href="{{ $cityPage }}" target="_blank" rel="noopener">Alaminos City page on the Hundred Islands</a> or ask at the tourism counter on the wharf.</p>
            </section>

            <section id="islands" class="te-sec">
                <h2>Which islands should you visit?</h2>
                <p>Start with Governor's Island for the view, Quezon Island for snorkeling and Children's Island for an easy swim. Boats follow set routes, so name any other island you want before you hire one.</p>
                {!! $figure('/storage/rg-media/places/governors-island-alaminos-hundred-islands.jpg', 'Green water and small islands seen from Governor\'s Island, Hundred Islands, Alaminos', 'The landing on Governor\'s Island, with more of the islands behind it.') !!}
                <h3>Governor's Island: the view</h3>
                <p>About 180 steps lead to the View Deck, the highest point in the park. A 546-meter zipline crosses from here to Virgin Island. Climb early, before the sun is strong.</p>
                <h3>Quezon Island: snorkeling and facilities</h3>
                <p>The most developed island, with picnic tables, an open pavilion and kayaks. You can snorkel over corals and a giant clam garden.</p>
                {!! $figure('/storage/rg-media/places/quezon-island-alaminos-city.jpg', 'Swimmers off the beach on Quezon Island, Hundred Islands, with a footbridge to the next islet', 'Swimmers off the beach on Quezon Island.') !!}
                <h3>Children's Island: calm water</h3>
                <p>The water is shallow and there are picnic sheds, which makes it a good lunch stop with young kids.</p>
                <h3>Marcos Island and Cuenco Island: caves</h3>
                <p>On Marcos Island, swimmers jump from the mouth of Imelda Cave into the water below. Wear a life vest, and jump only if you can swim. The cave on Cuenco Island is roomy and easier for children.</p>
                <h3>Pilgrimage Island: the statue of Christ</h3>
                <p>A climb of 263 steps, lined with life-size Stations of the Cross, leads to a statue of Christ the Savior almost 17 meters tall. It is crowded in Holy Week.</p>
                {!! $figure('/storage/rg-media/places/pilgrimage-island-alaminos-city.jpg', 'Statue of Christ the Savior above the trees on Pilgrimage Island, Hundred Islands, Alaminos', 'Christ the Savior on Pilgrimage Island.') !!}
            </section>

            <section id="itinerary" class="te-sec">
                <h2>What is a good 1-day Hundred Islands itinerary?</h2>
                <p>Be at Lucap Wharf early in the morning, do the climb first and swim after. The times are a guide. The boatman may change the order for the tide, the weather or the crowd.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">Time</th><th scope="col">Stop</th><th scope="col">What to do</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">6:30 am</th><td>Lucap Wharf</td><td>Register, pay, agree on the islands and the pickup times with the boatman.</td></tr>
                        <tr><th scope="row">7:30 am</th><td>Governor's Island</td><td>Climb to the View Deck. Take the zipline if you like.</td></tr>
                        <tr><th scope="row">9:30 am</th><td>Marcos or Cuenco Island</td><td>See a cave: Marcos for the jump, Cuenco with children.</td></tr>
                        <tr><th scope="row">11:00 am</th><td>Children's Island</td><td>Swim in the shallows and eat the lunch you brought.</td></tr>
                        <tr><th scope="row">1:00 pm</th><td>Quezon Island</td><td>Snorkel or kayak.</td></tr>
                        <tr><th scope="row">3:30 pm</th><td>Back to Lucap Wharf</td><td>Rinse off, then buy Alaminos longganisa in the city before the trip home.</td></tr>
                    </tbody>
                </table>
                <p>With a second day, add Pilgrimage Island, the 448-meter boardwalk at Bued Mangrove Park and St. Joseph Cathedral in the city.</p>
            </section>

            <section id="when" class="te-sec">
                <h2>When is the best time to visit the Hundred Islands?</h2>
                <p>November to May, when it is dry and the sea is calmer. From June to October, the monsoon and typhoons can stop the boats. Holy Week and summer weekends are very crowded, so choose a weekday if you can.</p>
                <p>March is also festival month in the city. See our page on the <a href="{{ url('/fiestas/hundred-islands-festival') }}">Hundred Islands Festival in Alaminos</a>.</p>
            </section>

            <section id="stay" class="te-sec">
                <h2>Where should you stay near the Hundred Islands?</h2>
                <p>Stay in Barangay Lucap to be on a boat early. The city proper has more inns and the bus terminals, and is 10 to 15 minutes from the wharf by tricycle.</p>
                <ul>
                    <li><strong>Lucap:</strong> closest to the boats.</li>
                    <li><strong>Bued:</strong> hotels facing the islands, among them Island Tropic Hotel and Islands Nest Hotel.</li>
                    <li><strong>Telbang, on Bolo Beach:</strong> quieter, with beach resorts such as Doña Josefa Beachfront Resort.</li>
                </ul>
                <p>Book ahead for Holy Week and summer weekends, and ask the hotel for its current rates.</p>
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
                <h2>Plan the rest of your Pangasinan trip</h2>
                <p>Choose a place to stay, then add the beaches, churches and food of the province.</p>
                <ul>
                    @foreach($links as $l)
                        <li><a href="{{ $l['url'] }}">{{ $l['label'] }}</a></li>
                    @endforeach
                </ul>
                <p>
                    @accounts
                        <a href="{{ route('dashboard.trips.create', ['prov' => 'Pangasinan']) }}" class="rg-btn rg-btn--coral">Plan your Pangasinan trip for free</a>
                    @else
                        <a href="{{ route('contact') }}" class="rg-btn rg-btn--coral">Ask us about this trip</a>
                    @endaccounts
                </p>
            </section>

            <section class="te-sources" data-pk-notoc>
                <p class="te-sources__title">Sources</p>
                <p class="te-sources__note">Checked in December 2026. Fees, routes and schedules change, so confirm with the city tourism office before you go.</p>
                <ul>
                    <li><a href="{{ $cityPage }}" target="_blank" rel="noopener nofollow">City Government of Alaminos: Hundred Islands National Park</a></li>
                    <li><a href="https://alaminoscity.gov.ph/discover-alaminos/getting-here.html" target="_blank" rel="noopener nofollow">City Government of Alaminos: Getting here</a></li>
                    <li><a href="https://www.pna.gov.ph/articles/1221557" target="_blank" rel="noopener nofollow">Philippine News Agency: Hundred Islands National Park</a></li>
                    <li><a href="https://en.wikipedia.org/wiki/Hundred_Islands_National_Park" target="_blank" rel="noopener nofollow">Wikipedia: Hundred Islands National Park</a></li>
                </ul>
            </section>
        </article>
        @include('partials.page-aside', [
            'shareTitle' => $h1,
            'shareUrl' => $url,
            'plan' => ['title' => 'Plan your Hundred Islands trip', 'url' => route('dashboard.trips.create', ['prov' => 'Pangasinan']),
                'text' => 'Start a Pangasinan trip with the free planner and add the islands, food stops and a place to stay.'],
        ])
    </div>
</div>
@endsection

@push('head')
@include('travel.parts.styles')
<style>
    .te-guide .te-sec > .te-table { margin-top: 1.25rem; }
    .te-guide .te-sec > .te-table + p:not(.te-note) { margin-top: 1rem; }
    .hi-fig { margin: 1.5rem 0; }
    .hi-fig img { display: block; width: 100%; height: auto; border-radius: 1.1rem; }
    .hi-fig figcaption { margin-top: .5rem; font-size: .85rem; line-height: 1.5; color: #64748b; }
</style>
@endpush
