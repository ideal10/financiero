<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;

/**
 * Makes the CDP (201) of a pending CDP request, as the guardarCdp action of
 * presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.php did, in one
 * transaction: the CDP with the request's lines, the request marked
 * approved (A), the link in `ccpet_solicitud_cdp` and the audit entries.
 *
 * Kept quirks, each with a test:
 * - the number is the year's highest 201 number plus one, read when saving;
 * - the date may not be earlier than the year's latest 201 CDP not annulled
 *   (any state but N), whatever `configbasica.restriccion_fechas` says;
 * - every line stores the requesting area, the request's sectoral detail
 *   and goal, no DIVIPOLA and CHIP '1';
 * - the link stores the request's id, not its number.
 *
 * Deliberate differences, each with a test: the lines are read from the
 * request when saving instead of trusting the browser's copy; the request
 * must still be pending (the legacy screen could make two CDPs of one
 * request); the date may not be earlier than the request's (the legacy
 * screen checked it only in the browser); each line may not exceed its
 * budget line's balance (the legacy screen did not check it); a line stores
 * the name of the expense type its account belongs to, cut to 15
 * characters as the CDP básico does (the legacy screen stored "Servicios
 * de la" on investment lines); and both audit logs are written, as the
 * other CDP screens do (the legacy screen wrote only the general one).
 */
final readonly class CdpDesdeSolicitudRecorder
{
    /** The CHIP the legacy screen stored on every line, which the request has not. */
    private const string DEFAULT_CHIP = '1';

    public function __construct(
        private Connection $db,
        private SolicitudCdpPendienteQuery $requests,
        private SaldoRubroQuery $budgetBalances,
    ) {
    }

    /**
     * @return int the CDP's number
     *
     * @throws InvalidCdpDesdeSolicitud
     */
    public function create(CdpDesdeSolicitud $cdp, string $userLogin, AuditoriaCdp $audit): int
    {
        return $this->db->transaction(function () use ($cdp, $userLogin, $audit): int {
            $number = (new ConsecutivoCdp($this->db))->reserve($cdp->fiscalYear());
            $request = $this->requests->find($cdp->requestId, lock: true);
            if ($request === null || ! $request->isPending()) {
                throw new InvalidCdpDesdeSolicitud('La solicitud ya no está pendiente: otro usuario pudo haber creado su CDP o anularla.');
            }
            if ($cdp->date < $request->requestDate) {
                throw new InvalidCdpDesdeSolicitud("La fecha del CDP debe ser igual o mayor a la fecha de la solicitud ({$request->requestDate}).");
            }
            $fiscalYear = $cdp->fiscalYear();
            $this->assertDateAllowed($cdp->date, $fiscalYear);

            $lines = $this->requests->lines($request->id);
            if ($lines === []) {
                throw new InvalidCdpDesdeSolicitud('La solicitud no tiene detalle para certificar.');
            }
            $this->assertBalances($lines, $fiscalYear);

            $total = array_sum(array_map(static fn (LineaSolicitudCdp $line): float => $line->value, $lines));
            $this->db->table('ccpetcdp')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'fecha' => $cdp->date, 'valor' => $total,
                'estado' => 'S', 'solicita' => $cdp->requestedBy, 'objeto' => $cdp->purpose, 'saldo' => $total,
                'tipo_mov' => '201', 'user' => $userLogin,
            ]);
            foreach ($lines as $line) {
                $this->db->table('ccpetcdp_detalle')->insert([
                    'vigencia' => $fiscalYear, 'consvigencia' => $number, 'cuenta' => $line->account,
                    'productoservicio' => $line->cpc, 'fuente' => $line->source, 'valor' => $line->value, 'estado' => 'S',
                    'saldo' => $line->value, 'saldo_liberado' => 0, 'tipo_mov' => '201', 'indicador_producto' => $line->program,
                    'medio_pago' => $line->paymentMethod, 'codigo_vigenciag' => $line->expenseValidity, 'codigo_politicap' => '',
                    'bpim' => $line->project, 'seccion_presupuestal' => $line->budgetSection,
                    'tipo_gasto' => mb_substr($line->expenseTypeName, 0, 15), 'divipola' => '', 'chip' => self::DEFAULT_CHIP,
                    'area' => $request->areaCode, 'detalle_sectorial' => $line->sectoralDetail, 'meta' => $line->goal,
                ]);
            }

            $this->db->table('plan_solicitud_cdp')->where('id', $request->id)->update(['estado' => SolicitudCdpPendiente::APPROVED]);
            $this->db->table('ccpet_solicitud_cdp')->insert([
                'id_solicitud_cdp' => $request->id, 'vigencia' => $fiscalYear, 'consecutivo' => $number,
            ]);
            (new AuditoriaCdpLog($this->db))->record($audit, AuditAction::Create, 'Crear', $number, (new AuditoriaCdpDetalle($this->db))->created($fiscalYear, $number));

            return $number;
        });
    }

    /**
     * @throws InvalidCdpDesdeSolicitud
     */
    private function assertDateAllowed(string $date, string $fiscalYear): void
    {
        $latest = $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('estado', '!=', 'N')
            ->max('fecha');
        if ($latest !== null && $date < (string) $latest) {
            throw new InvalidCdpDesdeSolicitud("La fecha del nuevo CDP no puede ser anterior a la del último CDP creado ({$latest}).");
        }
    }

    /**
     * Each line needs an expense type and may not exceed its budget line's
     * balance less the lines before it on the same budget line.
     *
     * @param  list<LineaSolicitudCdp>  $lines
     *
     * @throws InvalidCdpDesdeSolicitud
     */
    private function assertBalances(array $lines, string $fiscalYear): void
    {
        $used = [];
        foreach ($lines as $line) {
            if ($line->expenseType === '') {
                throw new InvalidCdpDesdeSolicitud("La cuenta {$line->account} de la solicitud no pertenece a ningún tipo de gasto.");
            }
            $filters = $line->balanceFilters($fiscalYear);
            $key = $filters->key();
            $used[$key] = ($used[$key] ?? 0.0) + $line->value;
            $balance = $this->budgetBalances->balance($filters);
            if (round($used[$key], 2) > round($balance, 2)) {
                $rubro = $line->isInvestment() ? "del proyecto {$line->project}, programático {$line->program}" : "de la cuenta {$line->account}";
                throw new InvalidCdpDesdeSolicitud('No tiene este saldo disponible. El valor no puede ser mayor al saldo disponible ('.number_format($balance, 2, ',', '.').") {$rubro}, fuente {$line->source}.");
            }
        }
    }
}
