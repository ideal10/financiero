<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * El saldo de un rubro, como lo calculaban HelperPresupuesto::getEstadoRubro()
 * (gastos e inversión) y getEstadoRubroIngreso() (ingresos) para los
 * buscadores de rubros de las modificaciones: apropiación inicial + adiciones
 * − reducciones + créditos − contracréditos − CDP expedidos netos de sus
 * reversiones (los ingresos no restan CDP ni suman traslados).
 *
 * Particularidades que se conservan, cada una con su prueba:
 * - adiciones, reducciones y traslados (y la inicial y los CDP de inversión)
 *   comparan por prefijo (`LIKE 'valor%'`), así que un clasificador vacío no
 *   filtra;
 * - en inversión, si el proyecto no tiene presupuesto inicial con esa meta,
 *   la meta deja de filtrar en todo el cálculo;
 * - con el área apagada en `configbasica`, solo cuentan las filas cuyo
 *   producto o servicio (clasificador en adiciones) no es nulo;
 * - cada componente se redondea a 2 decimales antes de sumarlos (salvo en
 *   ingresos, que redondean solo el resultado).
 */
final readonly class SaldoRubroModificacion
{
    public function __construct(private Connection $db)
    {
    }

    public function saldo(LineaModificacion $linea, string $vigencia): float
    {
        return $linea->tipo === LineaModificacion::INGRESO ? $this->ingreso($linea, $vigencia) : $this->gasto($linea, $vigencia);
    }

    private function ingreso(LineaModificacion $linea, string $vigencia): float
    {
        $inicial = $this->suma($this->db->table('ccpetinicialing')
            ->where('cuenta', $linea->cuenta)->where('fuente', $linea->fuente)->where('vigencia', $vigencia)
            ->where('seccion_presupuestal', $linea->dependencia)->where('medio_pago', $linea->medioPago)
            ->where('vigencia_gasto', $linea->vigenciaGasto));
        $filtro = fn (string $tabla): Builder => $this->db->table($tabla)
            ->where('cuenta', 'like', $linea->cuenta.'%')->where('fuente', 'like', $linea->fuente.'%')
            ->where('vigencia', 'like', $vigencia.'%')->where('seccion_presupuestal', 'like', $linea->dependencia.'%')
            ->where('codigo_vigenciag', 'like', $linea->vigenciaGasto.'%')->where('medio_pago', 'like', $linea->medioPago.'%')
            ->where('tipo_cuenta', LineaModificacion::INGRESO);

        return round($inicial + $this->suma($filtro('ccpet_adiciones')) - $this->suma($filtro('ccpet_reducciones')), 2);
    }

    private function gasto(LineaModificacion $linea, string $vigencia): float
    {
        $sinArea = (string) ($this->db->table('configbasica')->where('estado', 'S')->value('area') ?? '') !== 'S';
        $meta = $linea->meta;

        if ($linea->esInversion()) {
            $proyecto = fn (string $meta): Builder => $this->db->table('ccpproyectospresupuesto as p')
                ->join('ccpproyectospresupuesto_presupuesto as pp', 'p.id', '=', 'pp.codproyecto')
                ->where('p.codigo', 'like', $linea->bpin.'%')->where('pp.id_fuente', 'like', $linea->fuente.'%')
                ->where('pp.indicador_producto', 'like', $linea->indicador.'%')->where('p.vigencia', 'like', $vigencia.'%')
                ->where('pp.vigencia_gasto', 'like', $linea->vigenciaGasto.'%')->where('p.idunidadej', 'like', $linea->dependencia.'%')
                ->where('pp.metas', 'like', $meta.'%');
            if (! $proyecto($meta)->exists()) {
                $meta = '';
            }
            $inicial = (float) ($proyecto($meta)->sum($linea->medioPago === 'CSF' ? 'pp.valorcsf' : 'pp.valorssf') ?? 0);
            $cdp = fn (): Builder => $this->db->table('ccpetcdp_detalle')
                ->where('bpim', 'like', $linea->bpin.'%')->where('fuente', 'like', $linea->fuente.'%')
                ->where('indicador_producto', 'like', $linea->indicador.'%')->where('vigencia', 'like', $vigencia.'%')
                ->where('codigo_vigenciag', 'like', $linea->vigenciaGasto.'%')->where('medio_pago', 'like', $linea->medioPago.'%')
                ->where('seccion_presupuestal', 'like', $linea->dependencia.'%')->where('meta', 'like', $meta.'%');
            $cuenta = '';
        } else {
            $inicialQuery = $this->db->table('ccpetinicialgastosfun')
                ->where('cuenta', $linea->cuenta)->where('fuente', $linea->fuente)->where('vigencia', $vigencia)
                ->where('seccion_presupuestal', $linea->dependencia)->where('medio_pago', $linea->medioPago)
                ->where('vigencia_gasto', $linea->vigenciaGasto);
            $inicial = $this->suma($sinArea ? $inicialQuery->whereNotNull('producto_servicio') : $inicialQuery);
            $cdp = function () use ($linea, $vigencia, $sinArea): Builder {
                $query = $this->db->table('ccpetcdp_detalle')
                    ->where('cuenta', $linea->cuenta)->where('fuente', $linea->fuente)->where('vigencia', $vigencia)
                    ->where('seccion_presupuestal', $linea->dependencia)->where('medio_pago', $linea->medioPago)
                    ->where('codigo_vigenciag', $linea->vigenciaGasto);

                return $sinArea ? $query->whereNotNull('productoservicio') : $query;
            };
            $cuenta = $linea->cuenta;
        }
        $cdps = $this->suma($cdp()->where('tipo_mov', '201')) - $this->suma($cdp()->where('tipo_mov', 'like', '4%'));

        $modificacion = function (string $tabla, string $columnaCpc) use ($linea, $vigencia, $cuenta, $meta, $sinArea): Builder {
            $query = $this->db->table($tabla)
                ->where('cuenta', 'like', $cuenta.'%')->where('fuente', 'like', $linea->fuente.'%')
                ->where('vigencia', 'like', $vigencia.'%')->where('seccion_presupuestal', 'like', $linea->dependencia.'%')
                ->where('codigo_vigenciag', 'like', $linea->vigenciaGasto.'%')->where('medio_pago', 'like', $linea->medioPago.'%')
                ->where('programatico', 'like', ($linea->esInversion() ? $linea->indicador : '').'%')
                ->where('bpim', 'like', ($linea->esInversion() ? $linea->bpin : '').'%')
                ->where('meta', 'like', $meta.'%');

            return $sinArea ? $query->whereNotNull($columnaCpc) : $query;
        };

        $adicion = round($this->suma($modificacion('ccpet_adiciones', 'clasificador')), 2);
        $reduccion = round($this->suma($modificacion('ccpet_reducciones', 'producto_servicio')), 2);
        $credito = round($this->suma($modificacion('ccpet_traslados', 'producto_servicio')->where('tipo', LineaModificacion::CREDITO)), 2);
        $contracredito = round($this->suma($modificacion('ccpet_traslados', 'producto_servicio')->where('tipo', LineaModificacion::CONTRACREDITO)), 2);
        $definitivo = round($inicial, 2) + ($adicion - $reduccion) + ($credito - $contracredito);

        return round($definitivo - round($cdps, 2), 2);
    }

    private function suma(Builder $query): float
    {
        return (float) ($query->sum('valor') ?? 0);
    }
}
