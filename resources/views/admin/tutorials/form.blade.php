@php
    $isNew = ! $tutorial->exists;
    $err = fn (string $f) => $errors->first($f);
@endphp

<x-admin-layout :title="$isNew ? 'Add tutorial' : 'Edit tutorial'" subtitle="Paste a normal YouTube link. No embed code needed." active="tutorials">
    <x-slot name="actions">
        <x-button :href="route('admin.tutorials.index')" variant="secondary" size="sm">Back to tutorials</x-button>
    </x-slot>

    @include('admin.cms._flash', ['hideErrors' => true])

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Please fix the highlighted fields below.</div>
    @endif

    <form method="POST" action="{{ $isNew ? route('admin.tutorials.store') : route('admin.tutorials.update', $tutorial) }}"
          class="max-w-3xl space-y-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm" novalidate
          x-data="{
              url: @js(old('youtube_url', $tutorial->youtube_url ?? '')),
              // Convenience preview only. The server re-validates the link and derives the real video ID itself.
              get videoId() {
                  let u;
                  try { u = new URL(this.url.trim()); } catch (e) { return null; }
                  if (!['http:', 'https:'].includes(u.protocol) || u.username || u.password || u.port) return null;
                  const h = u.hostname.toLowerCase();
                  const seg = u.pathname.split('/').filter(Boolean);
                  let id = null;
                  if (['youtu.be', 'www.youtu.be'].includes(h)) id = seg.length === 1 ? seg[0] : null;
                  else if (['youtube-nocookie.com', 'www.youtube-nocookie.com'].includes(h)) id = (seg.length === 2 && seg[0] === 'embed') ? seg[1] : null;
                  else if (['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(h)) {
                      if (seg.length === 1 && seg[0] === 'watch') id = u.searchParams.get('v');
                      else if (seg.length === 2 && ['shorts', 'embed'].includes(seg[0])) id = seg[1];
                  }
                  return (id && /^[A-Za-z0-9_-]{11}$/.test(id) && id !== 'videoseries') ? id : null;
              }
          }">
        @csrf
        @unless ($isNew) @method('PUT') @endunless

        <div>
            <label for="title" class="block text-sm font-semibold text-gray-700">Video title</label>
            <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title', $tutorial->title) }}" class="mt-1 block w-full" aria-describedby="title-error">
            @if ($err('title'))<p id="title-error" class="mt-1 text-sm text-red-600">{{ $err('title') }}</p>@endif
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-gray-700">Description</label>
            <textarea id="description" name="description" rows="5" maxlength="2000" required class="mt-1 block w-full">{{ old('description', $tutorial->description) }}</textarea>
            <p class="mt-1 text-xs text-gray-500">Plain text only. Explain what the vendor will learn.</p>
            @if ($err('description'))<p class="mt-1 text-sm text-red-600">{{ $err('description') }}</p>@endif
        </div>

        <div>
            <label for="youtube_url" class="block text-sm font-semibold text-gray-700">YouTube link</label>
            <input id="youtube_url" name="youtube_url" type="url" maxlength="2048" required x-model="url" placeholder="https://www.youtube.com/watch?v=..." class="mt-1 block w-full">
            <p class="mt-1 text-xs text-gray-500">Copy the link from YouTube's address bar or Share button (youtube.com or youtu.be). Playlists and embed code are not accepted.</p>
            @if ($err('youtube_url'))<p class="mt-1 text-sm text-red-600">{{ $err('youtube_url') }}</p>@endif

            <div class="mt-3" aria-live="polite">
                <template x-if="videoId">
                    <div class="flex items-center gap-3">
                        <img :src="'https://i.ytimg.com/vi/' + videoId + '/hqdefault.jpg'" alt="Video thumbnail preview" class="h-20 rounded object-cover" style="width:9rem">
                        <p class="text-sm text-green-700">Link recognised.</p>
                    </div>
                </template>
                <template x-if="url.trim() !== '' && !videoId">
                    <p class="text-sm text-red-600">This does not look like a YouTube video link.</p>
                </template>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="category" class="block text-sm font-semibold text-gray-700">Category</label>
                <select id="category" name="category" required class="mt-1 block w-full">
                    <option value="">Choose a category</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c }}" @selected(old('category', $tutorial->category) === $c)>{{ $c }}</option>
                    @endforeach
                </select>
                @if ($err('category'))<p class="mt-1 text-sm text-red-600">{{ $err('category') }}</p>@endif
            </div>
            <div>
                <label for="duration" class="block text-sm font-semibold text-gray-700">Duration <span class="font-normal text-gray-500">(optional)</span></label>
                <input id="duration" name="duration" type="text" maxlength="8" placeholder="04:35" value="{{ old('duration', $tutorial->duration) }}" class="mt-1 block w-full">
                @if ($err('duration'))<p class="mt-1 text-sm text-red-600">{{ $err('duration') }}</p>@endif
            </div>
            <div>
                <label for="display_order" class="block text-sm font-semibold text-gray-700">Display order</label>
                <input id="display_order" name="display_order" type="number" min="0" max="9999" value="{{ old('display_order', $tutorial->display_order ?? 0) }}" class="mt-1 block w-full">
                <p class="mt-1 text-xs text-gray-500">Lower numbers appear first. Featured videos always come before others.</p>
                @if ($err('display_order'))<p class="mt-1 text-sm text-red-600">{{ $err('display_order') }}</p>@endif
            </div>
            <div>
                <label for="status" class="block text-sm font-semibold text-gray-700">Status</label>
                <select id="status" name="status" class="mt-1 block w-full">
                    <option value="draft" @selected(old('status', $tutorial->status) === 'draft')>Draft (hidden from vendors)</option>
                    <option value="published" @selected(old('status', $tutorial->status) === 'published')>Published (visible to vendors)</option>
                </select>
                @if ($err('status'))<p class="mt-1 text-sm text-red-600">{{ $err('status') }}</p>@endif
            </div>
        </div>

        <div>
            <input type="hidden" name="is_featured" value="0">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $tutorial->is_featured))> Featured (shown in the Featured section)
            </label>
        </div>

        <div class="flex justify-end gap-2">
            <x-button :href="route('admin.tutorials.index')" variant="secondary">Cancel</x-button>
            <x-button type="submit" variant="primary">{{ $isNew ? 'Add tutorial' : 'Save changes' }}</x-button>
        </div>
    </form>
</x-admin-layout>
