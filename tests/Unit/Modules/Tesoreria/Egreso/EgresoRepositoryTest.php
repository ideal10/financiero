<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use App\Pdf\Signatory;
use Modules\Tesoreria\Egreso\Egreso;
use Modules\Tesoreria\Egreso\EgresoRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class EgresoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_follows_the_payment_order_to_the_cdp_request_of_a_contract(): void
    {
        $con = $this->database();
        $this->seedRequest($con, budgetType: 1, isContract: true);
        $con->query("INSERT INTO cuentasccpet (codigo, nombre, nivel, version) VALUES ('2.1.2', 'Adquisición de bienes y servicios', 3, 1), ('2.1.2', 'Versión nueva', 3, 2)");

        $procurement = (new EgresoRepository($this->throwawayConnection()))->procurement('14474', '2026');

        $this->assertSame([
            'procurementPlan' => '58',
            'procurementMethod' => 'CONTRATACIÓN DIRECTA',
            'budgetType' => Egreso::OPERATING,
            'expenseType' => 'VERSIÓN NUEVA',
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
        $con->query("INSERT INTO ccpetsectores VALUES ('19', 'Salud y protección social')");

        $procurement = (new EgresoRepository($this->throwawayConnection()))->procurement('14474', '2026');

        $this->assertSame(Egreso::INVESTMENT, $procurement['budgetType']);
        $this->assertSame(['19', 'SALUD Y PROTECCIÓN SOCIAL'], [$procurement['sectorCode'], $procurement['sectorName']]);
        $this->assertSame(['10', '15/02/2026', ''], [$procurement['actNumber'], $procurement['actDate'], $procurement['contractType']]);
    }

    public function test_a_payment_order_without_a_cdp_request_has_no_procurement_data(): void
    {
        $procurement = $this->repository()->procurement('999', '2026');

        $this->assertSame('', $procurement['procurementPlan']);
        $this->assertSame(0, $procurement['budgetType']);
        $this->assertFalse($procurement['isContract']);
    }

    public function test_it_codes_and_describes_operating_and_investment_items(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO configbasica VALUES ('S', 1)");
        $this->seedItems($con);

        $items = (new EgresoRepository($this->throwawayConnection()))->items('14474', '2026');

        $this->assertSame([
            ['code' => '2.1.1.01-01-1.2.1.0.00', 'description' => 'Sueldo básico - Planta - 1.2.1.0.00 Libre destinación', 'value' => 500.0],
            ['code' => '19.05.0300.030.01-2025000038879-1.2.4.2.02-1.2.4.3.03', 'description' => 'Proyecto: Salud pública - Meta: Vacunar - 1.2.4.3.03 SGP Salud', 'value' => 300.0],
            ['code' => '19.05.0300.030.01-2025000038879-1.2.4.3.03', 'description' => 'Proyecto: Salud pública - Meta:  - 1.2.4.3.03 SGP Salud', 'value' => 200.0],
        ], $items);
    }

    public function test_the_second_item_format_codes_investment_items_by_their_full_chain(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO configbasica VALUES ('S', 2)");
        $this->seedItems($con);

        $items = (new EgresoRepository($this->throwawayConnection()))->items('14474', '2026');

        $this->assertSame('1905030019-2025000038879-1.2.4.3.03-16-1-CSF', $items[1]['code']);
        $this->assertSame('Salud pública', $items[1]['description']);
    }

    public function test_it_nets_each_account_and_names_it(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_det (cuenta, detalle, valdebito, valcredito, tipo_comp, numerotipo) VALUES
            ('240102001', 'Pago', 1000, 0, 6, 13884), ('240102001', 'Pago', 0, 300, 6, 13884),
            ('111006017', 'Pago banco', 0, 700, 6, 13884), ('999', 'Otro egreso', 5, 0, 6, 1), ('555', 'Otro tipo', 5, 0, 5, 13884)");
        $con->query("INSERT INTO cuentasnicsp VALUES ('240102001', 'PROYECTOS DE INVERSIÓN')");

        $entries = (new EgresoRepository($this->throwawayConnection()))->accountingEntries('13884');

        $this->assertSame([
            ['account' => '111006017', 'name' => 'Cuenta no creada', 'detail' => 'Pago banco', 'debit' => 0.0, 'credit' => 700.0],
            ['account' => '240102001', 'name' => 'PROYECTOS DE INVERSIÓN', 'detail' => 'Pago', 'debit' => 700.0, 'credit' => 0.0],
        ], $entries);
    }

    public function test_it_names_the_third_parties_and_bank_accounts_of_a_split_disbursement(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoegresos_multicuentas (id_egreso, tercero, cuentabanco, banco, valor) VALUES (13884, '52030162', '45053000608', '11100501', 1500.5), (1, '900', '1', '1', 1)");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('52030162', 'NURY', '', 'ROMERO', '', '')");
        $con->query("INSERT INTO cuentas VALUES ('11100501', 'BANCO AGRARIO', 'Auxiliar')");

        $accounts = (new EgresoRepository($this->throwawayConnection()))->thirdPartyAccounts('13884');

        $this->assertSame([
            ['document' => '52030162', 'name' => 'NURY ROMERO', 'account' => '45053000608', 'accountName' => 'BANCO AGRARIO', 'value' => 1500.5],
        ], $accounts);
    }

    public function test_it_resolves_the_beneficiary_the_maker_and_the_employees_who_sign(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO pptofirmas VALUES (11, 0, 2026), (11, 40, 2026), (11, 5, 2026), (11, 7, 2026), (11, 9, 2025), (6, 8, 2026)");
        $con->query("INSERT INTO planaccargos VALUES ('5', 'ALCALDE MUNICIPAL'), ('7', 'SECRETARIA DE HACIENDA')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('5', '111', 'S'), ('7', '222', 'S')");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('111', 'BRAYHANN', 'CAMILO', 'VELASQUEZ', 'SUAREZ', ''), ('222', 'LUZ', 'OMAIRA', 'MURILLO', 'HERNANDEZ', ''), ('900', '', '', '', '', 'CONSTRUCTORA SAS')");

        $signatories = (new EgresoRepository($this->throwawayConnection()))->signatories('2026', '900', 'Carlos Vega', '/firmas/alcalde.png');

        $this->assertEquals([
            new Signatory('CONSTRUCTORA SAS', 'Beneficiario'),
            new Signatory('Carlos Vega', 'Profesional'),
            new Signatory('BRAYHANN CAMILO VELASQUEZ SUAREZ', 'ALCALDE MUNICIPAL', '/firmas/alcalde.png'),
            new Signatory('LUZ OMAIRA MURILLO HERNANDEZ', 'SECRETARIA DE HACIENDA'),
        ], $signatories);
    }

    public function test_it_reads_the_user_name(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO usuarios VALUES ('cvega', 'Carlos Vega')");

        $repository = new EgresoRepository($this->throwawayConnection());

        $this->assertSame('Carlos Vega', $repository->userName('cvega'));
        $this->assertSame('', $repository->userName("x' OR '1'='1"));
    }

    public function test_a_failing_query_reads_as_no_rows(): void
    {
        $this->throwawayDatabase();

        $repository = new EgresoRepository($this->throwawayConnection());

        $this->assertSame([], $repository->accountingEntries('1'));
        $this->assertSame([], $repository->signatories('2026', '900', 'Carlos Vega'));
        $this->assertSame('', $repository->userName('cvega'));
    }

    private function seedRequest(mysqli $con, int $budgetType, bool $isContract): void
    {
        $con->query("INSERT INTO tesoordenpago VALUES (14474, 310)");
        $con->query("INSERT INTO ccpetrp VALUES (310, '2026', 371)");
        $con->query("INSERT INTO ccpet_solicitud_cdp VALUES (371, '2026', 12)");
        $con->query('INSERT INTO plan_solicitud_cdp VALUES (12, 4, '.$budgetType.", '2.1.2', '19', ".($isContract ? 1 : 2).", 4, 10, '2026-02-15')");
        $con->query("INSERT INTO contraplancompras VALUES (4, '58', 7, 'S')");
        $con->query("INSERT INTO plan_modalidad_seleccion VALUES (7, 'Contratación directa')");
    }

    private function seedItems(mysqli $con): void
    {
        $con->query("INSERT INTO tesoordenpago_det VALUES
            (14474, '2.1.1.01-01', '1.2.1.0.00', '', '', '', 500, '', '', ''),
            (14474, '2.3.2.02', '1.2.4.3.03', '1905030019', '2025000038879', '1.2.4.2.02', 300, '16', '1', 'CSF'),
            (14474, '2.3.2.02', '1.2.4.3.03', '1905030019', '2025000038879', '', 200, '16', '1', 'CSF'),
            (1, '2.9', '9', '', '', '', 1, '', '', '')");
        $con->query("INSERT INTO cuentasccpet (codigo, nombre, nombre_auxiliar, codigo_auxiliar, nivel, version) VALUES ('2.1.1.01', 'Sueldo básico', '', '', 5, 1), ('2.1.1.01', 'Sueldo básico', 'Planta', '01', 5, 1)");
        $con->query("INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1.0.00', 'Libre destinación'), ('1.2.4.3.03', 'SGP Salud')");
        $con->query("INSERT INTO ccpproyectospresupuesto VALUES ('2025000038879', '2026', 'Salud pública')");
        $con->query("INSERT INTO ccpetprogramas VALUES ('1905', '0300')");
        $con->query('INSERT INTO plan_inscripcion_proyectos VALUES (2026, 3)');
        $con->query("INSERT INTO plan_banco_proyectos VALUES (3, '2025000038879', 8)");
        $con->query('INSERT INTO plan_indicativo_cab VALUES (20, 8)');
        $con->query("INSERT INTO plan_indicativo_det_metas VALUES (20, '1905030019', '1.2.4.2.02', 'Vacunar')");
    }

    /**
     * The tables the repository reads, with the columns it uses.
     */
    private function repository(): EgresoRepository
    {
        $this->database();

        return new EgresoRepository($this->throwawayConnection());
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE tesoordenpago (id_orden INT, id_rp INT)',
            'CREATE TABLE ccpetrp (consvigencia INT, vigencia VARCHAR(4), idcdp INT)',
            'CREATE TABLE ccpet_solicitud_cdp (consecutivo INT, vigencia VARCHAR(4), id_solicitud_cdp INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT, id_paa INT, tipo_presupuesto INT, tipo_gasto VARCHAR(20), sector VARCHAR(10), tipo_contrato_o_acto INT, tipo_contrato INT, numero_acto INT, fecha_acto DATE)',
            'CREATE TABLE contraplancompras (id INT, codplan VARCHAR(20), modalidad INT, estado CHAR(1))',
            'CREATE TABLE plan_modalidad_seleccion (codigo INT, nombre VARCHAR(100))',
            "CREATE TABLE cuentasccpet (codigo VARCHAR(30), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200) DEFAULT '', codigo_auxiliar VARCHAR(10) DEFAULT '', nivel INT, version INT)",
            'CREATE TABLE ccpetsectores (codigo VARCHAR(10), nombre VARCHAR(100))',
            'CREATE TABLE tesoordenpago_det (id_orden INT, cuentap VARCHAR(30), fuente VARCHAR(20), indicador_producto VARCHAR(20), bpim VARCHAR(20), meta VARCHAR(20), valor DOUBLE, seccion_presupuestal VARCHAR(10), codigo_vigenciag VARCHAR(10), medio_pago VARCHAR(5))',
            'CREATE TABLE configbasica (estado CHAR(1), formato_rubro INT)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(20), nombre VARCHAR(100))',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(20), vigencia VARCHAR(4), nombre VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), codigo_subprograma VARCHAR(20))',
            'CREATE TABLE plan_inscripcion_proyectos (vigencia INT, banco_proyecto_id INT)',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(20), pdt_id INT)',
            'CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT)',
            'CREATE TABLE plan_indicativo_det_metas (plan_id INT, indicador VARCHAR(20), codigo VARCHAR(20), nombre VARCHAR(200))',
            'CREATE TABLE comprobante_det (cuenta VARCHAR(20), detalle VARCHAR(200), valdebito DOUBLE, valcredito DOUBLE, tipo_comp INT, numerotipo DOUBLE, conciliacion_cierre INT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200))',
            'CREATE TABLE tesoegresos_multicuentas (id_egreso INT, tercero VARCHAR(20), cuentabanco VARCHAR(30), banco VARCHAR(20), valor DOUBLE)',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)',
            'CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))',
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
