<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\Documentos\Renglon;

/**
 * El cupo de los rubros de un proyecto en una vigencia: presupuesto inicial +
 * adiciones - reducciones + créditos - contracréditos, lo certificado y los
 * CDP. Solo la vigencia del gasto actual (1), como se certificaba.
 *
 * El rubro es el BPIN y la dependencia, no el registro del banco: dos
 * registros con el mismo BPIN gastan el mismo presupuesto.
 *
 * Muchas entidades presupuestan sin meta. Un rubro cuya meta no tiene
 * presupuesto propio gasta el del indicador, que es de todas sus metas: se le
 * descuentan los certificados y los CDP de todas ellas, y no solo los suyos.
 */
final readonly class CupoQuery
{
    private const string VIGENCIA_GASTO = '1';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los cupos de los renglones pedidos, por Renglon::llave().
     *
     * @param  list<Renglon>  $renglones
     * @return array<string, Cupo>
     */
    public function deRenglones(array $renglones, string $vigencia): array
    {
        $proyectos = $this->db->table('plan_banco_proyectos')
            ->whereIn('id', array_unique(array_map(static fn (Renglon $renglon): int => $renglon->proyecto, $renglones)))
            ->get(['id', 'bpin', 'dependencia'])->keyBy('id');
        $sumas = [];
        $cupos = [];
        foreach ($renglones as $renglon) {
            $proyecto = $proyectos->get($renglon->proyecto);
            if ($proyecto === null) {
                $cupos[$renglon->llave()] = new Cupo();

                continue;
            }
            [$definitivo, $certificado, $cdp] = $sumas["{$proyecto->bpin}|{$proyecto->dependencia}"]
                ??= $this->sumas((string) $proyecto->bpin, (string) $proyecto->dependencia, $vigencia);
            $rubro = $renglon->rubro();
            $sinMeta = Renglon::sinMeta($rubro);
            $propio = $definitivo[$rubro] ?? 0.0;
            $compartido = $rubro === $sinMeta || $propio == 0.0;
            // De las otras metas, solo las que tampoco tienen presupuesto propio gastan el del indicador.
            $gastan = static fn (string $otro): bool => $compartido
                ? Renglon::sinMeta($otro) === $sinMeta && ($otro === $sinMeta || ($definitivo[$otro] ?? 0.0) == 0.0)
                : $otro === $rubro;
            $cupos[$renglon->llave()] = new Cupo(
                round(($compartido ? 0.0 : $propio) + ($definitivo[$sinMeta] ?? 0), 2),
                round(array_sum(array_filter($certificado, $gastan, ARRAY_FILTER_USE_KEY)), 2),
                round(array_sum(array_filter($cdp, $gastan, ARRAY_FILTER_USE_KEY)), 2),
                "{$proyecto->bpin}|{$proyecto->dependencia}|".($compartido ? $sinMeta : $rubro),
                $compartido,
            );
        }

        return $cupos;
    }

    /**
     * El presupuesto definitivo, lo certificado y los CDP de un proyecto, por rubro.
     *
     * @return array{array<string, float>, array<string, float>, array<string, float>}
     */
    private function sumas(string $bpin, string $dependencia, string $vigencia): array
    {
        $definitivo = [];
        foreach (['CSF' => 'pp.valorcsf', 'SSF' => 'pp.valorssf'] as $medioPago => $columna) {
            self::sumar($definitivo, $this->db->table('ccpproyectospresupuesto as p')
                ->join('ccpproyectospresupuesto_presupuesto as pp', 'pp.codproyecto', '=', 'p.id')
                ->where('p.codigo', $bpin)->where('p.idunidadej', $dependencia)->where('p.vigencia', $vigencia)
                ->where('pp.vigencia_gasto', self::VIGENCIA_GASTO)
                ->select('pp.indicador_producto as indicador', 'pp.metas as meta', 'pp.id_fuente as fuente', $columna.' as valor')
                ->selectRaw('? as medio_pago', [$medioPago]));
        }
        $modificacion = fn (string $tabla): Builder => $this->db->table($tabla)
            ->where('bpim', $bpin)->where('seccion_presupuestal', $dependencia)->where('vigencia', $vigencia)
            ->where('codigo_vigenciag', self::VIGENCIA_GASTO)
            ->select('programatico as indicador', 'meta', 'fuente', 'medio_pago', 'valor');
        self::sumar($definitivo, $modificacion('ccpet_adiciones'));
        self::sumar($definitivo, $modificacion('ccpet_reducciones'), -1);
        self::sumar($definitivo, $modificacion('ccpet_traslados')->where('tipo', 'C'));
        self::sumar($definitivo, $modificacion('ccpet_traslados')->where('tipo', 'R'), -1);

        $certificado = [];
        self::sumar($certificado, $this->db->table('plan_solicitud_proyectos_det as d')
            ->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
            ->join('contrasolicitudproyecto as c', 'c.solicitud_id', '=', 'd.solicitud_id')
            ->where('b.bpin', $bpin)->where('b.dependencia', $dependencia)->where('c.estado', CertificadoProyecto::VIGENTE)->where('c.vigencia', $vigencia)
            ->select('d.indicador', 'd.meta', 'd.fuente', 'd.medio_pago', 'd.valor'));

        $cdps = fn (): Builder => $this->db->table('ccpetcdp_detalle')
            ->where('bpim', $bpin)->where('seccion_presupuestal', $dependencia)->where('vigencia', $vigencia)
            ->where('codigo_vigenciag', self::VIGENCIA_GASTO)
            ->select('indicador_producto as indicador', 'meta', 'fuente', 'medio_pago', 'valor');
        $cdp = [];
        self::sumar($cdp, $cdps()->where('tipo_mov', '201'));
        self::sumar($cdp, $cdps()->where('tipo_mov', 'like', '4%'), -1);

        return [$definitivo, $certificado, $cdp];
    }

    /**
     * @param  array<string, float>  $sumas  por Renglon::rubro()
     */
    private static function sumar(array &$sumas, Builder $query, int $signo = 1): void
    {
        foreach ($query->get() as $fila) {
            $rubro = Renglon::llaveRubro((string) $fila->indicador, (string) $fila->meta, (string) $fila->fuente, (string) $fila->medio_pago);
            $sumas[$rubro] = ($sumas[$rubro] ?? 0.0) + $signo * (float) $fila->valor;
        }
    }
}
