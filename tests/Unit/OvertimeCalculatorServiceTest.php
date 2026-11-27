<?php

namespace Tests\Unit;

use App\Modules\Logistics\Attendance\Domain\Contracts\AttendanceRepositoryInterface;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;
use App\Modules\Logistics\Overtime\Domain\ValueObjects\ColombianHolidays;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Regla: extra = lo que pase de 8 h en el turno o del límite semanal (42 h
 * desde 2026-07-15), lo que ocurra primero. Nocturno 19:00-06:00 (desde
 * 2025-12-25; antes 21:00). Domingos y festivos también generan extra.
 */
class OvertimeCalculatorServiceTest extends TestCase
{
    /** @var array<int, object> */
    private array $shifts = [];

    private function shift(string $in, string $out, bool $holiday = false): void
    {
        $this->shifts[] = (object) [
            'id'         => count($this->shifts) + 1,
            'check_in'   => Carbon::parse($in),
            'check_out'  => Carbon::parse($out),
            'is_holiday' => $holiday,
        ];
    }

    private function service(): OvertimeCalculatorService
    {
        $shifts = &$this->shifts;

        $repo = new class($shifts) implements AttendanceRepositoryInterface {
            public function __construct(private array &$shifts) {}

            public function getClosedByUserAndDateRange(int $userId, string $startDate, string $endDate): Collection
            {
                $from = Carbon::parse($startDate)->startOfDay();
                $to = Carbon::parse($endDate)->endOfDay();

                return collect($this->shifts)->filter(fn ($s) => $s->check_in->betweenIncluded($from, $to))->values();
            }
        };

        return new OvertimeCalculatorService($repo);
    }

    private function totals(string $from, string $to): array
    {
        return $this->service()->calculateOvertime(1, $from, $to)->data;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
    }

    public function test_weekly_limit_42h_turns_saturday_hours_into_overtime(): void
    {
        // Semana 23-28 nov 2026 (sin festivos): L-V 8 h + sábado 6 h = 46 h
        foreach (['23', '24', '25', '26', '27'] as $d) {
            $this->shift("2026-11-$d 07:00", "2026-11-$d 15:00");
        }
        $this->shift('2026-11-28 07:00', '2026-11-28 13:00');

        $r = $this->totals('2026-11-23', '2026-11-29');

        $this->assertEqualsWithDelta(42, $r['breakdown']['regular_day'], 0.0001);
        $this->assertEqualsWithDelta(4, $r['breakdown']['overtime_day'], 0.0001);
        $this->assertEqualsWithDelta(46, $r['total_hours'], 0.0001);
    }

    public function test_weekly_limit_was_44h_before_july_2026(): void
    {
        // Semana 1-6 jun 2026 (sin festivos L-S): L-V 8 h + sábado 6 h = 46 h → 44 ord + 2 extra
        foreach (['01', '02', '03', '04', '05'] as $d) {
            $this->shift("2026-06-$d 07:00", "2026-06-$d 15:00");
        }
        $this->shift('2026-06-06 07:00', '2026-06-06 13:00');

        $r = $this->totals('2026-06-01', '2026-06-07');

        $this->assertEqualsWithDelta(44, $r['breakdown']['regular_day'], 0.0001);
        $this->assertEqualsWithDelta(2, $r['breakdown']['overtime_day'], 0.0001);
    }

    public function test_daily_limit_is_per_shift_and_does_not_reset_at_midnight(): void
    {
        // Martes 20:00 → miércoles 08:00 = 12 h: 8 ord (nocturnas) + 2 extra nocturnas + 2 extra diurnas
        $this->shift('2026-11-24 20:00', '2026-11-25 08:00');

        $data = $this->service()->calculateOvertimeDailyBreakdown(1, '2026-11-24', '2026-11-24')->data;
        $b = $data['totals']['breakdown'];

        $this->assertEqualsWithDelta(8, $b['regular_night'], 0.0001);
        $this->assertEqualsWithDelta(2, $b['overtime_night'], 0.0001);
        $this->assertEqualsWithDelta(2, $b['overtime_day'], 0.0001);

        // Por día calendario las horas se reparten; por jornada se ven las 12 juntas
        $this->assertEqualsWithDelta(4, $data['daily']['2026-11-24']['total_hours'], 0.0001);
        $this->assertEqualsWithDelta(8, $data['daily']['2026-11-25']['total_hours'], 0.0001);
        $this->assertEqualsWithDelta(12, $data['by_attendance'][1]['total_hours'], 0.0001);
    }

    public function test_sunday_generates_holiday_overtime(): void
    {
        // Domingo 22 nov 2026, 06:00 → 20:00 = 14 h
        $this->shift('2026-11-22 06:00', '2026-11-22 20:00');

        $b = $this->totals('2026-11-22', '2026-11-22')['breakdown'];

        $this->assertEqualsWithDelta(8, $b['holiday_day'], 0.0001);           // 06-14
        $this->assertEqualsWithDelta(5, $b['overtime_holiday_day'], 0.0001);  // 14-19
        $this->assertEqualsWithDelta(1, $b['overtime_holiday_night'], 0.0001); // 19-20
        $this->assertEquals(0, $b['overtime_day']);
    }

    public function test_official_holiday_is_detected_without_manual_flag(): void
    {
        // Martes 8 dic 2026 (Inmaculada Concepción)
        $this->shift('2026-12-08 07:00', '2026-12-08 15:00');

        $b = $this->totals('2026-12-08', '2026-12-08')['breakdown'];

        $this->assertEqualsWithDelta(8, $b['holiday_day'], 0.0001);
        $this->assertEquals(0, $b['regular_day']);
    }

    public function test_manual_holiday_flag_only_applies_to_start_day(): void
    {
        // Marcado festivo un martes normal; el turno cruza a miércoles
        $this->shift('2026-11-24 22:00', '2026-11-25 04:00', true);

        $b = $this->totals('2026-11-24', '2026-11-24')['breakdown'];

        $this->assertEqualsWithDelta(2, $b['holiday_night'], 0.0001); // 22-24 martes
        $this->assertEqualsWithDelta(4, $b['regular_night'], 0.0001); // 00-04 miércoles
    }

    public function test_seconds_are_not_lost(): void
    {
        $this->shift('2026-11-24 07:00:30', '2026-11-24 15:00:59'); // 8 h 0 min 29 s

        $r = $this->totals('2026-11-24', '2026-11-24');

        $this->assertEqualsWithDelta(8 + 29 / 3600, $r['total_hours'], 0.01);
        $this->assertEqualsWithDelta(8, $r['breakdown']['regular_day'], 0.0001);
        $this->assertEqualsWithDelta(29 / 3600, $r['breakdown']['overtime_day'], 0.0001);
    }

    public function test_weekly_context_before_range_start_is_counted(): void
    {
        // L-V 9 h (8 ord + 1 extra c/u) → 40 h ordinarias acumuladas. Sábado 6 h: 2 ord + 4 extra.
        foreach (['23', '24', '25', '26', '27'] as $d) {
            $this->shift("2026-11-$d 07:00", "2026-11-$d 16:00");
        }
        $this->shift('2026-11-28 07:00', '2026-11-28 13:00');

        // El reporte pide SOLO el sábado, pero la semana debe contar
        $b = $this->totals('2026-11-28', '2026-11-28')['breakdown'];

        $this->assertEqualsWithDelta(2, $b['regular_day'], 0.0001);
        $this->assertEqualsWithDelta(4, $b['overtime_day'], 0.0001);
    }

    public function test_two_shifts_same_day_are_reported_separately(): void
    {
        $this->shift('2026-11-24 07:00', '2026-11-24 11:00');
        $this->shift('2026-11-24 13:00', '2026-11-24 19:00'); // 4 h + 6 h = 10 h (el límite de 8 h es por turno)

        $data = $this->service()->calculateOvertimeDailyBreakdown(1, '2026-11-24', '2026-11-24')->data;

        $this->assertEqualsWithDelta(4, $data['by_attendance'][1]['total_hours'], 0.0001);
        $this->assertEqualsWithDelta(6, $data['by_attendance'][2]['total_hours'], 0.0001);
        $this->assertEqualsWithDelta(10, $data['daily']['2026-11-24']['total_hours'], 0.0001);
        // Cada turno queda bajo 8 h → todo ordinario
        $this->assertEqualsWithDelta(10, $data['totals']['breakdown']['regular_day'], 0.0001);
    }

    public function test_night_started_at_21_before_law_2466(): void
    {
        // 1 dic 2025 (antes del 25 dic 2025): 18:00-22:00 → 3 diurnas + 1 nocturna
        $this->shift('2025-12-01 18:00', '2025-12-01 22:00');

        $b = $this->totals('2025-12-01', '2025-12-01')['breakdown'];

        $this->assertEqualsWithDelta(3, $b['regular_day'], 0.0001);
        $this->assertEqualsWithDelta(1, $b['regular_night'], 0.0001);
    }

    public function test_holiday_surcharge_uses_rate_of_the_worked_date(): void
    {
        $this->shift('2026-06-28 08:00', '2026-06-28 12:00'); // domingo, 80%
        $this->shift('2026-07-05 08:00', '2026-07-05 12:00'); // domingo, 90%

        $s = $this->totals('2026-06-28', '2026-07-05')['surcharges'];

        $this->assertEqualsWithDelta(85, $s['holiday_day']['percentage'], 0.01);
    }

    public function test_colombian_holidays_2026_match_official_calendar(): void
    {
        $this->assertSame([
            '2026-01-01', '2026-01-12', '2026-03-23', '2026-04-02', '2026-04-03', '2026-05-01',
            '2026-05-18', '2026-06-08', '2026-06-15', '2026-06-29', '2026-07-20', '2026-08-07',
            '2026-08-17', '2026-10-12', '2026-11-02', '2026-11-16', '2026-12-08', '2026-12-25',
        ], array_keys(ColombianHolidays::forYear(2026)));
    }
}
