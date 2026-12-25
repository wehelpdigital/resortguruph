{{-- "See it on video": one hand-picked YouTube video of the place (App\Support\LocationVideos).
     Lite facade: a local thumbnail and a play button. Nothing is requested from YouTube until the visitor
     presses play; then the youtube-nocookie player replaces the thumbnail. Without JavaScript the link opens
     the video on YouTube. VideoObject JSON-LD only when the upload date is known.
     Params: video (entry or null: renders nothing), place, class (section classes), wrap (container classes),
     compact (true: a plain section for a content column, as on the hub item pages), heading, lede. --}}
@if(!empty($video['video_id']))
@php
    $lvId = $video['video_id'];
    $lvPlace = trim((string) ($place ?? '')) ?: ($video['location'] ?? '');
    $lvThumb = \App\Support\LocationVideos::thumbUrl($lvId);
    $lvWatch = \App\Support\LocationVideos::watchUrl($lvId);
    $lvCompact = !empty($compact);
    $lvHeading = trim((string) ($heading ?? '')) ?: ($lvPlace !== '' ? 'A first look at ' . $lvPlace : 'See it on video');
    $lvLede = trim((string) ($lede ?? '')) ?: 'Get a feel for the place before you plan the trip. The video plays right here, and nothing loads from YouTube until you press play.';
@endphp
@if($lvCompact)
<section id="video" class="lv-sec lv-sec--compact {{ $class ?? '' }}">
    <h2>{{ $lvHeading }}</h2>
    <p class="lv-lede">{{ $lvLede }}</p>
@else
<section id="video" class="lv-sec {{ $class ?? '' }} py-14 md:py-20">
    <div class="{{ $wrap ?? 'pk-wrap' }}">
        <div class="lv-grid">
            <div class="lv-intro">
                <p class="pk-eyebrow">See it on video</p>
                <h2 class="pk-h2">{{ $lvHeading }}</h2>
                <p class="lv-lede">{{ $lvLede }}</p>
            </div>
@endif
            <figure class="lv">
                <div class="lv__frame">
                    <a href="{{ $lvWatch }}" class="lv__btn" data-lv-play data-src="{{ \App\Support\LocationVideos::embedUrl($lvId) }}" data-title="{{ $video['title'] }}" target="_blank" rel="noopener" aria-label="Play video: {{ $video['title'] }}">
                        <img src="{{ $lvThumb }}" alt="Video of {{ $lvPlace ?: $video['title'] }}" width="480" height="360" loading="lazy" decoding="async">
                        <span class="lv__play" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.04-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14z"/></svg></span>
                    </a>
                </div>
                <figcaption class="lv__cap">Video: <a href="{{ $lvWatch }}" target="_blank" rel="noopener">{{ $video['title'] }}</a>, by {{ $video['channel'] }} on YouTube</figcaption>
            </figure>
@unless($lvCompact)
        </div>
    </div>
@endunless
    @if(!empty($video['uploaded']) || !empty($video['published']))
        @php
            // "Walking Tour & Discoveries!" ends its own sentence: no full stop after it
            $lvSentence = rtrim($video['title']) . (preg_match('~[.!?]["\')]?$~u', rtrim($video['title'])) ? '' : '.');
        @endphp
        <script type="application/ld+json">{!! json_encode(array_filter([
            "\x40context" => 'https://schema.org',
            "\x40type" => 'VideoObject',
            'name' => $video['title'],
            'description' => $lvSentence . ' A video ' . ($lvPlace !== '' ? 'about ' . $lvPlace . ' ' : '') . 'by ' . $video['channel'] . ' on YouTube.',
            'thumbnailUrl' => [str_starts_with($lvThumb, '/') ? url($lvThumb) : $lvThumb],
            // the exact time with its zone (rg:video-details), else the day
            'uploadDate' => $video['uploaded'] ?? $video['published'],
            'duration' => $video['duration'] ?? null,
            'embedUrl' => 'https://www.youtube.com/embed/' . $lvId,
            'url' => $lvWatch,
            'author' => ["\x40type" => 'Organization', 'name' => $video['channel']],
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
</section>
@once
<style>
    /* location video facade (partials/location-video) */
    .lv-grid { display: grid; gap: 1.75rem; align-items: center; }
    @media (min-width: 1024px) { .lv-grid { grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 3.5rem; } }
    .lv-lede { margin-top: 1rem; color: #475569; font-size: 1.125rem; line-height: 1.7; max-width: 34rem; }
    .lv-sec--compact { margin: 2.5rem 0; }
    .lv-sec--compact .lv-lede { margin: 0 0 1rem; font-size: 1rem; max-width: none; }
    .lv { margin: 0; }
    .lv__frame { position: relative; aspect-ratio: 16 / 9; border-radius: 1.25rem; overflow: hidden; background: #0b1220; box-shadow: 0 24px 48px -24px rgba(11, 18, 32, .45); }
    .lv__btn { position: absolute; inset: 0; display: block; cursor: pointer; }
    .lv__btn img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s ease; }
    .lv__btn::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(11, 18, 32, 0) 45%, rgba(11, 18, 32, .35)); transition: background .3s; }
    .lv__play { position: absolute; z-index: 1; left: 50%; top: 50%; width: 4.75rem; height: 4.75rem; margin: -2.375rem 0 0 -2.375rem; border-radius: 9999px; display: grid; place-items: center; background: #ef5b3a; color: #fff; border: 3px solid rgba(255, 255, 255, .92); box-shadow: 0 10px 30px -6px rgba(0, 0, 0, .55); transition: transform .25s ease, background .25s; }
    .lv__play svg { width: 2rem; height: 2rem; fill: currentColor; margin-left: .2rem; }
    .lv__btn:hover img { transform: scale(1.03); }
    .lv__btn:hover .lv__play, .lv__btn:focus-visible .lv__play { transform: scale(1.08); background: #e0462a; }
    .lv__btn:focus-visible { outline: 3px solid #fbbf24; outline-offset: -3px; }
    .lv__frame iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    .lv__cap { margin-top: .85rem; font-size: .875rem; line-height: 1.55; color: #64748b; }
    .lv__cap a { color: #13669c; font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
    @media (max-width: 639px) { .lv__play { width: 3.75rem; height: 3.75rem; margin: -1.875rem 0 0 -1.875rem; } .lv__play svg { width: 1.6rem; height: 1.6rem; } }
</style>
<script>
    (function () {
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
@endonce
@endif
