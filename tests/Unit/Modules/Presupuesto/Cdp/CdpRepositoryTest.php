<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpRepository;
use Modules\Presupuesto\Cdp\VigenciaFutura;
use PHPUnit\Framework\TestCase;

final class CdpRepositoryTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_reads_a_movement_with_its_lines_ordered_by_account_and_its_total(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 7, 'fecha' => '2026-04-02', 'estado' => 'C', 'solicita' => 'Hacienda', 'objeto' => 'Papel', 'user' => 'cvega']);
        $this->seedCdpLine(['consvigencia' => 7, 'cuenta' => '2.3.1', 'valor' => 50.25, 'tipo_gasto' => 'Inversion']);
        $this->seedCdpLine(['consvigencia' => 7, 'cuenta' => '2.1.1', 'valor' => 100, 'tipo_gasto' => 'Funcionamiento']);
        $this->seedCdpLine(['consvigencia' => 7, 'cuenta' => '2.1.9', 'valor' => 999, 'tipo_mov' => '402']);

        $cdp = (new CdpRepository($this->db))->find('2026', 7, '201');

        $this->assertSame(
            [7, '2026', '201', '2026-04-02', 'C', 'COMPLETO', 'Hacienda', 'Papel', 'cvega', 150.25],
            [$cdp['number'], $cdp['fiscalYear'], $cdp['movementType'], $cdp['date'], $cdp['status'], $cdp['statusName'], $cdp['requestedBy'], $cdp['purpose'], $cdp['user'], $cdp['total']],
        );
        $this->assertSame(['2.1.1', '2.3.1'], array_column($cdp['lines'], 'account'));
        $this->assertSame(['Funcionamiento', 'Inversion'], array_column($cdp['lines'], 'expenseType'));
        $this->assertNull($cdp['futureYears']);
        $this->assertNull((new CdpRepository($this->db))->find('2026', 8, '201'));
    }

    public function test_the_names_come_from_any_catalog_version_with_the_legacy_lookups(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 1]);
        $this->seedCdpLine([
            'cuenta' => '2.3.2.02.01.003', 'fuente' => '1.2.1.0.00', 'productoservicio' => '3110101', 'seccion_presupuestal' => '07',
            'codigo_vigenciag' => '8', 'bpim' => '2026001', 'indicador_producto' => '240101', 'valor' => 1,
        ]);
        $this->seedCdpLine(['cuenta' => '2.3.2.02.02.008', 'fuente' => '1.2.1', 'productoservicio' => '83990', 'valor' => 1]);
        $this->seed('pptoseccion_presupuestal', ['id_seccion_presupuestal' => '7', 'id_unidad_ejecutora' => '7', 'nombre' => 'CONCEJO', 'estado' => 'S', 'aesgpriet' => '', 'vigencia' => 2020]);
        $this->seed('ccpet_vigenciadelgasto', ['id' => 1, 'codigo' => '8', 'nombre' => 'Por codigo', 'version' => '1']);
        $this->seed('ccpet_vigenciadelgasto', ['id' => 8, 'codigo' => '1', 'nombre' => 'Por id', 'version' => '2']);
        $this->seed('cuentasccpet', [
            'codigo' => '2.3.2.02.01.003', 'nombre' => 'Productos metálicos', 'padre' => '', 'nivel' => 0, 'version' => 1, 'tipo' => 'C',
            'municipio' => 1, 'departamento' => 0, 'codigo_auxiliar' => null, 'nombre_auxiliar' => null, 'dependencia' => '', 'utilizadas' => '', 'cpc' => 0,
        ]);
        $this->seed('ccpproyectospresupuesto', ['id' => 1, 'idunidadej' => '16', 'codigo' => '2026001', 'vigencia' => 2025, 'nombre' => 'Otro año', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);
        $this->seed('ccpproyectospresupuesto', ['id' => 2, 'idunidadej' => '16', 'codigo' => '2026001', 'vigencia' => 2026, 'nombre' => 'Vías', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);
        $this->seed('ccpetproductos', ['cod_producto' => '', 'producto' => 'Vía mejorada', 'descripcion' => '', 'medio_a_traves' => '', 'codigo_indicador' => '240101', 'indicador_producto' => 'Indicador', 'unidad_medida' => '', 'indicador_principal' => '', 'version' => 1, 'concuipom1' => '', 'concuipom2' => '']);
        $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => '1.2.1.0.00', 'nombre' => 'Libre destinación', 'version' => '1', 'concuipocpc' => '']);
        $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => '1.2.1', 'nombre' => 'Corto', 'version' => '1', 'concuipocpc' => '']);
        $this->seed('ccpetbienestransportables', ['grupo' => '3110101', 'padre' => '31101', 'titulo' => 'Madera', 'ud' => '', 'ciiu' => '', 'sistema_armonizado' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);
        $this->seed('ccpetservicios', ['grupo' => '83990', 'padre' => '8399', 'titulo' => 'Otros servicios', 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);

        $lines = (new CdpRepository($this->db))->find('2026', 1, '201')['lines'];

        $this->assertSame(
            ['CONCEJO', 'Por codigo', 'Vías', 'Vía mejorada', 'Productos metálicos', 'Libre destinación', 'Madera'],
            [$lines[0]['budgetSectionName'], $lines[0]['expenseValidityName'], $lines[0]['projectName'], $lines[0]['programName'], $lines[0]['accountName'], $lines[0]['sourceName'], $lines[0]['cpcName']],
        );
        $this->assertSame(['', 'Otros servicios'], [$lines[1]['sourceName'], $lines[1]['cpcName']]);
    }

    public function test_it_lists_the_movements_and_the_last_number_of_a_type(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 3, 'tipo_mov' => '402']);
        $this->seedCdpHeader(['consvigencia' => 3]);
        $this->seedCdpHeader(['consvigencia' => 9]);
        $this->seedCdpHeader(['consvigencia' => 12, 'vigencia' => 2025]);

        $repository = new CdpRepository($this->db);

        $this->assertSame(['201', '402'], $repository->movementTypes('2026', 3));
        $this->assertSame(9, $repository->lastNumber('2026', '201'));
        $this->assertSame(3, $repository->lastNumber('2026', '402'));
        $this->assertSame(0, $repository->lastNumber('2026', '401'));
    }

    public function test_version_2_prints_the_certificate(): void
    {
        $this->cdpDatabase();
        $repository = new CdpRepository($this->db);
        $this->assertFalse($repository->printsCertificate());

        $this->seed('configbasica', ['nit' => '800', 'version' => 1]);
        $this->assertFalse($repository->printsCertificate());

        $this->db->table('configbasica')->update(['version' => 2]);
        $this->assertTrue($repository->printsCertificate());
    }

    public function test_it_reads_the_future_years_of_the_cdp(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 4, 'tipo_mov' => '401']);
        $id = $this->db->table('ccpetcdp_vigencias_futuras')->insertGetId(['vigencia' => '2026', 'consvigencia' => 4, 'num_acuerdo' => '012', 'objeto' => 'Vías']);
        $this->seed('ccpetcdp_vigencias_futuras_det', ['idccpetcdp_vigencia_futura' => $id, 'vigencia' => '2027', 'sector' => 'Transporte', 'fuente' => 'SGP', 'proyecto' => 'Vías', 'valor' => 1500.5]);

        $futureYears = (new CdpRepository($this->db))->find('2026', 4, '401')['futureYears'];

        $this->assertSame('012', $futureYears['agreementNumber']);
        $this->assertSame('Vías', $futureYears['agreementPurpose']);
        $this->assertEquals([new VigenciaFutura('2027', 'Transporte', 'SGP', 'Vías', 1500.5)], $futureYears['lines']);
    }
}
