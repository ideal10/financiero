<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Throwable;

/**
 * Guarda el detalle de una modificación, como ModificacionesModel::insertDatos():
 * en la base de cada sección de la red borra las filas del acto en la tabla
 * de la modificación y escribe las líneas de esa sección; liga el acto de
 * Planeación, finaliza el acto si se pidió, guarda (o borra) el motivo de
 * las fuentes descuadradas (JustificacionFuentesRepository) y deja la
 * auditoría con el detalle.
 *
 * Se conserva de la legacy:
 * - las filas se guardan con la vigencia actual (no la del acto), la fecha
 *   del acto y estado 'S' (y origen 'IN' en adiciones);
 * - en adiciones y reducciones el tipo de gasto se guarda con su nombre
 *   (Funcionamiento, Servicio a la deuda, Inversion, o Ingresos en una línea
 *   de ingreso) recortado a 15 caracteres como lo dejaba la base; en
 *   traslados, el código como llega;
 * - la meta solo se guarda si la entidad maneja metas;
 * - el borrado es por id del acto en todas las secciones, también en las que
 *   ya no tienen líneas.
 *
 * Diferencias deliberadas:
 * - el saldo se revisa aquí, en la base de la sección, para todo cambio
 *   que lo baje: una reducción o un contracrédito nuevo o mayor, y también
 *   una adición o un crédito que se baja o se quita (revisarSaldos()); lo
 *   que el mismo acto ya tenía en el rubro se descuenta del cálculo (la
 *   legacy confiaba en el saldo que mandaba la pantalla, solo para
 *   reducciones y contracréditos, y para una línea ya guardada usaba su
 *   propio valor como saldo);
 * - solo se registra en un acto activo, que no sea de presupuesto inicial y
 *   con valor para esa modificación;
 * - si alguna sección no se puede abrir no se guarda nada, y las escrituras
 *   de todas las secciones se confirman juntas al final (la legacy escribía
 *   base por base sin transacción);
 * - la auditoría distingue crear de editar y lleva el antes y el después;
 * - se puede guardar sin rubros si el acto ya tenía: se borran en todas las
 *   secciones (y el motivo de fuentes descuadradas), para anular el acto o
 *   registrar la modificación de nuevo; la auditoría lo dice;
 * - el acto solo se finaliza si los rubros suman su valor para esa
 *   modificación, en ingresos (créditos) y en gastos (contracréditos); la
 *   legacy lo finalizaba con cualquier valor.
 */
final readonly class ModificacionRecorder
{
    private const array TIPOS_GASTO = ['1' => 'Funcionamiento', '2' => 'Servicio a la deuda', '3' => 'Inversion'];

    public const array COLUMNAS_AUDITORIA = [
        'Indicador', 'Meta', 'Bpin', 'CCPET', 'Fuente', 'Seccion', 'Dependencia', 'Vig. Gasto', 'Medio pago', 'Ingreso/Credito', 'Gasto/Contracredito',
    ];

    /**
     * @param  list<SeccionRed>  $secciones
     */
    public function __construct(
        private Connection $db,
        private array $secciones,
        private CatalogoRubros $catalogo,
    ) {
    }

    /**
     * @throws InvalidModificacion
     */
    public function guardar(NuevaModificacion $modificacion, string $vigencia, AuditContext $auditoria, string $funcion): void
    {
        $actos = new ActoModificacionQuery($this->db);
        $tipo = $modificacion->tipo;
        $acto = $actos->find($modificacion->actoId);
        if ($acto === null) {
            throw new InvalidModificacion("El acto administrativo {$modificacion->actoId} no existe.");
        }
        if ($acto->estado !== ActoModificable::ACTIVO) {
            throw new InvalidModificacion('El acto administrativo está '.mb_strtolower($acto->nombreEstado()).': no se le pueden registrar modificaciones.');
        }
        if ($acto->tipo === 'I' || $acto->valor($tipo) <= 0) {
            throw new InvalidModificacion('El acto administrativo no tiene valor de '.mb_strtolower($tipo->nombre()).'.');
        }
        $actoPlaneacion = $acto->actoPlaneacion > 0 ? $acto->actoPlaneacion : $modificacion->actoPlaneacion;
        if ($actoPlaneacion > 0 && $actos->find($actoPlaneacion, planeacion: true) === null) {
            throw new InvalidModificacion("El acto de Planeación {$actoPlaneacion} no existe.");
        }

        $errores = [];
        if ($modificacion->finalizar && ! self::sumaElValorDelActo($modificacion, $acto->valor($tipo))) {
            $errores['finalizar'][] = 'Para finalizar el acto, los rubros deben sumar su valor ($'.number_format($acto->valor($tipo), 2).') tanto en '
                .($tipo === TipoModificacion::Traslado ? 'créditos como en contracréditos' : 'ingresos como en gastos').'.';
        }
        foreach ($modificacion->lineas as $n => $linea) {
            if (SeccionRed::buscar($this->secciones, $linea->seccion) === null) {
                $errores['detalle.'.$n][] = "La sección {$linea->seccion} no está en la red.";
            }
        }
        if ($errores !== []) {
            throw new InvalidModificacion('Por favor, revise los campos.', $errores);
        }

        $antes = (new ModificacionDetalleQuery($this->secciones, $this->catalogo))->leer($acto->id, $tipo);
        if ($antes['sin_leer'] !== []) {
            throw new InvalidModificacion('No se pudo abrir la base de '.implode(', ', $antes['sin_leer']).'; no se guardó nada.');
        }
        if ($modificacion->lineas === [] && $antes['lineas'] === []) {
            throw new InvalidModificacion('Por favor, revise los campos.', ['detalle' => ['Agregue al menos un rubro.']]);
        }
        $this->revisarSaldos($modificacion, $antes['lineas'], $vigencia);

        $lineas = array_map(fn (LineaModificacion $linea): LineaModificacion => $this->catalogo->describir(
            $linea,
            (string) SeccionRed::buscar($this->secciones, $linea->seccion)?->nombre,
        ), $modificacion->lineas);

        $conexiones = [];
        try {
            foreach ($this->secciones as $seccion) {
                $conexion = $seccion->conexion();
                $conexion->beginTransaction();
                $conexiones[] = $conexion;
                $this->escribir($conexion, $seccion, $acto, $tipo, $modificacion->lineas, $vigencia);
            }
            if (! in_array($this->db, $conexiones, true)) {
                $this->db->beginTransaction();
                $conexiones[] = $this->db;
            }
            $cambiosActo = [];
            if ($acto->actoPlaneacion === 0 && $actoPlaneacion > 0) {
                $cambiosActo['plan_acuerdo_id'] = $actoPlaneacion;
            }
            if ($modificacion->finalizar) {
                $cambiosActo['estado'] = ActoModificable::FINALIZADO;
            }
            if ($cambiosActo !== []) {
                $this->db->table('ccpetacuerdos')->where('id_acuerdo', $acto->id)->update($cambiosActo);
            }
            (new JustificacionFuentesRepository($this->db))->guardar($acto->id, $tipo, $modificacion->justificacionFuentes, $auditoria->userId, $auditoria->recordedAt);
            $this->auditar($auditoria, $funcion, $acto, $tipo, $antes['lineas'], $lineas, $actoPlaneacion, $modificacion->finalizar, $modificacion->justificacionFuentes);
            foreach ($conexiones as $conexion) {
                $conexion->commit();
            }
        } catch (Throwable $e) {
            foreach ($conexiones as $conexion) {
                if ($conexion->transactionLevel() > 0) {
                    $conexion->rollBack();
                }
            }
            throw $e instanceof InvalidModificacion ? $e : new InvalidModificacion('No se pudo guardar la modificación, intente de nuevo.');
        }
    }

    /**
     * Que ningún rubro quede con saldo negativo por lo que cambia la
     * modificación. Para cada rubro se compara cuánto le movía el saldo lo
     * guardado del acto y cuánto se lo mueve lo nuevo (TipoModificacion::
     * signo()); si lo baja (una reducción o un contracrédito mayor, o una
     * adición o un crédito menor o quitado), el saldo actual sin lo que el
     * acto tenía, más lo nuevo, no puede quedar por debajo de cero (lo que
     * ya usaron, p. ej., los CDP). Un rubro cuyo movimiento no baja no se
     * revisa. Si del rubro se quitaron líneas guardadas (todas, o una
     * parte, como el crédito de un traslado que deja el contracrédito), el
     * error va en `quitado.<llave de cada una>` (LineaModificacion::llave());
     * si no, en `detalle.<n>` de las líneas enviadas.
     *
     * @param  list<LineaModificacion>  $guardadas
     *
     * @throws InvalidModificacion
     */
    private function revisarSaldos(NuevaModificacion $modificacion, array $guardadas, string $vigencia): void
    {
        $tipo = $modificacion->tipo;
        $llave = fn (LineaModificacion $linea): string => $linea->seccion.'|'.($linea->tipo === LineaModificacion::INGRESO ? 'I' : 'G').'|'.$this->llaveSaldo($linea);
        $rubros = [];
        foreach ($guardadas as $linea) {
            $rubros[$llave($linea)] ??= ['linea' => $linea, 'antes' => 0.0, 'despues' => 0.0, 'lineas' => [], 'guardadas' => []];
            $rubros[$llave($linea)]['antes'] += $tipo->signo($linea->tipo) * $linea->valor;
            $rubros[$llave($linea)]['guardadas'][] = $linea;
        }
        foreach ($modificacion->lineas as $n => $linea) {
            $rubros[$llave($linea)] ??= ['linea' => $linea, 'antes' => 0.0, 'despues' => 0.0, 'lineas' => [], 'guardadas' => []];
            $rubros[$llave($linea)]['despues'] += $tipo->signo($linea->tipo) * $linea->valor;
            $rubros[$llave($linea)]['lineas'][$n] = $linea;
        }

        $errores = [];
        foreach ($rubros as $rubro) {
            if (round($rubro['despues'] - $rubro['antes'], 2) >= 0) {
                continue;
            }
            $seccion = SeccionRed::buscar($this->secciones, $rubro['linea']->seccion);
            $sinElActo = round((new SaldoRubroModificacion($seccion->conexion()))->saldo($rubro['linea'], $vigencia) - $rubro['antes'], 2);
            $queda = round($sinElActo + $rubro['despues'], 2);
            if ($queda >= 0) {
                continue;
            }
            // Las líneas guardadas del rubro que no se enviaron (todo el rubro, o
            // p. ej. el crédito de un traslado que deja el contracrédito): el
            // error va con la llave de cada una, para que la pantalla la vuelva
            // a poner en la lista; con ellas de vuelta el saldo se revisa de nuevo.
            $enviadas = array_flip(array_map(fn (LineaModificacion $l): string => $l->llave(), $rubro['lineas']));
            $quitadas = array_filter($rubro['guardadas'], fn (LineaModificacion $g): bool => ! isset($enviadas[$g->llave()]));
            if ($quitadas !== []) {
                foreach ($quitadas as $guardada) {
                    $errores['quitado.'.$guardada->llave()][] = 'No se puede quitar el rubro '.($guardada->nombre('rubro') ?: $guardada->llaveRubro()).': su saldo quedaría en '.self::pesos($queda).'.';
                }

                continue;
            }
            foreach ($rubro['lineas'] as $n => $linea) {
                $signo = $tipo->signo($linea->tipo);
                $resto = $sinElActo + $rubro['despues'] - $signo * $linea->valor;
                $errores['detalle.'.$n][] = $signo < 0
                    ? 'El valor no puede ser mayor al saldo ('.self::pesos($resto).').'
                    : 'El valor no puede ser menor a '.self::pesos(-$resto).': el rubro ya usó ese saldo y quedaría en '.self::pesos($queda).'.';
            }
        }
        if ($errores !== []) {
            throw new InvalidModificacion('El saldo de los rubros no permite el cambio: revise los campos.', $errores);
        }
    }

    /** Un valor como "$1,234.50" o "-$50.00". */
    private static function pesos(float $valor): string
    {
        $valor = round($valor, 2);

        return ($valor < 0 ? '-' : '').'$'.number_format(abs($valor), 2);
    }

    /** El rubro sin la meta mostrada, que el detalle puede haber derivado. */
    private function llaveSaldo(LineaModificacion $linea): string
    {
        return implode('|', [$linea->dependencia, $linea->vigenciaGasto, $linea->medioPago, $linea->fuente, $linea->bpin, $linea->indicador, $linea->cuenta]);
    }

    /**
     * @param  list<LineaModificacion>  $lineas
     */
    private function escribir(Connection $conexion, SeccionRed $seccion, ActoModificable $acto, TipoModificacion $tipo, array $lineas, string $vigencia): void
    {
        $conexion->table($tipo->tabla())->where('id_acuerdo', $acto->id)->delete();
        $usaMeta = $this->catalogo->usaMeta();
        foreach ($lineas as $linea) {
            if ($linea->seccion !== $seccion->codigo) {
                continue;
            }
            $fila = [
                'id_acuerdo' => $acto->id,
                'fecha' => $acto->fecha,
                'vigencia' => $vigencia,
                $tipo->columnaTipo() => $linea->tipo,
                'tipo_gasto' => $tipo === TipoModificacion::Traslado ? $linea->tipoGasto : $this->tipoGastoGuardado($linea),
                'seccion_presupuestal' => $linea->dependencia,
                'medio_pago' => $linea->medioPago,
                'codigo_vigenciag' => $linea->vigenciaGasto,
                'bpim' => $linea->bpin,
                'programatico' => $linea->indicador,
                'cuenta' => $linea->cuenta,
                'fuente' => $linea->fuente,
                'valor' => $linea->valor,
                'estado' => 'S',
                'area' => '',
                'meta' => $usaMeta ? $linea->meta : '',
            ];
            $fila += $tipo === TipoModificacion::Adicion ? ['origen' => 'IN', 'clasificador' => ''] : ['producto_servicio' => ''];
            $conexion->table($tipo->tabla())->insert($fila);
        }
    }

    /**
     * Quita el finalizado de un acto: vuelve a Activo para que se le puedan
     * registrar o corregir modificaciones. Exige un motivo (de
     * NuevaModificacion::LARGO_MINIMO_JUSTIFICACION a LARGO_MAXIMO_JUSTIFICACION
     * caracteres), que queda en la auditoría con el cambio de estado. La
     * legacy no tenía esta opción.
     *
     * @throws InvalidModificacion
     */
    public function reabrir(int $actoId, string $motivo, AuditContext $auditoria, string $funcion): void
    {
        $motivo = trim(preg_replace('/\s+/u', ' ', $motivo) ?? '');
        $largo = mb_strlen($motivo);
        if ($largo < NuevaModificacion::LARGO_MINIMO_JUSTIFICACION || $largo > NuevaModificacion::LARGO_MAXIMO_JUSTIFICACION) {
            throw new InvalidModificacion('Escriba el motivo para quitar el finalizado (de '.NuevaModificacion::LARGO_MINIMO_JUSTIFICACION.' a '.NuevaModificacion::LARGO_MAXIMO_JUSTIFICACION.' caracteres).', ['motivo' => ['El motivo debe tener de '.NuevaModificacion::LARGO_MINIMO_JUSTIFICACION.' a '.NuevaModificacion::LARGO_MAXIMO_JUSTIFICACION.' caracteres.']]);
        }

        $this->db->transaction(function () use ($actoId, $motivo, $auditoria, $funcion): void {
            $this->db->table('ccpetacuerdos')->where('id_acuerdo', $actoId)->lockForUpdate()->value('estado');
            $acto = (new ActoModificacionQuery($this->db))->find($actoId);
            if ($acto === null) {
                throw new InvalidModificacion("El acto administrativo {$actoId} no existe.");
            }
            if ($acto->estado !== ActoModificable::FINALIZADO) {
                throw new InvalidModificacion('Solo se puede quitar el finalizado de un acto finalizado; este está '.mb_strtolower($acto->nombreEstado()).'.');
            }
            $this->db->table('ccpetacuerdos')->where('id_acuerdo', $actoId)->update(['estado' => ActoModificable::ACTIVO]);
            if ($auditoria->moduleId === 0) {
                return;
            }
            $detalle = AuditDetail::changes(
                ['Acto administrativo' => $acto->nombre(), 'Fecha' => $acto->fechaFormato(), 'Motivo para quitar el finalizado' => $motivo],
                ['Estado del acto' => ActoModificable::ESTADOS[ActoModificable::FINALIZADO]],
                ['Estado del acto' => ActoModificable::ESTADOS[ActoModificable::ACTIVO]],
            );
            $this->db->table('auditoria')->insert([
                'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
                'accion' => AuditAction::Reopen->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
                'consecutivo' => $acto->consecutivo, 'detalle' => $detalle->toJson(),
            ]);
        });
    }

    private function tipoGastoGuardado(LineaModificacion $linea): string
    {
        $nombre = match ($linea->tipo) {
            LineaModificacion::GASTO => self::TIPOS_GASTO[$linea->tipoGasto] ?? '',
            default => 'Ingresos',
        };

        return mb_substr($nombre !== '' ? $nombre : $linea->tipoGasto, 0, 15);
    }

    /**
     * @param  list<LineaModificacion>  $antes
     * @param  list<LineaModificacion>  $despues
     */
    private function auditar(AuditContext $auditoria, string $funcion, ActoModificable $acto, TipoModificacion $tipo, array $antes, array $despues, int $actoPlaneacion, bool $finalizar, string $justificacionFuentes): void
    {
        $contexto = ['Tipo de modificacion' => $tipo->nombre(), 'Acto administrativo' => $acto->nombre(), 'Fecha' => $acto->fechaFormato()];
        if ($justificacionFuentes !== '') {
            $contexto['Guardada con fuentes descuadradas'] = $justificacionFuentes;
        }
        if ($despues === [] && $antes !== []) {
            $contexto['Se quitaron todos los rubros'] = 'Sí';
        }
        $campos = fn (string $estado, int $plan): array => ['Estado del acto' => ActoModificable::ESTADOS[$estado] ?? $estado, 'Acto de planeacion' => $plan > 0 ? (string) $plan : ''];
        $camposAntes = $campos($acto->estado, $acto->actoPlaneacion);
        $camposDespues = $campos($finalizar ? ActoModificable::FINALIZADO : $acto->estado, $actoPlaneacion);

        if ($antes === []) {
            $detalle = new AuditDetail([...$contexto, ...array_filter($camposDespues)], self::COLUMNAS_AUDITORIA, array_map(self::filaAuditoria(...), $despues));
            $accion = AuditAction::Create;
        } else {
            $detalle = AuditDetail::changes($contexto, $camposAntes, $camposDespues, self::COLUMNAS_AUDITORIA, array_map(self::filaAuditoria(...), $antes), array_map(self::filaAuditoria(...), $despues));
            $accion = AuditAction::Edit;
        }

        if ($auditoria->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $acto->consecutivo, 'detalle' => $detalle->toJson(),
        ]);
    }

    /**
     * Si el total de ingresos (créditos) y el de gastos (contracréditos)
     * son iguales al valor del acto, al centavo.
     */
    private static function sumaElValorDelActo(NuevaModificacion $modificacion, float $valor): bool
    {
        $credito = array_sum(array_map(fn (LineaModificacion $linea): float => $linea->credito(), $modificacion->lineas));
        $contracredito = array_sum(array_map(fn (LineaModificacion $linea): float => $linea->contracredito(), $modificacion->lineas));

        return round($credito - $valor, 2) === 0.0 && round($contracredito - $valor, 2) === 0.0;
    }

    /**
     * @return list<string>
     */
    private static function filaAuditoria(LineaModificacion $linea): array
    {
        $par = static fn (string $codigo, string $nombre): string => $codigo.'-'.$nombre;

        return [
            $par($linea->indicador, $linea->nombre('nombre_indicador')),
            $par($linea->meta, $linea->nombre('nombre_meta')),
            $par($linea->bpin, $linea->nombre('nombre_bpin')),
            $par($linea->cuenta, $linea->nombre('nombre_cuenta')),
            $par($linea->fuente, $linea->nombre('nombre_fuente')),
            $par($linea->seccion, $linea->nombre('nombre_seccion')),
            $par($linea->dependencia, $linea->nombre('nombre_dependencia')),
            $par($linea->vigenciaGasto, $linea->nombre('nombre_vigencia')),
            $linea->medioPago,
            AuditDetail::amount($linea->credito()),
            AuditDetail::amount($linea->contracredito()),
        ];
    }
}
