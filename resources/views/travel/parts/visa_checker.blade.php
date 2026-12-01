{{-- Nationality checker: search + filter over the DFA visa-free list (see TravelEssentialsController::countries). --}}
@php
    $rows = \App\Http\Controllers\TravelEssentialsController::countries();
    $count = array_count_values(array_column($rows, 'kind'));
@endphp
<div class="te-vc" data-te-vc>
    <div class="te-vc__bar">
        <label class="sr-only" for="te-vc-q">Your nationality</label>
        <input id="te-vc-q" type="search" class="te-vc__search" placeholder="Type your country, e.g. Canada" autocomplete="off" data-te-vc-q>
        <div class="te-vc__filters" role="group" aria-label="Filter">
            <button type="button" class="te-vc__f is-on" data-te-vc-f="all">All ({{ count($rows) }})</button>
            <button type="button" class="te-vc__f" data-te-vc-f="free">30 days ({{ $count['free'] ?? 0 }})</button>
            <button type="button" class="te-vc__f" data-te-vc-f="long">59 days ({{ $count['long'] ?? 0 }})</button>
            <button type="button" class="te-vc__f" data-te-vc-f="cond">Special rules ({{ $count['cond'] ?? 0 }})</button>
            <button type="button" class="te-vc__f" data-te-vc-f="visa">Visa required ({{ $count['visa'] ?? 0 }})</button>
        </div>
    </div>
    <div class="te-vc__list">
        @foreach($rows as $r)
            <div class="te-vc__row" data-te-vc-row data-name="{{ $r['name'] }}" data-kind="{{ $r['kind'] }}">
                <span class="te-vc__c">{{ $r['name'] }}@if($r['note'])<small class="te-vc__n">{{ $r['note'] }}</small>@endif</span>
                <span class="te-vc__s te-vc__s--{{ $r['kind'] }}">{{ $r['label'] }}</span>
            </div>
        @endforeach
        <p class="te-vc__empty" data-te-vc-empty hidden>No match. Try the country's short name, or check the DFA list linked under Sources.</p>
    </div>
    <p class="te-vc__foot">* Special conditions apply: see "Special rules for India, China, Taiwan, Hong Kong and Macau" below. Stays in this list are for visa-free entry with a passport valid six months past your stay and a return or onward ticket. Source: DFA visa policy, checked {{ \Carbon\Carbon::parse($g['checked'])->format('F j, Y') }}.</p>
</div>
