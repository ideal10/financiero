<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use App\Pdf\Signatory;
use Modules\Contratacion\RegistroContrato\RegistroContrato;
use Modules\Contratacion\RegistroContrato\RegistroContratoPrintRequest;
use Modules\Contratacion\RegistroContrato\RegistroContratoRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class RegistroContratoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_a_registration_with_its_cdp_request(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedRequest($con);
        $this->seedCdpDetail($con);
        $this->seedRegistration($con);

        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration($this->print(), 'Admin Sistema');

        $this->assertSame(['287', '12/11/2026', '371', '2026', 1500.0], [$registration->number, $registration->date, $registration->cdpNumber, $registration->fiscalYear, $registration->amount]);
        $this->assertSame(RegistroContrato::INVESTMENT, $registration->budgetType);
        $this->assertTrue($registration->isContract);
        $this->assertFalse($registration->isAdministrativeAct);
        $this->assertSame(['Prestación de servicios', 'CPS-165', '10/11/2026'], [$registration->contractType, $registration->contractNumber, $registration->actDate]);
        $this->assertEquals(new Signatory('CARLOS HERNAN VEGA MURCIA', 'PROFESIONAL DE CONTRATACIÓN'), $registration->certifier);
        $this->assertSame('Carlos hernan vega murcia', $registration->madeBy);

        $this->assertSame([
            ['description' => 'Resma de papel', 'unit' => 'UND', 'quantity' => 10.0, 'unitValue' => 50.0, 'total' => 500.0],
            ['description' => 'Tóner', 'unit' => 'UND', 'quantity' => 2.0, 'unitValue' => 500.0, 'total' => 1000.0],
        ], $registration->scope);

        $this->assertSame([[
            'budgetType' => '2.1 - Funcionamiento',
            'expenseType' => '2.1.1 - Gastos de personal',
            'expenseDivision' => '2.1.1.01 - Planta',
            'expenseSubdivision' => '2.1.1.01.01 - Salario',
            'account' => '2.1.1.01.01.001-01 - Sueldo básico - Planta',
            'cpc' => '6111 - Servicios de construcción',
            'source' => '1.2.1.0.00 - Libre destinación',
            'value' => 500.0,
        ]], $registration->operatingLines);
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
        ]], $registration->investmentLines);
        $this->assertSame([
            ['code' => '2.1.1.01.01.001-01-1.2.1.0.00', 'description' => 'Sueldo básico - Planta - 1.2.1.0.00 Libre destinación', 'value' => 500.0],
            ['code' => '19.05.0300.030.01-2025000038879-M1-1.2.4.3.03', 'description' => 'Proyecto: Salud pública 2026 - Meta: Vacunar - 1.2.4.3.03 SGP Salud', 'value' => 1000.0],
        ], $registration->items);
    }

    public function test_the_items_leave_out_the_cdp_reversals_and_follow_item_format_2(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 2);
        $this->seedRequest($con);
        $this->seedCdpDetail($con);

        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration($this->print());

        $this->assertSame(['2.1.1.01.01.001-01-1.2.1.0.00', '190503001-2025000038879-1.2.4.3.03'], array_column($registration->items, 'code'));
        $this->assertSame([500.0, 1000.0], array_column($registration->items, 'value'));
        $this->assertSame('Salud pública 2026', $registration->items[1]['description']);
    }

    public function test_a_cdp_without_a_request_reads_its_own_detail(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedCdpDetail($con);

        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration($this->print());

        $this->assertSame(0, $registration->budgetType);
        $this->assertSame([500.0], array_column($registration->operatingLines, 'value'));
        $this->assertSame([1000.0], array_column($registration->investmentLines, 'value'));
    }

    public function test_without_an_audit_entry_the_user_printing_certifies(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);

        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration($this->print(), 'Admin Sistema');

        $this->assertEquals(new Signatory('ADMIN SISTEMA', ''), $registration->certifier);
        $this->assertSame('Admin Sistema', $registration->madeBy);
    }

    public function test_an_administrative_act_has_no_contract_type(): void
    {
        $con = $this->database();

        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration(new RegistroContratoPrintRequest('1', '2026-11-12', '', documentType: 2, contractType: 4, actNumber: '45', actDate: '2026-11-10'));

        $this->assertFalse($registration->isContract);
        $this->assertTrue($registration->isAdministrativeAct);
        $this->assertSame(['', '45', '10/11/2026'], [$registration->contractType, $registration->actNumber, $registration->actDate]);
    }

    public function test_request_values_are_never_read_as_sql(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1);
        $this->seedRequest($con);
        $this->seedCdpDetail($con);
        $this->seedRegistration($con);

        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration(new RegistroContratoPrintRequest("x' OR '1'='1", '2026-11-12', "x' OR '1'='1"));

        $this->assertSame([[], [], [], []], [$registration->scope, $registration->operatingLines, $registration->investmentLines, $registration->items]);
        $this->assertSame('', $registration->madeBy);
    }

    public function test_a_failing_query_reads_as_no_rows(): void
    {
        $registration = $this->throwawayDatabase();
        $registration = (new RegistroContratoRepository($this->throwawayConnection()))->registration($this->print(), 'Admin');

        $this->assertSame([[], [], [], []], [$registration->scope, $registration->operatingLines, $registration->investmentLines, $registration->items]);
        $this->assertSame('Admin', $registration->madeBy);
    }

    private function print(): RegistroContratoPrintRequest
    {
        return new RegistroContratoPrintRequest(
            number: '287',
            date: '2026-11-12',
            cdpNumber: '371',
            amount: 1500.0,
            documentType: RegistroContratoPrintRequest::CONTRACT,
            contractType: 4,
            contractNumber: 'CPS-165',
            actDate: '2026-11-10',
        );
    }

    /**
     * The CDP's detail: its creation, a reversal that must not count and a
     * line of another CDP.
     */
    private function seedCdpDetail(mysqli $con): void
    {
        $con->query("INSERT INTO ccpetcdp_detalle (consvigencia, vigencia, tipo_mov, cuenta, productoservicio, fuente, indicador_producto, bpim, meta, valor) VALUES
            (371, '2026', '201', '2.1.1.01.01.001-01', '6111', '1.2.1.0.00', '', '', '', 500),
            (371, '2026', '201', '2.3.2.02', '', '1.2.4.3.03', '190503001', '2025000038879', 'M1', 1000),
            (371, '2026', '401', '2.1.1.01.01.001-01', '', '1.2.1.0.00', '', '', '', 200),
            (372, '2026', '201', '2.9', '', '9', '', '', '', 999)");
    }

    private function seedRequest(mysqli $con): void
    {
        $con->query("INSERT INTO ccpet_solicitud_cdp VALUES (371, '2026', 12)");
        $con->query('INSERT INTO plan_solicitud_cdp VALUES (12, 2)');
        $con->query("INSERT INTO plan_solicitud_cdp_det (id_solicitud_cdp, cuenta, cpc, fuente, indicador, id_bpin, meta, valor) VALUES
            (12, '2.1.1.01.01.001-01', '6111', '1.2.1.0.00', '', NULL, '', 500),
            (12, '2.3.2.02', '', '1.2.4.3.03', '190503001', 7, 'M1', 1000),
            (13, '2.9', '', '9', '', NULL, '', 999)");
    }

    private function seedRegistration(mysqli $con): void
    {
        $con->query("INSERT INTO ccp_registro_contrato_det (codigo, vigencia, descripcion, unidad, cantidad, valor_unitario, valor_total) VALUES
            (287, '2026', 'Resma de papel', 'UND', 10, 50, 500), (287, '2026', 'Tóner', 'UND', 2, 500, 1000), (288, '2026', 'Otro', 'UND', 1, 1, 1), (287, '2025', 'De otro año', 'UND', 1, 1, 1)");
        $con->query("INSERT INTO ccpet_funciones VALUES (3, 'Registro Contrato'), (4, 'Otra función')");
        $con->query("INSERT INTO ccpet_auditoria (ccpet_funciones_id, usuario, cedula, consecutivo) VALUES
            (4, 'Otra persona', '1', '287'),
            (3, 'Carlos hernan vega murcia', '333', '287'),
            (3, 'Luz omaira murillo hernan', '222', '287')");
        $con->query("INSERT INTO planaccargos VALUES (12, 1, 'PROFESIONAL DE CONTRATACIÓN')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('12', '333', 'S')");
    }

    private function seedCatalogs(mysqli $con, int $itemFormat): void
    {
        $con->query("INSERT INTO configbasica VALUES ('S', {$itemFormat})");
        $con->query("INSERT INTO cuentasccpet (codigo, nombre, nombre_auxiliar, codigo_auxiliar, version) VALUES
            ('2.1', 'Funcionamiento', '', '', 1), ('2.1.1', 'Gastos de personal', '', '', 1), ('2.1.1.01', 'Planta', '', '', 1),
            ('2.1.1.01.01', 'Salario', '', '', 1), ('2.1.1.01.01.001', 'Sueldo básico', '', '', 1), ('2.1.1.01.01.001', 'Sueldo básico', 'Planta', '01', 1),
            ('2.1', 'Versión vieja', '', '', 0)");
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
    }

    /**
     * The tables the repository reads, with the columns it uses.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE ccpetcdp_detalle (consvigencia SMALLINT, vigencia VARCHAR(4), tipo_mov VARCHAR(3), cuenta VARCHAR(30), productoservicio VARCHAR(20), fuente VARCHAR(20), indicador_producto VARCHAR(20), bpim VARCHAR(20), meta VARCHAR(20), valor DOUBLE)',
            'CREATE TABLE ccpet_solicitud_cdp (consecutivo INT, vigencia VARCHAR(4), id_solicitud_cdp INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT, tipo_presupuesto INT)',
            'CREATE TABLE plan_solicitud_cdp_det (id_solicitud_cdp INT, cuenta VARCHAR(30), cpc VARCHAR(20), fuente VARCHAR(20), indicador VARCHAR(20), id_bpin INT, meta VARCHAR(20), valor DOUBLE)',
            'CREATE TABLE ccp_registro_contrato_det (id INT AUTO_INCREMENT PRIMARY KEY, codigo INT, vigencia VARCHAR(5), descripcion VARCHAR(300), unidad VARCHAR(50), cantidad DOUBLE, valor_unitario DOUBLE, valor_total DOUBLE)',
            'CREATE TABLE ccpet_funciones (id INT, nombre VARCHAR(100))',
            'CREATE TABLE ccpet_auditoria (id INT AUTO_INCREMENT PRIMARY KEY, ccpet_funciones_id INT, usuario VARCHAR(25), cedula VARCHAR(15), consecutivo VARCHAR(30))',
            'CREATE TABLE configbasica (estado CHAR(1), formato_rubro INT)',
            "CREATE TABLE cuentasccpet (codigo VARCHAR(30), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200) DEFAULT '', codigo_auxiliar VARCHAR(10) DEFAULT '', version INT)",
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
            'CREATE TABLE planaccargos (codcargo INT, codpadre INT, nombrecargo VARCHAR(100))',
            'CREATE TABLE planestructura_terceros (codcargo VARCHAR(10), cedulanit VARCHAR(20), estado CHAR(1))',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
