{{-- One product / service row of the business form ($i: row index or __I__ in the template, $p: product or null) --}}
@php
    $f = 'w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500 text-sm';
    $pid = $p->id ?? null;
    $photo = $p && !empty($p->photo_path) ? \App\Models\RgBusiness::mediaUrl($p->photo_path) : null;
@endphp
<div class="bf-product rounded-xl border border-slate-200 p-3 grid md:grid-cols-[5.5rem_1fr] gap-3" data-product @if($pid) data-saved="1" @endif>
    <div>
        <div class="w-[5.5rem] h-[5.5rem] rounded-lg bg-slate-100 overflow-hidden flex items-center justify-center">
            @if($photo)<img src="{{ $photo }}" alt="{{ $p->name }}" class="w-full h-full object-cover">@else<span class="text-[10px] text-slate-400">No photo</span>@endif
        </div>
    </div>
    <div class="grid sm:grid-cols-[1fr_8rem_10rem] gap-2">
        <input type="hidden" name="products[{{ $i }}][id]" value="{{ $pid }}">
        <input type="checkbox" name="products[{{ $i }}][remove]" value="1" class="hidden" data-remove-box>
        <input type="text" name="products[{{ $i }}][name]" value="{{ $p->name ?? '' }}" maxlength="160" placeholder="Name, like: Pancit habhab" class="{{ $f }}" aria-label="Product name">
        <input type="number" name="products[{{ $i }}][price]" value="{{ isset($p->price) && $p->price !== '' && $p->price !== null ? (float) $p->price + 0 : '' }}" min="0" step="0.01" placeholder="Price (optional)" class="{{ $f }}" aria-label="Price in pesos">
        <input type="text" name="products[{{ $i }}][price_note]" value="{{ $p->price_note ?? '' }}" maxlength="60" placeholder="per plate, per night..." class="{{ $f }}" aria-label="Price note">
        <textarea name="products[{{ $i }}][description]" rows="2" maxlength="500" placeholder="A line or two about it" class="{{ $f }} sm:col-span-3" aria-label="Description">{{ $p->description ?? '' }}</textarea>
        <div class="sm:col-span-3 flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <label class="flex items-center gap-2">Photo <input type="file" name="products[{{ $i }}][photo]" accept="image/*" class="text-xs"></label>
            @if($photo)<label class="flex items-center gap-1"><input type="checkbox" name="products[{{ $i }}][remove_photo]" value="1" class="rounded"> Remove the photo</label>@endif
            <button type="button" class="ml-auto font-semibold text-rose-700 hover:underline" data-prod-remove>Remove</button>
        </div>
    </div>
</div>
