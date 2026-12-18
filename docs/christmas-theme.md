# Christmas theme

A decorative, platform-wide seasonal layer: falling snow, a string of lights along the top edge, a few
hanging baubles, Santa's sleigh crossing the top now and then, and a one-off "Season's Greetings from
XTRA4U" note. It is on every customer, vendor and admin page (including their sign-in pages) and appears
by itself every year.

## When it is on

**18 December 00:00:00 up to, but not including, 3 January 00:00:00 (i.e. through 2 January 23:59:59), in
`Africa/Accra` time**, every year, with no yearly change and no cron job.

| Date | Theme |
|---|---|
| 17 Dec | off |
| 18 Dec | on |
| 25 Dec, 31 Dec, 1 Jan, 2 Jan | on |
| 3 Jan | off |

`App\Services\Seasonal\ChristmasSeason::isActive()` decides, per request, from the clock and
`config/christmas.php` only. It converts "now" to the seasonal timezone before reading the calendar, so
neither the browser's nor the server's default timezone matters, and the window carries across New Year
correctly (1 Jan 2027 belongs to the season that began 18 Dec 2026). Bad config fails closed (off).

## Switching it off

`CHRISTMAS_ENABLED=false` in `.env` (then `php artisan config:clear` if config is cached). The layer is then
never rendered and none of its CSS/JS is requested, on any date. It defaults to on.

## Where it lives (one copy)

| Piece | File |
|---|---|
| Season rule | `app/Services/Seasonal/ChristmasSeason.php`, `config/christmas.php` |
| Markup | `resources/views/components/seasonal/christmas.blade.php` (`<x-seasonal.christmas />`) |
| Styling / animation | `resources/css/christmas.css` (separate Vite entry) |
| Behaviour | `resources/js/christmas.js` (separate Vite entry, about 1 KB) |
| Tests | `tests/Feature/Seasonal/*` |

The component is included once by each of the three root documents and by nothing else:
`layouts/app.blade.php` (public/customer pages, storefronts, checkout, order pages, vendor and admin
**sign-in** pages, developer portal), `layouts/vendor.blade.php` (every `/vendor/*` page) and
`components/admin-layout.blade.php` (every `/admin/*` page). Emails, the print receipt and JSON/API
responses are standalone and never include it. A `@once` guard prevents duplicates.

The CSS and JS are separate Vite entries that are only requested while the season is active, so they cost
nothing the rest of the year. **After editing `christmas.css` or `christmas.js` run `npm run build` and
commit `public/build`** (deploys do not run npm).

## Behaviour guarantees

- Purely decorative: `aria-hidden`, `pointer-events: none`, `position: fixed` (no layout shift). The only
  clickable element is a small snowflake switch at the bottom right that turns the effects off for that
  browser (remembered in `localStorage`).
- Only `transform`/`opacity` are animated. Animations pause while the tab is hidden.
- Fewer flakes below 768 px (18) and 480 px (12); low-end or data-saver devices get 12 flakes and no sleigh.
- `prefers-reduced-motion: reduce` gets a still version (static snow and lights, no sleigh or greeting).
- z-index stays below modals, dropdowns and drawers; the public layout passes `lift` so the lights clear
  its fixed `z-50` header.
- Palette: XTRA4U violet, white, a little gold; red/green only on bulbs, baubles and the sleigh.
