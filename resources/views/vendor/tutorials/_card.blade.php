@php /** @var \App\Models\VendorTutorial $tutorial */ @endphp
<article class="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <a href="{{ route('vendor.tutorials.show', $tutorial->id) }}" class="relative block bg-gray-100" style="aspect-ratio: 16 / 9;" tabindex="-1" aria-hidden="true">
        @if ($tutorial->thumbnail_url)
            <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy" class="h-full w-full object-cover">
        @endif
        @if ($tutorial->duration)
            <span class="absolute rounded bg-gray-900 px-1.5 py-0.5 text-xs font-medium text-white" style="right:.5rem;bottom:.5rem;opacity:.9">{{ $tutorial->duration }}</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        <div class="mb-2 flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $tutorial->category }}</span>
            @if ($tutorial->is_featured)
                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/25">Featured</span>
            @endif
        </div>
        <h3 class="text-base font-semibold text-gray-900">{{ $tutorial->title }}</h3>
        <p class="mt-1 flex-1 text-sm text-gray-600">{{ \Illuminate\Support\Str::limit($tutorial->description, 120) }}</p>
        <div class="mt-4">
            <x-button :href="route('vendor.tutorials.show', $tutorial->id)" variant="primary" size="sm" class="w-full sm:w-auto">
                <span class="sr-only">Watch </span>Watch Video<span class="sr-only">: {{ $tutorial->title }}</span>
            </x-button>
        </div>
    </div>
</article>
