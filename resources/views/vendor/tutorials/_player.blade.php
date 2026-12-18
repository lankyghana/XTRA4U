{{--
    Responsive, privacy-enhanced YouTube player. The src is built on the server from the validated 11-character video ID
    (VendorTutorial::embed_url); nothing the browser sent can change it. No autoplay, lazy loaded, fullscreen allowed.
    The iframe cannot tell us when YouTube refuses to embed a video, so the fallback link is always shown.
    Styles: vendor.tutorials._styles (the including page must include it).
--}}
@if ($tutorial->embed_url)
    <div class="lc-player">
        <iframe
            src="{{ $tutorial->embed_url }}?rel=0"
            title="{{ $tutorial->title }}"
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin"
            sandbox="allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox"
            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"></iframe>
    </div>
    <p class="lc-note">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
        <span>Video not playing? The owner may have restricted embedding, or your network may block YouTube.
            <a href="{{ $tutorial->watch_url }}" target="_blank" rel="noopener noreferrer">Open it on YouTube</a>.</span>
    </p>
@else
    <div class="lc-alert" role="alert">This video link is not valid and cannot be played.</div>
@endif
