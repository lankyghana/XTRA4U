@extends('layouts.vendor')

@section('title', $tutorial->title.' - Tutorials - XTRA4U')

@section('content')
<x-vendor-layout :vendor="$vendor" :title="$tutorial->title" subtitle="Tutorials" active="tutorials">
    <a href="{{ route('vendor.tutorials.index') }}" class="mb-4 inline-flex items-center text-sm font-medium text-brand-violet hover:text-brand-violet-deep">
        <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to tutorials
    </a>

    <div class="max-w-4xl">
        @include('vendor.tutorials._player', ['tutorial' => $tutorial])

        <div class="mt-6">
            <div class="mb-2 flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $tutorial->category }}</span>
                @if ($tutorial->duration)<span class="text-xs text-gray-500">{{ $tutorial->duration }}</span>@endif
                @if ($tutorial->is_featured)
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/25">Featured</span>
                @endif
            </div>
            <h1 class="text-xl font-semibold text-gray-900">{{ $tutorial->title }}</h1>
            <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $tutorial->description }}</div>
        </div>
    </div>

    @if ($more->isNotEmpty())
        <section class="mt-10" aria-labelledby="more-heading">
            <h2 id="more-heading" class="mb-3 text-lg font-semibold text-gray-900">More in {{ $tutorial->category }}</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($more as $item)
                    @include('vendor.tutorials._card', ['tutorial' => $item])
                @endforeach
            </div>
        </section>
    @endif
</x-vendor-layout>
@endsection
