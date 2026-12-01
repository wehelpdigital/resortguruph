@extends('admin.layout')
@section('title', 'Content coverage')
@section('heading', 'Content coverage')

@section('content')
@php
    $tot = ['towns' => array_sum(array_column($rows, 'towns')), 'researched' => array_sum(array_column($rows, 'researched')), 'guides' => array_sum(array_column($rows, 'guides')), 'pages' => count(array_filter(array_column($rows, 'page')))];
@endphp
<div class="grid gap-4 sm:grid-cols-4">
    @foreach([['Towns and cities', $tot['towns']], ['Researched', $tot['researched']], ['Town guides live', $tot['guides']], ['Province pages', $tot['pages']]] as [$l, $v])
        <div class="a-card p-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $l }}</p><p class="mt-2 text-3xl font-extrabold text-ink-900">{{ number_format($v) }}</p></div>
    @endforeach
</div>
<p class="mt-4 text-sm text-slate-600">A town gets a guide once at least two of its spots have a checked, freely licensed photo. Research and photo rounds run from <code>tools/destination-research</code>.</p>
<div class="a-card mt-4 overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Province</th><th>Towns</th><th>Researched</th><th>Town guides</th><th>Coverage</th><th>Province page</th></tr></thead>
        <tbody>
            @foreach($rows as $r)
                @php $pct = $r['towns'] ? round($r['guides'] / $r['towns'] * 100) : 0; @endphp
                <tr>
                    <td class="font-semibold text-ink-900">{{ $r['province'] }}</td>
                    <td>{{ $r['towns'] }}</td>
                    <td>{{ $r['researched'] }}</td>
                    <td>{{ $r['guides'] }}</td>
                    <td class="w-40"><div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-[#217db6]" style="width: {{ $pct }}%"></div></div><span class="text-xs text-slate-500">{{ $pct }}%</span></td>
                    <td>@if($r['page'])<a href="{{ url($r['page']) }}" target="_blank" class="text-brand-700 hover:underline text-sm">View</a>@else<span class="text-xs text-slate-400">Not yet</span>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
