<x-admin-layout title="Tutorials" subtitle="YouTube guides shown to approved vendors in their Tutorials menu" active="tutorials">
    <x-slot name="actions">
        <x-button :href="route('admin.tutorials.create')" variant="primary" size="sm">Add tutorial</x-button>
    </x-slot>

    @include('admin.cms._flash')

    <x-admin.filters :action="route('admin.tutorials.index')" :search="$filters['q']" placeholder="Search by title" class="mb-4"
                     :active="$filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== ''">
        <div>
            <label for="filter-category" class="sr-only">Category</label>
            <select id="filter-category" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $c)
                    <option value="{{ $c }}" @selected($filters['category'] === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-status" class="sr-only">Status</label>
            <select id="filter-status" name="status">
                <option value="">Any status</option>
                <option value="published" @selected($filters['status'] === 'published')>Published</option>
                <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
            </select>
        </div>
    </x-admin.filters>

    @if ($tutorials->isEmpty())
        <x-admin.empty
            :title="($filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== '') ? 'No tutorials match these filters' : 'No tutorials yet'"
            description="Paste a YouTube link, add a title and description, and publish it to make it appear in every approved vendor's Tutorials page.">
            <x-button :href="route('admin.tutorials.create')" variant="primary" size="sm">Add tutorial</x-button>
        </x-admin.empty>
    @else
        <x-admin.table :headers="['Video', 'Category', 'Status', 'Order', 'Created', '']">
            @foreach ($tutorials as $tutorial)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if ($tutorial->thumbnail_url)
                                <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy" class="h-12 w-20 flex-shrink-0 rounded object-cover">
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('admin.tutorials.edit', $tutorial) }}" class="admin-link font-medium">{{ $tutorial->title }}</a>
                                @if ($tutorial->is_featured)
                                    <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/25">Featured</span>
                                @endif
                                @if ($tutorial->duration)<p class="text-xs text-gray-500">{{ $tutorial->duration }}</p>@endif
                            </div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">{{ $tutorial->category }}</td>
                    <td class="whitespace-nowrap">
                        @if ($tutorial->isPublished())<x-admin.status status="active" label="Published" />@else<x-admin.status status="pending" label="Draft" />@endif
                    </td>
                    <td class="whitespace-nowrap">{{ $tutorial->display_order }}</td>
                    <td class="whitespace-nowrap">{{ $tutorial->created_at?->format('d M Y') }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-button :href="route('admin.tutorials.edit', $tutorial)" variant="secondary" size="sm">Edit</x-button>
                        <x-button :href="route('admin.tutorials.preview', $tutorial)" variant="ghost" size="sm">Preview</x-button>
                        <form method="POST" action="{{ route($tutorial->isPublished() ? 'admin.tutorials.unpublish' : 'admin.tutorials.publish', $tutorial) }}" class="inline">@csrf
                            <x-button type="submit" variant="ghost" size="sm">{{ $tutorial->isPublished() ? 'Unpublish' : 'Publish' }}</x-button>
                        </form>
                        <form method="POST" action="{{ route('admin.tutorials.destroy', $tutorial) }}" class="inline"
                              onsubmit="return confirm('Delete this tutorial? Vendors will no longer be able to watch it.')">@csrf @method('DELETE')
                            <x-button type="submit" variant="ghost" size="sm" class="!text-red-600">Delete</x-button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-4">{{ $tutorials->links() }}</div>
    @endif
</x-admin-layout>
