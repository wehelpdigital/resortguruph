{{-- a search result or suggestion with an add button; data-payload is what gets posted --}}
@php $payload = array_intersect_key($r, array_flip(['kind', 'title', 'place', 'province', 'url', 'image', 'source_type', 'source_id'])); @endphp
<div class="flex gap-3 items-start rounded-xl border border-slate-200 p-2.5" data-result="{{ json_encode($payload, JSON_UNESCAPED_SLASHES) }}">
    <span class="w-12 h-12 rounded-lg overflow-hidden shrink-0 bg-gradient-to-br from-brand-50 to-sand-100">@if(!empty($r['image']))<img src="{{ $r['image'] }}" alt="" class="w-full h-full object-cover" loading="lazy">@endif</span>
    <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold text-ink-900 leading-snug">{{ $r['title'] }}</p>
        <p class="text-xs text-slate-500">{{ implode(', ', array_filter([$r['place'] ?? null, $r['province'] ?? null])) }}</p>
    </div>
    <button type="button" class="shrink-0 rounded-lg bg-ink-900 text-white text-xs font-bold px-2.5 py-1.5 hover:bg-ink-700" data-add>Add</button>
</div>
