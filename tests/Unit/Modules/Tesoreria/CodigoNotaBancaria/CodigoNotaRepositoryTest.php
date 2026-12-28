<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\CodigoNotaBancaria\InvalidCodigoNota;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Parametrizacion\Situacion;
use PHPUnit\Framework\TestCase;

final class CodigoNotaRepositoryTest extends TestCase
{
    use CodigoNotaTables;

    public function test_buscar_trae_lo_que_rige_hoy_y_las_notas_activas(): void
    {
        $this->codeDatabase();

        $rows = array_column($this->codeRepository()->search(), null, 'code');

        $this->assertSame(['01', '04', '07'], array_map(strval(...), array_keys($rows)));
        $this->assertSame(
            ['name' => 'INTERESES', 'type' => 'I', 'active' => true, 'since' => '2026', 'concept' => '04 - RENDIMIENTOS', 'accounts' => ['4802'], 'budget' => '1.1.01', 'source' => '1.2.1', 'uses' => 1, 'last_use' => '2025-03-10', 'anomalies' => []],
            array_diff_key($rows['04'], ['code' => 0, 'type_label' => 0]),
        );
        $this->assertSame(['GRAVAMEN', 0, []], [$rows['01']['name'], $rows['01']['uses'], $rows['01']['anomalies']]);
        $this->assertSame(['Sin concepto contable'], array_column($rows['07']['anomalies'], 'type'));
    }

    public function test_buscar_repite_los_filtros_de_la_pantalla(): void
    {
        $this->codeDatabase();
        $codes = fn (FiltroListado $filter): array => array_column($this->codeRepository()->search($filter), 'code');

        $this->assertSame(['04'], $codes(new FiltroListado('inter')));
        $this->assertSame(['07'], $codes(new FiltroListado(situacion: Situacion::Inactiva)));
    }

    public function test_la_configuracion_es_la_del_ano_o_la_anterior_mas_cercana(): void
    {
        $this->codeDatabase();

        $this->assertSame('1.1.01', $this->codeRepository()->find('04')->settings->account);
        $this->assertSame('1.9', $this->codeRepository()->find('04', '2025')->settings->account);
        $this->assertSame('1.9', $this->codeRepository('2025-06-30')->find('04')->settings->account);
        $this->assertNull($this->codeRepository()->find('07')->settings);
        $this->assertNull($this->codeRepository()->find('55'));
    }

    public function test_la_historia_marca_la_que_rige_hoy(): void
    {
        $this->codeDatabase();
        $repository = $this->codeRepository();

        $history = $repository->history($repository->find('04'));

        $this->assertSame([['2026', true], ['2022', false]], array_map(static fn (array $row): array => [$row['year'], $row['current']], $history));
        $this->assertSame(['1', 'C-1'], [$history[0]['classifier'], $history[0]['classifier_account']['code']]);
    }

    public function test_los_usos_cuentan_cada_nota_activa_una_vez(): void
    {
        $con = $this->codeDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, estado) VALUES (1, '2025-03-10', 'S')");
        $repository = $this->codeRepository();

        $this->assertSame([['year' => '2025', 'notes' => 1, 'value' => 150.5]], $repository->uses('04'));
        $this->assertSame([], $repository->uses('01'));
        $this->assertTrue($repository->isUsed('01'), 'una anulada también lo muestra');
        $this->assertFalse($repository->isUsed('07'));
    }

    public function test_los_centros_de_costo_sin_cuenta_quedan_vacios(): void
    {
        $this->codeDatabase();

        $this->assertSame(['01' => '5120', '02' => ''], $this->codeCatalog()->accountsOf('01', '2026-12-27'));
        $this->assertSame(['01' => '', '02' => ''], $this->codeCatalog()->accountsOf('01', '2017-12-27'));
    }

    public function test_el_siguiente_codigo_no_pasa_de_dos_cifras(): void
    {
        // La legacy sumaba uno a la última cifra y le ponía un cero delante; el presupuesto solo guarda dos.
        $con = $this->codeDatabase();
        $con->query("INSERT INTO tesogastosbancarios VALUES ('19', 'X', 'I', 'S')");
        $this->assertSame('20', $this->codeRepository()->nextCode());
        $this->assertSame(['previous' => '04', 'next' => '19'], $this->codeRepository()->neighbors('07'));

        $con->query("INSERT INTO tesogastosbancarios VALUES ('99', 'Y', 'I', 'S')");
        $this->expectException(InvalidCodigoNota::class);
        $this->codeRepository()->nextCode();
    }
}
