@extends('layouts.vendor')

@section('title', 'Learning Centre - XTRA4U')

@section('content')
@include('vendor.tutorials._styles')
<x-vendor-layout :vendor="$vendor" title="Learning Centre" subtitle="Learn how to use XTRA4U and grow your business with step-by-step video guides." active="tutorials">
<div class="lc">
    {{-- Header --}}
    <div class="lc-banner">
        <span class="lc-banner-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5-6-3.5z" fill="currentColor"/></svg>
        </span>
        <div>
            <p class="lc-banner-title">{{ $totalCount }} {{ \Illuminate\Support\Str::plural('tutorial', $totalCount) }} available</p>
            <p class="lc-banner-sub">Short, practical videos. Search by title or pick a topic.</p>
        </div>
        @if ($categories->isNotEmpty())
            <span class="lc-pill">{{ $categories->count() }} {{ \Illuminate\Support\Str::plural('category', $categories->count()) }}</span>
        @endif
    </div>

    {{-- Search + category filter --}}
    @if ($totalCount > 0)
        <form method="GET" action="{{ route('vendor.tutorials.index') }}" class="lc-filters" role="search">
            <div class="lc-field">
                <svg class="lc-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
                <label for="tutorial-search" class="sr-only">Search tutorials by title</label>
                <input id="tutorial-search" class="lc-input" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search tutorials by title" autocomplete="off">
            </div>
            <div class="lc-field">
                <label for="tutorial-category" class="sr-only">Category</label>
                <select id="tutorial-category" class="lc-select" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lc-actions">
                <button type="submit" class="lc-btn lc-btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
                    Search
                </button>
                @if ($filtered)
                    <a href="{{ route('vendor.tutorials.index') }}" class="lc-btn lc-btn-ghost">Clear filters</a>
                @endif
            </div>
        </form>
    @endif

    @if ($totalCount === 0)
        {{-- Nothing published at all --}}
        <div class="lc-empty">
            <span class="lc-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10.5 9.5v5l4-2.5-4-2.5z" fill="currentColor"/></svg></span>
            <h2>No tutorials available yet</h2>
            <p>We are preparing step-by-step video guides for you. Check back soon, or contact support if you need help right now.</p>
            <a href="{{ route('vendor.support.index') }}" class="lc-btn lc-btn-primary">Contact support</a>
        </div>
    @else
        {{-- Featured tutorial (unfiltered, first page only) --}}
        @if ($hero)
            @php $heroUrl = route('vendor.tutorials.show', $hero->id); @endphp
            <article class="lc-feature" aria-labelledby="feature-title">
                <a href="{{ $heroUrl }}" class="lc-thumb" tabindex="-1" aria-hidden="true">
                    @if ($hero->thumbnail_url)<img src="{{ $hero->thumbnail_url }}" alt="">@endif
                    <span class="lc-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 001.53.85l10.8-6.86a1 1 0 000-1.7L9.53 4.29A1 1 0 008 5.14z"/></svg></span>
                    @if ($hero->duration)<span class="lc-duration">{{ $hero->duration }}</span>@endif
                </a>
                <div class="lc-feature-body">
                    <div class="lc-badges">
                        <span class="lc-eyebrow">{{ $hero->is_featured ? 'Featured tutorial' : 'Latest tutorial' }}</span>
                        <span class="lc-badge">{{ $hero->category }}</span>
                    </div>
                    <h2 id="feature-title" class="lc-feature-title">{{ $hero->title }}</h2>
                    <p class="lc-feature-desc lc-clamp-5">{{ $hero->description }}</p>
                    <div class="lc-meta">
                        @if ($hero->published_at)<span>{{ $hero->published_at->format('d M Y') }}</span>@endif
                        @if ($hero->duration)<span>{{ $hero->duration }} watch time</span>@endif
                    </div>
                    <div>
                        <a href="{{ $heroUrl }}" class="lc-btn lc-btn-primary">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 001.53.85l10.8-6.86a1 1 0 000-1.7L9.53 4.29A1 1 0 008 5.14z"/></svg>
                            Watch Tutorial<span class="sr-only">: {{ $hero->title }}</span>
                        </a>
                    </div>
                </div>
            </article>
        @endif

        @if ($tutorials->isNotEmpty())
            <section aria-labelledby="all-heading">
                <div class="lc-section-head">
                    <h2 id="all-heading" class="lc-section-title">{{ $filtered ? 'Search results' : ($hero ? 'All tutorials' : 'More tutorials') }}</h2>
                    <p class="lc-muted" style="font-size:.875rem;">
                        @if ($filtered)
                            {{ $tutorials->total() }} {{ \Illuminate\Support\Str::plural('result', $tutorials->total()) }}
                            @if ($filters['q'] !== '') for &ldquo;{{ $filters['q'] }}&rdquo;@endif
                            @if ($filters['category'] !== '') in {{ $filters['category'] }}@endif
                        @else
                            Showing {{ $tutorials->firstItem() }}&ndash;{{ $tutorials->lastItem() }} of {{ $tutorials->total() }}
                        @endif
                    </p>
                </div>
                <div class="lc-grid">
                    @foreach ($tutorials as $tutorial)
                        @include('vendor.tutorials._card', ['tutorial' => $tutorial])
                    @endforeach
                </div>
                @if ($tutorials->hasPages())
                    <div class="lc-pager">{{ $tutorials->links() }}</div>
                @endif
            </section>
        @elseif ($filtered)
            {{-- Filters matched nothing --}}
            <div class="lc-empty">
                <span class="lc-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35M8.5 11h5"/></svg></span>
                @if ($filters['q'] !== '' && $filters['category'] !== '')
                    <h2>No matches in {{ $filters['category'] }}</h2>
                    <p>Nothing in this category matches &ldquo;{{ $filters['q'] }}&rdquo;. Try a different word or look in all categories.</p>
                @elseif ($filters['q'] !== '')
                    <h2>No tutorials match your search</h2>
                    <p>We could not find anything for &ldquo;{{ $filters['q'] }}&rdquo;. Check the spelling or try a shorter word.</p>
                @else
                    <h2>No tutorials in {{ $filters['category'] }}</h2>
                    <p>There are no published tutorials in this category yet. Browse the other categories instead.</p>
                @endif
                <a href="{{ route('vendor.tutorials.index') }}" class="lc-btn lc-btn-primary">Clear filters</a>
            </div>
        @endif
    @endif
</div>
</x-vendor-layout>
@endsection
