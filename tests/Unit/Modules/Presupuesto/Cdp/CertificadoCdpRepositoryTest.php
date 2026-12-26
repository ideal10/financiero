<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CertificadoCdp;
use Modules\Presupuesto\Cdp\CertificadoCdpRepository;
use Modules\Presupuesto\Cdp\CdpPrintRequest;
use App\Pdf\Signatory;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class CertificadoCdpRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_a_cdp_from_its_request(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedRequest($con, sector: '19');

        $certificate = (new CertificadoCdpRepository($this->throwawayConnection()))->certificate($this->print('201'));

        $this->assertSame(['371', '12/11/2026', '12/03/2027', '2026'], [$certificate->number, $certificate->date, $certificate->expiryDate, $certificate->fiscalYear]);
        $this->assertSame(1500.0 + 2000.0, $certificate->amount);
        $this->assertEquals(new Signatory('LUZ OMAIRA MURILLO HERNANDEZ', 'SECRETARIA DE HACIENDA'), $certificate->certifier);
        $this->assertSame('Vigencia actual', $certificate->validityType);
        $this->assertSame(['58', 'CONTRATACION DIRECTA'], [$certificate->procurementPlan, $certificate->procurementMethod]);
        $this->assertSame(CertificadoCdp::INVESTMENT, $certificate->budgetType);
        $this->assertSame(['19', 'SALUD Y PROTECCIÓN SOCIAL'], [$certificate->sectorCode, $certificate->sectorName]);
        $this->assertTrue($certificate->isContract);
        $this->assertSame('PRESTACIÓN DE SERVICIOS', $certificate->contractType);
        $this->assertSame(['ALCALDÍA', 'SECRETARIA DE GOBIERNO', 'Apoyo a la gestión'], [$certificate->sectionComponent, $certificate->dependency, $certificate->purpose]);
        $this->assertSame('Carlos Vega', $certificate->madeBy);

        $this->assertSame([[
            'budgetType' => '2.1 - Funcionamiento',
            'expenseType' => '2.1.1 - Gastos de personal',
            'expenseDivision' => '2.1.1.01 - Planta',
            'expenseSubdivision' => '2.1.1.01.01 - Salario',
            'account' => '2.1.1.01.01.001-01 - Sueldo básico Planta',
            'cpc' => '6111 - Servicios de construcción',
            'source' => '1.2.1.0.00 - Libre destinación',
            'value' => 500.0,
        ]], $certificate->operatingLines);
        $this->assertSame([[
            'sector' => '19 - Salud y protección social',
            'program' => '1905 - Salud pública',
            'subprogram' => '19050300 - Intersubsectorial',
            'product' => '1905030 - Vacunación',
            'indicator' => '190503001 - Personas vacunadas',
            'bpin' => '2025000038879 - Salud pública 2026',
            'goal' => 'M1 - Vacunar',
            'source' => '1.2.4.3.03 - SGP Salud',
            'account' => '2.3.2.02',
            'value' => 1000.0,
        ]], $certificate->investmentLines);
        $this->assertSame([
            ['code' => '2.1.1.01.01.001-01-1.2.1.0.00', 'description' => 'Sueldo básico Planta - 1.2.1.0.00 Libre destinación', 'value' => 500.0],
            ['code' => '19.05.0300.030.01-2025000038879-M1-1.2.4.3.03', 'description' => 'Proyecto: Salud pública 2026 - Meta: Vacunar - 1.2.4.3.03 SGP Salud', 'value' => 1000.0],
        ], $certificate->items);
        $this->assertSame([['code' => '1901', 'name' => 'Salud pública']], $certificate->sectoralDetails);
        $this->assertSame([['code' => '190101', 'name' => 'Gasto en salud']], $certificate->sectoralExpenses);
        $this->assertSame('ACUERDO 010', $certificate->futureYears['agreementNumber'] ?? null);
        $this->assertSame([['year' => '2027', 'sector' => '19', 'source' => 'SGP', 'project' => 'Vacunación', 'value' => 2000.0]], $certificate->futureYears['rows'] ?? null);
    }

    public function test_the_education_sector_lists_only_sectoral_details(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedRequest($con, sector: '22');

        $certificate = (new CertificadoCdpRepository($this->throwawayConnection()))->certificate($this->print('201'));

        $this->assertEqualsCanonicalizing([['code' => '1901', 'name' => 'Salud pública'], ['code' => '', 'name' => '']], $certificate->sectoralDetails);
        $this->assertSame([], $certificate->sectoralExpenses);
    }

    public function test_a_cdp_without_a_request_reads_its_own_detail_and_a_reversal_prints_its_own_lines_and_values(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 2);
        $con->query("INSERT INTO ccpetcdp_detalle (consvigencia, vigencia, tipo_mov, cuenta, productoservicio, fuente, indicador_producto, bpim, meta, valor, codigo_vigenciag, seccion_presupuestal, medio_pago) VALUES
            (371, '2026', '401', '2.3.2.02', '', '1.2.4.3.03', '190503001', '2025000038879', '', 300, '2', '17', 'SSF'),
            (371, '2026', '401', '2.1.1.01.01.001-01', '', '1.2.1.0.00', '', '', '', 500, '1', '16', 'CSF'),
            (371, '2026', '201', '2.9', '', '9', '', '', '', 999, '1', '16', 'CSF')");

        $certificate = (new CertificadoCdpRepository($this->throwawayConnection()))->certificate($this->print('401', ['50', '30']));

        $this->assertSame(800.0, $certificate->amount);
        $this->assertSame(['NO APLICA', 'NO APLICA', 0], [$certificate->procurementPlan, $certificate->procurementMethod, $certificate->budgetType]);
        $this->assertSame([500.0], array_column($certificate->operatingLines, 'value'));
        $this->assertSame([300.0], array_column($certificate->investmentLines, 'value'));
        $this->assertSame(['2.1.1.01.01.001-01-1.2.1.0.00', '190503001-2025000038879-1.2.4.3.03-17-2-SSF'], array_column($certificate->items, 'code'));
        $this->assertSame([500.0, 300.0], array_column($certificate->items, 'value'));
    }

    public function test_a_reversal_of_a_cdp_with_a_request_prints_the_reversal_lines_without_the_future_years(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedRequest($con, sector: '19');
        $con->query("INSERT INTO ccpetcdp_detalle (consvigencia, vigencia, tipo_mov, cuenta, productoservicio, fuente, indicador_producto, bpim, meta, valor, codigo_vigenciag) VALUES
            (371, '2026', '402', '2.3.2.02', '', '1.2.4.3.03', '190503001', '2025000038879', 'M1', 250, '1'),
            (371, '2026', '201', '2.3.2.02', '', '1.2.4.3.03', '190503001', '2025000038879', 'M1', 1000, '1')");

        $certificate = (new CertificadoCdpRepository($this->throwawayConnection()))->certificate($this->print('402', ['999']));

        $this->assertSame(250.0, $certificate->amount);
        $this->assertSame([], $certificate->operatingLines);
        $this->assertSame([250.0], array_column($certificate->investmentLines, 'value'));
        $this->assertSame([['code' => '19.05.0300.030.01-2025000038879-M1-1.2.4.3.03', 'description' => 'Proyecto: Salud pública 2026 - Meta: Vacunar - 1.2.4.3.03 SGP Salud', 'value' => 250.0]], $certificate->items);
    }

    public function test_request_values_are_never_read_as_sql(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedRequest($con, sector: '19');

        $certificate = (new CertificadoCdpRepository($this->throwawayConnection()))->certificate(new CdpPrintRequest("371' OR '1'='1", "2026' OR '1'='1", '2026-11-12', "201' OR '1'='1", madeByLogin: "x' OR '1'='1"));

        $this->assertSame([], $certificate->items);
        $this->assertSame('', $certificate->madeBy);
    }

    public function test_a_failing_query_reads_as_no_rows(): void
    {
        $this->throwawayDatabase();
        $certificate = (new CertificadoCdpRepository($this->throwawayConnection()))->certificate($this->print('201'));

        $this->assertSame([[], [], []], [$certificate->operatingLines, $certificate->investmentLines, $certificate->items]);
        $this->assertSame(0.0, $certificate->amount);
        $this->assertNull($certificate->futureYears);
    }

    /**
     * @param  list<string>  $lineValues
     */
    private function print(string $movementType, array $lineValues = []): CdpPrintRequest
    {
        return new CdpPrintRequest(
            number: '371',
            fiscalYear: '2026',
            date: '2026-11-12',
            movementType: $movementType,
            requestingArea: 'SECRETARIA DE GOBIERNO',
            purpose: 'Apoyo a la gestión',
            madeByLogin: 'cvega',
            lineValues: $lineValues,
            budgetSections: ['16 - Alcaldía', '16 - Alcaldía'],
            expenseValidities: ['1 - Vigencia actual', '1 - Vigencia actual'],
            paymentMeans: ['CSF', 'CSF'],
        );
    }

    private function seedRequest(mysqli $con, string $sector): void
    {
        $con->query("INSERT INTO ccpet_solicitud_cdp VALUES (371, '2026', 12)");
        $con->query("INSERT INTO plan_solicitud_cdp (id, id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto, numero_vigencia_futura, objeto_vigencia_futura, total_vigencia_futura)
            VALUES (12, 4, 2, '2.1.1', '{$sector}', 1, 4, 0, NULL, 'ACUERDO 010', 'Vacunación 2027', 2000)");
        $con->query("INSERT INTO plan_solicitud_cdp_det (id_solicitud_cdp, id_vig_gasto, cuenta, cpc, fuente, indicador, id_bpin, meta, valor, dependencia, id_detalle_sectorial, id_sectorial_gasto) VALUES
            (12, 1, '2.1.1.01.01.001-01', '6111', '1.2.1.0.00', '', NULL, '', 500, '16', '1901', '0'),
            (12, 1, '2.3.2.02', '', '1.2.4.3.03', '190503001', 7, 'M1', 1000, '16', '0', '190101'),
            (13, 1, '2.9', '', '9', '', NULL, '', 999, '16', '0', '0')");
        $con->query("INSERT INTO plan_solicitud_cdp_vigencias_futuras VALUES (12, '2027', '19', 'Vacunación', 'SGP', 2000)");
        $con->query("INSERT INTO contraplancompras VALUES (4, '58', 7, 'S')");
        $con->query("INSERT INTO plan_modalidad_seleccion VALUES (7, 'Contratación directa.')");
    }

    private function seedCatalogs(mysqli $con, int $itemFormat): void
    {
        $con->query("INSERT INTO configbasica VALUES ('S', {$itemFormat})");
        $con->query("INSERT INTO ccpet_vigenciadelgasto VALUES (1, 'Vigencia actual')");
        $con->query("INSERT INTO cuentasccpet (codigo, nombre, nombre_auxiliar, codigo_auxiliar, nivel, version) VALUES
            ('2.1', 'Funcionamiento', '', '', 1, 1), ('2.1.1', 'Gastos de personal', '', '', 3, 1), ('2.1.1.01', 'Planta', '', '', 4, 1),
            ('2.1.1.01.01', 'Salario', '', '', 5, 1), ('2.1.1.01.01.001', 'Sueldo básico', '', '', 6, 1), ('2.1.1.01.01.001', 'Sueldo básico', 'Planta', '01', 6, 1),
            ('2.1', 'Versión vieja', '', '', 1, 0)");
        $con->query("INSERT INTO ccpetsectores VALUES ('19', 'Salud y protección social')");
        $con->query("INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1.0.00', 'Libre destinación'), ('1.2.4.3.03', 'SGP Salud')");
        $con->query("INSERT INTO ccpetservicios VALUES ('61111', 'Servicios de construcción')");
        $con->query("INSERT INTO ccpetprogramas VALUES ('1905', 'Salud pública', '0300', 'Intersubsectorial')");
        $con->query("INSERT INTO ccpetproductos VALUES ('1905030', 'Vacunación', '190503001', 'Personas vacunadas')");
        $con->query("INSERT INTO ccpproyectospresupuesto VALUES (7, '2025000038879', '2026', 'Salud pública 2026')");
        $con->query('INSERT INTO plan_inscripcion_proyectos VALUES (2026, 3)');
        $con->query("INSERT INTO plan_banco_proyectos VALUES (3, '2025000038879', 8)");
        $con->query('INSERT INTO plan_indicativo_cab VALUES (20, 8)');
        $con->query("INSERT INTO plan_indicativo_det_metas VALUES (20, '190503001', 'M1', 'Vacunar')");
        $con->query("INSERT INTO pptoseccion_presupuestal VALUES ('16', 'ALCALDÍA')");
        $con->query("INSERT INTO ppto_codigos_sectoriales VALUES ('1901', 'Salud pública')");
        $con->query("INSERT INTO cuipo_sec_prog_gastos VALUES ('190101', 'Gasto en salud')");
        $con->query('INSERT INTO pptofirmas VALUES (6, 5, 2026), (6, 9, 2026), (6, 99, 2025), (11, 98, 2026)');
        $con->query("INSERT INTO planaccargos VALUES (9, 1, 'SECRETARIA DE HACIENDA'), (5, 1, 'TESORERO')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('9', '222', 'S')");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2) VALUES ('222', 'LUZ', 'OMAIRA', 'MURILLO', 'HERNANDEZ')");
        $con->query("INSERT INTO usuarios VALUES ('cvega', 'Carlos Vega')");
    }

    /**
     * The tables the repository reads, with the columns it uses.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE ccpet_solicitud_cdp (consecutivo INT, vigencia VARCHAR(4), id_solicitud_cdp INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT, id_paa INT, tipo_presupuesto INT, tipo_gasto VARCHAR(20), sector VARCHAR(10), tipo_contrato_o_acto INT, tipo_contrato INT, numero_acto INT, fecha_acto DATE, numero_vigencia_futura TEXT, objeto_vigencia_futura TEXT, total_vigencia_futura DOUBLE)',
            "CREATE TABLE plan_solicitud_cdp_det (id_solicitud_cdp INT, id_vig_gasto INT, cuenta VARCHAR(30), cpc VARCHAR(20), fuente VARCHAR(20), indicador VARCHAR(20), id_bpin INT, meta VARCHAR(20), valor DOUBLE, dependencia VARCHAR(10), id_detalle_sectorial VARCHAR(10), id_sectorial_gasto VARCHAR(10))",
            "CREATE TABLE ccpetcdp_detalle (consvigencia SMALLINT, vigencia VARCHAR(4), tipo_mov VARCHAR(3), cuenta VARCHAR(30), productoservicio VARCHAR(20), fuente VARCHAR(20), indicador_producto VARCHAR(20), bpim VARCHAR(20), meta VARCHAR(20), valor DOUBLE, codigo_vigenciag VARCHAR(5), seccion_presupuestal VARCHAR(3) DEFAULT '16', medio_pago VARCHAR(3) DEFAULT 'CSF')",
            'CREATE TABLE plan_solicitud_cdp_vigencias_futuras (solicitud_id INT, vigencia VARCHAR(4), sector TEXT, proyecto TEXT, fuente TEXT, valor DOUBLE)',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT, nombre VARCHAR(50))',
            'CREATE TABLE contraplancompras (id INT, codplan VARCHAR(20), modalidad INT, estado CHAR(1))',
            'CREATE TABLE plan_modalidad_seleccion (codigo INT, nombre VARCHAR(100))',
            'CREATE TABLE configbasica (estado CHAR(1), formato_rubro INT)',
            "CREATE TABLE cuentasccpet (codigo VARCHAR(30), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200) DEFAULT '', codigo_auxiliar VARCHAR(10) DEFAULT '', nivel INT, version INT)",
            'CREATE TABLE ccpetsectores (codigo VARCHAR(10), nombre VARCHAR(100))',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(20), nombre VARCHAR(100))',
            'CREATE TABLE ccpetbienestransportables (grupo VARCHAR(20), titulo VARCHAR(200))',
            'CREATE TABLE ccpetservicios (grupo VARCHAR(20), titulo VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), nombre VARCHAR(200), codigo_subprograma VARCHAR(10), nombre_subprograma VARCHAR(200))',
            'CREATE TABLE ccpetproductos (cod_producto VARCHAR(10), producto VARCHAR(200), codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            'CREATE TABLE ccpproyectospresupuesto (id INT, codigo VARCHAR(20), vigencia VARCHAR(4), nombre VARCHAR(200))',
            'CREATE TABLE plan_inscripcion_proyectos (vigencia INT, banco_proyecto_id INT)',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(20), pdt_id INT)',
            'CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT)',
            'CREATE TABLE plan_indicativo_det_metas (plan_id INT, indicador VARCHAR(20), codigo VARCHAR(20), nombre VARCHAR(200))',
            'CREATE TABLE pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(10), nombre VARCHAR(100))',
            'CREATE TABLE ppto_codigos_sectoriales (codigo VARCHAR(10), concepto VARCHAR(100))',
            'CREATE TABLE cuipo_sec_prog_gastos (codigo VARCHAR(10), concepto VARCHAR(100))',
            'CREATE TABLE pptofirmas (id_comprobante INT, id_cargo INT, vigencia INT)',
            'CREATE TABLE planaccargos (codcargo INT, codpadre INT, nombrecargo VARCHAR(100))',
            'CREATE TABLE planestructura_terceros (codcargo VARCHAR(10), cedulanit VARCHAR(20), estado CHAR(1))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)',
            'CREATE TABLE usuarios (usu_usu VARCHAR(50), nom_usu VARCHAR(100))',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
