@include('vendor.tutorials._styles')
<x-admin-layout title="Preview tutorial" subtitle="This is how the video appears to vendors" active="tutorials">
    <x-slot name="actions">
        <x-button :href="route('admin.tutorials.edit', $tutorial)" variant="secondary" size="sm">Edit</x-button>
        <x-button :href="route('admin.tutorials.index')" variant="secondary" size="sm">Back to list</x-button>
    </x-slot>

    @unless ($tutorial->isPublished())
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="status">
            This tutorial is a <strong>draft</strong>. Vendors cannot see it until you publish it.
        </div>
    @endunless

    <div class="lc" style="max-width:56rem; margin-left:0">
        @include('vendor.tutorials._player', ['tutorial' => $tutorial])

        <article class="lc-detail">
            <div class="lc-badges">
                <span class="lc-badge">{{ $tutorial->category }}</span>
                @if ($tutorial->is_featured)<span class="lc-badge lc-badge-featured">Featured</span>@endif
                <span class="lc-badge {{ $tutorial->isPublished() ? 'lc-badge-live' : 'lc-badge-draft' }}">{{ $tutorial->isPublished() ? 'Published' : 'Draft' }}</span>
            </div>
            <h2 class="lc-detail-title">{{ $tutorial->title }}</h2>
            <div class="lc-meta">
                @if ($tutorial->published_at)<span>Published {{ $tutorial->published_at->format('d M Y') }}</span>@endif
                @if ($tutorial->duration)<span>{{ $tutorial->duration }}</span>@endif
            </div>
            <div class="lc-prose">{{ $tutorial->description }}</div>
        </article>
    </div>
</x-admin-layout>
