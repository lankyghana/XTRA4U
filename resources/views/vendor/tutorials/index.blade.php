@extends('layouts.vendor')

@section('title', 'Tutorials - XTRA4U')

@section('content')
<x-vendor-layout :vendor="$vendor" title="Tutorials" subtitle="Short video guides on getting the most out of XTRA4U" active="tutorials">
    <form method="GET" action="{{ route('vendor.tutorials.index') }}" class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center">
        <div class="w-full sm:w-80">
            <label for="tutorial-search" class="sr-only">Search tutorials by title</label>
            <input id="tutorial-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search tutorials" class="w-full">
        </div>
        <div class="w-full sm:w-80">
            <label for="tutorial-category" class="sr-only">Category</label>
            <select id="tutorial-category" name="category" class="w-full">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" size="sm">Search</x-button>
            @if ($filtered)
                <x-button :href="route('vendor.tutorials.index')" variant="secondary" size="sm">Clear</x-button>
            @endif
        </div>
    </form>

    @if (! $hasAny)
        <div class="rounded-xl border border-gray-200 bg-white p-10 text-center shadow-sm">
            <p class="font-medium text-gray-900">No tutorials yet</p>
            <p class="mt-1 text-sm text-gray-500">We are preparing video guides for you. Check back soon, or <a href="{{ route('vendor.support.index') }}" class="text-brand-violet underline">contact support</a> if you need help now.</p>
        </div>
    @else
        @if ($featured->isNotEmpty())
            <section class="mb-8" aria-labelledby="featured-heading">
                <h2 id="featured-heading" class="mb-3 text-lg font-semibold text-gray-900">Featured tutorials</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($featured as $tutorial)
                        @include('vendor.tutorials._card', ['tutorial' => $tutorial])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($tutorials->isNotEmpty())
            <section aria-labelledby="latest-heading">
                <h2 id="latest-heading" class="mb-3 text-lg font-semibold text-gray-900">
                    @if ($filtered) Results @else Latest tutorials @endif
                </h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($tutorials as $tutorial)
                        @include('vendor.tutorials._card', ['tutorial' => $tutorial])
                    @endforeach
                </div>
                <div class="mt-6">{{ $tutorials->links() }}</div>
            </section>
        @elseif ($filtered)
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center shadow-sm">
                <p class="font-medium text-gray-900">No tutorials match your search</p>
                <p class="mt-1 text-sm text-gray-500">Try a different word or choose another category.</p>
                <div class="mt-4"><x-button :href="route('vendor.tutorials.index')" variant="secondary" size="sm">Show all tutorials</x-button></div>
            </div>
        @endif
    @endif
</x-vendor-layout>
@endsection
