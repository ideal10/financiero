<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\AgendaTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AgendaTimeTest extends TestCase
{
    /**
     * @return array<string, array{mixed, ?string}>
     */
    public static function dates(): array
    {
        return [
            'a real date' => ['2026-11-17', '2026-11-17'],
            'a leap day' => ['2028-02-29', '2028-02-29'],
            'a day that does not exist' => ['2026-02-30', null],
            'another format' => ['17/11/2026', null],
            'a date with a time' => ['2026-11-17 08:00:00', null],
            'not a string' => [20261117, null],
            'null' => [null, null],
        ];
    }

    #[DataProvider('dates')]
    public function test_date_accepts_only_real_iso_dates(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, AgendaTime::date($value));
    }

    /**
     * @return array<string, array{mixed, ?string}>
     */
    public static function times(): array
    {
        return [
            'one-digit hour' => ['9:00', '09:00:00'],
            'hours and minutes' => ['14:45', '14:45:00'],
            'seconds are dropped' => ['08:15:30', '08:15:00'],
            'last minute of the day' => ['23:59', '23:59:00'],
            'hour out of range' => ['24:00', null],
            'minutes out of range' => ['10:60', null],
            'garbage' => ['ten', null],
            'not a string' => [900, null],
        ];
    }

    #[DataProvider('times')]
    public function test_time_normalizes_to_hours_minutes_and_zero_seconds(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, AgendaTime::time($value));
    }

    public function test_minutes_counts_from_midnight(): void
    {
        $this->assertSame(0, AgendaTime::minutes('00:00:00'));
        $this->assertSame(8 * 60 + 30, AgendaTime::minutes('08:30'));
        $this->assertSame(23 * 60 + 59, AgendaTime::minutes('23:59:59'));
        $this->assertSame(7 * 60, AgendaTime::minutes('07'));
    }

    public function test_reminder_frequencies_go_from_a_quarter_hour_to_twelve_hours(): void
    {
        $frequencies = AgendaTime::reminderFrequencies();

        $this->assertSame(['00:15', '00:30', '00:45', '01:00'], array_slice($frequencies, 0, 4));
        $this->assertSame('12:00', $frequencies[array_key_last($frequencies)]);
        $this->assertCount(15, $frequencies);
    }

    public function test_notice_times_read_in_the_largest_whole_unit(): void
    {
        $this->assertSame('Al empezar', AgendaTime::noticeLabel(0));
        $this->assertSame('15 minutos antes', AgendaTime::noticeLabel(15));
        $this->assertSame('1 hora antes', AgendaTime::noticeLabel(60));
        $this->assertSame('90 minutos antes', AgendaTime::noticeLabel(90));
        $this->assertSame('30 días antes', AgendaTime::noticeLabel(43200));
        $this->assertSame('1 día antes', AgendaTime::noticeTimes()[1440]);
    }
}
