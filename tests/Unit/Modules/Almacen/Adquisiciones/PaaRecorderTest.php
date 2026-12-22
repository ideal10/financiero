<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Audit\AuditContext;
use Modules\Almacen\Adquisiciones\InvalidCarguePaa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaRecorder;
use Modules\Almacen\Adquisiciones\LineaPaa;
use mysqli;
use PHPUnit\Framework\TestCase;

final class PaaRecorderTest extends TestCase
{
    use LineasPaa;
    use TablasPaa;

    public function test_it_saves_the_included_lines_after_the_years_last_number(): void
    {
        $con = $this->database();

        $result = $this->load($con, [
            self::linea(['codes' => '80111701 72154000 80111701', 'months' => 0, 'days' => 345]),
            self::linea(['row' => 23, 'description' => 'Otra', 'excluded' => true, 'method' => '']),
            self::linea(['row' => 24, 'description' => 'Aseo', 'month' => '4', 'current_year' => 10.5]),
        ]);

        $this->assertSame(['first' => 11, 'last' => 12, 'count' => 2], $result);
        $rows = $con->query("SELECT * FROM contraplancompras WHERE codplan IN ('11', '12') AND vigencia = '2026' ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $this->assertSame([
            'codplan' => '11', 'vigencia' => '2026', 'fecharegistro' => '2026-01-08', 'codelaboradopor' => '123', 'codigosunspsc' => '80111701-72154000',
            'descripcion' => 'CONTADOR DEL MUNICIPIO', 'fechaestinicio' => '2026-01-01', 'duracionest' => '0', 'modalidad' => '12', 'fuente' => '1', 'valortotalest' => '66000000',
            'valorestvigactual' => '66000000', 'requierevigfut' => 'No', 'estadovigfut' => 'NA', 'estado' => 'S', 'contacto_respon' => 'ANA RUIZ-HACIENDA', 'clasificador' => '',
            'dias' => '345',
        ], array_diff_key($rows[0], ['id' => true]));
        $this->assertSame(['2026-04-01', '10.5'], [$rows[1]['fechaestinicio'], $rows[1]['valorestvigactual']]);
    }

    public function test_the_load_is_audited_with_its_lines(): void
    {
        $con = $this->database();
        $this->load($con, [self::linea(), self::linea(['row' => 23, 'description' => 'Aseo'])]);

        $entry = $con->query('SELECT * FROM auditoria')->fetch_all(MYSQLI_ASSOC);
        $this->assertCount(1, $entry);
        $this->assertSame(['crear', 'Cargue masivo PAA', '11 a 12'], [$entry[0]['accion'], $entry[0]['nombre_funcion'], $entry[0]['consecutivo']]);
        $detail = json_decode((string) $entry[0]['detalle'], true);
        $this->assertContains('Valor total|132,000,000.00', $detail['cabecera']);
        $this->assertSame('12|ASEO|Contratación directa|Recursos propios|66,000,000.00|66,000,000.00', $detail['detalle']['contenido'][1]);
    }

    public function test_a_long_load_is_audited_in_parts_that_fit_the_column(): void
    {
        $con = $this->database();
        $this->load($con, array_map(static fn (int $row): LineaPaa => self::linea(['row' => $row, 'description' => str_repeat('Ñandú ', 100).$row]), range(1, 151)));

        $entries = $con->query('SELECT consecutivo, detalle FROM auditoria ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $this->assertSame(['11 a 160', '161'], array_column($entries, 'consecutivo'));
        $this->assertCount(150, json_decode((string) $entries[0]['detalle'], true)['detalle']['contenido']);
    }

    public function test_one_wrong_line_saves_nothing(): void
    {
        $con = $this->database();

        $this->assertRefused($con, 'Fila 23: No existen en el catálogo: 99999999.', [self::linea(), self::linea(['row' => 23, 'codes' => '99999999'])]);
    }

    public function test_the_same_load_twice_is_refused(): void
    {
        $con = $this->database();
        $this->load($con, [self::linea()]);

        $this->expectException(InvalidCarguePaa::class);
        $this->expectExceptionMessage('Fila 22: Ya existe en la vigencia con el PAA 11.');
        $this->load($con, [self::linea()]);
    }

    public function test_a_locked_year_a_wrong_date_and_an_empty_load_are_refused(): void
    {
        $con = $this->database();

        $this->assertRefused($con, 'bloqueada', [self::linea()], year: '2024');
        $this->assertRefused($con, 'fecha', [self::linea()], date: '2026-02-31');
        $this->assertRefused($con, 'fecha', [self::linea()], date: 'ayer');
        $this->assertRefused($con, 'todas están excluidas', [self::linea(['excluded' => true])]);
    }

    /**
     * @param  list<LineaPaa>  $lines
     */
    private function assertRefused(mysqli $con, string $message, array $lines, string $year = '2026', string $date = '2026-01-08'): void
    {
        try {
            $this->load($con, $lines, $year, $date);
            $this->fail('The load was not refused.');
        } catch (InvalidCarguePaa $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame(['3', '0'], [$con->query('SELECT COUNT(*) FROM contraplancompras')->fetch_row()[0], $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]]);
    }

    /**
     * @param  list<LineaPaa>  $lines
     * @return array{first: int, last: int, count: int}
     */
    private function load(mysqli $con, array $lines, string $year = '2026', string $date = '2026-01-08'): array
    {
        return (new PaaRecorder($con, new PaaCatalog($con)))->create($lines, $year, $date, 'paa.xls', '123', new AuditContext(1, 2, 3, '127.0.0.1', '2026-01-08 08:00:00'));
    }
}
