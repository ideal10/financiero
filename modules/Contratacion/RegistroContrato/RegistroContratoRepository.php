<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads what a contract registration prints besides the screen's fields:
 * its scope items (`ccp_registro_contrato_det`), the budget breakdown of its
 * CDP request (`plan_solicitud_cdp_det`, or the CDP's own detail when it has
 * no request), the CDP's budget items (`ccpetcdp_detalle`, creation
 * movement) and who registered it (`ccpet_auditoria`), through the query
 * builder. A query that fails reads as no rows, as the legacy page's did,
 * and a "first row" is the first of the whole result (no LIMIT the legacy
 * query did not have).
 */
final class RegistroContratoRepository
{
    /** The CDP movement that creates it; reversals are not part of the registration. */
    private const string CREATION = '201';

    /** The `ccpet_funciones.nombre` of contract registrations in the audit log. */
    private const string AUDIT_FUNCTION = 'Registro Contrato';

    private const array CONTRACT_TYPES = [
        1 => 'Obra',
        2 => 'Consultora servicio',
        3 => 'Suministro y/o compraventa',
        4 => 'Prestación de servicios',
    ];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param  string  $printedBy  the name of the user printing, who
     *                             certifies when the audit log does not
     *                             say who registered it
     */
    public function registration(RegistroContratoPrintRequest $print, string $printedBy = ''): RegistroContrato
    {
        $fiscalYear = $print->fiscalYear();
        $requestId = (int) ($this->value(
            $this->db->table('ccpet_solicitud_cdp')->select('id_solicitud_cdp')->where('consecutivo', $print->cdpNumber)->where('vigencia', $fiscalYear),
            $print->cdpNumber !== '',
        ) ?? 0);

        $names = [];
        $operatingLines = $this->operatingLines($print, $requestId, $names);
        $investmentLines = $this->investmentLines($print, $requestId, $names);
        $audit = $this->audit($print->number);
        $registeredBy = (string) ($audit['usuario'] ?? '');
        $registeredById = (string) ($audit['cedula'] ?? '');
        $isContract = $print->documentType === RegistroContratoPrintRequest::CONTRACT;

        return new RegistroContrato(
            number: $print->number,
            date: RegistroContratoPrintRequest::printedDate($print->date),
            cdpNumber: $print->cdpNumber,
            fiscalYear: $fiscalYear,
            amount: $print->amount,
            certifier: $this->certifier($registeredBy, $registeredById, $printedBy),
            procurementPlan: $print->procurementPlan,
            procurementMethod: $print->procurementMethod,
            budgetType: (int) ($this->value($this->db->table('plan_solicitud_cdp')->select('tipo_presupuesto')->where('id', $requestId)) ?? 0),
            isContract: $isContract,
            isAdministrativeAct: $print->documentType === RegistroContratoPrintRequest::ADMINISTRATIVE_ACT,
            contractType: $isContract ? (self::CONTRACT_TYPES[$print->contractType] ?? 'Otro') : '',
            contractNumber: $print->contractNumber,
            actNumber: $print->actNumber,
            actDate: RegistroContratoPrintRequest::printedDate($print->actDate),
            durationMonths: $print->durationMonths,
            durationDays: $print->durationDays,
            hasGuarantees: $print->hasGuarantees,
            contractorDocument: $print->contractorDocument,
            contractorName: $print->contractorName,
            bankAccount: $print->bankAccount,
            purpose: $print->purpose,
            paymentTerms: $print->paymentTerms,
            scope: $this->scope($print->number, $fiscalYear),
            operatingLines: $operatingLines,
            investmentLines: $investmentLines,
            items: $this->items($print, $names),
            madeBy: $registeredBy !== '' ? $registeredBy : $printedBy,
        );
    }

    /**
     * Who registered the contract, as the audit log has them, with the
     * position they hold; the user printing when the log has nobody.
     */
    private function certifier(string $registeredBy, string $registeredById, string $printedBy): Signatory
    {
        if ($registeredBy === '') {
            return new Signatory(mb_strtoupper($printedBy), '');
        }

        $position = (string) $this->value(
            $this->db->table('planaccargos as PC')
                ->select('PC.nombrecargo')
                ->join('planestructura_terceros as PT', 'PC.codcargo', '=', 'PT.codcargo')
                ->where('PT.cedulanit', $registeredById)
                ->where('PT.estado', 'S')
                ->limit(1),
        );

        return new Signatory(mb_strtoupper($registeredBy), $position);
    }

    /**
     * The first audit entry of the registration (its creation).
     *
     * @return array<string, mixed>
     */
    private function audit(string $number): array
    {
        return $this->first(
            $this->db->table('ccpet_auditoria as a')
                ->select('a.usuario', 'a.cedula')
                ->join('ccpet_funciones as f', 'f.id', '=', 'a.ccpet_funciones_id')
                ->where('f.nombre', self::AUDIT_FUNCTION)
                ->where('a.consecutivo', $number)
                ->orderBy('a.id')
                ->limit(1),
            $number !== '',
        );
    }

    /**
     * @return list<array{description: string, unit: string, quantity: float, unitValue: float, total: float}>
     */
    private function scope(string $number, string $fiscalYear): array
    {
        return array_map(fn (array $row): array => [
            'description' => (string) $row['descripcion'],
            'unit' => (string) $row['unidad'],
            'quantity' => (float) $row['cantidad'],
            'unitValue' => (float) $row['valor_unitario'],
            'total' => (float) $row['valor_total'],
        ], $this->rows(
            $this->db->table('ccp_registro_contrato_det')
                ->select('descripcion', 'unidad', 'cantidad', 'valor_unitario', 'valor_total')
                ->where('codigo', $number)
                ->where('vigencia', $fiscalYear)
                ->orderBy('id'),
            $number !== '',
        ));
    }

    /**
     * The operating budget lines of the CDP request with the names of each
     * level of their account; records the names of their accounts and
     * sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>
     */
    private function operatingLines(RegistroContratoPrintRequest $print, int $requestId, array &$names): array
    {
        $rows = $this->rows($this->db->table('plan_solicitud_cdp_det')->select('cuenta', 'cpc', 'fuente', 'valor')->where('id_solicitud_cdp', $requestId)->where('indicador', ''));
        if ($rows === []) {
            $rows = $this->rows(
                $this->cdpCreationLines($print)
                    ->select('cuenta', 'productoservicio as cpc', 'fuente', 'valor')
                    ->where(fn (Builder $query) => $query->where('indicador_producto', '')->orWhereNull('indicador_producto')),
                $print->cdpNumber !== '',
            );
        }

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
     * The investment budget lines of the CDP request with the names of
     * their programmatic chain; records the names of their projects, goals
     * and sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>
     */
    private function investmentLines(RegistroContratoPrintRequest $print, int $requestId, array &$names): array
    {
        $rows = $this->rows(
            $this->db->table('plan_solicitud_cdp_det as s')
                ->select('s.indicador as codIndicador', 'b.codigo as bpin', 's.fuente as codFuente', 's.cuenta', 's.valor', 's.meta')
                ->leftJoin('ccpproyectospresupuesto as b', 's.id_bpin', '=', 'b.id')
                ->where('s.id_solicitud_cdp', $requestId)
                ->where('s.indicador', '!=', ''),
        );
        if ($rows === []) {
            $rows = $this->rows(
                $this->cdpCreationLines($print)
                    ->select('indicador_producto as codIndicador', 'bpim as bpin', 'fuente as codFuente', 'cuenta', 'valor', 'meta')
                    ->where('indicador_producto', '!=', ''),
                $print->cdpNumber !== '',
            );
        }

        $fiscalYear = $print->fiscalYear();
        $lines = [];
        foreach ($rows as $row) {
            $indicator = (string) ($row['codIndicador'] ?? '');
            $bpin = (string) ($row['bpin'] ?? '');
            $sector = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $program = $this->first($this->db->table('ccpetprogramas')->select('nombre', 'codigo_subprograma', 'nombre_subprograma')->where('codigo', 'like', $programCode));
            $productCode = substr($indicator, 0, 7);
            $projectName = (string) $this->value($this->db->table('ccpproyectospresupuesto')->select('nombre')->where('codigo', $bpin)->where('vigencia', $fiscalYear));
            $sourceName = $this->sourceName((string) $row['codFuente']);
            $goalName = ! empty($row['meta']) ? $this->goalName($fiscalYear, $bpin, $indicator, (string) $row['meta']) : '';

            $names[$bpin] = $projectName;
            $names[(string) $row['meta']] = $goalName;
            $names[(string) $row['codFuente']] = $sourceName;

            $lines[] = [
                'sector' => $sector.' - '.$this->value($this->db->table('ccpetsectores')->select('nombre')->where('codigo', $sector)),
                'program' => $programCode.' - '.($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => $productCode.' - '.$this->value($this->db->table('ccpetproductos')->distinct()->select('producto')->where('cod_producto', 'like', $productCode)),
                'indicator' => $indicator.' - '.$this->value($this->db->table('ccpetproductos')->select('indicador_producto')->where('codigo_indicador', 'like', $indicator)),
                'bpin' => $bpin.' - '.$projectName,
                'goal' => $row['meta'].' - '.$goalName,
                'source' => $row['codFuente'].' - '.$sourceName,
                'account' => (string) $row['cuenta'],
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The CDP's budget items, coded and described as the entity's item
     * format (`configbasica.formato_rubro`) asks, with the lines of the same
     * item added up.
     *
     * @param  array<string, string>  $names
     * @return list<array{code: string, description: string, value: float}>
     */
    private function items(RegistroContratoPrintRequest $print, array $names): array
    {
        $rows = $this->rows(
            $this->cdpCreationLines($print)->select('cuenta', 'fuente', 'indicador_producto', 'bpim', 'meta', 'valor'),
            $print->cdpNumber !== '',
        );

        $format = $this->value($this->db->table('configbasica')->select('formato_rubro')->where('estado', 'S')) ?? '';
        $items = [];
        foreach ($rows as $row) {
            $source = (string) $row['fuente'];
            $indicator = (string) ($row['indicador_producto'] ?? '');
            $bpin = (string) $row['bpim'];
            if ($indicator === '') {
                $code = $row['cuenta'].'-'.$source;
                $description = ($names[(string) $row['cuenta']] ?? '')." - {$source} ".($names[$source] ?? '');
            } elseif ($format == 2) {
                $code = "{$indicator}-{$bpin}-{$source}";
                $description = $names[$bpin] ?? '';
            } else {
                $subprogram = (string) $this->value($this->db->table('ccpetprogramas')->select('codigo_subprograma')->where('codigo', 'like', substr($indicator, 0, 4)));
                $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).".{$subprogram}.".substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                $description = 'Proyecto: '.($names[$bpin] ?? '').' - Meta: '.($names[(string) $row['meta']] ?? '')." - {$source} ".($names[$source] ?? '');
                $code = $row['meta'] == ''
                    ? "{$program}-{$bpin}-{$source}"
                    : "{$program}-{$bpin}-{$row['meta']}-{$source}";
            }

            $items[$code] ??= ['code' => (string) $code, 'description' => $description, 'value' => 0.0];
            $items[$code]['value'] += (float) $row['valor'];
        }

        return array_values($items);
    }

    /**
     * The CDP's lines of its creation movement.
     */
    private function cdpCreationLines(RegistroContratoPrintRequest $print): Builder
    {
        return $this->db->table('ccpetcdp_detalle')
            ->where('consvigencia', $print->cdpNumber)
            ->where('vigencia', $print->fiscalYear())
            ->where('tipo_mov', self::CREATION);
    }

    private function sourceName(string $source): string
    {
        return (string) $this->value($this->db->table('ccpet_fuentes_cuipo')->select('nombre')->where('codigo_fuente', $source));
    }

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
