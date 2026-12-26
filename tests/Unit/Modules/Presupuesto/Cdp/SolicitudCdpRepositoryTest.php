<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\SolicitudCdpPrintRequest;
use Modules\Presupuesto\Cdp\SolicitudCdpRepository;
use App\Pdf\Signatory;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class SolicitudCdpRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_an_investment_request_of_a_municipality(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1, order: 'Mnpal');
        $this->seedRequest($con);

        $request = (new SolicitudCdpRepository($this->throwawayConnection()))->request($this->print(SolicitudCdpPrintRequest::INVESTMENT), 'Admin Sistema', '/firmas/alcalde.png');

        $this->assertSame(['371', '12/11/2026', '12/03/2027', '2026'], [$request->number, $request->requestDate, $request->expiryDate, $request->fiscalYear]);
        $this->assertSame('SECRETARÍA DE SALUD', $request->requester);
        $this->assertEquals(new Signatory('ESNEIDER FABIAN MARULANDA LOPEZ', 'ALCALDE MUNICIPAL', '/firmas/alcalde.png'), $request->authorizer);
        $this->assertSame(['19', 'SALUD Y PROTECCIÓN SOCIAL', ''], [$request->sectorCode, $request->sectorName, $request->expenseType]);
        $this->assertSame(['ALCALDÍA', 'SECRETARÍA DE SALUD'], [$request->sectionComponent, $request->dependency]);
        $this->assertSame('Luz omaira murillo hernan', $request->madeBy);
        $this->assertSame('', $request->certificates);

        $this->assertSame([[
            'budgetType' => '2.1 - Funcionamiento',
            'expenseType' => '2.1.1 - Gastos de personal',
            'expenseDivision' => '2.1.1.01 - Planta',
            'expenseSubdivision' => '2.1.1.01.01 - Salario',
            'account' => '2.1.1.01.01.001-01 - Sueldo básico - Planta',
            'cpc' => '6111 - Servicios de construcción',
            'source' => '1.2.1.0.00 - Libre destinación',
            'value' => 500.0,
        ]], $request->operatingLines);
        $this->assertSame([
            [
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
            ],
            [
                'sector' => '19 - Salud y protección social',
                'program' => '1905 - Salud pública',
                'subprogram' => '19050300 - Intersubsectorial',
                'product' => '1905030 - Vacunación',
                'indicator' => '190503001 - Personas vacunadas',
                'bpin' => '2025000038879 - Salud pública 2026',
                'goal' => ' - ',
                'source' => '1.2.4.3.03 - SGP Salud',
                'account' => '2.3.2.02',
                'value' => 200.0,
            ],
        ], $request->investmentLines);
        $this->assertSame([
            ['code' => '2.1.1.01.01.001-01-1.2.1.0.00', 'description' => 'Sueldo básico - Planta - 1.2.1.0.00 Libre destinación', 'value' => 500.0],
            ['code' => '19.05.0300.030.01-2025000038879-M1-1.2.4.3.03', 'description' => 'Proyecto: Salud pública 2026 - Meta: Vacunar - 1.2.4.3.03 SGP Salud', 'value' => 1000.0],
            ['code' => '19.05.0300.030.01-2025000038879-1.2.4.3.03', 'description' => 'Salud pública 2026 - 1.2.4.3.03 SGP Salud', 'value' => 200.0],
        ], $request->items);
        $this->assertSame([['code' => '1901', 'name' => 'Salud pública']], $request->sectoralDetails);
        $this->assertSame([['code' => '190101', 'name' => 'Gasto en salud']], $request->sectoralExpenses);
        $this->assertSame([
            'agreementNumber' => 'ACUERDO 010',
            'purpose' => 'Vacunación 2027',
            'total' => 2000.0,
            'rows' => [['year' => '2027', 'sector' => '19', 'source' => 'SGP', 'project' => 'Vacunación', 'value' => 2000.0]],
        ], $request->futureYears);
        $this->assertSame(1700.0 + 2000.0, $request->amount());
    }

    public function test_dice_de_que_certificados_de_proyecto_sale(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1, order: 'Mnpal');
        $this->seedRequest($con);
        $con->query('INSERT INTO contrasolicitudproyecto VALUES (8, 15), (9, 12)');
        $con->query('UPDATE plan_solicitud_cdp_det SET certificado_id = IF(id % 2 = 0, 8, 9)');

        $this->assertSame('12, 15', (new SolicitudCdpRepository($this->throwawayConnection()))->request($this->print(SolicitudCdpPrintRequest::INVESTMENT))->certificates);
    }

    public function test_item_format_2_codes_carry_the_section_validity_and_payment_means(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 2, order: 'Mnpal');
        $this->seedRequest($con);

        $request = (new SolicitudCdpRepository($this->throwawayConnection()))->request($this->print(SolicitudCdpPrintRequest::INVESTMENT));

        $this->assertSame(['2.1.1.01.01.001-01-1.2.1.0.00', '190503001-2025000038879-1.2.4.3.03-16-1-CSF'], array_column($request->items, 'code'));
        $this->assertSame([500.0, 1200.0], array_column($request->items, 'value'));
        $this->assertSame('Salud pública 2026', $request->items[1]['description']);
    }

    public function test_outside_a_municipality_the_area_head_authorizes_investment_and_nobody_operating(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1, order: 'Dptal');
        $repository = new SolicitudCdpRepository($this->throwawayConnection());

        $investment = $repository->request($this->print(SolicitudCdpPrintRequest::INVESTMENT));
        $operating = $repository->request($this->print(SolicitudCdpPrintRequest::OPERATING));

        $this->assertEquals(new Signatory('ANA MARIA ROJAS', 'SECRETARIA DE SALUD'), $investment->authorizer);
        $this->assertEquals(new Signatory('', ''), $operating->authorizer);
        $this->assertSame('EL SECRETARIO DE DESPACHO', $operating->requester);
        $this->assertSame('GASTOS DE PERSONAL', $operating->expenseType);
        $this->assertSame(['', ''], [$operating->sectorCode, $operating->sectorName]);
    }

    public function test_a_regional_entity_has_an_unnamed_office_secretary_authorize(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1, order: 'Dptal', entityType: 'RG');

        $request = (new SolicitudCdpRepository($this->throwawayConnection()))->request($this->print(SolicitudCdpPrintRequest::INVESTMENT));

        $this->assertEquals(new Signatory('', 'SECRETARIO DE DESPACHO'), $request->authorizer);
    }

    public function test_without_an_audit_entry_or_future_years_it_shows_the_user_printing_and_no_commitments(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1, order: 'Mnpal');

        $request = (new SolicitudCdpRepository($this->throwawayConnection()))->request($this->print(SolicitudCdpPrintRequest::OPERATING), 'Admin Sistema');

        $this->assertSame('Admin Sistema', $request->madeBy);
        $this->assertNull($request->futureYears);
        $this->assertSame([[], []], [$request->sectoralDetails, $request->sectoralExpenses]);
    }

    public function test_request_values_are_never_read_as_sql(): void
    {
        $con = $this->database();
        $this->seedCatalogs($con, itemFormat: 1, order: 'Dptal');
        $this->seedRequest($con);

        $request = (new SolicitudCdpRepository($this->throwawayConnection()))->request(new SolicitudCdpPrintRequest(0, "x' OR '1'='1", '2026-11-12', budgetType: 2, requestingAreaCode: "x' OR '1'='1"));

        $this->assertSame([[], [], []], [$request->operatingLines, $request->investmentLines, $request->items]);
        $this->assertEquals(new Signatory('', ''), $request->authorizer);
        $this->assertSame('', $request->madeBy);
    }

    public function test_a_failing_query_reads_as_no_rows(): void
    {
        $this->throwawayDatabase();
        $request = (new SolicitudCdpRepository($this->throwawayConnection()))->request($this->print(SolicitudCdpPrintRequest::INVESTMENT), 'Admin');

        $this->assertSame([[], [], []], [$request->operatingLines, $request->investmentLines, $request->items]);
        $this->assertNull($request->futureYears);
        $this->assertSame('Admin', $request->madeBy);
    }

    private function print(int $budgetType): SolicitudCdpPrintRequest
    {
        return new SolicitudCdpPrintRequest(
            id: 12,
            number: '371',
            requestDate: '2026-11-12',
            expiryDate: '2027-03-12',
            budgetType: $budgetType,
            expenseTypeCode: '2.1.1',
            requestingArea: 'Secretaría de Salud',
            requestingAreaCode: '4',
            sectorCode: '19',
            sectorName: 'Salud y protección social',
        );
    }

    private function seedRequest(mysqli $con): void
    {
        $con->query("INSERT INTO plan_solicitud_cdp VALUES (12, 'ACUERDO 010', 'Vacunación 2027', 2000), (13, '', '', 0)");
        $con->query("INSERT INTO plan_solicitud_cdp_det (id_solicitud_cdp, dependencia, medio_pago, id_vig_gasto, cuenta, fuente, cpc, indicador, id_bpin, meta, valor, id_detalle_sectorial, id_sectorial_gasto) VALUES
            (12, '16', 'CSF', 1, '2.1.1.01.01.001-01', '1.2.1.0.00', '6111', '', 0, '', 500, '1901', '0'),
            (12, '16', 'CSF', 1, '2.3.2.02', '1.2.4.3.03', '', '190503001', 7, 'M1', 1000, '0', '190101'),
            (12, '16', 'CSF', 1, '2.3.2.02', '1.2.4.3.03', '', '190503001', 7, '', 200, '0', '0'),
            (13, '16', 'CSF', 1, '2.9', '9', '', '', 0, '', 999, '0', '0')");
        $con->query("INSERT INTO plan_solicitud_cdp_vigencias_futuras (solicitud_id, vigencia, sector, proyecto, fuente, valor) VALUES (12, '2027', '19', 'Vacunación', 'SGP', 2000)");
        $con->query("INSERT INTO ccpet_funciones VALUES (2, 'Solicitud Cdp'), (4, 'Cdp')");
        $con->query("INSERT INTO ccpet_auditoria (ccpet_funciones_id, usuario, consecutivo) VALUES
            (4, 'Otra persona', '371'), (2, 'Luz omaira murillo hernan', '371'), (2, 'Carlos hernan vega murcia', '371')");
    }

    private function seedCatalogs(mysqli $con, int $itemFormat, string $order, string $entityType = 'EG'): void
    {
        $con->query("INSERT INTO configbasica VALUES ('S', {$itemFormat}, '{$entityType}', '{$order}')");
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
        $con->query("INSERT INTO planaccargos VALUES (1, 0, 'ALCALDE MUNICIPAL', 0, 'S'), (9, 1, 'SECRETARIA DE SALUD', 4, 'S'), (10, 1, 'ALCALDE ENCARGADO', 0, 'N')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('1', '111', 'S'), ('9', '999', 'S')");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2) VALUES ('111', 'ESNEIDER', 'FABIAN', 'MARULANDA', 'LOPEZ'), ('999', 'ANA', 'MARIA', 'ROJAS', '')");
    }

    /**
     * The tables the repository reads, with the columns it uses.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE plan_solicitud_cdp (id INT, numero_vigencia_futura TEXT, objeto_vigencia_futura TEXT, total_vigencia_futura DOUBLE)',
            'CREATE TABLE contrasolicitudproyecto (codigo INT PRIMARY KEY, consecutivo INT)',
            'CREATE TABLE plan_solicitud_cdp_det (id INT AUTO_INCREMENT PRIMARY KEY, certificado_id INT NOT NULL DEFAULT 0, id_solicitud_cdp INT, dependencia VARCHAR(2), medio_pago VARCHAR(3), id_vig_gasto INT, cuenta VARCHAR(30), fuente VARCHAR(30), cpc VARCHAR(10), indicador VARCHAR(10), id_bpin INT, meta VARCHAR(200), valor DOUBLE, id_detalle_sectorial VARCHAR(10), id_sectorial_gasto VARCHAR(10))',
            'CREATE TABLE plan_solicitud_cdp_vigencias_futuras (id INT AUTO_INCREMENT PRIMARY KEY, solicitud_id INT, vigencia VARCHAR(4), sector TEXT, proyecto TEXT, fuente TEXT, valor DOUBLE)',
            'CREATE TABLE ccpet_funciones (id INT, nombre VARCHAR(100))',
            'CREATE TABLE ccpet_auditoria (id INT AUTO_INCREMENT PRIMARY KEY, ccpet_funciones_id INT, usuario VARCHAR(25), consecutivo VARCHAR(30))',
            'CREATE TABLE configbasica (estado CHAR(1), formato_rubro INT, tipo_entidad VARCHAR(5), orden VARCHAR(10))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo INT, nombre VARCHAR(50))',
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
            'CREATE TABLE planaccargos (codcargo INT, codpadre INT, nombrecargo VARCHAR(100), dependencia INT, estado VARCHAR(2))',
            'CREATE TABLE planestructura_terceros (codcargo VARCHAR(10), cedulanit VARCHAR(20), estado CHAR(1))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
