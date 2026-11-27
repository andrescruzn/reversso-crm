<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Reports\Infrastructure;

use App\Modules\Logistics\Overtime\Domain\ValueObjects\HoursBreakdown;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel de horas para contabilidad (spec 2026-11-27-reporte-excel-contabilidad).
 *
 * Solo da formato: recibe filas ya calculadas por AttendanceReportService.
 * Horas en decimales (7,50 = 7 h 30 min) para que contabilidad pueda
 * multiplicar por el valor hora directamente.
 *
 * Hojas: Resumen (una fila por conductor) · Detalle (una por jornada) · Notas.
 */
final class PayrollWorkbook
{
    private const BRAND = 'E8960C';
    private const HEADER_ROW = 5;
    private const HOURS_FORMAT = '#,##0.00';

    /**
     * @param Collection<int, object{user_name:string, shifts:int, hours:HoursBreakdown}> $summary
     * @param Collection<int, object{shift:object, hours:HoursBreakdown}>                $detail
     */
    public function build(Collection $summary, Collection $detail, string $from, string $to): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getProperties()->setCreator('Reversso CRM')->setTitle("Horas {$from} a {$to}");
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        $period = Carbon::parse($from)->format('d/m/Y') . ' al ' . Carbon::parse($to)->format('d/m/Y');

        $this->summarySheet($book->getActiveSheet(), $summary, $period);
        $this->detailSheet($book->createSheet(), $detail, $period);
        $this->notesSheet($book->createSheet());

        $book->setActiveSheetIndex(0);

        return $book;
    }

    // ======================================================================
    // Hoja 1: Resumen por conductor
    // ======================================================================

    private function summarySheet(Worksheet $sheet, Collection $summary, string $period): void
    {
        $sheet->setTitle('Resumen');
        $headers = array_merge(['Conductor', 'Jornadas'], array_values(HoursBreakdown::CATEGORIES), ['Total horas']);
        $this->titleBlock($sheet, 'Reporte de horas por conductor', $period);
        $this->headerRow($sheet, $headers);

        $row = self::HEADER_ROW + 1;
        foreach ($summary as $driver) {
            $sheet->fromArray(
                array_merge([$driver->user_name, $driver->shifts], array_values($driver->hours->byCategory), [$driver->hours->total]),
                null,
                "A{$row}",
                true
            );
            $row++;
        }

        $lastData = $row - 1;
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        // Fila de totales con fórmulas (si contabilidad corrige una celda, el total se actualiza)
        $sheet->setCellValue("A{$row}", 'TOTAL');
        for ($c = 2; $c <= count($headers); $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue("{$col}{$row}", $lastData >= self::HEADER_ROW + 1 ? "=SUM({$col}" . (self::HEADER_ROW + 1) . ":{$col}{$lastData})" : 0);
        }
        $this->totalsStyle($sheet, "A{$row}:{$lastCol}{$row}");

        $sheet->getStyle('C' . (self::HEADER_ROW + 1) . ":{$lastCol}{$row}")->getNumberFormat()->setFormatCode(self::HOURS_FORMAT);
        $this->bodyStyle($sheet, 'A' . (self::HEADER_ROW + 1) . ":{$lastCol}{$row}");
        $this->finish($sheet, $lastCol, $lastData, [28, 10]);
    }

    // ======================================================================
    // Hoja 2: Detalle por jornada
    // ======================================================================

    private function detailSheet(Worksheet $sheet, Collection $detail, string $period): void
    {
        $sheet->setTitle('Detalle');
        $headers = array_merge(['Conductor', 'Entrada', 'Salida', 'Registro'], array_values(HoursBreakdown::CATEGORIES), ['Total horas']);
        $this->titleBlock($sheet, 'Detalle por jornada', $period);
        $this->headerRow($sheet, $headers);

        $row = self::HEADER_ROW + 1;
        foreach ($detail as $item) {
            $shift = $item->shift;
            $sheet->fromArray(
                array_merge(
                    [
                        $shift->user_name,
                        ExcelDate::PHPToExcel(Carbon::parse($shift->check_in)),
                        $shift->check_out ? ExcelDate::PHPToExcel(Carbon::parse($shift->check_out)) : 'Abierta',
                        $this->origin($shift),
                    ],
                    array_values($item->hours->byCategory),
                    [$item->hours->total]
                ),
                null,
                "A{$row}",
                true
            );
            $row++;
        }

        $lastData = $row - 1;
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        if ($lastData > self::HEADER_ROW) {
            $sheet->getStyle('B' . (self::HEADER_ROW + 1) . ":C{$lastData}")->getNumberFormat()->setFormatCode('dd/mm/yyyy hh:mm');
            $sheet->getStyle('E' . (self::HEADER_ROW + 1) . ":{$lastCol}{$lastData}")->getNumberFormat()->setFormatCode(self::HOURS_FORMAT);
            $this->bodyStyle($sheet, 'A' . (self::HEADER_ROW + 1) . ":{$lastCol}{$lastData}");
        }

        $this->finish($sheet, $lastCol, $lastData, [28, 17, 17, 14]);
    }

    /** Cómo se registró la jornada: ayuda a contabilidad a saber qué revisar. */
    private function origin(object $shift): string
    {
        return match (true) {
            (bool) $shift->is_manual   => 'Manual',
            $shift->edited_at !== null => 'Editada',
            default                    => 'Normal',
        };
    }

    // ======================================================================
    // Hoja 3: Notas (cómo se calculó)
    // ======================================================================

    private function notesSheet(Worksheet $sheet): void
    {
        $sheet->setTitle('Notas');
        $night = (array) config('overtime.night');
        $extra = (array) config('overtime.overtime_surcharges');
        $holidaySteps = collect((array) config('overtime.holiday_surcharge_steps'))
            ->map(fn ($s) => self::pct($s['value']) . ' desde ' . Carbon::parse($s['from'])->format('d/m/Y'))
            ->implode(' · ');

        $lines = [
            ['Cómo se calcularon estas horas', ''],
            ['', ''],
            ['Valores', 'Calculados por el sistema. Contabilidad valida y corrige antes de liquidar.'],
            ['Formato', 'Horas en decimales: 7,50 = 7 h 30 min.'],
            ['Hora extra', 'Lo que pase de ' . config('overtime.shift_limit_hours') . ' h en el turno o del límite semanal (Ley 2101), lo que ocurra primero. Semana de lunes a domingo.'],
            ['Límite semanal', collect((array) config('overtime.weekly_limits'))->map(fn ($l) => $l['hours'] . ' h desde ' . Carbon::parse($l['from'])->format('d/m/Y'))->implode(' · ')],
            ['Nocturna', sprintf('%02d:00 a %02d:00 (desde %s). Recargo %s.', $night['start_hour'] ?? 19, $night['end_hour'] ?? 6, Carbon::parse($night['effective_from'] ?? 'now')->format('d/m/Y'), self::pct($night['surcharge'] ?? 0))],
            ['Dominical/festiva', 'Domingos y festivos de Colombia (Ley Emiliani). Recargo: ' . $holidaySteps . '.'],
            ['Recargo extra', sprintf('Diurna %s · Nocturna %s · Dominical/festiva diurna %s · Dominical/festiva nocturna %s.',
                self::pct($extra['day'] ?? 0), self::pct($extra['night'] ?? 0), self::pct($extra['holiday_day'] ?? 0), self::pct($extra['holiday_night'] ?? 0))],
            ['Registro', 'Normal = marcada en el momento · Manual = registrada después por el conductor · Editada = corregida después de marcarla.'],
            ['Generado', now()->format('d/m/Y H:i')],
        ];

        $sheet->fromArray($lines, null, 'A1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A3:A' . count($lines))->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(110);
        $sheet->getStyle('B3:B' . count($lines))->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('A3:A' . count($lines))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
    }

    // ======================================================================
    // Estilos compartidos
    // ======================================================================

    private function titleBlock(Worksheet $sheet, string $title, string $period): void
    {
        $sheet->setCellValue('A1', 'REVERSSO · ' . $title);
        $sheet->setCellValue('A2', 'Periodo: ' . $period);
        $sheet->setCellValue('A3', 'Valores calculados por el sistema — contabilidad valida y corrige.');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::BRAND);
        $sheet->getStyle('A2')->getFont()->setBold(true);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->getColor()->setRGB('666666');
    }

    private function headerRow(Worksheet $sheet, array $headers): void
    {
        $sheet->fromArray($headers, null, 'A' . self::HEADER_ROW);
        $range = 'A' . self::HEADER_ROW . ':' . Coordinate::stringFromColumnIndex(count($headers)) . self::HEADER_ROW;

        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BRAND);
        $style->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(42);
    }

    private function bodyStyle(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('DDDDDD');
    }

    private function totalsStyle(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FDF1DD');
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
    }

    /** Anchos, encabezado fijo al bajar y filtros. */
    private function finish(Worksheet $sheet, string $lastCol, int $lastData, array $firstWidths): void
    {
        foreach ($firstWidths as $i => $width) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($width);
        }
        for ($c = count($firstWidths) + 1; $c <= Coordinate::columnIndexFromString($lastCol); $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(13);
        }

        $sheet->freezePane('B' . (self::HEADER_ROW + 1));

        if ($lastData > self::HEADER_ROW) {
            $sheet->setAutoFilter('A' . self::HEADER_ROW . ":{$lastCol}{$lastData}");
        }

        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
    }

    private static function pct(float|int $value): string
    {
        return rtrim(rtrim(number_format($value * 100, 1, ',', ''), '0'), ',') . '%';
    }
}
