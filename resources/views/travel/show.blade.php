@extends('layouts.public')

@section('title'){{ $g['meta_title'] }}@endsection
@section('meta_description'){{ $g['meta_description'] }}@endsection
@section('canonical'){{ route('travel.show', $g['slug']) }}@endsection
@section('og_image'){{ url($g['hero']) }}@endsection
@section('jsonld'){!! $jsonld !!}@endsection

@section('content')
@php
    $checked = \Carbon\Carbon::parse($g['checked'] ?? $d['updated']);
@endphp
@include('partials.page-hero', [
    'slides' => [\App\Http\Controllers\TravelEssentialsController::slide($g['hero'], $g['hero_alt'] ?? '')],
    'size' => 'md',
    'crumbs' => $crumbs,
    'kicker' => $g['kicker'],
    'title' => $g['title'],
    'lede' => $g['lede'],
    'chips' => [
        ['icon' => 'calendar', 'text' => 'Checked ' . $checked->format('M j, Y')],
        ['icon' => 'book', 'text' => count($g['sources'] ?? []) . ' official and reference sources'],
    ],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid">
        <article class="pk-main pk-guide te-guide" data-pk-main>
            @if(!empty($g['summary']))
                <div class="te-summary" data-pk-notoc>
                    <p class="te-summary__title">In short</p>
                    <ul>@foreach($g['summary'] as $s)<li>{!! $s !!}</li>@endforeach</ul>
                </div>
            @endif

            @foreach($g['sections'] as $sec)
                <section id="{{ $sec['id'] }}" class="te-sec">
                    <h2>{{ $sec['heading'] }}</h2>
                    {!! $sec['html'] ?? '' !!}
                    @includeWhen(!empty($sec['component']), 'travel.parts.' . ($sec['component'] ?? 'none'), ['g' => $g, 'd' => $d, 'sec' => $sec])
                </section>
                {{-- ads: in-article units after the 2nd and the 5th section, when enough of the guide follows --}}
                @if(($loop->iteration === 2 && $loop->remaining >= 2) || ($loop->iteration === 5 && $loop->remaining >= 3))
                    @include('partials.ad-slot', ['format' => 'inarticle', 'slot' => 'travel-inarticle-' . $loop->iteration])
                @endif
            @endforeach

            @if(!empty($g['faq']))
                <section id="faq" class="te-sec">
                    <h2>Frequently asked questions</h2>
                    <div class="te-faq">
                        @foreach($g['faq'] as $i => $f)
                            <details @if($i === 0) open @endif>
                                <summary>{{ $f['q'] }}</summary>
                                <p>{!! $f['a'] !!}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(!empty($g['sources']))
                <section class="te-sources" data-pk-notoc>
                    <p class="te-sources__title">Sources</p>
                    <p class="te-sources__note">Rules change. We checked these pages on {{ $checked->format('F j, Y') }}; confirm with the issuing office before you book or apply.</p>
                    <ul>
                        @foreach($g['sources'] as [$label, $url])
                            <li><a href="{{ $url }}" target="_blank" rel="noopener nofollow">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </article>
        @include('partials.page-aside', ['shareTitle' => $g['title'], 'shareUrl' => route('travel.show', $g['slug'])])
    </div>

    @if($others)
    <section class="mt-16" data-pk-notoc>
        <p class="pk-eyebrow">Travel essentials</p>
        <h2 class="pk-h2">More before you go</h2>
        <div class="te-cards mt-8">
            @foreach($others as $slug => $o)
                @include('travel.parts.card', ['slug' => $slug, 'o' => $o])
            @endforeach
        </div>
    </section>
    @endif
    @include("travel.parts.reads")
</div>
@endsection

@push('head')
@include('travel.parts.styles')
@endpush
