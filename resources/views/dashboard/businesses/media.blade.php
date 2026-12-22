{{--
    Step 2 of the business editor: photos, logo and YouTube videos. Each change saves at once through the JSON
    endpoints (BusinessesController::photoStore ... videoOrder) and the editor script; the file inputs keep their
    names, so without JavaScript the photos and the logo go up with the form instead.
--}}
@php
    use App\Http\Controllers\Dashboard\BusinessesController as BC;
    $photos = $b->photos;
    $videos = $b->videos;
    $ico = [
        'up' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'star' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.25 4.1 1 5.8L12 16.8l-5.25 2.8 1-5.8L3.5 9.7l5.9-.9z"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'grip' => '<circle cx="9" cy="6" r="1.2"/><circle cx="15" cy="6" r="1.2"/><circle cx="9" cy="12" r="1.2"/><circle cx="15" cy="12" r="1.2"/><circle cx="9" cy="18" r="1.2"/><circle cx="15" cy="18" r="1.2"/>',
        'play' => '<path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.04-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14z"/>',
        'yt' => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10 9.5v5l4.5-2.5z" fill="currentColor"/>',
    ];
    $svg = fn ($k, $cls = '') => '<svg class="' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ico[$k] . '</svg>';
@endphp
<section class="bf-panel" id="bf-media" data-panel="media"
         data-photo-url="{{ route('dashboard.businesses.photos.store', $b) }}"
         data-photo-order-url="{{ route('dashboard.businesses.photos.order', $b) }}"
         data-photo-base="{{ url('/dashboard/businesses/' . $b->id . '/photos') }}"
         data-logo-url="{{ route('dashboard.businesses.logo.store', $b) }}"
         data-video-url="{{ route('dashboard.businesses.videos.store', $b) }}"
         data-video-order-url="{{ route('dashboard.businesses.videos.order', $b) }}"
         data-video-base="{{ url('/dashboard/businesses/' . $b->id . '/videos') }}"
         data-max-photos="{{ BC::MAX_PHOTOS }}" data-max-videos="{{ BC::MAX_VIDEOS }}">
    <header class="bf-panel__head">
        <p class="bf-kicker">Step 2</p>
        <h2>Photos and videos</h2>
        <p>Up to {{ BC::MAX_PHOTOS }} photos and {{ BC::MAX_VIDEOS }} YouTube videos. <strong class="text-ink-900 js-only">They save as soon as you add them.</strong></p>
    </header>

    <div class="bf-panel__body space-y-8">
        {{-- ---------- photos ---------- --}}
        <div data-photos-box>
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h3 class="bf-h3">Photos</h3>
                <p class="text-sm text-slate-500"><span data-photo-count>{{ $photos->count() }}</span> of {{ BC::MAX_PHOTOS }}</p>
            </div>

            <label class="bf-drop {{ $photos->isNotEmpty() ? 'is-compact' : '' }}" data-drop>
                <input type="file" name="photos[]" accept="image/*" multiple data-photo-input class="sr-only">
                <span class="bf-drop__icon">{!! $svg('up') !!}</span>
                <span class="bf-drop__text">
                    <strong>Add photos</strong>
                    <span class="hidden md:inline">Drag them here, or click to choose. You can pick many at once.</span>
                    <span class="md:hidden">Tap to choose from your phone. You can pick many at once.</span>
                </span>
            </label>
            @error('photos')<p class="bf-err text-rose-600 text-xs mt-2">{{ $message }}</p>@enderror
            @error('photos.*')<p class="bf-err text-rose-600 text-xs mt-2">{{ $message }}</p>@enderror

            <div class="bf-photos mt-4" data-photo-grid>
                @foreach($photos as $ph)
                    <div class="bf-ph" data-photo="{{ $ph->id }}">
                        <div class="bf-ph__img"><img src="{{ $ph->url() }}" alt="" loading="lazy"></div>
                        <span class="bf-ph__cover">Cover</span>
                        <div class="bf-ph__tools">
                            <button type="button" class="bf-ib" data-cover title="Make this the cover" aria-label="Make this the cover">{!! $svg('star') !!}</button>
                            <button type="button" class="bf-ib" data-remove title="Remove" aria-label="Remove this photo">{!! $svg('x') !!}</button>
                        </div>
                        <input type="text" class="bf-ph__cap" value="{{ $ph->caption }}" maxlength="200" placeholder="Add a caption" aria-label="Caption" data-caption>
                        <div class="bf-ph__confirm" hidden><p>Remove this photo?</p><div><button type="button" class="is-yes" data-yes>Remove</button><button type="button" data-no>Keep</button></div></div>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 mt-3 js-only {{ $photos->count() > 1 ? '' : 'hidden' }}" data-sort-hint>Drag the photos to change their order. The first one is the cover: it shows on the guides and in the trip planner.</p>
        </div>

        {{-- ---------- videos ---------- --}}
        <div data-videos-box>
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h3 class="bf-h3">YouTube videos</h3>
                <p class="text-sm text-slate-500"><span data-video-count>{{ $videos->count() }}</span> of {{ BC::MAX_VIDEOS }}</p>
            </div>
            <div class="bf-vadd js-only">
                <span class="bf-vadd__icon">{!! $svg('yt') !!}</span>
                <input type="url" inputmode="url" class="bf-vadd__input" placeholder="Paste a YouTube link" aria-label="YouTube link" data-video-input autocomplete="off">
                <button type="button" class="d-btn d-btn--ink shrink-0" data-video-add>Add video</button>
            </div>
            <p class="text-sm mt-2 hidden" data-video-msg role="alert"></p>
            <p class="text-xs text-slate-500 mt-2 js-only">On YouTube, press <strong>Share</strong> under the video and copy the link. Public and unlisted videos work, and Shorts too.</p>
            <noscript><p class="text-sm text-slate-600">Adding videos needs JavaScript turned on in your browser.</p></noscript>

            <div class="bf-vids mt-4" data-video-list>
                @foreach($videos as $v)
                    <div class="bf-vid" data-video="{{ $v->id }}">
                        <span class="bf-vid__grip" title="Drag to change the order">{!! $svg('grip') !!}</span>
                        <button type="button" class="bf-vid__thumb {{ $v->vertical ? 'is-short' : '' }}" data-play data-embed="{{ $v->embedUrl() }}" aria-label="Play {{ $v->label($b->name) }}">
                            @if($v->thumbUrl())<img src="{{ $v->thumbUrl() }}" alt="" loading="lazy">@endif
                            <span class="bf-vid__play">{!! $svg('play') !!}</span>
                            @if($v->vertical)<span class="bf-vid__badge">Short</span>@endif
                        </button>
                        <div class="bf-vid__body">
                            <input type="text" class="bf-vid__title" value="{{ $v->title }}" maxlength="200" placeholder="Give it a title" aria-label="Video title" data-vtitle>
                            <p class="text-xs text-slate-500 mt-1">@if($v->channel)By {{ $v->channel }} · @endif<a href="{{ $v->watchUrl() }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline">Open on YouTube</a></p>
                        </div>
                        <button type="button" class="bf-vid__rm" data-remove aria-label="Remove this video">{!! $svg('x') !!}<span>Remove</span></button>
                        <div class="bf-ph__confirm" hidden><p>Remove this video?</p><div><button type="button" class="is-yes" data-yes>Remove</button><button type="button" data-no>Keep</button></div></div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ---------- logo ---------- --}}
        <div class="bf-logo" data-logo-box>
            <div class="bf-logo__img" data-logo-img>
                @if($b->logoUrl())<img src="{{ $b->logoUrl() }}" alt="{{ $b->name }} logo">@else<span>No logo</span>@endif
            </div>
            <div class="min-w-0">
                <h3 class="bf-h3">Logo <span class="font-normal text-slate-500 text-sm">(optional)</span></h3>
                <p class="text-sm text-slate-600 mt-0.5">A square picture works best. It shows beside your name.</p>
                <div class="flex flex-wrap items-center gap-3 mt-3">
                    <label class="d-btn d-btn--ghost !py-1.5 !px-3 text-sm cursor-pointer">
                        <input type="file" name="logo" accept="image/*" class="sr-only" data-logo-input>
                        <span data-logo-label>{{ $b->logo_path ? 'Change the logo' : 'Upload a logo' }}</span>
                    </label>
                    <button type="button" class="text-sm font-semibold text-rose-700 hover:underline {{ $b->logo_path ? '' : 'hidden' }}" data-logo-remove>Remove</button>
                    <noscript>@if($b->logo_path)<label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_logo" value="1" class="rounded"> Remove the logo</label>@endif</noscript>
                </div>
                @error('logo')<p class="bf-err text-rose-600 text-xs mt-2">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="bf-tips">
            <p class="font-bold text-ink-900 mb-1.5">What makes a page people trust</p>
            <ul>
                <li>The front of your place, so people know it when they arrive.</li>
                <li>Inside, your best sellers, the rooms or the view.</li>
                <li>Bright daytime photos. No posters, price lists or text on top.</li>
                <li>A short video (under two minutes) walking through the place.</li>
            </ul>
        </div>
    </div>

    <footer class="bf-panel__foot">
        <button type="button" class="bf-back" data-goto="basics">&larr; Back</button>
        <button type="button" class="d-btn d-btn--coral js-only" data-goto="location">Continue</button>
        <noscript><button type="submit" name="_next" value="location" class="d-btn d-btn--coral">Save and continue</button></noscript>
    </footer>
</section>

<template id="bf-photo-tpl">
    <div class="bf-ph" data-photo="">
        <div class="bf-ph__img"><img src="" alt=""></div>
        <span class="bf-ph__cover">Cover</span>
        <div class="bf-ph__tools">
            <button type="button" class="bf-ib" data-cover title="Make this the cover" aria-label="Make this the cover">{!! $svg('star') !!}</button>
            <button type="button" class="bf-ib" data-remove title="Remove" aria-label="Remove this photo">{!! $svg('x') !!}</button>
        </div>
        <input type="text" class="bf-ph__cap" value="" maxlength="200" placeholder="Add a caption" aria-label="Caption" data-caption>
        <div class="bf-ph__confirm" hidden><p>Remove this photo?</p><div><button type="button" class="is-yes" data-yes>Remove</button><button type="button" data-no>Keep</button></div></div>
        <div class="bf-ph__prog"><span></span></div>
        <div class="bf-ph__err" hidden><p></p><button type="button" data-dismiss>OK</button></div>
    </div>
</template>
<template id="bf-video-tpl">
    <div class="bf-vid" data-video="">
        <span class="bf-vid__grip" title="Drag to change the order">{!! $svg('grip') !!}</span>
        <button type="button" class="bf-vid__thumb" data-play data-embed="" aria-label="Play the video">
            <img src="" alt="" hidden>
            <span class="bf-vid__play">{!! $svg('play') !!}</span>
            <span class="bf-vid__badge" hidden>Short</span>
        </button>
        <div class="bf-vid__body">
            <input type="text" class="bf-vid__title" value="" maxlength="200" placeholder="Give it a title" aria-label="Video title" data-vtitle>
            <p class="text-xs text-slate-500 mt-1"><span data-vchannel></span><a href="" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline" data-vwatch>Open on YouTube</a></p>
        </div>
        <button type="button" class="bf-vid__rm" data-remove aria-label="Remove this video">{!! $svg('x') !!}<span>Remove</span></button>
        <div class="bf-ph__confirm" hidden><p>Remove this video?</p><div><button type="button" class="is-yes" data-yes>Remove</button><button type="button" data-no>Keep</button></div></div>
    </div>
</template>
