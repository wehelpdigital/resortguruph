<div class="te-thanks">
    @foreach($g['thanks'] ?? [] as [$lang, $thanks, $morning, $where])
        <div class="te-thanks__item">
            <p class="te-thanks__lang">{{ $lang }}</p>
            <p class="te-thanks__word">{{ $thanks }}</p>
            <p class="te-thanks__sub"><span>Good morning:</span> {{ $morning }}</p>
            <p class="te-thanks__where">{{ $where }}</p>
        </div>
    @endforeach
</div>
