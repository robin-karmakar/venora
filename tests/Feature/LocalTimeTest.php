<?php

namespace Tests\Feature;

use App\Support\LocalTime;
use Carbon\Carbon;
use Tests\TestCase;

class LocalTimeTest extends TestCase
{
    public function test_application_timezone_stays_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
    }

    public function test_utc_is_shown_as_dhaka_time(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);

        $this->assertSame('2026-12-12 10:00', LocalTime::format('2026-12-12 04:00:00', 'Y-m-d H:i'));
    }

    public function test_local_input_is_converted_to_utc(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);

        $utc = LocalTime::fromInput('2026-12-12T10:00');

        $this->assertSame('UTC', $utc->getTimezone()->getName());
        $this->assertSame('2026-12-12 04:00:00', $utc->format('Y-m-d H:i:s'));
    }

    public function test_round_trip_does_not_shift_the_time(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);

        $utc = LocalTime::fromInput('2026-12-12T23:30');

        $this->assertSame('2026-12-12T23:30', LocalTime::forInput($utc));
    }

    public function test_crossing_midnight_is_handled(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);

        $this->assertSame('2026-12-11 19:00:00', LocalTime::fromInput('2026-12-12T01:00')->format('Y-m-d H:i:s'));
    }

    public function test_changing_the_display_timezone_changes_the_result(): void
    {
        config(['app.display_timezone' => 'Asia/Kolkata']); // UTC+5:30

        $this->assertSame('2026-12-12 09:30', LocalTime::format('2026-12-12 04:00:00', 'Y-m-d H:i'));
    }

    public function test_empty_input_gives_null(): void
    {
        $this->assertNull(LocalTime::fromInput(null));
        $this->assertNull(LocalTime::fromInput(''));
        $this->assertNull(LocalTime::fromInput('   '));
        $this->assertNull(LocalTime::toLocal(null));
    }

    public function test_only_the_datetime_local_format_is_accepted(): void
    {
        $this->assertNull(LocalTime::fromInput('not a date'));
        $this->assertNull(LocalTime::fromInput('2026-12-12 10:00'));      // space instead of T
        $this->assertNull(LocalTime::fromInput('2026-12-12T10:00:00'));   // seconds
        $this->assertNull(LocalTime::fromInput('2026-12-12'));            // date only
        $this->assertNull(LocalTime::fromInput('12/12/2026 10:00'));      // other format
        $this->assertNull(LocalTime::fromInput('2026-12-12T10:00Z'));     // with zone
        $this->assertNull(LocalTime::fromInput('tomorrow'));
    }

    public function test_impossible_dates_are_rejected(): void
    {
        $this->assertNull(LocalTime::fromInput('2026-02-30T10:00'));
        $this->assertNull(LocalTime::fromInput('2026-13-01T10:00'));
        $this->assertNull(LocalTime::fromInput('2026-12-12T25:00'));
        $this->assertNull(LocalTime::fromInput('2026-12-12T10:60'));
    }

    public function test_a_database_time_is_not_changed_by_reading_it(): void
    {
        $original = Carbon::parse('2026-12-12 04:00:00', 'UTC');

        LocalTime::toLocal($original);

        $this->assertSame('2026-12-12 04:00:00', $original->format('Y-m-d H:i:s'));
    }
}