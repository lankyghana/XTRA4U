{{--
    Scoped styles for the Tutorials (Learning Centre) feature, shared by the vendor pages, the dashboard card and the
    admin pages. Plain CSS on purpose: `public/build` is committed and deploys do not run npm, so new Tailwind utility
    classes would not exist in production. Everything is prefixed `lc-` and uses the existing brand tokens from app.css.

    Layout adapts to the width of the content area (container queries), not the viewport, because the vendor and admin
    shells put a sidebar beside the page.
--}}
@pushOnce('styles', 'lc-styles')
<style>
@verbatim
.lc { max-width: 80rem; margin: 0 auto; container-type: inline-size; container-name: lc; color: #111827; }
.lc, .lc * { box-sizing: border-box; }
.lc a { text-decoration: none; }
.lc-muted { color: #6b7280; }

/* ---------- Header banner ---------- */
.lc-banner { position: relative; overflow: hidden; display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem; margin-bottom: 1.25rem; border: 1px solid #e3defc; border-radius: 1rem; background: linear-gradient(120deg, var(--color-brand-violet-soft, #ede9fe) 0%, #fff 75%); }
.lc-banner::after { content: ""; position: absolute; right: -2.5rem; top: -3.5rem; width: 11rem; height: 11rem; border-radius: 9999px; background: radial-gradient(circle, rgb(83 58 253 / .12), transparent 70%); pointer-events: none; }
.lc-banner-icon { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: .75rem; background: var(--color-brand-violet, #533afd); color: #fff; box-shadow: 0 6px 14px rgb(83 58 253 / .3); }
.lc-banner-icon svg { width: 1.4rem; height: 1.4rem; }
.lc-banner-title { font-size: 1rem; font-weight: 700; color: var(--color-brand-dark, #1c1e54); }
.lc-banner-sub { font-size: .875rem; color: #4b5563; }
.lc-pill { margin-left: auto; position: relative; z-index: 1; display: none; padding: .3rem .8rem; border-radius: 9999px; background: #fff; border: 1px solid #e3defc; font-size: .8rem; font-weight: 600; color: var(--color-brand-violet-deep, #4434d4); white-space: nowrap; }
@container lc (min-width: 36rem) { .lc-pill { display: inline-block; } }

/* ---------- Search + filters ---------- */
.lc-filters { display: grid; gap: .75rem; padding: .75rem; margin-bottom: 1.5rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; box-shadow: 0 1px 2px rgb(16 24 40 / .04); }
@container lc (min-width: 46rem) { .lc-filters { grid-template-columns: minmax(0, 1fr) 15rem auto; align-items: center; } }
.lc-field { position: relative; }
.lc-ico { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); width: 1.1rem; height: 1.1rem; color: #9ca3af; pointer-events: none; }
.lc-input, .lc-select { width: 100%; height: 2.75rem; padding: 0 .9rem; border: 1px solid #d1d5db; border-radius: .75rem; background-color: #fff; color: #111827; font-size: .9375rem; transition: border-color .15s, box-shadow .15s; }
.lc-input { padding-left: 2.6rem; }
.lc-input::placeholder { color: #9ca3af; }
.lc-select { appearance: none; -webkit-appearance: none; padding-right: 2.5rem; cursor: pointer; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .85rem center; background-size: 1.1rem; }
.lc-input:focus, .lc-select:focus { outline: none; border-color: var(--color-brand-violet, #533afd); box-shadow: 0 0 0 3px rgb(83 58 253 / .18); }
.lc-actions { display: flex; gap: .5rem; }
.lc-actions .lc-btn { flex: 1; }
@container lc (min-width: 46rem) { .lc-actions .lc-btn { flex: none; } }

.lc-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.75rem; padding: 0 1.2rem; border: 1px solid transparent; border-radius: .75rem; font-size: .9rem; font-weight: 600; line-height: 1; white-space: nowrap; cursor: pointer; transition: background-color .15s, border-color .15s, box-shadow .15s, color .15s; }
.lc-btn svg { width: 1rem; height: 1rem; flex-shrink: 0; }
.lc-btn:focus-visible { outline: none; box-shadow: 0 0 0 3px rgb(83 58 253 / .3); }
.lc-btn-primary { background: var(--color-brand-violet, #533afd); color: #fff; box-shadow: 0 1px 2px rgb(16 24 40 / .12); }
.lc-btn-primary:hover { background: var(--color-brand-violet-deep, #4434d4); color: #fff; }
.lc-btn-ghost { background: #fff; border-color: #d1d5db; color: #374151; }
.lc-btn-ghost:hover { background: #f9fafb; color: #111827; }
.lc-btn-danger { background: #dc2626; color: #fff; }
.lc-btn-danger:hover { background: #b91c1c; color: #fff; }
.lc-btn-sm { height: 2.1rem; padding: 0 .8rem; font-size: .8125rem; border-radius: .6rem; }
.lc-btn-link { height: auto; padding: 0; border: 0; background: none; color: var(--color-brand-violet, #533afd); }
.lc-btn-link:hover { color: var(--color-brand-violet-deep, #4434d4); text-decoration: underline; }

/* ---------- Thumbnails (true 16:9, black letterbox bars cropped) ---------- */
.lc-thumb { position: relative; display: block; width: 100%; aspect-ratio: 16 / 9; overflow: hidden; background: #0f172a; }
.lc-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .4s ease; }
.lc-thumb::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, rgb(15 23 42 / .45), transparent 55%); pointer-events: none; }
.lc-play { position: absolute; z-index: 2; left: 50%; top: 50%; display: flex; align-items: center; justify-content: center; width: 3.5rem; height: 3.5rem; margin: -1.75rem 0 0 -1.75rem; border-radius: 9999px; background: rgb(255 255 255 / .95); color: var(--color-brand-violet, #533afd); box-shadow: 0 8px 24px rgb(0 0 0 / .35); transition: transform .2s ease; }
.lc-play svg { width: 1.4rem; height: 1.4rem; margin-left: .15rem; }
.lc-thumb:hover .lc-play, .lc-card:hover .lc-play, .lc-feature:hover .lc-play { transform: scale(1.1); }
.lc-card:hover .lc-thumb img, .lc-feature:hover .lc-thumb img { transform: scale(1.04); }
.lc-duration { position: absolute; z-index: 2; right: .6rem; bottom: .6rem; padding: .15rem .5rem; border-radius: .4rem; background: rgb(17 24 39 / .88); color: #fff; font-size: .75rem; font-weight: 600; letter-spacing: .01em; }
.lc-thumb-sm .lc-play { width: 2rem; height: 2rem; margin: -1rem 0 0 -1rem; }
.lc-thumb-sm .lc-play svg { width: .85rem; height: .85rem; }
.lc-thumb-sm .lc-duration { right: .35rem; bottom: .35rem; padding: .05rem .35rem; font-size: .65rem; }

/* ---------- Badges / text ---------- */
.lc-badges { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; }
.lc-badge { display: inline-flex; align-items: center; padding: .15rem .65rem; border-radius: 9999px; background: var(--color-brand-violet-soft, #ede9fe); color: var(--color-brand-violet-deep, #4434d4); font-size: .75rem; font-weight: 600; line-height: 1.25rem; }
.lc-badge-featured { background: #fef3c7; color: #92400e; }
.lc-badge-draft { background: #f3f4f6; color: #4b5563; }
.lc-badge-live { background: #dcfce7; color: #166534; }
.lc-eyebrow { font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--color-brand-violet, #533afd); }
.lc-clamp-2, .lc-clamp-3, .lc-clamp-5 { display: -webkit-box; -webkit-box-orient: vertical; overflow: hidden; }
.lc-clamp-2 { -webkit-line-clamp: 2; line-clamp: 2; }
.lc-clamp-3 { -webkit-line-clamp: 3; line-clamp: 3; }
.lc-clamp-5 { -webkit-line-clamp: 5; line-clamp: 5; }

/* ---------- Hero block ---------- */
.lc-feature { display: grid; margin-bottom: 2.25rem; overflow: hidden; background: #fff; border: 1px solid #e5e7eb; border-radius: 1.25rem; box-shadow: 0 10px 30px rgb(28 30 84 / .09); }
@container lc (min-width: 50rem) { .lc-feature { grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); } }
.lc-feature-body { display: flex; flex-direction: column; justify-content: center; gap: .75rem; padding: 1.35rem; }
@container lc (min-width: 50rem) { .lc-feature-body { padding: 2rem 2.25rem; } }
.lc-feature-title { font-size: 1.4rem; font-weight: 800; line-height: 1.25; color: #111827; letter-spacing: -.01em; }
@container lc (min-width: 50rem) { .lc-feature-title { font-size: 1.75rem; } }
.lc-feature-desc { color: #4b5563; font-size: .9875rem; line-height: 1.7; white-space: pre-line; }
.lc-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .9rem; font-size: .8125rem; color: #6b7280; }
.lc-meta svg { width: .95rem; height: .95rem; margin-right: .3rem; vertical-align: -.2em; }

/* ---------- Grid + cards ---------- */
.lc-section-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .25rem 1rem; margin-bottom: 1rem; }
.lc-section-title { font-size: 1.25rem; font-weight: 700; color: #111827; }
.lc-grid { display: grid; gap: 1.25rem; grid-template-columns: minmax(0, 1fr); }
@container lc (min-width: 29rem) { .lc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@container lc (min-width: 60rem) { .lc-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.lc-card { display: flex; flex-direction: column; overflow: hidden; background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; box-shadow: 0 1px 3px rgb(16 24 40 / .06); transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
.lc-card:hover { transform: translateY(-3px); border-color: #d6d0fb; box-shadow: 0 14px 30px rgb(28 30 84 / .12); }
.lc-card-body { display: flex; flex: 1; flex-direction: column; gap: .55rem; padding: 1rem 1.1rem 1.1rem; }
.lc-title { font-size: 1.0625rem; font-weight: 700; line-height: 1.35; color: #111827; }
.lc-title a { color: inherit; }
.lc-title a:hover { color: var(--color-brand-violet-deep, #4434d4); }
.lc-desc { font-size: .875rem; line-height: 1.55; color: #4b5563; }
.lc-foot { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: auto; padding-top: .75rem; border-top: 1px solid #f3f4f6; }
.lc-date { font-size: .8rem; color: #6b7280; }
.lc-pager { margin-top: 1.75rem; }
@media (prefers-reduced-motion: reduce) { .lc-card, .lc-thumb img, .lc-play { transition: none; } .lc-card:hover { transform: none; } }

/* ---------- Empty states ---------- */
.lc-empty { padding: 3rem 1.5rem; text-align: center; background: #fff; border: 1px dashed #cbd5e1; border-radius: 1.25rem; }
.lc-empty-icon { display: flex; align-items: center; justify-content: center; width: 3.5rem; height: 3.5rem; margin: 0 auto 1rem; border-radius: 9999px; background: var(--color-brand-violet-soft, #ede9fe); color: var(--color-brand-violet, #533afd); }
.lc-empty-icon svg { width: 1.6rem; height: 1.6rem; }
.lc-empty h2, .lc-empty h3 { font-size: 1.125rem; font-weight: 700; color: #111827; }
.lc-empty p { max-width: 28rem; margin: .4rem auto 1.25rem; font-size: .9rem; color: #6b7280; line-height: 1.6; }

/* ---------- Watch page ---------- */
.lc-back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .9rem; font-weight: 600; color: var(--color-brand-violet, #533afd); }
.lc-back svg { width: 1rem; height: 1rem; }
.lc-back:hover { color: var(--color-brand-violet-deep, #4434d4); }
.lc-watch { display: grid; gap: 1.5rem; }
@container lc (min-width: 62rem) { .lc-watch { grid-template-columns: minmax(0, 1fr) 21rem; align-items: start; } }
.lc-watch.lc-watch-solo { grid-template-columns: minmax(0, 1fr); max-width: 64rem; }
.lc-player { position: relative; width: 100%; aspect-ratio: 16 / 9; overflow: hidden; background: #000; border-radius: 1rem; box-shadow: 0 14px 36px rgb(28 30 84 / .22); }
.lc-player iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.lc-note { display: flex; gap: .6rem; margin-top: .75rem; padding: .7rem .9rem; border-radius: .75rem; background: #f8fafc; border: 1px solid #e5e7eb; font-size: .8125rem; line-height: 1.5; color: #475569; }
.lc-note svg { width: 1.1rem; height: 1.1rem; flex-shrink: 0; margin-top: .1rem; color: #64748b; }
.lc-note a { font-weight: 600; color: var(--color-brand-violet, #533afd); text-decoration: underline; }
.lc-alert { padding: 1rem; border: 1px solid #fde68a; border-radius: .75rem; background: #fffbeb; color: #92400e; font-size: .875rem; }
.lc-detail { margin-top: 1.25rem; padding: 1.35rem 1.5rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; }
.lc-detail-title { margin: .6rem 0 .25rem; font-size: 1.5rem; font-weight: 800; line-height: 1.25; letter-spacing: -.01em; color: #111827; }
.lc-prose { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #f3f4f6; font-size: .975rem; line-height: 1.8; color: #374151; white-space: pre-line; overflow-wrap: anywhere; }
.lc-side { padding: 1rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; }
.lc-side-title { margin-bottom: .5rem; font-size: 1rem; font-weight: 700; color: #111827; }
.lc-rel { display: flex; gap: .75rem; padding: .55rem; margin: 0 -.35rem; border-radius: .75rem; color: inherit; transition: background-color .15s; }
.lc-rel:hover { background: #f5f3ff; }
.lc-rel .lc-thumb { width: 7.75rem; flex-shrink: 0; border-radius: .6rem; }
.lc-rel-title { font-size: .875rem; font-weight: 600; line-height: 1.35; color: #111827; }
.lc-rel-meta { margin-top: .2rem; font-size: .75rem; color: #6b7280; }

/* ---------- Admin ---------- */
.lc-admin-thumb { position: relative; display: block; width: 7.5rem; aspect-ratio: 16 / 9; flex-shrink: 0; overflow: hidden; border-radius: .5rem; background: #0f172a; }
.lc-admin-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.lc-row-title { font-weight: 600; color: #111827; }
.lc-row-sub { max-width: 28rem; margin-top: .1rem; font-size: .8125rem; color: #6b7280; }
.lc-row-actions { display: grid; grid-template-columns: repeat(2, minmax(5.2rem, auto)); justify-content: end; gap: .35rem; }
.lc-row-actions .lc-btn { width: 100%; }
.lc-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; max-width: 36rem; }
.lc-modal-backdrop { position: fixed; inset: 0; z-index: 70; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgb(17 24 39 / .55); }
.lc-modal { width: 100%; max-width: 26rem; padding: 1.5rem; background: #fff; border-radius: 1rem; box-shadow: 0 24px 60px rgb(0 0 0 / .3); }
.lc-modal h2 { font-size: 1.1rem; font-weight: 700; color: #111827; }
.lc-modal p { margin-top: .5rem; font-size: .9rem; line-height: 1.55; color: #4b5563; overflow-wrap: anywhere; }
.lc-modal-actions { display: flex; justify-content: flex-end; gap: .5rem; margin-top: 1.25rem; }

.lc-form { display: grid; gap: 1.5rem; }
@container lc (min-width: 58rem) { .lc-form { grid-template-columns: minmax(0, 1fr) 21rem; align-items: start; } }
.lc-panel { padding: 1.25rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; box-shadow: 0 1px 2px rgb(16 24 40 / .04); }
.lc-panel + .lc-panel { margin-top: 1rem; }
.lc-panel-title { margin-bottom: 1rem; font-size: .8rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #6b7280; }
.lc-fields { display: grid; gap: 1.1rem; }
.lc-fields-2 { display: grid; gap: 1.1rem; }
@container lc (min-width: 40rem) { .lc-fields-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.lc-label { display: block; margin-bottom: .3rem; font-size: .875rem; font-weight: 600; color: #374151; }
.lc-opt { font-weight: 400; color: #9ca3af; }
.lc-help { margin-top: .3rem; font-size: .78rem; color: #6b7280; }
.lc-error { margin-top: .3rem; font-size: .8125rem; color: #dc2626; }
.lc-ok { margin-top: .3rem; font-size: .8125rem; color: #15803d; }
.lc-form .lc-invalid { border-color: #dc2626; }
.lc-sticky { position: sticky; top: 1rem; }
.lc-preview { overflow: hidden; background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; box-shadow: 0 8px 24px rgb(28 30 84 / .08); }
.lc-preview-ph { position: absolute; z-index: 3; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem; padding: 1rem; text-align: center; color: #94a3b8; font-size: .8125rem; background: #f1f5f9; }
.lc-preview-ph svg { width: 2rem; height: 2rem; }
.lc-form-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .5rem; margin-top: 1rem; }
.lc-check { display: flex; align-items: flex-start; gap: .6rem; font-size: .875rem; color: #374151; }
.lc-check input { margin-top: .2rem; width: 1rem; height: 1rem; accent-color: var(--color-brand-violet, #533afd); }
@endverbatim
</style>
@endPushOnce
