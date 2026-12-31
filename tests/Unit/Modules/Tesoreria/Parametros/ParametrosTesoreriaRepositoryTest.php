<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Parametros;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\Parametros\AjustesRecibo;
use Modules\Tesoreria\Parametros\Caja;
use Modules\Tesoreria\Parametros\CajaRepository;
use Modules\Tesoreria\Parametros\InvalidParametrosTesoreria;
use Modules\Tesoreria\Parametros\ParametrosTesoreria;
use Modules\Tesoreria\Parametros\ParametrosTesoreriaRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The settings are saved in a throwaway database with the columns of the
 * production tables, under a strict SQL mode, so the insert of an empty
 * `tesoparametros` gives every NOT NULL column.
 */
final class ParametrosTesoreriaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private const array SCHEMA = [
        'CREATE TABLE auditoria (id bigint(20) NOT NULL AUTO_INCREMENT, modulo_id int(11) NOT NULL, opcion_id int(11) NOT NULL, usuario_id int(11) NOT NULL, accion enum(\'crear\',\'editar\',\'anular\',\'eliminar\',\'reversar\',\'reflejar\',\'exportar\') DEFAULT NULL, ip varchar(100) NOT NULL, nombre_funcion varchar(300) DEFAULT NULL, fecha datetime NOT NULL DEFAULT current_timestamp(), consecutivo text NOT NULL, detalle text NOT NULL, PRIMARY KEY (id)) DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE cuentasnicsp (cuenta varchar(20) NOT NULL, nombre varchar(400) NOT NULL, naturaleza varchar(10) NOT NULL, centrocosto varchar(1) NOT NULL, tercero varchar(1) NOT NULL, tipo varchar(10) NOT NULL, estado varchar(1) NOT NULL, PRIMARY KEY (cuenta)) DEFAULT CHARSET=latin1',
        'CREATE TABLE dominios (valor_inicial varchar(20) DEFAULT NULL, valor_final varchar(20) DEFAULT NULL, descripcion_valor varchar(100) DEFAULT NULL, nombre_dominio varchar(100) NOT NULL, tipo varchar(10) DEFAULT NULL, descripcion_dominio varchar(200) DEFAULT NULL) DEFAULT CHARSET=latin1',
        'CREATE TABLE terceros (id_tercero int(11) NOT NULL AUTO_INCREMENT, nombre1 varchar(50) NOT NULL, nombre2 varchar(50) NOT NULL, apellido1 varchar(50) NOT NULL, apellido2 varchar(50) NOT NULL, razonsocial varchar(200) NOT NULL, tipodoc int(11) NOT NULL, persona int(11) NOT NULL DEFAULT 2, cedulanit varchar(50) NOT NULL, estado varchar(1) NOT NULL, PRIMARY KEY (id_tercero)) DEFAULT CHARSET=utf8',
        'CREATE TABLE teso_cajas (id int(11) NOT NULL AUTO_INCREMENT, nombre varchar(100) NOT NULL, cuenta varchar(30) NOT NULL, principal tinyint(1) NOT NULL DEFAULT 0, estado enum(\'S\',\'N\') NOT NULL DEFAULT \'S\', PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
        'CREATE TABLE tesoparametros (id int(20) NOT NULL AUTO_INCREMENT, cc_terorero varchar(20) NOT NULL, age_prespred varchar(2) NOT NULL, estado varchar(1) NOT NULL, nombreteso varchar(200) NOT NULL, cuentatraslado varchar(30) NOT NULL, tmindustria double NOT NULL, bomberil varchar(60) NOT NULL, impbeneficiario varchar(60) NOT NULL, interespredial varchar(60) NOT NULL, cuentacaja varchar(30) NOT NULL, conta_pago varchar(10) NOT NULL, imptesorero varchar(10) NOT NULL, impalcalde varchar(10) NOT NULL, cuotas varchar(20) DEFAULT NULL, desindustria enum(\'S\',\'N\') NOT NULL, desavisos enum(\'S\',\'N\') NOT NULL, desbomberil enum(\'S\',\'N\') NOT NULL, intindustria enum(\'S\',\'N\') NOT NULL, intavisos enum(\'S\',\'N\') NOT NULL, intbomberil enum(\'S\',\'N\') NOT NULL, cuentapuente varchar(10) NOT NULL, cuentacajamenor varchar(10) NOT NULL, notabancariarp varchar(10) NOT NULL, cobro_ambiental varchar(10) NOT NULL, cobro_bomberil int(4) NOT NULL, actreondeoica enum(\'S\',\'N\') NOT NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    ];

    public function test_it_loads_the_stored_settings_with_the_primary_box_first(): void
    {
        $con = $this->database();

        $settings = (new ParametrosTesoreriaRepository($con))->load();

        $this->assertSame(['40341725', 'ROJAS CANTOR BLEIDY', '1', '570508001', '539595002', '240720003'], [
            $settings->treasurer, $settings->treasurerName, $settings->withholdingsPostedIn,
            $settings->transferAccount, $settings->thousandsAccount, $settings->bridgeAccount,
        ]);
        $this->assertEquals([
            new Caja(2, 'Caja principal', '110505001', true, true, 'CAJA GENERAL'),
            new Caja(1, 'Caja antigua', '110505009', false, false, ''),
        ], $settings->cashBoxes);
    }

    public function test_saving_updates_only_the_columns_of_the_screen_and_copies_the_primary_box_account(): void
    {
        $con = $this->database();
        $this->seedPerson($con, '52000111', 'ANA', 'MARIA', 'PEREZ', 'GOMEZ');

        $saved = (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input([
            'treasurer' => '52000111',
            'withholdings_posted_in' => '2',
            'transfer_account' => '570508002',
            'bridge_account' => '240720004',
            'cash_boxes' => $this->boxes(
                ['id' => 2, 'name' => 'Caja principal', 'account' => '110505001', 'is_primary' => false, 'is_active' => true],
                ['id' => 1, 'name' => 'Caja antigua', 'account' => '110505009', 'is_primary' => false, 'is_active' => false],
                ['id' => null, 'name' => 'Caja sede norte', 'account' => '110505002', 'is_primary' => true, 'is_active' => true],
            ),
        ])));

        $this->assertSame('ANA MARIA PEREZ GOMEZ', $saved->treasurerName);
        $this->assertSame(
            [['1', '52000111', 'ANA MARIA PEREZ GOMEZ', '2', '570508002', '240720004', '110505002', '12345', 'S', 'finalincentivo', 'S', '120505', 'S']],
            $this->rows($con, 'SELECT id, cc_terorero, nombreteso, conta_pago, cuentatraslado, cuentapuente, cuentacaja, tmindustria, bomberil, interespredial, desindustria, cuentacajamenor, notabancariarp FROM tesoparametros'),
        );
        $this->assertSame(
            [['1', 'Caja antigua', '110505009', '0', 'N'], ['2', 'Caja principal', '110505001', '0', 'S'], ['3', 'Caja sede norte', '110505002', '1', 'S']],
            $this->rows($con, 'SELECT id, nombre, cuenta, principal, estado FROM teso_cajas ORDER BY id'),
        );
        $this->assertSame('Caja sede norte', $saved->primaryCashBox()?->name);
    }

    public function test_the_transfer_and_thousands_accounts_are_written_to_their_domains(): void
    {
        $con = $this->database();

        (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input(['transfer_account' => '570508002', 'thousands_account' => '539595003'])));

        // Every row of a name is updated, as the legacy screen did; the thousands account also takes its name.
        $this->assertSame(
            [['570508002', '', 'CUENTA_TRASLADO'], ['539595003', 'REDONDEO NUEVO', 'CUENTA_MILES'], ['539595003', 'REDONDEO NUEVO', 'CUENTA_MILES']],
            $this->rows($con, "SELECT valor_inicial, descripcion_valor, nombre_dominio FROM dominios WHERE nombre_dominio IN ('CUENTA_TRASLADO', 'CUENTA_MILES') ORDER BY nombre_dominio DESC"),
        );
    }

    public function test_a_missing_domain_is_inserted(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'CUENTA_TRASLADO'");

        (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input()));

        $this->assertSame([['570508001', '', 'TRASLADOS BANCARIOS']], $this->rows($con, "SELECT valor_inicial, descripcion_valor, descripcion_dominio FROM dominios WHERE nombre_dominio = 'CUENTA_TRASLADO'"));
    }

    public function test_an_empty_table_gets_one_row_with_every_column(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tesoparametros');

        (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input()));

        $this->assertSame(
            [['1', 'S', '40341725', '110505001', '0', 'N', '']],
            $this->rows($con, 'SELECT id, estado, cc_terorero, cuentacaja, tmindustria, desindustria, cuentacajamenor FROM tesoparametros'),
        );
    }

    public function test_a_company_treasurer_takes_the_company_name(): void
    {
        $con = $this->database();
        $this->insert($con, 'terceros', ['nombre1' => '', 'nombre2' => '', 'apellido1' => '', 'apellido2' => '', 'razonsocial' => 'TESORERIA SAS', 'tipodoc' => 31, 'persona' => 1, 'cedulanit' => '900100', 'estado' => 'S']);

        $saved = (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input(['treasurer' => '900100'])));

        $this->assertSame('TESORERIA SAS', $saved->treasurerName);
    }

    public function test_a_treasurer_missing_from_terceros_keeps_the_stored_name_only_while_unchanged(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM terceros');
        $repository = new ParametrosTesoreriaRepository($con);

        $this->assertSame('ROJAS CANTOR BLEIDY', $repository->save(ParametrosTesoreria::fromInput($this->input()))->treasurerName);

        $this->expectExceptionMessage('El tesorero 777 no es un tercero activo.');
        $repository->save(ParametrosTesoreria::fromInput($this->input(['treasurer' => '777'])));
    }

    public function test_an_empty_treasurer_has_no_name(): void
    {
        $con = $this->database();

        $this->assertSame('', (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input(['treasurer' => ''])))->treasurerName);
    }

    public function test_an_active_box_needs_an_active_auxiliary_account(): void
    {
        $con = $this->database();
        $repository = new ParametrosTesoreriaRepository($con);

        foreach (['1105' => 'mayor', '110599' => 'inactive', '999999' => 'missing'] as $account => $case) {
            try {
                $repository->save(ParametrosTesoreria::fromInput($this->input(['cash_boxes' => $this->boxes(
                    ['id' => 2, 'name' => 'Caja principal', 'account' => $account, 'is_primary' => true, 'is_active' => true],
                    ['id' => 1, 'name' => 'Caja antigua', 'account' => '110505009', 'is_primary' => false, 'is_active' => false],
                )])));
                $this->fail("A {$case} account was accepted.");
            } catch (InvalidParametrosTesoreria $e) {
                $this->assertSame("La cuenta {$account} de la caja Caja principal no es una cuenta auxiliar activa del plan de cuentas.", $e->getMessage());
            }
        }
        $this->assertSame([['110505001']], $this->rows($con, 'SELECT cuentacaja FROM tesoparametros'), 'Nothing was written.');
    }

    public function test_boxes_changed_since_the_screen_read_them_are_refused(): void
    {
        $con = $this->database();
        $repository = new ParametrosTesoreriaRepository($con);
        $primary = ['id' => 2, 'name' => 'Caja principal', 'account' => '110505001', 'is_primary' => true, 'is_active' => true];
        $old = ['id' => 1, 'name' => 'Caja antigua', 'account' => '110505009', 'is_primary' => false, 'is_active' => false];

        foreach ([
            'a stored box left out' => [$primary],
            'an unknown id' => [$primary, $old, ['id' => 9, 'name' => 'Otra', 'account' => '110505002', 'is_primary' => false, 'is_active' => true]],
            'an id twice' => [$primary, $old, [...$old, 'name' => 'Copia', 'account' => '110505002']],
        ] as $case => $boxes) {
            try {
                $repository->save(ParametrosTesoreria::fromInput($this->input(['cash_boxes' => $this->boxes(...$boxes)])));
                $this->fail("The boxes with {$case} were accepted.");
            } catch (InvalidParametrosTesoreria $e) {
                $this->assertSame('Las cajas cambiaron desde que abrió la pantalla; recárguela y guarde de nuevo.', $e->getMessage(), $case);
            }
        }
    }

    public function test_a_failed_save_writes_nothing(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE auditoria');

        try {
            (new ParametrosTesoreriaRepository($con))->save(
                ParametrosTesoreria::fromInput($this->input(['bridge_account' => '240720004'])),
                new AuditContext(13, 215, 7, '10.0.0.1', '2026-12-11 09:00:00'),
            );
            $this->fail('The save did not fail.');
        } catch (\RuntimeException) {
        }

        $this->assertSame([['240720003']], $this->rows($con, 'SELECT cuentapuente FROM tesoparametros'));
    }

    public function test_the_save_is_audited_with_the_boxes(): void
    {
        $con = $this->database();

        (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input()), new AuditContext(13, 215, 7, '10.0.0.1', '2026-12-11 09:00:00'));

        $row = Query::select($con, 'SELECT modulo_id, opcion_id, accion, nombre_funcion, consecutivo, detalle FROM auditoria')[0];
        $this->assertSame(['13', '215', 'editar', 'Parámetros de tesorería', '1'], [(string) $row['modulo_id'], (string) $row['opcion_id'], $row['accion'], $row['nombre_funcion'], $row['consecutivo']]);
        $detail = json_decode((string) $row['detalle'], true);
        $this->assertContains('Tesorero|40341725 - BLEIDY ROJAS CANTOR', $detail['cabecera']);
        $this->assertContains('Contabiliza retenciones|Cuentas por pagar', $detail['cabecera']);
        $this->assertSame(['Caja principal|110505001 - CAJA GENERAL|Sí|Activa', 'Caja antigua|110505009|No|Inactiva'], $detail['detalle']['contenido']);
    }

    public function test_the_receipt_adjustments_are_saved_read_and_audited(): void
    {
        $con = $this->database();
        $this->income($con);

        $saved = (new ParametrosTesoreriaRepository($con))->save(
            ParametrosTesoreria::fromInput($this->input(['short_account' => '539595003', 'short_limit' => '1000.50', 'excess_income' => '109', 'credit_account' => '110505002'])),
            new AuditContext(13, 215, 7, '10.0.0.1', '2026-12-11 09:00:00'),
        );

        $this->assertEquals(new AjustesRecibo('539595003', 1000.5, '109', '110505002'), $saved->receiptAdjustments);
        $this->assertEquals($saved->receiptAdjustments, AjustesRecibo::load($con));
        $detail = json_decode((string) Query::select($con, 'SELECT detalle FROM auditoria')[0]['detalle'], true)['cabecera'];
        foreach (['Cuenta menor valor pagado|539595003 - REDONDEO NUEVO', 'Tope menor valor pagado|1,000.50', 'Ingreso mayor valor pagado|109 - MAYOR VALOR', 'Cuenta saldos a favor|110505002 - CAJA SEDE NORTE'] as $line) {
            $this->assertContains($line, $detail);
        }

        $cleared = (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input()));
        $this->assertEquals(new AjustesRecibo(), $cleared->receiptAdjustments, 'Se pueden dejar vacíos.');
    }

    public function test_receipt_adjustments_that_could_not_be_posted_are_refused(): void
    {
        $con = $this->database();
        $this->income($con);
        $con->query("UPDATE conceptoscontables_det SET debito = 'S'");

        foreach ([
            'hacen falta la cuenta y el tope' => ['short_account' => '539595003'],
            'complete los dos' => ['short_limit' => '500'],
            'no es un valor válido' => ['short_account' => '539595003', 'short_limit' => '1,000'],
            'La cuenta 1105 del menor valor pagado no es una cuenta auxiliar activa' => ['short_account' => '1105', 'short_limit' => '500'],
            'La cuenta 110599 de los saldos a favor no es una cuenta auxiliar activa' => ['credit_account' => '110599'],
            'El ingreso del mayor valor pagado no se puede usar. ' => ['excess_income' => '109'],
        ] as $message => $change) {
            try {
                (new ParametrosTesoreriaRepository($con))->save(ParametrosTesoreria::fromInput($this->input($change)));
                $this->fail("Se guardó: {$message}");
            } catch (InvalidParametrosTesoreria $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
        $this->assertSame([], $this->rows($con, "SELECT valor_inicial FROM dominios WHERE nombre_dominio LIKE 'RECIBO%'"));
    }

    /** El ingreso 109, sin rubro, con la cuenta crédito de su concepto. */
    private function income(mysqli $con): void
    {
        foreach ([
            'CREATE TABLE tesoingresos (codigo VARCHAR(4), nombre VARCHAR(200), estado VARCHAR(1), is_tercero INT, is_cuenta INT)',
            "CREATE TABLE tesoingresos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4), concepto VARCHAR(4), porcentaje VARCHAR(5), cuentapres VARCHAR(40), cuenta_clasificadora VARCHAR(50) NOT NULL DEFAULT '', fuente VARCHAR(30) NOT NULL DEFAULT '', seccion VARCHAR(5) NOT NULL DEFAULT '', vigencia VARCHAR(4), estado VARCHAR(1))",
            'CREATE TABLE tesoingresos_fuentes (codigo VARCHAR(4), fuente VARCHAR(30), estado VARCHAR(1))',
            'CREATE TABLE cuentasingresosccpetseleccionadas (codigo VARCHAR(100))',
            'CREATE TABLE ccpetprogramarclasificadores (cuenta VARCHAR(30), clasificadores VARCHAR(100))',
            'CREATE TABLE conceptoscontables_det (codigo VARCHAR(5), tipo VARCHAR(2), tipocuenta VARCHAR(3), cuenta VARCHAR(10), cc VARCHAR(2), debito VARCHAR(1), credito VARCHAR(1), estado VARCHAR(1), modulo VARCHAR(2), fechainicial DATE)',
            "INSERT INTO tesoingresos VALUES ('109', 'MAYOR VALOR', 'S', 0, 0)",
            "INSERT INTO tesoingresos_det (codigo, concepto, porcentaje, cuentapres, vigencia, estado) VALUES ('109', '117', '100', '', '2026', 'S')",
            "INSERT INTO conceptoscontables_det VALUES ('117', 'C', 'N', '480825001', '01', 'N', 'S', 'S', '4', '2025-01-01')",
        ] as $sql) {
            $con->query($sql);
        }
    }

    public function test_the_receipt_reads_the_active_boxes_and_the_name_of_an_account(): void
    {
        $con = $this->database();
        $boxes = new CajaRepository($con);

        $this->assertSame(['Caja principal'], array_map(fn (Caja $cashBox): string => $cashBox->name, $boxes->active()));
        $this->assertNull($boxes->findActive(1));
        $this->assertSame('110505001', $boxes->findActive(2)?->account);
        $this->assertSame('Caja antigua', $boxes->nameByAccount('110505009'));
        $this->assertSame('', $boxes->nameByAccount(''));
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        foreach (self::SCHEMA as $sql) {
            $con->query($sql);
        }

        $this->insert($con, 'tesoparametros', [
            'id' => 1, 'cc_terorero' => '40341725', 'age_prespred' => '', 'estado' => 'S', 'nombreteso' => 'ROJAS CANTOR BLEIDY', 'cuentatraslado' => '570508001',
            'tmindustria' => 12345, 'bomberil' => 'S', 'impbeneficiario' => 'S', 'interespredial' => 'finalincentivo', 'cuentacaja' => '110505001', 'conta_pago' => '1',
            'imptesorero' => 'S', 'impalcalde' => 'S', 'desindustria' => 'S', 'desavisos' => 'S', 'desbomberil' => 'S', 'intindustria' => 'S', 'intavisos' => 'S',
            'intbomberil' => 'S', 'cuentapuente' => '240720003', 'cuentacajamenor' => '120505', 'notabancariarp' => 'S', 'cobro_ambiental' => 'S', 'cobro_bomberil' => 2020, 'actreondeoica' => 'S',
        ]);
        $this->insert($con, 'dominios', ['valor_inicial' => '570508001', 'nombre_dominio' => 'CUENTA_TRASLADO', 'descripcion_dominio' => 'TRASLADOS BANCARIOS']);
        $this->insert($con, 'dominios', ['valor_inicial' => '539595002', 'descripcion_valor' => 'REDONDEO A MIL', 'nombre_dominio' => 'CUENTA_MILES']);
        $this->insert($con, 'dominios', ['valor_inicial' => '539595001', 'descripcion_valor' => 'ANTIGUA', 'nombre_dominio' => 'CUENTA_MILES']);
        foreach ([
            ['1105', 'CAJA', 'Mayor', 'S'],
            ['110505001', 'CAJA GENERAL', 'Auxiliar', 'S'],
            ['110505002', 'CAJA SEDE NORTE', 'Auxiliar', 'S'],
            ['110599', 'CAJA CERRADA', 'Auxiliar', 'N'],
            ['539595003', 'REDONDEO NUEVO', 'Auxiliar', 'S'],
        ] as [$account, $name, $type, $status]) {
            $this->insert($con, 'cuentasnicsp', ['cuenta' => $account, 'nombre' => $name, 'naturaleza' => 'D', 'centrocosto' => 'N', 'tercero' => 'N', 'tipo' => $type, 'estado' => $status]);
        }
        $this->seedPerson($con, '40341725', 'BLEIDY', '', 'ROJAS', 'CANTOR');
        $this->insert($con, 'teso_cajas', ['id' => 1, 'nombre' => 'Caja antigua', 'cuenta' => '110505009', 'principal' => 0, 'estado' => 'N']);
        $this->insert($con, 'teso_cajas', ['id' => 2, 'nombre' => 'Caja principal', 'cuenta' => '110505001', 'principal' => 1, 'estado' => 'S']);

        return $con;
    }

    private function seedPerson(mysqli $con, string $document, string $name1, string $name2, string $surname1, string $surname2): void
    {
        $this->insert($con, 'terceros', ['nombre1' => $name1, 'nombre2' => $name2, 'apellido1' => $surname1, 'apellido2' => $surname2, 'razonsocial' => '', 'tipodoc' => 13, 'cedulanit' => $document, 'estado' => 'S']);
    }

    /**
     * What the screen posts when nothing is changed.
     *
     * @param  array<string, string>  $change
     * @return array<string, string>
     */
    private function input(array $change = []): array
    {
        return [
            'treasurer' => '40341725',
            'withholdings_posted_in' => '1',
            'transfer_account' => '570508001',
            'thousands_account' => '539595002',
            'bridge_account' => '240720003',
            'cash_boxes' => $this->boxes(
                ['id' => 2, 'name' => 'Caja principal', 'account' => '110505001', 'is_primary' => true, 'is_active' => true],
                ['id' => 1, 'name' => 'Caja antigua', 'account' => '110505009', 'is_primary' => false, 'is_active' => false],
            ),
            ...$change,
        ];
    }

    /**
     * @param  array<string, mixed>  ...$boxes
     */
    private function boxes(array ...$boxes): string
    {
        return json_encode($boxes, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, int|string>  $values
     */
    private function insert(mysqli $con, string $table, array $values): void
    {
        Query::execute(
            $con,
            "INSERT INTO {$table} (".implode(', ', array_keys($values)).') VALUES ('.implode(', ', array_fill(0, count($values), '?')).')',
            array_map('strval', array_values($values)),
        );
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map(fn (mixed $value): string => (string) $value, array_values($row)), Query::select($con, $sql));
    }
}
