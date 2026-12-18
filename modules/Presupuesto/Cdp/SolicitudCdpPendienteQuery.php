<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the CDP requests a CDP can be made from and their lines, as the
 * solicitudesCdp and seleccionarSolicitud actions of
 * presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.php did.
 *
 * Kept quirks, each with a test:
 * - every pending request is listed, of any fiscal year, newest number first;
 * - the requesting area's name comes from the active areas only;
 * - the lines keep the order they were stored in;
 * - the project is the code of the request's project id, '' when it has none.
 *
 * Deliberate difference, with a test: the expense type comes from the
 * account's prefix (see LineaSolicitudCdp).
 */
final readonly class SolicitudCdpPendienteQuery
{
    public function __construct(private Connection $db, private CdpBasicoCatalog $catalog)
    {
    }

    /**
     * @return list<SolicitudCdpPendiente>
     */
    public function pending(): array
    {
        return $this->requests()
            ->where('s.estado', SolicitudCdpPendiente::PENDING)
            ->orderByDesc('s.consecutivo')
            ->get()
            ->map(fn ($row): SolicitudCdpPendiente => SolicitudCdpPendiente::fromRow((array) $row))
            ->values()->all();
    }

    /**
     * A request in any state, locked for the rest of the transaction when
     * $lock is true.
     */
    public function find(int $id, bool $lock = false): ?SolicitudCdpPendiente
    {
        $query = $this->requests()->where('s.id', $id);
        if ($lock) {
            $query->lockForUpdate();
        }
        $row = $query->first();

        return $row === null ? null : SolicitudCdpPendiente::fromRow((array) $row);
    }

    /**
     * The lines of a request, with the names the screen shows.
     *
     * @return list<LineaSolicitudCdp>
     */
    public function lines(int $requestId): array
    {
        $expenseTypes = $this->catalog->expenseTypes();
        usort($expenseTypes, static fn (array $a, array $b): int => strlen($b['accountPrefix']) <=> strlen($a['accountPrefix']));
        $sections = array_column($this->catalog->budgetSections(), 'name', 'code');
        $validities = [];
        foreach ($this->catalog->expenseValidities() as $validity) {
            $validities[$validity['id']] = $validity['code'].' - '.$validity['name'];
        }
        $accountVersion = $this->db->table('cuentasccpet')->max('version');

        return $this->db->table('plan_solicitud_cdp_det as d')
            ->leftJoin('ccpproyectospresupuesto as p', 'p.id', '=', 'd.id_bpin')
            ->select('d.*', 'p.codigo as proyecto_codigo', 'p.nombre as proyecto_nombre')
            ->where('d.id_solicitud_cdp', $requestId)
            ->orderBy('d.id')
            ->get()
            ->map(function ($row) use ($expenseTypes, $sections, $validities, $accountVersion): LineaSolicitudCdp {
                $account = trim((string) $row->cuenta);
                $type = null;
                foreach ($expenseTypes as $candidate) {
                    if ($candidate['accountPrefix'] !== '' && str_starts_with($account, $candidate['accountPrefix'])) {
                        $type = $candidate;
                        break;
                    }
                }
                $program = trim((string) $row->indicador);
                $cpc = trim((string) $row->cpc);
                $source = trim((string) $row->fuente);
                $budgetSection = (string) $row->dependencia;
                $expenseValidity = (string) $row->id_vig_gasto;

                return new LineaSolicitudCdp(
                    expenseType: $type['id'] ?? '',
                    expenseTypeName: $type['name'] ?? '',
                    budgetSection: $budgetSection,
                    paymentMethod: (string) $row->medio_pago,
                    expenseValidity: $expenseValidity,
                    account: $account,
                    source: $source,
                    cpc: $cpc,
                    program: $program,
                    project: trim((string) ($row->proyecto_codigo ?? '')),
                    sectoralDetail: (string) $row->id_detalle_sectorial,
                    goal: (string) $row->meta,
                    value: (float) $row->valor,
                    names: [
                        'budgetSection' => $sections[$budgetSection] ?? '',
                        'expenseValidity' => $validities[$expenseValidity] ?? $expenseValidity,
                        'account' => (string) ($this->db->table('cuentasccpet')->where('codigo', $account)->where('version', $accountVersion)->value('nombre') ?? ''),
                        'source' => (string) ($this->catalog->sourceName($source) ?? ''),
                        'cpc' => $cpc === '' ? '' : (string) ($this->catalog->cpcName($cpc) ?? ''),
                        'project' => (string) ($row->proyecto_nombre ?? ''),
                        'program' => $program === '' ? '' : (string) ($this->catalog->programName($program) ?? ''),
                        ...$this->programmaticNames($program),
                    ],
                );
            })
            ->values()->all();
    }

    /**
     * The sector, program, subprogram and product an indicator code (MGA)
     * hangs from: its first 2, 4 and 7 digits.
     *
     * @return array{sector: string, plan: string, subprogram: string, product: string}
     */
    private function programmaticNames(string $indicator): array
    {
        if ($indicator === '') {
            return ['sector' => '', 'plan' => '', 'subprogram' => '', 'product' => ''];
        }

        $sector = substr($indicator, 0, 2);
        $plan = substr($indicator, 0, 4);
        $product = substr($indicator, 0, 7);
        $sectorName = $this->db->table('ccpetsectores')->where('codigo', $sector)->orderBy('id')->value('nombre');
        $planRow = $this->db->table('ccpetprogramas')->where('codigo', $plan)->orderBy('id')->first();
        $productName = $this->db->table('ccpetproductos')->where('cod_producto', $product)->orderBy('id')->value('producto');

        return [
            'sector' => $sectorName === null ? $sector : $sector.' - '.$sectorName,
            'plan' => $planRow === null ? $plan : $plan.' - '.$planRow->nombre,
            'subprogram' => $planRow === null ? '' : $planRow->codigo_subprograma.' - '.$planRow->nombre_subprograma,
            'product' => $productName === null ? $product : $product.' - '.$productName,
        ];
    }

    private function requests(): Builder
    {
        return $this->db->table('plan_solicitud_cdp as s')
            ->leftJoin('planacareas as a', function ($join): void {
                $join->on('a.codarea', '=', 's.id_area_solicitante')->where('a.estado', '=', 'S');
            })
            ->select('s.id', 's.vigencia', 's.consecutivo', 's.fecha_solicitud', 's.fecha_vencimiento', 's.id_area_solicitante', 's.objeto', 's.estado', 'a.nombrearea');
    }
}
