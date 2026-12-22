<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;

/**
 * Lee de una nómina las líneas de su CDP y, para cada rubro, las fuentes
 * que se pueden escoger con su saldo.
 *
 * Se conserva de CdpNominaModel, cada cosa con su prueba: el devengado es
 * `devendias`, menos en 'VACACIONES - SUELDO PERSONAL DE NOMINA', que usa
 * `totaldev`; se agrupa por contrato y tipo de pago; y a un rubro de
 * funcionamiento se le pone la fuente solo cuando no hay más que una.
 *
 * Diferencias deliberadas, cada una con su prueba: leer no escribe (el
 * legacy copiaba `devendias` en `totaldev` al consultar; ahora lo hace
 * CdpNominaRecorder al guardar), el nombre del funcionario se busca por su
 * documento exacto y no por el comienzo, y la fuente de inversión que trae
 * la nómina se deja solo si el proyecto la tiene.
 */
final readonly class LineasNominaQuery
{
    /** El detalle cuyo devengado no es `devendias`. */
    public const string VACATION_SALARY = 'VACACIONES - SUELDO PERSONAL DE NOMINA';

    private const string EARNED = 'CASE WHEN d.detalle <> ? THEN d.devendias ELSE d.totaldev END AS earned';

    private const array CONTRIBUTION_COLUMNS = [
        'health' => 'saludemp', 'pension' => 'pensionemp', 'occupationalRisk' => 'arp', 'familyFund' => 'cajacf',
        'icbf' => 'icbf', 'sena' => 'sena', 'technicalInstitutes' => 'instecnicos', 'esap' => 'esap',
    ];

    private const array PARAMETER_COLUMNS = [
        'health' => 'salud_empleador', 'pension' => 'pension_empleador', 'occupationalRisk' => 'arp', 'familyFund' => 'cajacompensacion',
        'icbf' => 'icbf', 'sena' => 'sena', 'technicalInstitutes' => 'iti', 'esap' => 'esap',
    ];

    /** La columna del concepto de un pago (`ccpethumvariables`) por tipo de cuenta. */
    private const array PAYMENT_CONCEPTS = [
        'F' => 'funcionamiento', 'FT' => 'funtemporal', 'IN' => 'inversion', 'IT' => 'invtemporal', 'CP' => 'gastoscomerc', 'CT' => 'gastoscomerctemporal',
    ];

    /** La del concepto de un aporte (`humparafiscalesccpet_det`). */
    private const array CONTRIBUTION_CONCEPTS = [
        'F' => 'funcionamiento', 'FT' => 'funcionamientotemp', 'IN' => 'inversion', 'IT' => 'inversiontemp', 'CP' => 'gastoscomerc', 'CT' => 'gastoscomerctemp',
    ];

    public function __construct(
        private Connection $db,
        private CdpBasicoCatalog $catalog,
        private SaldoRubroQuery $balances,
    ) {
    }

    /**
     * Las líneas de la nómina, con la fuente que se propone.
     *
     * @return list<LineaNominaCdp>
     */
    public function lines(int $payrollId): array
    {
        $payments = $this->payments($payrollId);
        $lines = (new LineasNominaCalculator($this->parameters()))->lines($payments, $this->splits($payments));

        $sources = $this->sources($lines);

        return array_map(static function (LineaNominaCdp $line) use ($sources): LineaNominaCdp {
            $codes = array_column($sources[$line->rubroKey()], 'code');
            if ($line->isInvestment()) {
                return in_array($line->source, $codes, true) ? $line : $line->withSource('');
            }

            return $line->withSource(count($codes) === 1 ? $codes[0] : '');
        }, $lines);
    }

    /**
     * Las fuentes de cada rubro, sin repetir.
     *
     * @param  list<LineaNominaCdp>  $lines
     * @return array<string, list<array{code: string, name: string}>>  por LineaNominaCdp::rubroKey()
     */
    public function sources(array $lines): array
    {
        $sources = [];
        foreach ($lines as $line) {
            $key = $line->rubroKey();
            if (isset($sources[$key])) {
                continue;
            }
            $offered = [];
            if ($line->account !== '') {
                // En inversión el legacy no filtraba las modificaciones por cuenta.
                $offered = $line->isInvestment()
                    ? ($line->project === '' ? [] : $this->catalog->sources('', SaldoRubroFilters::INVESTMENT, $line->project, $line->program))
                    : $this->catalog->sources($line->account, '');
            }
            $sources[$key] = array_values(array_column($offered, null, 'code'));
        }

        return $sources;
    }

    /**
     * Los rubros de las líneas para la pantalla: los nombres y las fuentes
     * con su saldo en la vigencia.
     *
     * @param  list<LineaNominaCdp>  $lines
     * @return array<string, array{account: string, budgetSection: string, project: string, program: string, sources: list<array{code: string, name: string, balance: float}>}>
     */
    public function rubros(array $lines, string $fiscalYear): array
    {
        $sections = array_column($this->catalog->budgetSections(), 'name', 'code');
        $sources = $this->sources($lines);
        $rubros = [];
        foreach ($lines as $line) {
            $rubros[$line->rubroKey()] ??= [
                'account' => (string) ($this->catalog->findAccount($line->account)['name'] ?? ''),
                'budgetSection' => (string) ($sections[$line->budgetSection] ?? ''),
                'project' => $line->project === '' ? '' : (string) $this->catalog->projectName($line->project),
                'program' => $line->program === '' ? '' : (string) $this->catalog->programName($line->program),
                'sources' => array_map(fn (array $source): array => [
                    ...$source, 'balance' => $this->balances->balance($line->balanceFilters($fiscalYear, $source['code'])),
                ], $sources[$line->rubroKey()]),
            ];
        }

        return $rubros;
    }

    /**
     * @return list<PagoNomina>
     */
    private function payments(int $payrollId): array
    {
        $rows = $this->db->table('humnomina_det as d')
            ->where('d.id_nom', $payrollId)
            ->select('d.*')
            ->selectRaw(self::EARNED, [self::VACATION_SALARY])
            ->orderBy('d.idfuncionario')->orderBy('d.tipopago')->orderBy('d.id')
            ->get();
        $names = $this->employeeNames($rows->pluck('cedulanit')->unique()->values()->all());

        $payments = [];
        foreach ($rows->groupBy(static fn ($row): string => $row->idfuncionario.'|'.$row->tipopago) as $group) {
            $first = $group->first();
            $payments[] = new PagoNomina(
                contractId: (string) $first->idfuncionario,
                document: (string) $first->cedulanit,
                employeeName: $names[(string) $first->cedulanit] ?? '',
                concept: (string) $first->tipopago,
                earned: (float) $group->sum('earned'),
                contributions: array_map(static fn (string $column): float => (float) $group->sum($column), self::CONTRIBUTION_COLUMNS),
                budgetSection: trim((string) $first->seccion_presupuestal),
                costCenter: (string) $first->cc,
                linkage: (string) $first->vinculacion,
                salaryType: (string) $first->ptto_salario,
                paymentType: (string) $first->ptto_pago,
                contributionType: (string) $first->ptto_para,
                project: trim((string) $first->bpin),
                program: trim((string) $first->indicador_producto),
                source: trim((string) $first->fuente),
                goal: (string) $first->meta,
            );
        }

        return $payments;
    }

    /**
     * @param  list<string>  $documents
     * @return array<string, string>
     */
    private function employeeNames(array $documents): array
    {
        $names = [];
        foreach ($this->db->table('terceros')->whereIn('cedulanit', $documents)->get(['cedulanit', 'razonsocial', 'nombre1', 'nombre2', 'apellido1', 'apellido2']) as $row) {
            $name = (string) $row->razonsocial !== '' ? (string) $row->razonsocial : "{$row->nombre1} {$row->nombre2} {$row->apellido1} {$row->apellido2}";
            $names[(string) $row->cedulanit] ??= (string) preg_replace('/\s+/', ' ', trim($name));
        }

        return $names;
    }

    /**
     * @param  list<PagoNomina>  $payments
     * @return array<string, list<array{section: string, costCenter: string, percentage: float}>>
     */
    private function splits(array $payments): array
    {
        $splits = [];
        $contracts = array_values(array_unique(array_map(static fn (PagoNomina $payment): int => (int) $payment->contractId, $payments)));
        foreach ($this->db->table('hum_contratos_ptto_pagos')->whereIn('contrato_id', $contracts)->where('estado', 'S')->orderBy('id')->get() as $row) {
            $splits[(string) $row->contrato_id][] = [
                'section' => trim((string) $row->seccion), 'costCenter' => (string) $row->centro, 'percentage' => (float) $row->porcentaje,
            ];
        }

        return $splits;
    }

    private function parameters(): ParametrosNominaCdp
    {
        $settings = (array) $this->db->table('humparametrosliquida')->first();

        $names = $concepts = [];
        foreach ($this->db->table('ccpethumvariables')->get() as $row) {
            $names[(string) $row->codigo] = (string) $row->nombre;
            $concepts[(string) $row->codigo] = array_map(static fn (string $column): string => (string) $row->{$column}, self::PAYMENT_CONCEPTS);
        }

        $contributionConcepts = [];
        foreach ($this->db->table('humparafiscalesccpet_det')->orderBy('id_det')->get() as $row) {
            $contributionConcepts[$row->codigo.'|'.strtolower((string) $row->sector)] ??= array_map(static fn (string $column): string => (string) $row->{$column}, self::CONTRIBUTION_CONCEPTS);
        }

        $accounts = [];
        foreach ($this->db->table('ccpetcuentas_concepto_contable')->where('estado', 'S')->orderBy('id')->get(['cuenta_p', 'concepto_nom', 'tipo']) as $row) {
            $accounts[$row->concepto_nom.'|'.$row->tipo] ??= (string) $row->cuenta_p;
        }

        return new ParametrosNominaCdp(
            salaryCode: (string) ($settings['sueldo'] ?? ''),
            contributionCodes: array_map(static fn (string $column): string => (string) ($settings[$column] ?? ''), self::PARAMETER_COLUMNS),
            conceptNames: $names,
            concepts: $concepts,
            contributionConcepts: $contributionConcepts,
            accounts: $accounts,
        );
    }
}
