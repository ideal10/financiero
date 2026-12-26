<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\CertificadoProyecto\CupoQuery;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Presupuesto\Cdp\VigenciaFutura;

/**
 * Los certificados de proyecto de los que puede salir una solicitud de CDP,
 * con sus rubros, lo certificado y lo que ya se pidió de cada uno
 * (docs/es/presupuesto/solicitud-cdp.md).
 *
 * El rubro es el que gasta el certificado según CupoQuery: varias metas que
 * Presupuesto tiene juntas son un solo rubro y se suman.
 */
final readonly class CertificadosProyectoQuery
{
    /** Un certificado solo respalda rubros de la vigencia actual. */
    public const string VIGENCIA_GASTO = '1';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los vigentes de ese año, del más nuevo al más viejo. A los que ninguna
     * solicitud tiene amarrados se les buscan las que piden lo mismo: las
     * anteriores a esta opción no dicen de qué certificado salieron.
     *
     * @param  int|null  $solicitud  la que se edita: lo suyo no cuenta como pedido
     * @return list<CertificadoParaSolicitud>
     */
    public function deVigencia(string $vigencia, ?int $solicitud = null): array
    {
        return $this->leer(
            $this->certificados()->where('c.vigencia', $vigencia)->where('c.estado', CertificadoProyecto::VIGENTE)->orderByDesc('c.consecutivo'),
            $solicitud,
            $this->sinCertificado($vigencia, $solicitud),
        );
    }

    /**
     * Los de esos id, también los anulados.
     *
     * @param  list<int>  $ids
     * @param  bool  $bloquear  dentro de una transacción: nadie más pide de ellos ni los anula hasta que termine
     * @return array<int, CertificadoParaSolicitud>  por id
     */
    public function deIds(array $ids, ?int $solicitud = null, bool $bloquear = false): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }
        if ($bloquear) {
            $this->db->table('contrasolicitudproyecto')->whereIn('codigo', $ids)->orderBy('codigo')->lockForUpdate()->get(['codigo']);
        }
        $certificados = $this->leer($this->certificados()->whereIn('c.codigo', $ids)->orderBy('c.consecutivo'), $solicitud, [], $bloquear);

        return array_combine(array_column($certificados, 'id'), $certificados);
    }

    /**
     * Las solicitudes de CDP sin anular que tienen rubros del certificado.
     *
     * @return list<array{number: int, year: string}>
     */
    public function solicitudesDe(int $certificado): array
    {
        return $this->db->table('plan_solicitud_cdp as s')
            ->where('s.estado', '!=', SolicitudCdpRecorder::ANNULLED)
            ->whereExists(static fn (Builder $rubros) => $rubros->selectRaw('1')->from('plan_solicitud_cdp_det as d')->whereColumn('d.id_solicitud_cdp', 's.id')->where('d.certificado_id', $certificado))
            ->orderBy('s.id')->get(['s.consecutivo', 's.vigencia'])
            ->map(static fn (\stdClass $fila): array => ['number' => (int) $fila->consecutivo, 'year' => (string) $fila->vigencia])->values()->all();
    }

    private function certificados(): Builder
    {
        return $this->db->table('contrasolicitudproyecto as c')
            ->join('plan_solicitud_proyectos_cab as s', 's.id', '=', 'c.solicitud_id')
            ->leftJoin('planacareas as a', 'a.codarea', '=', 's.solicita')
            ->select('c.codigo', 'c.consecutivo', 'c.vigencia', 'c.fecha', 'c.estado', 'c.observaciones', 'c.solicitud_id', 's.solicita', 'a.nombrearea', 's.numero_vigencia_futura', 's.objeto_vigencia_futura');
    }

    /**
     * @param  array<int, array<string, float>>  $sinCertificado  sinCertificado()
     * @return list<CertificadoParaSolicitud>
     */
    private function leer(Builder $query, ?int $solicitud, array $sinCertificado, bool $bloquear = false): array
    {
        $filas = $query->get();
        $rubros = $this->rubros($filas->pluck('solicitud_id', 'codigo')->all(), $filas->pluck('vigencia', 'codigo')->all());
        $solicitado = $this->solicitado($filas->pluck('codigo')->all(), $solicitud, $bloquear);
        $futuras = $this->db->table('plan_solicitud_proyectos_cab_vigencias_futuras')->whereIn('solicitud_id', $filas->pluck('solicitud_id'))->orderBy('id')->get()->groupBy('solicitud_id');

        return $filas->map(static function (\stdClass $fila) use ($rubros, $solicitado, $futuras, $sinCertificado): CertificadoParaSolicitud {
            $id = (int) $fila->codigo;
            $lineas = $rubros[$id] ?? [];

            return new CertificadoParaSolicitud(
                $id,
                (int) $fila->consecutivo,
                (string) $fila->vigencia,
                (string) $fila->fecha,
                $fila->estado === CertificadoProyecto::VIGENTE,
                trim((string) $fila->observaciones),
                (string) $fila->solicita,
                (string) $fila->nombrearea,
                (int) $fila->solicitud_id,
                new VigenciasFuturasSolicitud(
                    (string) $fila->numero_vigencia_futura,
                    (string) $fila->objeto_vigencia_futura,
                    $futuras->get($fila->solicitud_id, collect())->map(static fn (\stdClass $futura): VigenciaFutura => VigenciaFutura::fromRow((array) $futura))->values()->all(),
                ),
                array_map(static fn (LineaSolicitud $linea): RubroCertificado => new RubroCertificado($linea, $solicitado[$id][$linea->budgetKey()] ?? 0.0), $lineas),
                isset($solicitado[$id]) ? [] : self::parecidas($lineas, $sinCertificado),
            );
        })->values()->all();
    }

    /**
     * Los rubros de cada certificado, con lo certificado como valor.
     *
     * @param  array<int, int>  $solicitudes  certificado => solicitud de proyecto
     * @param  array<int, string>  $vigencias  certificado => vigencia
     * @return array<int, array<string, LineaSolicitud>>
     */
    private function rubros(array $solicitudes, array $vigencias): array
    {
        $filas = $this->db->table('plan_solicitud_proyectos_det')->whereIn('solicitud_id', array_unique($solicitudes))->orderBy('id')->get()->groupBy('solicitud_id');
        $porVigencia = [];
        foreach ($solicitudes as $certificado => $solicitud) {
            foreach ($filas->get($solicitud, []) as $fila) {
                $porVigencia[$vigencias[$certificado]][] = [$certificado, new Renglon((int) $fila->banco_proyecto_id, trim((string) $fila->indicador), (string) $fila->meta, trim((string) $fila->fuente), (string) $fila->medio_pago, (float) $fila->valor)];
            }
        }

        $rubros = [];
        foreach ($porVigencia as $vigencia => $renglones) {
            $cupos = (new CupoQuery($this->db))->deRenglones(array_column($renglones, 1), (string) $vigencia);
            $nombres = $this->nombres(array_column($renglones, 1), (string) $vigencia);
            foreach ($renglones as [$certificado, $renglon]) {
                if ($cupos[$renglon->llave()]->rubro === '') {
                    // Su proyecto ya no está en el banco: no hay de qué rubro pedirlo.
                    continue;
                }
                [$bpin, $dependencia, $indicador, $meta, $fuente, $medioPago] = explode('|', $cupos[$renglon->llave()]->rubro);
                $linea = new LineaSolicitud(
                    budgetSection: $dependencia,
                    paymentMethod: $medioPago,
                    expenseValidity: self::VIGENCIA_GASTO,
                    account: '',
                    source: $fuente,
                    cpc: '',
                    value: $renglon->valor,
                    program: $indicador,
                    project: $bpin,
                    projectId: (int) ($nombres['proyectos'][$bpin]->id ?? 0),
                    goal: $meta,
                    names: [
                        'budgetSection' => (string) ($nombres['secciones'][$dependencia] ?? ''),
                        'expenseValidity' => (string) ($nombres['vigencias'][self::VIGENCIA_GASTO] ?? ''),
                        'account' => '',
                        'source' => (string) ($nombres['fuentes'][$fuente] ?? ''),
                        'cpc' => '',
                        'project' => (string) ($nombres['proyectos'][$bpin]->nombre ?? ''),
                        'program' => (string) ($nombres['indicadores'][$indicador] ?? ''),
                    ],
                    certificate: $certificado,
                );
                $otra = $rubros[$certificado][$linea->budgetKey()] ?? null;
                $rubros[$certificado][$linea->budgetKey()] = $otra === null ? $linea : $otra->withValue(round($otra->value + $linea->value, 2));
            }
        }

        return $rubros;
    }

    /**
     * @param  list<Renglon>  $renglones
     * @return array{proyectos: array<string, \stdClass>, indicadores: array<string, string>, fuentes: array<string, string>, secciones: array<string, string>, vigencias: array<string, string>}
     */
    private function nombres(array $renglones, string $vigencia): array
    {
        $catalogo = new SolicitudCdpCatalog($this->db);
        $bpins = $this->db->table('plan_banco_proyectos')->whereIn('id', array_unique(array_column($renglones, 'proyecto')))->pluck('bpin')->unique();

        return [
            'proyectos' => $this->db->table('ccpproyectospresupuesto')->whereIn('codigo', $bpins)->where('vigencia', $vigencia)->get(['id', 'codigo', 'nombre'])->keyBy('codigo')->all(),
            'indicadores' => $this->db->table('ccpetproductos')->whereIn('codigo_indicador', array_unique(array_column($renglones, 'indicador')))->pluck('indicador_producto', 'codigo_indicador')->all(),
            'fuentes' => $this->db->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', array_unique(array_column($renglones, 'fuente')))->pluck('nombre', 'codigo_fuente')->all(),
            'secciones' => array_column($catalogo->budgetSections(), 'name', 'code'),
            'vigencias' => array_column($catalogo->expenseValidities(), 'name', 'code'),
        ];
    }

    /**
     * Lo pedido de cada certificado en solicitudes sin anular, por rubro.
     *
     * @param  list<int>  $certificados
     * @return array<int, array<string, float>>
     */
    private function solicitado(array $certificados, ?int $excepto, bool $bloquear): array
    {
        return $this->porRubro($this->rubrosSolicitados($excepto)->whereIn('d.certificado_id', $certificados)->when($bloquear, static fn (Builder $query) => $query->lockForUpdate()), 'certificado_id');
    }

    /**
     * Lo que piden las solicitudes de inversión sin certificado, por número y rubro.
     *
     * @return array<int, array<string, float>>
     */
    private function sinCertificado(string $vigencia, ?int $excepto): array
    {
        return $this->porRubro($this->rubrosSolicitados($excepto)->where('s.vigencia', $vigencia)->where('d.certificado_id', 0)->where('d.indicador', '!=', '')->orderBy('s.consecutivo'), 'consecutivo');
    }

    private function rubrosSolicitados(?int $excepto): Builder
    {
        return $this->db->table('plan_solicitud_cdp_det as d')
            ->join('plan_solicitud_cdp as s', 's.id', '=', 'd.id_solicitud_cdp')
            ->leftJoin('ccpproyectospresupuesto as p', 'p.id', '=', 'd.id_bpin')
            ->where('s.estado', '!=', SolicitudCdpRecorder::ANNULLED)
            ->when($excepto !== null, static fn (Builder $query) => $query->where('s.id', '!=', $excepto))
            ->select('d.*', 's.consecutivo', 'p.codigo as proyecto_codigo');
    }

    /**
     * @return array<int, array<string, float>>
     */
    private function porRubro(Builder $query, string $columna): array
    {
        $sumas = [];
        foreach ($query->get() as $fila) {
            $linea = LineaSolicitud::fromRow((array) $fila);
            $sumas[(int) $fila->{$columna}][$linea->budgetKey()] = round(($sumas[(int) $fila->{$columna}][$linea->budgetKey()] ?? 0.0) + $linea->value, 2);
        }

        return $sumas;
    }

    /**
     * Las solicitudes que piden de todos los rubros del certificado el mismo valor.
     *
     * @param  array<string, LineaSolicitud>  $rubros
     * @param  array<int, array<string, float>>  $sinCertificado
     * @return list<int>
     */
    private static function parecidas(array $rubros, array $sinCertificado): array
    {
        return $rubros === [] ? [] : array_keys(array_filter($sinCertificado, static fn (array $pedido): bool => array_all(
            $rubros,
            static fn (LineaSolicitud $linea, string $llave): bool => isset($pedido[$llave]) && abs($pedido[$llave] - $linea->value) < 0.01,
        )));
    }
}
