<?php

namespace Tests\Feature;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/**
 * Excel de horas para contabilidad — specs/2026-11-27-reporte-excel-contabilidad.md
 */
class PayrollExcelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $conductor;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Administrador', 'description' => 'Admin']);
        $conductorRole = Role::create(['name' => 'conductor', 'display_name' => 'Conductor', 'description' => 'Driver']);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@reversso.com', 'password' => 'password123', 'is_active' => true]);
        $this->admin->assignRole($adminRole);

        $this->conductor = User::create(['name' => 'Juan Pérez', 'email' => 'j@reversso.com', 'password' => 'password123', 'is_active' => true]);
        $this->conductor->assignRole($conductorRole);
    }

    /** Descarga el Excel y lo abre con PhpSpreadsheet. */
    private function downloadWorkbook(string $from, string $to): Spreadsheet
    {
        $response = $this->actingAs($this->admin)->get(route('attendance.export-excel', ['from' => $from, 'to' => $to]));
        $response->assertOk();
        $this->assertStringContainsString("horas_{$from}_a_{$to}.xlsx", $response->headers->get('content-disposition'));

        $path = tempnam(sys_get_temp_dir(), 'rvx') . '.xlsx';
        file_put_contents($path, $response->streamedContent());

        return IOFactory::load($path);
    }

    public function test_el_excel_trae_resumen_detalle_y_notas_con_las_horas_correctas(): void
    {
        // Martes 10/11/2026: 07:00–17:00 = 8 h ordinarias + 2 h extra diurnas
        UserAttendance::create(['user_id' => $this->conductor->id, 'check_in' => '2026-11-10 07:00:00', 'check_out' => '2026-11-10 17:00:00', 'status' => 'completed']);
        // Miércoles 11/11/2026, registrada a mano: 08:00–12:00 = 4 h ordinarias
        UserAttendance::create(['user_id' => $this->conductor->id, 'check_in' => '2026-11-11 08:00:00', 'check_out' => '2026-11-11 12:00:00', 'status' => 'completed', 'is_manual' => true]);

        $book = $this->downloadWorkbook('2026-11-01', '2026-11-30');

        $this->assertSame(['Resumen', 'Detalle', 'Notas'], $book->getSheetNames());

        // Resumen: encabezado en dos niveles (fila 5 grupos, fila 6 diurna/nocturna)
        // Conductor | Jornadas | Ordinarias D/N | Dominicales D/N | Extras D/N (G/H) | Extras dom. D/N | Total (K)
        $summary = $book->getSheetByName('Resumen');
        $this->assertSame('Conductor', $summary->getCell('A5')->getValue());
        $this->assertSame('Ordinarias', $summary->getCell('C5')->getValue());
        $this->assertSame('Extras', $summary->getCell('G5')->getValue());
        $this->assertSame('Diurna', $summary->getCell('G6')->getValue());
        $this->assertSame('Total horas', $summary->getCell('K5')->getValue());
        $this->assertSame('Juan Pérez', $summary->getCell('A7')->getValue());
        $this->assertEquals(2, $summary->getCell('B7')->getValue());
        $this->assertEqualsWithDelta(12.0, $summary->getCell('C7')->getValue(), 0.01);
        $this->assertEqualsWithDelta(2.0, $summary->getCell('G7')->getValue(), 0.01);
        $this->assertEqualsWithDelta(14.0, $summary->getCell('K7')->getValue(), 0.01);

        // Ceros se muestran como guion
        $this->assertSame('–', $summary->getCell('D7')->getFormattedValue());

        // Totales con fórmula
        $this->assertSame('TOTAL', $summary->getCell('A8')->getValue());
        $this->assertSame('=SUM(K7:K7)', $summary->getCell('K8')->getValue());
        $this->assertEqualsWithDelta(14.0, $summary->getCell('K8')->getCalculatedValue(), 0.01);

        // Detalle: Conductor | Fecha | Día | Entrada | Salida | Registro | 8 categorías | Total (O)
        $detail = $book->getSheetByName('Detalle');
        $this->assertSame('Martes', $detail->getCell('C7')->getValue());
        $this->assertSame('07:00', $detail->getCell('D7')->getFormattedValue());
        $this->assertSame('17:00', $detail->getCell('E7')->getFormattedValue());
        $this->assertSame('Normal', $detail->getCell('F7')->getValue());
        $this->assertSame('Manual', $detail->getCell('F8')->getValue());
        $this->assertEqualsWithDelta(10.0, $detail->getCell('O7')->getValue(), 0.01);
        $this->assertEqualsWithDelta(4.0, $detail->getCell('O8')->getValue(), 0.01);

        // Subtotal por conductor
        $this->assertSame('Subtotal Juan Pérez', $detail->getCell('A9')->getValue());
        $this->assertEqualsWithDelta(14.0, $detail->getCell('O9')->getCalculatedValue(), 0.01);

        // Notas explican la regla
        $notes = $book->getSheetByName('Notas');
        $this->assertStringContainsString('contabilidad valida y corrige', mb_strtolower((string) $notes->getCell('B3')->getValue()));
    }

    public function test_un_domingo_se_marca_y_un_turno_nocturno_muestra_la_fecha_de_salida(): void
    {
        // Domingo 15/11/2026 de 20:00 a 02:00 del lunes
        UserAttendance::create(['user_id' => $this->conductor->id, 'check_in' => '2026-11-15 20:00:00', 'check_out' => '2026-11-16 02:00:00', 'status' => 'completed']);

        $detail = $this->downloadWorkbook('2026-11-01', '2026-11-30')->getSheetByName('Detalle');

        $this->assertSame('Domingo', $detail->getCell('C7')->getValue());
        $this->assertSame('16/11 02:00', $detail->getCell('E7')->getFormattedValue());
    }

    public function test_sin_jornadas_el_excel_sale_vacio_pero_valido(): void
    {
        $book = $this->downloadWorkbook('2026-10-01', '2026-10-31');

        $this->assertSame('TOTAL', $book->getSheetByName('Resumen')->getCell('A7')->getValue());
        $this->assertNull($book->getSheetByName('Detalle')->getCell('A7')->getValue());
    }

    public function test_el_conductor_no_puede_descargarlo(): void
    {
        $this->actingAs($this->conductor)->get(route('attendance.export-excel'))->assertRedirect(route('dashboard'));
    }
}
