@include('vendor.tutorials._styles')
<x-admin-layout title="Tutorials" subtitle="YouTube guides shown to approved vendors under How to use App" active="tutorials">
    <x-slot name="actions">
        <x-button :href="route('admin.tutorials.create')" variant="primary" size="sm">Add tutorial</x-button>
    </x-slot>

    @include('admin.cms._flash')

    @php $hasFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== ''; @endphp

    <div class="lc" style="max-width:none" x-data="{ del: null }" @keydown.escape.window="del = null">
        <div class="lc-stats">
            <x-admin.stat label="Total" :value="$stats['total']" tone="neutral" />
            <x-admin.stat label="Published" :value="$stats['published']" tone="success" />
            <x-admin.stat label="Drafts" :value="$stats['draft']" tone="warning" />
        </div>

        <x-admin.filters :action="route('admin.tutorials.index')" :search="$filters['q']" placeholder="Search by title" class="mb-4" :active="$hasFilters">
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
            <div class="lc-empty">
                <span class="lc-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10.5 9.5v5l4-2.5-4-2.5z" fill="currentColor"/></svg></span>
                <h3>{{ $hasFilters ? 'No tutorials match these filters' : 'No tutorials yet' }}</h3>
                <p>{{ $hasFilters ? 'Try a different search, category or status.' : 'Paste a YouTube link, add a title and description, and publish it. It will appear for every approved vendor.' }}</p>
                @if ($hasFilters)
                    <a href="{{ route('admin.tutorials.index') }}" class="lc-btn lc-btn-ghost">Clear filters</a>
                @else
                    <a href="{{ route('admin.tutorials.create') }}" class="lc-btn lc-btn-primary">Add tutorial</a>
                @endif
            </div>
        @else
            <x-admin.table :headers="['Tutorial', 'Category', 'Status', 'Order', 'Published', '']">
                @foreach ($tutorials as $tutorial)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.tutorials.preview', $tutorial) }}" class="lc-admin-thumb" tabindex="-1" aria-hidden="true">
                                    @if ($tutorial->thumbnail_url)<img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy">@endif
                                </a>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.tutorials.edit', $tutorial) }}" class="lc-row-title admin-link">{{ $tutorial->title }}</a>
                                    <div class="lc-badges" style="margin-top:.2rem">
                                        @if ($tutorial->is_featured)<span class="lc-badge lc-badge-featured">Featured</span>@endif
                                        @if ($tutorial->duration)<span class="lc-muted" style="font-size:.75rem">{{ $tutorial->duration }}</span>@endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">{{ $tutorial->category }}</td>
                        <td class="whitespace-nowrap">
                            <span class="lc-badge {{ $tutorial->isPublished() ? 'lc-badge-live' : 'lc-badge-draft' }}">{{ $tutorial->isPublished() ? 'Published' : 'Draft' }}</span>
                        </td>
                        <td class="whitespace-nowrap">{{ $tutorial->display_order }}</td>
                        <td class="whitespace-nowrap">{{ $tutorial->published_at ? $tutorial->published_at->format('d M Y') : 'Not published' }}</td>
                        <td>
                            <div class="lc-row-actions">
                                <a href="{{ route('admin.tutorials.edit', $tutorial) }}" class="lc-btn lc-btn-ghost lc-btn-sm">Edit</a>
                                <a href="{{ route('admin.tutorials.preview', $tutorial) }}" class="lc-btn lc-btn-ghost lc-btn-sm">Preview</a>
                                <form method="POST" action="{{ route($tutorial->isPublished() ? 'admin.tutorials.unpublish' : 'admin.tutorials.publish', $tutorial) }}">@csrf
                                    <button type="submit" class="lc-btn lc-btn-ghost lc-btn-sm">{{ $tutorial->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                                </form>
                                <button type="button" class="lc-btn lc-btn-ghost lc-btn-sm" style="color:#dc2626"
                                        @click="del = { action: @js(route('admin.tutorials.destroy', $tutorial)), title: @js($tutorial->title) }">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>

            <div class="mt-4">{{ $tutorials->links() }}</div>
        @endif

        {{-- Delete confirmation --}}
        <div x-show="del" x-cloak class="lc-modal-backdrop" @click.self="del = null">
            <div class="lc-modal" role="dialog" aria-modal="true" aria-labelledby="del-title" x-effect="if (del) $nextTick(() => $refs.cancel && $refs.cancel.focus())">
                <h2 id="del-title">Delete this tutorial?</h2>
                <p><strong x-text="del && del.title"></strong> will be removed and vendors will no longer be able to watch it.</p>
                <form method="POST" :action="del && del.action">
                    @csrf @method('DELETE')
                    <div class="lc-modal-actions">
                        <button type="button" x-ref="cancel" class="lc-btn lc-btn-ghost" @click="del = null">Cancel</button>
                        <button type="submit" class="lc-btn lc-btn-danger">Delete tutorial</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
