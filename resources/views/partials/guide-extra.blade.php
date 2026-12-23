{{-- A hand-written section of a keyword guide (App\Support\GuideExtras, database/data/guide_extras.php). Args: $x --}}
<section id="{{ $x['id'] }}" class="gx-sec gx-extra py-14 md:py-20">
    <div class="pk-wrap">
        <p class="pk-eyebrow">{{ $x['eyebrow'] }}</p>
        <h2 class="pk-h2">{{ $x['heading'] }}</h2>
        <p class="gx-extra__intro">{{ $x['intro'] }}</p>
        <ul class="gx-extra__list">
            @foreach($x['items'] as [$name, $text])
                <li><h3>{{ $name }}</h3><p>{{ $text }}</p></li>
            @endforeach
        </ul>
        @foreach($x['tables'] ?? [] as $t)
            <h3 class="gx-extra__h">{{ $t['heading'] }}</h3>
            @if(!empty($t['intro']))<p class="gx-extra__note">{{ $t['intro'] }}</p>@endif
            <div class="gx-extra__scroll">
                <table class="gx-extra__table">
                    <thead><tr>@foreach($t['cols'] as $col)<th scope="col">{{ $col }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($t['rows'] as $row)
                            <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(!empty($t['link']))<p class="gx-extra__note"><a href="{{ url($t['link'][1]) }}">{{ $t['link'][0] }}</a></p>@endif
        @endforeach
        @if(!empty($x['note']))<p class="gx-extra__note">{{ $x['note'] }}</p>@endif
        @if(!empty($x['link']))<p class="gx-extra__note"><a href="{{ url($x['link'][1]) }}">{{ $x['link'][0] }}</a></p>@endif
    </div>
</section>
<style>
    .gx-extra__intro { margin-top: 1rem; max-width: 46rem; font-size: 1.12rem; line-height: 1.7; color: #1e293b; }
    .gx-extra__list { margin-top: 1.75rem; display: flex; flex-wrap: wrap; gap: 1rem; list-style: none; padding: 0; }
    .gx-extra__list li { flex: 1 1 18rem; padding: 1.15rem 1.25rem; border: 1px solid #e3e9f0; border-radius: 1.2rem; background: #fff; }
    .gx-extra__list h3 { font-weight: 800; font-size: 1.05rem; line-height: 1.35; color: #0b1b2b; }
    .gx-extra__list p { margin-top: .4rem; line-height: 1.65; color: #475569; }
    .gx-extra__note { margin-top: 1.1rem; max-width: 46rem; line-height: 1.65; color: #475569; }
    .gx-extra__h { margin-top: 2.25rem; font-weight: 800; font-size: 1.3rem; line-height: 1.3; color: #0b1b2b; }
    .gx-extra__scroll { margin-top: .9rem; overflow-x: auto; border: 1px solid #e3e9f0; border-radius: 1.2rem; background: #fff; }
    .gx-extra__table { width: 100%; min-width: 32rem; border-collapse: collapse; text-align: left; line-height: 1.55; color: #475569; }
    .gx-extra__table th, .gx-extra__table td { padding: .8rem 1.1rem; vertical-align: top; }
    .gx-extra__table th { background: #f6f9fc; font-size: .85rem; font-weight: 800; color: #0b1b2b; }
    .gx-extra__table td { border-top: 1px solid #e3e9f0; }
    .gx-extra__table td:first-child { font-weight: 700; color: #0b1b2b; }
    .gx-extra__note a { font-weight: 700; color: #13669c; text-decoration: underline; }
</style>
