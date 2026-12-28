<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoForm;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRecorder;
use Modules\Contabilidad\Exogena\InvalidExogena;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfiguracionConceptoTest extends TestCase
{
    use ExogenaTables;

    /**
     * @return array<string, array{string, string, list<array{cuenta: string, tipo: int}>, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'without concept' => ['1001', '', [], 'Escoja el formato y el concepto.'],
            'without accounts' => ['1001', '5002', [], 'Agregue al menos una cuenta.'],
            'repeated account' => ['1001', '5002', [['cuenta' => '5111', 'tipo' => 1], ['cuenta' => '5111', 'tipo' => 2]], 'La cuenta 5111 está repetida.'],
            'unknown amount' => ['1001', '5002', [['cuenta' => '5111', 'tipo' => 6]], 'Escoja qué valor toma la cuenta 5111.'],
        ];
    }

    /**
     * @param  list<array{cuenta: string, tipo: int}>  $accounts
     */
    #[DataProvider('invalidForms')]
    public function test_the_form_says_what_is_wrong(string $format, string $code, array $accounts, string $message): void
    {
        $this->expectException(InvalidExogena::class);
        $this->expectExceptionMessage($message);

        self::form($format, $code, $accounts);
    }

    public function test_creates_with_the_name_of_the_chart_and_audits_it(): void
    {
        $con = $this->exogenaDatabase();

        $id = $this->recorder()->create(self::form('1001', '5004', [['cuenta' => '5111', 'tipo' => 4], ['cuenta' => '2436', 'tipo' => 5]]), 'UN NOMBRE DE MAS DE VEINTE', $this->audit());

        $this->assertSame([['5004', '1001', 'S', 'UN NOMBRE DE MAS DE ', '2026-12-28 09:00:00']], $this->rows($con, "SELECT codigo, formato, estado, usuario, fecha FROM contexogenaconce_cab WHERE id = {$id}"));
        $this->assertSame([['5111', '4', 'GENERALES', ''], ['2436', '5', 'RETENCION', '']], $this->rows($con, "SELECT cuenta, tipo, nombre, estado FROM contexogenaconce_det WHERE codigo = {$id} ORDER BY id"));
        $this->assertSame([
            'cabecera' => ['Formato|1001', 'Concepto|5004', 'Estado|Activo'],
            'detalle' => ['columnas' => ['Cuenta', 'Nombre', 'Toma'], 'contenido' => ['5111|GENERALES|Débito - Crédito', '2436|RETENCION|Crédito - Débito']],
        ], $this->lastAuditDetail($con));
    }

    public function test_does_not_create_it_twice_nor_with_an_account_out_of_the_list(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $messages = [];
        foreach ([['1001', '5002', '5111'], ['1001', '9999', '5111'], ['1001', '5004', '2408'], ['1001', '5004', '511101001']] as [$format, $code, $account]) {
            try {
                $this->recorder()->create(self::form($format, $code, [['cuenta' => $account, 'tipo' => 1]]), 'ANA', $this->audit());
            } catch (InvalidExogena $e) {
                $messages[] = $e->getMessage();
            }
        }

        $this->assertSame([
            'El concepto ya existe, pruebe con otro.',
            'El concepto 9999 del formato 1001 no existe o está inactivo.',
            'La cuenta 2408 no es una cuenta mayor activa del catálogo.',
            'La cuenta 511101001 no es una cuenta mayor activa del catálogo.',
        ], $messages);
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM contexogenaconce_cab'));
    }

    public function test_editing_keeps_a_saved_account_that_is_no_longer_offered(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $con->query("INSERT INTO contexogenaconce_det (codigo, cuenta, tipo, estado, nombre) VALUES (1, '2408', '1', '', 'IVA VIEJO')");

        $this->recorder()->update(1, self::form('1001', '5002', [['cuenta' => '5111', 'tipo' => 4], ['cuenta' => '2408', 'tipo' => 2]]), $this->audit());

        $this->assertSame([['5111', '4', 'GENERALES'], ['2408', '2', 'IVA VIEJO']], $this->rows($con, 'SELECT cuenta, tipo, nombre FROM contexogenaconce_det WHERE codigo = 1 ORDER BY id'));
        $this->assertSame([
            'cabecera' => ['Registro|1001-5002'],
            'detalle' => ['columnas' => ['Cambio', 'Cuenta', 'Nombre', 'Toma'], 'contenido' => ['Eliminada|2436|RETENCION|Crédito', 'Eliminada|2408|IVA VIEJO|Débito', 'Agregada|2408|IVA VIEJO|Crédito']],
        ], $this->lastAuditDetail($con));
        $this->assertSame([['ANA', '2026-01-02 08:00:00']], $this->rows($con, 'SELECT usuario, fecha FROM contexogenaconce_cab WHERE id = 1'));
    }

    public function test_a_failed_edit_leaves_the_accounts_as_they_were(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);

        try {
            $this->recorder()->update(1, self::form('1001', '5002', [['cuenta' => '9', 'tipo' => 1]]), $this->audit());
            $this->fail('It was saved.');
        } catch (InvalidExogena) {
            $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM contexogenaconce_det'));
        }
    }

    public function test_activates_and_deactivates(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);

        $this->recorder()->setActive(1, false, $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM contexogenaconce_cab'));
        $this->assertSame(['Registro|1001-5002', 'Estado|Activo → Inactivo'], $this->lastAuditDetail($con)['cabecera']);
        $this->assertSame([], $this->concepts()->linesOf('1001'));
    }

    public function test_the_list_shows_the_orphans_the_legacy_one_hid(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $con->query("INSERT INTO contexogenaconce_cab (codigo, nombre, formato, estado, usuario) VALUES ('5002', 'SUELTO', NULL, 'S', '')");

        $rows = $this->concepts()->search();

        $this->assertSame([[2, '5002', 'SUELTO', ['Sin concepto', 'Sin cuentas']], [1, '1001-5002', 'Honorarios', []]], array_map(static fn (array $row): array => [$row['id'], trim($row['code'], '-'), $row['name'], array_column($row['anomalies'], 'type')], $rows));
        $this->assertSame(['previous' => 1, 'next' => null], $this->concepts()->neighbors(2));
        $this->assertSame([['code' => '2436', 'name' => 'RETENCION'], ['code' => '5111', 'name' => 'GENERALES']], $this->concepts()->accounts());
    }

    /**
     * @param  list<array{cuenta: string, tipo: int}>  $accounts
     */
    private static function form(string $format, string $code, array $accounts): ConfiguracionConceptoForm
    {
        return ConfiguracionConceptoForm::fromInput(['formato' => $format, 'codigo' => $code, 'cuentas' => json_encode($accounts)]);
    }

    private function recorder(): ConfiguracionConceptoRecorder
    {
        return new ConfiguracionConceptoRecorder($this->throwawayConnection(), $this->concepts());
    }
}
