<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Common\Support\Csv;
use App\Common\Support\DateInput;
use App\Common\Support\Duration;
use App\Http\Controllers\Controller;
use App\Modules\Logistics\Attendance\Application\Services\AttendanceReportService;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;
use App\Modules\Logistics\Overtime\Domain\ValueObjects\HoursBreakdown;
use App\Modules\Logistics\Reports\Infrastructure\PayrollWorkbook;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reporte de asistencia y horas extra del administrador: pantalla, CSV y
 * botón "Refrescar cálculo". Los datos salen de AttendanceReportService;
 * aquí solo se filtra, pagina y formatea.
 */
final class AttendanceReportController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(private readonly AttendanceReportService $report) {}

    public function index(Request $request): View
    {
        $filters = $this->parseFilters($request);

        $drivers = User::whereHas('roles', fn ($q) => $q->where('name', 'conductor'))
            ->where('is_active', true)
            ->get();

        $attendances = $filters['user_id']
            ? $this->detailPage($request, $filters)
            : $this->summaryPage($request, $filters);

        return view('modules.logistics.admin.attendance-report', compact('drivers', 'attendances', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->report->exportRows($this->parseFilters($request));
        $fileName = 'asistencia_' . now()->format('Ymd_His') . '.csv';

        return response()->stream(function () use ($rows) {
            @set_time_limit(0);

            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM para que Excel lea las tildes

            fputcsv($file, ['CONDUCTOR', 'FECHA', 'ENTRADA', 'SALIDA', 'H. REGULARES', 'H. EXTRAS / RECARGOS', 'TIEMPO TOTAL', 'TIPO']);

            foreach ($rows as $row) {
                $checkIn = Carbon::parse($row->shift->check_in);
                $checkOut = $row->shift->check_out ? Carbon::parse($row->shift->check_out) : null;

                fputcsv($file, [
                    Csv::safe($row->shift->user_name),
                    $checkIn->toDateString(),
                    $checkIn->format('H:i'),
                    $checkOut ? $checkOut->format('H:i') : 'PTE',
                    Duration::hours($row->hours->regular),
                    Duration::hours($row->hours->extra()),
                    Duration::hours($row->hours->total),
                    $this->shiftType($row->hours, (bool) $row->shift->is_holiday),
                ]);
            }

            fclose($file);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Excel para contabilidad: resumen por conductor + detalle por jornada +
     * notas del cálculo. Usa los mismos filtros que la pantalla.
     */
    public function exportExcel(Request $request, PayrollWorkbook $workbook): StreamedResponse
    {
        $filters = $this->parseFilters($request);

        $book = $workbook->build(
            $this->report->summaryByDriver($filters),
            $this->report->exportRows($filters),
            $filters['from'],
            $filters['to']
        );

        $fileName = sprintf('horas_%s_a_%s.xlsx', $filters['from'], $filters['to']);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $fileName, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Botón "Refrescar cálculo": para cambios hechos directo en la base de datos,
     * que no pasan por el observer que invalida el caché.
     */
    public function refreshCache(int $userId): RedirectResponse
    {
        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->back()->with('success', 'Caché de horas actualizado. Los valores se recalcularán ahora.');
    }

    // ======================================================================
    // Páginas del reporte
    // ======================================================================

    /** Todos los conductores: una fila por conductor (paginación en memoria). */
    private function summaryPage(Request $request, array $filters): LengthAwarePaginator
    {
        $rows = $this->report->summaryByDriver($filters)->map(fn ($r) => (object) ([
            'user_id'    => $r->user_id,
            'user_name'  => $r->user_name,
            'date'       => null,
            'check_in'   => null,
            'check_out'  => null,
            'is_holiday' => false,
            'is_summary' => true,
            'is_holiday_effective' => $r->hours->hasHoliday(),
        ] + $this->formatHours($r->hours)));

        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $rows->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->values(),
            $rows->count(),
            self::PER_PAGE
        ))->setPath($request->url())->appends($request->all());
    }

    /** Un conductor: una fila por jornada. */
    private function detailPage(Request $request, array $filters): LengthAwarePaginator
    {
        $page = $this->report->query($filters)
            ->orderBy('check_in', 'desc')
            ->paginate(self::PER_PAGE)
            ->appends($request->all());

        $hoursById = $this->report->hoursByAttendance($filters['user_id'], $filters['from'], $filters['to']);

        $rows = collect($page->items())->map(function ($shift) use ($hoursById) {
            $hours = $hoursById[$shift->id] ?? HoursBreakdown::empty();

            return (object) ([
                'id'         => (int) $shift->id,
                'user_id'    => (int) $shift->user_id,
                'user_name'  => (string) $shift->user_name,
                'date'       => Carbon::parse($shift->check_in),
                'check_in'   => Carbon::parse($shift->check_in)->format('H:i'),
                'check_out'  => $shift->check_out ? Carbon::parse($shift->check_out)->format('H:i') : 'PTE',
                'is_holiday' => (bool) $shift->is_holiday, // marcado a mano por el conductor
                'is_summary' => false,
                'is_manual'  => (bool) $shift->is_manual,
                'edited_at'  => $shift->edited_at ? Carbon::parse($shift->edited_at) : null,
                // Badge "festivo": lo detectó el cálculo o lo marcó el conductor
                'is_holiday_effective' => $hours->hasHoliday() || (bool) $shift->is_holiday,
            ] + $this->formatHours($hours));
        });

        return new LengthAwarePaginator(
            $rows,
            $page->total(),
            $page->perPage(),
            $page->currentPage(),
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    // ======================================================================
    // Helpers de presentación
    // ======================================================================

    /** @return array{hours_regular:string, hours_extra:string, total_day:string} */
    private function formatHours(HoursBreakdown $hours): array
    {
        return [
            'hours_regular' => Duration::hours($hours->regular),
            'hours_extra'   => Duration::hours($hours->extra()),
            'total_day'     => Duration::hours($hours->total),
        ];
    }

    private function shiftType(HoursBreakdown $hours, bool $markedHoliday): string
    {
        $holiday = $hours->hasHoliday() || $markedHoliday;

        return match (true) {
            $holiday && $hours->overtime > 0 => 'FESTIVO + EXTRA',
            $holiday                         => 'FESTIVO',
            $hours->overtime > 0             => 'EXTRA',
            default                          => 'NORMAL',
        };
    }

    /** @return array{user_id:?int, from:string, to:string} */
    private function parseFilters(Request $request): array
    {
        return [
            'user_id' => ctype_digit((string) $request->get('user_id')) ? (int) $request->get('user_id') : null,
            'from'    => DateInput::date($request->get('from'), now()->startOfMonth()->toDateString()),
            'to'      => DateInput::date($request->get('to'), now()->toDateString()),
        ];
    }
}
