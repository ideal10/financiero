<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\ContratoForm;
use Modules\GestionHumana\Contrato\ContratoRecorder;
use Modules\GestionHumana\Contrato\CargoRepository;
use Modules\GestionHumana\Contrato\ContratoRepository;
use Modules\GestionHumana\Contrato\HistorialContrato;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\NovedadContratoRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NovedadContratoRecorderTest extends TestCase
{
    use TablasContrato;

    private const array ASCENSO = ['motivo' => 'ascenso', 'cargo' => '2', 'desde' => '2026-06-16', 'acto' => 'R-15', 'acto_fecha' => '2026-06-10'];

    private const array RENOVACION = ['tipo' => 2, 'fecha_ingreso' => '2026-08-01', 'fecha_terminacion' => '2027-07-31', 'periodo' => 2, 'banco' => '07', 'cuenta' => '222'];

    private Connection $db;

    private NovedadContratoRecorder $novedades;

    /** ANA, trabajadora oficial en el cargo 1 desde el 1 de febrero. */
    private int $id;

    protected function setUp(): void
    {
        $this->db = $this->contratoDatabase();
        $this->novedades = new NovedadContratoRecorder($this->db, '2026-12-30');
        $this->id = $this->crear();
    }

    public function test_un_ascenso_cierra_el_cargo_anterior_y_la_nomina_lee_el_nuevo(): void
    {
        $this->novedades->cambiarCargo($this->id, self::ASCENSO, self::auditoria());

        $this->assertSame([['Conductor', 'Ingreso', '2026-02-01', '2026-06-15', ''], ['Auxiliar', 'Ascenso', '2026-06-16', null, 'R-15']], $this->cargos());
        $this->assertSame([2, 'ACTIVO'], $this->contrato('cargo_id', 'estado'));
        $auditoria = $this->ultimaAuditoria();
        $this->assertSame(['editar', 'Contratos laborales', (string) $this->id], [$auditoria['accion'], $auditoria['nombre_funcion'], $auditoria['consecutivo']]);
        $this->assertSame(['Tercero|10', 'Novedad|Ascenso', 'Cargo nuevo|Auxiliar', 'Desde|2026-06-16', 'Acto administrativo|R-15 del 2026-06-10', 'Cargo|1 → 2'], $auditoria['cabecera']);
    }

    public function test_al_terminar_un_encargo_vuelve_a_su_cargo(): void
    {
        $this->novedades->cambiarCargo($this->id, ['motivo' => 'encargo', 'paga_diferencia' => 'N'] + self::ASCENSO, self::auditoria());
        $this->assertSame('Conductor', $this->historial()['titular']);
        $this->assertSame('Encargo, sin la diferencia salarial', $this->cargos()[1][1]);
        $this->assertContains('Paga la diferencia salarial|No', $this->ultimaAuditoria()['cabecera']);
        // Se le sigue pagando con su cargo.
        $this->assertSame(1, (new CargoRepository($this->db))->todos()[$this->id]->pagado('2026-07-01'));

        $this->novedades->cambiarCargo($this->id, ['motivo' => 'fin_encargo', 'desde' => '2026-09-01'], self::auditoria());

        $this->assertSame(['Conductor', 'Fin del encargo', '2026-09-01', null, ''], $this->cargos()[2]);
        $this->assertSame([1], $this->contrato('cargo_id'));
        $this->assertNull($this->historial()['titular']);
    }

    public function test_se_renueva_varias_veces_con_su_cargo_y_su_documento(): void
    {
        $this->novedades->renovar($this->id, self::RENOVACION, self::auditoria());
        $this->novedades->cambiarCargo($this->id, ['desde' => '2026-09-01'] + self::ASCENSO, self::auditoria());
        $this->novedades->renovar($this->id, ['tipo' => 1, 'fecha_ingreso' => '2026-12-01', 'fecha_terminacion' => ''] + self::RENOVACION, self::auditoria());

        $this->assertSame(['RENOVADO', '222', 2, '2026-02-01 00:00:00'], $this->contrato('estado', 'cuenta', 'cargo_id', 'fecha_inicial'));
        $vigente = (new ContratoRepository($this->db))->vigente($this->id)['fila'];
        $this->assertSame([1, 2, '2026-12-01 00:00:00', '0000-00-00 00:00:00', 2], [(int) $vigente->tipo, (int) $vigente->cargo_id, $vigente->fecha_inicial, $vigente->fecha_final, (int) $vigente->periodo]);
        $this->assertStringContainsString('Cumplir.', $vigente->contrato);
        $this->assertSame([['Contrato inicial', 'Indefinido', '2026-02-01', null], ['Renovación', 'Fijo', '2026-08-01', '2027-07-31'], ['Renovación', 'Indefinido', '2026-12-01', null]], $this->filas());
        $this->assertContains('Fecha de ingreso|2026-08-01 → 2026-12-01', $this->ultimaAuditoria()['cabecera']);
    }

    public function test_deshace_de_la_ultima_a_la_primera_y_el_contrato_queda_como_estaba(): void
    {
        $fotos = [$this->foto()];
        $this->novedades->renovar($this->id, self::RENOVACION, self::auditoria());
        $fotos[] = $this->foto();
        $this->novedades->cambiarCargo($this->id, ['desde' => '2026-09-01'] + self::ASCENSO, self::auditoria());
        $fotos[] = $this->foto();
        $this->novedades->retirar($this->id, ['motivo' => 1, 'fecha' => '2026-12-15'], self::auditoria());
        $this->db->table('hum_contratos_anexos')->insert(['tipo' => 'RENOVADO', 'documento_id' => $this->db->table('hum_contratos_novedades')->min('id'), 'ruta' => 'renovado.pdf']);

        foreach ([['Retiro', 2], ['Ascenso', 1], ['Renovación', 0]] as [$nombre, $foto]) {
            $this->assertSame($nombre, $this->novedades->deshacer($this->id, self::auditoria()));
            $actual = $this->foto();
            unset($actual['campos']['Contrato firmado'], $fotos[$foto]['campos']['Contrato firmado']);
            $this->assertSame($fotos[$foto], $actual, $nombre);
        }
        $this->assertSame([0, 0, 0, 1], [$this->cuantos('hum_contratos_novedades'), $this->cuantos('hum_contratos_renovacion'), $this->cuantos('hum_contratos_anexos'), $this->cuantos('hum_contratos_cargos')]);
        $auditoria = $this->ultimaAuditoria();
        $this->assertSame('reversar', $auditoria['accion']);
        $this->assertContains('Se deshizo|Renovación', $auditoria['cabecera']);
        $this->assertContains('Cuenta bancaria|222 → 111', $auditoria['cabecera']);

        $this->expectExceptionMessage('no tiene novedades');
        $this->novedades->deshacer($this->id, self::auditoria());
    }

    public function test_no_se_deshace_lo_que_ya_uso_una_nomina(): void
    {
        $this->preliquidar();
        $this->novedades->cambiarCargo($this->id, self::ASCENSO, self::auditoria());
        $this->assertSame('', $this->historial()['ultima']['bloqueo'], 'La preliquidación es anterior.');

        $numero = $this->preliquidar();
        $this->assertSame("Ya la usó la preliquidación $numero, de 12/2026.", $this->historial()['ultima']['bloqueo']);
        try {
            $this->novedades->deshacer($this->id, self::auditoria());
            $this->fail('Ya la usó una nómina.');
        } catch (InvalidContrato $error) {
            $this->assertStringContainsString("preliquidación $numero", $error->getMessage());
        }
        $this->assertSame([2], $this->contrato('cargo_id'));

        $this->db->table('hum_novedadespagos_cab')->where('id', $numero)->update(['estado' => 'N']);
        $this->assertSame('Ascenso', $this->novedades->deshacer($this->id, self::auditoria()));
    }

    /** Las registradas antes de guardar el renglón de nómina se comparan por la fecha. */
    public function test_una_novedad_antigua_mira_la_fecha_de_la_preliquidacion(): void
    {
        $this->novedades->retirar($this->id, ['motivo' => 1, 'fecha' => '2026-12-15'], self::auditoria());
        $this->db->table('hum_contratos_novedades')->update(['linea_nomina' => null, 'fecha' => '2026-06-25 10:00:00']);
        $this->preliquidar('2026-06-24');
        $this->assertSame('', $this->historial()['ultima']['bloqueo']);

        $this->preliquidar('2026-06-25');
        $this->assertStringContainsString('Ya la usó', $this->historial()['ultima']['bloqueo']);
    }

    public function test_no_se_deshace_un_retiro_si_ya_se_volvio_a_contratar(): void
    {
        $this->novedades->retirar($this->id, ['motivo' => 1, 'fecha' => '2026-12-15'], self::auditoria());
        $nuevo = $this->crear();

        $this->assertSame("La persona ya tiene el contrato $nuevo en ese cargo.", $this->historial()['ultima']['bloqueo']);
    }

    public function test_un_retiro_termina_el_contrato_y_su_fecha_se_corrige(): void
    {
        $this->novedades->retirar($this->id, ['motivo' => 2, 'fecha' => '2026-12-15'], self::auditoria());

        $this->assertSame(['TERMINADO'], $this->contrato('estado'));
        $this->assertContains('Motivo de retiro|PENSION', $this->ultimaAuditoria()['cabecera']);
        $this->assertSame('2026-12-15', $this->cargos()[0][3], 'El último cargo va hasta el retiro.');

        $retiro = $this->historial()['novedades'][1];
        $this->assertTrue($retiro['es_retiro']);
        $this->novedades->corregirRetiro($this->id, $retiro['id'], '2026-12-20', self::auditoria());
        $this->assertSame(['Retiro', 'PENSION', null, '2026-12-20'], $this->filas()[1]);
        $this->assertSame(['Contrato|'.$this->id, 'Fecha de retiro|2026-12-15 → 2026-12-20'], $this->ultimaAuditoria()['cabecera']);

        $this->expectExceptionMessage('está terminado');
        $this->novedades->renovar($this->id, self::RENOVACION, self::auditoria());
    }

    /** @return iterable<string, array{string, array<string, mixed>, string}> */
    public static function rechazadas(): iterable
    {
        yield 'sin motivo' => ['cambiarCargo', ['motivo' => 'ingreso'] + self::ASCENSO, 'motivo'];
        yield 'cargo que no existe' => ['cambiarCargo', ['cargo' => '9'] + self::ASCENSO, 'cargo'];
        yield 'el mismo cargo' => ['cambiarCargo', ['cargo' => '1'] + self::ASCENSO, 'cargo'];
        yield 'fecha futura' => ['cambiarCargo', ['desde' => '2026-12-31'] + self::ASCENSO, 'desde'];
        yield 'antes del ingreso' => ['cambiarCargo', ['desde' => '2026-02-01'] + self::ASCENSO, 'desde'];
        yield 'sin acto' => ['cambiarCargo', ['acto' => ''] + self::ASCENSO, 'acto'];
        yield 'acto sin fecha' => ['cambiarCargo', ['acto_fecha' => '2026-02-30'] + self::ASCENSO, 'acto_fecha'];
        yield 'encargo sin decir si se paga la diferencia' => ['cambiarCargo', ['motivo' => 'encargo'] + self::ASCENSO, 'paga_diferencia'];
        yield 'no está encargada' => ['cambiarCargo', ['motivo' => 'fin_encargo'] + self::ASCENSO, 'motivo'];
        yield 'renovar antes de lo que tiene' => ['renovar', ['fecha_ingreso' => '2026-02-01'] + self::RENOVACION, 'fecha_ingreso'];
        yield 'fijo sin terminación' => ['renovar', ['fecha_terminacion' => ''] + self::RENOVACION, 'fecha_terminacion'];
        yield 'sin tipo' => ['renovar', ['tipo' => ''] + self::RENOVACION, 'tipo'];
        yield 'periodo' => ['renovar', ['periodo' => 9] + self::RENOVACION, 'periodo'];
        yield 'cuenta de otra persona' => ['renovar', ['cuenta' => '333'] + self::RENOVACION, 'cuenta'];
        yield 'motivo de retiro' => ['retirar', ['motivo' => 9, 'fecha' => '2026-12-15'], 'motivo'];
        yield 'retiro antes del ingreso' => ['retirar', ['motivo' => 1, 'fecha' => '2026-01-31'], 'fecha'];
    }

    /** @param  array<string, mixed>  $entrada */
    #[DataProvider('rechazadas')]
    public function test_rechaza_lo_que_no_sirve_y_no_guarda_nada(string $accion, array $entrada, string $campo): void
    {
        $antes = [$this->foto(), $this->cuantos('auditoria')];
        try {
            $this->novedades->{$accion}($this->id, $entrada, self::auditoria());
            $this->fail('Debía rechazarlo.');
        } catch (InvalidContrato $error) {
            $this->assertSame($campo, $error->campo, $error->getMessage());
        }
        $this->assertSame($antes, [$this->foto(), $this->cuantos('auditoria')]);
    }

    public function test_sin_clasificar_no_se_renueva(): void
    {
        $this->db->table('hum_contratos')->update(['tipo_vinculacion' => '']);

        $this->expectExceptionMessage('tipo de vinculación');
        $this->novedades->renovar($this->id, self::RENOVACION, self::auditoria());
    }

    public function test_la_retirada_no_puede_ser_antes_del_ultimo_cargo(): void
    {
        $this->novedades->cambiarCargo($this->id, self::ASCENSO, self::auditoria());

        $this->expectExceptionMessage('16/06/2026');
        $this->novedades->retirar($this->id, ['motivo' => 1, 'fecha' => '2026-06-01'], self::auditoria());
    }

    public function test_el_ingreso_corregido_pasa_al_historial_y_no_supera_el_cambio_de_cargo(): void
    {
        $this->novedades->cambiarCargo($this->id, self::ASCENSO, self::auditoria());
        $editar = fn (string $ingreso): bool => (new ContratoRecorder($this->db))->editar($this->id, ContratoForm::fromInput($this->oficial(['cargo' => 2, 'fecha_ingreso' => $ingreso])), '', self::auditoria());

        $this->assertTrue($editar('2026-03-01'));
        $this->assertSame('2026-03-01', $this->cargos()[0][2]);
        $this->expectExceptionMessage('16/06/2026');
        $editar('2026-06-16');
    }

    /** Los datos de antes: un retiro, una renovación que cambió el cargo y otro retiro. */
    public function test_la_migracion_arma_el_historial_de_los_contratos_que_ya_existen(): void
    {
        $this->db->table('hum_contratos_cargos')->delete();
        $novedad = $this->db->table('hum_contratos_novedades');
        (clone $novedad)->insert(['contrato_id' => $this->id, 'tipo' => 2]);
        $renovacion = (clone $novedad)->insertGetId(['contrato_id' => $this->id, 'tipo' => 1]);
        $fila = (array) $this->db->table('hum_contratos')->where('id', $this->id)->first(['tercero', 'tipo', 'periodo', 'fecha_final', 'banco', 'cuenta', 'jornada', 'contrato']);
        $this->db->table('hum_contratos_renovacion')->insert(['novedad_id' => $renovacion, 'cargo_id' => 2, 'fecha_inicial' => '2026-05-01'] + $fila);
        $this->db->table('hum_contratos')->update(['estado' => 'RENOVADO']);

        $con = $this->con;
        $this->migrate($con, '2026_12_30_000175_create_hum_contratos_cargos');
        $this->migrate($con, '2026_12_30_000175_create_hum_contratos_cargos');

        $this->assertSame([['Conductor', 'Ingreso', '2026-02-01', '2026-04-30', ''], ['Auxiliar', 'Renovación', '2026-05-01', null, '']], $this->cargos());
        $this->assertSame('Renovación', $this->novedades->deshacer($this->id, self::auditoria()));
        $this->assertSame([['Conductor', 'Ingreso', '2026-02-01', null, '']], $this->cargos());
        $this->assertSame(['TERMINADO', 1, '111'], $this->contrato('estado', 'cargo_id', 'cuenta'));
    }

    private function crear(): int
    {
        return (new ContratoRecorder($this->db))->crear(ContratoForm::fromInput($this->oficial()), '', self::auditoria());
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function oficial(array $cambios = []): array
    {
        return self::entrada($cambios + ['tipo_vinculacion' => 'trabajador_oficial', 'tipo' => 1, 'documento' => self::documento()]);
    }

    private function preliquidar(string $fecha = '2026-12-30'): int
    {
        $numero = (int) $this->db->table('hum_novedadespagos_cab')->insertGetId(['mes' => '12', 'vigencia' => '2026', 'estado' => 'S', 'fecha_nueva' => $fecha]);
        $this->db->table('hum_novedadespagos')->insert(['codigo' => $numero, 'idfun' => $this->id]);

        return $numero;
    }

    /** @return array<string, mixed> */
    private function historial(): array
    {
        return (new HistorialContrato($this->db))->leer($this->id);
    }

    /** @return list<list<string|null>> */
    private function cargos(): array
    {
        return array_map(static fn (array $fila): array => [$fila['cargo'], $fila['motivo'], $fila['desde'], $fila['hasta'], $fila['acto']], $this->historial()['cargos']);
    }

    /** @return list<list<string|null>> */
    private function filas(): array
    {
        return array_map(static fn (array $fila): array => [$fila['nombre'], $fila['detalle'], $fila['desde'], $fila['hasta']], $this->historial()['novedades']);
    }

    /** @return array<string, mixed> */
    private function foto(): array
    {
        return (new ContratoRepository($this->db))->foto($this->id);
    }

    /** @return list<mixed> */
    private function contrato(string ...$columnas): array
    {
        return array_values((array) $this->db->table('hum_contratos')->where('id', $this->id)->first($columnas));
    }

    private function cuantos(string $tabla): int
    {
        return $this->db->table($tabla)->count();
    }

    /** @return array<string, mixed> */
    private function ultimaAuditoria(): array
    {
        $fila = (array) $this->db->table('auditoria')->orderByDesc('id')->first();

        return $fila + json_decode($fila['detalle'], true);
    }
}
