{{-- Phrase tables by topic, with topic tabs (all topics stay in the page for search and print). --}}
@php $topics = $g['phrases'] ?? []; @endphp
<div class="te-phr" data-te-tabs>
    <div class="te-tabs" role="tablist" aria-label="Phrase topics">
        @foreach(array_keys($topics) as $i => $t)
            <button type="button" role="tab" class="te-tab {{ $i === 0 ? 'is-on' : '' }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" data-te-tab="{{ \Illuminate\Support\Str::slug($t) }}">{{ $t }}</button>
        @endforeach
    </div>
    @foreach($topics as $t => $rows)
        <div class="te-panel {{ $loop->first ? 'is-on' : '' }}" role="tabpanel" data-te-panel="{{ \Illuminate\Support\Str::slug($t) }}">
            <table class="te-table">
                <thead><tr><th scope="col">English</th><th scope="col">Tagalog</th><th scope="col">Bisaya (Cebuano)</th></tr></thead>
                <tbody>
                    @foreach($rows as [$en, $tl, $ceb])
                        <tr><th scope="row">{{ $en }}</th><td lang="tl">{{ $tl }}</td><td lang="ceb">{{ $ceb }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    @if(!empty($g['phrase_note']))<p class="te-note">{{ $g['phrase_note'] }}</p>@endif
</div>
