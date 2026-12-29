<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use Modules\Contabilidad\Chip\ImportarCuentas\CuentasCgn;
use Modules\Contabilidad\Chip\InvalidChip;
use PHPUnit\Framework\TestCase;

final class ImportarCuentasTest extends TestCase
{
    use TablasCatalogosChip;

    public function test_it_reads_the_lines_the_legacy_screen_read(): void
    {
        $file = CuentasCgn::read("CODIGO;NOMBRE\r\n1.1.05;CAJA GENERAL\r\n881,COMA\r\n882;DOS;TRES\r\n112233445;LARGA\r\n886; ESPACIO \r\n\r\n888\r\n");

        $this->assertSame([
            ['cuenta' => '1105', 'nombre' => 'Caja general'],
            ['cuenta' => '881', 'nombre' => 'Coma'],
            // The legacy trim came after ucfirst, which saw the space.
            ['cuenta' => '886', 'nombre' => 'espacio'],
        ], $file->rows);
        $this->assertSame(4, $file->skipped);
    }

    public function test_only_ascii_letters_change_case_and_latin1_lines_are_read(): void
    {
        $file = CuentasCgn::read("1;DEPÓSITOS\n2;".mb_convert_encoding('AÑO', 'Windows-1252', 'UTF-8')."\n");

        $this->assertSame(['DepÓsitos', 'AÑo'], array_column($file->rows, 'nombre'));
    }

    public function test_a_file_without_accounts_is_refused(): void
    {
        $this->expectException(InvalidChip::class);

        CuentasCgn::read('');
    }

    public function test_it_replaces_the_catalog_leaving_repeated_codes_out_and_audits(): void
    {
        $con = $this->chipDatabase();
        $con->query("INSERT INTO chipcuentas VALUES ('99', 'Vieja')");
        $accounts = new CuentasCgn($this->throwawayConnection());

        $result = $accounts->replace(CuentasCgn::read("1;ACTIVOS\n1;OTRA\n2;CUENTA D'APOSTROFE\n"), 'plan.csv', $this->auditContext());

        $this->assertSame(1, $result['previous']);
        $this->assertSame(2, $result['inserted']);
        $this->assertSame([['cuenta' => '1', 'nombre' => 'Otra']], $result['rejected']);
        $this->assertSame(['1|Activos', "2|Cuenta d'apostrofe"], $this->dump($con, 'SELECT cuenta, nombre FROM chipcuentas ORDER BY cuenta'));
        $detail = $this->lastAudit($con);
        foreach (['Archivo|plan.csv', 'Registros antes|1', 'Registros después|2', 'Rechazados por repetidos|1', 'Eliminada|99|Vieja', 'Agregada|1|Activos'] as $expected) {
            $this->assertStringContainsString($expected, $detail);
        }
    }

    public function test_nothing_changes_when_the_load_fails(): void
    {
        $con = $this->chipDatabase();
        $con->query("INSERT INTO chipcuentas VALUES ('99', 'Vieja')");
        $con->query('DROP TABLE auditoria');
        $accounts = new CuentasCgn($this->throwawayConnection());

        try {
            $accounts->replace(CuentasCgn::read("1;ACTIVOS\n"), 'plan.csv', $this->auditContext());
            $this->fail('The audit cannot be written.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame(['99|Vieja'], $this->dump($con, 'SELECT cuenta, nombre FROM chipcuentas'));
        }
    }
}
