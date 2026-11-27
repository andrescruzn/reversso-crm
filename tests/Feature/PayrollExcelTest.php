<?php

namespace Tests\Feature;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
    private function downloadWorkbook(string $from, string $to): \PhpOffice\PhpSpreadsheet\Spreadsheet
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

        // Resumen: Conductor | Jornadas | Ord. diurna | … | Extra diurna (G) | … | Total (K)
        $summary = $book->getSheetByName('Resumen');
        $this->assertSame('Conductor', $summary->getCell('A5')->getValue());
        $this->assertSame('Juan Pérez', $summary->getCell('A6')->getValue());
        $this->assertEquals(2, $summary->getCell('B6')->getValue());
        $this->assertEqualsWithDelta(12.0, $summary->getCell('C6')->getValue(), 0.01);
        $this->assertEqualsWithDelta(2.0, $summary->getCell('G6')->getValue(), 0.01);
        $this->assertEqualsWithDelta(14.0, $summary->getCell('K6')->getValue(), 0.01);

        // Totales con fórmula
        $this->assertSame('TOTAL', $summary->getCell('A7')->getValue());
        $this->assertSame('=SUM(K6:K6)', $summary->getCell('K7')->getValue());
        $this->assertEqualsWithDelta(14.0, $summary->getCell('K7')->getCalculatedValue(), 0.01);

        // Detalle: una fila por jornada, con cómo se registró
        $detail = $book->getSheetByName('Detalle');
        $this->assertSame('Normal', $detail->getCell('D6')->getValue());
        $this->assertSame('Manual', $detail->getCell('D7')->getValue());
        $this->assertEqualsWithDelta(10.0, $detail->getCell('M6')->getValue(), 0.01);
        $this->assertEqualsWithDelta(4.0, $detail->getCell('M7')->getValue(), 0.01);

        // Notas explican la regla
        $notes = $book->getSheetByName('Notas');
        $this->assertStringContainsString('contabilidad valida y corrige', mb_strtolower((string) $notes->getCell('B3')->getValue()));
    }

    public function test_sin_jornadas_el_excel_sale_vacio_pero_valido(): void
    {
        $book = $this->downloadWorkbook('2026-10-01', '2026-10-31');

        $this->assertSame('TOTAL', $book->getSheetByName('Resumen')->getCell('A6')->getValue());
        $this->assertNull($book->getSheetByName('Detalle')->getCell('A6')->getValue());
    }

    public function test_el_conductor_no_puede_descargarlo(): void
    {
        $this->actingAs($this->conductor)->get(route('attendance.export-excel'))->assertRedirect(route('dashboard'));
    }
}
