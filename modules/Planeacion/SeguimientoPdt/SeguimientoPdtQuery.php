<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use Illuminate\Database\Connection;
use Modules\Planeacion\MetasPlan\CatalogoIndicadores;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\MetasPlanQuery;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\MetasPlan\RecursosPorMetaQuery;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;

/**
 * Lee el seguimiento al plan. Lo programado sale del plan indicativo; lo
 * certificado, de los certificados vigentes; el presupuesto y la ejecución, de
 * la radiografía de cada proyecto, con las vigencias futuras que se ejecutan en
 * el año. Todo hasta la fecha de corte.
 *
 * La usan los dos seguimientos. Los errores de la lectura anterior están en
 * docs/es/planeacion/seguimiento-pdt.md y seguimiento-pdt-fuentes.md.
 */
final readonly class SeguimientoPdtQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  SeguimientoSearch::fromInput()
     * @param  string  $hoy  Y-m-d
     */
    public function seguimiento(array $input, string $hoy): SeguimientoPdt
    {
        $planes = (new MetasPlanQuery($this->db))->planes();
        $search = SeguimientoSearch::fromInput($input, $planes, $hoy);
        $plan = array_find($planes, static fn (array $plan): bool => $plan['id'] === $search->plan) ?? ['id' => 0, 'nombre' => '', 'vigencias' => [substr($hoy, 0, 4)]];
        $radiografias = new RadiografiaQuery($this->db);
        $proyectos = [];
        foreach ($plan['id'] === 0 ? [] : self::conEjecucion($search, $plan['vigencias']) as $vigencia) {
            $proyectos[$vigencia] = $radiografias->hastaCorte($vigencia, min($search->corte, "{$vigencia}-12-31"), $hoy);
        }

        return $this->conProyectos($search, $plan, $proyectos);
    }

    /**
     * El seguimiento con los proyectos ya leídos.
     *
     * @param  array{id: int, nombre: string, vigencias: list<string>}  $plan
     * @param  array<array-key, list<Radiografia>>  $proyectos  por vigencia
     */
    public function conProyectos(SeguimientoSearch $search, array $plan, array $proyectos): SeguimientoPdt
    {
        $metas = array_filter((new MetasPlanQuery($this->db))->metas($search->corte), static fn (MetaPlan $meta): bool => $meta->plan === $plan['id'] && $meta->activa);
        $repartidor = new RecursosPorMetaQuery($this->db);
        $porMeta = [];
        $sinMeta = [];
        foreach ($proyectos as $vigencia => $delAno) {
            foreach ($repartidor->de($delAno, (string) $vigencia) as $recurso) {
                if (isset($metas[$recurso->llaveMeta()])) {
                    $porMeta[$recurso->llaveMeta()]['p'.$recurso->proyecto->bpin][] = $recurso;
                } else {
                    $sinMeta[] = $recurso;
                }
            }
        }
        $catalogo = new CatalogoIndicadores($this->db);

        $seguidas = [];
        foreach ($metas as $llave => $meta) {
            $seguidas[] = new MetaSeguida($meta, $catalogo->de($meta->indicador), $search->vigencia, array_map(
                static fn (array $recursos): ProyectoDeMeta => self::proyecto($meta, $search->vigencia, $recursos),
                array_values($porMeta[$llave] ?? []),
            ));
        }
        usort($seguidas, static fn (MetaSeguida $una, MetaSeguida $otra): int => strnatcmp($una->meta->codigo, $otra->meta->codigo) ?: strcmp($una->meta->indicador, $otra->meta->indicador));

        return new SeguimientoPdt($search, $plan, $seguidas, $sinMeta);
    }

    /**
     * @param  non-empty-list<RecursoDeMeta>  $recursos  los del proyecto en la meta
     */
    private static function proyecto(MetaPlan $meta, string $vigencia, array $recursos): ProyectoDeMeta
    {
        $ultimo = array_last($recursos);
        $bpin = $ultimo->proyecto->bpin;
        $certificado = $vigencia === '' ? array_map(static fn (array $delAno): float => $delAno[$bpin] ?? 0.0, $meta->certificado) : [$meta->certificado[$vigencia][$bpin] ?? 0.0];

        $cantidad = round(array_sum($certificado), 2);

        return new ProyectoDeMeta(
            $bpin,
            trim($ultimo->proyecto->nombre),
            $ultimo->responsable,
            $ultimo->proyecto->vigencia,
            $cantidad,
            array_any($recursos, static fn (RecursoDeMeta $recurso): bool => $recurso->repartido),
            RecursoDeMeta::sumar(array_column($recursos, 'valores')),
            self::fuentes($recursos),
        );
    }

    /**
     * Lo que pone cada fuente, solo en valores: el certificado guarda una
     * cantidad para toda la meta, y la plata no dice cuánto hizo cada una.
     *
     * @param  non-empty-list<RecursoDeMeta>  $recursos
     * @return list<FuenteDeMeta>
     */
    private static function fuentes(array $recursos): array
    {
        $porFuente = [];
        foreach ($recursos as $recurso) {
            $porFuente["{$recurso->rubro->fuente}|{$recurso->rubro->medioPago}"][] = $recurso;
        }
        uksort($porFuente, strnatcmp(...));

        return array_map(static fn (array $suyos): FuenteDeMeta => new FuenteDeMeta(
            $suyos[0]->rubro->fuente,
            $suyos[0]->rubro->nombreFuente,
            $suyos[0]->rubro->medioPago,
            array_any($suyos, static fn (RecursoDeMeta $recurso): bool => $recurso->repartido),
            RecursoDeMeta::sumar(array_column($suyos, 'valores')),
        ), array_values($porFuente));
    }

    /**
     * Las vigencias que se leen en Presupuesto: la elegida o, en el
     * cuatrienio, las que habían empezado en la fecha de corte.
     *
     * @param  list<string>  $delPlan
     * @return list<string>
     */
    private static function conEjecucion(SeguimientoSearch $search, array $delPlan): array
    {
        return $search->vigencia !== '' ? [$search->vigencia] : array_values(array_filter($delPlan, static fn (string $vigencia): bool => $vigencia <= substr($search->corte, 0, 4)));
    }
}
