{{-- Destination guides for the place a blog post or a fiesta is about, from App\Support\GuideLinks.
     Params: $guides (list of ['url', 'label']), $heading, $intro (both optional). Text links only, so
     town guide, province guide and story pages link to each other. --}}
@if(!empty($guides))
<section class="mt-12 pk-card sm:p-6 rg-guide-links" data-pk-notoc>
    <p class="pk-eyebrow">Plan the trip</p>
    <h2 class="pk-h2 !text-2xl sm:!text-3xl !mt-1 !mb-0">{{ $heading ?? 'Guides to the places in this story' }}</h2>
    @if(!empty($intro))<p class="text-slate-600 !mt-2 !mb-0 text-base">{{ $intro }}</p>@endif
    <ul class="rg-guide-links__list">
        @foreach($guides as $g)
            <li><a href="{{ $g['url'] }}">{{ $g['label'] }}<span aria-hidden="true"> &rarr;</span></a></li>
        @endforeach
    </ul>
</section>
@once
@push('head')
<style>
    /* guide links band (partials/guide-links), shown on blog posts and fiesta pages */
    .rg-guide-links__list { list-style: none !important; margin: 1rem 0 0 !important; padding: 0 !important; display: grid; gap: .5rem; }
    @media (min-width: 640px) { .rg-guide-links__list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .rg-guide-links__list li { margin: 0 !important; padding: 0 !important; }
    .rg-guide-links__list li::before, .rg-guide-links__list li::marker { content: none !important; }
    .rg-guide-links__list a { display: block; padding: .7rem .95rem; border-radius: .9rem; background: #f1f7fb; color: #0e4f7a !important; font-weight: 700; font-size: .98rem; line-height: 1.35; text-decoration: none !important; }
    .rg-guide-links__list a:hover { background: #e2eff8; color: #0b3d5e !important; }
</style>
@endpush
@endonce
@endif
