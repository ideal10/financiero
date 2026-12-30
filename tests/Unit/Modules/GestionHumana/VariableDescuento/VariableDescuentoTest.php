<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariableDescuento;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\VariableDescuento\VariableDescuento;
use Modules\GestionHumana\VariableDescuento\VariableDescuentoRecorder;
use Modules\GestionHumana\VariableDescuento\VariableDescuentoRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;
use Tests\Unit\RunsMigration;

final class VariableDescuentoTest extends TestCase
{
    use CatalogoNominaTables;
    use RunsMigration;

    private const array CUENTA = ['fecha' => '2026-01-01', 'cuenta' => '242407001', 'naturaleza' => 'C'];

    /** El 10 es el código de un medio de pago sin situación de fondos. */
    public function test_crear_salta_los_codigos_de_los_medios_de_pago_y_audita_todo(): void
    {
        $con = $this->descuentosDatabase();

        $this->assertSame('11', $this->recorder()->crear($this->variable(), $this->auditoria()));

        $this->assertSame(['11', 'BANCO POPULAR', '860', 'S', 'L'], $con->query("SELECT * FROM humvariablesretenciones WHERE codigo = '11'")->fetch_row());
        $this->assertSame([['11', 'R', 'N', '242407001', 'N', 'S', 'S', '2', '2026-01-01']], $con->query("SELECT codigo, tipo, tipocuenta, cuenta, debito, credito, estado, modulo, fechainicial FROM humvariablesretenciones_det WHERE codigo = '11'")->fetch_all());
        $this->assertSame(['crear 11', 'Código|11', 'Nombre|BANCO POPULAR', 'Clase|Libranza', 'Tercero|860', '2026-01-01|242407001|Crédito'], $this->auditado($con));
    }

    /** La 09 tiene un tercero inactivo y una cuenta sin fecha: no impiden corregir el nombre. */
    public function test_editar_el_nombre_conserva_lo_antiguo(): void
    {
        $con = $this->descuentosDatabase();
        $cuentas = [['fecha' => '', 'cuenta' => '242499', 'naturaleza' => 'C']];

        $this->assertFalse($this->recorder()->editar('09', $this->variable(['nombre' => 'CONGENTE', 'beneficiario' => '903', 'cuentas' => $cuentas]), $this->auditoria()));
        $this->assertTrue($this->recorder()->editar('09', $this->variable(['nombre' => 'CONGENTE LTDA', 'beneficiario' => '903', 'cuentas' => $cuentas]), $this->auditoria()));

        $this->assertSame([['25', '0000-00-00']], $con->query("SELECT id_det, fechainicial FROM humvariablesretenciones_det WHERE codigo = '09'")->fetch_all());
        $this->assertSame(['editar 09', 'Variable de descuento|09 - CONGENTE', 'Nombre|CONGENTE → CONGENTE LTDA'], $this->auditado($con));
    }

    public function test_agregar_una_cuenta_no_toca_la_que_estaba(): void
    {
        $con = $this->descuentosDatabase();
        $antes = ['fecha' => '2025-01-01', 'cuenta' => '242407001', 'naturaleza' => 'C'];

        $this->recorder()->editar('01', $this->variable(['nombre' => 'SINDICATO', 'cuentas' => [self::CUENTA, $antes]]), $this->auditoria());
        $this->assertSame([['19', '2025-01-01'], ['26', '2026-01-01']], $con->query("SELECT id_det, fechainicial FROM humvariablesretenciones_det WHERE codigo = '01' ORDER BY id_det")->fetch_all());

        $this->recorder()->editar('01', $this->variable(['nombre' => 'SINDICATO', 'cuentas' => [self::CUENTA]]), $this->auditoria());
        $this->assertSame([['26']], $con->query("SELECT id_det FROM humvariablesretenciones_det WHERE codigo = '01'")->fetch_all());
        $this->assertSame([
            'editar 01', 'Variable de descuento|01 - SINDICATO', 'Agregada|2026-01-01|242407001|Crédito',
            'editar 01', 'Variable de descuento|01 - SINDICATO', 'Eliminada|2025-01-01|242407001|Crédito',
        ], $this->auditado($con));
    }

    /** Las que venían de antes no tienen clase hasta que la entidad la escoge. */
    public function test_la_migracion_clasifica_solo_las_que_lo_dicen_en_el_nombre(): void
    {
        $con = $this->descuentosDatabase();
        $con->query("ALTER TABLE humvariablesretenciones DROP COLUMN clase");
        $con->query("INSERT INTO humvariablesretenciones VALUES ('02', 'DESCUENTOS BANCOLOMBIA', '860', 'S'), ('08', 'EMBARGOS JUDICIALES', '860', 'S'), ('11', 'Libranza Banco', '860', 'S')");
        $this->migrate($con, '2026_12_30_000158_add_clase_humvariablesretenciones');
        $con->query("UPDATE humvariablesretenciones SET clase = 'O' WHERE codigo = '11'");
        $this->migrate($con, '2026_12_30_000158_add_clase_humvariablesretenciones');

        $this->assertSame([['01', ''], ['02', ''], ['08', 'E'], ['09', ''], ['11', 'O']], $con->query('SELECT codigo, clase FROM humvariablesretenciones ORDER BY codigo')->fetch_all());
    }

    /** El egreso de una nómina ya liquidada se busca por el tercero de la variable. */
    public function test_el_tercero_no_cambia_si_ya_se_desconto(): void
    {
        $con = $this->descuentosDatabase();
        $this->recorder()->editar('09', $this->variable(['nombre' => 'CONGENTE']), $this->auditoria());
        $this->assertSame(['860'], $con->query("SELECT beneficiario FROM humvariablesretenciones WHERE codigo = '09'")->fetch_row());

        $this->expectExceptionObject(new InvalidParametroNomina(VariableDescuentoRecorder::TERCERO_FIJO));
        $this->recorder()->editar('01', $this->variable(['nombre' => 'SINDICATO', 'beneficiario' => '901']), $this->auditoria());
    }

    /** El descuento 3 es del medio de pago 9, no de la variable 09. */
    public function test_no_se_inactiva_con_cuotas_sin_pagar(): void
    {
        $con = $this->descuentosDatabase();
        $this->recorder()->cambiarEstado('09', false, $this->auditoria());
        $this->assertSame([['09']], $con->query("SELECT codigo FROM humvariablesretenciones WHERE estado = 'N'")->fetch_all());
        $this->assertSame(['anular 09', 'Variable de descuento|09 - CONGENTE', 'Estado|Activa → Inactiva'], $this->auditado($con));

        $this->expectExceptionObject(new InvalidParametroNomina('No se puede inactivar: un descuento de empleado tiene cuotas sin pagar.'));
        $this->recorder()->cambiarEstado('01', false, $this->auditoria());
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('rechazadas')]
    public function test_lo_que_no_se_puede_guardar_no_escribe_nada(array $cambios, string $campo, string $mensaje): void
    {
        $con = $this->descuentosDatabase();

        try {
            $this->recorder()->crear($this->variable($cambios), $this->auditoria());
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
        $this->assertSame([2, 2, 0], [$con->query('SELECT 1 FROM humvariablesretenciones')->num_rows, $con->query('SELECT 1 FROM humvariablesretenciones_det')->num_rows, $con->query('SELECT 1 FROM auditoria')->num_rows]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function rechazadas(): iterable
    {
        yield 'sin nombre' => [['nombre' => ' '], 'nombre', 'Escriba el nombre.'];
        yield 'nombre repetido' => [['nombre' => 'sindicato'], 'nombre', 'Ya existe una variable de descuento con ese nombre.'];
        yield 'sin clase' => [['clase' => ''], 'clase', 'Escoja si es una libranza, un embargo u otro descuento.'];
        yield 'sin tercero' => [['beneficiario' => ''], 'beneficiario', 'Escoja el tercero al que se le paga.'];
        yield 'tercero inactivo' => [['beneficiario' => '903'], 'beneficiario', 'El tercero no existe o está inactivo.'];
        yield 'sin cuentas' => [['cuentas' => []], 'cuentas', 'Agregue al menos una cuenta crédito: con ella se contabiliza el descuento.'];
        yield 'solo débito' => [['cuentas' => [['naturaleza' => 'D'] + self::CUENTA]], 'cuentas', 'Agregue al menos una cuenta crédito: con ella se contabiliza el descuento.'];
        yield 'fila sin cuenta' => [['cuentas' => [['cuenta' => ''] + self::CUENTA]], 'cuentas', 'Escoja la cuenta contable de cada fila.'];
        yield 'fila sin fecha' => [['cuentas' => [['fecha' => ''] + self::CUENTA]], 'cuentas', 'Cuenta 242407001: escriba desde qué fecha se usa.'];
        yield 'fecha que no existe' => [['cuentas' => [['fecha' => '2026-02-30'] + self::CUENTA]], 'cuentas', 'Cuenta 242407001: la fecha no es válida.'];
        yield 'fecha con SQL' => [['cuentas' => [['fecha' => "2026-01-01' OR 1"] + self::CUENTA]], 'cuentas', 'Cuenta 242407001: la fecha no es válida.'];
        yield 'cuenta repetida' => [['cuentas' => [self::CUENTA, self::CUENTA]], 'cuentas', 'La cuenta 242407001 está repetida con la misma fecha y el mismo tipo.'];
        yield 'cuenta mayor' => [['cuentas' => [['cuenta' => '242407'] + self::CUENTA]], 'cuentas', 'La cuenta 242407 no existe, está inactiva o no es auxiliar.'];
    }

    /** Con dos cuentas crédito, la nómina toma la de fecha más antigua. */
    public function test_buscar_muestra_la_cuenta_que_usa_la_nomina(): void
    {
        $con = $this->descuentosDatabase();
        $con->query("INSERT INTO humvariablesretenciones_det (codigo, tipo, tipocuenta, cuenta, debito, credito, estado, modulo, fechainicial) VALUES ('01', 'R', 'N', '999', 'N', 'S', 'S', '2', '2026-06-01')");
        $repository = new VariableDescuentoRepository($this->throwawayConnection());

        $this->assertSame([[
            'id' => 1, 'codigo' => '01', 'nombre' => 'SINDICATO', 'clase' => 'Libranza', 'tercero' => ['code' => '860', 'name' => 'ALCALDIA'], 'cuenta' => ['code' => '242407001', 'name' => 'LIBRANZAS'], 'estado' => 'S',
        ]], $repository->buscar('sindi', 'S'));
        $this->assertSame(['01', '09'], array_column($repository->buscar(), 'codigo'));
        $this->assertSame([], $repository->buscar('%'));
        $this->assertSame([['fecha' => '', 'cuenta' => ['code' => '242499', 'name' => ''], 'naturaleza' => 'C']], $repository->formulario($repository->encontrar('09'))['cuentas']);
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function variable(array $cambios = []): VariableDescuento
    {
        $entrada = $cambios + ['nombre' => 'BANCO POPULAR', 'clase' => 'L', 'beneficiario' => '860', 'cuentas' => [self::CUENTA]];

        return VariableDescuento::fromInput(['cuentas' => json_encode($entrada['cuentas'])] + $entrada);
    }

    private function recorder(): VariableDescuentoRecorder
    {
        return new VariableDescuentoRecorder($this->throwawayConnection());
    }

    /** Variables 01 (ya descontada y con cuotas pendientes) y 09 (con datos antiguos), y el medio de pago 10. */
    private function descuentosDatabase(): mysqli
    {
        $con = $this->catalogoDatabase();
        $con->query("SET SESSION sql_mode = ''");
        foreach ([
            'CREATE TABLE humvariablesretenciones (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, beneficiario VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, clase VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            "INSERT INTO humvariablesretenciones VALUES ('01', 'SINDICATO', '860', 'S', 'L'), ('09', 'CONGENTE', '903', 'S', 'L')",
            'CREATE TABLE humvariablesretenciones_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, tipocuenta VARCHAR(3) NOT NULL, cuenta VARCHAR(10) NOT NULL, debito VARCHAR(1) NOT NULL, credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(2) NOT NULL, fechainicial DATE NOT NULL) ENGINE=InnoDB',
            "INSERT INTO humvariablesretenciones_det VALUES (19, '01', 'R', 'N', '242407001', 'N', 'S', 'S', '2', '2025-01-01'), (25, '09', 'R', 'N', '242499', 'N', 'S', 'S', '2', '0000-00-00')",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO cuentasnicsp VALUES ('242407', 'LIBRANZAS', 'Mayor', 'S'), ('242407001', 'LIBRANZAS', 'Auxiliar', 'S')",
            'CREATE TABLE tesomediodepagossf (id INT NOT NULL PRIMARY KEY)',
            'INSERT INTO tesomediodepagossf VALUES (1), (9), (10)',
            "CREATE TABLE humretenempleados (id INT NOT NULL PRIMARY KEY, id_retencion VARCHAR(4) NOT NULL, modo_pago ENUM('CSF','SSF') NOT NULL, estado VARCHAR(1) NOT NULL)",
            "INSERT INTO humretenempleados VALUES (1, '01', 'CSF', 'S'), (2, '09', 'CSF', 'P'), (3, '9', 'SSF', 'S')",
            'CREATE TABLE humnomina_det_desc (id INT NOT NULL PRIMARY KEY, tipo_retencion VARCHAR(10) NOT NULL, tipo_descuento VARCHAR(10) NOT NULL, id_descuento INT NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO humnomina_det_desc VALUES (1, '01', 'DE', 1, 'S'), (2, '09', 'DE', 2, 'N')",
            "INSERT INTO terceros VALUES ('901', '1', '', '', '', '', 'OTRO', 'S')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
