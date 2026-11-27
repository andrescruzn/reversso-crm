<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Reports\Infrastructure;

use App\Modules\Logistics\Overtime\Domain\ValueObjects\ColombianHolidays;
use App\Modules\Logistics\Overtime\Domain\ValueObjects\HoursBreakdown;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel de horas para contabilidad (spec 2026-11-27-reporte-excel-contabilidad).
 *
 * Solo da formato: recibe filas ya calculadas por AttendanceReportService.
 * Horas en decimales (7,50 = 7 h 30 min) para multiplicar por el valor hora.
 *
 * Diseño: encabezado en dos niveles (grupo → diurna/nocturna), ceros como
 * "–", filas alternadas, sin cuadrícula, columnas anchas, impresión a una
 * página de ancho con encabezados repetidos.
 *
 * Hojas: Resumen (una fila por conductor) · Detalle (una por jornada) · Notas.
 */
final class PayrollWorkbook
{
    private const BRAND = 'E8960C';
    private const BRAND_LIGHT = 'FDF1DD';
    private const ZEBRA = 'F7F7F8';
    private const BORDER = 'E2E2E5';
    private const TEXT_MUTED = '6B7280';

    /** Fila del encabezado de grupos; la de diurna/nocturna va debajo y los datos después. */
    private const GROUP_ROW = 5;
    private const SUB_ROW = 6;
    private const FIRST_DATA_ROW = 7;

    /** Ceros como guion: la tabla muestra solo lo que tiene horas. */
    private const HOURS_FORMAT = '#,##0.00;-#,##0.00;"–"';

    /** Grupos de nómina → [clave diurna, clave nocturna] de HoursBreakdown::CATEGORIES. */
    private const GROUPS = [
        'Ordinarias'                  => ['regular_day', 'regular_night'],
        'Dominicales / festivas'      => ['holiday_day', 'holiday_night'],
        'Extras'                      => ['overtime_day', 'overtime_night'],
        'Extras dominicales / festivas' => ['overtime_holiday_day', 'overtime_holiday_night'],
    ];

    private const DAYS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    /**
     * @param Collection<int, object{user_name:string, shifts:int, hours:HoursBreakdown}> $summary
     * @param Collection<int, object{shift:object, hours:HoursBreakdown}>                $detail
     */
    public function build(Collection $summary, Collection $detail, string $from, string $to): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getProperties()
            ->setCreator('Reversso CRM')
            ->setLastModifiedBy('Reversso CRM')
            ->setCompany('Reversso')
            ->setTitle("Horas {$from} a {$to}");
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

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
        $lead = ['Conductor', 'Jornadas'];
        $lastCol = $this->tableHeader($sheet, $lead, 'Reporte de horas por conductor', $period);
        $hoursFrom = Coordinate::stringFromColumnIndex(count($lead) + 1);

        $row = self::FIRST_DATA_ROW;
        foreach ($summary as $driver) {
            $sheet->fromArray($this->rowValues([$driver->user_name, $driver->shifts], $driver->hours), null, "A{$row}", true);
            $row++;
        }
        $lastData = $row - 1;

        $this->dataStyle($sheet, $lastData, $lastCol, $hoursFrom);
        $sheet->getStyle('B' . self::FIRST_DATA_ROW . ":B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // TOTAL con fórmulas: si contabilidad corrige una celda, se recalcula
        $sheet->setCellValue("A{$row}", 'TOTAL');
        for ($c = 2; $c <= Coordinate::columnIndexFromString($lastCol); $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue("{$col}{$row}", $lastData >= self::FIRST_DATA_ROW
                ? "=SUM({$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData})"
                : 0);
        }
        $this->totalRowStyle($sheet, "A{$row}:{$lastCol}{$row}", $hoursFrom, $lastCol);

        $this->finish($sheet, $lastCol, $lastData, ['A' => 32, 'B' => 11]);
    }

    // ======================================================================
    // Hoja 2: Detalle por jornada (con subtotal por conductor)
    // ======================================================================

    private function detailSheet(Worksheet $sheet, Collection $detail, string $period): void
    {
        $sheet->setTitle('Detalle');
        $lead = ['Conductor', 'Fecha', 'Día', 'Entrada', 'Salida', 'Registro'];
        $lastCol = $this->tableHeader($sheet, $lead, 'Detalle por jornada', $period);
        $hoursFrom = Coordinate::stringFromColumnIndex(count($lead) + 1);
        $lastIdx = Coordinate::columnIndexFromString($lastCol);

        $row = self::FIRST_DATA_ROW;
        foreach ($detail->groupBy(fn ($i) => $i->shift->user_name) as $driverName => $items) {
            $groupStart = $row;

            foreach ($items as $item) {
                $this->detailRow($sheet, $row, $item, $lead, $hoursFrom, $lastCol);
                $row++;
            }

            // Subtotal del conductor (fórmulas)
            $sheet->setCellValue("A{$row}", "Subtotal {$driverName}");
            $sheet->setCellValue("F{$row}", $items->count() . ' jornadas');
            for ($c = count($lead) + 1; $c <= $lastIdx; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $sheet->setCellValue("{$col}{$row}", "=SUM({$col}{$groupStart}:{$col}" . ($row - 1) . ')');
            }
            $this->totalRowStyle($sheet, "A{$row}:{$lastCol}{$row}", $hoursFrom, $lastCol);
            $row++;
        }
        $lastData = $row - 1;

        if ($lastData >= self::FIRST_DATA_ROW) {
            $sheet->getStyle('B' . self::FIRST_DATA_ROW . ":F{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $this->finish($sheet, $lastCol, $lastData, ['A' => 28, 'B' => 12, 'C' => 15, 'D' => 10, 'E' => 14, 'F' => 12]);
    }

    private function detailRow(Worksheet $sheet, int $row, object $item, array $lead, string $hoursFrom, string $lastCol): void
    {
        $shift = $item->shift;
        $in = Carbon::parse($shift->check_in);
        $out = $shift->check_out ? Carbon::parse($shift->check_out) : null;
        $holiday = ColombianHolidays::isHoliday($in->toDateString());
        $day = self::DAYS[$in->dayOfWeek] . ($holiday && !$in->isSunday() ? ' (festivo)' : '');

        $sheet->fromArray($this->rowValues([
            $shift->user_name,
            ExcelDate::PHPToExcel($in->copy()->startOfDay()),
            $day,
            ExcelDate::PHPToExcel($in),
            $out ? ExcelDate::PHPToExcel($out) : 'Abierta',
            $this->origin($shift),
        ], $item->hours), null, "A{$row}", true);

        $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('hh:mm');
        // Salida: solo la hora si es el mismo día; con fecha si pasó la medianoche
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($out && !$out->isSameDay($in) ? 'dd/mm hh:mm' : 'hh:mm');

        $this->dataStyle($sheet, $row, $lastCol, $hoursFrom, zebra: ($row - self::FIRST_DATA_ROW) % 2 === 1);

        if ($holiday || $in->isSunday()) {
            $sheet->getStyle("C{$row}")->getFont()->setBold(true)->getColor()->setRGB('B45309');
        }

        $color = ['Manual' => 'B45309', 'Editada' => '1D4ED8', 'Abierta' => 'B91C1C'][$this->origin($shift)] ?? null;
        if ($color) {
            $sheet->getStyle("F{$row}")->getFont()->setBold(true)->getColor()->setRGB($color);
        }
        if (!$out) {
            $sheet->getStyle("E{$row}")->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
        }
    }

    /** Cómo se registró la jornada: ayuda a contabilidad a saber qué revisar. */
    private function origin(object $shift): string
    {
        return match (true) {
            $shift->check_out === null => 'Abierta',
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
        $sheet->setShowGridlines(false);
        $night = (array) config('overtime.night');
        $extra = (array) config('overtime.overtime_surcharges');
        $holidaySteps = collect((array) config('overtime.holiday_surcharge_steps'))
            ->map(fn ($s) => self::pct($s['value']) . ' desde ' . Carbon::parse($s['from'])->format('d/m/Y'))
            ->implode(' · ');

        $lines = [
            ['Valores', 'Calculados por el sistema. Contabilidad valida y corrige antes de liquidar.'],
            ['Formato', 'Horas en decimales: 7,50 = 7 h 30 min. Un guion (–) significa cero.'],
            ['Hora extra', 'Lo que pase de ' . config('overtime.shift_limit_hours') . ' h en el turno o del límite semanal (Ley 2101), lo que ocurra primero. Semana de lunes a domingo.'],
            ['Límite semanal', collect((array) config('overtime.weekly_limits'))->map(fn ($l) => $l['hours'] . ' h desde ' . Carbon::parse($l['from'])->format('d/m/Y'))->implode(' · ')],
            ['Nocturna', sprintf('%02d:00 a %02d:00 (desde %s). Recargo %s.', $night['start_hour'] ?? 19, $night['end_hour'] ?? 6, Carbon::parse($night['effective_from'] ?? 'now')->format('d/m/Y'), self::pct($night['surcharge'] ?? 0))],
            ['Dominical / festiva', 'Domingos y festivos de Colombia (Ley Emiliani). Recargo: ' . $holidaySteps . '.'],
            ['Recargo extra', sprintf('Diurna %s · Nocturna %s · Dominical/festiva diurna %s · Dominical/festiva nocturna %s.',
                self::pct($extra['day'] ?? 0), self::pct($extra['night'] ?? 0), self::pct($extra['holiday_day'] ?? 0), self::pct($extra['holiday_night'] ?? 0))],
            ['Registro', 'Normal = marcada en el momento · Manual = registrada después por el conductor · Editada = corregida después de marcarla · Abierta = aún sin salida.'],
            ['Generado', now()->format('d/m/Y H:i')],
        ];

        $sheet->setCellValue('A1', 'REVERSSO · Cómo se calcularon estas horas');
        $sheet->mergeCells('A1:B1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::BRAND);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->fromArray($lines, null, 'A3');
        $last = 2 + count($lines);
        $sheet->getColumnDimension('A')->setWidth(22);
        $sheet->getColumnDimension('B')->setWidth(100);

        $style = $sheet->getStyle("A3:B{$last}");
        $style->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
        $style->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::BORDER);
        $sheet->getStyle("A3:A{$last}")->getFont()->setBold(true);
        $sheet->getStyle("A3:A{$last}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BRAND_LIGHT);

        // Altura según el largo del texto (Excel no la ajusta solo al generar)
        foreach ($lines as $i => [, $text]) {
            $sheet->getRowDimension(3 + $i)->setRowHeight(max(24, (int) ceil(mb_strlen($text) / 95) * 17 + 8));
        }

        $sheet->getTabColor()->setRGB('9CA3AF');
    }

    // ======================================================================
    // Piezas compartidas
    // ======================================================================

    /**
     * Título + encabezado de dos niveles. Devuelve la última columna.
     * Las columnas iniciales ($lead) ocupan las dos filas; después vienen
     * los 4 grupos (diurna / nocturna) y "Total horas".
     */
    private function tableHeader(Worksheet $sheet, array $lead, string $title, string $period): string
    {
        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setRGB(self::BRAND);

        $leadCount = count($lead);
        $totalIdx = $leadCount + count(self::GROUPS) * 2 + 1;
        $lastCol = Coordinate::stringFromColumnIndex($totalIdx);

        // Título
        $sheet->setCellValue('A1', 'REVERSSO · ' . $title);
        $sheet->setCellValue('A2', 'Periodo: ' . $period);
        $sheet->setCellValue('A3', 'Valores calculados por el sistema — contabilidad valida y corrige. Horas en decimales (7,50 = 7 h 30 min).');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::BRAND);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->getColor()->setRGB(self::TEXT_MUTED);
        $sheet->getRowDimension(1)->setRowHeight(28);
        // Título a lo ancho de la tabla: nunca se parte en líneas angostas
        foreach ([1, 2, 3] as $r) {
            $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
        }

        // Columnas iniciales y Total: ocupan las dos filas del encabezado
        $spanning = [];
        foreach ($lead as $i => $label) {
            $spanning[$i + 1] = $label;
        }
        $spanning[$totalIdx] = 'Total horas';

        foreach ($spanning as $idx => $label) {
            $col = Coordinate::stringFromColumnIndex($idx);
            $sheet->setCellValue($col . self::GROUP_ROW, $label);
            $sheet->mergeCells("{$col}" . self::GROUP_ROW . ":{$col}" . self::SUB_ROW);
        }

        // Grupos: nombre arriba (combinado), Diurna / Nocturna debajo
        $c = $leadCount + 1;
        foreach (array_keys(self::GROUPS) as $group) {
            $day = Coordinate::stringFromColumnIndex($c);
            $nightCol = Coordinate::stringFromColumnIndex($c + 1);
            $sheet->setCellValue($day . self::GROUP_ROW, $group);
            $sheet->mergeCells("{$day}" . self::GROUP_ROW . ":{$nightCol}" . self::GROUP_ROW);
            $sheet->setCellValue($day . self::SUB_ROW, 'Diurna');
            $sheet->setCellValue($nightCol . self::SUB_ROW, 'Nocturna');
            $c += 2;
        }

        $range = 'A' . self::GROUP_ROW . ":{$lastCol}" . self::SUB_ROW;
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BRAND);
        $style->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A' . self::SUB_ROW . ":{$lastCol}" . self::SUB_ROW)->getFont()->setSize(10);
        $sheet->getRowDimension(self::GROUP_ROW)->setRowHeight(24);
        $sheet->getRowDimension(self::SUB_ROW)->setRowHeight(20);

        return $lastCol;
    }

    /** @return array<int, mixed> columnas iniciales + 8 categorías + total */
    private function rowValues(array $lead, HoursBreakdown $hours): array
    {
        $values = $lead;
        foreach (self::GROUPS as [$dayKey, $nightKey]) {
            $values[] = $hours->byCategory[$dayKey] ?? 0.0;
            $values[] = $hours->byCategory[$nightKey] ?? 0.0;
        }
        $values[] = $hours->total;

        return $values;
    }

    /** Estilo de filas de datos: alto, bordes suaves, formato de horas y filas alternadas. */
    private function dataStyle(Worksheet $sheet, int $lastRow, string $lastCol, string $hoursFrom, ?bool $zebra = null): void
    {
        $firstRow = $zebra === null ? self::FIRST_DATA_ROW : $lastRow;
        if ($lastRow < $firstRow) {
            return;
        }

        for ($r = $firstRow; $r <= $lastRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(22);
            $isZebra = $zebra ?? (($r - self::FIRST_DATA_ROW) % 2 === 1);
            if ($isZebra) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
            }
        }

        $range = "A{$firstRow}:{$lastCol}{$lastRow}";
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($range)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::BORDER);
        $sheet->getStyle("A{$firstRow}:A{$lastRow}")->getAlignment()->setIndent(1);
        $sheet->getStyle("{$hoursFrom}{$firstRow}:{$lastCol}{$lastRow}")->getNumberFormat()->setFormatCode(self::HOURS_FORMAT);
        // La columna Total resalta
        $sheet->getStyle("{$lastCol}{$firstRow}:{$lastCol}{$lastRow}")->getFont()->setBold(true);
    }

    private function totalRowStyle(Worksheet $sheet, string $range, string $hoursFrom, string $lastCol): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BRAND_LIGHT);
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::BRAND);
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        [$first] = explode(':', $range);
        $row = (int) preg_replace('/\D/', '', $first);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle("A{$row}")->getAlignment()->setIndent(1);
        $sheet->getStyle("{$hoursFrom}{$row}:{$lastCol}{$row}")->getNumberFormat()->setFormatCode(self::HOURS_FORMAT);
    }

    /** Anchos, encabezado fijo al bajar, filtros e impresión. */
    private function finish(Worksheet $sheet, string $lastCol, int $lastData, array $widths): void
    {
        $lastIdx = Coordinate::columnIndexFromString($lastCol);
        for ($c = 1; $c <= $lastIdx; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($col)->setWidth($widths[$col] ?? ($c === $lastIdx ? 14 : 12));
        }

        $sheet->freezePane('B' . self::FIRST_DATA_ROW);

        if ($lastData >= self::FIRST_DATA_ROW) {
            $sheet->setAutoFilter('A' . self::SUB_ROW . ":{$lastCol}{$lastData}");
        }

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(self::GROUP_ROW, self::SUB_ROW);
        $sheet->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
        $sheet->getHeaderFooter()->setOddFooter('&L&8Reversso CRM&R&8Página &P de &N');
        $sheet->setSelectedCell('A' . self::FIRST_DATA_ROW);
    }

    private static function pct(float|int $value): string
    {
        return rtrim(rtrim(number_format($value * 100, 1, ',', ''), '0'), ',') . '%';
    }
}
