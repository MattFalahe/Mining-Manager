<?php

namespace MiningManager\Tests\Unit;

use Carbon\Carbon;
use MiningManager\Services\Moon\TimezoneWindows;
use PHPUnit\Framework\TestCase;

class TimezoneWindowsTest extends TestCase
{
    private function at(string $time): Carbon
    {
        return Carbon::parse('2026-12-07 ' . $time, 'UTC');
    }

    public function test_the_defaults_place_each_hour_in_one_timezone(): void
    {
        $zones = new TimezoneWindows();

        $this->assertSame('tz1', $zones->classify($this->at('14:00')));
        $this->assertSame('tz1', $zones->classify($this->at('21:59')));
        $this->assertSame('tz2', $zones->classify($this->at('22:00')));
        $this->assertSame('tz2', $zones->classify($this->at('03:30')));
        $this->assertSame('tz3', $zones->classify($this->at('06:00')));
        $this->assertSame('tz3', $zones->classify($this->at('13:59')));
        $this->assertTrue($zones->coversWholeDay());
        $this->assertSame(['EUTZ', 'USTZ', 'AUTZ'], array_column($zones->columns(), 'name'));
    }

    public function test_an_arrival_is_placed_by_its_eve_time_not_the_local_one(): void
    {
        $zones = new TimezoneWindows();
        $sydney = Carbon::parse('2026-12-08 09:00', 'Australia/Sydney');

        // 09:00 in Sydney in December is 22:00 EVE the day before.
        $this->assertSame('tz2', $zones->classify($sydney));
    }

    public function test_hours_no_window_covers_get_their_own_column(): void
    {
        $zones = new TimezoneWindows([
            ['name' => 'EU', 'from' => '17:00', 'to' => '21:00'],
        ]);

        $this->assertSame(TimezoneWindows::OUTSIDE, $zones->classify($this->at('12:00')));
        $this->assertFalse($zones->coversWholeDay());
        $this->assertSame(['tz1', TimezoneWindows::OUTSIDE], array_column($zones->columns(), 'key'));
    }

    public function test_switched_off_every_pull_counts_in_one_column(): void
    {
        $zones = new TimezoneWindows(null, false);

        $this->assertFalse($zones->enabled());
        $this->assertSame('all', $zones->column($this->at('15:00')));
        $this->assertSame(['all'], array_column($zones->columns(), 'key'));
    }

    public function test_overlapping_windows_are_refused_across_midnight_too(): void
    {
        [, $errors] = TimezoneWindows::validate([
            ['name' => 'Late', 'from' => '22:00', 'to' => '04:00'],
            ['name' => 'Early', 'from' => '03:00', 'to' => '08:00'],
        ]);
        $this->assertCount(1, $errors);
        $this->assertStringContainsString('overlap', $errors[0]);

        [, $errors] = TimezoneWindows::validate([
            ['name' => 'Late', 'from' => '22:00', 'to' => '04:00'],
            ['name' => 'Early', 'from' => '04:00', 'to' => '08:00'],
        ]);
        $this->assertSame([], $errors);
    }

    public function test_bad_rows_are_refused_and_blank_ones_dropped(): void
    {
        [$clean, $errors] = TimezoneWindows::validate([
            ['name' => '', 'from' => '', 'to' => ''],
            ['name' => ' EU ', 'from' => '9:00', 'to' => '17:00'],
        ]);
        $this->assertSame([], $errors);
        $this->assertSame([['name' => 'EU', 'from' => '09:00', 'to' => '17:00']], $clean);

        $refused = [
            [['name' => '', 'from' => '01:00', 'to' => '02:00']],
            [['name' => 'EU', 'from' => '25:00', 'to' => '02:00']],
            [['name' => 'EU', 'from' => '02:00', 'to' => '02:00']],
            [['name' => 'Outside windows', 'from' => '01:00', 'to' => '02:00']],
            [['name' => str_repeat('x', TimezoneWindows::MAX_NAME_LENGTH + 1), 'from' => '01:00', 'to' => '02:00']],
            [['name' => 'EU', 'from' => '01:00', 'to' => '02:00'], ['name' => 'eu', 'from' => '03:00', 'to' => '04:00']],
            [],
        ];
        foreach ($refused as $rows) {
            [, $errors] = TimezoneWindows::validate($rows);
            $this->assertNotEmpty($errors, json_encode($rows));
        }
    }

    public function test_more_than_the_limit_is_refused(): void
    {
        $rows = [];
        for ($i = 0; $i <= TimezoneWindows::MAX_WINDOWS; $i++) {
            $rows[] = ['name' => 'Z' . $i, 'from' => sprintf('%02d:00', $i), 'to' => sprintf('%02d:30', $i)];
        }

        [, $errors] = TimezoneWindows::validate($rows);
        $this->assertNotEmpty($errors);
    }

    public function test_a_stored_list_that_no_longer_passes_falls_back_to_the_defaults(): void
    {
        $zones = new TimezoneWindows([
            ['name' => 'A', 'from' => '01:00', 'to' => '05:00'],
            ['name' => 'B', 'from' => '04:00', 'to' => '06:00'],
        ]);

        $this->assertSame(['EUTZ', 'USTZ', 'AUTZ'], array_column($zones->windows(), 'name'));
    }
}
