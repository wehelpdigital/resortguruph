@extends('layouts.public')

{{-- Baguio guide (/tourist-spots-in-baguio), a hand-written page on the travel guide layout, like guides/hundred-islands.
     It answers "tourist spots in baguio city"; /tourist-spots-in-baguio-city-benguet is the longer town guide.
     Facts: the sources listed at the end and tools/destination-research/data/benguet-1.json. No prices (house rule).
     After an edit: set $changed here and the entry in database/data/page_meta.php (sitemap lastmod) to that day. --}}
@php
    $url = route('guide.baguio');
    $changed = '2026-12-29';
    $h1 = 'Tourist Spots in Baguio City, Philippines: Top Places to Visit and Things to Do';
    $desc = 'Top tourist spots in Baguio City with hours, which ones are free and how to reach them, plus a 2-day itinerary, where to eat and bus tips from Manila.';
    $heroSrc = '/storage/rg-media/places/burnham-park-baguio-city.jpg';
    $faq = [
        ['question' => 'What is the most famous tourist spot in Baguio City?', 'answer' => 'Burnham Park, the city park with a boating lake in the center of town. Mines View Park, Session Road and Baguio Cathedral are the other places most first-time visitors see.'],
        ['question' => 'Which Baguio tourist spots are free?', 'answer' => 'Burnham Park, Session Road, Baguio Cathedral, the public market, Wright Park and The Mansion have free entry. Boats, bikes and horse rides are paid separately.'],
        ['question' => 'How many days do you need in Baguio?', 'answer' => 'Two days cover the main spots at an easy pace. One day is enough for Burnham Park, the cathedral, Mines View Park and The Mansion if you start early.'],
        ['question' => 'Can you go around Baguio without a car?', 'answer' => 'Yes. The center is walkable, taxis are easy to find and jeepneys run from downtown to the outer spots. On weekends this is often faster than driving.'],
        ['question' => 'What day is The Mansion in Baguio closed?', 'answer' => 'The museum in The Mansion is closed on Mondays. Entry is free on the other days. You can reserve a tour on its website.'],
    ];
    $links = \App\Support\GuideExtras::live([
        'tourist-spots-in-baguio-city-benguet' => 'Baguio City guide: history, festivals and local food',
        'tourist-spots-in-la-trinidad-benguet' => 'La Trinidad, the strawberry town next door',
        'tourist-spots-in-tuba-benguet' => 'Tuba, Benguet, on the way up to Baguio',
        'tourist-spots-in-itogon-benguet' => 'Itogon, for ridge hikes near Baguio',
        'tourist-spots-in-benguet' => 'Tourist spots in Benguet',
    ]);
    $eat = \App\Support\GuideExtras::live([
        'restaurant-in-baguio' => 'Restaurants in Baguio',
        'filipino-restaurant-in-baguio' => 'Filipino restaurants in Baguio',
        'restaurant-in-baguio-with-view' => 'Baguio restaurants with a view',
        'where-to-eat-breakfast-in-baguio' => 'Where to eat breakfast in Baguio',
    ]);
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
        'image' => $sg->image($heroSrc, 'Boats on Burnham Lake in Burnham Park, Baguio City'),
    ];
@endphp

@section('title')Tourist Spots in Baguio City, Philippines: Top 12 Places @endsection
@section('meta_description'){{ $desc }}@endsection
@section('canonical'){{ $url }}@endsection
@section('og_image'){{ url($heroSrc) }}@endsection
@section('rg_page_type', 'guide')
@section('jsonld')
{!! $sg->emit($article) !!}
{!! $sg->emit($sg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => 'Destinations', 'url' => route('destinations.index')], ['name' => 'Tourist Spots in Baguio City', 'url' => $url]])) !!}
{!! $sg->emit($sg->faqPage($faq)) !!}
@endsection

@section('content')
@include('partials.page-hero', [
    'slides' => [\App\Http\Controllers\TravelEssentialsController::slide($heroSrc, 'Swan boats and rowboats on Burnham Lake in Burnham Park, Baguio City')],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Destinations', route('destinations.index')], ['Tourist Spots in Baguio City', null]],
    'kicker' => 'Baguio City, Benguet',
    'title' => $h1,
    'lede' => 'The top tourist spots in Baguio City are Burnham Park, Session Road, Baguio Cathedral, Mines View Park, The Mansion, Wright Park, the Botanical Garden and Camp John Hay. Many are free. Two days are enough to see them at an easy pace, on foot downtown and by taxi or jeepney to the rest.',
    'chips' => [
        ['icon' => 'pin', 'text' => 'Baguio City, Benguet'],
        ['icon' => 'calendar', 'text' => 'Dry from November to April'],
        ['icon' => 'clock', 'text' => 'One to two days'],
    ],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid">
        <article class="pk-main pk-guide te-guide" data-pk-main>
            <div class="te-summary" data-pk-notoc>
                <p class="te-summary__title">In short</p>
                <ul>
                    <li>Start downtown: Burnham Park, the cathedral, Session Road and the market are close enough to walk.</li>
                    <li>Mines View Park, The Mansion, Wright Park and the Botanical Garden are on the same side of town. See them in one trip.</li>
                    <li>The Mansion is closed on Mondays.</li>
                    <li>The bus from Manila takes about 4 to 6 hours.</li>
                </ul>
            </div>

            <section id="list" class="te-sec">
                <h2>What are the top tourist spots in Baguio City?</h2>
                <p>These twelve places are the ones to choose from on a first trip. The table shows the usual hours, whether you pay to enter and how to get there. Fees change, so we say what is free and what is paid, not the amounts.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">Place</th><th scope="col">Usual hours</th><th scope="col">Entrance</th><th scope="col">How to get there</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Burnham Park</th><td>Open all day</td><td>Free. Boats and bikes are paid.</td><td>Walk from Session Road</td></tr>
                        <tr><th scope="row">Session Road</th><td>Any time</td><td>Free</td><td>The main street downtown</td></tr>
                        <tr><th scope="row">Baguio Cathedral</th><td>Daily, quiet during Mass</td><td>Free</td><td>104 steps up from Session Road, or the escalator in Porta Vaga Mall</td></tr>
                        <tr><th scope="row">Baguio City Public Market</th><td>Best in the morning</td><td>Free</td><td>Walk down Session Road to Magsaysay Avenue</td></tr>
                        <tr><th scope="row">Mines View Park</th><td>About 6 am to 8 pm</td><td>Small fee in most guides</td><td>Mines View jeepney or taxi, about 4 km from downtown</td></tr>
                        <tr><th scope="row">The Mansion</th><td>Tuesday to Sunday, 8 or 9 am to 5 pm</td><td>Free</td><td>Mines View jeepney or taxi</td></tr>
                        <tr><th scope="row">Wright Park</th><td>Daytime</td><td>Free. Horse rides are paid.</td><td>Across the road from The Mansion</td></tr>
                        <tr><th scope="row">Botanical Garden</th><td>About 6 am to 6 pm</td><td>Paid in most guides</td><td>On Leonard Wood Road, a short walk from The Mansion</td></tr>
                        <tr><th scope="row">Camp John Hay</th><td>Daytime</td><td>Ask at the Historical Core</td><td>Taxi</td></tr>
                        <tr><th scope="row">Diplomat Hotel ruins</th><td>Daily until about 5 pm</td><td>Free or a small fee, guides differ</td><td>Taxi, or a Dominican Hill jeepney</td></tr>
                        <tr><th scope="row">Mirador Park</th><td>6 am to 6 pm</td><td>Paid</td><td>Taxi</td></tr>
                        <tr><th scope="row">Tam-awan Village</th><td>Daytime, check its page</td><td>Paid</td><td>Taxi up Long Long Benguet Road</td></tr>
                    </tbody>
                </table>
                <p class="te-note">Hours are from guides and the places' own pages, which do not always agree. Go before 5 pm to be safe.</p>
            </section>

            <section id="downtown" class="te-sec">
                <h2>What can you see in downtown Baguio?</h2>
                <p>Burnham Park, Baguio Cathedral, Session Road and the public market are all close together. You can see the four in half a day on foot.</p>
                <h3>Burnham Park</h3>
                <p>A 32-hectare park named after Daniel Burnham, the architect who planned the city. Rent a boat on the lake, see the Rose Garden, or let the kids ride a bike. Early morning is the quiet time, with taho vendors around the lake.</p>
                <h3>Baguio Cathedral</h3>
                <p>The cathedral with twin towers stands on a hill above Session Road. It was consecrated in 1936 and sheltered refugees when the city was bombed in 1945.</p>
                {!! $figure('/storage/rg-media/places/baguio-cathedral-our-lady-of-the-atonement-baguio-city.jpg', 'Baguio Cathedral with its two pointed towers and rose windows', 'Baguio Cathedral, above Session Road.') !!}
                <h3>Session Road and the public market</h3>
                <p>Session Road is 1.7 kilometers of cafes, bakeries, restaurants and shops. At the lower end is the public market, the place for strawberries, vegetables, peanut brittle, coffee and walis tambo.</p>
            </section>

            <section id="mines-view" class="te-sec">
                <h2>What is near Mines View Park?</h2>
                <p>The Mansion, Wright Park, the Botanical Garden and the Good Shepherd Convent are all on the Mines View side of the city. Start at Mines View Park early, before the tour vans, then work your way back to town.</p>
                {!! $figure('/storage/rg-media/places/mines-view-park-baguio-city.jpg', 'Visitors on the stone viewing deck at Mines View Park, with mountains behind', 'The viewing deck at Mines View Park.') !!}
                <h3>Mines View Park</h3>
                <p>A viewing deck over the mountains of Itogon and the old gold and copper mines. Stalls at the entrance sell souvenirs, and you can rent traditional Cordillera clothes for a photo. The Good Shepherd Convent, known for ube jam, is a walk away on Gibraltar Road.</p>
                <h3>The Mansion and Wright Park</h3>
                <p>The Mansion was built in 1908 as a summer residence and is now a presidential museum. Across the road, a long pool lined with trees leads into Wright Park, where you can ride a horse.</p>
                {!! $figure('/storage/rg-media/places/wright-park-and-the-mansion-baguio-city.jpg', 'The long pool at Wright Park with The Mansion and its gate reflected in the water', 'The pool at Wright Park, with The Mansion behind the gate.') !!}
                <h3>Botanical Garden</h3>
                <p>A shaded garden with Igorot-inspired huts and a tunnel dug by Japanese troops in World War II.</p>
            </section>

            <section id="heritage" class="te-sec">
                <h2>Where can you go for history, art and quiet?</h2>
                <p>Go to Camp John Hay for pine trees, Dominican Hill for the Diplomat Hotel ruins, Mirador for the view and Tam-awan Village for art. Take a taxi, because they are in different parts of the city.</p>
                <h3>Camp John Hay</h3>
                <p>A former American rest camp from 1903, now a pine forest with hotels and walking paths. The Historical Core has the Bell House, an amphitheater and the joking Cemetery of Negativism.</p>
                <h3>Diplomat Hotel ruins</h3>
                <p>The empty shell of a Dominican house that opened in 1915 and later became a hotel. People were killed here in the war, so visit it as a memorial and not only for the ghost stories.</p>
                {!! $figure('/storage/rg-media/places/diplomat-hotel-ruins-dominican-hill-baguio-city.jpg', 'The weathered white walls and arched windows of the Diplomat Hotel ruins, Baguio', 'The Diplomat Hotel ruins on Dominican Hill.') !!}
                <h3>Mirador Heritage and Eco-Spirituality Park</h3>
                <p>A terraced park with bamboo, Ifugao huts and a red gate that frames the view to the west. The Lourdes Grotto stairway is beside it.</p>
                {!! $figure('/storage/rg-media/places/mirador-heritage-and-eco-spirituality-park-baguio-city.jpg', 'Red torii-style gate with a hanging bell among pine trees at Mirador Park, Baguio', 'The Peace Memorial gate at Mirador.') !!}
                <h3>Tam-awan Village</h3>
                <p>An artists' village with rebuilt Ifugao and Kalinga houses on a hillside. Check its page for workshops before you go.</p>
            </section>

            <section id="itinerary" class="te-sec">
                <h2>What is a good Baguio itinerary for 1 or 2 days?</h2>
                <p>Spend day 1 downtown and on the western hills, and day 2 on the Mines View side. With one day only, do the morning of each: Mines View Park and The Mansion first, then Burnham Park and the cathedral.</p>
                <h3>Day 1: downtown and the western hills</h3>
                <table class="te-table">
                    <thead><tr><th scope="col">Time</th><th scope="col">Stop</th><th scope="col">What to do</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">7:00 am</th><td>Burnham Park</td><td>Try strawberry taho and rent a boat.</td></tr>
                        <tr><th scope="row">9:30 am</th><td>Public market</td><td>Look around now, buy strawberries on your last day.</td></tr>
                        <tr><th scope="row">11:00 am</th><td>Baguio Cathedral and Session Road</td><td>Visit the church, then have lunch.</td></tr>
                        <tr><th scope="row">2:00 pm</th><td>Diplomat Hotel ruins and Mirador</td><td>Take a taxi up. Finish at Mirador for the view.</td></tr>
                        <tr><th scope="row">6:00 pm</th><td>Session Road</td><td>Dinner and a walk.</td></tr>
                    </tbody>
                </table>
                <h3>Day 2: Mines View and Camp John Hay</h3>
                <table class="te-table">
                    <thead><tr><th scope="col">Time</th><th scope="col">Stop</th><th scope="col">What to do</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">7:00 am</th><td>Mines View Park</td><td>See the mountains, then buy ube jam at Good Shepherd.</td></tr>
                        <tr><th scope="row">9:30 am</th><td>The Mansion and Wright Park</td><td>Tour the museum. On a Monday, see it from the gate.</td></tr>
                        <tr><th scope="row">11:00 am</th><td>Botanical Garden</td><td>A short walk under the trees before lunch.</td></tr>
                        <tr><th scope="row">2:00 pm</th><td>Camp John Hay</td><td>Walk the Historical Core and the pine paths.</td></tr>
                        <tr><th scope="row">4:30 pm</th><td>Downtown</td><td>Buy pasalubong and head for the bus.</td></tr>
                    </tbody>
                </table>
                <p>The times are a guide. If you like art, swap Camp John Hay for Tam-awan Village or the BenCab Museum in Tuba, just outside the city.</p>
            </section>

            <section id="eat" class="te-sec">
                <h2>Where should you eat in Baguio?</h2>
                <p>Session Road is the easiest place to find a meal between stops. For a full list, see our guides to <a href="{{ url('/restaurant-in-baguio') }}">restaurants in Baguio</a> and <a href="{{ url('/filipino-restaurant-in-baguio') }}">Filipino restaurants in Baguio</a>.</p>
                <ul>
                    <li><strong>Strawberry taho:</strong> from vendors in Burnham Park, mostly in the morning.</li>
                    <li><strong>Ube and strawberry jam:</strong> from the Good Shepherd Convent near Mines View Park.</li>
                    <li><strong>Strawberries and peanut brittle:</strong> from the public market.</li>
                </ul>
            </section>

            <section id="getting-there" class="te-sec">
                <h2>How do you get to Baguio from Manila?</h2>
                <p>Take a bus. The trip is about 4 to 6 hours, and buses run day and night. Baguio has an airport, but it has had no commercial flights since July 2024.</p>
                <table class="te-table">
                    <thead><tr><th scope="col">How</th><th scope="col">Route</th><th scope="col">Travel time</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Bus</th><td>Victory Liner, Genesis (with its JoyBus line) and Solid North run from Metro Manila.</td><td>About 4 to 6 hours</td></tr>
                        <tr><th scope="row">Car</th><td>NLEX, SCTEX and TPLEX, then Marcos Highway, Naguilian Road or Kennon Road.</td><td>About 4 to 6 hours</td></tr>
                    </tbody>
                </table>
                <h3>Travel tips from Manila</h3>
                <ul>
                    <li>Book the bus ahead for weekends, long holidays, Holy Week and the Panagbenga festival in February.</li>
                    <li>An overnight bus gets you there for sunrise. Ask your hotel if you can leave your bags before check-in.</li>
                    <li>In the rainy season, ask about landslides before you take Kennon Road.</li>
                    <li>If you drive, leave the car at the hotel on weekends. Walking and taxis are faster downtown.</li>
                    <li>Bring a jacket. January nights average about 13 degrees Celsius.</li>
                </ul>
            </section>

            <section id="when" class="te-sec">
                <h2>When is the best time to visit Baguio?</h2>
                <p>November to April is the dry season, and December to February has the coldest nights. February is the month of the <a href="{{ url('/fiestas/panagbenga') }}">Panagbenga flower festival</a>, with flower floats, street dancing and full hotels. June to October is rainy, with the most rain in August.</p>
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
                <h2>Plan the rest of your Baguio trip</h2>
                <p>Choose where to eat, then add the towns around the city if you have another day.</p>
                <ul>
                    @foreach(array_merge($eat, $links) as $l)
                        <li><a href="{{ url($l['slug']) }}">{{ $l['label'] }}</a></li>
                    @endforeach
                </ul>
                <p>
                    @accounts
                        <a href="{{ route('dashboard.trips.create', ['prov' => 'Benguet']) }}" class="rg-btn rg-btn--coral">Plan your Baguio trip for free</a>
                    @else
                        <a href="{{ route('contact') }}" class="rg-btn rg-btn--coral">Ask us about this trip</a>
                    @endaccounts
                </p>
            </section>

            <section class="te-sources" data-pk-notoc>
                <p class="te-sources__title">Sources</p>
                <p class="te-sources__note">Checked in December 2026. Fees, hours and routes change, so confirm with the place before you go.</p>
                <ul>
                    <li><a href="https://baguiomansionhouse.gov.ph/" target="_blank" rel="noopener nofollow">The Baguio Mansion House: official site</a></li>
                    <li><a href="https://www.thepoortraveler.net/baguio-tourist-spots-things-to-do/" target="_blank" rel="noopener nofollow">The Poor Traveler: Baguio tourist spots</a></li>
                    <li><a href="https://benjielayug.com/2024/02/mirador-heritage-and-eco-spirituality-park-baguio-city-benguet.html" target="_blank" rel="noopener nofollow">Benjie Layug: Mirador Heritage and Eco-Spirituality Park</a></li>
                    <li><a href="https://en.wikipedia.org/wiki/Baguio" target="_blank" rel="noopener nofollow">Wikipedia: Baguio</a></li>
                    <li><a href="https://en.wikipedia.org/wiki/Burnham_Park_(Baguio)" target="_blank" rel="noopener nofollow">Wikipedia: Burnham Park</a></li>
                </ul>
            </section>
        </article>
        @include('partials.page-aside', [
            'shareTitle' => $h1,
            'shareUrl' => $url,
            'plan' => ['title' => 'Plan your Baguio trip', 'url' => route('dashboard.trips.create', ['prov' => 'Benguet']),
                'text' => 'Start a Benguet trip with the free planner and add the parks, a food stop and a place to stay.'],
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
