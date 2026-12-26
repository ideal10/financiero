<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use Illuminate\Database\Connection;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Lo que las modificaciones al proyecto suman o restan a cada rubro y
 * Presupuesto todavía no tiene. Presupuesto copia los rubros del acto de
 * Planeación al que se enlaza: desde ahí ya están en la ejecución, y contarlos
 * otra vez los duplicaría.
 *
 * Un rubro ya pasó si el acto de Presupuesto enlazado, sin anular, lo tiene
 * (aunque con otro valor: vale el de Presupuesto) o está finalizado. Se compara
 * sin la meta porque Presupuesto puede no guardarla. Cuentan los actos de
 * Planeación activos y los finalizados, como los que Presupuesto puede enlazar.
 */
final readonly class ModificacionesPorIncorporarQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array<string, array<string, float>>  "bpin|dependencia" => Renglon::llaveRubro() => valor, negativo si resta
     */
    public function deVigencia(string $vigencia): array
    {
        $actos = $this->db->table('plan_acuerdos')->where('vigencia', $vigencia)->where('estado', '!=', ActoModificable::ANULADO)->pluck('id_acuerdo');
        $enlazados = $this->db->table('ccpetacuerdos')->whereIn('plan_acuerdo_id', $actos)->where('estado', '!=', ActoModificable::ANULADO)->get(['id_acuerdo', 'plan_acuerdo_id', 'estado']);
        $pendientes = $actos->diff($enlazados->where('estado', ActoModificable::FINALIZADO)->pluck('plan_acuerdo_id'));
        $actoPlaneacion = $enlazados->pluck('plan_acuerdo_id', 'id_acuerdo');

        $sumas = [];
        foreach (TipoModificacion::cases() as $tipo) {
            $enPresupuesto = [];
            foreach ($this->db->table($tipo->tabla())->whereIn('id_acuerdo', $actoPlaneacion->keys())->get() as $fila) {
                $enPresupuesto[self::sinMeta($tipo, (int) $actoPlaneacion->get($fila->id_acuerdo), $fila)] = true;
            }
            $filas = $this->db->table($tipo->tablaPlaneacion())->whereIn('id_acuerdo', $pendientes)
                ->where('codigo_vigenciag', NuevaModificacionProyecto::VIGENCIA_GASTO)->get();
            foreach ($filas as $fila) {
                if (isset($enPresupuesto[self::sinMeta($tipo, (int) $fila->id_acuerdo, $fila)])) {
                    continue;
                }
                $rubro = &$sumas["{$fila->bpim}|{$fila->seccion_presupuestal}"][Renglon::llaveRubro((string) $fila->programatico, (string) $fila->meta, (string) $fila->fuente, (string) $fila->medio_pago)];
                $rubro = round(($rubro ?? 0.0) + $tipo->signo((string) $fila->{$tipo->columnaTipo()}) * (float) $fila->valor, 2);
                unset($rubro);
            }
        }

        return $sumas;
    }

    private static function sinMeta(TipoModificacion $tipo, int $acto, \stdClass $fila): string
    {
        return implode('|', [
            $acto, $tipo === TipoModificacion::Traslado ? $fila->tipo : '', $fila->bpim, $fila->seccion_presupuestal, $fila->codigo_vigenciag,
            Renglon::llaveRubro((string) $fila->programatico, '', (string) $fila->fuente, (string) $fila->medio_pago),
        ]);
    }
}
