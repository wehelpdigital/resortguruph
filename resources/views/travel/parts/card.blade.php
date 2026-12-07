<a href="{{ route('travel.show', $slug) }}" class="te-card group">
    <span class="te-card__img"><img{!! \App\Support\Img::attrs($o['hero'], ['sizes' => 'third']) !!} alt="{{ \App\Support\Img::altFor($o['hero']) }}"></span>
    <span class="te-card__body">
        <span class="te-card__kicker">{{ $o['kicker'] }}</span>
        <span class="te-card__title">{{ $o['title'] }}</span>
        <span class="te-card__text">{{ $o['card'] }}</span>
        <span class="te-card__more">Read the guide <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span>
    </span>
</a>
