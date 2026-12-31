<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\MetasPlanQuery;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\LineaRubro;
use Modules\Presupuesto\ConsolidadoRp\RepartoRubros;

/**
 * A qué proyectos, indicadores y metas del plan de desarrollo va cada
 * contrato, con lo comprometido, obligado y pagado del reporte de compromisos
 * (ConsolidadoRpQuery::valores()).
 *
 * El rubro trae el proyecto (BPIN) y el indicador, pero no la meta: las metas
 * son las que el proyecto tiene en el banco con ese indicador. Un contrato
 * solo de funcionamiento no aporta a ninguno.
 */
final readonly class AportesAlPlanQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     * @return array<int, list<AporteAlPlan>>  por el id del contrato, de mayor a menor compromiso
     */
    public function de(array $contratos, string $corte): array
    {
        if ($contratos === []) {
            return [];
        }
        $vigencias = array_unique(array_merge(...array_map(static fn (ContratoSeguido $seguido): array => array_map(static fn (RegistroLeido $registro): string => $registro->vigencia, self::registros($seguido)), $contratos)));
        $lineas = ['cdp' => $this->disponibilidades($vigencias, $corte), 'rp' => []];
        foreach ((new ConsolidadoRpQuery($this->db))->valores(new FiltrosConsolidadoRp(min($vigencias).'-01-01', $corte)) as $llave => $valor) {
            $lineas['rp'][RepartoRubros::documento($llave)][] = $valor;
        }

        $sumas = [];
        foreach ($contratos as $seguido) {
            $suyas = [];
            foreach (array_unique(array_map(static fn (RegistroLeido $registro): string => $registro->vigencia.'|'.$registro->cdp, self::registros($seguido))) as $cdp) {
                foreach ($lineas['cdp'][$cdp] ?? [] as $linea) {
                    self::sumar($suyas, $linea, $cdp, ['cdp' => (float) $linea->valor]);
                }
            }
            foreach ($seguido->contrato->rps as $rp) {
                foreach ($lineas['rp']["{$rp->vigencia}|{$rp->numero}"] ?? [] as ['linea' => $linea, 'compromiso' => $compromiso, 'obligacion' => $obligacion, 'pago' => $pago]) {
                    self::sumar($suyas, $linea, "{$rp->vigencia}|{$rp->cdp}", ['compromiso' => $compromiso, 'obligacion' => $obligacion, 'pago' => $pago]);
                }
            }
            $sumas[$seguido->contrato->principal->id] = $suyas;
        }

        return $this->conNombres($sumas);
    }

    /**
     * Las líneas de los CDP que llevan proyecto, con lo reversado restando.
     *
     * @param  array<array-key, string>  $vigencias
     * @return array<string, list<object>>  por "vigencia|número"
     */
    private function disponibilidades(array $vigencias, string $corte): array
    {
        $porCdp = [];
        foreach ($this->db->table('ccpetcdp_detalle as det')
            ->join('ccpetcdp as cab', static fn ($join) => $join->on('cab.consvigencia', '=', 'det.consvigencia')->on('cab.vigencia', '=', 'det.vigencia')->on('cab.tipo_mov', '=', 'det.tipo_mov'))
            ->whereIn('det.vigencia', $vigencias)->where('det.bpim', '!=', '')->where('cab.fecha', '<=', $corte)
            ->where(static fn ($tipo) => $tipo->where('det.tipo_mov', '201')->orWhere('det.tipo_mov', 'like', '4%'))
            ->selectRaw("det.vigencia, det.consvigencia, det.bpim, det.indicador_producto AS indicador, det.fuente, CASE WHEN det.tipo_mov = '201' THEN det.valor ELSE -det.valor END AS valor")->get() as $linea) {
            $porCdp[$linea->vigencia.'|'.$linea->consvigencia][] = $linea;
        }

        return $porCdp;
    }

    /**
     * @param  array<string, array<string, mixed>>  $sumas
     * @param  string  $cdp  "vigencia|número" del CDP de la línea
     * @param  array<string, float>  $valores
     */
    private static function sumar(array &$sumas, object $linea, string $cdp, array $valores): void
    {
        $bpin = trim((string) $linea->bpim);
        if ($bpin === '') {
            return;
        }
        $indicador = trim((string) $linea->indicador);
        $suma = $sumas["{$linea->vigencia}|{$bpin}|{$indicador}"] ?? ['vigencia' => (string) $linea->vigencia, 'bpin' => $bpin, 'indicador' => $indicador, 'fuentes' => [], 'cdps' => [], 'cdp' => 0.0, 'compromiso' => 0.0, 'obligacion' => 0.0, 'pago' => 0.0];
        $suma['fuentes'][trim((string) $linea->fuente)] = true;
        $suma['cdps'][$cdp] = true;
        foreach ($valores as $campo => $valor) {
            $suma[$campo] = round($suma[$campo] + $valor, 2);
        }
        $sumas["{$linea->vigencia}|{$bpin}|{$indicador}"] = $suma;
    }

    /**
     * @param  array<int, array<string, array<string, mixed>>>  $sumas
     * @return array<int, list<AporteAlPlan>>
     */
    private function conNombres(array $sumas): array
    {
        $todas = collect($sumas)->flatMap(static fn (array $suyas): array => array_values($suyas));
        // Si el BPIN está dos veces en el banco vale el registro activo; si todos están anulados, el último.
        $bancos = $this->db->table('plan_banco_proyectos')->whereIn('bpin', $todas->pluck('bpin')->unique())->orderByRaw("estado = 'S'")->orderBy('id')->get()->keyBy(static fn (object $banco): string => trim((string) $banco->bpin));
        $proyectos = $this->db->table('ccpproyectospresupuesto')->whereIn('codigo', $todas->pluck('bpin')->unique())->orderBy('vigencia')->pluck('nombre', 'codigo');
        $indicadores = $this->db->table('ccpetproductos')->whereIn('codigo_indicador', $todas->pluck('indicador')->unique())->orderBy('id')->get(['codigo_indicador', 'indicador_producto', 'producto'])->keyBy('codigo_indicador');
        $fuentes = $this->db->table('ccpet_fuentes_cuipo')->pluck('nombre', 'codigo_fuente');
        $sectores = $this->db->table('ccpetsectores')->pluck('nombre', 'codigo');
        $programas = $this->db->table('ccpetprogramas')->pluck('nombre', 'codigo');
        $planes = $this->db->table('plan_pdt')->pluck('nombre_pdt', 'id');
        $metas = $this->metas($bancos, $todas->pluck('vigencia')->unique()->all());
        $codigoNombre = static fn (string $codigo, Collection $nombres): string => trim($codigo.' - '.LineaRubro::texto((string) $nombres->get($codigo)), ' -');

        return array_map(static function (array $suyas) use ($bancos, $proyectos, $indicadores, $fuentes, $sectores, $programas, $planes, $metas, $codigoNombre): array {
            $aportes = array_map(static function (array $suma) use ($bancos, $proyectos, $indicadores, $fuentes, $sectores, $programas, $planes, $metas, $codigoNombre): AporteAlPlan {
                $banco = $bancos->get($suma['bpin']);
                $delProyecto = $metas["{$suma['vigencia']}|{$suma['bpin']}|{$suma['indicador']}"] ?? [];
                $aporte = new AporteAlPlan(
                    $suma['vigencia'],
                    $suma['bpin'],
                    LineaRubro::texto((string) ($banco->objeto ?? $proyectos->get($suma['bpin']) ?? '')),
                    $suma['indicador'],
                    LineaRubro::texto((string) $indicadores->get($suma['indicador'])?->indicador_producto),
                    LineaRubro::texto((string) $indicadores->get($suma['indicador'])?->producto),
                    // Los códigos del catálogo de productos van uno dentro del otro: el sector son sus dos primeros dígitos y el programa, los cuatro primeros.
                    $codigoNombre(substr($suma['indicador'], 0, 2), $sectores),
                    $codigoNombre(substr($suma['indicador'], 0, 4), $programas),
                    (string) $planes->get($banco->pdt_id ?? 0),
                    array_values(array_unique(array_merge(...array_map(static fn (MetaPlan $meta): array => array_values($meta->lineas), $delProyecto)))),
                    array_map(static fn (MetaPlan $meta): array => [
                        'codigo' => $meta->codigo,
                        'nombre' => $meta->nombre,
                        'unidad' => $meta->unidad,
                        'programado' => $meta->programado[$suma['vigencia']] ?? 0.0,
                        'certificado' => $meta->certificadoEn($suma['vigencia']),
                        'avance' => $meta->avance($suma['vigencia']),
                        'cuatrienio' => $meta->avanceCuatrienio(),
                    ], $delProyecto),
                );
                $aporte->cdps = array_map(strval(...), array_keys($suma['cdps']));
                foreach (array_keys($suma['fuentes']) as $fuente) {
                    $aporte->fuentes[(string) $fuente] = LineaRubro::texto((string) $fuentes->get($fuente));
                }
                foreach (['cdp', 'compromiso', 'obligacion', 'pago'] as $campo) {
                    $aporte->{$campo} = $suma[$campo];
                }

                return $aporte;
            }, array_values($suyas));
            usort($aportes, static fn (AporteAlPlan $uno, AporteAlPlan $otro): int => [$otro->compromiso, $otro->cdp] <=> [$uno->compromiso, $uno->cdp]);

            return $aportes;
        }, $sumas);
    }

    /**
     * @param  Collection<string, object>  $bancos  por BPIN
     * @param  list<string>  $vigencias
     * @return array<string, list<MetaPlan>>  por "vigencia|BPIN|indicador"
     */
    private function metas(Collection $bancos, array $vigencias): array
    {
        if ($bancos->isEmpty()) {
            return [];
        }
        $delPlan = (new MetasPlanQuery($this->db))->metas();
        $porId = $bancos->keyBy('id');
        $metas = [];
        foreach ($vigencias as $vigencia) {
            foreach ((new RenglonesQuery($this->db))->deProyectos($porId->keys()->all(), $vigencia) as $renglon) {
                $banco = $porId->get($renglon->proyecto);
                $llave = MetasPlanQuery::llave((int) $banco->pdt_id, $renglon->indicador, $renglon->meta);
                if (isset($delPlan[$llave])) {
                    $metas["{$vigencia}|".trim((string) $banco->bpin).'|'.trim($renglon->indicador)][$llave] = $delPlan[$llave];
                }
            }
        }

        return array_map(array_values(...), $metas);
    }

    /**
     * @return list<RegistroLeido>
     */
    private static function registros(ContratoSeguido $seguido): array
    {
        return [$seguido->contrato->principal, ...$seguido->contrato->adiciones, ...$seguido->contrato->repetidos];
    }
}
