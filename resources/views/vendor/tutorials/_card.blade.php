@php /** @var \App\Models\VendorTutorial $tutorial */ $url = route('vendor.tutorials.show', $tutorial->id); @endphp
<article class="lc-card">
    <a href="{{ $url }}" class="lc-thumb" tabindex="-1" aria-hidden="true">
        @if ($tutorial->thumbnail_url)
            <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy">
        @endif
        <span class="lc-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 001.53.85l10.8-6.86a1 1 0 000-1.7L9.53 4.29A1 1 0 008 5.14z"/></svg></span>
        @if ($tutorial->duration)<span class="lc-duration">{{ $tutorial->duration }}</span>@endif
    </a>
    <div class="lc-card-body">
        <div class="lc-badges">
            <span class="lc-badge">{{ $tutorial->category }}</span>
            @if ($tutorial->is_featured)<span class="lc-badge lc-badge-featured">Featured</span>@endif
        </div>
        <h3 class="lc-title lc-clamp-2"><a href="{{ $url }}">{{ $tutorial->title }}</a></h3>
        <p class="lc-desc lc-clamp-3">{{ \Illuminate\Support\Str::limit($tutorial->description, 180) }}</p>
        <div class="lc-foot">
            <span class="lc-date">{{ $tutorial->published_at?->format('d M Y') }}</span>
            <a href="{{ $url }}" class="lc-btn lc-btn-primary lc-btn-sm">
                Watch Tutorial<span class="sr-only">: {{ $tutorial->title }}</span>
            </a>
        </div>
    </div>
</article>
