<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads what a CDP request prints besides the screen's fields: its detail
 * (`plan_solicitud_cdp_det`) with the names of every code, its sectoral
 * codes and future-year commitments, the spending authorizer and who made
 * it (`ccpet_auditoria`), through the query builder. A query that fails reads
 * as no rows, as the legacy page's did.
 */
final class SolicitudCdpRepository
{
    /** The `ccpet_funciones.nombre` of CDP requests in the audit log. */
    private const string AUDIT_FUNCTION = 'Solicitud Cdp';

    /** `configbasica.orden` of municipalities, whose mayor authorizes every request. */
    private const string MUNICIPALITY = 'Mnpal';

    /** `configbasica.tipo_entidad` of entities whose office secretary authorizes, unnamed. */
    private const string REGIONAL = 'RG';

    private const array CONTRACT_TYPES = [
        1 => 'OBRA',
        2 => 'CONSULTORA DE SERVICIO',
        3 => 'SUMINISTRO Y/O COMPRAVENTA',
        4 => 'PRESTACIÓN DE SERVICIOS',
    ];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param  string  $printedBy  the name of the user printing, shown as
     *                             its maker when the audit log has nobody
     * @param  string|null  $authorizerSignature  the scanned signature
     *                                            printed on the authorizer's card
     */
    public function request(SolicitudCdpPrintRequest $print, string $printedBy = '', ?string $authorizerSignature = null): SolicitudCdp
    {
        $names = [];
        $operatingLines = $this->operatingLines($print, $names);
        $investmentLines = $this->investmentLines($print, $names);
        $isContract = $print->documentType === SolicitudCdpPrintRequest::CONTRACT;
        [$sectoralDetails, $sectoralExpenses] = $this->sectoralCodes($print);
        $madeBy = (string) $this->value(
            $this->db->table('ccpet_auditoria as a')
                ->select('a.usuario')
                ->join('ccpet_funciones as f', 'f.id', '=', 'a.ccpet_funciones_id')
                ->where('f.nombre', self::AUDIT_FUNCTION)
                ->where('a.consecutivo', $print->number)
                ->orderBy('a.id')
                ->limit(1),
            $print->number !== '',
        );

        return new SolicitudCdp(
            number: $print->number,
            requestDate: SolicitudCdpPrintRequest::printedDate($print->requestDate),
            expiryDate: SolicitudCdpPrintRequest::printedDate($print->expiryDate),
            fiscalYear: $print->fiscalYear(),
            requester: $print->requester(),
            authorizer: $this->authorizer($print, $authorizerSignature),
            procurementPlan: $print->procurementPlan,
            procurementMethod: $print->procurementMethod,
            budgetType: $print->budgetType,
            expenseType: $print->budgetType === SolicitudCdpPrintRequest::OPERATING ? $this->expenseType($print->expenseTypeCode) : '',
            sectorCode: $print->budgetType === SolicitudCdpPrintRequest::INVESTMENT ? $print->sectorCode : '',
            sectorName: $print->budgetType === SolicitudCdpPrintRequest::INVESTMENT ? mb_strtoupper($print->sectorName) : '',
            isContract: $isContract,
            contractType: $isContract ? (self::CONTRACT_TYPES[$print->contractType] ?? 'OTRO') : '',
            actNumber: $print->actNumber,
            actDate: SolicitudCdpPrintRequest::printedDate($print->actDate),
            purpose: $print->purpose,
            section: 'ADMINISTRACIÓN CENTRAL',
            sectionComponent: (string) $this->value(
                $this->db->table('plan_solicitud_cdp_det as s')
                    ->select('d.nombre')
                    ->join('pptoseccion_presupuestal as d', 's.dependencia', '=', 'd.id_seccion_presupuestal')
                    ->where('s.id_solicitud_cdp', $print->id)
                    ->limit(1),
            ),
            dependency: mb_strtoupper($print->requestingArea),
            operatingLines: $operatingLines,
            investmentLines: $investmentLines,
            items: $this->items($print, $names),
            sectoralDetails: $sectoralDetails,
            sectoralExpenses: $sectoralExpenses,
            futureYears: $this->futureYears($print->id),
            madeBy: $madeBy !== '' ? $madeBy : $printedBy,
            certificates: implode(', ', array_column($this->rows(
                $this->db->table('plan_solicitud_cdp_det as d')->join('contrasolicitudproyecto as c', 'c.codigo', '=', 'd.certificado_id')
                    ->select('c.consecutivo')->where('d.id_solicitud_cdp', $print->id)->distinct()->orderBy('c.consecutivo'),
            ), 'consecutivo')),
            procurementCertificate: $this->procurementCertificate($print->id),
        );
    }

    /** "328 del 09/12/2026", o '' si la solicitud no tiene certificado del plan de adquisiciones. */
    private function procurementCertificate(int $requestId): string
    {
        $row = $this->first($this->db->table('plan_solicitud_cdp as s')->join('inve_certificado_paa as c', 'c.id', '=', 's.certificado_paa_id')->select('c.codigo', 'c.fecha')->where('s.id', $requestId));

        return $row === [] ? '' : $row['codigo'].' del '.SolicitudCdpPrintRequest::printedDate((string) $row['fecha']);
    }

    /**
     * The spending authorizer: in a municipality, the mayor; elsewhere, the
     * head of the requesting area, unnamed for operating expenses, and an
     * unnamed office secretary in regional entities.
     */
    private function authorizer(SolicitudCdpPrintRequest $print, ?string $signature): Signatory
    {
        $entity = $this->first($this->db->table('configbasica')->select('tipo_entidad', 'orden')->limit(1));

        if (($entity['orden'] ?? '') === self::MUNICIPALITY) {
            $mayor = $this->first($this->db->table('planaccargos')->select('codcargo', 'nombrecargo')->where('nombrecargo', 'like', '%ALCALDE%')->where('estado', 'S')->limit(1));
            $position = (string) ($mayor['nombrecargo'] ?? '');

            return new Signatory(
                $this->holderName((string) ($mayor['codcargo'] ?? '')),
                mb_strtoupper($position !== '' ? $position : 'ALCALDE'),
                $signature,
            );
        }

        if ($print->budgetType === SolicitudCdpPrintRequest::OPERATING) {
            return new Signatory('', '', $signature);
        }

        if (($entity['tipo_entidad'] ?? '') === self::REGIONAL) {
            return new Signatory('', 'SECRETARIO DE DESPACHO', $signature);
        }

        $head = $this->first(
            $this->db->table('planaccargos')->select('codcargo', 'nombrecargo')->where('codpadre', 1)->where('dependencia', $print->requestingAreaCode)->where('estado', 'S')->limit(1),
            $print->requestingAreaCode !== '',
        );

        return new Signatory($this->holderName((string) ($head['codcargo'] ?? '')), mb_strtoupper((string) ($head['nombrecargo'] ?? '')), $signature);
    }

    /**
     * The name of who holds a position, in capitals.
     */
    private function holderName(string $positionId): string
    {
        $document = (string) $this->value($this->db->table('planestructura_terceros')->select('cedulanit')->where('codcargo', $positionId)->where('estado', 'S'), $positionId !== '');
        $name = TerceroRecord::name($this->first($this->db->table('terceros')->select(TerceroRecord::NAME_COLUMNS)->where('cedulanit', $document), $document !== ''));

        return mb_strtoupper($name);
    }

    private function expenseType(string $code): string
    {
        return mb_strtoupper((string) $this->value(
            $this->db->table('cuentasccpet')->select('nombre')->where('codigo', $code)->where('nivel', 3)->where('version', $this->budgetVersion()),
        ));
    }

    /**
     * The health (19) and education (22) sectors' sectoral detail and
     * sectoral expense codes, for investment requests.
     *
     * @return array{list<array{code: string, name: string}>, list<array{code: string, name: string}>}
     */
    private function sectoralCodes(SolicitudCdpPrintRequest $print): array
    {
        $sector = $print->sectorCode;
        if ($print->budgetType !== SolicitudCdpPrintRequest::INVESTMENT || ($sector != 19 && $sector != 22)) {
            return [[], []];
        }

        $rows = $this->rows(
            $this->db->table('plan_solicitud_cdp_det as det')
                ->select('co.codigo as codigo_sectorial', 'co.concepto as nombre_sectorial', 'ga.codigo as codigo_gasto', 'ga.concepto as nombre_gasto', 'det.id_detalle_sectorial as sectorial_detalle', 'det.id_sectorial_gasto as sectorial_gasto')
                ->leftJoin('ppto_codigos_sectoriales as co', 'det.id_detalle_sectorial', '=', 'co.codigo')
                ->leftJoin('cuipo_sec_prog_gastos as ga', 'det.id_sectorial_gasto', '=', 'ga.codigo')
                ->where('det.id_solicitud_cdp', $print->id),
        );

        $details = fn (array $row): array => ['code' => (string) $row['codigo_sectorial'], 'name' => (string) $row['nombre_sectorial']];
        $expenses = fn (array $row): array => ['code' => (string) $row['codigo_gasto'], 'name' => (string) $row['nombre_gasto']];

        if ($sector == 22) {
            return [array_map($details, $rows), []];
        }

        return [
            array_values(array_map($details, array_filter($rows, fn (array $row): bool => $row['sectorial_detalle'] != 0))),
            array_values(array_map($expenses, array_filter($rows, fn (array $row): bool => $row['sectorial_gasto'] != 0))),
        ];
    }

    /**
     * @return array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}|null
     */
    private function futureYears(int $requestId): ?array
    {
        $request = $this->first($this->db->table('plan_solicitud_cdp')->select('numero_vigencia_futura', 'objeto_vigencia_futura', 'total_vigencia_futura')->where('id', $requestId));
        if ((float) ($request['total_vigencia_futura'] ?? 0) <= 0) {
            return null;
        }

        return [
            'agreementNumber' => (string) $request['numero_vigencia_futura'],
            'purpose' => (string) $request['objeto_vigencia_futura'],
            'total' => (float) $request['total_vigencia_futura'],
            'rows' => array_map(fn (array $row): array => [
                'year' => (string) $row['vigencia'],
                'sector' => (string) $row['sector'],
                'source' => (string) $row['fuente'],
                'project' => (string) $row['proyecto'],
                'value' => (float) $row['valor'],
            ], $this->rows($this->db->table('plan_solicitud_cdp_vigencias_futuras')->select('vigencia', 'sector', 'fuente', 'proyecto', 'valor')->where('solicitud_id', $requestId)->orderBy('id'))),
        ];
    }

    /**
     * The operating budget lines with the names of each level of their
     * account; records the names of their accounts and sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>
     */
    private function operatingLines(SolicitudCdpPrintRequest $print, array &$names): array
    {
        $rows = $this->rows($this->db->table('plan_solicitud_cdp_det')->select('cuenta', 'cpc', 'fuente', 'valor')->where('id_solicitud_cdp', $print->id)->where('indicador', '')->orderBy('id'));

        $version = $this->budgetVersion();
        $lines = [];
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $levels = [];
            foreach ([3, 5, 8, 11] as $length) {
                $code = substr($account, 0, $length);
                $levels[] = $code.' - '.$this->accountName($version, $code);
            }
            $accountName = $this->accountName($version, $account);
            $sourceName = $this->sourceName((string) $row['fuente']);
            $cpcName = ! empty($row['cpc']) ? $this->cpcName((string) $row['cpc']) : '';

            $names[$account] = $accountName;
            $names[(string) $row['fuente']] = $sourceName;

            $lines[] = [
                'budgetType' => $levels[0],
                'expenseType' => $levels[1],
                'expenseDivision' => $levels[2],
                'expenseSubdivision' => $levels[3],
                'account' => "{$account} - {$accountName}",
                'cpc' => $row['cpc'].' - '.$cpcName,
                'source' => $row['fuente'].' - '.$sourceName,
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The investment budget lines with the names of their programmatic
     * chain; records the names of their projects, goals and sources in
     * $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>
     */
    private function investmentLines(SolicitudCdpPrintRequest $print, array &$names): array
    {
        $rows = $this->rows(
            $this->db->table('plan_solicitud_cdp_det as s')
                ->select('s.indicador', 'b.codigo as bpin', 's.fuente', 's.cuenta', 's.valor', 's.meta')
                ->leftJoin('ccpproyectospresupuesto as b', 's.id_bpin', '=', 'b.id')
                ->where('s.id_solicitud_cdp', $print->id)
                ->where('s.indicador', '!=', '')
                ->orderBy('s.id'),
        );

        $fiscalYear = $print->fiscalYear();
        $lines = [];
        foreach ($rows as $row) {
            $indicator = (string) $row['indicador'];
            $bpin = (string) ($row['bpin'] ?? '');
            $goal = (string) $row['meta'];
            $sector = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $program = $this->first($this->db->table('ccpetprogramas')->select('nombre', 'codigo_subprograma', 'nombre_subprograma')->where('codigo', 'like', $programCode));
            $productCode = substr($indicator, 0, 7);
            $projectName = (string) $this->value($this->db->table('ccpproyectospresupuesto')->select('nombre')->where('codigo', $bpin)->where('vigencia', $fiscalYear));
            $sourceName = $this->sourceName((string) $row['fuente']);
            $goalName = $goal !== '' ? $this->goalName($fiscalYear, $bpin, $indicator, $goal) : '';

            $names[$bpin] = $projectName;
            $names[$goal] = $goalName;
            $names[(string) $row['fuente']] = $sourceName;

            $lines[] = [
                'sector' => $sector.' - '.$this->value($this->db->table('ccpetsectores')->select('nombre')->where('codigo', $sector)),
                'program' => $programCode.' - '.($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => $productCode.' - '.$this->value($this->db->table('ccpetproductos')->distinct()->select('producto')->where('cod_producto', 'like', $productCode)),
                'indicator' => $indicator.' - '.$this->value($this->db->table('ccpetproductos')->select('indicador_producto')->where('codigo_indicador', 'like', $indicator)),
                'bpin' => $bpin.' - '.$projectName,
                'goal' => $goal.' - '.$goalName,
                'source' => $row['fuente'].' - '.$sourceName,
                'account' => (string) $row['cuenta'],
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The budget items of the request, coded and described as the entity's
     * item format (`configbasica.formato_rubro`) asks, with the lines of the
     * same item added up.
     *
     * @param  array<string, string>  $names
     * @return list<array{code: string, description: string, value: float}>
     */
    private function items(SolicitudCdpPrintRequest $print, array $names): array
    {
        $rows = $this->rows(
            $this->db->table('plan_solicitud_cdp_det as s')
                ->select('s.cuenta', 's.fuente', 's.indicador', 'b.codigo as bpin', 's.meta', 's.valor', 's.dependencia', 'v.codigo as vigencia_gasto', 's.medio_pago')
                ->leftJoin('ccpproyectospresupuesto as b', 's.id_bpin', '=', 'b.id')
                ->leftJoin('ccpet_vigenciadelgasto as v', 's.id_vig_gasto', '=', 'v.codigo')
                ->where('s.id_solicitud_cdp', $print->id)
                ->orderBy('s.id'),
        );

        $format = $this->value($this->db->table('configbasica')->select('formato_rubro')->where('estado', 'S')) ?? '';
        $items = [];
        foreach ($rows as $row) {
            $source = (string) $row['fuente'];
            $indicator = (string) $row['indicador'];
            $bpin = (string) ($row['bpin'] ?? '');
            $goal = (string) $row['meta'];
            $sourceText = "{$source} ".($names[$source] ?? '');
            if ($indicator === '') {
                $code = $row['cuenta'].'-'.$source;
                $description = ($names[(string) $row['cuenta']] ?? '').' - '.$sourceText;
            } elseif ($format == 2) {
                $code = "{$indicator}-{$bpin}-{$source}-{$row['dependencia']}-{$row['vigencia_gasto']}-{$row['medio_pago']}";
                $description = $names[$bpin] ?? '';
            } else {
                $subprogram = (string) $this->value($this->db->table('ccpetprogramas')->select('codigo_subprograma')->where('codigo', 'like', substr($indicator, 0, 4)));
                $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).".{$subprogram}.".substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                if ($goal !== '') {
                    $code = "{$program}-{$bpin}-{$goal}-{$source}";
                    $description = 'Proyecto: '.($names[$bpin] ?? '').' - Meta: '.($names[$goal] ?? '').' - '.$sourceText;
                } else {
                    $code = "{$program}-{$bpin}-{$source}";
                    $description = ($names[$bpin] ?? '').' - '.$sourceText;
                }
            }

            $items[$code] ??= ['code' => $code, 'description' => $description, 'value' => 0.0];
            $items[$code]['value'] += (float) $row['valor'];
        }

        return array_values($items);
    }

    private function sourceName(string $source): string
    {
        return (string) $this->value($this->db->table('ccpet_fuentes_cuipo')->select('nombre')->where('codigo_fuente', $source));
    }

    /**
     * An account's name in the CCPET version, followed by its auxiliary's
     * when the code carries one ("2.1.1.01-01").
     */
    private function accountName(mixed $version, string $account): string
    {
        $parts = explode('-', $account);
        $name = (string) $this->value($this->db->table('cuentasccpet')->select('nombre')->where('codigo', $parts[0])->where('version', $version));

        if (! empty($parts[1])) {
            return $name.' - '.$this->value(
                $this->db->table('cuentasccpet')->select('nombre_auxiliar')->where('codigo', $parts[0])->where('codigo_auxiliar', $parts[1])->where('version', $version),
            );
        }

        return $name;
    }

    /**
     * The name of a CPC product: a transportable good below 5, a service
     * from 5 on.
     */
    private function cpcName(string $cpc): string
    {
        $table = substr($cpc, 0, 1) < 5 ? 'ccpetbienestransportables' : 'ccpetservicios';

        return (string) $this->value($this->db->table($table)->select('titulo')->where('grupo', 'like', $cpc.'%')->limit(1));
    }

    private function goalName(string $fiscalYear, string $bpin, string $indicator, string $goal): string
    {
        return (string) $this->value(
            $this->db->table('plan_inscripcion_proyectos as cab')
                ->select('det.nombre')
                ->join('plan_banco_proyectos as pro', 'pro.id', '=', 'cab.banco_proyecto_id')
                ->join('plan_indicativo_cab as ind', 'ind.pdt_id', '=', 'pro.pdt_id')
                ->join('plan_indicativo_det_metas as det', 'ind.id', '=', 'det.plan_id')
                ->where('cab.vigencia', $fiscalYear)
                ->where('pro.bpin', $bpin)
                ->where('det.indicador', $indicator)
                ->where('det.codigo', $goal),
            $fiscalYear !== '',
        );
    }

    private function budgetVersion(): mixed
    {
        return $this->value($this->db->table('cuentasccpet')->selectRaw('MAX(version)')) ?? 1;
    }

    /**
     * The first column of the first row, or null when there is none.
     *
     * @param  bool  $when  false to skip the query (a legacy query that
     *                      could not run with an empty value)
     */
    private function value(Builder $query, bool $when = true): mixed
    {
        $row = $this->first($query, $when);

        return $row === [] ? null : reset($row);
    }

    /**
     * @return array<string, mixed>
     */
    private function first(Builder $query, bool $when = true): array
    {
        return $this->rows($query, $when)[0] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query, bool $when = true): array
    {
        if (! $when) {
            return [];
        }

        try {
            return $query->get()->map(fn (object $row): array => (array) $row)->all();
        } catch (QueryException) {
            return [];
        }
    }
}
