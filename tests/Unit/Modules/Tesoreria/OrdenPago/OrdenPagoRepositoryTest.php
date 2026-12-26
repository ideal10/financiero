<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use App\Pdf\Signatory;
use Modules\Tesoreria\OrdenPago\OrdenPago;
use Modules\Tesoreria\OrdenPago\OrdenPagoRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class OrdenPagoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_follows_the_budget_registration_to_the_cdp_request_of_a_contract(): void
    {
        $con = $this->database();
        $this->seedRequest($con, budgetType: 1, isContract: true);
        $con->query("INSERT INTO cuentasccpet (codigo, nombre, nivel, version) VALUES ('2.1.2', 'Adquisicion de bienes', 3, 1), ('2.1.2', 'Version nueva', 3, 2)");

        $procurement = (new OrdenPagoRepository($this->throwawayConnection()))->procurement('310', '2026');

        $this->assertSame([
            'procurementPlan' => '58',
            'procurementMethod' => 'CONTRATACION DIRECTA',
            'budgetType' => OrdenPago::OPERATING,
            'expenseType' => 'VERSION NUEVA',
            'sectorCode' => '',
            'sectorName' => '',
            'isContract' => true,
            'contractType' => 'PRESTACIÓN DE SERVICIOS',
            'actNumber' => '',
            'actDate' => '',
        ], $procurement);
    }

    public function test_it_reads_the_sector_and_the_act_of_an_investment_request(): void
    {
        $con = $this->database();
        $this->seedRequest($con, budgetType: 2, isContract: false);
        $con->query("INSERT INTO ccpetsectores VALUES ('19', 'Salud y proteccion social')");

        $procurement = (new OrdenPagoRepository($this->throwawayConnection()))->procurement('310', '2026');

        $this->assertSame(OrdenPago::INVESTMENT, $procurement['budgetType']);
        $this->assertSame(['19', 'SALUD Y PROTECCION SOCIAL'], [$procurement['sectorCode'], $procurement['sectorName']]);
        $this->assertSame(['10', '15/02/2026', ''], [$procurement['actNumber'], $procurement['actDate'], $procurement['contractType']]);
    }

    public function test_a_registration_without_a_cdp_request_has_no_procurement_data(): void
    {
        $procurement = $this->repository()->procurement('999', '2026');

        $this->assertSame('', $procurement['procurementPlan']);
        $this->assertSame(0, $procurement['budgetType']);
        $this->assertFalse($procurement['isContract']);
    }

    public function test_it_names_the_operating_breakdown_levels(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO configbasica VALUES ('S', 1)");
        $this->seedLines($con);

        $lines = (new OrdenPagoRepository($this->throwawayConnection()))->budget('14474', '2026')['operatingLines'];

        $this->assertSame([[
            'budgetType' => '2.1 - Funcionamiento',
            'expenseType' => '2.1.1 - Gastos de personal',
            'expenseDivision' => '2.1.1.01 - Planta',
            'expenseSubdivision' => '2.1.1.01.01 - Salario',
            'account' => '2.1.1.01.01.001-01 - Sueldo básico - Planta central',
            'cpc' => '8399',
            'source' => '1.2.1.0.00 - Libre destinación',
            'value' => 500.0,
        ]], $lines);
    }

    public function test_it_names_the_investment_breakdown_chain(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO configbasica VALUES ('S', 1)");
        $this->seedLines($con);

        $lines = (new OrdenPagoRepository($this->throwawayConnection()))->budget('14474', '2026')['investmentLines'];

        $this->assertSame([
            'sector' => '19 - Salud',
            'program' => '1905 - Salud pública',
            'subprogram' => '19050300 - Intersubsectorial',
            'product' => '1905030 - Servicio de vacunación',
            'indicator' => '1905030019 - Personas vacunadas',
            'bpin' => '2025000038879 - Salud pública',
            'goal' => '1.2.4.2.02 - Vacunar',
            'source' => '1.2.4.3.03 - SGP Salud',
            'account' => '2.3.2.02',
            'value' => 300.0,
        ], $lines[0]);
        $this->assertSame(' - ', substr($lines[1]['goal'], 0, 3));
        $this->assertCount(3, $lines);
    }

    public function test_it_adds_up_the_lines_that_share_an_item(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO configbasica VALUES ('S', 1)");
        $this->seedLines($con);

        $items = (new OrdenPagoRepository($this->throwawayConnection()))->budget('14474', '2026')['items'];

        $this->assertSame([
            ['code' => '2.1.1.01.01.001-01-1.2.1.0.00', 'description' => 'Sueldo básico - Planta central - 1.2.1.0.00 Libre destinación', 'value' => 500.0],
            ['code' => '19.05.0300.030.01-2025000038879-1.2.4.2.02-1.2.4.3.03', 'description' => 'Proyecto: Salud pública - Meta: Vacunar - 1.2.4.3.03 SGP Salud', 'value' => 300.0],
            ['code' => '19.05.0300.030.01-2025000038879-1.2.4.3.03', 'description' => 'Proyecto: Salud pública - Meta:  - 1.2.4.3.03 SGP Salud', 'value' => 450.0],
        ], $items);
    }

    public function test_the_second_item_format_codes_investment_items_with_the_screen_segments(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO configbasica VALUES ('S', 2)");
        $this->seedLines($con);
        $segments = array_fill(0, 4, ['section' => '16 - Alcaldía', 'validity' => '1 - Actual', 'paymentMethod' => 'CSF']);

        $items = (new OrdenPagoRepository($this->throwawayConnection()))->budget('14474', '2026', $segments)['items'];

        $this->assertSame('1905030019-2025000038879-1.2.4.3.03-16-1-CSF', $items[1]['code']);
        $this->assertSame('Salud pública', $items[1]['description']);
        $this->assertSame(750.0, $items[1]['value']);
    }

    public function test_an_order_without_a_number_has_no_budget(): void
    {
        $budget = $this->repository()->budget('', '2026');

        $this->assertSame(['operatingLines' => [], 'investmentLines' => [], 'items' => []], $budget);
    }

    public function test_it_reads_the_entries_of_the_order_accounts_and_the_withholdings_account(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoordenpago_cuenta VALUES (14474, '550706001', '240102001'), (1, '999', '999')");
        $con->query("INSERT INTO comprobante_det (cuenta, detalle, valdebito, valcredito, tipo_comp, numerotipo) VALUES
            ('550706001', 'Causación', 1000, 0, 11, 14474), ('240102001', 'Causación', 0, 900, 11, 14474),
            ('1906040001', 'Retención', 100, 300, 11, 14474), ('240102001', 'Causación', 0, 100, 11, 14474),
            ('111005001', 'Otra cuenta', 5, 0, 11, 14474), ('999', 'Otra orden', 5, 0, 11, 1), ('550706001', 'Otro tipo', 5, 0, 6, 14474)");
        $con->query("INSERT INTO cuentasnicsp VALUES ('550706001', 'ASIGNACIÓN DE BIENES Y SERVICIOS')");

        $entries = (new OrdenPagoRepository($this->throwawayConnection()))->accountingEntries('14474');

        $this->assertSame([
            ['account' => '550706001', 'name' => 'ASIGNACIÓN DE BIENES Y SERVICIOS', 'detail' => 'Causación', 'debit' => 1000.0, 'credit' => 0.0],
            ['account' => '240102001', 'name' => 'Cuenta no creada', 'detail' => 'Causación', 'debit' => 0.0, 'credit' => 1000.0],
            ['account' => '1906040001', 'name' => 'Cuenta no creada', 'detail' => 'Retención', 'debit' => 0.0, 'credit' => 300.0],
        ], $entries);
    }

    public function test_it_resolves_the_beneficiary_and_the_employees_who_sign(): void
    {
        $con = $this->database();
        $con->query('INSERT INTO pptofirmas VALUES (8, 0, 2026), (8, 5, 2026), (8, 7, 2026), (8, 9, 2025), (11, 8, 2026)');
        $con->query("INSERT INTO planaccargos VALUES ('5', 'ALCALDE MUNICIPAL'), ('7', 'SECRETARIA DE HACIENDA')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('5', '111', 'S'), ('7', '222', 'S')");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('111', 'BRAYHANN', 'CAMILO', 'VELASQUEZ', 'SUAREZ', ''), ('222', 'LUZ', 'OMAIRA', 'MURILLO', 'HERNANDEZ', ''), ('900', '', '', '', '', 'CONSTRUCTORA SAS')");

        $signatories = (new OrdenPagoRepository($this->throwawayConnection()))->signatories('2026', '900', '/firmas/alcalde.png');

        $this->assertEquals([
            new Signatory('CONSTRUCTORA SAS', 'Beneficiario'),
            new Signatory('BRAYHANN CAMILO VELASQUEZ SUAREZ', 'ALCALDE MUNICIPAL', '/firmas/alcalde.png'),
            new Signatory('LUZ OMAIRA MURILLO HERNANDEZ', 'SECRETARIA DE HACIENDA'),
        ], $signatories);
    }

    public function test_it_reads_the_user_name(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO usuarios VALUES ('cvega', 'Carlos Vega')");

        $repository = new OrdenPagoRepository($this->throwawayConnection());

        $this->assertSame('Carlos Vega', $repository->userName('cvega'));
        $this->assertSame('', $repository->userName("x' OR '1'='1"));
    }

    public function test_a_failing_query_reads_as_no_rows(): void
    {
        $this->throwawayDatabase();

        $repository = new OrdenPagoRepository($this->throwawayConnection());

        $this->assertSame([], $repository->accountingEntries('1'));
        $this->assertSame(['operatingLines' => [], 'investmentLines' => [], 'items' => []], $repository->budget('1', '2026'));
        $this->assertSame([], $repository->signatories('2026', '900'));
        $this->assertSame('', $repository->procurement('1', '2026')['procurementPlan']);
    }

    private function seedRequest(mysqli $con, int $budgetType, bool $isContract): void
    {
        $con->query("INSERT INTO ccpetrp VALUES (310, '2026', 371)");
        $con->query("INSERT INTO ccpet_solicitud_cdp VALUES (371, '2026', 12)");
        $con->query('INSERT INTO plan_solicitud_cdp VALUES (12, 4, '.$budgetType.", '2.1.2', '19', ".($isContract ? 1 : 2).", 4, 10, '2026-02-15')");
        $con->query("INSERT INTO contraplancompras VALUES (4, '58', 7, 'S')");
        $con->query("INSERT INTO plan_modalidad_seleccion VALUES (7, 'Contratacion directa')");
    }

    private function seedLines(mysqli $con): void
    {
        $con->query("INSERT INTO tesoordenpago_det VALUES
            (14474, '2.1.1.01.01.001-01', '8399', '1.2.1.0.00', '', '', '', 500),
            (14474, '2.3.2.02', '', '1.2.4.3.03', '1905030019', '2025000038879', '1.2.4.2.02', 300),
            (14474, '2.3.2.02', '', '1.2.4.3.03', '1905030019', '2025000038879', '', 200),
            (14474, '2.3.2.02', '', '1.2.4.3.03', '1905030019', '2025000038879', '', 250),
            (1, '2.9', '', '9', '', '', '', 1)");
        $con->query("INSERT INTO cuentasccpet (codigo, nombre, nombre_auxiliar, codigo_auxiliar, nivel, version) VALUES
            ('2.1', 'Funcionamiento', '', '', 1, 1), ('2.1.1', 'Gastos de personal', '', '', 2, 1), ('2.1.1.01', 'Planta', '', '', 3, 1),
            ('2.1.1.01.01', 'Salario', '', '', 4, 1), ('2.1.1.01.01.001', 'Sueldo básico', 'Planta central', '01', 5, 1)");
        $con->query("INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1.0.00', 'Libre destinación'), ('1.2.4.3.03', 'SGP Salud')");
        $con->query("INSERT INTO ccpetsectores VALUES ('19', 'Salud')");
        $con->query("INSERT INTO ccpetprogramas VALUES ('1905', 'Salud pública', '0300', 'Intersubsectorial')");
        $con->query("INSERT INTO ccpetproductos VALUES ('1905030', 'Servicio de vacunación', '1905030019', 'Personas vacunadas')");
        $con->query("INSERT INTO ccpproyectospresupuesto VALUES ('2025000038879', '2026', 'Salud pública')");
        $con->query('INSERT INTO plan_inscripcion_proyectos VALUES (2026, 3)');
        $con->query("INSERT INTO plan_banco_proyectos VALUES (3, '2025000038879', 8)");
        $con->query('INSERT INTO plan_indicativo_cab VALUES (20, 8)');
        $con->query("INSERT INTO plan_indicativo_det_metas VALUES (20, '1905030019', '1.2.4.2.02', 'Vacunar')");
    }

    /**
     * The tables the repository reads, with the columns it uses.
     */
    private function repository(): OrdenPagoRepository
    {
        $this->database();

        return new OrdenPagoRepository($this->throwawayConnection());
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE ccpetrp (consvigencia INT, vigencia VARCHAR(4), idcdp INT)',
            'CREATE TABLE ccpet_solicitud_cdp (consecutivo INT, vigencia VARCHAR(4), id_solicitud_cdp INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT, id_paa INT, tipo_presupuesto INT, tipo_gasto VARCHAR(20), sector VARCHAR(10), tipo_contrato_o_acto INT, tipo_contrato INT, numero_acto INT, fecha_acto DATE)',
            'CREATE TABLE contraplancompras (id INT, codplan VARCHAR(20), modalidad INT, estado CHAR(1))',
            'CREATE TABLE plan_modalidad_seleccion (codigo INT, nombre VARCHAR(100))',
            "CREATE TABLE cuentasccpet (codigo VARCHAR(30), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200) DEFAULT '', codigo_auxiliar VARCHAR(10) DEFAULT '', nivel INT, version INT)",
            'CREATE TABLE ccpetsectores (codigo VARCHAR(10), nombre VARCHAR(100))',
            'CREATE TABLE tesoordenpago_det (id_orden INT, cuentap VARCHAR(30), productoservicio VARCHAR(20), fuente VARCHAR(20), indicador_producto VARCHAR(20), bpim VARCHAR(20), meta VARCHAR(20), valor DOUBLE)',
            'CREATE TABLE configbasica (estado CHAR(1), formato_rubro INT)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(20), nombre VARCHAR(100))',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(20), vigencia VARCHAR(4), nombre VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), nombre VARCHAR(100), codigo_subprograma VARCHAR(20), nombre_subprograma VARCHAR(100))',
            'CREATE TABLE ccpetproductos (cod_producto VARCHAR(10), producto VARCHAR(200), codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            'CREATE TABLE plan_inscripcion_proyectos (vigencia INT, banco_proyecto_id INT)',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(20), pdt_id INT)',
            'CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT)',
            'CREATE TABLE plan_indicativo_det_metas (plan_id INT, indicador VARCHAR(20), codigo VARCHAR(20), nombre VARCHAR(200))',
            'CREATE TABLE tesoordenpago_cuenta (id_orden INT, cuenta_deb VARCHAR(20), cuenta_cred VARCHAR(20))',
            'CREATE TABLE comprobante_det (id_det INT AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(20), detalle VARCHAR(200), valdebito DOUBLE, valcredito DOUBLE, tipo_comp INT, numerotipo DOUBLE, conciliacion_cierre INT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)',
            'CREATE TABLE usuarios (usu_usu VARCHAR(50), nom_usu VARCHAR(100))',
            'CREATE TABLE pptofirmas (id_comprobante INT, id_cargo INT, vigencia INT)',
            'CREATE TABLE planaccargos (codcargo VARCHAR(10), nombrecargo VARCHAR(100))',
            'CREATE TABLE planestructura_terceros (codcargo VARCHAR(10), cedulanit VARCHAR(20), estado CHAR(1))',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
