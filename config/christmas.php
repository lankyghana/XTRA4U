<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Christmas theme (platform-wide decorative overlay)
    |--------------------------------------------------------------------------
    |
    | One reusable layer (<x-seasonal.christmas />) is included by the three
    | root layouts (public/customer, vendor, admin). The server decides whether
    | it renders, per request, from the clock alone: no cron, no database, and
    | no yearly date change. See App\Services\Seasonal\ChristmasSeason.
    |
    | CHRISTMAS_ENABLED=false is the operator kill switch: the layer is then
    | never rendered and none of its assets are requested, whatever the date.
    |
    */

    'enabled' => (bool) env('CHRISTMAS_ENABLED', true),

    /*
    | The season is evaluated in this timezone, never the browser's or the
    | server's default (config('app.timezone') is UTC here).
    */
    'timezone' => 'Africa/Accra',

    /*
    | Recurring window. `start` is INCLUSIVE at 00:00:00, `end` is EXCLUSIVE at
    | 00:00:00, so 18 Dec 00:00:00 up to (not including) 3 Jan 00:00:00, which
    | is 2 Jan 23:59:59 inclusive. Because `end` is earlier in the calendar
    | than `start`, the window crosses the new year automatically.
    */
    'start' => ['month' => 12, 'day' => 18],
    'end' => ['month' => 1, 'day' => 3],
];
