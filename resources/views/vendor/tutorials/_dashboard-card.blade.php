@php $picks = \App\Models\VendorTutorial::dashboardPicks(3); @endphp
@if ($picks->isNotEmpty())
    <section class="mt-6" aria-labelledby="learn-heading">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-6 py-4">
                <div>
                    <h3 id="learn-heading" class="text-base font-semibold text-gray-900">Learn How to Use XTRA4U</h3>
                    <p class="text-xs text-gray-500">Short video guides from the XTRA4U team</p>
                </div>
                <a href="{{ route('vendor.tutorials.index') }}" class="shrink-0 text-sm font-medium text-brand-violet hover:text-brand-violet-deep">View All Tutorials</a>
            </div>
            <div class="grid grid-cols-1 gap-4 px-6 py-6 sm:grid-cols-3">
                @foreach ($picks as $pick)
                    <div class="flex flex-col">
                        <a href="{{ route('vendor.tutorials.show', $pick->id) }}" class="block overflow-hidden rounded-lg bg-gray-100" style="aspect-ratio: 16 / 9;" tabindex="-1" aria-hidden="true">
                            @if ($pick->thumbnail_url)<img src="{{ $pick->thumbnail_url }}" alt="" loading="lazy" class="h-full w-full object-cover">@endif
                        </a>
                        <p class="mt-2 flex-1 text-sm font-medium text-gray-900">{{ $pick->title }}</p>
                        <div class="mt-2">
                            <x-button :href="route('vendor.tutorials.show', $pick->id)" variant="outline" size="sm">Watch<span class="sr-only">: {{ $pick->title }}</span></x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
