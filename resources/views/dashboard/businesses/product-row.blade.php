{{-- One product / service row of the business editor ($i: row index or __I__ in the template, $p: product or null) --}}
@php
    $f = 'w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500 text-sm';
    $pid = $p->id ?? null;
    $photo = $p && !empty($p->photo_path) ? \App\Models\RgBusiness::mediaUrl($p->photo_path) : null;
@endphp
<div class="bf-product rounded-xl border border-slate-200 bg-white p-3 grid sm:grid-cols-[6rem_1fr] gap-3" data-product @if($pid) data-saved="1" @endif>
    <label class="bf-product__img" title="Add a photo">
        <input type="file" name="products[{{ $i }}][photo]" accept="image/*" class="sr-only" data-prod-photo>
        @if($photo)<img src="{{ $photo }}" alt="{{ $p->name }}">@else<img src="" alt="" hidden>@endif
        <span class="bf-product__add" @if($photo) hidden @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="M21 16l-5-5-8 8"/></svg>
            Photo
        </span>
    </label>
    <div class="grid sm:grid-cols-[1fr_8rem_10rem] gap-2">
        <input type="hidden" name="products[{{ $i }}][id]" value="{{ $pid }}">
        <input type="checkbox" name="products[{{ $i }}][remove]" value="1" class="hidden" data-remove-box>
        <input type="text" name="products[{{ $i }}][name]" value="{{ $p->name ?? '' }}" maxlength="160" placeholder="Name, like: Pancit habhab" class="{{ $f }} font-semibold" aria-label="Product name">
        <input type="number" name="products[{{ $i }}][price]" value="{{ isset($p->price) && $p->price !== '' && $p->price !== null ? (float) $p->price + 0 : '' }}" min="0" step="0.01" placeholder="Price (optional)" class="{{ $f }}" aria-label="Price in pesos">
        <input type="text" name="products[{{ $i }}][price_note]" value="{{ $p->price_note ?? '' }}" maxlength="60" placeholder="per plate, per night..." class="{{ $f }}" aria-label="Price note">
        <textarea name="products[{{ $i }}][description]" rows="2" maxlength="500" placeholder="A line or two about it (optional)" class="{{ $f }} sm:col-span-3" aria-label="Description">{{ $p->description ?? '' }}</textarea>
        <div class="sm:col-span-3 flex flex-wrap items-center gap-3 text-xs text-slate-600">
            @if($photo)<label class="flex items-center gap-1"><input type="checkbox" name="products[{{ $i }}][remove_photo]" value="1" class="rounded"> Remove the photo</label>@endif
            <span class="hidden" data-prod-note>New photo picked. It is added when you save.</span>
            <button type="button" class="ml-auto font-semibold text-rose-700 hover:underline" data-prod-remove>Remove</button>
        </div>
    </div>
</div>
