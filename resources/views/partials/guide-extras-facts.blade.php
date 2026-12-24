{{-- The quick facts box of partials/guide-extras. Args: $x (the page's entry), $first (true: above the sections). --}}
<div class="gx-facts gxe-facts {{ !empty($first) ? 'gxe-facts--first' : '' }}">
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
