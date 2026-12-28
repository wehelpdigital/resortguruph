{{-- The photo of a quick answer near the top of a page, with its credit. Args: $ph (src, alt, credit, credit_url,
     and 'main' => true when it is the page's largest photo at the top). --}}
<figure style="margin:1.25rem 0 0;max-width:48rem">
    {!! \App\Support\Img::tag($ph['src'], $ph['alt'], ['sizes' => 'content', 'lazy' => false, 'priority' => !empty($ph['main']), 'attrs' => 'style="display:block;width:100%;height:auto;max-height:24rem;object-fit:cover;border-radius:1.1rem"']) !!}
    <figcaption style="margin-top:.45rem;font-size:.78rem;line-height:1.45;color:#64748b">{{ $ph['alt'] }}. @if(!empty($ph['credit_url']))<a href="{{ $ph['credit_url'] }}" target="_blank" rel="nofollow noopener" style="text-decoration:underline">{{ $ph['credit'] }}</a>@else{{ $ph['credit'] }}@endif</figcaption>
</figure>
