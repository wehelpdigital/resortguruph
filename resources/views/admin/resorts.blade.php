@extends('admin.layout')
@section('title', 'Resort reviews')
@section('heading', 'Resort reviews')

@section('content')
<div class="flex flex-wrap gap-2">
    @foreach(['pending_review' => 'Waiting for review', 'published' => 'Published', 'draft' => 'Drafts', 'suspended' => 'Suspended', 'all' => 'All'] as $k => $label)
        <a href="{{ route('admin.resorts', ['status' => $k]) }}" class="a-btn {{ $status === $k ? 'a-btn--ink' : 'a-btn--ghost' }}">{{ $label }} <span class="opacity-70">{{ $k === 'all' ? $counts->sum() : ($counts[$k] ?? 0) }}</span></a>
    @endforeach
</div>
<div class="a-card mt-5 overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Resort</th><th>Owner</th><th>Status</th><th>Updated</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
            @forelse($resorts as $r)
                @php $o = $owners[$r->owner_id] ?? null; @endphp
                <tr>
                    <td><span class="font-semibold text-ink-900">{{ $r->name }}</span><div class="text-xs text-slate-500">{{ implode(', ', array_filter([$r->city, $r->province])) }}</div>@if($r->tagline)<div class="text-xs text-slate-600 mt-0.5">{{ \Illuminate\Support\Str::limit($r->tagline, 90) }}</div>@endif</td>
                    <td>@if($o)<a href="{{ route('admin.accounts.show', $o) }}" class="hover:underline">{{ $o->name }}</a><div class="text-xs text-slate-500">{{ $o->email }}</div>@endif</td>
                    <td><span class="a-pill bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $r->status) }}</span></td>
                    <td class="text-xs text-slate-500">{{ $r->updated_at?->diffForHumans() }}</td>
                    <td class="text-right whitespace-nowrap">
                        @if($r->status === 'published')<a href="{{ route('resort.show', $r->slug) }}" target="_blank" class="a-btn a-btn--ghost">View</a>@endif
                        @foreach(['published' => ['Publish', 'a-btn--ok'], 'draft' => ['Send back', 'a-btn--ghost'], 'suspended' => ['Suspend', 'a-btn--warn']] as $to => [$label, $cls])
                            @continue($r->status === $to)
                            <form action="{{ route('admin.resorts.status', $r) }}" method="POST" class="inline" onsubmit="return confirm('{{ $label }} &quot;{{ addslashes($r->name) }}&quot;?')">@csrf @method('PUT')<input type="hidden" name="status" value="{{ $to }}"><button class="a-btn {{ $cls }}">{{ $label }}</button></form>
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-slate-500">Nothing here.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $resorts->links() }}</div>
@endsection
