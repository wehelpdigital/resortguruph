@extends('layouts.dashboard')

{{--
    The business editor: a checklist on top, the steps (BusinessesController::STEPS) beside one panel at a time.
    Text fields save with the form (Save and continue / the save bar); photos, the logo and videos save on their
    own (dashboard/businesses/media + script). Without JavaScript every panel shows and the form still saves.
--}}
@php
    use App\Models\RgBusiness;
    use App\Http\Controllers\Dashboard\BusinessesController as BC;
    $b = $business;
    $notes = $notes ?? ['missing' => [], 'problems' => [], 'status' => null];
    $left = $left ?? [];
    $hours = (array) ($b->hours ?? []);
    $amen = old('amenities', $b->amenities ?? []);
    $prov = old('province', $b->province ?? '');
    $townKey = old('town', $b->town_key ? \Illuminate\Support\Str::after($b->town_key, '|') : '');
    $products = old('products') !== null
        ? collect(old('products'))->map(fn ($r) => (object) ['id' => $r['id'] ?? null, 'name' => $r['name'] ?? '', 'description' => $r['description'] ?? '', 'price' => $r['price'] ?? '', 'price_note' => $r['price_note'] ?? '', 'photo_path' => null])
        : $b->products;
    $steps = BC::STEPS;
    $keys = array_keys($steps);
    $required = ['basics', 'media', 'location', 'contact'];
    $stepSub = [
        'basics' => 'Name, type and description',
        'media' => $b->photos->count() . ' ' . \Illuminate\Support\Str::plural('photo', $b->photos->count()) . ' · ' . $b->videos->count() . ' ' . \Illuminate\Support\Str::plural('video', $b->videos->count()),
        'location' => $b->town ?: 'Town and map pin',
        'contact' => 'Phone, Facebook, email',
        'products' => $b->products->count() ? $b->products->count() . ' ' . \Illuminate\Support\Str::plural('item', $b->products->count()) : 'Optional',
        'more' => 'Optional',
    ];
    $todo = [
        'basics' => 'Add a short and a longer description',
        'media' => 'Add a photo or your logo',
        'location' => 'Pick your town',
        'contact' => 'Add a way to reach you',
    ];
    // the step of the first field the last save could not take
    $errMap = ['name' => 'basics', 'type' => 'basics', 'short_description' => 'basics', 'description' => 'basics', 'logo' => 'media', 'photos' => 'media',
        'province' => 'location', 'town' => 'location', 'barangay' => 'location', 'address' => 'location', 'lat' => 'location', 'lng' => 'location',
        'phone' => 'contact', 'email' => 'contact', 'website' => 'contact', 'facebook' => 'contact', 'messenger' => 'contact',
        'products' => 'products', 'hours' => 'more', 'price_range' => 'more', 'amenities' => 'more'];
    $errStep = null;
    foreach ($errors->keys() as $ek) { $root = explode('.', $ek)[0]; if (isset($errMap[$root])) { $errStep = $errMap[$root]; break; } }
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Not live yet', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden by our team', 'bg-rose-100 text-rose-800']];
    [$plabel, $pcls] = $pill[$b->status] ?? $pill['draft'];
    $doneCount = count($required) - count(array_intersect($left, $required));
    $field = 'w-full rounded-xl border-slate-300 focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-ink-900 mb-1';
    $help = 'text-xs text-slate-500 mt-1.5';
    $err = fn ($k) => $errors->has($k) ? '<p class="bf-err text-rose-600 text-xs mt-1">' . e($errors->first($k)) . '</p>' : '';
@endphp

@section('title') Edit {{ $b->name }} @endsection
@section('heading') {{ $b->name }} @endsection

@section('header_actions')
    <a href="{{ route('dashboard.businesses.placements', $b) }}" class="hidden lg:inline-flex d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Where it shows</a>
    @if($b->status !== 'hidden')
        <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="hidden sm:inline-flex d-btn d-btn--ghost !py-1.5 !px-3 text-sm">{{ $b->status === 'published' ? 'View page' : 'Preview' }}</a>
    @endif
@endsection

@push('head')
@include('dashboard.businesses.editor-styles')
@endpush

@section('content')
{{-- ============ status and checklist ============ --}}
<div class="d-card p-5 mb-5" id="bf-status" data-status="{{ $b->status }}">
    <div class="flex flex-wrap items-center gap-3 justify-between">
        <div class="flex items-center gap-3 min-w-0">
            <span class="text-xs font-bold px-2.5 py-1 rounded-full shrink-0 {{ $pcls }}" data-status-pill>{{ $plabel }}</span>
            <p class="text-sm text-slate-700" data-status-text>
                @if($b->status === 'published')
                    Your page is live at <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="text-brand-700 font-semibold hover:underline break-all">{{ \Illuminate\Support\Str::after($b->url(), '://') }}</a>
                @elseif($b->status === 'hidden')
                    Our team hid this business{{ $b->hidden_reason ? ': ' . $b->hidden_reason : '.' }} Contact us if you think this is a mistake.
                @elseif($notes['status'] === 'pending')
                    We are checking it now. It goes live in a minute or two when everything looks right.
                @else
                    It goes live on its own once the checklist is done.
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($b->status !== 'hidden')
                <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="sm:hidden d-btn d-btn--ghost !py-1.5 !px-3 text-sm">{{ $b->status === 'published' ? 'View page' : 'Preview' }}</a>
                <button type="submit" form="bfCheck" class="d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Check again</button>
            @endif
        </div>
    </div>

    <div class="bf-progress mt-4 {{ $b->status === 'published' && !$left ? 'hidden' : '' }}" data-progress>
        <div class="flex items-baseline justify-between gap-3 text-sm">
            <p class="font-bold text-ink-900"><span data-prog-done>{{ $doneCount }}</span> of {{ count($required) }} steps done</p>
            <p class="text-slate-500" data-prog-note>{{ $left ? 'Needed to go live' : 'Everything needed is in' }}</p>
        </div>
        <div class="bf-bar mt-2"><span data-prog-bar style="width: {{ round($doneCount / count($required) * 100) }}%"></span></div>
        <ul class="mt-3 flex flex-wrap gap-2" data-todo>
            @foreach($required as $s)
                <li @if(!in_array($s, $left, true)) hidden @endif data-todo-item="{{ $s }}">
                    <a href="#bf-{{ $s }}" data-goto="{{ $s }}" class="bf-todo">{{ $todo[$s] }} <span aria-hidden="true">&rarr;</span></a>
                </li>
            @endforeach
        </ul>
    </div>

    @if($notes['problems'])
        <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 p-4">
            <p class="font-semibold text-rose-900 mb-2">Please fix</p>
            <ul class="space-y-1 text-sm text-rose-900 list-disc pl-5">@foreach($notes['problems'] as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @endif
</div>
<form id="bfCheck" method="POST" action="{{ route('dashboard.businesses.check', $b) }}" class="hidden">@csrf</form>

<div class="bf-wrap" id="bfEditor" data-open="{{ $errStep }}">
    {{-- ============ steps ============ --}}
    <nav class="bf-nav" aria-label="Steps">
        @foreach($steps as $s => $sl)
            @php $need = in_array($s, $left, true); $opt = !in_array($s, $required, true); @endphp
            <a href="#bf-{{ $s }}" class="bf-step {{ $need ? 'is-need' : ($opt ? 'is-opt' : 'is-done') }}" data-step-link="{{ $s }}">
                <span class="bf-step__mark" aria-hidden="true">
                    <svg class="bf-step__ok" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    <span class="bf-step__n">{{ $loop->iteration }}</span>
                </span>
                <span class="min-w-0">
                    <strong>{{ $sl }}</strong>
                    <small data-step-sub="{{ $s }}">{{ $stepSub[$s] }}</small>
                </span>
                <span class="sr-only" data-step-state>{{ $need ? 'Needed' : ($opt ? 'Optional' : 'Done') }}</span>
            </a>
        @endforeach
        <div class="bf-nav__foot">
            <a href="{{ route('dashboard.businesses.placements', $b) }}">Where it shows</a>
            <a href="{{ route('dashboard.businesses.insights', ['business' => $b->id]) }}">Insights</a>
        </div>
    </nav>

    <form id="bfForm" action="{{ route('dashboard.businesses.update', $b) }}" method="POST" enctype="multipart/form-data" class="bf-panels" novalidate>
        @csrf @method('PUT')
        <input type="hidden" name="_step" value="" data-step-input>

        {{-- ============ 1. basics ============ --}}
        <section class="bf-panel" id="bf-basics" data-panel="basics">
            <header class="bf-panel__head"><p class="bf-kicker">Step 1</p><h2>The basics</h2><p>What travelers see first, on the guides and on your page.</p></header>
            <div class="bf-panel__body grid md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $label }}" for="bf-name">Business name</label>
                    <input id="bf-name" type="text" name="name" maxlength="160" value="{{ old('name', $b->name) }}" class="{{ $field }}" required data-check="basics">
                    {!! $err('name') !!}
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-type">Type of business</label>
                    <select id="bf-type" name="type" class="{{ $field }}" required data-check="basics">
                        @foreach(RgBusiness::TYPES as $k => [$tl])
                            <option value="{{ $k }}" @selected(old('type', $b->type) === $k)>{{ $tl }}</option>
                        @endforeach
                    </select>
                    {!! $err('type') !!}
                </div>
                <div class="md:col-span-2">
                    <label class="{{ $label }}" for="bf-short">Short description</label>
                    <input id="bf-short" type="text" name="short_description" maxlength="200" data-min="20" data-count="bf-short-n" data-check="basics" value="{{ old('short_description', $b->short_description) }}" class="{{ $field }}" placeholder="One line, like: Family-run carinderia near the plaza, known for its lomi and bibingka">
                    <p class="{{ $help }} flex justify-between gap-3"><span>Shown on the cards in the guides and the trip planner.</span><span id="bf-short-n" class="shrink-0"></span></p>
                    {!! $err('short_description') !!}
                </div>
                <div class="md:col-span-2">
                    <label class="{{ $label }}" for="bf-desc">About the business</label>
                    <textarea id="bf-desc" name="description" rows="8" maxlength="5000" data-min="80" data-count="bf-desc-n" data-check="basics" class="{{ $field }}" placeholder="What you offer, what people come back for, how to find you, anything a first-time visitor should know.">{{ old('description', $b->description) }}</textarea>
                    <p class="{{ $help }} flex justify-between gap-3"><span>A few short paragraphs in plain words. Our AI reads this to decide where to recommend you.</span><span id="bf-desc-n" class="shrink-0"></span></p>
                    {!! $err('description') !!}
                    <details class="bf-ideas mt-3">
                        <summary>Not sure what to write?</summary>
                        <ul>
                            <li>What do you sell, cook or offer? Name your best sellers.</li>
                            <li>What makes you different from the place next door?</li>
                            <li>Who comes here: families, groups, divers, students?</li>
                            <li>How do people find you: a landmark, a jeepney stop, parking?</li>
                        </ul>
                    </details>
                </div>
            </div>
            <footer class="bf-panel__foot">
                <span></span>
                <button type="submit" name="_next" value="media" class="d-btn d-btn--coral">Save and continue</button>
            </footer>
        </section>

        {{-- ============ 2. photos and videos ============ --}}
        @include('dashboard.businesses.media')

        {{-- ============ 3. location ============ --}}
        <section class="bf-panel" id="bf-location" data-panel="location">
            <header class="bf-panel__head"><p class="bf-kicker">Step 3</p><h2>Location</h2><p>Decides which guides and trips you show up in.</p></header>
            <div class="bf-panel__body grid md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $label }}" for="bf-prov">Province</label>
                    <select id="bf-prov" name="province" class="{{ $field }}" data-check="location">
                        <option value="">Pick the province</option>
                        @foreach($provinces as $p)<option value="{{ $p }}" @selected($prov === $p)>{{ $p }}</option>@endforeach
                    </select>
                    {!! $err('province') !!}
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-town">Town or city</label>
                    <select id="bf-town" name="town" class="{{ $field }}" data-value="{{ $townKey }}" data-check="location">
                        <option value="">Pick the province first</option>
                    </select>
                    {!! $err('town') !!}
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-brgy">Barangay <span class="font-normal text-slate-500">(optional)</span></label>
                    <input id="bf-brgy" type="text" name="barangay" maxlength="120" value="{{ old('barangay', $b->barangay) }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-addr">Street or landmark <span class="font-normal text-slate-500">(optional)</span></label>
                    <input id="bf-addr" type="text" name="address" maxlength="255" value="{{ old('address', $b->address) }}" class="{{ $field }}" placeholder="e.g. Rizal Street, across the public market">
                </div>
                <div class="md:col-span-2">
                    <p class="{{ $label }}">Map pin <span class="font-normal text-slate-500">(optional, helps people find you)</span></p>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div class="space-y-3">
                            <button type="button" id="bf-locate" class="d-btn d-btn--ghost w-full">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7"/></svg>
                                I am at the business now: use my location
                            </button>
                            <div>
                                <input id="bf-gmaps" type="text" class="{{ $field }}" placeholder="Or paste your Google Maps link">
                                <p class="{{ $help }}">On Google Maps, open your place and copy the link from the address bar.</p>
                            </div>
                            <details class="bf-ideas">
                                <summary>Type the coordinates instead</summary>
                                <div class="grid grid-cols-2 gap-3 mt-2">
                                    <div><label class="text-xs text-slate-600" for="bf-lat">Latitude</label><input id="bf-lat" type="text" name="lat" inputmode="decimal" value="{{ old('lat', $b->lat) }}" class="{{ $field }}" placeholder="15.1601"></div>
                                    <div><label class="text-xs text-slate-600" for="bf-lng">Longitude</label><input id="bf-lng" type="text" name="lng" inputmode="decimal" value="{{ old('lng', $b->lng) }}" class="{{ $field }}" placeholder="119.9793"></div>
                                </div>
                            </details>
                            <p id="bf-pin-msg" class="text-sm text-slate-700" aria-live="polite"></p>
                            <button type="button" id="bf-clearpin" class="text-sm font-semibold text-slate-600 hover:underline">Clear the pin</button>
                            {!! $err('lat') !!}
                        </div>
                        <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50 aspect-[4/3] flex items-center justify-center">
                            <iframe id="bf-map" title="Map preview" class="w-full h-full hidden" loading="lazy"></iframe>
                            <p id="bf-map-empty" class="text-sm text-slate-500 px-6 text-center">The map shows here once the pin is set. Without a pin we use the town center.</p>
                        </div>
                    </div>
                </div>
            </div>
            <footer class="bf-panel__foot">
                <button type="button" class="bf-back" data-goto="media">&larr; Back</button>
                <button type="submit" name="_next" value="contact" class="d-btn d-btn--coral">Save and continue</button>
            </footer>
        </section>

        {{-- ============ 4. contact ============ --}}
        <section class="bf-panel" id="bf-contact" data-panel="contact">
            <header class="bf-panel__head"><p class="bf-kicker">Step 4</p><h2>Contact</h2><p>At least one, so travelers can ask or book. They tap these on your page.</p></header>
            <div class="bf-panel__body grid md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $label }}" for="bf-phone">Phone or mobile</label>
                    <input id="bf-phone" type="tel" name="phone" maxlength="40" value="{{ old('phone', $b->phone) }}" class="{{ $field }}" placeholder="0917 123 4567" data-check="contact">
                    {!! $err('phone') !!}
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-fb">Facebook page</label>
                    <input id="bf-fb" type="text" name="facebook" maxlength="255" value="{{ old('facebook', $b->facebook) }}" class="{{ $field }}" placeholder="facebook.com/yourpage" data-check="contact">
                    {!! $err('facebook') !!}
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-msgr">Messenger</label>
                    <input id="bf-msgr" type="text" name="messenger" maxlength="255" value="{{ old('messenger', $b->messenger) }}" class="{{ $field }}" placeholder="m.me/yourpage" data-check="contact">
                    {!! $err('messenger') !!}
                </div>
                <div>
                    <label class="{{ $label }}" for="bf-email">Email</label>
                    <input id="bf-email" type="email" name="email" maxlength="160" value="{{ old('email', $b->email) }}" class="{{ $field }}" data-check="contact">
                    {!! $err('email') !!}
                </div>
                <div class="md:col-span-2">
                    <label class="{{ $label }}" for="bf-web">Website</label>
                    <input id="bf-web" type="text" name="website" maxlength="255" value="{{ old('website', $b->website) }}" class="{{ $field }}" placeholder="https://" data-check="contact">
                    {!! $err('website') !!}
                </div>
            </div>
            <footer class="bf-panel__foot">
                <button type="button" class="bf-back" data-goto="location">&larr; Back</button>
                <button type="submit" name="_next" value="products" class="d-btn d-btn--coral">Save and continue</button>
            </footer>
        </section>

        {{-- ============ 5. products ============ --}}
        <section class="bf-panel" id="bf-products" data-panel="products">
            <header class="bf-panel__head"><p class="bf-kicker">Step 5 · optional</p><h2>Products and services</h2><p>Dishes, rooms, tours or items you sell. Each can have a photo.</p></header>
            <div class="bf-panel__body">
                <div id="bf-product-list" class="space-y-3">
                    @foreach($products as $i => $p)
                        @include('dashboard.businesses.product-row', ['i' => $i, 'p' => $p])
                    @endforeach
                </div>
                <p id="bf-products-empty" class="rounded-xl border-2 border-dashed border-slate-300 p-6 text-center text-sm text-slate-600 {{ count($products) ? 'hidden' : '' }}">Nothing here yet. Add what people come for: your best dish, a room type, a tour.</p>
                <template id="bf-product-tpl">@include('dashboard.businesses.product-row', ['i' => '__I__', 'p' => null])</template>
                <button type="button" id="bf-addproduct" class="mt-4 d-btn d-btn--ink">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Add a product or service
                </button>
                <p class="{{ $help }} mt-3">Prices are optional. When you add one, the page says prices are set by the business and can change.</p>
                {!! $err('products') !!}
                @foreach($errors->get('products.*') as $msgs)<p class="bf-err text-rose-600 text-xs mt-1">{{ $msgs[0] }}</p>@break @endforeach
            </div>
            <footer class="bf-panel__foot">
                <button type="button" class="bf-back" data-goto="contact">&larr; Back</button>
                <button type="submit" name="_next" value="more" class="d-btn d-btn--coral">Save and continue</button>
            </footer>
        </section>

        {{-- ============ 6. hours and more ============ --}}
        <section class="bf-panel" id="bf-more" data-panel="more">
            <header class="bf-panel__head"><p class="bf-kicker">Step 6 · optional</p><h2>Hours and more</h2><p>Opening hours, price level and what you offer. Leave out what you are not sure of.</p></header>
            <div class="bf-panel__body space-y-7">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <p class="{{ $label }} !mb-0">Opening hours</p>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <button type="button" id="bf-copyhours" class="font-semibold text-brand-700 hover:underline">Copy Monday to every day</button>
                            <button type="button" id="bf-clearhours" class="font-semibold text-slate-600 hover:underline">Clear</button>
                        </div>
                    </div>
                    <div class="space-y-2">
                        @foreach(RgBusiness::DAYS as $d => $dl)
                            @php $h = $hours[$d] ?? []; $closed = (bool) old("hours.$d.closed", $h['closed'] ?? false); @endphp
                            <div class="bf-day" data-day="{{ $d }}">
                                <span class="text-sm font-semibold text-ink-900">{{ $dl }}</span>
                                <input type="time" name="hours[{{ $d }}][open]" value="{{ old("hours.$d.open", $h['open'] ?? '') }}" class="{{ $field }} !py-1.5" aria-label="{{ $dl }} opens" @disabled($closed)>
                                <span class="text-slate-400 text-sm hidden sm:inline">to</span>
                                <input type="time" name="hours[{{ $d }}][close]" value="{{ old("hours.$d.close", $h['close'] ?? '') }}" class="{{ $field }} !py-1.5" aria-label="{{ $dl }} closes" @disabled($closed)>
                                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="hours[{{ $d }}][closed]" value="1" class="rounded text-brand-600" data-closed @checked($closed)> Closed</label>
                            </div>
                        @endforeach
                    </div>
                    @foreach($errors->get('hours.*') as $msgs)<p class="bf-err text-rose-600 text-xs mt-1">{{ $msgs[0] }}</p>@break @endforeach
                </div>
                <div>
                    <p class="{{ $label }}">Price level</p>
                    <div class="flex flex-wrap gap-2">
                        <label class="bf-chip"><input type="radio" name="price_range" value="" class="text-brand-600" @checked(!old('price_range', $b->price_range))> Not set</label>
                        @foreach(RgBusiness::PRICE_RANGES as $k => [$pl, $sym])
                            <label class="bf-chip"><input type="radio" name="price_range" value="{{ $k }}" class="text-brand-600" @checked(old('price_range', $b->price_range) === $k)> <strong>{{ $sym }}</strong> {{ $pl }}</label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="{{ $label }}">Amenities and services</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2">
                        @foreach(RgBusiness::AMENITIES as $k => $al)
                            <label class="bf-chip"><input type="checkbox" name="amenities[]" value="{{ $k }}" class="rounded text-brand-600" @checked(in_array($k, (array) $amen, true))> {{ $al }}</label>
                        @endforeach
                    </div>
                </div>
            </div>
            <footer class="bf-panel__foot">
                <button type="button" class="bf-back" data-goto="products">&larr; Back</button>
                <button type="submit" class="d-btn d-btn--coral">Save changes</button>
            </footer>
        </section>

        <div class="bf-danger">
            <button type="button" class="text-sm font-semibold text-rose-700 hover:underline" data-open-modal="bfDelete">Delete this business</button>
        </div>
    </form>
</div>

{{-- shows once something in the form changed; photos and videos save by themselves --}}
<div class="bf-savebar" data-savebar hidden>
    <p><strong>Unsaved changes</strong><span class="hidden sm:inline"> in your details</span></p>
    <button type="submit" form="bfForm" class="d-btn d-btn--coral">Save changes</button>
</div>
<div class="bf-toast" data-toast role="status" aria-live="polite" hidden></div>

{{-- in-page confirm, no browser dialogs --}}
<div id="bfDelete" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink-900/60 p-4" role="dialog" aria-modal="true" aria-labelledby="bfDeleteTitle">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <h3 id="bfDeleteTitle" class="font-bold text-lg text-ink-900 mb-2">Delete {{ $b->name }}?</h3>
        <p class="text-sm text-slate-700 mb-5">Its page, products, photos, videos, placements and numbers are removed for good. This cannot be undone.</p>
        <form method="POST" action="{{ route('dashboard.businesses.destroy', $b) }}" class="flex justify-end gap-2">
            @csrf @method('DELETE')
            <button type="button" class="d-btn d-btn--ghost" data-close-modal>Keep it</button>
            <button type="submit" class="d-btn !bg-rose-600 hover:!bg-rose-700 text-white">Delete</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
@include('dashboard.businesses.editor-script')
@endpush
