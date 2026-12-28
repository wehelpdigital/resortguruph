{{-- Extra sections of a keyword guide (App\Support\GuideExtras, database/data/guide_extras.php): places or directions
     as cards, then quick facts (first when the entry has 'facts_first'). Args: $x (the page's entry). --}}
<section id="extras" class="gx-sec py-10 md:py-14">
    <div class="pk-wrap">
        @php $instead = !empty($x['instead']) ? \App\Support\GuideExtras::live([$x['instead']['slug'] => $x['instead']['label']], (string) ($page->slug ?? '')) : []; @endphp
        @if($instead)
            <p class="gxe-instead">{{ $x['instead']['text'] }} <a href="{{ url($instead[0]['slug']) }}">{{ $instead[0]['label'] }}</a></p>
        @endif
        @if(!empty($x['facts']) && !empty($x['facts_first']))
            @include('partials.guide-extras-facts', ['x' => $x, 'first' => true])
        @endif
        @if(!empty($x['spots']))
            <div class="gxe" style="margin-bottom:3rem">
                <h2 class="pk-h2">{{ $x['spots_heading'] }}</h2>
                <p class="gxe-lede">{{ $x['spots_intro'] }}</p>
                <div class="gxe-tablewrap">
                    <table class="gxe-table">
                        <thead><tr><th scope="col">Tourist spot</th><th scope="col">Entrance fee</th><th scope="col">How to get there</th></tr></thead>
                        <tbody>
                            @foreach($x['spots'] as $name => $lines)
                                <tr><th scope="row">{{ $name }}</th><td>{{ $lines[0] }}</td><td>{{ $lines[1] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        @foreach($x['sections'] as $s)
            <div class="gxe">
                <p class="pk-eyebrow">{{ $s['eyebrow'] }}</p>
                <h2 class="pk-h2">{{ $s['heading'] }}</h2>
                <p class="gxe-lede">{{ $s['intro'] }}</p>
                @php
                    // the first of the section's photos that the hero above does not show
                    $heroIds = array_map(fn ($sl) => \App\Support\GuideHtml::photoId((string) ($sl['src'] ?? '')), $hero['slides'] ?? []);
                    $sPhoto = collect($s['photos'] ?? [])->first(fn ($p) => \App\Support\GuideHtml::usable($p['src']) && !in_array(\App\Support\GuideHtml::photoId($p['src']), $heroIds, true));
                @endphp
                @if($sPhoto)
                    @include('partials.answer-photo', ['ph' => $sPhoto])
                @endif
                @if(!empty($s['table']))
                <div class="gxe-tablewrap">
                    <table class="gxe-table">
                        <thead><tr>@foreach($s['table']['head'] as $th)<th scope="col">{{ $th }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach($s['table']['rows'] as $row)
                                <tr>@foreach($row as $i => $cell)@if($i === 0)<th scope="row">{{ !empty($s['table']['numbered']) ? $loop->parent->iteration . '. ' : '' }}{{ $cell }}</th>@else<td>{{ $cell }}</td>@endif @endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
                @if(!empty($s['items']))
                <div class="gxe-grid">
                    @foreach($s['items'] as $it)
                        <div class="gxe-card">
                            <h3 class="gxe-name">{{ $it['name'] }}</h3>
                            <p class="gxe-where">{{ $it['where'] }}</p>
                            <p class="gxe-text">{{ $it['text'] }}</p>
                            @if(!empty($it['map']))
                                <a class="gxe-map" href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($it['map']) }}" target="_blank" rel="nofollow noopener" aria-label="{{ $it['name'] }} on the map">Open in Google Maps</a>
                            @endif
                        </div>
                    @endforeach
                </div>
                @endif
                @if(!empty($s['outro']))<p class="gxe-note">{{ $s['outro'] }}</p>@endif
                @php $sLinks = \App\Support\GuideExtras::live($s['links'] ?? [], (string) ($page->slug ?? '')); @endphp
                @if($sLinks)
                    <ul class="gxe-links">
                        @foreach($sLinks as $l)<li><a href="{{ url($l['slug']) }}">{{ $l['label'] }}</a></li>@endforeach
                    </ul>
                @endif
            </div>
        @endforeach
        @if(!empty($x['facts']) && empty($x['facts_first']))
            @include('partials.guide-extras-facts', ['x' => $x, 'first' => false])
        @endif
        <p class="gxe-checked">@if(!empty($x['checked']))Checked {{ $x['checked'] }}. @endif{{ $x['source'] ?? '' }}</p>
    </div>
</section>
<style>
    .gxe-instead { margin-bottom: 1.75rem; padding: .8rem 1.1rem; border-radius: 1rem; background: #eef6fb; color: #1e293b; line-height: 1.6; }
    .gxe-instead a { font-weight: 700; color: #13669c; text-decoration: underline; }
    .gxe-lede { margin-top: 1rem; max-width: 48rem; font-size: 1.1rem; line-height: 1.7; color: #1e293b; }
    /* a wrapping row: the cards of a short last row share it */
    .gxe-grid { margin-top: 1.6rem; display: flex; flex-wrap: wrap; gap: .9rem; }
    .gxe-card { flex: 1 1 17.5rem; padding: 1.15rem 1.25rem 1.25rem; border: 1px solid #e3e9f0; border-radius: 1.2rem; background: #fff; }
    .gxe-name { font-weight: 800; font-size: 1.08rem; line-height: 1.3; color: #0b1b2b; }
    .gxe-where { margin-top: .2rem; font-size: .82rem; font-weight: 700; color: #b83a20; }
    .gxe-text { margin-top: .5rem; font-size: .95rem; line-height: 1.6; color: #475569; }
    .gxe-map { display: inline-block; margin-top: .6rem; font-size: .85rem; font-weight: 700; color: #13669c; }
    .gxe-map:hover { text-decoration: underline; }
    .gxe-note { margin-top: 1.1rem; max-width: 48rem; line-height: 1.65; color: #475569; }
    .gxe + .gxe { margin-top: 3rem; }
    .gxe-tablewrap { margin-top: 1.6rem; overflow-x: auto; border: 1px solid #e3e9f0; border-radius: 1.2rem; background: #fff; }
    .gxe-table { width: 100%; border-collapse: collapse; font-size: .95rem; line-height: 1.5; text-align: left; }
    .gxe-table th, .gxe-table td { padding: .75rem 1.1rem; vertical-align: top; color: #475569; }
    .gxe-table thead th { font-size: .8rem; font-weight: 800; color: #0b1b2b; background: #f1f7fb; }
    .gxe-table tbody tr { border-top: 1px solid #eef2f6; }
    .gxe-table tbody th { font-weight: 700; color: #0b1b2b; }
    .gxe-links { margin-top: 1.1rem; display: flex; flex-wrap: wrap; gap: .5rem; }
    .gxe-links a { display: inline-block; padding: .5rem .9rem; border-radius: 999px; background: #eef6fb; color: #13669c; font-size: .88rem; font-weight: 700; }
    .gxe-links a:hover { background: #13669c; color: #fff; }
    .gxe-facts { margin-top: 2.25rem; }
    .gxe-facts--first { margin: 0 0 2.75rem; }
    .gxe-checked { margin-top: 1rem; font-size: .8rem; color: #64748b; }
</style>
