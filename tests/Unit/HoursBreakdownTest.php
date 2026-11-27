<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Common\Support\Duration;
use App\Modules\Logistics\Overtime\Domain\ValueObjects\HoursBreakdown;
use PHPUnit\Framework\TestCase;

final class HoursBreakdownTest extends TestCase
{
    public function test_agrupa_el_desglose_como_lo_usa_el_reporte(): void
    {
        $h = HoursBreakdown::fromArray([
            'regular_day' => 6, 'regular_night' => 2,
            'holiday_day' => 1, 'holiday_night' => 0.5,
            'overtime_day' => 1, 'overtime_night' => 0.25,
            'overtime_holiday_day' => 0.5, 'overtime_holiday_night' => 0,
        ], 11.25);

        $this->assertSame(8.0, $h->regular);
        $this->assertSame(1.5, $h->holiday);
        $this->assertSame(0.5, $h->overtimeHoliday);
        $this->assertSame(1.75, $h->overtime);       // incluye la extra dominical
        $this->assertSame(3.25, $h->extra());         // festivo + extra
        $this->assertSame(11.25, $h->total);
        $this->assertTrue($h->hasHoliday());
    }

    public function test_extra_dominical_sola_tambien_cuenta_como_festivo(): void
    {
        $h = HoursBreakdown::fromAttendance(['overtime_holiday_night' => 1, 'total_hours' => 1]);

        $this->assertTrue($h->hasHoliday());
        $this->assertSame(1.0, $h->overtime);
        $this->assertSame(1.0, $h->total);
    }

    public function test_vacio_no_tiene_horas(): void
    {
        $h = HoursBreakdown::empty();

        $this->assertSame(0.0, $h->total);
        $this->assertSame(0.0, $h->extra());
        $this->assertFalse($h->hasHoliday());
    }

    public function test_formato_de_horas(): void
    {
        $this->assertSame('0h 00m', Duration::hours(0));
        $this->assertSame('7h 30m', Duration::hours(7.5));
        $this->assertSame('10h 05m', Duration::hours(10 + 5 / 60));
        $this->assertSame('1h 00m', Duration::hours(59.6 / 60)); // redondea al minuto
    }
}
