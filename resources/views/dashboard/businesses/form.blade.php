@extends('layouts.dashboard')

@php
    use App\Models\RgBusiness;
    $b = $business;
    $notes = $notes ?? ['missing' => [], 'problems' => [], 'status' => null];
    $hours = (array) ($b->hours ?? []);
    $amen = old('amenities', $b->amenities ?? []);
    $prov = old('province', $b->province ?? '');
    $townKey = old('town', $b && $b->town_key ? \Illuminate\Support\Str::after($b->town_key, '|') : '');
    $products = old('products') !== null
        ? collect(old('products'))->map(fn ($r) => (object) ['id' => $r['id'] ?? null, 'name' => $r['name'] ?? '', 'description' => $r['description'] ?? '', 'price' => $r['price'] ?? '', 'price_note' => $r['price_note'] ?? '', 'photo_path' => null])
        : ($b ? $b->products : collect());
    $photos = $b ? $b->photos : collect();
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Not live yet', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden by our team', 'bg-rose-100 text-rose-800']];
    $field = 'w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-ink-900 mb-1';
    $help = 'text-xs text-slate-500 mt-1';
@endphp

@section('title') {{ $b ? 'Edit ' . $b->name : 'Add a business' }} @endsection
@section('heading') {{ $b ? $b->name : 'Add a business' }} @endsection

@section('header_actions')
    @if($b)
        <a href="{{ route('dashboard.businesses.placements', $b) }}" class="hidden sm:inline-flex d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Placements</a>
        @if($b->status !== 'hidden')
            <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="hidden sm:inline-flex d-btn d-btn--ghost !py-1.5 !px-3 text-sm">{{ $b->status === 'published' ? 'View page' : 'Preview' }}</a>
        @endif
    @endif
@endsection

@push('head')
<style>
    .bf-sec { border-radius: 1.1rem; border: 1px solid #e3e9f0; background: #fff; }
    .bf-sec > header { padding: .85rem 1.25rem; border-bottom: 1px solid #e3e9f0; display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; }
    .bf-sec > header h3 { font-weight: 800; color: #0b1b2b; }
    .bf-sec > header p { font-size: .78rem; color: #64748b; }
    .bf-chip { display: flex; align-items: center; gap: .5rem; padding: .5rem .7rem; border-radius: .7rem; border: 1px solid #e3e9f0; cursor: pointer; font-size: .875rem; color: #1d3047; }
    .bf-chip:hover { background: #f8fafc; }
    .bf-photo { position: relative; border-radius: .8rem; overflow: hidden; border: 1px solid #e3e9f0; background: #f8fafc; }
    .bf-photo.is-off { opacity: .4; }
    .bf-photo img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; }
    .bf-icon { display: inline-flex; align-items: center; justify-content: center; width: 1.9rem; height: 1.9rem; border-radius: .55rem; background: rgba(11,27,43,.72); color: #fff; font-size: .9rem; }
    .bf-icon:hover { background: #0b1b2b; }
    .bf-product.is-off { opacity: .45; }
</style>
@endpush

@section('content')
@if($b)
    @php [$plabel, $pcls] = $pill[$b->status] ?? $pill['draft']; @endphp
    <div class="d-card p-5 mb-5">
        <div class="flex flex-wrap items-center gap-3 justify-between">
            <div class="flex items-center gap-3">
                <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $pcls }}">{{ $plabel }}</span>
                @if($b->status === 'published')
                    <span class="text-sm text-slate-700">Your page is live at <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="text-brand-700 font-semibold hover:underline">{{ \Illuminate\Support\Str::after($b->url(), '://') }}</a></span>
                @elseif($b->status === 'hidden')
                    <span class="text-sm text-slate-700">Our team hid this business{{ $b->hidden_reason ? ': ' . $b->hidden_reason : '.' }} Contact us if you think this is a mistake.</span>
                @elseif($notes['status'] === 'pending')
                    <span class="text-sm text-slate-700">We are checking it now. It goes live in a minute or two when everything looks right.</span>
                @else
                    <span class="text-sm text-slate-700">It goes live on its own once the checklist below is done.</span>
                @endif
            </div>
            @if($b->status !== 'hidden')
                <button type="submit" form="bfCheck" class="d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Check again</button>
            @endif
        </div>
        @if($notes['missing'] || $notes['problems'])
            <div class="mt-4 grid md:grid-cols-2 gap-4">
                @if($notes['missing'])
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4">
                        <p class="font-semibold text-amber-900 mb-2">Still needed</p>
                        <ul class="space-y-1 text-sm text-amber-900 list-disc pl-5">@foreach($notes['missing'] as $m)<li>{{ $m }}</li>@endforeach</ul>
                    </div>
                @endif
                @if($notes['problems'])
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4">
                        <p class="font-semibold text-rose-900 mb-2">Please fix</p>
                        <ul class="space-y-1 text-sm text-rose-900 list-disc pl-5">@foreach($notes['problems'] as $m)<li>{{ $m }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        @endif
    </div>
    <form id="bfCheck" method="POST" action="{{ route('dashboard.businesses.check', $b) }}" class="hidden">@csrf</form>
@else
    <div class="d-card p-5 mb-5">
        <p class="text-slate-700 leading-relaxed">Fill in what you can now; you can come back and add more any time. It goes live on its own page once it has a name, a type, a short and a longer description, the town, one way to reach you and a logo or photo. Then our AI places it on the guides for your area and in the trip builder.</p>
    </div>
@endif

<form id="bfForm" action="{{ $b ? route('dashboard.businesses.update', $b) : route('dashboard.businesses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
    @csrf
    @if($b) @method('PUT') @endif

    {{-- 1. BASICS --}}
    <section class="bf-sec">
        <header><h3>1. The basics</h3><p>What travelers see first</p></header>
        <div class="p-5 grid md:grid-cols-2 gap-4">
            <div>
                <label class="{{ $label }}" for="bf-name">Business name <span class="text-rose-600">*</span></label>
                <input id="bf-name" type="text" name="name" maxlength="160" value="{{ old('name', $b->name ?? '') }}" class="{{ $field }}" required>
                @error('name')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="{{ $label }}" for="bf-type">Type of business <span class="text-rose-600">*</span></label>
                <select id="bf-type" name="type" class="{{ $field }}" required>
                    <option value="">Pick one</option>
                    @foreach(RgBusiness::TYPES as $k => [$tl])
                        <option value="{{ $k }}" @selected(old('type', $b->type ?? '') === $k)>{{ $tl }}</option>
                    @endforeach
                </select>
                @error('type')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="{{ $label }}" for="bf-short">Short description</label>
                <input id="bf-short" type="text" name="short_description" maxlength="200" data-count="bf-short-n" value="{{ old('short_description', $b->short_description ?? '') }}" class="{{ $field }}" placeholder="One line, like: Family-run carinderia near the plaza, known for its lomi and bibingka">
                <p class="{{ $help }}">Shown on the cards in the guides and the trip builder. <span id="bf-short-n"></span></p>
                @error('short_description')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="{{ $label }}" for="bf-desc">About the business</label>
                <textarea id="bf-desc" name="description" rows="7" maxlength="5000" data-count="bf-desc-n" class="{{ $field }}" placeholder="What you offer, what people come back for, how to find you, anything a first-time visitor should know.">{{ old('description', $b->description ?? '') }}</textarea>
                <p class="{{ $help }}">A few short paragraphs in plain words. Our AI reads this to decide where to recommend you. <span id="bf-desc-n"></span></p>
                @error('description')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- 2. LOCATION --}}
    <section class="bf-sec">
        <header><h3>2. Where you are</h3><p>Decides which guides and trips you show up in</p></header>
        <div class="p-5 grid md:grid-cols-2 gap-4">
            <div>
                <label class="{{ $label }}" for="bf-prov">Province</label>
                <select id="bf-prov" name="province" class="{{ $field }}">
                    <option value="">Pick the province</option>
                    @foreach($provinces as $p)<option value="{{ $p }}" @selected($prov === $p)>{{ $p }}</option>@endforeach
                </select>
                @error('province')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="{{ $label }}" for="bf-town">Town or city</label>
                <select id="bf-town" name="town" class="{{ $field }}" data-value="{{ $townKey }}">
                    <option value="">Pick the province first</option>
                </select>
                @error('town')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="{{ $label }}" for="bf-brgy">Barangay</label>
                <input id="bf-brgy" type="text" name="barangay" maxlength="120" value="{{ old('barangay', $b->barangay ?? '') }}" class="{{ $field }}">
            </div>
            <div>
                <label class="{{ $label }}" for="bf-addr">Street address or landmark</label>
                <input id="bf-addr" type="text" name="address" maxlength="255" value="{{ old('address', $b->address ?? '') }}" class="{{ $field }}" placeholder="e.g. Rizal Street, across the public market">
            </div>
            <div class="md:col-span-2">
                <label class="{{ $label }}">Map pin</label>
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="space-y-3">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="bf-locate" class="d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Use my location</button>
                            <button type="button" id="bf-clearpin" class="d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Clear the pin</button>
                        </div>
                        <div>
                            <input id="bf-gmaps" type="text" class="{{ $field }}" placeholder="Or paste your Google Maps link here">
                            <p class="{{ $help }}">On Google Maps, open your place and copy the link from the address bar.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="text-xs text-slate-600" for="bf-lat">Latitude</label><input id="bf-lat" type="text" name="lat" inputmode="decimal" value="{{ old('lat', $b->lat ?? '') }}" class="{{ $field }}" placeholder="15.1601"></div>
                            <div><label class="text-xs text-slate-600" for="bf-lng">Longitude</label><input id="bf-lng" type="text" name="lng" inputmode="decimal" value="{{ old('lng', $b->lng ?? '') }}" class="{{ $field }}" placeholder="119.9793"></div>
                        </div>
                        <p id="bf-pin-msg" class="text-xs text-slate-600"></p>
                        @error('lat')<p class="text-rose-600 text-xs">{{ $message }}</p>@enderror
                    </div>
                    <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50 aspect-[4/3] flex items-center justify-center">
                        <iframe id="bf-map" title="Map preview" class="w-full h-full hidden" loading="lazy"></iframe>
                        <p id="bf-map-empty" class="text-sm text-slate-500 px-6 text-center">The map shows here once the pin is set. Without a pin we use the town center.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. CONTACT --}}
    <section class="bf-sec">
        <header><h3>3. How to reach you</h3><p>At least one, so travelers can ask or book</p></header>
        <div class="p-5 grid md:grid-cols-2 gap-4">
            <div>
                <label class="{{ $label }}" for="bf-phone">Phone</label>
                <input id="bf-phone" type="tel" name="phone" maxlength="40" value="{{ old('phone', $b->phone ?? '') }}" class="{{ $field }}" placeholder="0917 123 4567">
                @error('phone')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="{{ $label }}" for="bf-email">Email</label>
                <input id="bf-email" type="email" name="email" maxlength="160" value="{{ old('email', $b->email ?? '') }}" class="{{ $field }}">
                @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="{{ $label }}" for="bf-web">Website</label>
                <input id="bf-web" type="text" name="website" maxlength="255" value="{{ old('website', $b->website ?? '') }}" class="{{ $field }}" placeholder="https://">
                @error('website')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="{{ $label }}" for="bf-fb">Facebook page</label>
                <input id="bf-fb" type="text" name="facebook" maxlength="255" value="{{ old('facebook', $b->facebook ?? '') }}" class="{{ $field }}" placeholder="https://www.facebook.com/yourpage">
                @error('facebook')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="{{ $label }}" for="bf-msgr">Messenger</label>
                <input id="bf-msgr" type="text" name="messenger" maxlength="255" value="{{ old('messenger', $b->messenger ?? '') }}" class="{{ $field }}" placeholder="https://m.me/yourpage">
                @error('messenger')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- 4. HOURS --}}
    <section class="bf-sec">
        <header><h3>4. Opening hours</h3><p>Leave a day empty if you are not sure</p></header>
        <div class="p-5">
            <div class="space-y-2">
                @foreach(RgBusiness::DAYS as $d => $dl)
                    @php $h = $hours[$d] ?? []; $closed = (bool) old("hours.$d.closed", $h['closed'] ?? false); @endphp
                    <div class="grid grid-cols-[6.5rem_1fr_1fr_auto] items-center gap-3" data-day="{{ $d }}">
                        <span class="text-sm font-semibold text-ink-900">{{ $dl }}</span>
                        <input type="time" name="hours[{{ $d }}][open]" value="{{ old("hours.$d.open", $h['open'] ?? '') }}" class="{{ $field }} !py-1.5" aria-label="{{ $dl }} opens" @disabled($closed)>
                        <input type="time" name="hours[{{ $d }}][close]" value="{{ old("hours.$d.close", $h['close'] ?? '') }}" class="{{ $field }} !py-1.5" aria-label="{{ $dl }} closes" @disabled($closed)>
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="hours[{{ $d }}][closed]" value="1" class="rounded text-brand-600" data-closed @checked($closed)> Closed</label>
                    </div>
                @endforeach
            </div>
            <button type="button" id="bf-copyhours" class="mt-3 text-sm font-semibold text-brand-700 hover:underline">Copy Monday to every day</button>
            @error('hours.*')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </section>

    {{-- 5. PRICE + AMENITIES --}}
    <section class="bf-sec">
        <header><h3>5. Price level and what you offer</h3><p>Helps the AI match you with the right travelers</p></header>
        <div class="p-5 space-y-5">
            <div>
                <p class="{{ $label }}">Price level</p>
                <div class="flex flex-wrap gap-2">
                    <label class="bf-chip"><input type="radio" name="price_range" value="" class="text-brand-600" @checked(!old('price_range', $b->price_range ?? ''))> Not set</label>
                    @foreach(RgBusiness::PRICE_RANGES as $k => [$pl, $sym])
                        <label class="bf-chip"><input type="radio" name="price_range" value="{{ $k }}" class="text-brand-600" @checked(old('price_range', $b->price_range ?? '') === $k)> <strong>{{ $sym }}</strong> {{ $pl }}</label>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="{{ $label }}">Amenities and services</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2">
                    @foreach(RgBusiness::AMENITIES as $k => $al)
                        <label class="bf-chip"><input type="checkbox" name="amenities[]" value="{{ $k }}" class="rounded text-brand-600" @checked(in_array($k, (array) $amen, true))> {{ $al }}</label>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 6. LOGO + PHOTOS --}}
    <section class="bf-sec">
        <header><h3>6. Logo and photos</h3><p>Up to {{ \App\Http\Controllers\Dashboard\BusinessesController::MAX_PHOTOS }} photos; the first one is the cover</p></header>
        <div class="p-5 grid lg:grid-cols-[14rem_1fr] gap-6">
            <div>
                <p class="{{ $label }}">Logo</p>
                <div class="w-32 h-32 rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center mb-2">
                    @if($b && $b->logoUrl())
                        <img src="{{ $b->logoUrl() }}" alt="{{ $b->name }} logo" class="w-full h-full object-cover" id="bf-logo-img">
                    @else
                        <span class="text-xs text-slate-400 px-3 text-center" id="bf-logo-empty">No logo yet</span>
                    @endif
                </div>
                <input type="file" name="logo" accept="image/*" class="text-sm w-full">
                @if($b && $b->logo_path)
                    <label class="flex items-center gap-2 text-xs text-slate-600 mt-2"><input type="checkbox" name="remove_logo" value="1" class="rounded"> Remove the logo</label>
                @endif
                @error('logo')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <p class="{{ $label }}">Photos</p>
                <input type="hidden" name="photo_order" id="bf-photo-order" value="{{ $photos->pluck('id')->implode(',') }}">
                @if($photos->isNotEmpty())
                    <div id="bf-photos" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 mb-4">
                        @foreach($photos as $ph)
                            <div class="bf-photo" data-photo="{{ $ph->id }}">
                                <img src="{{ $ph->url() }}" alt="{{ $ph->caption ?: $b->name }}">
                                <div class="absolute top-2 right-2 flex gap-1">
                                    <button type="button" class="bf-icon" data-move="-1" aria-label="Move left">&#8592;</button>
                                    <button type="button" class="bf-icon" data-move="1" aria-label="Move right">&#8594;</button>
                                    <button type="button" class="bf-icon" data-del aria-label="Remove this photo">&#10005;</button>
                                </div>
                                <input type="checkbox" name="photo_delete[]" value="{{ $ph->id }}" class="hidden" data-del-box>
                                <input type="text" name="photo_caption[{{ $ph->id }}]" maxlength="200" value="{{ $ph->caption }}" placeholder="What is in the photo" class="w-full border-0 border-t border-slate-200 text-xs py-2 focus:ring-0">
                                <span class="bf-cover absolute bottom-11 left-2 text-[10px] font-bold uppercase tracking-wider bg-white/90 text-ink-900 rounded px-1.5 py-0.5 hidden">Cover</span>
                            </div>
                        @endforeach
                    </div>
                @endif
                <input type="file" name="photos[]" accept="image/*" multiple class="text-sm w-full">
                <p class="{{ $help }}">Your place, the food, the rooms, the products, the view. Clear daytime photos work best. Each up to 8 MB.</p>
                @error('photos')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                @error('photos.*')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- 7. PRODUCTS --}}
    <section class="bf-sec">
        <header><h3>7. Products and services</h3><p>Dishes, rooms, tours, items you sell</p></header>
        <div class="p-5">
            <div id="bf-products" class="space-y-3">
                @foreach($products as $i => $p)
                    @include('dashboard.businesses.product-row', ['i' => $i, 'p' => $p])
                @endforeach
            </div>
            <template id="bf-product-tpl">@include('dashboard.businesses.product-row', ['i' => '__I__', 'p' => null])</template>
            <button type="button" id="bf-addproduct" class="mt-3 d-btn d-btn--ghost !py-1.5 !px-3 text-sm">+ Add a product or service</button>
            <p class="{{ $help }} mt-2">Prices are optional. When you add one, the page says prices are set by the business and can change.</p>
            @error('products.*')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </section>

    <div class="flex flex-wrap items-center gap-3 justify-between">
        <button type="submit" class="d-btn d-btn--coral">{{ $b ? 'Save changes' : 'Save the business' }}</button>
        @if($b)
            <button type="button" class="text-sm font-semibold text-rose-700 hover:underline" data-open-modal="bfDelete">Delete this business</button>
        @endif
    </div>
</form>

@if($b)
    {{-- in-page confirm, no browser dialogs --}}
    <div id="bfDelete" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink-900/60 p-4" role="dialog" aria-modal="true" aria-labelledby="bfDeleteTitle">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h3 id="bfDeleteTitle" class="font-bold text-lg text-ink-900 mb-2">Delete {{ $b->name }}?</h3>
            <p class="text-sm text-slate-700 mb-5">Its page, products, photos, placements and numbers are removed for good. This cannot be undone.</p>
            <form method="POST" action="{{ route('dashboard.businesses.destroy', $b) }}" class="flex justify-end gap-2">
                @csrf @method('DELETE')
                <button type="button" class="d-btn d-btn--ghost" data-close-modal>Keep it</button>
                <button type="submit" class="d-btn !bg-rose-600 hover:!bg-rose-700 text-white">Delete</button>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var TOWNS = @json($towns);
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    // province -> towns
    var prov = $('#bf-prov'), town = $('#bf-town');
    function fillTowns(keep) {
        var list = TOWNS[prov.value] || [], want = keep ? town.dataset.value : '';
        town.innerHTML = '';
        var o = document.createElement('option'); o.value = ''; o.textContent = list.length ? 'Pick the town or city' : 'Pick the province first'; town.appendChild(o);
        list.forEach(function (t) { var x = document.createElement('option'); x.value = t[0]; x.textContent = t[1]; if (t[0] === want) x.selected = true; town.appendChild(x); });
    }
    prov.addEventListener('change', function () { fillTowns(false); });
    fillTowns(true);

    // character counters
    $$('[data-count]').forEach(function (el) {
        var out = document.getElementById(el.dataset.count), max = +el.getAttribute('maxlength');
        function upd() { out.textContent = el.value.length + ' / ' + max; }
        el.addEventListener('input', upd); upd();
    });

    // map pin
    var lat = $('#bf-lat'), lng = $('#bf-lng'), map = $('#bf-map'), empty = $('#bf-map-empty'), msg = $('#bf-pin-msg');
    function showMap() {
        var a = parseFloat(lat.value), b = parseFloat(lng.value);
        if (isFinite(a) && isFinite(b) && a > 4 && a < 22 && b > 114 && b < 128) {
            var src = 'https://maps.google.com/maps?q=' + a.toFixed(6) + ',' + b.toFixed(6) + '&z=16&hl=en&output=embed';
            if (map.getAttribute('src') !== src) map.setAttribute('src', src);
            map.classList.remove('hidden'); empty.classList.add('hidden');
        } else { map.classList.add('hidden'); empty.classList.remove('hidden'); }
    }
    function setPin(a, b, note) { lat.value = (+a).toFixed(7); lng.value = (+b).toFixed(7); msg.textContent = note || ''; showMap(); }
    lat.addEventListener('change', showMap); lng.addEventListener('change', showMap);
    $('#bf-clearpin').addEventListener('click', function () { lat.value = ''; lng.value = ''; msg.textContent = ''; showMap(); });
    $('#bf-locate').addEventListener('click', function () {
        if (!navigator.geolocation) { msg.textContent = 'This browser cannot share its location. Paste a Google Maps link instead.'; return; }
        msg.textContent = 'Finding your location...';
        navigator.geolocation.getCurrentPosition(function (p) { setPin(p.coords.latitude, p.coords.longitude, 'Pin set to where you are now. Check that the map shows your place.'); },
            function () { msg.textContent = 'We could not get your location. Paste a Google Maps link instead.'; }, { enableHighAccuracy: true, timeout: 12000 });
    });
    $('#bf-gmaps').addEventListener('input', function () {
        var s = decodeURIComponent(this.value || ''), m = s.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/) || s.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/) || s.match(/[?&](?:q|ll|query|destination)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || s.match(/^\s*(-?\d{1,2}\.\d+)\s*,\s*(-?\d{2,3}\.\d+)\s*$/);
        if (m) setPin(m[1], m[2], 'Pin taken from the link.');
        else if (s.trim()) msg.textContent = /goo\.gl|maps\.app/.test(s) ? 'Short links cannot be read here. Open the link, then copy the long address from the address bar.' : 'No pin found in that link.';
    });
    showMap();

    // hours
    $$('[data-closed]').forEach(function (cb) {
        cb.addEventListener('change', function () { $$('input[type=time]', cb.closest('[data-day]')).forEach(function (t) { t.disabled = cb.checked; }); });
    });
    $('#bf-copyhours').addEventListener('click', function () {
        var rows = $$('[data-day]'), first = rows[0], o = $('input[name$="[open]"]', first).value, c = $('input[name$="[close]"]', first).value, x = $('[data-closed]', first).checked;
        rows.slice(1).forEach(function (r) { $('input[name$="[open]"]', r).value = o; $('input[name$="[close]"]', r).value = c; var cb = $('[data-closed]', r); cb.checked = x; cb.dispatchEvent(new Event('change')); });
    });

    // photos: order, remove, cover mark
    var grid = $('#bf-photos'), order = $('#bf-photo-order');
    function syncPhotos() {
        if (!grid) return;
        var ids = [], first = true;
        $$('[data-photo]', grid).forEach(function (el) {
            var off = $('[data-del-box]', el).checked;
            el.classList.toggle('is-off', off);
            $('.bf-cover', el).classList.toggle('hidden', off || !first);
            if (!off) first = false;
            ids.push(el.dataset.photo);
        });
        order.value = ids.join(',');
    }
    if (grid) {
        grid.addEventListener('click', function (e) {
            var btn = e.target.closest('button'); if (!btn) return;
            var card = btn.closest('[data-photo]');
            if (btn.hasAttribute('data-del')) { var box = $('[data-del-box]', card); box.checked = !box.checked; btn.innerHTML = box.checked ? '&#8634;' : '&#10005;'; btn.setAttribute('aria-label', box.checked ? 'Keep this photo' : 'Remove this photo'); }
            if (btn.dataset.move === '-1' && card.previousElementSibling) grid.insertBefore(card, card.previousElementSibling);
            if (btn.dataset.move === '1' && card.nextElementSibling) grid.insertBefore(card.nextElementSibling, card);
            syncPhotos();
        });
        syncPhotos();
    }

    // products
    var plist = $('#bf-products'), tpl = $('#bf-product-tpl'), n = {{ max(count($products), 0) }} + 1000;
    $('#bf-addproduct').addEventListener('click', function () {
        var html = tpl.innerHTML.replace(/__I__/g, String(n++));
        var wrap = document.createElement('div'); wrap.innerHTML = html.trim();
        var row = wrap.firstElementChild; plist.appendChild(row);
        var name = row.querySelector('input[type=text]'); if (name) name.focus();
    });
    plist.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-prod-remove]'); if (!btn) return;
        var row = btn.closest('[data-product]'), box = $('[data-remove-box]', row);
        if (!row.dataset.saved) { row.remove(); return; }
        box.checked = !box.checked; row.classList.toggle('is-off', box.checked);
        btn.textContent = box.checked ? 'Keep' : 'Remove';
    });

    // modal
    $$('[data-open-modal]').forEach(function (b) { b.addEventListener('click', function () { var m = document.getElementById(b.dataset.openModal); m.classList.remove('hidden'); m.classList.add('flex'); }); });
    $$('[data-close-modal]').forEach(function (b) { b.addEventListener('click', function () { var m = b.closest('[role=dialog]'); m.classList.add('hidden'); m.classList.remove('flex'); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') $$('[role=dialog]').forEach(function (m) { m.classList.add('hidden'); m.classList.remove('flex'); }); });
})();
</script>
@endpush
