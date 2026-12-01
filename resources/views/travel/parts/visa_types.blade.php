<div class="te-vt">
    @foreach($g['types'][$sec['group']] ?? [] as [$code, $name, $for, $needs, $where, $valid])
        <div class="te-vt__item">
            <div class="te-vt__head"><span class="te-vt__code">{{ $code }}</span><span class="te-vt__name">{{ $name }}</span></div>
            <p class="te-vt__for">{{ $for }}</p>
            <div class="te-vt__meta">
                <span><b>You need:</b> {{ $needs }}</span>
                <span><b>Apply at:</b> {{ $where }}</span>
                <span><b>Valid for:</b> {{ $valid }}</span>
            </div>
        </div>
    @endforeach
</div>
