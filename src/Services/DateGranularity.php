<?php

namespace Ottosmops\OaiPmh\Services;

use Carbon\Carbon;

/**
 * Parses and validates the two date formats OAI-PMH 2.0 allows
 * for the `from` / `until` arguments (§2.7.1):
 *   - day:    YYYY-MM-DD
 *   - second: YYYY-MM-DDThh:mm:ssZ
 *
 * Both arguments in a single request MUST share the same granularity.
 */
final class DateGranularity
{
    public const DAY = 'day';

    public const SECOND = 'second';

    /**
     * @return self::DAY|self::SECOND|null
     */
    public static function detect(string $value): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return self::DAY;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $value)) {
            return self::SECOND;
        }

        return null;
    }

    public static function sameGranularity(string $a, string $b): bool
    {
        $ga = self::detect($a);
        $gb = self::detect($b);

        return $ga !== null && $gb !== null && $ga === $gb;
    }

    /**
     * Parse into a UTC Carbon instance. For day granularity:
     *   - `asFrom = true`  → start of day (00:00:00)
     *   - `asFrom = false` → end of day   (23:59:59)
     *
     * Returns null if the value is not a valid OAI-PMH date.
     */
    public static function parse(string $value, bool $asFrom): ?Carbon
    {
        $granularity = self::detect($value);
        if ($granularity === null) {
            return null;
        }

        try {
            $carbon = Carbon::parse($value, 'UTC');
        } catch (\Throwable) {
            return null;
        }

        if ($granularity === self::DAY) {
            return $asFrom ? $carbon->startOfDay() : $carbon->endOfDay();
        }

        return $carbon;
    }
}
