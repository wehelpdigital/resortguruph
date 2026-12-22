@extends('layouts.dashboard')

@section('title') My businesses @endsection
@section('heading') My businesses @endsection

@section('header_actions')
    <a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral !py-1.5 !px-3 text-sm">+ Add a business</a>
@endsection

@section('content')
@php
    use App\Http\Controllers\Dashboard\BusinessesController as BC;
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Not live yet', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden', 'bg-rose-100 text-rose-800']];
    $t = $report['totals'] ?? null;
    $todo = ['basics' => 'Add a short and a longer description', 'media' => 'Add a photo or your logo', 'location' => 'Pick your town', 'contact' => 'Add a way to reach you'];
    $required = 4;
    $Str = \Illuminate\Support\Str::class;
@endphp

@if($businesses->isEmpty())
    <div class="d-card p-8 md:p-12 text-center max-w-3xl mx-auto">
        <span class="mx-auto w-14 h-14 rounded-2xl grid place-items-center bg-coral-50 text-coral-600"><svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10v10h16V10"/><path d="M2.5 10 5 4h14l2.5 6z"/><path d="M9.5 20v-5h5v5"/></svg></span>
        <h2 class="mt-4 text-2xl font-extrabold text-ink-900">Put your business on the map for free</h2>
        <p class="mt-2 text-slate-600 max-w-xl mx-auto">Stores, resorts, restaurants, shops and tours get their own page, and we show them on the guides for their area and in the trip planner.</p>
        <a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral mt-6 !px-6 !py-3 text-base">Add your business</a>
        <div class="mt-8 grid sm:grid-cols-3 gap-3 text-left text-sm">
            @foreach([['1', 'Answer three questions', 'Name, type and town.'], ['2', 'Add photos and videos', 'And how to reach you. About ten minutes.'], ['3', 'Go live', 'We check it, then travelers can find you.']] as [$n, $h, $p])
                <div class="rounded-xl bg-slate-50 p-4"><span class="w-6 h-6 rounded-full bg-ink-900 text-white text-xs font-bold grid place-items-center">{{ $n }}</span><p class="mt-2 font-bold text-ink-900">{{ $h }}</p><p class="text-slate-600">{{ $p }}</p></div>
            @endforeach
        </div>
    </div>
@else
    @if($t)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-2">
            @foreach([['Times shown', $t['impressions'], 'On guides, the trip planner and search'], ['Clicks', $t['clicks'], $t['ctr'] . '% of the times shown'], ['Page views', $t['page_views'], 'Your business pages'], ['Contacts', $t['contacts'], 'Calls, messages, website, directions']] as [$label, $n, $sub])
                <div class="d-card p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                    <p class="text-2xl font-extrabold text-ink-900 mt-1">{{ number_format($n) }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $sub }}</p>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 mb-6">Last 30 days, all your businesses. <a href="{{ route('dashboard.businesses.insights') }}" class="text-brand-700 font-semibold hover:underline">Open Insights</a></p>
    @endif

    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($businesses as $b)
            @php
                [$plabel, $pcls] = $pill[$b->status] ?? $pill['draft'];
                $s = $per[$b->id] ?? null;
                $img = $b->coverUrl() ?: $b->logoUrl();
                $l = $left[$b->id] ?? [];
                $done = $required - count($l);
                $edit = route('dashboard.businesses.edit', $b);
            @endphp
            <div class="d-card overflow-hidden flex flex-col">
                <a href="{{ $edit }}#{{ $img ? 'basics' : 'media' }}" class="aspect-[16/9] bg-slate-100 relative block group">
                    @if($img)
                        <img src="{{ $img }}" alt="{{ $b->name }}" class="w-full h-full object-cover">
                    @else
                        <span class="absolute inset-0 grid place-items-center text-center text-sm font-semibold text-slate-500 group-hover:text-brand-700">
                            <span><svg class="w-8 h-8 mx-auto mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="M21 16l-5-5-8 8"/></svg>Add a cover photo</span>
                        </span>
                    @endif
                    <span class="absolute top-3 left-3 text-xs font-bold px-2.5 py-1 rounded-full {{ $pcls }}">{{ $plabel }}</span>
                </a>
                <div class="p-4 flex-1 flex flex-col">
                    <h3 class="font-bold text-ink-900 text-lg leading-snug">{{ $b->name }}</h3>
                    <p class="text-xs text-slate-500 mb-3">{{ $b->typeLabel() }}@if($b->placeLabel()) · {{ $b->placeLabel() }}@endif</p>

                    @if($b->status === 'hidden')
                        <p class="text-sm text-rose-800 bg-rose-50 rounded-lg p-3 mb-4">Hidden by our team{{ $b->hidden_reason ? ': ' . $b->hidden_reason : '.' }}</p>
                    @elseif($l)
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 mb-4">
                            <div class="flex items-baseline justify-between text-sm"><p class="font-bold text-amber-900">{{ $done }} of {{ $required }} steps done</p></div>
                            <div class="h-1.5 rounded-full bg-amber-200/70 mt-2 overflow-hidden"><span class="block h-full bg-amber-500 rounded-full" style="width: {{ round($done / $required * 100) }}%"></span></div>
                            <p class="text-sm text-amber-900 mt-2">Next: <a href="{{ $edit }}#{{ $l[0] }}" class="font-semibold underline">{{ $todo[$l[0]] ?? 'Finish your page' }}</a></p>
                        </div>
                    @else
                        <div class="grid grid-cols-3 gap-2 text-center text-xs mb-4">
                            <div class="rounded-lg bg-slate-50 py-2"><strong class="block text-base text-ink-900">{{ number_format((int) ($s->impressions ?? 0)) }}</strong>shown</div>
                            <div class="rounded-lg bg-slate-50 py-2"><strong class="block text-base text-ink-900">{{ number_format((int) ($s->clicks ?? 0)) }}</strong>clicks</div>
                            <div class="rounded-lg bg-slate-50 py-2"><strong class="block text-base text-ink-900">{{ number_format((int) ($s->page_views ?? 0)) }}</strong>page views</div>
                        </div>
                    @endif

                    <p class="text-xs text-slate-600 mb-4 flex flex-wrap gap-x-3 gap-y-1">
                        <a href="{{ $edit }}#media" class="hover:text-brand-700 hover:underline">{{ $b->photos_count . ' ' . $Str::plural('photo', $b->photos_count) }}</a>
                        <a href="{{ $edit }}#media" class="hover:text-brand-700 hover:underline">{{ $b->videos_count . ' ' . $Str::plural('video', $b->videos_count) }}</a>
                        <a href="{{ $edit }}#products" class="hover:text-brand-700 hover:underline">{{ $b->products_count . ' ' . $Str::plural('product', $b->products_count) }}</a>
                        @if($b->status === 'published')<a href="{{ route('dashboard.businesses.placements', $b) }}" class="hover:text-brand-700 hover:underline">on {{ $b->page_placements . ' ' . $Str::plural('guide', $b->page_placements) }}</a>@endif
                    </p>

                    <div class="mt-auto grid grid-cols-2 gap-2 text-sm">
                        @if($l && $b->status !== 'hidden')
                            <a href="{{ $edit }}#{{ $l[0] }}" class="d-btn d-btn--coral !py-2 col-span-2">Finish your page</a>
                        @else
                            <a href="{{ $edit }}" class="d-btn d-btn--ink !py-2">Edit</a>
                            <a href="{{ $edit }}#media" class="d-btn d-btn--ghost !py-2">Add photos</a>
                        @endif
                        <a href="{{ route('dashboard.businesses.insights', ['business' => $b->id]) }}" class="d-btn d-btn--ghost !py-2">Insights</a>
                        @if($b->status !== 'hidden')
                            <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="d-btn d-btn--ghost !py-2">{{ $b->status === 'published' ? 'View page' : 'Preview' }}</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        <a href="{{ route('dashboard.businesses.create') }}" class="rounded-[1.1rem] border-2 border-dashed border-slate-300 p-8 grid place-items-center text-center text-slate-600 hover:border-brand-400 hover:text-brand-700 min-h-[14rem]">
            <span><span class="block text-3xl leading-none mb-2">+</span><span class="font-semibold">Add another business</span></span>
        </a>
    </div>
@endif
@endsection
