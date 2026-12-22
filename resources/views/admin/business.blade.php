@extends('admin.layout')
@section('title', $b->name)
@section('heading', $b->name)

@section('content')
@php
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Draft', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden', 'bg-rose-100 text-rose-800']];
    [$pl, $pc] = $pill[$b->status] ?? $pill['draft'];
    $t = $report['totals'];
    $daily = $report['daily'];
    $max = max(1, max(array_map(fn ($d) => max($d['impressions'], $d['page_views']), $daily)));
@endphp
<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('admin.businesses') }}" class="a-btn a-btn--ghost">&#8592; All businesses</a>
    <span class="a-pill {{ $pc }}">{{ $pl }}</span>
    <span class="text-sm text-slate-600">{{ $b->typeLabel() }}@if($b->placeLabel()) · {{ $b->placeLabel() }}@endif</span>
    <span class="flex-1"></span>
    <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="a-btn a-btn--ghost">{{ $b->status === 'published' ? 'View page' : 'Preview' }}</a>
    <form method="POST" action="{{ route('admin.businesses.place', $b) }}" class="inline">@csrf<button class="a-btn a-btn--ghost">Check and place again</button></form>
    @if($b->status === 'hidden')
        <form method="POST" action="{{ route('admin.businesses.visibility', $b) }}" class="inline">@csrf @method('PUT')<input type="hidden" name="action" value="show"><button class="a-btn a-btn--ok">Show again</button></form>
    @else
        <button type="button" class="a-btn a-btn--warn" data-open="hideModal">Hide</button>
    @endif
</div>

@if($b->status === 'hidden')
    <div class="mb-5 p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 text-sm">Hidden {{ $b->hidden_at?->diffForHumans() }}{{ $b->hidden_reason ? ': ' . $b->hidden_reason : '.' }} The owner sees this reason.</div>
@endif

<div class="grid xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2 space-y-5">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            @foreach([['Shown', $t['impressions']], ['Clicks', $t['clicks']], ['Click rate', $t['ctr'] . '%'], ['Page views', $t['page_views']], ['Contacts', $t['contacts']]] as [$l, $v])
                <div class="a-card p-4"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $l }}</p><p class="text-xl font-extrabold text-ink-900 mt-1">{{ is_int($v) ? number_format($v) : $v }}</p></div>
            @endforeach
        </div>
        <div class="a-card p-4">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Last 30 days: shown (light) and page views (dark)</p>
            <div class="flex items-end gap-[2px] h-28 border-b border-slate-200">
                @foreach($daily as $day => $v)
                    <div class="flex-1 h-full flex items-end gap-px" title="{{ $day }}: shown {{ $v['impressions'] }}, clicks {{ $v['clicks'] }}, page views {{ $v['page_views'] }}">
                        <div class="flex-1 bg-sky-200 rounded-t-sm" style="height: {{ $v['impressions'] ? max(2, round($v['impressions'] / $max * 100)) : 0 }}%"></div>
                        <div class="flex-1 bg-[#13263a] rounded-t-sm" style="height: {{ $v['page_views'] ? max(2, round($v['page_views'] / $max * 100)) : 0 }}%"></div>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 mt-2">Contacts: calls {{ $t['contact_call'] }}, Facebook and Messenger {{ $t['contact_facebook'] }}, website {{ $t['contact_website'] }}, directions {{ $t['contact_directions'] }}, email {{ $t['contact_email'] }}. Added to trips: {{ $t['trip_adds'] }}.</p>
        </div>

        <div class="a-card overflow-x-auto">
            <div class="px-4 pt-4"><h2 class="font-bold text-ink-900">Placements</h2><p class="text-xs text-slate-500">{{ ['ai' => 'Picked by the AI', 'rules' => 'Picked by distance and type (no AI key or the AI failed)'][$b->placement_source] ?? 'Not placed yet' }}@if($b->placed_at) · {{ $b->placed_at->diffForHumans() }}@endif</p></div>
            <table class="a-table mt-2">
                <thead><tr><th>Where</th><th>Score</th><th>Why</th><th class="text-right">Shown / clicks</th><th></th></tr></thead>
                <tbody>
                    @forelse($placements as $p)
                        @php $s = $byPage['page:' . $p->page_id] ?? null; @endphp
                        <tr class="{{ $p->status !== 'active' ? 'opacity-50' : '' }}">
                            <td>@if($p->page_slug)<a href="{{ url('/' . $p->page_slug) }}" target="_blank" class="font-semibold hover:underline">{{ $p->label }}</a>@else<span class="font-semibold">{{ $p->label }}</span>@endif
                                <div class="text-xs text-slate-500">{{ $p->target_type === 'page' ? 'Guide' : 'Trip builder' }}@if($p->distance_km !== null) · {{ number_format($p->distance_km, 1) }} km @endif· {{ $p->source }}</div></td>
                            <td class="font-bold">{{ $p->score }}</td>
                            <td class="text-sm text-slate-700">{{ $p->reason }}</td>
                            <td class="text-right text-sm whitespace-nowrap">@if($p->target_type === 'page'){{ number_format($s['impressions'] ?? 0) }} / {{ number_format($s['clicks'] ?? 0) }}@endif</td>
                            <td class="text-right whitespace-nowrap">
                                @if($p->status === 'active')
                                    <button type="button" class="a-btn a-btn--warn" data-open="rmModal" data-action="{{ route('admin.businesses.placements.remove', [$b, $p]) }}" data-label="{{ $p->label }}">Remove</button>
                                @else
                                    <span class="text-xs text-rose-700">Removed {{ $p->removed_at?->diffForHumans() }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-slate-600">No placements. {{ $b->status === 'published' ? 'Use "Check and place again".' : 'It is placed once it is live.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($b->trip_reason)<p class="px-4 pb-4 text-xs text-slate-600">Trip builder: {{ $b->trip_reason }}</p>@endif
        </div>

        <div class="a-card p-4">
            <h2 class="font-bold text-ink-900 mb-2">About</h2>
            @if($b->short_description)<p class="text-sm font-semibold text-ink-900 mb-2">{{ $b->short_description }}</p>@endif
            <div class="text-sm text-slate-700 whitespace-pre-line">{{ $b->description ?: 'No description yet.' }}</div>
            @if($b->products->isNotEmpty())
                <h3 class="font-bold text-ink-900 mt-4 mb-2 text-sm">Products and services ({{ $b->products->count() }})</h3>
                <ul class="text-sm text-slate-700 space-y-1">
                    @foreach($b->products->take(30) as $p)<li><span class="font-semibold">{{ $p->name }}</span>@if($p->price !== null) · ₱{{ number_format((float) $p->price, 2) }} {{ $p->price_note }}@endif @if($p->description)<span class="text-slate-500">· {{ \Illuminate\Support\Str::limit($p->description, 120) }}</span>@endif</li>@endforeach
                </ul>
            @endif
            @if($b->photos->isNotEmpty())
                <div class="grid grid-cols-4 md:grid-cols-6 gap-2 mt-4">
                    @foreach($b->photos as $ph)<a href="{{ $ph->url() }}" target="_blank" class="block aspect-square rounded-lg overflow-hidden bg-slate-100"><img src="{{ $ph->url() }}" alt="{{ $ph->caption ?: $b->name }}" class="w-full h-full object-cover"></a>@endforeach
                </div>
            @endif
            @if($b->videos->isNotEmpty())
                <h3 class="font-bold text-ink-900 mt-4 mb-2 text-sm">Videos ({{ $b->videos->count() }})</h3>
                <ul class="grid sm:grid-cols-2 gap-2">
                    @foreach($b->videos as $v)
                        <li class="flex items-center gap-3 rounded-lg border border-slate-200 p-2">
                            <a href="{{ $v->watchUrl() }}" target="_blank" rel="noopener" class="w-24 aspect-video rounded overflow-hidden bg-slate-800 shrink-0">@if($v->thumbUrl())<img src="{{ $v->thumbUrl() }}" alt="" class="w-full h-full object-cover">@endif</a>
                            <div class="min-w-0 text-sm"><a href="{{ $v->watchUrl() }}" target="_blank" rel="noopener" class="font-semibold text-ink-900 hover:underline line-clamp-2">{{ $v->label($b->name) }}</a><p class="text-xs text-slate-500">{{ $v->channel ?: 'YouTube' }}{{ $v->vertical ? ' · Short' : '' }}</p></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="space-y-5">
        <div class="a-card p-4 text-sm space-y-1.5">
            <h2 class="font-bold text-ink-900 mb-1">Owner</h2>
            @if($b->owner)<p><a href="{{ route('admin.accounts.show', $b->owner->id) }}" class="font-semibold hover:underline">{{ $b->owner->name }}</a></p><p class="text-slate-600">{{ $b->owner->email }}</p>@endif
            <p class="text-xs text-slate-500">Added {{ $b->created_at?->format('M j, Y') }} · updated {{ $b->updated_at?->diffForHumans() }}@if($b->published_at) · live since {{ $b->published_at->format('M j, Y') }}@endif</p>
        </div>
        <div class="a-card p-4 text-sm space-y-1">
            <h2 class="font-bold text-ink-900 mb-1">Contact on the page</h2>
            @foreach(['Phone' => $b->phone, 'Email' => $b->email, 'Website' => $b->website, 'Facebook' => $b->facebook, 'Messenger' => $b->messenger, 'Address' => trim(implode(', ', array_filter([$b->address, $b->barangay]))), 'Map pin' => $b->lat ? $b->lat . ', ' . $b->lng : null] as $l => $v)
                @if($v)<p><span class="text-slate-500">{{ $l }}:</span> <span class="break-all">{{ $v }}</span></p>@endif
            @endforeach
        </div>
        <div class="a-card p-4 text-sm">
            <h2 class="font-bold text-ink-900 mb-1">Check</h2>
            <p class="text-xs text-slate-500 mb-2">{{ $b->check_status ?: 'not run' }}@if($b->checked_at) · {{ $b->checked_at->diffForHumans() }}@endif</p>
            @foreach($notes['missing'] as $m)<p class="text-amber-800">Missing: {{ $m }}</p>@endforeach
            @foreach($notes['problems'] as $m)<p class="text-rose-800">Problem: {{ $m }}</p>@endforeach
            @if(is_array($ai))<p class="mt-2 text-slate-700"><span class="font-semibold">AI:</span> {{ !empty($ai['ok']) ? 'looks fine' : 'flagged' }}@if(!empty($ai['reasons'])), {{ implode(' ', (array) $ai['reasons']) }}@endif</p>@endif
            @if(!$notes['missing'] && !$notes['problems'] && !is_array($ai))<p class="text-slate-600">Nothing to fix.</p>@endif
        </div>
    </div>
</div>

{{-- in-page dialogs (no browser confirm) --}}
<div id="hideModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true">
    <form method="POST" action="{{ route('admin.businesses.visibility', $b) }}" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        @csrf @method('PUT')
        <input type="hidden" name="action" value="hide">
        <h3 class="font-bold text-lg text-ink-900 mb-2">Hide {{ $b->name }}?</h3>
        <p class="text-sm text-slate-700 mb-3">It comes off the site, the guides and the trip builder at once. The owner keeps the business in the dashboard and sees the reason below.</p>
        <label class="block text-xs font-bold text-slate-500 mb-1" for="hideReason">Reason for the owner</label>
        <input id="hideReason" type="text" name="reason" maxlength="255" class="w-full rounded-lg border-slate-300 text-sm" placeholder="e.g. the photos are not of this business">
        <div class="flex justify-end gap-2 mt-5"><button type="button" class="a-btn a-btn--ghost" data-close>Cancel</button><button class="a-btn a-btn--ink">Hide it</button></div>
    </form>
</div>
<div id="rmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true">
    <form method="POST" action="" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        @csrf @method('DELETE')
        <h3 class="font-bold text-lg text-ink-900 mb-2">Remove this placement?</h3>
        <p class="text-sm text-slate-700 mb-1" data-rm-label></p>
        <p class="text-sm text-slate-600">The business stops showing there, and the nightly placement run keeps it removed.</p>
        <div class="flex justify-end gap-2 mt-5"><button type="button" class="a-btn a-btn--ghost" data-close>Cancel</button><button class="a-btn a-btn--ink">Remove</button></div>
    </form>
</div>
<script>
(function () {
    function open(m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    function shut(m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    document.querySelectorAll('[data-open]').forEach(function (b) {
        b.addEventListener('click', function () {
            var m = document.getElementById(b.getAttribute('data-open'));
            if (b.dataset.action) { m.querySelector('form').setAttribute('action', b.dataset.action); m.querySelector('[data-rm-label]').textContent = b.dataset.label || ''; }
            open(m);
        });
    });
    document.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { shut(b.closest('[role=dialog]')); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.querySelectorAll('[role=dialog]').forEach(shut); });
})();
</script>
@endsection
