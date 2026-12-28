<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\Carga\CargaBase;
use Modules\Contabilidad\Exogena\Carga\CargaBaseRecorder;
use Modules\Contabilidad\Exogena\Carga\PlantillaCargaBase;
use Modules\Contabilidad\Exogena\InvalidExogena;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

final class CargaBaseTest extends TestCase
{
    use ExogenaTables;

    public function test_the_template_comes_back_as_it_was_written(): void
    {
        $data = self::data();
        $path = (string) tempnam(sys_get_temp_dir(), 'exogena');
        try {
            IOFactory::createWriter(PlantillaCargaBase::write($data), 'Xlsx')->save($path);
            $spreadsheet = IOFactory::load($path);
        } finally {
            unlink($path);
        }

        $this->assertSame(['Formatos', 'Conceptos', 'Columnas'], $spreadsheet->getSheetNames());
        $this->assertSame('PLANTILLA PARA CARGA DE CONCEPTOS EXÓGENA', $spreadsheet->getSheet(1)->getCell('A2')->getValue());
        $this->assertEquals($data, PlantillaCargaBase::read($spreadsheet));
    }

    public function test_reads_numbers_and_skips_blank_rows(): void
    {
        $spreadsheet = PlantillaCargaBase::write(self::data());
        $spreadsheet->getSheet(0)->setCellValue('A4', 1001);
        $spreadsheet->getSheet(0)->setCellValue('A9', ' ');

        $this->assertSame(['1001', '1003'], array_column(PlantillaCargaBase::read($spreadsheet)->formats, 'format'));
    }

    public function test_says_the_sheet_and_the_row_of_each_problem(): void
    {
        $spreadsheet = PlantillaCargaBase::write(self::data());
        $spreadsheet->getSheet(0)->setCellValue('A6', '1001')->setCellValue('B6', 'Otra vez')->setCellValue('A7', '1009');
        $spreadsheet->getSheet(1)->setCellValue('A4', '2276');
        $spreadsheet->getSheet(2)->setCellValue('A17', '3');

        $this->expectException(InvalidExogena::class);
        $this->expectExceptionMessage('Formatos, fila 6: está repetida. Formatos, fila 7: faltan datos. Conceptos, fila 4: el formato 2276 no está en la hoja Formatos. Columnas, fila 17: el tipo debe ser 1 (fija) o 2 (calculada).');
        PlantillaCargaBase::read($spreadsheet);
    }

    public function test_needs_the_thirteen_fixed_columns_the_report_fills(): void
    {
        $spreadsheet = PlantillaCargaBase::write(self::data());
        $spreadsheet->getSheet(2)->setCellValue('A16', '2');

        $this->expectExceptionMessage('debe tener 13 columnas fijas (tipo 1), en el orden de la plantilla; tiene 12.');
        PlantillaCargaBase::read($spreadsheet);
    }

    public function test_loading_the_current_catalogs_changes_nothing(): void
    {
        $con = $this->exogenaDatabase();
        $before = $this->catalogRows($con);
        $recorder = $this->recorder();

        $this->assertSame(['added' => 0, 'updated' => 0, 'removed' => 0], $recorder->replace($recorder->current(), '2026', $this->audit()));
        $this->assertSame($before, $this->catalogRows($con));
    }

    public function test_keeps_the_ids_and_the_state_of_what_was_there(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);

        $summary = $this->recorder()->replace(self::data(), '2026', $this->audit());

        // Format 1005 and its concept, concept 1001-5004 and columns 15 and 16 are not in the file.
        $this->assertSame(['added' => 1, 'updated' => 14, 'removed' => 5], $summary);
        $this->assertSame([['1', '1001', 'Pagos', 'S'], ['2', '1003', 'Retenciones', 'S']], $this->rows($con, 'SELECT id, formato, nombre, estado FROM contexogenaformatos ORDER BY id'));
        $this->assertSame([['1', '1001', '5002', 'Honorarios nuevos', '2024', 'S'], ['3', '1003', '01', 'Renta', '2024', 'S']], $this->rows($con, 'SELECT id, formato, codigo, nombre, vigencia, estado FROM contexogenaconceptos ORDER BY id'));
        $this->assertSame([['1', 'Dato 1'], ['13', 'Dato 13'], ['14', 'Pagos'], ['17', 'Impuesto']], $this->rows($con, 'SELECT id, nombre FROM contexogenacolumnas WHERE id NOT BETWEEN 2 AND 12 ORDER BY id'));

        $detail = $this->lastAuditDetail($con);
        $this->assertSame(['Formatos en el archivo|2', 'Conceptos en el archivo|2', 'Columnas en el archivo|15', 'Agregados|1', 'Renombrados|14', 'Eliminados|5'], $detail['cabecera']);
        $this->assertContains('Eliminado|Conceptos|1001 5004|Servicios', $detail['detalle']['contenido']);
        $this->assertContains('Renombrado|Conceptos|1001 5002|Honorarios → Honorarios nuevos', $detail['detalle']['contenido']);
        $this->assertContains('Agregado|Columnas||Impuesto', $detail['detalle']['contenido']);
    }

    public function test_an_inactive_one_stays_inactive(): void
    {
        $con = $this->exogenaDatabase();
        $current = $this->recorder()->current();
        $con->query("UPDATE contexogenaconceptos SET estado = 'N' WHERE id = 1");

        $this->recorder()->replace($current, '2026', $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM contexogenaconceptos WHERE id = 1'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM contexogenaformatos WHERE id = 3'));
    }

    public function test_does_not_drop_what_is_configured_and_then_changes_nothing(): void
    {
        $con = $this->exogenaDatabase();
        $con->query("INSERT INTO contexogenaconce_cab (codigo, formato, estado, usuario) VALUES ('5004', '1001', 'S', '')");
        $before = $this->catalogRows($con);

        try {
            $this->recorder()->replace(self::data(), '2026', $this->audit());
            $this->fail('It was loaded.');
        } catch (InvalidExogena $e) {
            $this->assertSame('Faltan en el archivo conceptos que ya están configurados: 1001-5004. Inclúyalos, o quítelos primero de la configuración.', $e->getMessage());
        }
        $this->assertSame($before, $this->catalogRows($con));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    private static function data(): CargaBase
    {
        return new CargaBase(
            [['format' => '1001', 'name' => 'Pagos'], ['format' => '1003', 'name' => 'Retenciones']],
            [['format' => '1001', 'code' => '5002', 'name' => 'Honorarios nuevos'], ['format' => '1003', 'code' => '01', 'name' => 'Renta']],
            [...array_map(static fn (int $n): array => ['calculated' => false, 'name' => "Dato {$n}"], range(1, 13)), ['calculated' => true, 'name' => 'Pagos'], ['calculated' => true, 'name' => 'Impuesto']],
        );
    }

    /**
     * @return list<list<list<string|null>>>
     */
    private function catalogRows(\mysqli $con): array
    {
        return array_map(fn (string $table): array => $this->rows($con, "SELECT * FROM {$table} ORDER BY id"), ['contexogenaformatos', 'contexogenaconceptos', 'contexogenacolumnas']);
    }

    private function recorder(): CargaBaseRecorder
    {
        return new CargaBaseRecorder($this->throwawayConnection(), $this->catalogs());
    }
}
