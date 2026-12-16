@extends('layouts.public')

{{-- Not found: the status stays 404 (search engines drop the URL); visitors get a way back in. --}}
@php $siteName = \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph'); @endphp

@section('title') Page not found | {{ $siteName }} @endsection
@section('meta_description') This page could not be found. Search the guide or start from the destinations, food, festivals and things to do in the Philippines. @endsection
@section('robots', 'noindex, follow')
@section('rg_page_type', 'not_found')

@section('content')
@php
    $links = [
        ['Tourist spots and destinations', route('destinations.index')],
        ['Things to do', route('activities.index')],
        ['Filipino food to try', route('foods.index')],
        ['Fiestas and festivals', route('fiestas.index')],
        ['Philippines map', route('map.index')],
        ['Travel blog', route('blog.index')],
    ];
@endphp
<section class="max-w-3xl mx-auto px-4 sm:px-6 py-16 sm:py-24 text-center">
    <p class="text-sm font-semibold tracking-wide uppercase text-coral-600">404</p>
    <h1 class="mt-2 text-3xl sm:text-4xl font-bold text-slate-900">We could not find that page</h1>
    <p class="mt-4 text-slate-600">The link may be old or mistyped. Search the guide, or pick up from one of these.</p>

    <form action="{{ route('home') }}" method="get" class="mt-8 flex gap-2 max-w-xl mx-auto" role="search">
        <label for="nf-q" class="sr-only">Search</label>
        <input id="nf-q" type="search" name="q" placeholder="Search places, food, festivals" class="flex-1 rounded-lg border border-slate-300 px-4 py-3 text-base focus:border-brand-500 focus:ring-brand-500">
        <button type="submit" class="rounded-lg bg-coral-500 px-5 py-3 font-semibold text-white hover:bg-coral-600">Search</button>
    </form>

    <ul class="mt-10 grid grid-cols-1 sm:grid-cols-2 gap-3 text-left">
        @foreach($links as [$label, $url])
            <li><a href="{{ $url }}" class="block rounded-lg border border-slate-200 px-4 py-3 font-medium text-slate-800 hover:border-brand-500 hover:text-brand-700">{{ $label }}</a></li>
        @endforeach
    </ul>

    <p class="mt-10"><a href="{{ route('home') }}" class="font-semibold text-brand-700 hover:underline">Back to the homepage</a></p>
</section>
@endsection
