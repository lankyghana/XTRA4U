<?php

namespace App\Services\Seasonal;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Decides, from the clock alone, whether the platform-wide Christmas theme is on.
 *
 * - Pure function of "now" + config/christmas.php: no database, no cron, no yearly edit.
 * - Evaluated in the configured seasonal timezone (Africa/Accra), never the browser's and never the
 *   server's default timezone. Any instant passed in is converted before the calendar is read.
 * - The window recurs every year. It is [start 00:00:00, end 00:00:00): the start instant is inside and
 *   the end instant is outside. Because the end (3 Jan) comes before the start (18 Dec) in the calendar,
 *   the window crosses New Year, so on 1 Jan 2027 the season that started on 18 Dec 2026 is the one in force.
 * - Fails closed. Bad config or any error means "off": a decorative feature must never break a page.
 */
class ChristmasSeason
{
    private const DEFAULT_TIMEZONE = 'Africa/Accra';

    public function isActive(?CarbonInterface $at = null): bool
    {
        if (! (bool) config('christmas.enabled', true)) {
            return false;
        }

        try {
            $timezone = $this->timezone();
            $now = ($at ? Carbon::instance($at) : Carbon::now())->setTimezone($timezone);

            $start = $this->monthDay('start', 12, 18);
            $end = $this->monthDay('end', 1, 3);

            // The window ends in the next calendar year when its end is not after its start in the year.
            $wraps = [$end[0], $end[1]] <= [$start[0], $start[1]];

            // A window that started last year may still be running; so may one that started this year.
            foreach ([$now->year - 1, $now->year] as $startYear) {
                $from = Carbon::create($startYear, $start[0], $start[1], 0, 0, 0, $timezone);
                $until = Carbon::create($startYear + ($wraps ? 1 : 0), $end[0], $end[1], 0, 0, 0, $timezone);

                if ($now->greaterThanOrEqualTo($from) && $now->lessThan($until)) {
                    return true;
                }
            }

            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

    private function timezone(): string
    {
        $tz = (string) config('christmas.timezone', self::DEFAULT_TIMEZONE);

        return in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : self::DEFAULT_TIMEZONE;
    }

    /** @return array{0:int,1:int} [month, day] */
    private function monthDay(string $key, int $defaultMonth, int $defaultDay): array
    {
        $month = (int) config("christmas.$key.month", $defaultMonth);
        $day = (int) config("christmas.$key.day", $defaultDay);

        return [$month, $day];
    }
}
