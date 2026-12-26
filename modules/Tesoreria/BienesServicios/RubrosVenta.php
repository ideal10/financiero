<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;

/**
 * Los rubros presupuestales de los ingresos por venta de bienes y servicios,
 * para mostrarlos en el buscador de la liquidación y encontrarlos por ellos:
 * las cuentas de la última vigencia de cada ingreso con cada una de sus
 * fuentes activas, medio de pago CSF y vigencia del gasto 1, como los escribe
 * el recaudo (AfectacionIngreso).
 *
 * La sección depende del centro de costo, que se escoge después: el código la
 * lleva como RubroLiquidacion::SECTION y al buscar sirve cualquiera de las de
 * los centros de costo.
 */
final readonly class RubrosVenta
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<string>  $codes
     * @return array<array-key, list<array{rubro: string, rubro_name: string}>> por código de ingreso; los que no tienen cuenta o fuente no salen
     */
    public function of(array $codes): array
    {
        $latest = $this->db->table('tesoingresos_ventas_det')->whereIn('codigo', $codes)->groupBy('codigo')->selectRaw('codigo, MAX(vigencia) AS vigencia');
        $rows = $this->db->table('tesoingresos_ventas_det as d')
            ->joinSub($latest, 'u', fn ($join) => $join->on('u.codigo', '=', 'd.codigo')->on('u.vigencia', '=', 'd.vigencia'))
            ->join('tesoingresos_ventas_fuentes as f', 'f.codigo', '=', 'd.codigo')
            ->where('f.estado', 'S')->where('d.cuentapres', '!=', '')
            ->distinct()->orderBy('d.codigo')->orderBy('d.cuentapres')->orderBy('f.fuente')
            ->get(['d.codigo', 'd.cuentapres', 'f.fuente'])->all();
        $budget = $rows === [] ? [] : (new RubroLiquidacion($this->db))->budget(array_map(static fn (object $row): array => [
            'account' => $row->cuentapres, 'source' => $row->fuente, 'section' => RubroLiquidacion::SECTION, 'medium' => 'CSF', 'expenseValidity' => 1, 'value' => 0,
        ], $rows));

        $rubros = [];
        foreach ($rows as $i => $row) {
            $rubros[(string) $row->codigo][] = ['rubro' => $budget[$i]['rubro'], 'rubro_name' => $budget[$i]['rubro_name']];
        }

        return $rubros;
    }

    /**
     * Los ingresos que tienen $term en el código o en el nombre
     * ($byName, los que encontró LiquidacionCatalog::incomes()) o en alguno de
     * sus rubros, cada uno con ellos.
     *
     * @param  list<IngresoLiquidable>  $incomes  todos
     * @param  list<IngresoLiquidable>  $byName
     * @return list<array<string, mixed>>
     */
    public function search(array $incomes, array $byName, string $term): array
    {
        $rubros = $this->of(array_column($incomes, 'code'));
        $named = array_column($byName, 'code');
        $sections = $this->db->table('centrocostos_seccionpresupuestal')->distinct()->pluck('id_sp')->map(strval(...))->all();
        $found = [];
        foreach ($incomes as $income) {
            $own = $rubros[$income->code] ?? [];
            if (in_array($income->code, $named, true) || self::hasRubro($own, $sections, $term)) {
                $found[] = $income->toArray() + ['rubros' => $own];
            }
        }

        return $found;
    }

    /**
     * @param  list<array{rubro: string, rubro_name: string}>  $rubros
     * @param  list<string>  $sections
     */
    private static function hasRubro(array $rubros, array $sections, string $term): bool
    {
        foreach ($rubros as $rubro) {
            foreach ($sections === [] ? [''] : $sections as $section) {
                if (CatalogoRubros::contiene(str_replace(RubroLiquidacion::SECTION, $section, $rubro['rubro']), $term)) {
                    return true;
                }
            }
        }

        return false;
    }
}
