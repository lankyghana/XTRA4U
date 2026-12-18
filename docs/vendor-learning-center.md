# Vendor Learning Center

Admin-managed YouTube tutorials that approved vendors watch inside their dashboard. YouTube hosts the video; XTRA4U stores only metadata and the validated 11-character video ID. No YouTube API key, no new auth guard, no outbound HTTP.

## Workflow

**Admin** (`Admin > Support > Tutorials`): Add tutorial -> paste a normal YouTube link, title, description, category (fixed list in `VendorTutorial::CATEGORIES`), optional duration (`04:35` or `1:02:30`), featured, display order, status. The form shows a live preview card (thumbnail, category, status, title) as soon as the link is recognised. Save as **Draft** to hide it, or **Published** to show it to vendors. The list shows Total / Published / Draft counts, a thumbnail, category, status, display order and publication date per row, with title search, category and status filters, pagination, Edit, Preview, Publish/Unpublish and Delete (soft delete, behind an in-page confirmation dialog).

**Vendor** (`How to use App` in the sidebar, `/vendor/tutorials`, page heading "Learning Centre"): a header with the tutorial count, a search box and category dropdown (with Clear filters), a prominent hero tutorial (the first admin-featured one, otherwise the newest) shown only on the unfiltered first page and never repeated in the grid, then an "All tutorials" grid of cards (3 / 2 / 1 columns depending on the width of the content area; 12 per page, featured first, then display order, then newest). Empty states cover: nothing published, no search match, no tutorials in a category, and both. The watch page has the player, category, date, duration, full description, a Back link and a Related tutorials list (same category only; hidden when there are none). The vendor dashboard shows up to three picks under "Learn How to Use XTRA4U"; it hides itself when nothing is published.

## Data

Table `vendor_tutorials` (migration `2026_12_18_000001_create_vendor_tutorials_table`): `id, title(150), description, youtube_url, youtube_video_id(11), category(60), duration(8,null), is_featured, status(draft|published), display_order, published_at, created_by, updated_by, timestamps, deleted_at`.
Indexes on `status`, `category`, `display_order`, `published_at`, plus a composite `(status, is_featured, display_order, published_at)` for the vendor listing. No foreign keys and no link to orders, payments, wallets or any existing table. `created_by` / `updated_by` hold `guard:id` (`admin:3`, `web:7`), the same convention as the CMS, because Admin and User ids share no table.

## Routes

| Realm | Method + path | Name |
|---|---|---|
| Admin (`admin.only`) | GET/POST `/admin/tutorials` | `admin.tutorials.index` / `.store` |
| | GET `/admin/tutorials/create` | `.create` |
| | GET `/admin/tutorials/{tutorial}/edit`, PUT/PATCH `/{tutorial}`, DELETE `/{tutorial}` | `.edit` / `.update` / `.destroy` |
| | GET `/{tutorial}/preview`, POST `/{tutorial}/publish`, POST `/{tutorial}/unpublish` | `.preview` / `.publish` / `.unpublish` |
| Vendor (`vendor.approved`) | GET `/vendor/tutorials` | `vendor.tutorials.index` |
| | GET `/vendor/tutorials/{tutorial}` (numeric id) | `vendor.tutorials.show` |

## YouTube URL validation (`App\Support\YouTubeUrl`)

The admin form request calls `YouTubeUrl::extractVideoId()`; the ID is **never** read from the request. Accepted: `youtube.com | www.youtube.com | m.youtube.com` (`/watch?v=ID`, `/shorts/ID`, `/embed/ID`), `youtube-nocookie.com` (`/embed/ID`), `youtu.be/ID`; http or https only. Rejected: any other host (exact match, so look-alikes and `youtube.com.evil.com` fail), credentials, ports, backslashes, whitespace/markup (pasted iframe HTML), playlist-only links, the `videoseries` pseudo-ID, IDs that are not `[A-Za-z0-9_-]{11}`, and inputs over 2048 chars. The stored `youtube_url` is rewritten to `https://www.youtube.com/watch?v=ID`. The embed (`https://www.youtube-nocookie.com/embed/ID`), thumbnail (`https://i.ytimg.com/vi/ID/hqdefault.jpg`) and "open on YouTube" link are rebuilt from the ID on every render, and return nothing if the stored ID is somehow invalid. The browser-side preview in the form is a convenience only.

The player iframe is lazy-loaded, sandboxed, allows fullscreen and does not autoplay. The page carries a fallback "Open it on YouTube" link because an iframe cannot report that the owner disabled embedding.

## Authorization

- Admin routes: `admin.only` middleware (authorizes before route-model binding), repeated in `VendorTutorialRequest::authorize()` via `AdminAccess` (fails closed). Vendors and guests are redirected to the admin login; a non-admin `web` user gets 403.
- Vendor routes: `vendor.approved`. Every vendor query starts at `VendorTutorial::published()` (status = published AND not soft-deleted); a draft, unpublished or deleted id is a plain 404, indistinguishable from a missing id.
- Vendors have no write routes. All admin-entered text is escaped with Blade `{{ }}`; nothing uses `{!! !!}`, `x-html` or `innerHTML`.
- CSP: `frame-src https://www.youtube-nocookie.com` is added **only** on `vendor.tutorials.show` and `admin.tutorials.preview` (same pattern as the support-chat microphone). Thumbnails already fall under `img-src https:`.

## Deployment

1. Deploy, then `php artisan migrate` (adds one new table, touches nothing else).
2. No queue worker, scheduler, config or `.env` change is needed. The views use Tailwind utility classes, and `public/build` is committed: the views were written to use only classes already present in the committed `public/build` CSS (checked against the compiled file), so no rebuild is required. The Learning Centre styles are plain scoped CSS (`resources/views/vendor/tutorials/_styles.blade.php`, classes prefixed `lc-`, pushed to the `styles` stack once per page), not new Tailwind utilities, precisely so that nothing depends on `npm run build`.
3. The dashboard card catches query failures, so deploying code a moment before the migration cannot break the vendor dashboard.
4. Tests: `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/LearningCenter`.
