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

    <div class="max-w-4xl">
        @include('vendor.tutorials._player', ['tutorial' => $tutorial])

        <div class="mt-6">
            <div class="mb-2 flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $tutorial->category }}</span>
                @if ($tutorial->duration)<span class="text-xs text-gray-500">{{ $tutorial->duration }}</span>@endif
                @if ($tutorial->is_featured)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/25">Featured</span>@endif
            </div>
            <h2 class="text-xl font-semibold text-gray-900">{{ $tutorial->title }}</h2>
            <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $tutorial->description }}</div>
        </div>
    </div>
</x-admin-layout>
