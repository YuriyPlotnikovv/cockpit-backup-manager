<?php

namespace Backup\Helper;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

class Schedule
{
    public const MODE_WORKER = 'worker';
    public const MODE_CRON = 'cron';
    public const MODES = [self::MODE_WORKER, self::MODE_CRON];
    public const FREQUENCY_INTERVAL = 'interval';
    public const FREQUENCY_DAILY = 'daily';
    public const FREQUENCY_WEEKLY = 'weekly';
    public const FREQUENCY_MONTHLY = 'monthly';

    public const FREQUENCIES = [
        self::FREQUENCY_INTERVAL,
        self::FREQUENCY_DAILY,
        self::FREQUENCY_WEEKLY,
        self::FREQUENCY_MONTHLY,
    ];

    public const MIN_INTERVAL_MINUTES = 5;
    public const MAX_INTERVAL_MINUTES = 1440;
    public const MIN_MONTH_DAY = 1;
    public const MAX_MONTH_DAY = 28;

    public const DEFAULTS = [
        'enabled' => false,
        'mode' => self::MODE_WORKER,
        'frequency' => self::FREQUENCY_DAILY,
        'intervalMinutes' => 60,
        'time' => '03:00',
        'weekday' => 1,
        'monthDay' => 1,
        'timezone' => 'UTC',
        'retentionLocalCount' => 0,
        'retentionLocalDays' => 0,
        'retentionRemoteCount' => 0,
        'retentionRemoteDays' => 0,
    ];

    protected const WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    protected const SECONDS_PER_MINUTE = 60;
    protected const SECONDS_PER_DAY = 86400;

    public function normalizeSettings(array $input): array
    {
        $settings = array_merge(self::DEFAULTS, array_intersect_key($input, self::DEFAULTS));

        $settings['enabled'] = filter_var($settings['enabled'], FILTER_VALIDATE_BOOLEAN);

        if (!in_array($settings['mode'], self::MODES, true)) {
            throw new Exception('Unknown schedule mode: ' . (is_scalar($settings['mode']) ? (string)$settings['mode'] : gettype($settings['mode'])));
        }

        if (!in_array($settings['frequency'], self::FREQUENCIES, true)) {
            throw new Exception('Unknown schedule frequency: ' . (string)$settings['frequency']);
        }

        $settings['timezone'] = $this->normalizeTimezone($settings['timezone']);
        $settings['time'] = $this->normalizeTime($settings['time']);
        foreach ([
                     'intervalMinutes' => [self::MIN_INTERVAL_MINUTES, self::MAX_INTERVAL_MINUTES],
                     'weekday' => [1, count(self::WEEKDAYS)],
                     'monthDay' => [self::MIN_MONTH_DAY, self::MAX_MONTH_DAY],
                     'retentionLocalCount' => [0, 1000],
                     'retentionLocalDays' => [0, 3650],
                     'retentionRemoteCount' => [0, 1000],
                     'retentionRemoteDays' => [0, 3650],
                 ] as $field => [$min, $max]) {
            $settings[$field] = $this->normalizeInteger($settings[$field], $min, $max, $field);
        }
        $settings['savedAt'] = time();

        return $settings;
    }

    public function normalizeStored(array $settings): array
    {
        $settings = array_merge(self::DEFAULTS, $settings);
        $settings['savedAt'] = (int)($settings['savedAt'] ?? 0);
        $settings['enabled'] = filter_var($settings['enabled'], FILTER_VALIDATE_BOOLEAN);

        if ($settings['timezone'] === '') {
            $settings['timezone'] = $this->getServerTimezone();
        }

        if (!in_array($settings['mode'], self::MODES, true)) {
            $settings['mode'] = self::MODE_WORKER;
        }

        return $settings;
    }

    public function getLastSlotAt(array $settings, int $now): int
    {
        $lastSlotAt = $this->getNextRunAt($settings, $now - $this->getPeriodSeconds($settings));

        return $lastSlotAt <= $now ? $lastSlotAt : 0;
    }

    public function getTimezones(): array
    {
        return DateTimeZone::listIdentifiers();
    }

    public function getServerTimezone(): string
    {
        $default = date_default_timezone_get();

        return in_array($default, $this->getTimezones(), true) ? $default : self::DEFAULTS['timezone'];
    }

    public function getNextRunAt(array $settings, int $after): int
    {
        $frequency = (string)($settings['frequency'] ?? self::FREQUENCY_DAILY);

        if ($frequency === self::FREQUENCY_INTERVAL) {
            return $this->getNextIntervalRunAt($settings, $after);
        }

        $timezone = new DateTimeZone((string)($settings['timezone'] ?? self::DEFAULTS['timezone']));
        $time = explode(':', (string)($settings['time'] ?? self::DEFAULTS['time']));
        $hour = (int)$time[0];
        $minute = (int)$time[1];
        $cursor = (new DateTimeImmutable('@' . $after))->setTimezone($timezone);

        if ($frequency === self::FREQUENCY_WEEKLY) {
            $cursor = $cursor->modify(self::WEEKDAYS[(int)($settings['weekday'] ?? 1) - 1] . ' this week');
        }

        if ($frequency === self::FREQUENCY_MONTHLY) {
            $cursor = $cursor->setDate((int)$cursor->format('Y'), (int)$cursor->format('n'), (int)($settings['monthDay'] ?? self::MIN_MONTH_DAY));
        }

        $candidate = $cursor->setTime($hour, $minute, 0);

        if ($candidate->getTimestamp() > $after) {
            return $candidate->getTimestamp();
        }

        $next = match ($frequency) {
            self::FREQUENCY_WEEKLY => $candidate->modify('+7 days'),
            self::FREQUENCY_MONTHLY => $candidate->modify('first day of next month')->setDate(
                (int)$candidate->modify('first day of next month')->format('Y'),
                (int)$candidate->modify('first day of next month')->format('n'),
                (int)($settings['monthDay'] ?? self::MIN_MONTH_DAY)
            ),
            default => $candidate->modify('+1 day'),
        };

        return $next->setTime($hour, $minute, 0)->getTimestamp();
    }

    public function getPeriodSeconds(array $settings): int
    {
        return match ((string)($settings['frequency'] ?? self::FREQUENCY_DAILY)) {
            self::FREQUENCY_INTERVAL => (int)($settings['intervalMinutes'] ?? 60) * self::SECONDS_PER_MINUTE,
            self::FREQUENCY_WEEKLY => 7 * self::SECONDS_PER_DAY,
            self::FREQUENCY_MONTHLY => self::MAX_MONTH_DAY * self::SECONDS_PER_DAY,
            default => self::SECONDS_PER_DAY,
        };
    }

    protected function getNextIntervalRunAt(array $settings, int $after): int
    {
        $step = (int)($settings['intervalMinutes'] ?? 60) * self::SECONDS_PER_MINUTE;
        $anchor = (int)($settings['savedAt'] ?? 0);

        if ($after < $anchor) {
            $after = $anchor;
        }

        return $anchor + (int)(floor(($after - $anchor) / $step) + 1) * $step;
    }

    protected function normalizeTimezone(mixed $value): string
    {
        if (!is_string($value) || !in_array($value, $this->getTimezones(), true)) {
            throw new Exception('Unknown time zone: ' . (is_scalar($value) ? (string)$value : gettype($value)));
        }

        return $value;
    }

    protected function normalizeTime(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $value)) {
            throw new Exception('Invalid time: ' . (is_scalar($value) ? (string)$value : gettype($value)));
        }

        return $value;
    }

    protected function normalizeInteger(mixed $value, int $min, int $max, string $field): int
    {
        $integer = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        if ($integer === false) {
            throw new Exception(sprintf('Invalid integer value for "%s": %s', $field, is_scalar($value) ? var_export($value, true) : gettype($value)));
        }

        return min(max($integer, $min), $max);
    }
}
