<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;
use Modules\Presupuesto\Cdp\VigenciaFutura;
use Modules\Presupuesto\DocumentosVecinos;

/**
 * Creates, edits and annuls CDP requests (`plan_solicitud_cdp`, its lines
 * and future years), as planeacion/solicitudCdp/controllers/cdp_controller.php
 * did, each in one transaction with its audit entries under the
 * "Solicitud Cdp" function.
 *
 * Kept quirks, each with a test:
 * - the request takes the user's fiscal year, whatever its date, and the
 *   year's highest number plus one;
 * - a new request may not be dated before the latest pending one (of any
 *   year): approved and annulled requests do not count;
 * - an edited date may not be before the previous request's of the year nor
 *   after the next one's, annulled requests aside;
 * - a line's `tipo_presupuesto` is the request's.
 *
 * Deliberate differences, each with a test:
 * - the expiry is the date plus 120 days but never past December 31 of the
 *   request's year (annual budget); the legacy screen let it run into the
 *   next year;
 * - the server makes the checks the legacy screen made in the browser:
 *   required fields, duplicated lines, the CPC, the sectoral codes of
 *   sectors 19 and 22, and each budget line's balance (the lines on the
 *   same budget line add up);
 * - a line's CPC is of the last level, as in the CDP básico: a 5-digit
 *   code with longer ones under it is refused;
 * - the number is read with FOR UPDATE, so two users saving at once never
 *   get the same one;
 * - an edit may also change everything of a pending request without a CDP;
 *   each budget line may then take up to its balance or up to what the
 *   request already asked of it, so a request saved over the balance can
 *   still lower its values;
 * - only a pending request without a CDP is annulled (the legacy controller
 *   annulled any id it was sent);
 * - the edit's audit entry carries the request's number, not its id;
 * - an investment line may come from a project certificate of Planeación,
 *   up to what the certificate still has (RevisionCertificados).
 */
final readonly class SolicitudCdpRecorder
{
    public const string PENDING = 'S';

    public const string APPROVED = 'A';

    public const string ANNULLED = 'N';

    /** The columns of a request its audit detail shows. */
    private const array AUDIT_FIELDS = [
        'fecha_solicitud' => 'Fecha', 'fecha_vencimiento' => 'Vencimiento', 'id_area_solicitante' => 'Área solicitante',
        'id_paa' => 'PAA (id)', 'certificado_paa_id' => 'Certificado del PAA (id)', 'tipo_presupuesto' => 'Tipo de presupuesto', 'tipo_gasto' => 'Tipo de gasto', 'sector' => 'Sector',
        'tipo_contrato_o_acto' => 'Contrato o acto', 'tipo_contrato' => 'Tipo de contrato', 'numero_acto' => 'Número de acto',
        'fecha_acto' => 'Fecha de acto', 'objeto' => 'Objeto', 'estado' => 'Estado',
        'numero_vigencia_futura' => 'Acuerdo de vigencias futuras', 'objeto_vigencia_futura' => 'Objeto de vigencias futuras',
        'total_vigencia_futura' => 'Total de vigencias futuras',
    ];

    /** The columns of a request's budget lines its audit detail shows. */
    private const array AUDIT_LINES = [
        'dependencia' => 'Dependencia', 'medio_pago' => 'Medio de pago', 'id_vig_gasto' => 'Vig. gasto', 'cuenta' => 'Cuenta',
        'fuente' => 'Fuente', 'cpc' => 'CPC', 'indicador' => 'Programático', 'id_bpin' => 'Proyecto (id)', 'meta' => 'Meta', 'certificado_id' => 'Certificado de proyecto (id)', 'valor' => 'Valor',
    ];

    public function __construct(
        private Connection $db,
        private SaldoSolicitudQuery $balances,
        private SolicitudCdpCatalog $catalog,
    ) {
    }

    /**
     * @return array{id: int, number: int}
     *
     * @throws InvalidSolicitudCdp
     */
    public function create(NuevaSolicitudCdp $request, string $fiscalYear, AuditoriaCdp $audit): array
    {
        return $this->db->transaction(function () use ($request, $fiscalYear, $audit): array {
            $number = 1 + (int) $this->db->table('plan_solicitud_cdp')->where('vigencia', $fiscalYear)->lockForUpdate()->max('consecutivo');

            $latest = $this->catalog->latestPendingDate();
            if ($latest !== null && $request->requestDate < $latest) {
                throw new InvalidSolicitudCdp('La fecha de solicitud debe ser igual o mayor a la ultima solicitud de CDP creada');
            }
            $lines = $this->checkedLines($request->lines, $fiscalYear, null);
            $this->certificates()->revisar($lines, $request->requestDate, $fiscalYear);
            $procurement = $this->contractRequirements()->revisar($request, $fiscalYear);

            $id = (int) $this->db->table('plan_solicitud_cdp')->insertGetId([
                'vigencia' => $fiscalYear, 'consecutivo' => $number, ...self::headerRow($request, $procurement->paaId ?? 0),
                'estado' => self::PENDING, 'tipo_cdp' => 0,
                'numero_vigencia_futura' => '', 'objeto_vigencia_futura' => '', 'total_vigencia_futura' => 0,
            ]);
            $this->writeLines($id, (int) $request->budgetType, $lines);
            $this->writeFutureYears($id, $request->futureYears);
            $saved = $this->snapshot($id);
            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::SOLICITUD))->record(
                $audit,
                AuditAction::Create,
                'Crear',
                $number,
                new AuditDetail(['Solicitud' => "{$number} de {$fiscalYear}", ...self::accepted($request, $procurement), ...$saved['fields']], array_values(self::AUDIT_LINES), $saved['lines'])
            );

            return ['id' => $id, 'number' => $number];
        });
    }

    /**
     * Las fechas que admite la solicitud al editarla.
     *
     * @return array{fecha_minima: string|null, fecha_maxima: string|null} Y-m-d
     */
    public function dateRange(string $fiscalYear, int $number): array
    {
        return $this->neighbors($fiscalYear, $number)->range();
    }

    /**
     * @throws InvalidSolicitudCdp
     */
    public function update(EdicionSolicitudCdp $edit, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($edit, $audit): void {
            $request = $this->header()->where('id', $edit->id)->lockForUpdate()->first();
            if ($request === null) {
                throw new InvalidSolicitudCdp('La solicitud no existe.');
            }
            if ($request->estado === self::ANNULLED) {
                throw new InvalidSolicitudCdp("La solicitud {$request->consecutivo} está anulada y no se puede modificar.");
            }
            $this->checkNeighbours((string) $request->vigencia, (int) $request->consecutivo, $edit->requestDate);
            $before = $this->snapshot((int) $request->id);
            $accepted = [];

            if ($edit->request !== null) {
                if ($this->lockReason($request) !== null) {
                    throw new InvalidSolicitudCdp("Los rubros de la solicitud {$request->consecutivo} no se pueden cambiar: ya tiene CDP.");
                }
                $lines = $this->checkedLines($edit->request->lines, (string) $request->vigencia, (int) $request->id, $this->storedTotals((int) $request->id));
                $this->certificates()->revisar($lines, $edit->requestDate, (string) $request->vigencia, (int) $request->id);
                $procurement = $this->contractRequirements()->revisar($edit->request, (string) $request->vigencia, (int) $request->id, (int) $request->certificado_paa_id);
                $accepted = self::accepted($edit->request, $procurement);
                $this->db->table('plan_solicitud_cdp_det')->where('id_solicitud_cdp', $request->id)->delete();
                $this->writeLines((int) $request->id, (int) $edit->request->budgetType, $lines);
                $this->header()->where('id', $request->id)->update(self::headerRow($edit->request, $procurement->paaId ?? 0));
            } else {
                $this->certificates()->revisarFecha($this->db->table('plan_solicitud_cdp_det')->where('id_solicitud_cdp', $request->id)->pluck('certificado_id')->all(), $edit->requestDate);
                $this->contractRequirements()->revisarFecha((int) $request->certificado_paa_id, $edit->requestDate);
                $this->header()->where('id', $request->id)->update([
                    'fecha_solicitud' => $edit->requestDate,
                    'fecha_vencimiento' => NuevaSolicitudCdp::expiryFor($edit->requestDate),
                    'objeto' => $edit->purpose,
                ]);
            }
            $this->writeFutureYears((int) $request->id, $edit->futureYears);
            $after = $this->snapshot((int) $request->id);
            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::SOLICITUD))->record(
                $audit,
                AuditAction::Edit,
                'Update',
                (int) $request->consecutivo,
                AuditDetail::changes(['Solicitud' => "{$request->consecutivo} de {$request->vigencia}", ...$accepted], $before['fields'], $after['fields'], array_values(self::AUDIT_LINES), $before['lines'], $after['lines'])
            );
        });
    }

    /**
     * Why a request cannot be annulled (or its lines changed), null when it can.
     */
    public function refusal(int $id): ?string
    {
        $request = $this->header()->where('id', $id)->first();

        return $request === null ? 'La solicitud no existe.' : $this->lockReason($request);
    }

    /**
     * @throws InvalidSolicitudCdp
     */
    public function annul(int $id, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($id, $audit): void {
            $request = $this->header()->where('id', $id)->lockForUpdate()->first();
            $refusal = $request === null ? 'La solicitud no existe.' : $this->lockReason($request);
            if ($refusal !== null) {
                throw new InvalidSolicitudCdp($refusal);
            }
            $this->header()->where('id', $id)->update(['estado' => self::ANNULLED]);
            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::SOLICITUD))->record(
                $audit,
                AuditAction::Annul,
                'Anular',
                (int) $request->consecutivo,
                AuditDetail::changes(['Solicitud' => "{$request->consecutivo} de {$request->vigencia}", 'Objeto' => (string) $request->objeto], ['Estado' => (string) $request->estado], ['Estado' => self::ANNULLED])
            );
        });
    }

    /**
     * Why a request is closed to annulment and line changes: annulled,
     * approved, or with an active CDP.
     */
    private function lockReason(object $request): ?string
    {
        $number = (int) $request->consecutivo;
        if ($request->estado === self::ANNULLED) {
            return "La solicitud {$number} ya está anulada.";
        }
        $cdp = $this->db->table('ccpet_solicitud_cdp as cs')
            ->join('ccpetcdp as c', function ($join): void {
                $join->on('c.consvigencia', '=', 'cs.consecutivo')->on('c.vigencia', '=', 'cs.vigencia')->where('c.tipo_mov', '=', '201');
            })
            ->where('cs.id_solicitud_cdp', $request->id)
            ->where('c.estado', '!=', 'N')
            ->value('cs.consecutivo');
        if ($cdp !== null) {
            return "La solicitud {$number} ya tiene el CDP {$cdp}.";
        }
        if ($request->estado !== self::PENDING) {
            return "La solicitud {$number} ya fue aprobada.";
        }

        return null;
    }

    /**
     * @throws InvalidSolicitudCdp
     */
    private function checkNeighbours(string $fiscalYear, int $number, string $date): void
    {
        $neighbors = $this->neighbors($fiscalYear, $number);
        [$previous, $next] = [$neighbors->previous, $neighbors->next];
        if ($previous !== null && $date < $previous['date']) {
            throw new InvalidSolicitudCdp("La fecha de solicitud no puede ser anterior a la de la solicitud Nº {$previous['number']} ({$previous['date']})");
        }
        if ($next !== null && $date > $next['date']) {
            throw new InvalidSolicitudCdp("La fecha de solicitud no puede ser posterior a la de la solicitud Nº {$next['number']} ({$next['date']})");
        }
    }

    private function neighbors(string $fiscalYear, int $number): DocumentosVecinos
    {
        return DocumentosVecinos::of(
            $this->header()->where('vigencia', $fiscalYear)->where('estado', '!=', self::ANNULLED),
            'consecutivo',
            'fecha_solicitud',
            $number,
        );
    }

    /**
     * What an edited request already asked of each budget line, by
     * LineaSolicitud::budgetKey().
     *
     * @return array<string, float>
     */
    private function storedTotals(int $id): array
    {
        $rows = $this->db->table('plan_solicitud_cdp_det as d')
            ->leftJoin('ccpproyectospresupuesto as p', 'p.id', '=', 'd.id_bpin')
            ->where('d.id_solicitud_cdp', $id)
            ->get(['d.*', 'p.codigo as proyecto_codigo']);

        $totals = [];
        foreach ($rows as $row) {
            $line = LineaSolicitud::fromRow((array) $row);
            $totals[$line->budgetKey()] = round(($totals[$line->budgetKey()] ?? 0) + $line->value, 2);
        }

        return $totals;
    }

    /**
     * Checks the lines and gives them back with their project's id. Each
     * budget line may take up to its balance or, on an edit, up to what the
     * request already asked of it, so a request saved over the balance (the
     * legacy screen only compared each line with the balance) can still
     * lower its values.
     *
     * @param  list<LineaSolicitud>  $lines
     * @param  array<string, float>  $storedTotals  what the edited request asked of each budget line
     * @return list<LineaSolicitud>
     *
     * @throws InvalidSolicitudCdp
     */
    private function checkedLines(array $lines, string $fiscalYear, ?int $excludingRequest, array $storedTotals = []): array
    {
        $entity = $this->catalog->entity();
        $checked = [];
        $totals = [];
        foreach ($lines as $line) {
            foreach ($checked as $previous) {
                if ($previous->sameAs($line) && $previous->certificate !== $line->certificate) {
                    throw new InvalidSolicitudCdp("El rubro {$line->project} / {$line->program} - {$line->source} está dos veces con la misma cuenta y CPC, pero no sale del mismo certificado de proyecto. Cambie la cuenta o el CPC de uno, o haga otra solicitud.");
                }
                if ($previous->sameAs($line)) {
                    throw new InvalidSolicitudCdp('Este detalle ya ha sido agregado');
                }
            }
            if ($line->account === '') {
                throw new InvalidSolicitudCdp('Falta incluir valor CCPET. ');
            }
            $required = [$line->budgetSection, $line->paymentMethod, $line->expenseValidity, $line->source];
            if ($line->isInvestment()) {
                array_push($required, $line->project, $line->sectoralDetail, $line->publicPolicy);
            }
            if (in_array('', $required, true) || $line->value <= 0) {
                throw new InvalidSolicitudCdp(NuevaSolicitudCdp::MISSING_DATA);
            }
            if ($line->cpc === '' && $this->catalog->cpc($line->account) !== []) {
                throw new InvalidSolicitudCdp('Falta incluir el cpc');
            }
            if ($this->catalog->cpcHasDeeperLevel($line->account, $line->cpc)) {
                throw new InvalidSolicitudCdp('Código CPC equivocado. Escoja el código CPC del último nivel ('.$line->cpc.' tiene códigos más largos).');
            }
            if ($line->isInvestment()) {
                $this->checkSectoralCodes($line, $entity);
                $projectId = $this->db->table('ccpproyectospresupuesto')->where('codigo', $line->project)->where('vigencia', $fiscalYear)->value('id');
                if ($projectId === null) {
                    throw new InvalidSolicitudCdp("El proyecto {$line->project} no existe en la vigencia {$fiscalYear}.");
                }
                $line = new LineaSolicitud(
                    $line->budgetSection,
                    $line->paymentMethod,
                    $line->expenseValidity,
                    $line->account,
                    $line->source,
                    $line->cpc,
                    $line->value,
                    $line->program,
                    $line->project,
                    (int) $projectId,
                    $line->goal,
                    $line->sectoralDetail,
                    $line->sectoralExpense,
                    $line->publicPolicy,
                    certificate: $line->certificate,
                );
            }
            $key = $line->budgetKey();
            $totals[$key] = ['line' => $line, 'value' => round(($totals[$key]['value'] ?? 0) + $line->value, 2)];
            $checked[] = $line;
        }

        foreach ($totals as $key => ['line' => $line, 'value' => $value]) {
            $balance = $this->balances->balance($line, $fiscalYear, $excludingRequest);
            if ($value > max($balance, $storedTotals[$key] ?? 0.0) + 0.001) {
                $budgetLine = ($line->isInvestment() ? "{$line->project} / {$line->program}" : $line->account).' - '.$line->source;
                throw new InvalidSolicitudCdp('El valor no puede ser mayor al saldo: el rubro '.$budgetLine.' tiene $'.number_format($balance, 2).' y se piden $'.number_format($value, 2).'.');
            }
        }

        return $checked;
    }

    /**
     * Sectors 19 and 22 need their sectoral detail (and 19 its sectoral
     * expense) other than 0 in a regional (Dptal) general entity (EG).
     *
     * @param  array{order: string, entityType: string}  $entity
     *
     * @throws InvalidSolicitudCdp
     */
    private function checkSectoralCodes(LineaSolicitud $line, array $entity): void
    {
        $sector = substr($line->program, 0, 2);
        if (! in_array($sector, ['19', '22'], true) || $entity['order'] !== 'Dptal' || $entity['entityType'] !== 'EG') {
            return;
        }
        if (in_array($line->sectoralDetail, ['', '0'], true)) {
            throw new InvalidSolicitudCdp('El detalle sectorial debe ser distinto a 0');
        }
        if ($sector === '19' && in_array($line->sectoralExpense, ['', '0'], true)) {
            throw new InvalidSolicitudCdp('El sectorial gasto debe ser distinto a 0');
        }
    }

    /**
     * @param  list<LineaSolicitud>  $lines
     */
    private function writeLines(int $requestId, int $budgetType, array $lines): void
    {
        foreach ($lines as $line) {
            $this->db->table('plan_solicitud_cdp_det')->insert($line->toRow($requestId, $budgetType));
        }
    }

    private function writeFutureYears(int $requestId, VigenciasFuturasSolicitud $futureYears): void
    {
        $this->db->table('plan_solicitud_cdp_vigencias_futuras')->where('solicitud_id', $requestId)->delete();
        foreach ($futureYears->lines as $line) {
            /** @var VigenciaFutura $line */
            $this->db->table('plan_solicitud_cdp_vigencias_futuras')->insert([
                'solicitud_id' => $requestId, 'vigencia' => $line->year, 'sector' => $line->sector,
                'proyecto' => $line->project, 'fuente' => $line->source, 'valor' => $line->value,
            ]);
        }
        $this->header()->where('id', $requestId)->update([
            'numero_vigencia_futura' => $futureYears->agreementNumber,
            'objeto_vigencia_futura' => $futureYears->agreementPurpose,
            'total_vigencia_futura' => $futureYears->total(),
        ]);
    }

    /**
     * The request's columns and budget lines as its audit detail shows them,
     * with its future years as one field.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $id): array
    {
        $fields = AuditSnapshot::fields($this->header()->where('id', $id)->first(), self::AUDIT_FIELDS);
        $fields['Vigencias futuras'] = implode('; ', array_map(
            static fn (array $line): string => implode(' ', $line),
            AuditSnapshot::lines($this->db->table('plan_solicitud_cdp_vigencias_futuras')->where('solicitud_id', $id)->orderBy('id')->get(), ['vigencia' => '', 'sector' => '', 'proyecto' => '', 'fuente' => '', 'valor' => '']),
        ));

        return [
            'fields' => $fields,
            'lines' => AuditSnapshot::lines($this->db->table('plan_solicitud_cdp_det')->where('id_solicitud_cdp', $id)->orderBy('id')->get(), self::AUDIT_LINES),
        ];
    }

    /**
     * The columns of a request the user fills, except its future years.
     *
     * @param  int  $procurementId  `contraplancompras.id` of its certificate, 0 when it has none
     * @return array<string, int|string>
     */
    private static function headerRow(NuevaSolicitudCdp $request, int $procurementId): array
    {
        return [
            'fecha_solicitud' => $request->requestDate, 'fecha_vencimiento' => $request->expiryDate(), 'id_area_solicitante' => $request->areaCode,
            'id_paa' => $procurementId, 'certificado_paa_id' => $request->procurementCertificateId, 'tipo_presupuesto' => (int) $request->budgetType, 'tipo_gasto' => $request->expenseType,
            'sector' => $request->sector, 'tipo_contrato_o_acto' => $request->documentType, 'tipo_contrato' => $request->contractType,
            'numero_acto' => (int) $request->actNumber, 'fecha_acto' => $request->actDate ?? '0000-00-00', 'objeto' => $request->purpose,
        ];
    }

    /**
     * What the audit says when the user went on against what is recommended:
     * with a procurement plan certificate that does not cover the request, or
     * with investment lines that come from no project certificate.
     *
     * @return array<string, string>
     */
    private static function accepted(NuevaSolicitudCdp $request, ?CertificadoPaaParaSolicitud $certificate): array
    {
        $accepted = [];
        $shortfall = $certificate?->faltante($request->total()) ?? 0.0;
        if ($shortfall > 0) {
            $accepted['PAA por menor valor'] = "El usuario aceptó continuar: al certificado {$certificate->consecutivo} le quedaban ".AuditDetail::amount($certificate->porSolicitar()).', se piden '.AuditDetail::amount($request->total()).' y faltan '.AuditDetail::amount($shortfall);
        }
        $lines = $request->uncertifiedLines();
        if ($lines !== []) {
            $accepted['Inversión sin certificado de proyecto'] = 'El usuario aceptó continuar con '.count($lines).' rubro(s) por '.AuditDetail::amount(array_sum(array_map(static fn (LineaSolicitud $line): float => $line->value, $lines))).': '
                .implode('; ', array_map(static fn (LineaSolicitud $line): string => "{$line->project} / {$line->program} - {$line->source} por ".AuditDetail::amount($line->value), $lines));
        }

        return $accepted;
    }

    private function certificates(): RevisionCertificados
    {
        return new RevisionCertificados(new CertificadosProyectoQuery($this->db));
    }

    private function contractRequirements(): RequisitosContrato
    {
        return new RequisitosContrato(new CertificadosPaaQuery($this->db));
    }

    private function header(): Builder
    {
        return $this->db->table('plan_solicitud_cdp');
    }
}
