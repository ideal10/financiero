<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RubroProyecto;

/**
 * Reparte entre las metas el presupuesto y la ejecución de los proyectos.
 * Presupuesto no guarda la meta: lo de un rubro con varias se divide según lo
 * que cada una tiene en el banco.
 */
final readonly class RecursosPorMetaQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<Radiografia>  $proyectos  los de la vigencia
     * @return list<RecursoDeMeta>  sin los que no tienen ningún valor
     */
    public function de(array $proyectos, string $vigencia): array
    {
        $bancos = $this->db->table('plan_banco_proyectos')->where('estado', 'S')->orderBy('id')->get(['id', 'pdt_id', 'bpin', 'dependencia', 'responsable'])->keyBy('id');
        $delBanco = $this->delBanco($bancos, $vigencia);
        $areas = $this->db->table('planacareas')->pluck('nombrearea', 'codarea');

        $recursos = [];
        foreach ($proyectos as $proyecto) {
            foreach ($proyecto->rubros as $rubro) {
                // Lo que solo está en Presupuesto va sin meta.
                $porMeta = array_values($delBanco["{$proyecto->bpin}|{$rubro->llave()}"] ?? [['banco' => $bancos->get($proyecto->id), 'meta' => '', 'valor' => (float) $rubro->proyectado]]);
                $partes = self::repartirRubro($rubro, array_column($porMeta, 'valor'));
                foreach ($porMeta as $posicion => ['banco' => $banco, 'meta' => $meta]) {
                    if (array_filter($partes[$posicion]) !== []) {
                        $recursos[] = new RecursoDeMeta($proyecto, $rubro, (int) ($banco->pdt_id ?? 0), (string) $areas->get($banco->responsable ?? 0), $meta, count($porMeta) > 1, $partes[$posicion]);
                    }
                }
            }
        }

        return $recursos;
    }

    /**
     * Lo que cada proyecto activo tiene en el banco, por rubro y meta. Cada una
     * con el registro del banco al que pertenece: un BPIN puede estar en dos planes.
     *
     * @param  Collection<int, \stdClass>  $bancos
     * @return array<string, array<string, array{banco: \stdClass, meta: string, valor: float}>>  "bpin|llave del rubro" => "plan|meta" => lo suyo
     */
    private function delBanco(Collection $bancos, string $vigencia): array
    {
        $recursos = [];
        foreach ((new RenglonesQuery($this->db))->deProyectos($bancos->keys()->all(), $vigencia) as $renglon) {
            $banco = $bancos->get($renglon->proyecto);
            $llave = trim((string) $banco->bpin).'|'.RubroProyecto::llaveDe((string) $banco->dependencia, $renglon->indicador, $renglon->fuente, $renglon->medioPago);
            $meta = trim($renglon->meta);
            $valor = $recursos[$llave]["{$banco->pdt_id}|{$meta}"]['valor'] ?? 0.0;
            $recursos[$llave]["{$banco->pdt_id}|{$meta}"] = ['banco' => $banco, 'meta' => $meta, 'valor' => round($valor + $renglon->valor, 2)];
        }

        return $recursos;
    }

    /**
     * @param  list<float>  $pesos  el valor en el banco de cada meta
     * @return list<array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}>
     */
    private static function repartirRubro(RubroProyecto $rubro, array $pesos): array
    {
        $partes = array_map(static fn (float $peso): array => ['banco' => $peso], $pesos);
        foreach ([
            'definitivo' => $rubro->presupuesto->definitivo(),
            'certificado' => $rubro->certificado,
            'cdp' => $rubro->presupuesto->cdp,
            'rp' => $rubro->presupuesto->rp,
            'cxp' => $rubro->presupuesto->cxp,
            'egreso' => $rubro->presupuesto->egreso,
        ] as $campo => $valor) {
            foreach (self::repartir($valor, $pesos) as $posicion => $parte) {
                $partes[$posicion][$campo] = $parte;
            }
        }

        return $partes;
    }

    /**
     * La última parte se queda con los centavos, para que sumen el valor exacto.
     *
     * @param  list<float>  $pesos
     * @return list<float>
     */
    public static function repartir(float $valor, array $pesos): array
    {
        $total = array_sum($pesos);
        $ultima = count($pesos) - 1;
        $partes = [];
        $repartido = 0.0;
        foreach ($pesos as $posicion => $peso) {
            $parte = $posicion === $ultima ? round($valor - $repartido, 2) : round($valor * ($total > 0.0 ? $peso / $total : 1 / count($pesos)), 2);
            $repartido += $parte;
            $partes[] = $parte;
        }

        return $partes;
    }
}
