<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use DateTimeImmutable;
use Illuminate\Database\Connection;

/**
 * Lo que le pasa a un contrato después de creado: cambia de cargo, se renueva, se retira la
 * persona, o se deshace lo último. Cada uno se guarda completo con su auditoría, o no se guarda
 * (docs/es/gestion-humana/contratos.md).
 *
 * La nómina sigue leyendo el cargo, las fechas y la cuenta donde siempre: hum_contratos y, si se
 * renovó, su última renovación.
 */
final readonly class NovedadContratoRecorder
{
    private ContratoRepository $contratos;

    private CargoRepository $cargos;

    private RetiroRepository $retiros;

    private HistorialContrato $historial;

    /** @param  string  $hoy  Y-m-d */
    public function __construct(private Connection $db, private string $hoy)
    {
        $this->contratos = new ContratoRepository($db);
        $this->cargos = new CargoRepository($db);
        $this->retiros = new RetiroRepository($db);
        $this->historial = new HistorialContrato($db);
    }

    /**
     * @param  array<string, mixed>  $entrada  motivo (MotivoCargo), cargo, desde, acto, acto_fecha y, en un encargo, paga_diferencia (S o N).
     *                                         Al terminar un encargo vuelve a su cargo: `cargo` no cuenta, y el acto es opcional
     *
     * @throws InvalidContrato
     */
    public function cambiarCargo(int $id, array $entrada, AuditContext $auditoria): void
    {
        $this->guardar($id, $auditoria, function (object $contrato) use ($id, $entrada, $auditoria): array {
            $motivo = MotivoCargo::tryFrom(self::texto($entrada, 'motivo'));
            if ($motivo === null || ! $motivo->esCambio()) {
                throw new InvalidContrato('Escoja si es un ascenso, un traslado o un encargo.', 'motivo');
            }
            $actual = $this->cargos->actual($id) ?? throw new InvalidContrato('El contrato no tiene cargo.');
            $nuevo = $motivo === MotivoCargo::FinEncargo
                ? (int) ($this->cargos->titular($id)?->cargo_id ?? throw new InvalidContrato('La persona no está encargada de otro cargo.', 'motivo'))
                : (int) self::texto($entrada, 'cargo');
            $nombre = $this->db->table('planaccargos')->where('codcargo', $nuevo)->value('nombrecargo') ?? throw new InvalidContrato('Escoja el cargo nuevo.', 'cargo');
            if ($nuevo === (int) $actual->cargo_id) {
                throw new InvalidContrato('Ese es el cargo que ya tiene.', 'cargo');
            }
            $abierto = $this->contratos->abierto((string) $contrato->tercero, $nuevo, $id);
            if ($abierto !== null) {
                throw new InvalidContrato("La persona ya tiene el contrato $abierto en ese cargo.", 'cargo');
            }

            $desde = self::fecha($entrada, 'desde', 'Escriba desde cuándo rige.');
            if ($desde > $this->hoy) {
                throw new InvalidContrato('Todavía no ha llegado esa fecha: registre el cambio cuando empiece a regir.', 'desde');
            }
            if ($desde <= (string) $actual->desde) {
                throw new InvalidContrato('Debe ser después del '.self::corta((string) $actual->desde).', cuando empezó en el cargo que tiene.', 'desde');
            }
            $acto = self::texto($entrada, 'acto');
            $sinActo = $motivo === MotivoCargo::FinEncargo && $acto === '';
            if (! $sinActo && ($acto === '' || mb_strlen($acto) > 50)) {
                throw new InvalidContrato('Escriba el número del acto administrativo, de hasta 50 letras.', 'acto');
            }
            $fechaActo = $sinActo ? null : self::fecha($entrada, 'acto_fecha', 'Escriba la fecha del acto administrativo.');
            if ($fechaActo !== null && $fechaActo > $this->hoy) {
                throw new InvalidContrato('La fecha del acto administrativo no puede ser futura.', 'acto_fecha');
            }

            $esEncargo = $motivo === MotivoCargo::Encargo;
            $diferencia = self::texto($entrada, 'paga_diferencia');
            if ($esEncargo && ! in_array($diferencia, ['S', 'N'], true)) {
                throw new InvalidContrato('Diga si se paga la diferencia salarial.', 'paga_diferencia');
            }

            $this->cargos->cambiar($id, $nuevo, $motivo, $desde, [
                'acto_numero' => $acto,
                'acto_fecha' => $fechaActo,
                'novedad_id' => (int) $this->db->table(RetiroRepository::TABLA)->where('contrato_id', $id)->max('id'),
                'linea_nomina' => $this->historial->lineaNomina(),
                'creado' => $auditoria->recordedAt,
                ...($esEncargo ? ['paga_diferencia' => $diferencia] : []),
            ]);
            $this->ponerCargo($id, $nuevo);

            return ['Novedad' => $motivo->nombre(), 'Cargo nuevo' => trim((string) $nombre), 'Desde' => $desde] + ($esEncargo ? ['Paga la diferencia salarial' => $diferencia === 'S' ? 'Sí' : 'No'] : []) + ($sinActo ? [] : ['Acto administrativo' => "$acto del $fechaActo"]);
        });
    }

    /**
     * Nuevas condiciones para el mismo contrato, con su cargo y su documento.
     *
     * @param  array<string, mixed>  $entrada  tipo, fecha_ingreso (cuándo empieza), fecha_terminacion, periodo, banco y cuenta
     *
     * @throws InvalidContrato
     */
    public function renovar(int $id, array $entrada, AuditContext $auditoria): void
    {
        $this->guardar($id, $auditoria, function (object $contrato) use ($id, $entrada, $auditoria): array {
            $vinculacion = TipoVinculacion::tryFrom((string) $contrato->tipo_vinculacion) ?? TipoVinculacion::PorDefinir;
            if ($vinculacion === TipoVinculacion::PorDefinir) {
                throw new InvalidContrato('Escoja primero el tipo de vinculación del contrato, en General, y guárdelo.');
            }
            $anterior = $this->contratos->vigente($id)['fila'];
            $inicio = self::fecha($entrada, 'fecha_ingreso', 'Escriba cuándo empieza la renovación.');
            $anteriorInicio = (string) ContratoRepository::fecha($anterior->fecha_inicial);
            if ($inicio <= $anteriorInicio) {
                throw new InvalidContrato('Debe empezar después del '.self::corta($anteriorInicio).', cuando empezaron las condiciones que tiene.', 'fecha_ingreso');
            }
            $duracion = DuracionContrato::delFormulario($vinculacion, (int) self::texto($entrada, 'tipo'), $inicio, self::texto($entrada, 'fecha_terminacion'), (int) $anterior->tipo);
            $periodo = (int) self::texto($entrada, 'periodo');
            if (! $this->contratos->existePeriodo($periodo)) {
                throw new InvalidContrato('Escoja el periodo de pago.', 'periodo');
            }
            [$banco, $cuenta] = [self::texto($entrada, 'banco'), self::texto($entrada, 'cuenta')];
            if ([$banco, $cuenta] !== [(string) $anterior->banco, (string) $anterior->cuenta] && ! $this->contratos->esSuCuenta((string) $contrato->tercero, $banco, $cuenta)) {
                throw new InvalidContrato('Escoja una cuenta bancaria de esta persona. Si no está, regístrela en Terceros.', 'cuenta');
            }

            $novedad = $this->agregarNovedad($id, RetiroRepository::RENOVACION, $auditoria, ['banco_anterior' => $contrato->banco, 'cuenta_anterior' => $contrato->cuenta]);
            $this->db->table('hum_contratos_renovacion')->insert([
                'novedad_id' => $novedad, 'tercero' => $contrato->tercero, 'cargo_id' => $anterior->cargo_id, 'jornada' => $anterior->jornada, 'contrato' => $anterior->contrato,
                'tipo' => $duracion->tipo->value, 'fecha_inicial' => $inicio.' 00:00:00', 'fecha_final' => $duracion->paraGuardar(), 'periodo' => $periodo, 'banco' => $banco, 'cuenta' => $cuenta,
            ]);
            // La nómina toma la cuenta del contrato.
            $this->db->table('hum_contratos')->where('id', $id)->update(['estado' => 'RENOVADO', 'banco' => $banco, 'cuenta' => $cuenta]);

            return ['Novedad' => 'Renovación'];
        });
    }

    /**
     * @param  array<string, mixed>  $entrada  motivo (el número) y fecha, el último día que trabajó
     *
     * @throws InvalidContrato
     */
    public function retirar(int $id, array $entrada, AuditContext $auditoria): void
    {
        $this->guardar($id, $auditoria, function () use ($id, $entrada, $auditoria): array {
            $motivo = (int) self::texto($entrada, 'motivo');
            $nombre = $this->db->table(MotivoRetiroRepository::TABLA)->where('id', $motivo)->value('motivo') ?? throw new InvalidContrato('Escoja el motivo del retiro.', 'motivo');
            $fecha = $this->fechaRetiro($id, self::texto($entrada, 'fecha'));
            $this->agregarNovedad($id, RetiroRepository::RETIRO, $auditoria, ['motivo_id' => $motivo, 'fecha_retiro' => $fecha]);
            $this->db->table('hum_contratos')->where('id', $id)->update(['estado' => 'TERMINADO']);

            return ['Novedad' => 'Retiro', 'Motivo de retiro' => (string) $nombre, 'Fecha de retiro' => $fecha];
        });
    }

    /**
     * Escribe o corrige la fecha de un retiro ya guardado.
     *
     * @throws InvalidContrato
     */
    public function corregirRetiro(int $id, int $novedad, string $fecha, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $novedad, $fecha, $auditoria): void {
            if (! $this->db->table(RetiroRepository::TABLA)->where('id', $novedad)->where('contrato_id', $id)->lockForUpdate()->exists()) {
                throw new InvalidContrato('El retiro no es de este contrato.');
            }
            $antes = $this->retiros->foto($novedad);
            $this->retiros->corregir($novedad, $this->fechaRetiro($id, $fecha));
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, ContratoRecorder::FUNCION, (string) $id, $this->retiros->auditar($novedad, $antes)));
        });
    }

    /**
     * Quita el último cambio de cargo, renovación o retiro, y el contrato vuelve a como estaba.
     *
     * @return string lo que se deshizo
     *
     * @throws InvalidContrato si no hay nada que deshacer o ya lo usó una nómina
     */
    public function deshacer(int $id, AuditContext $auditoria): string
    {
        $nombre = '';
        $this->guardar($id, $auditoria, function (object $contrato) use ($id, &$nombre): array {
            $ultima = $this->historial->ultima($id) ?? throw new InvalidContrato('El contrato no tiene novedades para deshacer.');
            if ($ultima['bloqueo'] !== '') {
                throw new InvalidContrato('No se puede deshacer. '.$ultima['bloqueo']);
            }
            $nombre = $ultima['nombre'];
            if ($ultima['esCargo']) {
                $this->ponerCargo($id, (int) $this->cargos->quitarUltimo($id)->cargo_id);
            } else {
                $this->quitarNovedad($contrato, $ultima['id']);
            }

            return ['Se deshizo' => $nombre, 'Detalle' => $ultima['detalle']];
        }, AuditAction::Reverse);

        return $nombre;
    }

    /**
     * @param  callable(object): array<string, string>  $novedad  la guarda, con el contrato bloqueado, y devuelve lo que la identifica en la auditoría
     */
    private function guardar(int $id, AuditContext $auditoria, callable $novedad, AuditAction $accion = AuditAction::Edit): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $novedad, $accion): void {
            $contrato = $this->db->table('hum_contratos')->where('id', $id)->lockForUpdate()->first() ?? throw new InvalidContrato('El contrato no existe.');
            if ($contrato->estado === 'TERMINADO' && $accion !== AuditAction::Reverse) {
                throw new InvalidContrato('El contrato está terminado. Para volver a contratar a la persona, cree otro.');
            }
            $antes = $this->contratos->foto($id);
            $detalle = $novedad($contrato);
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, ContratoRecorder::FUNCION, (string) $id, $this->contratos->auditar($id, $antes, $detalle)));
        });
    }

    /** @param  array<string, mixed>  $datos */
    private function agregarNovedad(int $id, int $tipo, AuditContext $auditoria, array $datos): int
    {
        return (int) $this->db->table(RetiroRepository::TABLA)->insertGetId(['contrato_id' => $id, 'tipo' => $tipo, 'motivo_id' => 0, 'fecha' => $auditoria->recordedAt, 'linea_nomina' => $this->historial->lineaNomina(), ...$datos]);
    }

    private function quitarNovedad(object $contrato, int $novedad): void
    {
        $id = (int) $contrato->id;
        $tabla = $this->db->table(RetiroRepository::TABLA);
        $fila = (clone $tabla)->where('id', $novedad)->first();
        (clone $tabla)->where('id', $novedad)->delete();
        $this->db->table('hum_contratos_renovacion')->where('novedad_id', $novedad)->delete();
        $this->db->table('hum_contratos_anexos')->where('tipo', 'RENOVADO')->where('documento_id', $novedad)->delete();
        // Antes se podía renovar uno terminado: vuelve al estado de la novedad que queda.
        $cambios = ['estado' => match ((int) (clone $tabla)->where('contrato_id', $id)->orderByDesc('id')->value('tipo')) {
            RetiroRepository::RENOVACION => 'RENOVADO',
            RetiroRepository::RETIRO => 'TERMINADO',
            default => 'ACTIVO',
        }];
        if ($fila->cuenta_anterior !== null) {
            $cambios += ['banco' => $fila->banco_anterior, 'cuenta' => $fila->cuenta_anterior];
        }
        $this->db->table('hum_contratos')->where('id', $id)->update($cambios);
        // Una renovación antigua pudo cambiar también el cargo.
        $cargo = $this->cargos->actual($id);
        if ($cargo?->motivo === MotivoCargo::Renovacion->value && (int) $cargo->novedad_id === $novedad) {
            $this->ponerCargo($id, (int) $this->cargos->quitarUltimo($id)->cargo_id);
        }
    }

    /** Donde lo lee la nómina. */
    private function ponerCargo(int $id, int $cargo): void
    {
        $vigente = $this->contratos->vigente($id);
        $this->db->table($vigente['tabla'])->where('id', $vigente['id'])->update(['cargo_id' => $cargo]);
        $this->db->table('hum_contratos')->where('id', $id)->update(['cargo_id' => $cargo]);
    }

    private function fechaRetiro(int $id, string $fecha): string
    {
        $fecha = $this->retiros->revisar($id, $fecha);
        $desde = (string) $this->cargos->actual($id)?->desde;
        if ($fecha < $desde) {
            throw new InvalidContrato('No puede ser antes del '.self::corta($desde).', cuando empezó en el cargo que tiene.', 'fecha');
        }

        return $fecha;
    }

    /** @param  array<string, mixed>  $entrada */
    private static function texto(array $entrada, string $campo): string
    {
        return is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
    }

    /** @param  array<string, mixed>  $entrada */
    private static function fecha(array $entrada, string $campo, string $mensaje): string
    {
        $texto = self::texto($entrada, $campo);
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $fecha !== false && $fecha->format('Y-m-d') === $texto ? $texto : throw new InvalidContrato($mensaje, $campo);
    }

    private static function corta(string $fecha): string
    {
        return (new DateTimeImmutable($fecha))->format('d/m/Y');
    }
}
