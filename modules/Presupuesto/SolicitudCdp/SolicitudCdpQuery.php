<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\VigenciaFutura;

/**
 * Reads a CDP request as its screen shows it, as the visualizar action of
 * planeacion/solicitudCdp/controllers/cdp_controller.php did: the header
 * with the names of its codes, the lines, the future years, the project
 * certificates its lines come from and the CDP made from it.
 *
 * Deliberate difference, with a test: the request is found by its fiscal
 * year and number, and the arrows go to the previous and next number of
 * the year (the legacy screen took the id, and its arrows walked the ids of
 * every year).
 */
final readonly class SolicitudCdpQuery
{
    public function __construct(private Connection $db, private SolicitudCdpCatalog $catalog)
    {
    }

    public function idOf(string $fiscalYear, int $number): ?int
    {
        $id = $this->db->table('plan_solicitud_cdp')->where('vigencia', $fiscalYear)->where('consecutivo', $number)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->table('plan_solicitud_cdp as s')
            ->leftJoin('planacareas as a', 'a.codarea', '=', 's.id_area_solicitante')
            ->leftJoin('ccpetsectores as se', function ($join): void {
                $join->on('se.codigo', '=', 's.sector')->where('se.version', '=', $this->db->raw('(SELECT MAX(version) FROM ccpetsectores)'));
            })
            ->select('s.*', 'a.nombrearea', 'se.nombre as nombre_sector')
            ->where('s.id', $id)
            ->first();
        if ($row === null) {
            return null;
        }
        $fiscalYear = (string) $row->vigencia;
        $number = (int) $row->consecutivo;
        $lines = $this->lines($id);
        $expenseTypes = array_column($this->catalog->expenseTypes((string) $row->tipo_presupuesto), 'name', 'code');

        return [
            'id' => $id,
            'fiscalYear' => $fiscalYear,
            'number' => $number,
            'requestDate' => (string) $row->fecha_solicitud,
            'expiryDate' => (string) $row->fecha_vencimiento,
            'status' => (string) $row->estado,
            'areaCode' => (string) $row->id_area_solicitante,
            'areaName' => (string) ($row->nombrearea ?? ''),
            'procurement' => $this->catalog->procurementEntry((int) $row->id_paa),
            'procurementCertificate' => (new CertificadosPaaQuery($this->db))->deId((int) $row->certificado_paa_id, $id)?->toArray(),
            'budgetType' => (string) $row->tipo_presupuesto,
            'expenseType' => (string) $row->tipo_gasto,
            'expenseTypeName' => (string) ($expenseTypes[(string) $row->tipo_gasto] ?? ''),
            'sector' => (string) $row->sector,
            'sectorName' => (string) ($row->nombre_sector ?? ''),
            'documentType' => (int) $row->tipo_contrato_o_acto,
            'contractType' => (int) $row->tipo_contrato,
            'actNumber' => (int) $row->numero_acto === 0 ? '' : (string) $row->numero_acto,
            'actDate' => str_starts_with((string) $row->fecha_acto, '0000') ? '' : (string) $row->fecha_acto,
            'purpose' => (string) $row->objeto,
            'lines' => array_map(static fn (LineaSolicitud $line): array => $line->toArray(), $lines),
            'total' => round(array_sum(array_map(static fn (LineaSolicitud $line): float => $line->value, $lines)), 2),
            'futureYears' => (new VigenciasFuturasSolicitud(
                (string) $row->numero_vigencia_futura,
                (string) $row->objeto_vigencia_futura,
                $this->db->table('plan_solicitud_cdp_vigencias_futuras')->where('solicitud_id', $id)->orderBy('id')->get()
                    ->map(fn ($line): VigenciaFutura => VigenciaFutura::fromRow((array) $line))->values()->all(),
            ))->toArray(),
            'certificates' => array_values(array_map(
                static fn (CertificadoParaSolicitud $certificate): array => $certificate->toArray(),
                (new CertificadosProyectoQuery($this->db))->deIds(array_map(static fn (LineaSolicitud $line): int => $line->certificate, $lines), $id),
            )),
            'cdp' => $this->db->table('ccpet_solicitud_cdp as cs')
                ->join('ccpetcdp as c', function ($join): void {
                    $join->on('c.consvigencia', '=', 'cs.consecutivo')->on('c.vigencia', '=', 'cs.vigencia')->where('c.tipo_mov', '=', '201')->where('c.estado', '!=', 'N');
                })
                ->where('cs.id_solicitud_cdp', $id)
                ->orderByDesc('cs.id')
                ->value('cs.consecutivo'),
            'previous' => $this->db->table('plan_solicitud_cdp')->where('vigencia', $fiscalYear)->where('consecutivo', '<', $number)->max('consecutivo'),
            'next' => $this->db->table('plan_solicitud_cdp')->where('vigencia', $fiscalYear)->where('consecutivo', '>', $number)->min('consecutivo'),
        ];
    }

    /**
     * The request's lines in the order they were stored, with the names of
     * their codes.
     *
     * @return list<LineaSolicitud>
     */
    public function lines(int $id): array
    {
        $sections = array_column($this->catalog->budgetSections(), 'name', 'code');
        $validities = array_column($this->catalog->expenseValidities(), 'name', 'code');

        return $this->db->table('plan_solicitud_cdp_det as d')
            ->leftJoin('ccpproyectospresupuesto as p', 'p.id', '=', 'd.id_bpin')
            ->select('d.*', 'p.codigo as proyecto_codigo', 'p.nombre as proyecto_nombre')
            ->where('d.id_solicitud_cdp', $id)
            ->orderBy('d.id')
            ->get()
            ->map(function ($row) use ($sections, $validities): LineaSolicitud {
                $row = (array) $row;
                $indicator = trim((string) $row['indicador']);

                return LineaSolicitud::fromRow($row, [
                    'budgetSection' => (string) ($sections[(string) $row['dependencia']] ?? ''),
                    'expenseValidity' => (string) ($validities[(string) $row['id_vig_gasto']] ?? ''),
                    'account' => $this->catalog->accountName(trim((string) $row['cuenta'])),
                    'source' => $this->catalog->sourceName(trim((string) $row['fuente'])),
                    'cpc' => $this->catalog->cpcName(trim((string) $row['cpc'])),
                    'project' => $indicator === '' ? '' : (string) ($row['proyecto_nombre'] ?? ''),
                    'program' => $indicator === '' ? '' : (string) ($this->db->table('ccpetproductos')->where('codigo_indicador', $indicator)->value('indicador_producto') ?? ''),
                ]);
            })
            ->values()->all();
    }
}
