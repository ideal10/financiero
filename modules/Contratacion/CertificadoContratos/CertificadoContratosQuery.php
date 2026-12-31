<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los contratos que se le certifican a un tercero. Reemplaza
 * Modelos/Presupuesto/Herramientas/CertificadoContratosTerceroModel.php.
 *
 * Como la anterior, cada punto con su prueba:
 * - solo los registros aprobados (`A`) que no son adiciones; las adiciones no
 *   salen ni suman;
 * - el periodo mira la fecha de inicio y, si no tiene, la del registro;
 * - lo pagado son las órdenes en estado `P` de los RP vigentes del CDP a nombre
 *   del tercero;
 * - sin tipo en el registro, vale el de la solicitud de su CDP.
 *
 * Nada se une con `terceros` ni entre tablas por texto: la collation cambia de
 * una entidad a otra (ver Modules\Tesoreria\Tercero\TerceroNames).
 */
final readonly class CertificadoContratosQuery
{
    private const string INICIO = "COALESCE(NULLIF(fecha_inicio, '0000-00-00'), fecha)";

    public function __construct(private Connection $db)
    {
    }

    /**
     * @throws InvalidCertificadoContratos si el tercero no existe
     */
    public function certificado(FiltrosCertificado $filtros): CertificadoContratos
    {
        $contratista = $this->contratista($filtros->documento)
            ?? throw new InvalidCertificadoContratos('No hay un tercero con ese documento. Búsquelo con el botón del campo.');
        $filas = $this->db->table('ccp_registro_contrato')
            ->where('tercero', $contratista->documento)
            ->where('estado', 'A')
            ->where(static fn ($query) => $query->where('es_adicion', 0)->orWhereNull('es_adicion'))
            ->whereRaw(self::INICIO.' BETWEEN ? AND ?', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->orderBy('vigencia')->orderByRaw(self::INICIO)->orderBy('codigo')
            ->get(['id', 'codigo', 'contrato', 'vigencia', 'cdp', 'fecha', 'fecha_inicio', 'fecha_terminacion', 'objeto', 'valor', 'tipo_documento', 'tipo_contrato']);
        $pagado = $this->pagado($filas, $contratista->documento);
        $solicitudes = $this->solicitudes($filas);
        $funciones = (new FuncionesContrato($this->db))->de($filas->pluck('id')->map(intval(...))->all());
        $fecha = static fn (?string $valor): ?string => $valor === null || str_starts_with($valor, '0000') ? null : $valor;

        return new CertificadoContratos($filtros, $contratista, $filas->map(static function (object $fila) use ($filtros, $pagado, $solicitudes, $funciones, $fecha): ContratoCertificado {
            $cdp = "{$fila->vigencia}|{$fila->cdp}";
            $solicitud = $solicitudes[$cdp] ?? null;

            return new ContratoCertificado(
                (int) $fila->id,
                trim((string) $fila->vigencia),
                (string) $fila->codigo,
                trim((string) $fila->contrato),
                trim((string) $fila->objeto),
                (int) $fila->tipo_contrato ?: (int) ($solicitud->tipo_contrato ?? 0),
                (int) $fila->tipo_documento ?: (int) ($solicitud->tipo_contrato_o_acto ?? 0),
                (float) $fila->valor,
                $pagado[$cdp] ?? 0.0,
                $fecha($fila->fecha_inicio) ?? (string) $fila->fecha,
                $fecha($fila->fecha_terminacion),
                $filtros->fechaExpedicion,
                $funciones[(int) $fila->id] ?? [],
            );
        })->all());
    }

    /** El departamento de la entidad, que el certificado dice junto a su nombre. */
    public function departamento(): string
    {
        $codigo = $this->db->table('configbasica')->where('estado', 'S')->value('depto');

        return $codigo === null ? '' : trim((string) $this->db->table('danedpto')->where('danedpto', $codigo)->value('nombredpto'));
    }

    private function contratista(string $documento): ?Contratista
    {
        $fila = $this->db->table('terceros as t')->leftJoin('docindentidad as d', 'd.id_tipodocid', '=', 't.tipodoc')
            ->where('t.cedulanit', $documento)
            ->select(['t.cedulanit', 't.codver', 't.tipodoc', 'd.nombre as tipo_documento', ...array_map(static fn (string $columna): string => 't.'.$columna, TerceroRecord::NAME_COLUMNS)])
            ->first();

        return $fila === null ? null : Contratista::fromRow($fila);
    }

    /**
     * Lo pagado de cada contrato, por "vigencia|CDP".
     *
     * @param  Collection<int, object>  $contratos
     * @return array<string, float>
     */
    private function pagado(Collection $contratos, string $documento): array
    {
        $cdps = [];
        foreach ($this->db->table('ccpetrp')->where('tercero', $documento)->whereNotIn('estado', ['N', 'R'])
            ->whereIn('vigencia', self::valores($contratos, 'vigencia'))->whereIn('idcdp', self::valores($contratos, 'cdp'))
            ->distinct()->get(['vigencia', 'consvigencia', 'idcdp']) as $rp) {
            $cdps["{$rp->vigencia}|{$rp->consvigencia}"][] = "{$rp->vigencia}|{$rp->idcdp}";
        }
        if ($cdps === []) {
            return [];
        }

        $pagado = [];
        foreach ($this->db->table('tesoordenpago as op')
            ->join('tesoordenpago_det as det', static fn ($join) => $join->on('det.id_orden', '=', 'op.id_orden')->where('det.tipo_mov', '201'))
            ->where('op.estado', 'P')->whereIn('op.vigencia', self::valores($contratos, 'vigencia'))
            ->whereIn('op.id_rp', array_map(static fn (string $rp): string => explode('|', $rp)[1], array_keys($cdps)))
            ->groupBy('op.vigencia', 'op.id_rp')
            ->selectRaw('op.vigencia, op.id_rp, SUM(det.valor) AS valor')->get() as $orden) {
            foreach ($cdps["{$orden->vigencia}|{$orden->id_rp}"] ?? [] as $cdp) {
                $pagado[$cdp] = ($pagado[$cdp] ?? 0.0) + (float) $orden->valor;
            }
        }

        return $pagado;
    }

    /**
     * El tipo que dice la solicitud de cada CDP, por "vigencia|CDP".
     *
     * @param  Collection<int, object>  $contratos
     * @return array<string, object>
     */
    private function solicitudes(Collection $contratos): array
    {
        $solicitudes = [];
        foreach ($this->db->table('ccpet_solicitud_cdp as sc')->join('plan_solicitud_cdp as ps', 'ps.id', '=', 'sc.id_solicitud_cdp')
            ->whereIn('sc.vigencia', self::valores($contratos, 'vigencia'))->whereIn('sc.consecutivo', self::valores($contratos, 'cdp'))
            ->orderBy('sc.id')->get(['sc.vigencia', 'sc.consecutivo', 'ps.tipo_contrato_o_acto', 'ps.tipo_contrato']) as $solicitud) {
            $solicitudes["{$solicitud->vigencia}|{$solicitud->consecutivo}"] ??= $solicitud;
        }

        return $solicitudes;
    }

    /**
     * @param  Collection<int, object>  $contratos
     * @return list<string>
     */
    private static function valores(Collection $contratos, string $columna): array
    {
        return $contratos->pluck($columna)->map(strval(...))->unique()->values()->all();
    }
}
