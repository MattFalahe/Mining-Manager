<?php

namespace MiningManager\Services\Moon;

use Carbon\Carbon;
use MiningManager\Services\Configuration\SettingsManagerService;

/**
 * The corporation's timezones, as windows of EVE hours.
 *
 * A pull belongs to the window its chunk arrives in, because arrival is when
 * somebody has to be online to fire the laser. Windows may run past midnight
 * but never overlap, so every minute of the day belongs to one window at
 * most. A minute no window covers is "outside windows", and pulls landing
 * there are still counted, under that name.
 */
class TimezoneWindows
{
    public const ENABLED_KEY = 'features.enable_moon_timezones';
    public const WINDOWS_KEY = 'features.moon_timezones';

    public const OUTSIDE = 'outside';
    public const OUTSIDE_NAME = 'Outside windows';
    public const OUTSIDE_COLOUR = '#6b7280';

    public const MAX_WINDOWS = 8;
    public const MAX_NAME_LENGTH = 24;

    public const DEFAULTS = [
        ['name' => 'EUTZ', 'from' => '14:00', 'to' => '22:00'],
        ['name' => 'USTZ', 'from' => '22:00', 'to' => '06:00'],
        ['name' => 'AUTZ', 'from' => '06:00', 'to' => '14:00'],
    ];

    // Picked to stay apart from each other and from the outside grey on the
    // dark cards, in the order windows are listed.
    public const COLOURS = ['#667eea', '#f59e0b', '#10b981', '#ec4899', '#06b6d4', '#a855f7', '#ef4444', '#84cc16'];

    /** @var array<int, array{key: string, name: string, from: string, to: string, colour: string, start: int, end: int}> */
    protected array $windows = [];

    protected bool $enabled;

    /**
     * @param array<int, array{name: string, from: string, to: string}>|null $rows null for the defaults
     */
    public function __construct(?array $rows = null, bool $enabled = true)
    {
        $this->enabled = $enabled;

        [$clean, $errors] = self::validate($rows ?? self::DEFAULTS);
        // A stored list that no longer passes, edited by hand in the
        // database for one, falls back to the defaults rather than placing
        // pulls by rules nobody can see on the settings page.
        if ($errors) {
            [$clean] = self::validate(self::DEFAULTS);
        }

        foreach (array_values($clean) as $i => $row) {
            $this->windows[] = [
                'key' => 'tz' . ($i + 1),
                'name' => $row['name'],
                'from' => $row['from'],
                'to' => $row['to'],
                'colour' => self::COLOURS[$i % count(self::COLOURS)],
                'start' => self::minuteOfDay($row['from']),
                'end' => self::minuteOfDay($row['to']),
            ];
        }
    }

    public static function fromSettings(SettingsManagerService $settings): self
    {
        $flags = $settings->getFeatureFlags();

        return new self(
            is_array($flags['moon_timezones'] ?? null) ? $flags['moon_timezones'] : null,
            (bool) ($flags['enable_moon_timezones'] ?? true)
        );
    }

    /**
     * Whether the timezone split is switched on. Off, every pull counts in
     * one column and nothing is placed in a window.
     */
    public function enabled(): bool
    {
        return $this->enabled;
    }

    /**
     * @return array<int, array{key: string, name: string, from: string, to: string, colour: string}>
     */
    public function windows(): array
    {
        return array_map(fn ($w) => [
            'key' => $w['key'],
            'name' => $w['name'],
            'from' => $w['from'],
            'to' => $w['to'],
            'colour' => $w['colour'],
        ], $this->windows);
    }

    /**
     * The window a moment falls in, by its EVE time of day, or OUTSIDE.
     */
    public function classify(Carbon $time): string
    {
        $utc = $time->copy()->setTimezone('UTC');
        $minute = $utc->hour * 60 + $utc->minute;

        foreach ($this->windows as $window) {
            if (self::contains($window['start'], $window['end'], $minute)) {
                return $window['key'];
            }
        }

        return self::OUTSIDE;
    }

    /**
     * Whether every minute of the day belongs to a window.
     */
    public function coversWholeDay(): bool
    {
        $covered = 0;
        foreach ($this->windows as $window) {
            $covered += self::length($window['start'], $window['end']);
        }

        return $covered >= 1440;
    }

    /**
     * Every column a breakdown can have, in order: the windows, then outside
     * windows when the windows leave any of the day uncovered. With the
     * split switched off, one column holds everything.
     *
     * @return array<int, array{key: string, name: string, from: ?string, to: ?string, colour: string}>
     */
    public function columns(): array
    {
        if (!$this->enabled) {
            return [['key' => 'all', 'name' => 'All pulls', 'from' => null, 'to' => null, 'colour' => self::COLOURS[0]]];
        }

        $columns = $this->windows();
        if (!$this->coversWholeDay()) {
            $columns[] = ['key' => self::OUTSIDE, 'name' => self::OUTSIDE_NAME, 'from' => null, 'to' => null, 'colour' => self::OUTSIDE_COLOUR];
        }

        return $columns;
    }

    /**
     * The column a pull arriving at this moment is counted in.
     */
    public function column(Carbon $time): string
    {
        return $this->enabled ? $this->classify($time) : 'all';
    }

    /**
     * Check and tidy a list of windows from the settings form: rows with
     * nothing in them are dropped, names trimmed, times written as HH:MM.
     *
     * @param array<int, mixed> $rows
     * @return array{0: array<int, array{name: string, from: string, to: string}>, 1: string[]}
     */
    public static function validate(array $rows): array
    {
        $clean = [];
        $errors = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $from = trim((string) ($row['from'] ?? ''));
            $to = trim((string) ($row['to'] ?? ''));

            if ($name === '' && $from === '' && $to === '') {
                continue;
            }

            $label = $name !== '' ? $name : 'A timezone';

            if ($name === '') {
                $errors[] = 'Every timezone needs a name.';
            } elseif (mb_strlen($name) > self::MAX_NAME_LENGTH) {
                $errors[] = "{$label}: keep the name to " . self::MAX_NAME_LENGTH . ' characters.';
            } elseif (strcasecmp($name, self::OUTSIDE_NAME) === 0) {
                $errors[] = '"' . self::OUTSIDE_NAME . '" is what hours no timezone covers are called, so pick another name.';
            }

            $fromTime = self::normaliseTime($from);
            $toTime = self::normaliseTime($to);
            if ($fromTime === null || $toTime === null) {
                $errors[] = "{$label}: give a start and an end time as HH:MM, in EVE time.";
                continue;
            }
            if ($fromTime === $toTime) {
                $errors[] = "{$label}: starts and ends at the same time, so it covers nothing.";
                continue;
            }

            $clean[] = ['name' => $name, 'from' => $fromTime, 'to' => $toTime];
        }

        if (!$clean && !$errors) {
            $errors[] = 'Set up at least one timezone.';
        }

        if (count($clean) > self::MAX_WINDOWS) {
            $errors[] = 'Keep it to ' . self::MAX_WINDOWS . ' timezones at most.';
        }

        $seen = [];
        foreach ($clean as $row) {
            $key = mb_strtolower($row['name']);
            if (isset($seen[$key])) {
                $errors[] = 'Two timezones are called "' . $row['name'] . '". Give each its own name.';
            }
            $seen[$key] = true;
        }

        // Every hour belongs to one timezone at most, or a pull could be
        // counted twice.
        for ($i = 0; $i < count($clean); $i++) {
            for ($j = $i + 1; $j < count($clean); $j++) {
                if (self::overlap($clean[$i], $clean[$j])) {
                    $errors[] = $clean[$i]['name'] . ' and ' . $clean[$j]['name'] . ' overlap. An hour can only belong to one timezone.';
                }
            }
        }

        return [$clean, array_values(array_unique($errors))];
    }

    protected static function overlap(array $a, array $b): bool
    {
        $aStart = self::minuteOfDay($a['from']);
        $aEnd = self::minuteOfDay($a['to']);
        $bStart = self::minuteOfDay($b['from']);
        $bEnd = self::minuteOfDay($b['to']);

        // Two windows overlap exactly when one of them starts inside the
        // other, midnight crossings included.
        return self::contains($aStart, $aEnd, $bStart) || self::contains($bStart, $bEnd, $aStart);
    }

    protected static function contains(int $start, int $end, int $minute): bool
    {
        return $start < $end
            ? $minute >= $start && $minute < $end
            : $minute >= $start || $minute < $end;
    }

    protected static function length(int $start, int $end): int
    {
        return $start < $end ? $end - $start : 1440 - $start + $end;
    }

    protected static function minuteOfDay(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $hour * 60 + $minute;
    }

    protected static function normaliseTime(string $time): ?string
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', $time, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = (int) $m[2];
        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }
}
