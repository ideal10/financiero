<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Almacen\Adquisiciones\CertificadoPaa;

/**
 * Los certificados del plan anual de adquisiciones con los que se puede
 * soportar una solicitud de CDP por contrato, y lo que ya se pidió de cada uno
 * (docs/es/presupuesto/solicitud-cdp.md).
 */
final readonly class CertificadosPaaQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los vigentes de ese año, del más nuevo al más viejo. A los que ninguna
     * solicitud tiene amarrados se les buscan las que piden lo mismo: las
     * anteriores a esta opción solo guardaron el código del plan.
     *
     * @param  int|null  $solicitud  la que se edita: lo suyo no cuenta como pedido
     * @return list<CertificadoPaaParaSolicitud>
     */
    public function deVigencia(string $vigencia, ?int $solicitud = null): array
    {
        $filas = $this->certificados()->where('c.vigencia', $vigencia)->where('c.estado', '!=', CertificadoPaa::VOIDED)->orderByDesc('c.codigo')->get();
        $solicitado = $this->solicitado($filas->pluck('id')->all(), $solicitud);
        $sinCertificado = $this->sinCertificado($vigencia, $solicitud);

        return $filas->map(static function (\stdClass $fila) use ($solicitado, $sinCertificado): CertificadoPaaParaSolicitud {
            $id = (int) $fila->id;
            $parecidas = isset($solicitado[$id]) ? [] : array_keys(array_filter(
                $sinCertificado[(int) $fila->paa_id] ?? [],
                static fn (float $valor): bool => abs($valor - (float) $fila->valor_solicitado) < 0.01,
            ));

            return self::desdeFila($fila, $solicitado[$id] ?? 0.0, $parecidas);
        })->values()->all();
    }

    /**
     * El de ese id, también si está anulado.
     *
     * @param  bool  $bloquear  dentro de una transacción: nadie más pide de él ni lo anula hasta que termine
     */
    public function deId(int $id, ?int $solicitud = null, bool $bloquear = false): ?CertificadoPaaParaSolicitud
    {
        if ($id === 0) {
            return null;
        }
        // Se bloquea solo el certificado, sin el plan, y de esa lectura sale lo que otro pudo cambiar mientras tanto.
        $actual = $bloquear ? (array) $this->db->table('inve_certificado_paa')->where('id', $id)->lockForUpdate()->first(['estado', 'fecha', 'valor_solicitado']) : [];
        $fila = $this->certificados()->where('c.id', $id)->first();

        return $fila === null ? null : self::desdeFila((object) [...(array) $fila, ...$actual], $this->solicitado([$id], $solicitud, $bloquear)[$id] ?? 0.0);
    }

    /** Los datos del plan son los que el certificado guardó al expedirse. */
    private function certificados(): Builder
    {
        return $this->db->table('inve_certificado_paa as c')
            ->leftJoin('contraplancompras as p', static fn ($join) => $join->on('p.codplan', '=', 'c.codigo_paa')->on('p.vigencia', '=', 'c.vigencia'))
            ->select('c.id', 'c.codigo', 'c.vigencia', 'c.fecha', 'c.estado', 'c.codigo_paa', 'c.descripcion', 'c.valor_solicitado', 'c.paa_descripcion', 'c.paa_modalidad', 'c.paa_responsable', 'p.id as paa_id');
    }

    /**
     * @param  list<int>  $parecidas
     */
    private static function desdeFila(\stdClass $fila, float $solicitado, array $parecidas = []): CertificadoPaaParaSolicitud
    {
        return new CertificadoPaaParaSolicitud(
            id: (int) $fila->id,
            consecutivo: (int) $fila->codigo,
            vigencia: (string) $fila->vigencia,
            fecha: (string) $fila->fecha,
            vigente: $fila->estado !== CertificadoPaa::VOIDED,
            paaId: (int) $fila->paa_id,
            paaCodigo: (string) $fila->codigo_paa,
            objeto: trim((string) ($fila->paa_descripcion ?? $fila->descripcion)),
            modalidad: str_replace('_', ' ', (string) $fila->paa_modalidad),
            responsable: trim((string) preg_replace('/\s+/u', ' ', (string) $fila->paa_responsable)),
            valor: round((float) $fila->valor_solicitado, 2),
            solicitado: $solicitado,
            parecidas: $parecidas,
        );
    }

    /**
     * Lo pedido de cada certificado en solicitudes sin anular.
     *
     * @param  list<int>  $certificados
     * @return array<int, float>
     */
    private function solicitado(array $certificados, ?int $excepto, bool $bloquear = false): array
    {
        $valores = $this->rubros($excepto)->whereIn('s.certificado_paa_id', $certificados)->when($bloquear, static fn (Builder $query) => $query->lockForUpdate())->get();

        return $valores->groupBy('certificado_paa_id')->map(static fn ($filas): float => round((float) $filas->sum('valor'), 2))->all();
    }

    /**
     * Lo que pide cada solicitud por contrato sin certificado, por plan y número.
     *
     * @return array<int, array<int, float>>
     */
    private function sinCertificado(string $vigencia, ?int $excepto): array
    {
        $sumas = [];
        $filas = $this->rubros($excepto)->where('s.vigencia', $vigencia)->where('s.certificado_paa_id', 0)->where('s.id_paa', '!=', 0)
            ->where('s.tipo_contrato_o_acto', NuevaSolicitudCdp::CONTRACT)->orderBy('s.consecutivo')->get();
        foreach ($filas as $fila) {
            $sumas[(int) $fila->id_paa][(int) $fila->consecutivo] = round(($sumas[(int) $fila->id_paa][(int) $fila->consecutivo] ?? 0.0) + (float) $fila->valor, 2);
        }

        return $sumas;
    }

    private function rubros(?int $excepto): Builder
    {
        return $this->db->table('plan_solicitud_cdp as s')
            ->join('plan_solicitud_cdp_det as d', 'd.id_solicitud_cdp', '=', 's.id')
            ->where('s.estado', '!=', SolicitudCdpRecorder::ANNULLED)
            ->when($excepto !== null, static fn (Builder $query) => $query->where('s.id', '!=', $excepto))
            ->select('s.certificado_paa_id', 's.id_paa', 's.consecutivo', 'd.valor');
    }
}
