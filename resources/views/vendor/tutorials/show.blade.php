@extends('layouts.vendor')

@section('title', $tutorial->title.' - Learning Centre - XTRA4U')

@section('content')
@include('vendor.tutorials._styles')
<x-vendor-layout :vendor="$vendor" title="Learning Centre" subtitle="Step-by-step video guides for XTRA4U vendors" active="tutorials">
<div class="lc">
    <a href="{{ route('vendor.tutorials.index') }}" class="lc-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19l-7-7 7-7"/></svg>
        Back to tutorials
    </a>

    <div class="lc-watch {{ $related->isEmpty() ? 'lc-watch-solo' : '' }}">
        <div>
            @include('vendor.tutorials._player', ['tutorial' => $tutorial])

            <article class="lc-detail">
                <div class="lc-badges">
                    <span class="lc-badge">{{ $tutorial->category }}</span>
                    @if ($tutorial->is_featured)<span class="lc-badge lc-badge-featured">Featured</span>@endif
                </div>
                <h2 class="lc-detail-title">{{ $tutorial->title }}</h2>
                <div class="lc-meta">
                    @if ($tutorial->published_at)<span>Published {{ $tutorial->published_at->format('d M Y') }}</span>@endif
                    @if ($tutorial->duration)<span>{{ $tutorial->duration }}</span>@endif
                </div>
                <div class="lc-prose">{{ $tutorial->description }}</div>
            </article>
        </div>

        @if ($related->isNotEmpty())
            <aside class="lc-side" aria-labelledby="related-heading">
                <h2 id="related-heading" class="lc-side-title">Related tutorials</h2>
                @foreach ($related as $item)
                    <a href="{{ route('vendor.tutorials.show', $item->id) }}" class="lc-rel">
                        <span class="lc-thumb lc-thumb-sm" aria-hidden="true">
                            @if ($item->thumbnail_url)<img src="{{ $item->thumbnail_url }}" alt="" loading="lazy">@endif
                            <span class="lc-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 001.53.85l10.8-6.86a1 1 0 000-1.7L9.53 4.29A1 1 0 008 5.14z"/></svg></span>
                            @if ($item->duration)<span class="lc-duration">{{ $item->duration }}</span>@endif
                        </span>
                        <span>
                            <span class="lc-rel-title lc-clamp-3" style="display:-webkit-box">{{ $item->title }}</span>
                            <span class="lc-rel-meta" style="display:block">{{ $item->category }}</span>
                        </span>
                    </a>
                @endforeach
            </aside>
        @endif
    </div>
</div>
</x-vendor-layout>
@endsection
