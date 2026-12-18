@include('vendor.tutorials._styles')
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

    <div class="lc" style="max-width:none">
    <form method="POST" action="{{ $isNew ? route('admin.tutorials.store') : route('admin.tutorials.update', $tutorial) }}" novalidate
          class="lc-form"
          x-data="{
              url: @js((string) old('youtube_url', $tutorial->youtube_url ?? '')),
              urlInitial: @js((string) old('youtube_url', $tutorial->youtube_url ?? '')),
              title: @js((string) old('title', $tutorial->title ?? '')),
              category: @js((string) old('category', $tutorial->category ?? '')),
              duration: @js((string) old('duration', $tutorial->duration ?? '')),
              status: @js((string) old('status', $tutorial->status ?? 'draft')),
              featured: @js((bool) old('is_featured', $tutorial->is_featured)),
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
            <section class="lc-panel">
                <h2 class="lc-panel-title">Video</h2>
                <div class="lc-fields">
                    <div>
                        <label for="youtube_url" class="lc-label">YouTube link</label>
                        <input id="youtube_url" name="youtube_url" type="url" maxlength="2048" required x-model="url" class="block w-full {{ $err('youtube_url') ? 'lc-invalid' : '' }}"
                               placeholder="https://www.youtube.com/watch?v=..." aria-describedby="url-help" @if ($err('youtube_url')) aria-invalid="true" @endif>
                        <p id="url-help" class="lc-help">Copy it from YouTube's address bar or Share button (youtube.com or youtu.be). Playlists and embed code are not accepted.</p>
                        @if ($err('youtube_url'))<p class="lc-error" x-show="url === urlInitial">{{ $err('youtube_url') }}</p>@endif
                        <p class="lc-ok" x-show="videoId" x-cloak>Link recognised. The thumbnail is shown on the right.</p>
                        <p class="lc-error" x-show="url.trim() !== '' && !videoId && url !== urlInitial" x-cloak>This does not look like a YouTube video link.</p>
                    </div>
                </div>
            </section>

            <section class="lc-panel">
                <h2 class="lc-panel-title">Details</h2>
                <div class="lc-fields">
                    <div>
                        <label for="title" class="lc-label">Title</label>
                        <input id="title" name="title" type="text" maxlength="150" required x-model="title" class="block w-full {{ $err('title') ? 'lc-invalid' : '' }}"
                               placeholder="e.g. How to place your first order" @if ($err('title')) aria-invalid="true" @endif>
                        @if ($err('title'))<p class="lc-error">{{ $err('title') }}</p>@endif
                    </div>
                    <div>
                        <label for="description" class="lc-label">Description</label>
                        <textarea id="description" name="description" rows="6" maxlength="2000" required class="block w-full {{ $err('description') ? 'lc-invalid' : '' }}"
                                  placeholder="What will vendors learn from this video? Plain text only." @if ($err('description')) aria-invalid="true" @endif>{{ old('description', $tutorial->description) }}</textarea>
                        <p class="lc-help">Up to 2,000 characters. Line breaks are kept.</p>
                        @if ($err('description'))<p class="lc-error">{{ $err('description') }}</p>@endif
                    </div>
                    <div class="lc-fields-2">
                        <div>
                            <label for="category" class="lc-label">Category</label>
                            <select id="category" name="category" required x-model="category" class="block w-full {{ $err('category') ? 'lc-invalid' : '' }}" @if ($err('category')) aria-invalid="true" @endif>
                                <option value="">Choose a category</option>
                                @foreach ($categories as $c)
                                    <option value="{{ $c }}">{{ $c }}</option>
                                @endforeach
                            </select>
                            @if ($err('category'))<p class="lc-error">{{ $err('category') }}</p>@endif
                        </div>
                        <div>
                            <label for="duration" class="lc-label">Duration <span class="lc-opt">(optional)</span></label>
                            <input id="duration" name="duration" type="text" maxlength="8" x-model="duration" placeholder="04:35" class="block w-full {{ $err('duration') ? 'lc-invalid' : '' }}" @if ($err('duration')) aria-invalid="true" @endif>
                            <p class="lc-help">Minutes:seconds, e.g. 04:35, or 1:02:30.</p>
                            @if ($err('duration'))<p class="lc-error">{{ $err('duration') }}</p>@endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="lc-panel">
                <h2 class="lc-panel-title">Publishing</h2>
                <div class="lc-fields">
                    <div class="lc-fields-2">
                        <div>
                            <label for="status" class="lc-label">Status</label>
                            <select id="status" name="status" x-model="status" class="block w-full {{ $err('status') ? 'lc-invalid' : '' }}">
                                <option value="draft">Draft (hidden from vendors)</option>
                                <option value="published">Published (visible to vendors)</option>
                            </select>
                            @if ($err('status'))<p class="lc-error">{{ $err('status') }}</p>@endif
                        </div>
                        <div>
                            <label for="display_order" class="lc-label">Display order</label>
                            <input id="display_order" name="display_order" type="number" min="0" max="9999" value="{{ old('display_order', $tutorial->display_order ?? 0) }}" class="block w-full {{ $err('display_order') ? 'lc-invalid' : '' }}">
                            <p class="lc-help">Lower numbers appear first.</p>
                            @if ($err('display_order'))<p class="lc-error">{{ $err('display_order') }}</p>@endif
                        </div>
                    </div>
                    <div>
                        <input type="hidden" name="is_featured" value="0">
                        <label class="lc-check">
                            <input type="checkbox" name="is_featured" value="1" x-model="featured">
                            <span><strong>Feature this tutorial</strong><br><span class="lc-muted">Featured tutorials are shown first, and the top one is highlighted at the top of the vendor page.</span></span>
                        </label>
                    </div>
                </div>
            </section>

            <div class="lc-form-actions">
                <a href="{{ route('admin.tutorials.index') }}" class="lc-btn lc-btn-ghost">Cancel</a>
                <button type="submit" class="lc-btn lc-btn-primary">{{ $isNew ? 'Add tutorial' : 'Save changes' }}</button>
            </div>
        </div>

        {{-- Live preview --}}
        <aside aria-label="Preview">
            <div class="lc-sticky">
                <p class="lc-panel-title" style="margin-bottom:.5rem">Preview</p>
                <div class="lc-preview">
                    <div class="lc-thumb">
                        <template x-if="videoId"><img :src="'https://i.ytimg.com/vi/' + videoId + '/hqdefault.jpg'" alt="Video thumbnail preview"></template>
                        <div class="lc-preview-ph" x-show="!videoId">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10.5 9.5v5l4-2.5-4-2.5z" fill="currentColor"/></svg>
                            <span>The thumbnail appears here once you paste a valid YouTube link</span>
                        </div>
                        <span class="lc-play" x-show="videoId" x-cloak><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 001.53.85l10.8-6.86a1 1 0 000-1.7L9.53 4.29A1 1 0 008 5.14z"/></svg></span>
                        <span class="lc-duration" x-show="videoId && duration.trim() !== ''" x-text="duration" x-cloak></span>
                    </div>
                    <div class="lc-card-body">
                        <div class="lc-badges">
                            <span class="lc-badge" x-show="category" x-text="category" x-cloak></span>
                            <span class="lc-badge lc-badge-featured" x-show="featured" x-cloak>Featured</span>
                            <span class="lc-badge" :class="status === 'published' ? 'lc-badge-live' : 'lc-badge-draft'" x-text="status === 'published' ? 'Published' : 'Draft'"></span>
                        </div>
                        <p class="lc-title lc-clamp-2" x-text="title.trim() !== '' ? title : 'Your tutorial title'"></p>
                    </div>
                </div>
                <p class="lc-help" style="margin-top:.6rem">This is roughly how it looks on the vendor page.</p>
            </div>
        </aside>
    </form>
    </div>
</x-admin-layout>
