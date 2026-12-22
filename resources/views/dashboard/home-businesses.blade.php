{{-- Overview > Your businesses (business accounts while the free business profiles are open): each business with its next step or its quick actions. --}}
@php
    $todo = ['basics' => 'Add a short and a longer description', 'media' => 'Add a photo or your logo', 'location' => 'Pick your town', 'contact' => 'Add a way to reach you'];
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Not live yet', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden', 'bg-rose-100 text-rose-800']];
    $Str = \Illuminate\Support\Str::class;
@endphp
<section class="d-card p-5">
    <div class="flex items-center justify-between gap-3">
        <h3 class="font-extrabold text-ink-900">Your businesses</h3>
        @if($businesses->isNotEmpty())<a href="{{ route('dashboard.businesses.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">All businesses &rarr;</a>@endif
    </div>
    @if($businesses->isEmpty())
        <div class="mt-4 rounded-xl bg-coral-50 border border-coral-100 p-5 flex flex-wrap items-center gap-4 justify-between">
            <div class="max-w-md">
                <p class="font-bold text-ink-900">Add your business for free</p>
                <p class="mt-1 text-sm text-slate-600">Your own page, shown on the guides for your area and in the trip planner. It takes about ten minutes.</p>
            </div>
            <a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral">Add your business</a>
        </div>
    @else
        <ul class="mt-3 divide-y divide-slate-100">
            @foreach($businesses->take(5) as $b)
                @php
                    [$plabel, $pcls] = $pill[$b->status] ?? $pill['draft'];
                    $l = $left[$b->id] ?? [];
                    $img = $b->coverUrl() ?: $b->logoUrl();
                    $edit = route('dashboard.businesses.edit', $b);
                @endphp
                <li class="py-3.5 flex flex-wrap sm:flex-nowrap items-center gap-4">
                    <a href="{{ $edit }}" class="w-20 h-14 rounded-lg overflow-hidden bg-slate-100 shrink-0 grid place-items-center">
                        @if($img)<img src="{{ $img }}" alt="" class="w-full h-full object-cover">@else<svg class="w-6 h-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="M21 16l-5-5-8 8"/></svg>@endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-ink-900 truncate">{{ $b->name }} <span class="ml-1 align-middle text-[.7rem] font-bold px-2 py-0.5 rounded-full {{ $pcls }}">{{ $plabel }}</span></p>
                        @if($b->status === 'hidden')
                            <p class="text-xs text-rose-700 mt-0.5">Hidden by our team{{ $b->hidden_reason ? ': ' . $b->hidden_reason : '.' }}</p>
                        @elseif($l)
                            <p class="text-xs text-amber-800 mt-0.5">Next: <a href="{{ $edit }}#{{ $l[0] }}" class="font-semibold underline">{{ $todo[$l[0]] ?? 'Finish your page' }}</a> · {{ 4 - count($l) }} of 4 steps done</p>
                        @else
                            <p class="text-xs text-slate-500 mt-0.5">{{ $b->photos_count . ' ' . $Str::plural('photo', $b->photos_count) }} · {{ $b->videos_count . ' ' . $Str::plural('video', $b->videos_count) }} · {{ $b->products_count . ' ' . $Str::plural('product', $b->products_count) }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 text-sm shrink-0">
                        @if($l && $b->status !== 'hidden')
                            <a href="{{ $edit }}#{{ $l[0] }}" class="d-btn d-btn--coral !py-1.5 !px-3">Finish your page</a>
                        @else
                            <a href="{{ $edit }}#media" class="d-btn d-btn--ghost !py-1.5 !px-3">Add photos or videos</a>
                            <a href="{{ $edit }}" class="d-btn d-btn--ink !py-1.5 !px-3">Edit</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
