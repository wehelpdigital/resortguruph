@if($reads->isNotEmpty())
<section class="mt-16" data-pk-notoc>
    <p class="pk-eyebrow">From the blog</p>
    <h2 class="pk-h2">More practical reads</h2>
    <div class="te-cards mt-8">
        @foreach($reads as $r)
            <a href="{{ route('blog.show', $r->slug) }}" class="te-card group">
                <span class="te-card__img">@if($r->cover_path)<img{!! \App\Support\Img::attrs('/storage/' . ltrim($r->cover_path, '/'), ['sizes' => 'third']) !!} alt="{{ \App\Support\Img::altFor('/storage/' . ltrim($r->cover_path, '/')) ?: $r->title }}">@endif</span>
                <span class="te-card__body">
                    <span class="te-card__kicker">Travel story</span>
                    <span class="te-card__title">{{ $r->title }}</span>
                    @if($r->excerpt)<span class="te-card__text">{{ \Illuminate\Support\Str::limit($r->excerpt, 120) }}</span>@endif
                    <span class="te-card__more">Read <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span>
                </span>
            </a>
        @endforeach
    </div>
</section>
@endif
