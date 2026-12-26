<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Planeacion\Auditoria\RegistrosAuditados;
use Modules\Planeacion\BancoProyectos\RecursosBanco;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\NuevaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Guarda los rubros de una modificación al proyecto, finaliza el acto y le
 * quita el finalizado. Como la pantalla anterior, reescribe todos los rubros
 * del acto; ahora con estas reglas:
 *
 * - solo en un acto activo con valor para esa modificación;
 * - los rubros no suman más que ese valor, y para finalizar cada modificación
 *   del acto debe sumarlo exacto;
 * - un rubro nuevo debe estar en el banco en la vigencia del acto (los que el
 *   acto ya tenía se conservan aunque ya no estén);
 * - una reducción o un contracrédito que sube no supera el saldo;
 * - cada rubro conserva su meta (antes se borraba al guardar);
 * - el banco de proyectos queda con lo guardado (RecursosBanco);
 * - todo en una transacción, con su auditoría.
 *
 * Se conserva que un traslado guarda el tipo de gasto como código (3) y los
 * demás como nombre: así los lee Presupuesto al importarlos.
 */
final readonly class ModificacionProyectoRecorder
{
    private const array COLUMNAS = ['Proyecto', 'Indicador', 'Meta', 'Fuente', 'Dependencia', 'Medio pago', 'Tipo', 'Valor'];

    private const array LADOS = ['G' => 'Gasto', 'C' => 'Crédito', 'R' => 'Contracrédito'];

    public function __construct(private Connection $db, private RubrosProyectoQuery $rubros)
    {
    }

    /**
     * @return int  los rubros que no se llevaron al banco porque ya no están en él
     *
     * @throws InvalidModificacion
     */
    public function guardar(NuevaModificacionProyecto $modificacion, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($modificacion, $auditoria, $funcion): int {
            $tipo = $modificacion->tipo;
            $acto = $this->bloquear($modificacion->acto);
            if ($acto->estado !== ActoModificable::ACTIVO) {
                throw new InvalidModificacion('El acto administrativo está '.mb_strtolower($acto->nombreEstado()).': no se le pueden registrar rubros.');
            }
            if ($acto->tipo === 'I' || $acto->valor($tipo) <= 0) {
                throw new InvalidModificacion('El acto administrativo no tiene valor de '.mb_strtolower($tipo->nombre()).'.');
            }
            $repository = new ModificacionProyectoRepository($this->db);
            $antes = $repository->lineas($tipo, $acto->id);
            if ($modificacion->lineas === [] && $antes === []) {
                throw new InvalidModificacion('Agregue al menos un rubro.');
            }
            $this->revisarValor($acto, $tipo, $modificacion->lineas);
            // Primero sale lo que tenía el acto: así el saldo del banco no lo descuenta dos veces.
            $banco = new RecursosBanco($this->db);
            $banco->aplicar($tipo, $antes, $acto->vigencia, -1);
            $this->revisarRubros($acto, $tipo, $modificacion->lineas, $antes);

            $this->db->table($tipo->tablaPlaneacion())->where('id_acuerdo', $acto->id)->delete();
            foreach ($modificacion->lineas as $linea) {
                $this->db->table($tipo->tablaPlaneacion())->insert(self::fila($acto, $tipo, $linea));
            }
            $sinBanco = $banco->aplicar($tipo, $modificacion->lineas, $acto->vigencia);
            if ($modificacion->finalizar) {
                $this->finalizar($acto, $repository);
            }

            $this->auditar($acto, $tipo, $antes, $modificacion->lineas, $modificacion->finalizar, $auditoria, $funcion);

            return $sinBanco;
        });
    }

    /**
     * Vuelve a activar un acto finalizado, con el motivo en la auditoría. Uno
     * enlazado a un acto finalizado de Presupuesto se abre allá, que abre los dos.
     *
     * @throws InvalidModificacion
     */
    public function reabrir(int $id, string $motivo, AuditContext $auditoria, string $funcion): void
    {
        $motivo = trim((string) preg_replace('/\s+/u', ' ', $motivo));
        [$minimo, $maximo] = [NuevaModificacion::LARGO_MINIMO_JUSTIFICACION, NuevaModificacion::LARGO_MAXIMO_JUSTIFICACION];
        if (mb_strlen($motivo) < $minimo || mb_strlen($motivo) > $maximo) {
            throw new InvalidModificacion("Escriba el motivo para quitar el finalizado (de {$minimo} a {$maximo} caracteres).");
        }
        $this->db->transaction(function () use ($id, $motivo, $auditoria, $funcion): void {
            $acto = $this->bloquear($id);
            if ($acto->estado !== ActoModificable::FINALIZADO) {
                throw new InvalidModificacion('Solo se puede quitar el finalizado de un acto finalizado; este está '.mb_strtolower($acto->nombreEstado()).'.');
            }
            $presupuesto = $this->db->table('ccpetacuerdos')->where('plan_acuerdo_id', $id)->where('estado', ActoModificable::FINALIZADO)->first(['consecutivo', 'vigencia']);
            if ($presupuesto !== null) {
                throw new InvalidModificacion("El acto {$presupuesto->consecutivo} de {$presupuesto->vigencia} de Presupuesto ya usó estos rubros y está finalizado: quite primero el finalizado en Presupuesto.");
            }
            $this->db->table('plan_acuerdos')->where('id_acuerdo', $id)->update(['estado' => ActoModificable::ACTIVO]);
            (new RegistrosAuditados($this->db))->guardar($auditoria, AuditAction::Edit, $funcion, (string) $id, AuditDetail::changes(
                ['Acto administrativo' => $acto->nombre(), 'Fecha' => $acto->fechaFormato(), 'Motivo para quitar el finalizado' => $motivo],
                ['Estado del acto' => $acto->nombreEstado()],
                ['Estado del acto' => ActoModificable::ESTADOS[ActoModificable::ACTIVO]],
            ));
        });
    }

    private function bloquear(int $id): ActoModificable
    {
        $fila = $this->db->table('plan_acuerdos')->where('id_acuerdo', $id)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidModificacion('El acto administrativo no existe.');
        }

        return ActoModificable::fromRow($fila);
    }

    /**
     * @param  list<LineaModificacion>  $lineas
     */
    private function revisarValor(ActoModificable $acto, TipoModificacion $tipo, array $lineas): void
    {
        foreach (NuevaModificacionProyecto::totales($tipo, $lineas) as $lado => $total) {
            if (round($total - $acto->valor($tipo), 2) > 0) {
                throw new InvalidModificacion("Los {$lado} suman ".self::dinero($total).' y el acto autoriza '.self::dinero($acto->valor($tipo)).'.');
            }
        }
    }

    /**
     * @param  list<LineaModificacion>  $lineas
     * @param  list<LineaModificacion>  $antes
     */
    private function revisarRubros(ActoModificable $acto, TipoModificacion $tipo, array $lineas, array $antes): void
    {
        $guardados = [];
        foreach ($antes as $linea) {
            $guardados[$linea->llave()] = $linea->valor;
        }
        $rubros = array_map(static fn (LineaModificacion $linea): string => $linea->llaveRubro(), $antes);
        $errores = [];
        foreach ($lineas as $n => $linea) {
            if (! in_array($linea->llaveRubro(), $rubros, true) && ! $this->rubros->estaEnElBanco($linea, $acto->vigencia)) {
                $errores["detalle.{$n}"] = ["El rubro no está en el banco de proyectos de {$acto->vigencia}."];

                continue;
            }
            if ($tipo->signo($linea->tipo) < 0 && round($linea->valor - ($guardados[$linea->llave()] ?? 0), 2) > 0) {
                $saldo = $this->rubros->saldo($linea, $acto->vigencia);
                if (round($linea->valor - $saldo, 2) > 0) {
                    $errores["detalle.{$n}"] = ['El valor no puede ser mayor al saldo ('.self::dinero($saldo).').'];
                }
            }
        }
        if ($errores !== []) {
            throw new InvalidModificacion('Revise los rubros: '.lcfirst(reset($errores)[0]), $errores);
        }
    }

    /** Cada modificación del acto, no solo la que se guarda, debe sumar su valor. */
    private function finalizar(ActoModificable $acto, ModificacionProyectoRepository $repository): void
    {
        foreach (TipoModificacion::cases() as $tipo) {
            if ($acto->valor($tipo) <= 0) {
                continue;
            }
            foreach (NuevaModificacionProyecto::totales($tipo, $repository->lineas($tipo, $acto->id)) as $lado => $total) {
                if (round($total - $acto->valor($tipo), 2) !== 0.0) {
                    throw new InvalidModificacion("No se puede finalizar: en {$tipo->nombre()}, los {$lado} suman ".self::dinero($total).' y el acto autoriza '.self::dinero($acto->valor($tipo)).'.');
                }
            }
        }
        $this->db->table('plan_acuerdos')->where('id_acuerdo', $acto->id)->update(['estado' => ActoModificable::FINALIZADO]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function fila(ActoModificable $acto, TipoModificacion $tipo, LineaModificacion $linea): array
    {
        return [
            'id_acuerdo' => $acto->id,
            'fecha' => $acto->fecha,
            'vigencia' => $acto->vigencia,
            $tipo->columnaTipo() => $linea->tipo,
            'tipo_gasto' => $tipo === TipoModificacion::Traslado ? '3' : 'Inversion',
            'seccion_presupuestal' => $linea->dependencia,
            'medio_pago' => $linea->medioPago,
            'codigo_vigenciag' => $linea->vigenciaGasto,
            'bpim' => $linea->bpin,
            'programatico' => $linea->indicador,
            'cuenta' => '',
            'fuente' => $linea->fuente,
            'valor' => $linea->valor,
            'estado' => 'S',
            'area' => '',
            'meta' => $linea->meta,
            ...($tipo === TipoModificacion::Adicion ? ['origen' => 'IN', 'clasificador' => ''] : ['producto_servicio' => '']),
        ];
    }

    /**
     * @param  list<LineaModificacion>  $antes
     * @param  list<LineaModificacion>  $despues
     */
    private function auditar(ActoModificable $acto, TipoModificacion $tipo, array $antes, array $despues, bool $finaliza, AuditContext $auditoria, string $funcion): void
    {
        $contexto = ['Modificación' => $tipo->nombre(), 'Acto administrativo' => $acto->nombre(), 'Fecha' => $acto->fechaFormato()];
        $campos = static fn (array $lineas, string $estado): array => [
            'Valor registrado' => AuditDetail::amount(max(NuevaModificacionProyecto::totales($tipo, $lineas))),
            'Estado del acto' => ActoModificable::ESTADOS[$estado],
        ];
        $quedan = $campos($despues, $finaliza ? ActoModificable::FINALIZADO : ActoModificable::ACTIVO);
        $filas = fn (array $lineas): array => array_map($this->filaAuditada(...), $lineas);
        $detalle = $antes === []
            ? new AuditDetail([...$contexto, ...$quedan], self::COLUMNAS, $filas($despues))
            : AuditDetail::changes($contexto, $campos($antes, ActoModificable::ACTIVO), $quedan, self::COLUMNAS, $filas($antes), $filas($despues));
        (new RegistrosAuditados($this->db))->guardar($auditoria, $antes === [] ? AuditAction::Create : AuditAction::Edit, $funcion, (string) $acto->id, $detalle);
    }

    /**
     * @return list<string>
     */
    private function filaAuditada(LineaModificacion $linea): array
    {
        $linea = $this->rubros->describir($linea);
        // La barra separa las celdas del detalle.
        $par = static fn (string $codigo, string $clave): string => str_replace('|', '/', trim($codigo.' - '.$linea->nombre($clave), ' -'));

        return [
            $par($linea->bpin, 'nombre_proyecto'),
            $par($linea->indicador, 'nombre_indicador'),
            $par($linea->meta, 'nombre_meta'),
            $par($linea->fuente, 'nombre_fuente'),
            $par($linea->dependencia, 'nombre_dependencia'),
            $linea->medioPago,
            self::LADOS[$linea->tipo] ?? $linea->tipo,
            AuditDetail::amount($linea->valor),
        ];
    }

    private static function dinero(float $valor): string
    {
        return '$'.number_format($valor, 2);
    }
}
