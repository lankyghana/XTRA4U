{{--
    Responsive, privacy-enhanced YouTube player. The src is built on the server from the validated 11-character video ID
    (VendorTutorial::embed_url); nothing the browser sent can change it. No autoplay, lazy loaded, fullscreen allowed.
    The iframe cannot tell us when YouTube refuses to embed a video, so the fallback link is always shown.
--}}
@if ($tutorial->embed_url)
    <div class="relative w-full overflow-hidden rounded-xl bg-black shadow-sm" style="aspect-ratio: 16 / 9;">
        <iframe
            src="{{ $tutorial->embed_url }}?rel=0"
            title="{{ $tutorial->title }}"
            class="absolute inset-0 h-full w-full"
            loading="lazy"
            allowfullscreen
            referrerpolicy="strict-origin-when-cross-origin"
            sandbox="allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox"
            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"></iframe>
    </div>
    <p class="mt-3 text-sm text-gray-600">
        Video not playing? The owner may have restricted embedding, or your network may block YouTube.
        <a href="{{ $tutorial->watch_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-violet underline hover:text-brand-violet-deep">Open it on YouTube</a>.
    </p>
@else
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="alert">This video link is not valid and cannot be played.</div>
@endif
