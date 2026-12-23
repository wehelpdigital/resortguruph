{{-- Extra sections of a keyword guide (App\Support\GuideExtras, database/data/guide_extras.php): places or directions
     as cards, then quick facts. Args: $x (the page's entry). --}}
<section id="extras" class="gx-sec py-10 md:py-14">
    <div class="pk-wrap">
        @foreach($x['sections'] as $s)
            <div class="gxe">
                <p class="pk-eyebrow">{{ $s['eyebrow'] }}</p>
                <h2 class="pk-h2">{{ $s['heading'] }}</h2>
                <p class="gxe-lede">{{ $s['intro'] }}</p>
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
                @if(!empty($s['outro']))<p class="gxe-note">{{ $s['outro'] }}</p>@endif
            </div>
        @endforeach
        @if(!empty($x['facts']))
            <div class="gx-facts gxe-facts">
                <div class="gx-facts__head"><h2 class="font-display font-extrabold text-ink-900 text-xl sm:text-2xl tracking-tight">{{ $x['facts_heading'] }}</h2></div>
                <div class="gx-facts__grid {{ count($x['facts']) % 2 ? 'gx-facts__grid--odd' : '' }}">
                    @foreach($x['facts'] as $label => $value)
                        <div class="gx-fact" style="--c:#13669c">
                            <div class="min-w-0">
                                <p class="gx-fact__label">{{ $label }}</p>
                                <p class="gx-fact__big">{{ $value }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        <p class="gxe-checked">Checked {{ $x['checked'] }}.</p>
    </div>
</section>
<style>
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
    .gxe-facts { margin-top: 2.25rem; }
    .gxe-checked { margin-top: 1rem; font-size: .8rem; color: #64748b; }
</style>
