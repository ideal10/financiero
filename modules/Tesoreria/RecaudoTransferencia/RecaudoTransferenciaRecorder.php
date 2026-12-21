<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Saves, changes, annuls and reflects the transfer collections as
 * RecaudosModel and RecaudosController did for teso-recaudotransferencia.php
 * (movement 101):
 * - the header in `tesorecaudotransferencia` (estado S, presupuesto 3, the
 *   settlement as `idcomp`, its concept, contributor and total, the account
 *   number as `ncuentaban`, `mediopago` the settlement's, the year of the
 *   date as `vigencia`), whose number is the one the table gives it;
 * - one `tesorecaudotransferencia_det` row per income line of the settlement;
 * - one `pptoingtranppto` row per budget line of each income (AfectacionPresupuestal),
 *   and the voucher lines of each line of the income, by its percentage;
 * - the type 14 voucher with the collection's number (RecaudoTransferenciaAsiento),
 *   through the voucher store;
 * - the settlement set to P; annulling sets it to S again.
 * Editing (the date and the account) and reflecting write the header, the
 * lines, the budget rows and the voucher again from the settlement.
 *
 * Kept on purpose, each with a test:
 * - the settlement is updated by its number alone, without its movement;
 * - the header takes `banco` from the account: the bank's holder, but for a
 *   collection without financing (SSF) the payment medium's `tercero` when
 *   created and an empty string when edited or reflected, as the legacy page
 *   wrote them; the SSF flag `mediopago` is the settlement's `medio_pago`;
 * - editing and reflecting write the settlement's total as the collection's
 *   (valortotal) and take the lines of the settlement that have an income;
 * - annulling keeps the lines and the budget rows;
 * - a reflected collection may be reversed (R), not annulled (N).
 *
 * Fixed on purpose (docs/es/tesoreria/recaudo-transferencia.md): the legacy
 * page ignored the percentages of the income, posting each budget row with the
 * line's whole value and the voucher with the first line's concept alone, and
 * saved a collection whose income is not parametrized well (no lines,
 * percentages that do not add up, a concept without account, a budget line
 * without account or source), which is now refused with what to correct;
 * it trusted the lines and amounts the browser posted back, which are now
 * read from the settlement; it saved a collection whose income has no
 * account in the concept on the date, leaving a voucher without lines for
 * that income (now refused); it annulled collections that were not active
 * (now refused); and it took the number from the last insert while the
 * settlement was checked apart. New: an audit entry with its detail for each
 * action.
 */
final class RecaudoTransferenciaRecorder
{
    public const int VOUCHER_TYPE = 14;

    public const string MOVEMENT = '101';

    public const string AUDIT_FUNCTION = 'Recaudo transferencia';

    public const string REFLECT_AUDIT_FUNCTION = 'Comprobante de transferencia';

    public const string ALREADY_SAVED = 'Esta liquidación ya se guardó, intente con otro.';

    public const string SETTLEMENT_NOT_FOUND = 'La liquidación %d no existe.';

    public const string SETTLEMENT_NOT_PENDING = 'La liquidación %d no está pendiente de recaudo.';

    public const string NO_LINES = 'La liquidación %d no tiene ingresos.';

    public const string ACCOUNT_NOT_FOUND = 'La cuenta %s no existe o no está activa.';

    public const string COLLECTED_IN_NOT_FOUND = 'La cuenta en la que se recaudó (%s) ya no existe o no está activa.';

    public const string NO_CONCEPT_ACCOUNT = 'El ingreso %s no tiene cuenta contable en la fecha del recaudo.';

    public const string NOT_FOUND = 'El recaudo %d no existe.';

    public const string ANNULLED_NOT_UPDATABLE = 'Este documento fue anulado, no se puede actualizar.';

    public const string ANNULLED_NOT_REFLECTABLE = 'Este documento fue anulado, no se puede reflejar.';

    public const string NOT_ACTIVE = 'El recaudo no está activo, no se puede anular.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly RecaudoTransferenciaCatalog $catalog,
        private readonly RecaudoTransferenciaRepository $repository,
    ) {
    }

    /**
     * @return int the collection's number
     *
     * @throws InvalidRecaudoTransferencia when the settlement or the account is not valid, or an income has no account
     * @throws InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function create(NuevoRecaudoTransferencia $collection, WriteGuard $guard, AuditContext $audit): int
    {
        $this->assertOpen($guard, $collection->date, 'guardar');

        // Everything read through the query builder is read before the transaction opens.
        $settlement = $this->repository->settlement($collection->settlement) ?? throw new InvalidRecaudoTransferencia(sprintf(self::SETTLEMENT_NOT_FOUND, $collection->settlement));
        if ($settlement->status === Liquidacion::PAID) {
            throw new InvalidRecaudoTransferencia(self::ALREADY_SAVED);
        }
        if ($settlement->status !== Liquidacion::PENDING) {
            throw new InvalidRecaudoTransferencia(sprintf(self::SETTLEMENT_NOT_PENDING, $settlement->number));
        }
        $account = $this->account($settlement, $collection->account);
        $booking = $this->booking($settlement, $account, $collection->date);

        return $this->atomically(function () use ($collection, $settlement, $account, $booking, $guard, $audit): int {
            // The settlement is locked, so two users saving it at once cannot both collect it.
            $locked = Query::select($this->connection, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = ? AND tipo_mov = '101' FOR UPDATE", [(string) $settlement->number])[0]['estado'] ?? null;
            $collected = Query::select($this->connection, "SELECT 1 FROM tesorecaudotransferencia WHERE idcomp = ? AND estado = 'S' LIMIT 1", [(string) $settlement->number]);
            if ($locked !== Liquidacion::PENDING || $collected !== []) {
                throw new InvalidRecaudoTransferencia(self::ALREADY_SAVED);
            }

            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudotransferencia (idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, presupuesto, mediopago, tipo_mov)
                 VALUES (?, ?, ?, ?, ?, ?, ?, '', ?, 'S', '3', ?, ?)",
                [
                    (string) $settlement->number, $collection->date, substr($collection->date, 0, 4), self::bankColumn($account), $account->number, $settlement->concept,
                    $settlement->thirdParty, $settlement->total, (string) $settlement->paymentMedium, self::MOVEMENT,
                ],
            );
            $number = (int) $this->connection->insert_id;
            $this->writeLines($number, $collection->date, $settlement, $booking, $guard, replacesVoucher: false);
            Query::execute($this->connection, "UPDATE tesorecaudotransferencialiquidar SET estado = 'P' WHERE id_recaudo = ?", [(string) $settlement->number]);
            $this->record($audit, AuditAction::Create, self::AUDIT_FUNCTION, $number, new AuditDetail(
                [
                    'Consecutivo' => (string) $number,
                    'Fecha' => $collection->date,
                    'Liquidación' => (string) $settlement->number,
                    'Forma de pago' => $account->isBank() ? 'Banco' : 'Medio de pago',
                    'Cuenta' => $account->number.'-'.$account->name,
                    'Tercero' => $settlement->thirdParty.'-'.$settlement->thirdPartyName,
                    'Concepto' => $settlement->concept,
                    'Valor' => AuditDetail::amount((float) $settlement->total),
                ],
                ['Ingreso', 'Sección presupuestal', 'Fuente', 'Valor'],
                array_map(fn (LiquidacionLine $line): array => self::auditLine($line), $settlement->lines),
            ));

            return $number;
        });
    }

    /**
     * Whether Ver offers Guardar or Anular: an active collection whose date
     * the user may still change (update() and annul() check the same again).
     */
    public function canChange(string $status, string $date, string $userDocument): bool
    {
        return $status === 'S' && (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $date);
    }

    /**
     * Changes the date and the account of an active collection and writes its
     * header, lines, budget rows and voucher again from the settlement.
     *
     * @throws InvalidRecaudoTransferencia when it is not active or the account is not valid
     * @throws InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function update(CambioRecaudoTransferencia $change, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($change->number);
        if ($stored['status'] !== 'S') {
            throw new InvalidRecaudoTransferencia(self::ANNULLED_NOT_UPDATABLE);
        }
        $this->assertOpen($guard, $change->date, 'guardar');

        $settlement = $this->repository->settlement($stored['settlement'], matchedIncomesOnly: true) ?? throw new InvalidRecaudoTransferencia(sprintf(self::SETTLEMENT_NOT_FOUND, $stored['settlement']));
        $account = $this->account($settlement, $change->account);

        $this->rewriteFrom($change->number, $change->date, $settlement, $account, $guard, $audit, AuditAction::Edit, self::AUDIT_FUNCTION);
    }

    /**
     * Writes the collection's header, lines, budget rows and voucher again from
     * its settlement and the account it was collected in (the legacy
     * "reflejar"), keeping its date. An annulled collection cannot be
     * reflected.
     *
     * @throws InvalidRecaudoTransferencia when it is annulled or its account no longer exists
     * @throws InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function reflect(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($number);
        $this->assertOpen($guard, $stored['date'], 'reflejar');
        if ($stored['status'] === 'N') {
            throw new InvalidRecaudoTransferencia(self::ANNULLED_NOT_REFLECTABLE);
        }

        $settlement = $this->repository->settlement($stored['settlement'], matchedIncomesOnly: true) ?? throw new InvalidRecaudoTransferencia(sprintf(self::SETTLEMENT_NOT_FOUND, $stored['settlement']));
        $account = $this->catalog->collectedIn($stored['account'], $settlement->isCollectedInMedium()) ?? throw new InvalidRecaudoTransferencia(sprintf(self::COLLECTED_IN_NOT_FOUND, $stored['account']));

        $this->rewriteFrom($number, $stored['date'], $settlement, $account, $guard, $audit, AuditAction::Reflect, self::REFLECT_AUDIT_FUNCTION);
    }

    /**
     * Annuls an active collection: its voucher is annulled, the collection set
     * to N and its settlement pending (S) again.
     *
     * @throws InvalidRecaudoTransferencia when it does not exist or is not active
     * @throws InvalidComprobanteWrite
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($number);
        $this->assertOpen($guard, $stored['date'], 'anular');
        if ($stored['status'] !== 'S') {
            throw new InvalidRecaudoTransferencia(self::NOT_ACTIVE);
        }
        $settlement = $this->repository->settlement($stored['settlement']);

        $this->atomically(function () use ($number, $stored, $settlement, $guard, $audit): void {
            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ($store->reader()->activeHeaderExists($key)) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesorecaudotransferencia SET estado = 'N' WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number]);
            Query::execute($this->connection, "UPDATE tesorecaudotransferencialiquidar SET estado = 'S' WHERE id_recaudo = ?", [(string) $stored['settlement']]);
            $this->record($audit, AuditAction::Annul, self::AUDIT_FUNCTION, $number, new AuditDetail([
                'Consecutivo' => (string) $number,
                'Fecha' => $stored['date'],
                'Liquidación' => (string) $stored['settlement'],
                'Tercero' => $settlement === null ? '' : $settlement->thirdParty.'-'.$settlement->thirdPartyName,
                'Concepto' => $settlement === null ? '' : $settlement->concept,
                'Valor' => AuditDetail::amount((float) ($settlement->total ?? 0)),
                'Estado' => 'Activo → Anulado',
                'Estado de la liquidación' => 'P → S',
            ]));
        });
    }

    /**
     * Updates the header and writes everything again in one transaction, with
     * an audit entry of what changed.
     */
    private function rewriteFrom(int $number, string $date, Liquidacion $settlement, CuentaRecaudo $account, WriteGuard $guard, AuditContext $audit, AuditAction $action, string $function): void
    {
        $booking = $this->booking($settlement, $account, $date);

        $this->atomically(function () use ($number, $date, $settlement, $account, $booking, $guard, $audit, $action, $function): void {
            $before = $this->snapshot($number);
            // Legacy: an SSF collection is written with an empty `banco` when edited, and every one takes the settlement's total.
            Query::execute(
                $this->connection,
                "UPDATE tesorecaudotransferencia SET fecha = ?, vigencia = ?, banco = ?, ncuentaban = ?, valortotal = ? WHERE id_recaudo = ? AND tipo_mov = '101'",
                [$date, substr($date, 0, 4), $account->holder, $account->number, $settlement->total, (string) $number],
            );
            $this->writeLines($number, $date, $settlement, $booking, $guard, replacesVoucher: true);
            $after = $this->snapshot($number);

            $this->record($audit, $action, $function, $number, AuditDetail::changes(
                ['Consecutivo' => (string) $number, 'Liquidación' => (string) $settlement->number, 'Concepto' => $settlement->concept],
                $before['fields'],
                $after['fields'],
                ['Tipo', 'Código', 'Valor'],
                $before['lines'],
                $after['lines'],
            ));
        });
    }

    /**
     * The budget rows and the voucher lines of every income line of the
     * settlement, read before the transaction opens.
     *
     * @return list<array{line: LiquidacionLine, budget: list<array{account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}>, voucher: list<ComprobanteLine>}>
     *
     * @throws InvalidRecaudoTransferencia
     */
    private function booking(Liquidacion $settlement, CuentaRecaudo $account, string $date): array
    {
        if ($settlement->lines === []) {
            throw new InvalidRecaudoTransferencia(sprintf(self::NO_LINES, $settlement->number));
        }

        $refusal = IngresoParametrizacionCheck::forMysqli($this->connection)->refusal(
            array_values(array_unique(array_map(static fn (LiquidacionLine $line): string => $line->income, $settlement->lines))),
            AccountMark::DebitYes,
            true,
            $date,
            checksSource: false,
        );
        if ($refusal !== null) {
            throw new InvalidRecaudoTransferencia($refusal);
        }

        $booking = [];
        foreach ($settlement->lines as $line) {
            $incomeLines = $this->catalog->incomeLines($line->income);
            $costCenter = $this->catalog->costCenterOf($line->section);
            $voucher = [];
            foreach (AfectacionPresupuestal::shares($incomeLines, $line->value) as $index => $share) {
                $voucher = [...$voucher, ...RecaudoTransferenciaAsiento::lines(
                    $account->account,
                    $settlement->thirdParty,
                    $costCenter,
                    $line->incomeName,
                    $share,
                    $this->catalog->conceptAccounts((string) $incomeLines[$index]['concepto'], $costCenter, $date),
                )];
            }
            if ($voucher === []) {
                throw new InvalidRecaudoTransferencia(sprintf(self::NO_CONCEPT_ACCOUNT, trim($line->income.' - '.$line->incomeName)));
            }
            $booking[] = [
                'line' => $line,
                'budget' => AfectacionPresupuestal::rows($incomeLines, $line->value, substr($date, 0, 4), $line->source, $line->section, $settlement->withFunds()),
                'voucher' => $voucher,
            ];
        }

        return $booking;
    }

    /**
     * Replaces the budget rows and the lines of the collection and writes its
     * voucher, created or replacing the stored one.
     *
     * @param  list<array{line: LiquidacionLine, budget: list<array<string, mixed>>, voucher: list<ComprobanteLine>}>  $booking
     */
    private function writeLines(int $number, string $date, Liquidacion $settlement, array $booking, WriteGuard $guard, bool $replacesVoucher): void
    {
        Query::execute($this->connection, 'DELETE FROM pptoingtranppto WHERE idrecibo = ?', [(string) $number]);
        Query::execute($this->connection, 'DELETE FROM tesorecaudotransferencia_det WHERE id_recaudo = ?', [(string) $number]);
        $voucher = [];
        foreach ($booking as $entry) {
            foreach ($entry['budget'] as $row) {
                Query::execute(
                    $this->connection,
                    'INSERT INTO pptoingtranppto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$row['account'], (string) $number, $row['value'], $row['year'], $row['source'], $row['product'], $row['section'], $row['medium'], (string) $row['expenseValidity']],
                );
            }
            $voucher = [...$voucher, ...$entry['voucher']];
            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudotransferencia_det (id_recaudo, ingreso, valor, estado) VALUES (?, ?, ?, 'S')",
                [(string) $number, $entry['line']->income, $entry['line']->value],
            );
        }

        $store = new ComprobanteStore($this->connection);
        if ($replacesVoucher) {
            $store->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $date, $settlement->concept, $voucher, CabeceraTotals::DebitCredit, $guard);
        } else {
            $store->create(self::VOUCHER_TYPE, $number, $date, $settlement->concept, $voucher, CabeceraTotals::DebitCredit, $guard);
        }
    }

    /**
     * The account the user chose: a bank for a settlement with financing, a
     * payment medium for one without.
     *
     * @throws InvalidRecaudoTransferencia
     */
    private function account(Liquidacion $settlement, string $key): CuentaRecaudo
    {
        $account = $settlement->withFunds()
            ? $this->catalog->bankAccount($key)
            : (ctype_digit($key) ? $this->catalog->paymentMedium((int) $key) : null);

        return $account ?? throw new InvalidRecaudoTransferencia(sprintf(self::ACCOUNT_NOT_FOUND, $key));
    }

    /**
     * What `banco` holds when a collection is created: the bank's holder, or
     * for a payment medium (which has none) its `tercero`.
     */
    private static function bankColumn(CuentaRecaudo $account): string
    {
        return $account->isBank() ? $account->holder : $account->number;
    }

    /**
     * @return list<string>
     */
    private static function auditLine(LiquidacionLine $line): array
    {
        return [
            $line->income.'-'.$line->incomeName,
            $line->section.'-'.$line->sectionName,
            $line->source.'-'.$line->sourceName,
            AuditDetail::amount((float) $line->value),
        ];
    }

    /**
     * @return array{settlement: int, date: string, status: string, account: string}
     *
     * @throws InvalidRecaudoTransferencia when there is no such collection
     */
    private function stored(int $number): array
    {
        $row = Query::select($this->connection, "SELECT idcomp, fecha, estado, ncuentaban FROM tesorecaudotransferencia WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidRecaudoTransferencia(sprintf(self::NOT_FOUND, $number));
        }

        return ['settlement' => (int) $row['idcomp'], 'date' => (string) $row['fecha'], 'status' => (string) $row['estado'], 'account' => (string) $row['ncuentaban']];
    }

    /**
     * What the audit compares before and after a change: the header's fields
     * and one row for each income line and each voucher line.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, "SELECT fecha, vigencia, banco, ncuentaban, valortotal FROM tesorecaudotransferencia WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number])[0] ?? null;
        $incomes = Query::select($this->connection, 'SELECT ingreso, valor FROM tesorecaudotransferencia_det WHERE id_recaudo = ? ORDER BY id_det', [(string) $number]);
        $voucher = Query::select($this->connection, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, (string) $number]);

        $lines = array_map(fn (array $row): array => ['Ingreso', (string) $row['ingreso'], AuditSnapshot::text($row['valor'])], $incomes);
        foreach ($voucher as $row) {
            if ((float) $row['valdebito'] !== 0.0) {
                $lines[] = ['Débito', (string) $row['cuenta'], AuditSnapshot::text($row['valdebito'])];
            }
            if ((float) $row['valcredito'] !== 0.0) {
                $lines[] = ['Crédito', (string) $row['cuenta'], AuditSnapshot::text($row['valcredito'])];
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'vigencia' => 'Vigencia', 'banco' => 'Banco', 'ncuentaban' => 'Cuenta', 'valortotal' => 'Valor']),
            'lines' => $lines,
        ];
    }

    private function record(AuditContext $audit, AuditAction $action, string $function, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $function, (string) $number, $detail));
    }

    /**
     * Refuses a date the user may not change, with the legacy message of the action.
     *
     * @throws InvalidRecaudoTransferencia
     */
    private function assertOpen(WriteGuard $guard, string $date, string $action): void
    {
        try {
            $guard->assertOpen([$date]);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidRecaudoTransferencia("No es posible {$action}, la fecha está bloqueada.");
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
