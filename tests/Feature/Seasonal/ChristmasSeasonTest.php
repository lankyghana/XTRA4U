<?php

namespace Tests\Feature\Seasonal;

use App\Services\Seasonal\ChristmasSeason;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The Christmas theme is on from 18 Dec 00:00:00 up to (not including) 3 Jan 00:00:00, Africa/Accra, every year.
 */
class ChristmasSeasonTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function active(string $when, string $tz = 'Africa/Accra'): bool
    {
        return app(ChristmasSeason::class)->isActive(Carbon::parse($when, $tz));
    }

    #[DataProvider('calendar')]
    public function test_calendar(string $when, bool $expected): void
    {
        $this->assertSame($expected, $this->active($when), $when);
    }

    public static function calendar(): array
    {
        return [
            '17 Dec is off' => ['2026-12-17 12:00:00', false],
            '17 Dec 23:59:59 is off' => ['2026-12-17 23:59:59', false],
            '18 Dec 00:00:00 is on' => ['2026-12-18 00:00:00', true],
            '24 Dec is on' => ['2026-12-24 10:00:00', true],
            '25 Dec is on' => ['2026-12-25 10:00:00', true],
            '31 Dec 23:59:59 is on' => ['2026-12-31 23:59:59', true],
            '1 Jan is on (year transition)' => ['2027-01-01 00:00:00', true],
            '2 Jan 23:59:59 is on' => ['2027-01-02 23:59:59', true],
            '3 Jan 00:00:00 is off (exclusive end)' => ['2027-01-03 00:00:00', false],
            '3 Jan midday is off' => ['2027-01-03 12:00:00', false],
            'mid year is off' => ['2027-06-15 12:00:00', false],
            'early Dec is off' => ['2027-12-01 12:00:00', false],
            'the following Dec 18 is on again' => ['2027-12-18 00:00:00', true],
            'the following Jan 2 is on' => ['2028-01-02 23:59:59', true],
            'the following Jan 3 is off' => ['2028-01-03 00:00:00', false],
            'a leap year Jan is still correct' => ['2028-01-01 08:00:00', true],
        ];
    }

    public function test_it_uses_the_real_clock_when_given_no_instant(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 09:00:00', 'Africa/Accra'));
        $this->assertTrue(app(ChristmasSeason::class)->isActive());

        Carbon::setTestNow(Carbon::parse('2027-03-01 09:00:00', 'Africa/Accra'));
        $this->assertFalse(app(ChristmasSeason::class)->isActive());
    }

    public function test_global_switch_off_overrides_every_date(): void
    {
        config(['christmas.enabled' => false]);

        foreach (['2026-12-18 00:00:00', '2026-12-25 12:00:00', '2027-01-02 23:59:59'] as $when) {
            $this->assertFalse($this->active($when), $when);
        }
    }

    public function test_the_season_is_read_in_accra_time_not_the_instants_own_zone(): void
    {
        // 00:30 on 18 Dec in Lagos (UTC+1) is still 23:30 on 17 Dec in Accra (UTC+0): off.
        $this->assertFalse($this->active('2026-12-18 00:30:00', 'Africa/Lagos'));
        // 19:00 on 17 Dec in New York (UTC-5) is already 00:00 on 18 Dec in Accra: on, at the exact boundary.
        $this->assertTrue($this->active('2026-12-17 19:00:00', 'America/New_York'));
        $this->assertFalse($this->active('2026-12-17 18:59:59', 'America/New_York'));

        // The end boundary the same way: 3 Jan 00:00 Accra == 2 Jan 19:00 New York.
        $this->assertTrue($this->active('2027-01-02 18:59:59', 'America/New_York'));
        $this->assertFalse($this->active('2027-01-02 19:00:00', 'America/New_York'));

        // Ahead of Accra: Tokyo (UTC+9). 2 Jan 23:00 in Accra is already 3 Jan 08:00 in Tokyo, yet still on.
        $this->assertTrue($this->active('2027-01-03 08:00:00', 'Asia/Tokyo'));
        $this->assertFalse($this->active('2027-01-03 09:00:00', 'Asia/Tokyo'));
    }

    public function test_server_default_timezone_is_irrelevant(): void
    {
        $original = config('app.timezone');
        $originalPhp = date_default_timezone_get();

        try {
            foreach (['Pacific/Auckland', 'America/Los_Angeles', 'UTC'] as $tz) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);

                $this->assertFalse($this->active('2026-12-17 23:59:59'), $tz);
                $this->assertTrue($this->active('2026-12-18 00:00:00'), $tz);
                $this->assertTrue($this->active('2027-01-02 23:59:59'), $tz);
                $this->assertFalse($this->active('2027-01-03 00:00:00'), $tz);
            }
        } finally {
            config(['app.timezone' => $original]);
            date_default_timezone_set($originalPhp);
        }
    }

    public function test_the_configured_timezone_is_africa_accra_by_default(): void
    {
        $this->assertSame('Africa/Accra', config('christmas.timezone'));
        $this->assertTrue((bool) config('christmas.enabled'), 'enabled by default');
    }

    public function test_bad_configuration_fails_closed_without_throwing(): void
    {
        config(['christmas.start' => ['month' => 13, 'day' => 40]]);

        $this->assertFalse($this->active('2026-12-25 12:00:00'));
    }

    public function test_an_unknown_timezone_falls_back_to_accra(): void
    {
        config(['christmas.timezone' => 'Mars/Olympus']);

        $this->assertTrue($this->active('2026-12-18 00:00:00'));
        $this->assertFalse($this->active('2026-12-17 23:59:59'));
    }
}
