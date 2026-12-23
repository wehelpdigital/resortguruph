@extends('layouts.public')

@section('title') {{ $page->meta_title ?: $page->title }} @endsection
@section('meta_description') {{ $page->meta_description }} @endsection
@section('canonical') {{ url()->current() }} @endsection

@section('jsonld')
@php
    $spSg = app(\App\Services\SchemaGenerator::class);
    $spLd = array_filter([
        "\x40context" => 'https://schema.org',
        '@type' => $page->slug === 'about' ? 'AboutPage' : 'WebPage',
        'name' => $page->title,
        'description' => trim((string) $page->meta_description) ?: null,
        'url' => url()->current(),
        'inLanguage' => 'en-PH',
        'isPartOf' => $spSg->websiteRef(),
        'about' => $page->slug === 'about' ? ['@id' => $spSg->home() . '#organization'] : null,
        'publisher' => $spSg->publisher(),
        'dateModified' => $page->updated_at ? \Carbon\Carbon::parse($page->updated_at)->toAtomString() : null,
    ]);
    // the visible breadcrumb (page-hero) is only on the reading-column layout, not on full-bleed block pages
    $spCrumbs = !(strlen(trim($renderedBlocks ?? '')) > 0 && !empty($homeStyle));
@endphp
<script type="application/ld+json">{!! json_encode($spLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@if($spCrumbs)
{!! $spSg->emit($spSg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => $page->title, 'url' => url()->current()]])) !!}
@endif
@endsection

@section('content')
@php
    $hasBlocks = strlen(trim($renderedBlocks ?? '')) > 0;
    // Home-style streams (home_*/hub_*/dest_* blocks, flagged by the
    // controller) are full-bleed, section-based pages: render them like
    // the homepage. Other pages use the page-kit hero + reading column.
    $fullBleed = $hasBlocks && !empty($homeStyle);
    $pullHero = $fullBleed && \App\Support\PageKit::leadsWithDarkHero($renderedBlocks);
    $updated = $page->updated_at ? \Carbon\Carbon::parse($page->updated_at) : null;
    $isLegal = in_array($page->slug, ['terms', 'privacy'], true);
@endphp

@if($fullBleed)
    @if($pullHero) @section('header_overlay', '1') @endif
    {{-- Full-bleed homepage-style stream: each block spans the viewport or
         centers itself, so render bare (no article gutters) and align the
         max-w-6xl section containers with the max-w-7xl nav, like the home page. --}}
    <style>.page-{{ $page->slug }} .max-w-6xl{max-width:80rem}.page-{{ $page->slug }} section h1,.page-{{ $page->slug }} section h2{text-transform:capitalize}</style>
    <div class="page-{{ $page->slug }} {{ $pullHero ? 'pk-pull pk-pull--flush' : '' }}">
        {!! $renderedBlocks !!}
    </div>
@else
    @include('partials.page-hero', [
        'slides' => !empty($heroImage) ? [['src' => $heroImage]] : [],
        'size' => 'sm',
        'crumbs' => [['Home', url('/')], [$page->title, null]],
        'kicker' => $isLegal ? 'The fine print' : 'Tourist Guide Ph',
        'title' => $page->title,
        'lede' => $page->meta_description,
    ])

    @if($isLegal)
        <nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>
    @endif

    <div class="pk-wrap pt-10 pb-16 lg:pt-14 page-{{ $page->slug }}">
        <div class="{{ $isLegal ? 'pk-grid pk-grid--narrow' : 'max-w-3xl mx-auto' }}">
            <article class="pk-main pk-prose" data-pk-main>
                {!! \App\Support\PageKit::balance($hasBlocks ? $renderedBlocks : $page->content_html) !!}
                @if($page->slug === 'terms')
                {{-- how the site works, in plain words; the terms themselves are edited in the admin --}}
                <h2>How the site works, in plain words</h2>
                <p>This part explains how {{ $spSg->siteName() }} works day to day. It does not replace or change the terms above.</p>

                <h3>Do you need an account to read the guides?</h3>
                <p>No. The guides, maps and festival pages are free to read without signing up. @accounts You need a free account only to save a trip, use the trip planner or send a review. @endaccounts</p>

                <h3>Can you book or pay for a trip here?</h3>
                <p>No. We publish travel guides. When you book a room, a table, a boat or a tour, you deal with that business directly, and its own rules on payment, changes and refunds apply.</p>

                <h3>How current is the information?</h3>
                <p>Opening hours, schedules, fees and festival dates can change after we publish a page. Many pages show the month they were checked or updated. Confirm the details with the place, the transport company or the local tourism office before you travel. For visa and entry rules, always check with the government office in charge.</p>

                <h3>Where do the photos and place names come from?</h3>
                <p>Many photos come from Wikimedia Commons and other sources with a free license. Where a credit is shown, it names the photographer and the license, and you need to follow that license if you reuse the photo. Many of the names in our lists of places to stay and eat come from OpenStreetMap, which is credited on those lists. A name on a list is not a recommendation or a rating.</p>

                <h3>Are reviews checked?</h3>
                <p>Yes. A review sent by a member is read before it appears on a page. Describe your own visit, keep it honest and leave out personal details about other people.</p>

                @if(\App\Support\Phase::businessesOpen())
                <h3>Who writes the business pages?</h3>
                <p>The owner of the business does, and is responsible for keeping the details right. A business page goes live after its details are complete, and we can hide a page that is misleading. If you see one that is wrong, tell us.</p>
                @endif

                <h3>Who can see a trip you plan?</h3>
                <p>Only you, until you turn on its share link or add it to the community trips. You can turn sharing off again.</p>

                <h3>Where can you ask a question?</h3>
                <p>Write to us through the <a href="{{ route('contact') }}">contact page</a>. The <a href="{{ route('privacy') }}">privacy policy</a> explains what we do with personal data.</p>
                @endif
            </article>
            @if($isLegal)
                <aside class="pk-aside" aria-label="Page tools">
                    <nav class="pk-toc" data-pk-toc-box aria-label="On this page">
                        <p class="pk-toc__title">On this page</p>
                        <ol data-pk-toc></ol>
                    </nav>
                    <div class="pk-card pk-card--sand">
                        <p class="pk-card__title text-ink-900">Questions about this page?</p>
                        <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">We are happy to explain anything here in plain words.</p>
                        <a href="{{ route('contact') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-bold text-coral-600 hover:text-coral-700">Contact us <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </aside>
            @endif
        </div>
    </div>
@endif
@endsection
