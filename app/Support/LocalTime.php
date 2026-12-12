<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Throwable;

/**
 * The only place where UTC and local time are converted.
 * The database always holds UTC. This class is used at the edges:
 *  - when showing a time to a person (UTC -> local)
 *  - when reading a time typed by an admin (local -> UTC)
 */
class LocalTime
{
    /** The only input format accepted: what <input type="datetime-local"> sends. */
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public static function zone(): string
    {
        return config('app.display_timezone') ?: 'UTC';
    }

    /** UTC (database) -> local Carbon, for display. */
    public static function toLocal(CarbonInterface|string|null $time): ?Carbon
    {
        if ($time === null || $time === '') {
            return null;
        }

        return Carbon::parse($time, 'UTC')->setTimezone(self::zone());
    }

    /** UTC (database) -> text for the screen, e.g. "12 Dec 2026 15:30". */
    public static function format(CarbonInterface|string|null $time, string $format = 'd M Y H:i'): ?string
    {
        return self::toLocal($time)?->format($format);
    }

    /** UTC (database) -> value for <input type="datetime-local">. */
    public static function forInput(CarbonInterface|string|null $time): ?string
    {
        return self::toLocal($time)?->format(self::INPUT_FORMAT);
    }

    /**
     * Text typed in local time -> UTC Carbon.
     * Strict: only "Y-m-d\TH:i" is accepted. Any other format, or an impossible
     * date (like 2026-02-30), returns null.
     */
    public static function fromInput(?string $text): ?Carbon
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        try {
            $local = Carbon::createFromFormat(self::INPUT_FORMAT, $text, self::zone());
        } catch (Throwable) {
            // Carbon throws on malformed text when strict mode is on
            return null;
        }

        if (!$local) {
            return null;
        }

        $errors = Carbon::getLastErrors();

        if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        // Round-trip check: rejects values PHP silently "fixes" (e.g. 30 Feb -> 2 Mar)
        if ($local->format(self::INPUT_FORMAT) !== $text) {
            return null;
        }

        return $local->setTimezone('UTC');
    }
}