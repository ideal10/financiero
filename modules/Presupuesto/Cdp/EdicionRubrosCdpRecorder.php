<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;

/**
 * Changes the budget lines of an issued CDP (new: the legacy screens could
 * not): removes lines, changes their values and adds new ones, in one
 * transaction, and audits what changed.
 *
 * Rules, each with a test:
 * - only a CDP made in CDP básico changes its lines here: one made from a
 *   CDP request is changed through the request (annul the CDP, which
 *   reopens the request, edit the request and issue the CDP again);
 * - only an active CDP (`S`) without reversals and without an RP that is
 *   not annulled may change its lines;
 * - it keeps at least one line, every value above zero;
 * - a new line meets the CDP básico rules (classifiers, CPC) and may not
 *   repeat a line it already has;
 * - a budget line whose total on the CDP goes up must have the balance:
 *   after the change its available balance (which counts this CDP) may not
 *   be negative; lowering a value or removing a line is always allowed;
 * - the CDP's value and balance become the sum of its lines; a kept line's
 *   balance follows its value.
 */
final readonly class EdicionRubrosCdpRecorder
{
    public function __construct(
        private Connection $db,
        private SaldoRubroQuery $budgetBalances,
        private CdpBasicoCatalog $catalog,
    ) {
    }

    /**
     * Why the CDP's lines cannot change, or null when they can.
     */
    public function refusal(string $fiscalYear, int $number): ?string
    {
        $header = $this->header($fiscalYear, $number)->first();
        if ($header === null) {
            return "El CDP {$number} no existe en la vigencia {$fiscalYear}.";
        }
        $request = $this->request($fiscalYear, $number);
        if ($request !== null) {
            return "Este CDP se creó desde la solicitud de CDP Nº {$request['number']}, así que sus rubros se cambian en la solicitud: "
                .'anule este CDP (la solicitud vuelve a quedar pendiente), edite los rubros de la solicitud y genere el CDP de nuevo desde ella.';
        }
        if ($header->estado !== 'S') {
            return "Los rubros del CDP {$number} no se pueden modificar: no está activo.";
        }
        if ($this->db->table('ccpetcdp')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('tipo_mov', 'like', '4%')->exists()) {
            return "Los rubros del CDP {$number} no se pueden modificar: tiene reversiones.";
        }
        $rp = $this->db->table('ccpetrp')->where('vigencia', $fiscalYear)->where('idcdp', $number)->where('estado', '!=', 'N')->orderBy('consvigencia')->value('consvigencia');
        if ($rp !== null) {
            return "Los rubros del CDP {$number} no se pueden modificar: ya tiene el RP {$rp}.";
        }

        return null;
    }

    /**
     * The CDP request the CDP was made from, null for a CDP made in CDP básico.
     *
     * @return array{number: int, fiscalYear: string}|null
     */
    public function request(string $fiscalYear, int $number): ?array
    {
        return (new CdpRepository($this->db))->request($fiscalYear, $number);
    }

    /**
     * @throws InvalidCdpBasico
     */
    public function update(EdicionRubrosCdp $edit, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($edit, $audit): void {
            $this->header($edit->fiscalYear, $edit->number)->lockForUpdate()->first();
            $refusal = $this->refusal($edit->fiscalYear, $edit->number);
            if ($refusal !== null) {
                throw new InvalidCdpBasico($refusal);
            }

            $lines = $this->lines($edit)->lockForUpdate()->get()->keyBy('id_cdpdetalle');
            foreach (array_keys($edit->kept) as $id) {
                if (! $lines->has($id)) {
                    throw new InvalidCdpBasico('Uno de los rubros enviados no es del CDP; vuelva a cargarlo.');
                }
            }
            $expenseTypes = array_column($this->catalog->expenseTypes(), 'name', 'id');
            $existingKeys = $lines->filter(fn (object $row): bool => array_key_exists((int) $row->id_cdpdetalle, $edit->kept))
                ->map(fn (object $row): string => self::rowLineKey($row))->values()->all();
            foreach ($edit->added as $line) {
                (new ClasificadoresLineaCdp($this->catalog))->check($line, $expenseTypes);
                $key = self::lineKey($line);
                if (in_array($key, $existingKeys, true)) {
                    throw new InvalidCdpBasico('Detalle repetido. Debe tener el rubro o alguno de sus clasificadores diferentes a los detalles que ya tiene el CDP.');
                }
                $existingKeys[] = $key;
            }

            $before = (new AuditoriaCdpDetalle($this->db))->snapshot($edit->fiscalYear, $edit->number);
            $totalsBefore = $this->totalsByBudgetLine($edit);

            foreach ($lines as $id => $row) {
                if (! array_key_exists((int) $id, $edit->kept)) {
                    $this->db->table('ccpetcdp_detalle')->where('id_cdpdetalle', $id)->delete();
                } elseif (round((float) $row->valor, 2) !== round($edit->kept[(int) $id], 2)) {
                    $this->db->table('ccpetcdp_detalle')->where('id_cdpdetalle', $id)->update(['valor' => $edit->kept[(int) $id], 'saldo' => $edit->kept[(int) $id]]);
                }
            }
            foreach ($edit->added as $line) {
                $this->db->table('ccpetcdp_detalle')->insert($line->detailRow($edit->fiscalYear, $edit->number, $expenseTypes[$line->expenseType] ?? ''));
            }

            foreach ($this->totalsByBudgetLine($edit) as $key => [$total, $filters]) {
                if (round($total, 2) <= round($totalsBefore[$key][0] ?? 0.0, 2)) {
                    continue;
                }
                $balance = $this->budgetBalances->balance($filters);
                if (round($balance, 2) < 0) {
                    $available = $balance + $total - ($totalsBefore[$key][0] ?? 0.0);
                    throw new InvalidCdpBasico('No tiene este saldo disponible. El aumento no puede ser mayor al saldo disponible ($'.number_format(max(0, $available), 2, ',', '.').') de '.($filters->isInvestment() ? 'el proyecto '.$filters->project : 'la cuenta '.$filters->account).'.');
                }
            }

            $total = round((float) $this->lines($edit)->sum('valor'), 2);
            $this->header($edit->fiscalYear, $edit->number)->update(['valor' => $total, 'saldo' => $total]);
            (new AuditoriaCdpLog($this->db))->record($audit, AuditAction::Edit, 'Editar rubros', $edit->number, (new AuditoriaCdpDetalle($this->db))->changed($edit->fiscalYear, $edit->number, $before));
        });
    }

    /**
     * The available balance of the budget line each stored line draws on,
     * as the screen shows it while the lines are edited. The balance
     * already counts this CDP, so a line may go up by what is left; lines
     * on the same budget line share it.
     *
     * @return array<int, float> by `ccpetcdp_detalle.id_cdpdetalle`
     */
    public function balances(string $fiscalYear, int $number): array
    {
        $byBudgetLine = [];
        $balances = [];
        foreach ($this->lines(new EdicionRubrosCdp($fiscalYear, $number, [], []))->orderBy('id_cdpdetalle')->get() as $row) {
            $filters = self::filtersFor($row, $fiscalYear);
            $byBudgetLine[$filters->key()] ??= round($this->budgetBalances->balance($filters), 2);
            $balances[(int) $row->id_cdpdetalle] = $byBudgetLine[$filters->key()];
        }

        return $balances;
    }

    /**
     * The CDP's total on each budget line (what its balance is counted by),
     * with the line's balance filters.
     *
     * @return array<string, array{0: float, 1: SaldoRubroFilters}>
     */
    private function totalsByBudgetLine(EdicionRubrosCdp $edit): array
    {
        $totals = [];
        foreach ($this->lines($edit)->get() as $row) {
            $filters = self::filtersFor($row, $edit->fiscalYear);
            $key = $filters->key();
            $totals[$key] = [($totals[$key][0] ?? 0.0) + (float) $row->valor, $filters];
        }

        return $totals;
    }

    /**
     * The budget line a stored line draws on: an investment line is told
     * by its project or programmatic indicator, since `tipo_gasto` keeps a
     * name rather than an id.
     */
    private static function filtersFor(object $row, string $fiscalYear): SaldoRubroFilters
    {
        return new SaldoRubroFilters(
            account: (string) $row->cuenta,
            source: (string) $row->fuente,
            fiscalYear: $fiscalYear,
            expenseType: (string) $row->indicador_producto !== '' || (string) $row->bpim !== '' ? SaldoRubroFilters::INVESTMENT : '1',
            budgetSection: (string) $row->seccion_presupuestal,
            paymentMethod: (string) $row->medio_pago,
            expenseValidity: (string) $row->codigo_vigenciag,
            project: (string) $row->bpim,
            program: (string) $row->indicador_producto,
        );
    }

    /**
     * What makes a stored line the same as another (CdpBasicoLine::duplicateKey() without the expense type).
     */
    private static function rowLineKey(object $row): string
    {
        return implode("\x1F", [
            (string) $row->seccion_presupuestal, (string) $row->medio_pago, (string) $row->codigo_vigenciag, (string) $row->bpim,
            (string) $row->indicador_producto, (string) $row->cuenta, (string) $row->fuente, (string) $row->productoservicio,
        ]);
    }

    private static function lineKey(CdpBasicoLine $line): string
    {
        return implode("\x1F", [$line->budgetSection, $line->paymentMethod, $line->expenseValidity, $line->project, $line->program, $line->account, $line->source, $line->cpc]);
    }

    private function lines(EdicionRubrosCdp $edit): \Illuminate\Database\Query\Builder
    {
        return $this->db->table('ccpetcdp_detalle')->where('vigencia', $edit->fiscalYear)->where('consvigencia', $edit->number)->where('tipo_mov', '201');
    }

    private function header(string $fiscalYear, int $number): \Illuminate\Database\Query\Builder
    {
        return $this->db->table('ccpetcdp')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('tipo_mov', '201');
    }
}
