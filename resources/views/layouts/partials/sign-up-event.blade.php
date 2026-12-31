{{-- GA4 sign_up, once, on the first page after a new account (flashed by RegisterController and GoogleController).
     In both layouts: that page can be the dashboard or the guide the visitor came from. After SiteTags::headScripts(). --}}
@if(session('signed_up'))
    <script>if (window.rgGtag) rgGtag('sign_up', { method: @json(session('signed_up')) }); else if (window.gtag) gtag('event', 'sign_up', { method: @json(session('signed_up')) });</script>
@endif
