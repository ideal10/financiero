<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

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
 * Saves, changes, annuls and reflects the transfer settlements as
 * LiquidacionesController and LiquidacionesModel did for Liquidación Recaudo
 * Transferencia (movement 101, voucher type 28):
 * - the header in `tesorecaudotransferencialiquidar` (estado S, `idcomp` the
 *   voucher's header id or 0, the year of the date as `vigencia`, `medio_pago`
 *   1 for CSF and 2 for SSF, the "does not require accounting" prefix in the
 *   concept of a settlement without accounting) and one
 *   `tesorecaudotransferencialiquidar_det` row per income line;
 * - the type 28 voucher with the settlement's number, through the voucher
 *   store, only when it is accounted and has accounting lines
 *   (LiquidacionTransferenciaAsiento); without them the stored one is deleted;
 * - annulling sets it to N and annuls its voucher, keeping the lines.
 * Reflecting writes the voucher again from the stored settlement.
 *
 * Kept on purpose, each with a test:
 * - the concept accounts are the newest version of each side
 *   (LiquidacionTransferenciaCatalog::conceptAccounts()), whatever the date;
 * - reflecting forces accounting on, so it writes the voucher of a settlement
 *   that "does not require accounting", with the concept as stored;
 * - reflecting works on every state but annulled, a paid one included;
 * - the concept is uppercased with strtoupper(), the income name in the
 *   voucher detail is not;
 * - the contributor is saved as typed, without looking it up.
 *
 * Fixed on purpose (docs/es/tesoreria/liquidacion-transferencia.md): the
 * number is the one the table gives the row (the legacy took MAX + 1 apart
 * from the insert); the header is written with its movement, and with the
 * bank columns the table requires; the total is the sum of the lines (the
 * browser's was trusted); a settlement that an active collection collects
 * cannot be changed or annulled (the legacy let it, breaking the collection's
 * link); annulling asks for the delete permission (the controller) and a
 * change checks both the stored and the new date; the "does not require
 * accounting" prefix is read from the concept and not repeated on every
 * change; the accounting lines of an income are those of its latest
 * vigencia (the legacy doubled the voucher for an income with several);
 * reflecting rewrites the voucher and `idcomp` only, not the lines; saving
 * and changing refuse an income that is badly parametrized, as the transfer
 * collection does (assertParametrized()), so no settlement is saved that the
 * collection would refuse later (the legacy saved it without the lines it
 * could not post). Reflecting and annulling do not check, so the documents
 * already saved stay workable. New: an audit entry with its detail for each
 * action.
 */
final class LiquidacionTransferenciaRecorder
{
    public const int VOUCHER_TYPE = 28;

    public const string MOVEMENT = '101';

    public const string AUDIT_FUNCTION = 'Liquidación recaudo transferencia';

    public const string REFLECT_AUDIT_FUNCTION = 'Liquidacion transferencia';

    public const string NOT_FOUND = 'La liquidación %d no existe.';

    public const string NOT_ACTIVE = 'Este documento está anulado o pagado, no se puede actualizar.';

    public const string NOT_ACTIVE_TO_ANNUL = 'Este documento está anulado o pagado, no se puede anular.';

    public const string COLLECTED = 'Este documento tiene un recaudo activo, no se puede modificar.';

    public const string ANNULLED_NOT_REFLECTABLE = 'Este documento fue anulado, no se puede reflejar.';

    public const string UNKNOWN_INCOME = 'El ingreso %s no existe.';

    public const string CONCEPT_TOO_LONG = 'El concepto es demasiado largo (máximo %d caracteres).';

    public const int CONCEPT_LENGTH = 200;

    public function __construct(
        private readonly mysqli $connection,
        private readonly LiquidacionTransferenciaCatalog $catalog,
        private readonly LiquidacionTransferenciaRepository $repository,
    ) {
    }

    /**
     * @return int the settlement's number
     *
     * @throws InvalidLiquidacionTransferencia when a line's income does not exist or is badly parametrized, or the concept is too long
     * @throws InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function create(NuevaLiquidacionTransferencia $settlement, WriteGuard $guard, AuditContext $audit): int
    {
        $this->assertOpen($guard, [$settlement->date], 'guardar');

        // Everything read through the query builder is read before the transaction opens.
        $concept = ($settlement->accounted ? '' : LiquidacionTransferencia::NO_ACCOUNTING_PREFIX).$settlement->concept;
        self::assertConceptFits($concept);
        $lines = $this->resolved($settlement->lines);
        $this->assertParametrized($lines, $settlement->date, $settlement->accounted);
        $voucher = $settlement->accounted ? $this->voucherLines($settlement->thirdParty, $lines) : [];
        $total = self::total($settlement->lines);
        $thirdPartyName = $this->repository->thirdPartyName($settlement->thirdParty);

        return $this->atomically(function () use ($settlement, $concept, $lines, $voucher, $total, $thirdPartyName, $guard, $audit): int {
            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudotransferencialiquidar (idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov)
                 VALUES (0, ?, ?, '', '', ?, ?, '', ?, 'S', ?, '101')",
                [$settlement->date, substr($settlement->date, 0, 4), $concept, $settlement->thirdParty, $total, $settlement->withFunds ? '1' : '2'],
            );
            $number = (int) $this->connection->insert_id;
            $this->writeLines($number, $lines);
            $this->writeVoucher($number, $settlement->date, $settlement->concept, $voucher, $guard, replaces: false);

            $this->record($audit, AuditAction::Create, self::AUDIT_FUNCTION, $number, new AuditDetail(
                [
                    'Consecutivo' => (string) $number,
                    'Fecha de documento' => self::displayDate($settlement->date),
                    'Forma de pago' => $settlement->withFunds ? 'CSF' : 'SSF',
                    'Causación contable' => $settlement->accounted ? 'Sí' : 'No',
                    'Tercero' => $settlement->thirdParty.'-'.$thirdPartyName,
                    'Concepto' => $concept,
                    'Valor' => AuditDetail::amount((float) $total),
                ],
                ['Ingreso', 'Sección presupuestal', 'Fuente', 'Valor'],
                array_map(static fn (array $line): array => self::auditLine($line), $lines),
            ));

            return $number;
        });
    }

    /**
     * Whether Ver offers Guardar and Anular: an active settlement that no
     * active collection collects, whose date the user may still change
     * (update() and annul() check the same again).
     */
    public function canChange(LiquidacionTransferencia $settlement, string $userDocument): bool
    {
        return $settlement->canChange() && (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $settlement->date);
    }

    /**
     * Changes an active settlement that no active collection collects: its
     * header and lines, and its voucher written again (or deleted when it is
     * no longer accounted).
     *
     * @throws InvalidLiquidacionTransferencia when it does not exist, is not active or is collected, or an income is badly parametrized
     * @throws InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function update(CambioLiquidacionTransferencia $change, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($change->number);
        $this->assertChangeable($stored, self::NOT_ACTIVE);
        $this->assertOpen($guard, [$stored['date'], $change->date], 'guardar');

        $base = str_starts_with($stored['concept'], LiquidacionTransferencia::NO_ACCOUNTING_PREFIX)
            ? substr($stored['concept'], strlen(LiquidacionTransferencia::NO_ACCOUNTING_PREFIX))
            : $stored['concept'];
        $concept = ($change->accounted ? '' : LiquidacionTransferencia::NO_ACCOUNTING_PREFIX).$base;
        self::assertConceptFits($concept);
        $lines = $this->resolved($change->lines);
        $this->assertParametrized($lines, $change->date, $change->accounted);
        $voucher = $change->accounted ? $this->voucherLines($change->thirdParty, $lines) : [];
        $total = self::total($change->lines);

        $this->atomically(function () use ($change, $concept, $base, $lines, $voucher, $total, $guard, $audit): void {
            $this->lock($change->number);
            $this->assertChangeable($this->stored($change->number), self::NOT_ACTIVE);
            $before = $this->snapshot($change->number);

            Query::execute(
                $this->connection,
                "UPDATE tesorecaudotransferencialiquidar SET fecha = ?, vigencia = ?, concepto = ?, tercero = ?, valortotal = ?, medio_pago = ? WHERE id_recaudo = ? AND tipo_mov = '101'",
                [$change->date, substr($change->date, 0, 4), $concept, $change->thirdParty, $total, $change->withFunds ? '1' : '2', (string) $change->number],
            );
            $this->writeLines($change->number, $lines);
            $this->writeVoucher($change->number, $change->date, $base, $voucher, $guard, replaces: true);
            $after = $this->snapshot($change->number);

            $this->record($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $change->number, AuditDetail::changes(
                ['Consecutivo' => (string) $change->number, 'Concepto' => $concept],
                $before['fields'],
                $after['fields'],
                ['Tipo', 'Código', 'Valor'],
                $before['lines'],
                $after['lines'],
            ));
        });
    }

    /**
     * Annuls an active settlement that no active collection collects: it is
     * set to N and its voucher annulled, the lines staying.
     *
     * @throws InvalidLiquidacionTransferencia when it does not exist, is not active or is collected
     * @throws InvalidComprobanteWrite
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($number);
        $this->assertOpen($guard, [$stored['date']], 'anular');
        $this->assertChangeable($stored, self::NOT_ACTIVE_TO_ANNUL);
        $thirdPartyName = $this->repository->thirdPartyName($stored['third_party']);

        $this->atomically(function () use ($number, $stored, $thirdPartyName, $guard, $audit): void {
            $this->lock($number);
            $this->assertChangeable($this->stored($number), self::NOT_ACTIVE_TO_ANNUL);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ($store->reader()->activeHeaderExists($key)) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesorecaudotransferencialiquidar SET estado = 'N' WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number]);

            $this->record($audit, AuditAction::Annul, self::AUDIT_FUNCTION, $number, new AuditDetail([
                'Consecutivo' => (string) $number,
                'Fecha de documento' => self::displayDate($stored['date']),
                'Tercero' => $stored['third_party'].'-'.$thirdPartyName,
                'Concepto' => $stored['concept'],
                'Valor' => AuditDetail::amount((float) $stored['total']),
                'Estado' => 'Activo → Anulado',
            ]));
        });
    }

    /**
     * Writes the voucher of a settlement again from what is stored (the
     * legacy "reflejar"), forcing accounting on and keeping its date and
     * concept. Any state but annulled may be reflected.
     *
     * @throws InvalidLiquidacionTransferencia when it does not exist or is annulled
     * @throws InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function reflect(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $settlement = $this->repository->find($number) ?? throw new InvalidLiquidacionTransferencia('Datos no encontrados.');
        $this->assertOpen($guard, [$settlement->date], 'reflejar');
        if ($settlement->status === LiquidacionTransferencia::ANNULLED) {
            throw new InvalidLiquidacionTransferencia(self::ANNULLED_NOT_REFLECTABLE);
        }

        $lines = array_map(fn (LiquidacionTransferenciaLine $line): array => [
            'income' => $line->income, 'incomeName' => $line->incomeName, 'section' => $line->section, 'sectionName' => $line->sectionName,
            'source' => $line->source, 'sourceName' => $line->sourceName, 'value' => $line->value,
        ], $settlement->lines);
        $voucher = $this->voucherLines($settlement->thirdParty, $lines);

        $this->atomically(function () use ($settlement, $voucher, $guard, $audit): void {
            $before = $this->snapshot($settlement->number);
            $this->writeVoucher($settlement->number, $settlement->date, $settlement->concept, $voucher, $guard, replaces: true);
            $after = $this->snapshot($settlement->number);

            $this->record($audit, AuditAction::Reflect, self::REFLECT_AUDIT_FUNCTION, $settlement->number, AuditDetail::changes(
                ['Consecutivo' => (string) $settlement->number, 'Concepto' => $settlement->concept],
                $before['fields'],
                $after['fields'],
                ['Tipo', 'Código', 'Valor'],
                $before['lines'],
                $after['lines'],
            ));
        });
    }

    /**
     * The lines with the names the audit and the voucher need, read from the
     * database; an income that does not exist is refused.
     *
     * @param  list<LiquidacionTransferenciaLineInput>  $inputs
     * @return list<array{income: string, incomeName: string, section: string, sectionName: string, source: string, sourceName: string, value: string}>
     *
     * @throws InvalidLiquidacionTransferencia
     */
    private function resolved(array $inputs): array
    {
        $sections = array_column($this->catalog->sections(), 'name', 'code');
        $lines = [];
        foreach ($inputs as $input) {
            $incomeName = $this->catalog->incomeName($input->income) ?? throw new InvalidLiquidacionTransferencia(sprintf(self::UNKNOWN_INCOME, $input->income));
            $lines[] = [
                'income' => $input->income,
                'incomeName' => $incomeName,
                'section' => $input->section,
                'sectionName' => (string) ($sections[$input->section] ?? ''),
                'source' => $input->source,
                'sourceName' => $input->source === '' ? '' : (string) ($this->catalog->sourceName($input->source) ?? ''),
                'value' => $input->value,
            ];
        }

        return $lines;
    }

    /**
     * Refuses to save or change a settlement whose incomes the transfer
     * collection would refuse (the same check, with the settlement's date),
     * and, when it is accounted, the gravado ones whose concept lacks the
     * account of the credit side, which the voucher also posts (it would not
     * balance). Read before the transaction opens.
     *
     * @param  list<array{income: string, incomeName: string, section: string, sectionName: string, source: string, sourceName: string, value: string}>  $lines
     *
     * @throws InvalidLiquidacionTransferencia
     */
    private function assertParametrized(array $lines, string $date, bool $accounted): void
    {
        $check = IngresoParametrizacionCheck::forMysqli($this->connection);
        $incomes = array_values(array_unique(array_column($lines, 'income')));

        $refusal = $check->refusal($incomes, AccountMark::DebitYes, true, $date, checksSource: false);
        if ($refusal === null && $accounted) {
            $gravado = array_values(array_filter($incomes, fn (string $income): bool => ($this->catalog->incomeLines($income)[0]['contabiliza'] ?? '') === 'S'));
            $refusal = $gravado === [] ? null : $check->refusal($gravado, AccountMark::DebitNo, false, $date, checksSource: false);
        }
        if ($refusal !== null) {
            throw new InvalidLiquidacionTransferencia($refusal);
        }
    }

    /**
     * The voucher lines of every income line: for each accounting line of the
     * income's latest vigencia that is gravado, the accounts of its concept
     * for the cost center of the line's section.
     *
     * @param  list<array{income: string, incomeName: string, section: string, sectionName: string, source: string, sourceName: string, value: string}>  $lines
     * @return list<ComprobanteLine>
     */
    private function voucherLines(string $thirdParty, array $lines): array
    {
        $voucher = [];
        foreach ($lines as $line) {
            $costCenter = $this->catalog->costCenterOf($line['section']);
            foreach ($this->catalog->incomeLines($line['income']) as $incomeLine) {
                if ($incomeLine['contabiliza'] !== 'S') {
                    continue;
                }
                $voucher = [...$voucher, ...LiquidacionTransferenciaAsiento::lines(
                    $thirdParty,
                    $costCenter,
                    $line['income'],
                    $line['incomeName'],
                    $line['value'],
                    (string) $incomeLine['porcentaje'],
                    $this->catalog->conceptAccounts((string) $incomeLine['concepto'], $costCenter),
                )];
            }
        }

        return $voucher;
    }

    /**
     * Replaces the income lines of the settlement.
     *
     * @param  list<array{income: string, section: string, source: string, value: string}>  $lines
     */
    private function writeLines(int $number, array $lines): void
    {
        Query::execute($this->connection, 'DELETE FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = ?', [(string) $number]);
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado, fuente, cc) VALUES (?, ?, ?, 'S', ?, ?)",
                [(string) $number, $line['income'], $line['value'], $line['source'], $line['section']],
            );
        }
    }

    /**
     * Writes the voucher, created or replacing the stored one, and keeps its
     * header id in the settlement; with no lines there is no voucher, and a
     * stored one is deleted.
     *
     * @param  list<ComprobanteLine>  $voucher
     */
    private function writeVoucher(int $number, string $date, string $concept, array $voucher, WriteGuard $guard, bool $replaces): void
    {
        $store = new ComprobanteStore($this->connection);
        $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
        $headerId = 0;
        if ($voucher === []) {
            if ($replaces && $store->reader()->headerDates($key) !== []) {
                $store->delete($key, $guard);
            }
        } elseif ($replaces) {
            $headerId = $store->rewrite($key, $date, $concept, $voucher, CabeceraTotals::DebitCredit, $guard)->headerId;
        } else {
            $headerId = $store->create(self::VOUCHER_TYPE, $number, $date, $concept, $voucher, CabeceraTotals::DebitCredit, $guard)->headerId;
        }
        Query::execute($this->connection, "UPDATE tesorecaudotransferencialiquidar SET idcomp = ? WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $headerId, (string) $number]);
    }

    /**
     * The sum of the lines, rounded to cents, as the text the table stores.
     *
     * @param  list<LiquidacionTransferenciaLineInput>  $lines
     */
    private static function total(array $lines): string
    {
        return number_format(round(array_sum(array_map(static fn (LiquidacionTransferenciaLineInput $line): float => (float) $line->value, $lines)), 2), 2, '.', '');
    }

    /**
     * @throws InvalidLiquidacionTransferencia
     */
    private static function assertConceptFits(string $concept): void
    {
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidLiquidacionTransferencia(sprintf(self::CONCEPT_TOO_LONG, self::CONCEPT_LENGTH));
        }
    }

    /**
     * @param  array{status: string, collected: bool}  $stored
     *
     * @throws InvalidLiquidacionTransferencia
     */
    private function assertChangeable(array $stored, string $notActive): void
    {
        if ($stored['status'] !== LiquidacionTransferencia::ACTIVE) {
            throw new InvalidLiquidacionTransferencia($notActive);
        }
        if ($stored['collected']) {
            throw new InvalidLiquidacionTransferencia(self::COLLECTED);
        }
    }

    /**
     * Locks the settlement's header, so two users changing it at once, or
     * a collection being saved, wait for each other.
     */
    private function lock(int $number): void
    {
        Query::select($this->connection, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = ? AND tipo_mov = '101' FOR UPDATE", [(string) $number]);
    }

    /**
     * @return array{date: string, status: string, concept: string, third_party: string, total: string, collected: bool}
     *
     * @throws InvalidLiquidacionTransferencia when there is no such settlement
     */
    private function stored(int $number): array
    {
        $row = Query::select($this->connection, "SELECT fecha, estado, concepto, tercero, valortotal FROM tesorecaudotransferencialiquidar WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidLiquidacionTransferencia(sprintf(self::NOT_FOUND, $number));
        }
        $collected = Query::select($this->connection, "SELECT 1 FROM tesorecaudotransferencia WHERE idcomp = ? AND estado = 'S' AND tipo_mov = '101' LIMIT 1", [(string) $number]) !== [];

        return [
            'date' => (string) $row['fecha'],
            'status' => (string) $row['estado'],
            'concept' => (string) $row['concepto'],
            'third_party' => (string) $row['tercero'],
            'total' => (string) $row['valortotal'],
            'collected' => $collected,
        ];
    }

    /**
     * What the audit compares before and after a change: the header's fields
     * and one row for each income line and each voucher line.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, "SELECT fecha, concepto, tercero, valortotal, IF(medio_pago = 1, 'CSF', 'SSF') AS medio_pago FROM tesorecaudotransferencialiquidar WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number])[0] ?? null;
        $incomes = Query::select($this->connection, 'SELECT ingreso, valor FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = ? ORDER BY id_det', [(string) $number]);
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
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'tercero' => 'Tercero', 'medio_pago' => 'Medio de pago', 'valortotal' => 'Valor']),
            'lines' => $lines,
        ];
    }

    /**
     * @param  array{income: string, incomeName: string, section: string, sectionName: string, source: string, sourceName: string, value: string}  $line
     * @return list<string>
     */
    private static function auditLine(array $line): array
    {
        return [
            $line['income'].'-'.$line['incomeName'],
            $line['section'].'-'.$line['sectionName'],
            $line['source'].'-'.$line['sourceName'],
            AuditDetail::amount((float) $line['value']),
        ];
    }

    private static function displayDate(string $date): string
    {
        $parts = explode('-', $date);

        return count($parts) === 3 ? $parts[2].'/'.$parts[1].'/'.$parts[0] : $date;
    }

    private function record(AuditContext $audit, AuditAction $action, string $function, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $function, (string) $number, $detail));
    }

    /**
     * Refuses a date the user may not change, with the legacy message of the action.
     *
     * @param  list<string>  $dates
     *
     * @throws InvalidLiquidacionTransferencia
     */
    private function assertOpen(WriteGuard $guard, array $dates, string $action): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidLiquidacionTransferencia("No es posible {$action}, la fecha está bloqueada.");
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
