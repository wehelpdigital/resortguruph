{{-- One historical marker (/philippine-historical-markers/{province}/{slug}), App\Http\Controllers\HistoricalMarkersController.
     Always: the inscription as cast (tabs when the plaque has several languages), date, address, photo
     with its credit, the markers nearby on a small map. With a write-up (database/data/markers/written,
     tools/markers/apply.php): English translation, the story, where to find it, sources; indexed.
     Without one the page is `noindex, follow`. --}}
@extends('layouts.public')

@php
    use App\Services\HistoricalMarkers as HM;
    use App\Services\HistoryTrails;
    use App\Support\GuideHtml;
    use App\Support\GuideLinks;
    use App\Support\Img;

    $abroad = $m['province'] === HM::ABROAD;
    $title = HM::title($m, $w);
    $place = HM::place($m);
    // "Felipe Salvador Historical Marker"; a longer or two-part title stands alone (the kicker says what it is)
    $h1 = preg_match('~\bmarker\b~i', $title) || str_contains($title, ',') || mb_strlen($title) > 42 ? $title : $title . ' Historical Marker';
    // another marker's page has the same title (two plaques at one site): its year tells them apart
    $twin = HM::twinTag($m, $title);
    if ($twin !== '') $h1 .= str_ends_with($h1, ')') ? ', ' . $twin : ' (' . $twin . ')';
    $provName = $abroad ? 'Abroad' : (string) $prov['name'];
    $provUrl = url(HM::url($m['province']));
    $hubUrl = url(HM::url());
    $date = HM::dateLabel($m['date']);
    $year = HM::year($m['date']);
    $ins = array_values(array_filter($m['inscriptions'] ?? [], fn ($i) => trim((string) ($i['text'] ?? '')) !== ''));
    $languages = array_values(array_unique(array_filter(array_column($ins, 'language'))));
    $firstLang = $ins[0]['lang'] ?? '';
    $town = (string) ($m['town'] ?? '');

    // titles: the first candidate of 50 to 60 characters, else the longest up to 60; a place the title already
    // names is not added again ("Ramon Magsaysay Ancestral House, Castillejos", not "..., Castillejos, Castillejos")
    $names = fn (string $t, string $w) => $w !== '' && preg_match('~(?<![\p{L}])' . preg_quote($w, '~') . '(?![\p{L}])~iu', $t);
    $where = fn (string $t, bool $prov = true) => implode(', ', array_filter([
        $names($t, $town) ? '' : $town,
        $prov && !$abroad && !$names($t, $provName) ? $provName : '',
    ]));
    $with = fn (string $t, string $add) => $add !== '' ? $t . ', ' . $add : $t;
    // the title without the town it ends on, to make room for "Historical Marker" or the province
    $core = $town !== '' ? trim((string) preg_replace('~,\s*' . preg_quote($town, '~') . '$~iu', '', $title)) : $title;
    $marked = (bool) preg_match('~\bmarker\b~i', $title);
    if ($twin !== '') {
        // "Battle of Alapan Historical Marker (1998), Imus, Cavite"; a title that ends in brackets takes ", 1953 Marker"
        $base = str_ends_with($title, ')') ? $title . ', ' . $twin . ' Marker' : ($marked ? $title . ' (' . $twin . ')' : $title . ' Historical Marker (' . $twin . ')');
        $alt = str_ends_with($title, ')') ? $title . ', ' . $twin : ($marked ? $title . ' (' . $twin . ')' : $title . ' Marker (' . $twin . ')');
        $cands = [$with($base, $where($title)), $with($base, $where($title, false)), $base, $with($alt, $where($title, false)), $alt, $title . ' (' . $twin . ')'];
        if (!$abroad && !$names($title, $provName)) $cands[] = $title . ', ' . $provName . ' (' . $twin . ')';
    } elseif ($marked) {
        $cands = [$with($title, $where($title)), $with($title, $where($title, false)), $title];
        if (!$abroad) $cands[] = $with($title, $names($title, $provName) ? '' : $provName);
    } else {
        $cands = [
            ($inPlace = $where($title)) !== '' ? $title . ' Historical Marker in ' . $inPlace : $title . ' Historical Marker',
            $with($title . ' Historical Marker', $where($title, false)),
            $title . ' Historical Marker',
            $with($title, $where($title, false)),
            $title,
            // the province name ("..., Bohol") when the town alone leaves the title with too few words of the address
            $with($title, $abroad || $names($title, $provName) ? '' : $provName),
            $with($title . ' Historical Marker', $abroad || $names($title, $provName) ? '' : $provName),
            $with($core . ' Historical Marker', $where($core)),
            $with($core . ' Historical Marker', $abroad || $names($core, $provName) ? '' : $provName),
            $with($core, $where($core)),
        ];
    }
    if ($twin === '') {
        // a long title cut where it pauses ("Malolos Cathedral Convent, Seat of ..." -> "Malolos Cathedral Convent"),
        // so a title over 60 characters ends on a whole phrase rather than "..."
        preg_match_all('~, |: | \(~', $title, $seps, PREG_OFFSET_CAPTURE);
        foreach ($seps[0] as [, $off]) {
            $cut = rtrim(substr($title, 0, $off));
            // too short to stand alone, or the start of another marker's title too (two plaques at The Mansion)
            if (mb_strlen($cut) < 15 || HM::titleClash($cut, (string) $m['qid'])) continue;
            $provAdd = $abroad || $names($cut, $provName) ? '' : $provName;
            array_push($cands,
                $with($cut . ($marked ? '' : ' Historical Marker'), $where($cut)),
                $with($cut . ($marked ? '' : ' Historical Marker'), $provAdd),
                $with($cut, $where($cut)),
                $cut . ($marked ? '' : ' Historical Marker'),
                $cut);
        }
    }
    $cands = array_values(array_unique($cands));
    // first the candidates that repeat two words of the address (/philippine-historical-markers/bohol/church-of-tagbilaran)
    $pagePath = HM::url($m['province'], $m['slug']);
    $wordy = array_values(array_filter($cands, fn ($c) => \App\Support\UrlWords::enough($c, $pagePath)));
    $metaTitle = null;
    foreach ([$wordy, $cands] as $set) {
        foreach ($set as $c) if (mb_strlen($c) >= 50 && mb_strlen($c) <= 60) { $metaTitle = $c; break 2; }
        if ($set === $wordy) {
            $fit = array_values(array_filter($wordy, fn ($c) => mb_strlen($c) <= 60));
            usort($fit, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            if ($fit) { $metaTitle = $fit[0]; break; }
        }
    }
    if (!$metaTitle) {
        $fit = array_values(array_filter($cands, fn ($c) => mb_strlen($c) <= 60));
        usort($fit, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        if (!$fit) {
            // still too long: end before a small word ("..., Summer Residence of Governors-General" before "and Presidents"), never on "..."
            $room = 60 - ($twin !== '' ? mb_strlen($twin) + 3 : 0);
            $short = preg_match('~^(.{20,' . $room . '})\s(?:and|at|de|del|for|in|of|on|the|to|where|with|y)\s~u', $title, $sm)
                ? rtrim((string) preg_replace('~(?:\s(?:and|at|de|del|for|in|of|on|the|to|where|with|y))+$~iu', '', rtrim($sm[1], ' ,:;')), ' ,:;')
                : \Illuminate\Support\Str::limit($title, $room - 3, '...');
            // room left: say where ("Francisca Tirona Benitez, Manila")
            foreach ([$where($short), $where($short, false)] as $at) if (mb_strlen($with($short, $at)) <= $room) { $short = $with($short, $at); break; }
            $fit = [$twin !== '' ? $short . ' (' . $twin . ')' : $short];
        }
        $metaTitle = $fit[0];
    }
    $langWord = $languages ? implode(' and ', $languages) : '';
    $metaDesc = $w && $w['summary'] !== ''
        ? $w['summary']
        : \Illuminate\Support\Str::limit('The ' . $title . ' historical marker in ' . $place . ($year ? ', from ' . $year : '') . ': its ' . ($langWord !== '' ? $langWord . ' ' : '') . 'inscription in full, a photo and the markers nearby.', 158, '.');
    if ($w && $w['meta_title'] !== '') $metaTitle = $w['meta_title'];
    if ($w && $w['meta_description'] !== '') $metaDesc = $w['meta_description'];

    // one use per photo on the page: the marker's photo, then the nearby list
    GuideHtml::startPage();
    $photo = HM::photo($m, $title);
    if ($photo && !GuideHtml::claim($photo['src'])) $photo = null;
    // the photo of the short answer at the top: the write-up's own when the media library has its credit, else the marker's
    $leadPhoto = null;
    $leadOwn = false;
    if ($lp = $w['lead']['photo'] ?? null) {
        $lm = GuideHtml::mediaMeta($lp['src']);
        if (trim((string) ($lm['credit'] ?? '')) !== '' && GuideHtml::claim($lp['src'])) {
            $leadPhoto = $lp + ['credit' => (string) $lm['credit'], 'credit_url' => (string) ($lm['source_url'] ?? '')];
            $leadOwn = true;
        } elseif ($photo) {
            $leadPhoto = ['src' => $photo['src'], 'alt' => $photo['alt'], 'credit' => $photo['credit'], 'credit_url' => $photo['source'] ?? ''];
        }
    }

    $near = [];
    foreach ($nearby as $o) {
        $ow = HM::written($o['qid']);
        $ofull = HM::find($o['province'], $o['slug']);
        $op = $ofull ? HM::photo($ofull, HM::title($ofull, $ow)) : null;
        if ($op && !GuideHtml::claim($op['src'])) $op = null;
        $near[] = ['o' => $o, 'w' => $ow, 'full' => $ofull, 'img' => $op, 'url' => url(HM::url($o['province'], $o['slug']))];
    }

    // the small map: this marker and the ones nearby
    $map = null;
    if (!$abroad && $m['x'] !== null) {
        $stops = [['x' => $m['x'], 'y' => $m['y'], 'n' => 1, 'title' => $title, 'name' => $title, 'place' => $place, 'url' => '']];
        foreach ($near as $k => $c) {
            if (($c['full']['x'] ?? null) === null) continue;
            $stops[] = ['x' => $c['full']['x'], 'y' => $c['full']['y'], 'n' => $k + 2, 'title' => HM::title($c['full'], $c['w']), 'name' => HM::title($c['full'], $c['w']), 'place' => HM::place($c['full']), 'url' => $c['url']];
        }
        $b = HistoryTrails::bbox($stops);
        $view = HistoryTrails::grow($b, .25, 6);
        $land = HistoryTrails::land(HistoryTrails::grow($b, 1.2, 120));
        $map = ['stops' => $stops, 'labels' => $land['labels'], 'land' => $land, 'view' => $view, 'bbox' => $b];
    }

    $guides = GuideLinks::forPlace($town, $abroad ? '' : (string) $prov['name']);
    $address = implode(', ', array_filter([$m['place'] ?? null, $m['street'] ?? null, $m['district'] ?? null, $place]));
    $osm = isset($m['lat'], $m['lng']) ? 'https://www.openstreetmap.org/?mlat=' . $m['lat'] . '&mlon=' . $m['lng'] . '#map=18/' . $m['lat'] . '/' . $m['lng'] : null;
    $wikidata = 'https://www.wikidata.org/wiki/' . $m['qid'];
    $srcLabel = function (string $u): string {
        $host = preg_replace('~^www\.~', '', (string) parse_url($u, PHP_URL_HOST));
        $path = rawurldecode((string) parse_url($u, PHP_URL_PATH));
        if (preg_match('~(^|\.)wikipedia\.org$~', $host) && preg_match('~/wiki/(.+)$~', $path, $mm)) return preg_replace('~\s*[\x{2013}\x{2014}]\s*~u', ' and ', str_replace('_', ' ', $mm[1])) . ', Wikipedia';
        $path = trim($path, '/');
        return $host . ($path !== '' ? '/' . \Illuminate\Support\Str::limit(preg_replace('~[\x{2013}\x{2014}]~u', '-', $path), 60, '...') : '');
    };
    $titleFor = function (string $lang) use ($m) {
        foreach ($m['titles'] ?? [] as $t) if (($t['lang'] ?? '') === $lang) return $t;
        return $m['titles'][0] ?? ['text' => $m['name'], 'subtitle' => null];
    };
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    $pinIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="13" rx="1.5"/><path d="M12 16v5M8 21h8M8.5 7.5h7M8.5 10.5h7"/></svg>';
    $ext = 'target="_blank" rel="nofollow noopener"';
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@if($w)
    @section('og_type', 'article')
@else
    @section('robots', 'noindex, follow')
@endif
@if($photo)
    @section('og_image', url($photo['src']))
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => [],
    'size' => 'sm',
    'crumbs' => [['Home', url('/')], ['Historical Markers', $hubUrl], [$provName, $provUrl], [$title, null]],
    'kicker' => 'Historical marker · ' . $place,
    'title' => $h1,
    'lede' => $w && $w['summary'] !== '' ? $w['summary'] : null,
    'chips' => [
        ['icon' => 'calendar', 'text' => $date !== '' ? 'Installed ' . $date : ''],
        ['icon' => 'pin', 'sun' => true, 'text' => $town !== '' ? $town : $place],
        ['icon' => 'book', 'text' => $languages ? implode(' and ', $languages) . ' text' : ''],
    ],
])

<div class="mk">
    <div class="pk-wrap py-10 lg:py-12">
        <div class="mk-page">
            <div class="min-w-0" data-pk-main>
                @if($w && $w['lead'])
                    <section class="mb-8" aria-labelledby="lead-h">
                        <h2 class="pk-h2 mb-3" id="lead-h">{{ $w['lead']['heading'] }}</h2>
                        <div class="ht-intro">{!! HM::paras($w['lead']['body']) !!}</div>
                        @if($leadPhoto)
                            @include('partials.answer-photo', ['ph' => $leadPhoto + ['main' => true]])
                        @endif
                        @if($w['lead']['points'])
                            <dl class="mk-facts" style="margin-top:1.25rem">
                                @foreach($w['lead']['points'] as $k => $v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endforeach
                            </dl>
                        @endif
                    </section>
                @endif

                <section aria-labelledby="inscription-h">
                    <h2 class="pk-h2 mb-4" id="inscription-h">{{ count($ins) > 1 ? 'What the plaque says' : 'The inscription' }}</h2>
                    @if(count($ins) > 1)
                        <div class="mk-tabs" role="tablist" aria-label="Language">
                            @foreach($ins as $k => $i)
                                <button type="button" class="mk-tab" role="tab" id="mk-tab-{{ $k }}" aria-controls="mk-panel-{{ $k }}" aria-selected="{{ $k === 0 ? 'true' : 'false' }}" data-mk-tab="{{ $k }}">{{ $i['language'] ?: strtoupper($i['lang']) }}</button>
                            @endforeach
                        </div>
                    @endif
                    @forelse($ins as $k => $i)
                        @php $t = $titleFor((string) $i['lang']); @endphp
                        <div class="mk-plaque" @if(count($ins) > 1) role="tabpanel" id="mk-panel-{{ $k }}" aria-labelledby="mk-tab-{{ $k }}" @if($k) hidden @endif @endif lang="{{ $i['lang'] === 'tl' ? 'fil' : $i['lang'] }}">
                            @if(!empty($i['language']))<span class="mk-plaque__lang">{{ $i['language'] }}</span>@endif
                            <p class="mk-plaque__title">{{ $t['text'] ?? $m['name'] }}</p>
                            @if(!empty($t['subtitle']))<p class="mk-plaque__sub">{{ $t['subtitle'] }}</p>@else<div class="mb-4"></div>@endif
                            <div class="mk-plaque__text">{!! HM::paras((string) $i['text']) !!}</div>
                        </div>
                    @empty
                        <p class="mk-note">The text of this marker has not been transcribed yet. {{ $photo ? 'The photo shows the plaque.' : '' }}</p>
                    @endforelse
                    <p class="mk-note">Transcribed as cast, from the marker's Wikidata record.</p>
                </section>

                @if($w && $w['translation'] !== '' && $firstLang !== 'en')
                    <section class="mk-trans mt-6" aria-labelledby="translation-h">
                        <h3 id="translation-h">In English</h3>
                        {!! HM::paras($w['translation']) !!}
                    </section>
                @endif

                @if($w)
                    <div class="ht-intro mk-body mt-8">
                        @foreach($w['sections'] as $s)
                            @if($s['heading'] !== '')<h2 class="pk-h2 mt-8 mb-3">{{ $s['heading'] }}</h2>@endif
                            {!! HM::paras($s['body']) !!}
                        @endforeach
                    </div>
                @endif

                @include('partials.ad-slot', ['format' => 'inarticle', 'slot' => 'marker-page'])

                <section class="mt-8" aria-labelledby="where-h">
                    <h2 class="pk-h2 mb-3" id="where-h">{{ $w ? ($w['visit_heading'] ?: 'Finding the marker') : 'Where it stands' }}</h2>
                    <div class="ht-intro">
                        @if($w && $w['visit'] !== ''){!! HM::paras($w['visit']) !!}@endif
                        @if($address !== '')<p><strong>Address:</strong> {{ $address }}.@if($osm) <a href="{{ $osm }}" {!! $ext !!}>Open in OpenStreetMap</a>@endif</p>@endif
                        @foreach($guides as $g)
                            @if($loop->first)<p>Our guide to the area: @endif<a href="{{ url($g['url']) }}">{{ $g['label'] }}</a>{{ $loop->last ? '.' : ', and ' }}@if($loop->last)</p>@endif
                        @endforeach
                    </div>
                </section>

                @if(!$w)
                    <section class="mt-8" aria-labelledby="about-h">
                        <h2 class="pk-h2 mb-3" id="about-h">About this page</h2>
                        <div class="ht-intro">
                            @if(!empty($m['commemorates']))
                                <p>The marker remembers
                                    @foreach($m['commemorates'] as $c)
                                        @if(!empty($c['wiki']))<a href="{{ $c['wiki'] }}" {!! $ext !!}>{{ $c['label'] }}</a>@else{{ $c['label'] }}@endif{{ $loop->last ? '.' : ($loop->remaining === 1 ? ' and ' : ', ') }}
                                    @endforeach
                                </p>
                            @endif
                            <p>This page gives the marker's text as it was cast. We are writing up the story behind each marker, with an English translation, checked against at least two sources; this one is on the list.</p>
                        </div>
                    </section>
                @endif

                @if($w && $w['faq'])
                    <section class="mt-8" aria-labelledby="faq-h">
                        <h2 class="pk-h2 mb-3" id="faq-h">Questions people ask</h2>
                        <div class="ht-intro">
                            @foreach($w['faq'] as $q)
                                <h3 class="font-bold text-ink-900 text-lg mt-5 mb-1">{{ $q['q'] }}</h3>
                                {!! HM::paras($q['a']) !!}
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($w && $w['sources'])
                    <section class="mt-8" aria-labelledby="sources-h">
                        <h2 class="pk-h2 mb-3" id="sources-h">Sources</h2>
                        <ol class="mk-sources">
                            @foreach($w['sources'] as $u)
                                <li><a href="{{ $u }}" {!! $ext !!}>{{ $srcLabel($u) }}</a></li>
                            @endforeach
                            <li>Marker record: <a href="{{ $wikidata }}" {!! $ext !!}>Wikidata {{ $m['qid'] }}</a> (CC0)</li>
                        </ol>
                        @if(!empty($w['modified']))<p class="mk-note mt-3">Written {{ date('F Y', $w['published'] ?: $w['modified']) }}{{ $w['published'] && date('Y-m', $w['published']) !== date('Y-m', $w['modified']) ? ', updated ' . date('F Y', $w['modified']) : '' }}.</p>@endif
                    </section>
                @endif
            </div>

            <aside class="mk-side-col" aria-label="The marker at a glance">
                @if($photo && (!$leadPhoto || $leadOwn))
                    <figure class="mk-photo">
                        {!! Img::tag($photo['src'], $photo['alt'], ['sizes' => '(min-width: 1024px) 352px, 100vw', 'priority' => !$leadPhoto]) !!}
                        <figcaption>{{ ($photo['kind'] ?? '') === 'vicinity' ? 'Where the marker stands. ' : '' }}<a href="{{ $photo['source'] }}" {!! $ext !!}>Photo</a>: {{ $photo['author'] }}, @if(!empty($photo['license_url']))<a href="{{ $photo['license_url'] }}" {!! $ext !!}>{{ $photo['license'] }}</a>@else{{ $photo['license'] }}@endif, via Wikimedia Commons</figcaption>
                    </figure>
                @endif
                <dl class="mk-facts">
                    @if($date !== '')<div><dt>Installed</dt><dd>{{ $date }}</dd></div>@endif
                    <div><dt>Where</dt><dd>{{ $m['place'] ? $m['place'] . ', ' : '' }}{{ $place }}</dd></div>
                    @if($languages)<div><dt>{{ count($languages) > 1 ? 'Languages' : 'Language' }}</dt><dd>{{ implode(', ', $languages) }}</dd></div>@endif
                    @if(!empty($m['commemorates']))
                        <div><dt>Remembers</dt><dd>@foreach($m['commemorates'] as $c)@if(!empty($c['wiki']))<a href="{{ $c['wiki'] }}" {!! $ext !!}>{{ $c['label'] }}</a>@else{{ $c['label'] }}@endif{{ $loop->last ? '' : ', ' }}@endforeach</dd></div>
                    @endif
                    <div><dt>Marker record</dt><dd><a href="{{ $wikidata }}" {!! $ext !!}>Wikidata {{ $m['qid'] }}</a></dd></div>
                </dl>
                @php $hero = \App\Services\Heroes::forMarker($m['qid']); @endphp
                @if($hero)
                    <a class="mk-hero" href="{{ url(\App\Services\Heroes::url($hero['slug'])) }}">
                        <small>Philippine Heroes</small>
                        <strong>{{ $hero['name'] }}</strong>
                        <span>Follow {{ $hero['short_name'] ?? $hero['name'] }}'s life on a map, place by place, with every marker on our list</span>
                    </a>
                @endif
                @if($map)
                    <div class="mk-near ht">
                        @include('history.map', ['land' => $map['land'], 'view' => $map['view'], 'label' => 'Map of the ' . $title . ' marker and the markers nearby', 'bar' => false, 'fitLabel' => 'Show the markers nearby', 'fitTitle' => 'Markers nearby'])
                        <p class="ht-credit">The coral pin is this marker; tap another pin to open its page.</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>

    @if($near)
        <section class="pk-wrap pb-10" aria-labelledby="near-h">
            <h2 class="pk-h2 mb-5" id="near-h">Markers nearby</h2>
            <ul class="mk-rows">
                @foreach($near as $c)
                    <li>
                        <a class="mk-item" href="{{ $c['url'] }}">
                            <span class="mk-item__img">@if($c['img']){!! Img::tag($c['img']['thumb'], $c['img']['alt'], ['sizes' => 'small']) !!}@else{!! $pinIcon !!}@endif</span>
                            <span class="mk-item__txt">
                                <b>{{ HM::title($c['full'] ?? $c['o'], $c['w']) }}</b>
                                <small>{{ implode(' · ', array_filter([$c['full'] ? HM::place($c['full']) : '', $c['o']['km'] < 1 ? round($c['o']['km'] * 1000 / 10) * 10 . ' m away' : number_format($c['o']['km'], $c['o']['km'] < 10 ? 1 : 0) . ' km away'])) }}</small>
                                @if($c['w'])<span class="mk-item__w">Full story</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5"><a class="text-sm font-bold text-coral-600 hover:text-coral-700" href="{{ $provUrl }}">{{ $abroad ? 'All the markers abroad' : 'All ' . $prov['count'] . ' markers in ' . $provName }} &rarr;</a></p>
        </section>
    @else
        <div class="pk-wrap pb-12"><a class="text-sm font-bold text-coral-600 hover:text-coral-700" href="{{ $provUrl }}">{{ $abroad ? 'All the markers abroad' : 'All ' . $prov['count'] . ' markers in ' . $provName }} &rarr;</a></div>
    @endif
</div>

@php
    $sg = app(\App\Services\SchemaGenerator::class);
    $landmark = [
        '@type' => 'LandmarksOrHistoricalBuildings',
        '@id' => $url . '#marker',
        'name' => $title . ' historical marker',
        'url' => $url,
        'sameAs' => $wikidata,
        'description' => $w && $w['summary'] !== '' ? $w['summary'] : \Illuminate\Support\Str::limit(trim(preg_replace('~\s+~', ' ', (string) ($ins[0]['text'] ?? ''))), 300),
    ];
    if (isset($m['lat'], $m['lng'])) $landmark['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $m['lat'], 'longitude' => (float) $m['lng']];
    $addr = array_filter([
        'streetAddress' => (string) ($m['street'] ?? ''),
        'addressLocality' => $town,
        'addressRegion' => $abroad ? '' : (string) $prov['name'],
        'addressCountry' => $abroad ? (string) ($m['country'] ?? '') : 'PH',
    ]);
    if ($addr) $landmark['address'] = ['@type' => 'PostalAddress'] + $addr;
    if ($photo) $landmark['image'] = HM::imageObject($photo);
    if ($date !== '' && preg_match('~^\d{4}(-\d\d){0,2}$~', (string) $m['date'])) $landmark['dateCreated'] = (string) $m['date'];
    $about = array_values(array_filter(array_map(fn ($c) => !empty($c['wiki']) ? ['@type' => 'Thing', 'name' => $c['label'], 'sameAs' => $c['wiki']] : null, $m['commemorates'] ?? [])));
    $graph = [$landmark, [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Historical Markers', 'item' => $hubUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $provName, 'item' => $provUrl],
            ['@type' => 'ListItem', 'position' => 4, 'name' => $title, 'item' => $url],
        ],
    ]];
    if ($w) {
        $words = str_word_count(strip_tags($w['summary'] . ' ' . ($w['lead']['body'] ?? '') . ' ' . implode(' ', array_column($w['faq'], 'a')) . ' ' . $w['translation'] . ' ' . implode(' ', array_column($w['sections'], 'body')) . ' ' . $w['visit']));
        $article = [
            '@type' => 'Article',
            'headline' => \Illuminate\Support\Str::limit($h1, 110, ''),
            'description' => $metaDesc,
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'inLanguage' => 'en-PH',
            'author' => $sg->publisher(),
            'publisher' => $sg->publisher(),
            'isPartOf' => $sg->websiteRef(),
            'articleSection' => 'Philippine history',
            'wordCount' => $words,
            'about' => array_merge([['@id' => $url . '#marker']], $about),
        ];
        if (!empty($w['published'])) $article['datePublished'] = date(DATE_ATOM, $w['published']);
        if (!empty($w['modified'])) $article['dateModified'] = date(DATE_ATOM, $w['modified']);
        if ($photo) $article['image'] = HM::imageObject($photo);
        $graph[] = $article;
        if ($w['faq']) $graph[] = [
            '@type' => 'FAQPage',
            '@id' => $url . '#faq',
            'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['a']]], $w['faq']),
        ];
    }
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@if(count($ins) > 1)
<script>
(function () {
    var tabs = document.querySelectorAll('[data-mk-tab]');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            tabs.forEach(function (o) {
                var on = o === t;
                o.setAttribute('aria-selected', on ? 'true' : 'false');
                document.getElementById(o.getAttribute('aria-controls')).hidden = !on;
            });
        });
    });
})();
</script>
@endif

@if($map)
@include('history.engine')
<script>
(function () {
    var D = @json(['stops' => $map['stops'], 'labels' => $map['labels'], 'bbox' => $map['bbox']]);
    var box = document.querySelector('.mk-near [data-ht-map]');
    if (!box || !window.HtMap) return;
    var m = HtMap(box, { stops: D.stops, labels: D.labels }, {
        pinR: 6, numbers: false, labelMin: 60,
        insets: function () { return [16, 48, 16, 16]; },
        onPin: function (i) { if (i > 0 && D.stops[i].url) window.location.href = D.stops[i].url; else m.tag(0, D.stops[0].title); },
        onFit: function () { m.fitTo(D.bbox, .25, 6); }
    });
    m.pins[0].g.classList.add('is-active');
    m.pins[0].scale = 1.5;
    m.pins[0].g.parentNode.appendChild(m.pins[0].g);
    m.setVB(m.fit(D.bbox, .25, 6));
    m.tag(0, D.stops[0].title);
})();
</script>
@endif

@push('head')
@include('history.style')
@include('markers.style')
@endpush
@endsection
