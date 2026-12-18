@php $picks = \App\Models\VendorTutorial::dashboardPicks(3); @endphp
@if ($picks->isNotEmpty())
    @include('vendor.tutorials._styles')
    <section class="mt-6" aria-labelledby="learn-heading">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-6 py-4">
                <div>
                    <h3 id="learn-heading" class="text-base font-semibold text-gray-900">Learn How to Use XTRA4U</h3>
                    <p class="text-xs text-gray-500">Short video guides from the XTRA4U team</p>
                </div>
                <a href="{{ route('vendor.tutorials.index') }}" class="shrink-0 text-sm font-medium text-brand-violet hover:text-brand-violet-deep">View All Tutorials</a>
            </div>
            <div class="lc grid grid-cols-1 gap-4 px-6 py-6 sm:grid-cols-3" style="max-width:none">
                @foreach ($picks as $pick)
                    <div class="lc-card" style="box-shadow:none">
                        <a href="{{ route('vendor.tutorials.show', $pick->id) }}" class="lc-thumb" tabindex="-1" aria-hidden="true">
                            @if ($pick->thumbnail_url)<img src="{{ $pick->thumbnail_url }}" alt="" loading="lazy">@endif
                            <span class="lc-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 001.53.85l10.8-6.86a1 1 0 000-1.7L9.53 4.29A1 1 0 008 5.14z"/></svg></span>
                            @if ($pick->duration)<span class="lc-duration">{{ $pick->duration }}</span>@endif
                        </a>
                        <div class="lc-card-body">
                            <p class="lc-title lc-clamp-2" style="font-size:.95rem"><a href="{{ route('vendor.tutorials.show', $pick->id) }}">{{ $pick->title }}</a></p>
                            <div class="lc-foot">
                                <span class="lc-date">{{ $pick->category }}</span>
                                <a href="{{ route('vendor.tutorials.show', $pick->id) }}" class="lc-btn lc-btn-primary lc-btn-sm">Watch<span class="sr-only">: {{ $pick->title }}</span></a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
