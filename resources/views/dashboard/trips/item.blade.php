@php
    $pt = ($points ?? [])[$it->id] ?? null;
    $kindLabel = \App\Models\RgTripItem::KINDS[$it->kind] ?? 'Place';
    $tone = ['place' => 'bg-brand-50 text-brand-700', 'guide' => 'bg-indigo-50 text-indigo-700', 'food' => 'bg-amber-50 text-amber-800', 'eat' => 'bg-orange-50 text-orange-800', 'stay' => 'bg-emerald-50 text-emerald-700', 'festival' => 'bg-rose-50 text-rose-700', 'note' => 'bg-slate-100 text-slate-600'][$it->kind] ?? 'bg-slate-100 text-slate-600';
@endphp
<li class="rounded-xl border border-slate-200 bg-white p-2.5 flex gap-3 items-start hover:border-slate-300" data-item="{{ $it->id }}" data-map="{{ $it->kind === 'note' ? '' : $it->mapQuery() }}" data-kind="{{ $it->kind }}" data-ll="{{ $pt ? implode(',', $pt['ll']) : '' }}" data-isl="{{ $pt['i'] ?? '' }}" data-visit="{{ $pt['visit'] ?? 0 }}" data-usual="{{ $pt['usual'] ?? ($pt['visit'] ?? 0) }}" data-town="{{ $pt['place'] ?? '' }}"
    data-update="{{ route('dashboard.trips.items.update', [$trip, $it]) }}" data-delete="{{ route('dashboard.trips.items.destroy', [$trip, $it]) }}">
    <span class="cursor-grab active:cursor-grabbing text-slate-300 hover:text-slate-500 pt-5 select-none" data-handle title="Drag to move" aria-hidden="true">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
    </span>
    <span class="w-16 h-16 rounded-lg overflow-hidden shrink-0 bg-gradient-to-br from-brand-50 to-sand-100 grid place-items-center text-brand-300">
        @if($it->image)<img src="{{ $it->image }}" alt="" class="w-full h-full object-cover" loading="lazy">@else
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $it->kind === 'note' ? '<path d="M4 4h16v12l-4 4H4z"/><path d="M16 20v-4h4"/>' : '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>' !!}</svg>
        @endif
    </span>
    <div class="min-w-0 flex-1">
        <div class="tp-leg" data-leg hidden></div>
        <div class="flex flex-wrap items-center gap-2">
            <input value="{{ $it->time_label }}" placeholder="Time" maxlength="40" data-field="time_label" class="w-24 rounded-md border-transparent hover:border-slate-200 focus:border-brand-400 px-1.5 py-0.5 text-xs font-semibold text-coral-600 placeholder:text-slate-300 placeholder:font-normal">
            <span class="rounded-full px-2 py-0.5 text-[.68rem] font-bold {{ $tone }}">{{ $kindLabel }}</span>
            @if($pt && !in_array($it->kind, ['note', 'stay', 'food'], true))
                @php
                    $usual = (int) ($pt['usual'] ?? $pt['visit']);
                    $fmt = fn ($m) => $m < 60 ? $m . ' min' : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '');
                    $opts = [15, 30, 45, 60, 90, 120, 150, 180, 240, 300, 360, 480, 600];
                    if ($it->visit_minutes && !in_array((int) $it->visit_minutes, $opts, true)) { $opts[] = (int) $it->visit_minutes; sort($opts); }
                @endphp
                <label class="tp-dur" title="How long you plan to stay; the day's hours use it">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <select data-field="visit_minutes" aria-label="Time at {{ $it->title }}">
                        <option value="">{{ $fmt($usual) }} (usual)</option>
                        @foreach($opts as $m)<option value="{{ $m }}" @selected((int) $it->visit_minutes === $m)>{{ $fmt($m) }} there</option>@endforeach
                    </select>
                </label>
            @endif
        </div>
        <p class="mt-0.5 font-semibold text-ink-900 leading-snug">{{ $it->title }}</p>
        @if($it->place || $it->province)<p class="text-xs text-slate-500">{{ implode(', ', array_filter([$it->place, $it->province])) }}</p>@endif
        @if(in_array($it->kind, ['food', 'eat', 'festival'], true) && $it->note)<p class="mt-0.5 text-xs text-amber-800">{{ $it->note }}</p>@endif
        <details class="mt-1 group/n" @if($it->note && !in_array($it->kind, ['food', 'eat', 'festival'], true)) open @endif>
            <summary class="text-xs font-semibold text-slate-500 hover:text-ink-900 cursor-pointer list-none">{{ $it->note ? (in_array($it->kind, ['food', 'eat', 'festival'], true) ? 'Edit note' : 'Note') : '+ Add a note' }}</summary>
            <textarea rows="2" maxlength="1000" data-field="note" class="mt-1 w-full rounded-lg border-slate-200 text-sm" placeholder="Tickets, timing, who to call">{{ $it->note }}</textarea>
        </details>
        <div class="mt-1 flex flex-wrap gap-3 text-xs font-semibold">
            @if($it->url)<a href="{{ $it->url }}" target="_blank" class="text-brand-700 hover:underline">Guide</a>@endif
            @if($it->kind !== 'note')<a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($it->mapQuery()) }}" target="_blank" rel="noopener nofollow" class="text-brand-700 hover:underline">Map</a>@endif
        </div>
    </div>
    <button type="button" class="text-slate-300 hover:text-rose-600 p-1" data-remove title="Remove" aria-label="Remove {{ $it->title }}">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
</li>
