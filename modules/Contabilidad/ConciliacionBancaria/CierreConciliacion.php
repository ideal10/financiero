<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use InvalidArgumentException;
use mysqli;
use Throwable;

/**
 * Closes a bank account's reconciliation (`conciliacion_cierres`), opens it
 * again, and tells whether a period is closed. A reconciliation closes only as it is saved:
 * the calculator reads it again, and its difference must be none. While a
 * closure covers any day of a period, that period's reconciliation is not
 * saved again and its bank statements are not changed.
 *
 * Closing marks the bank account's lines of the vouchers reconciled in the
 * period (`comprobante_det.conciliacion_cierre`, the closure's id), and
 * ComprobanteStore then refuses to change those vouchers; reopening clears the
 * mark.
 *
 * Closing is logged in `auditoria` (action 'cerrar', with the balances in
 * its detail) and in `cont_auditoria` (function 7), in one transaction with
 * the closure. Reopening removes the closure, so the period can be saved and
 * closed again, and logs it the same way (action 'reabrir', with who had
 * closed it and the reason): the audit log keeps the history.
 */
final class CierreConciliacion
{
    /** The `cont_funciones` row of the bank reconciliation. */
    private const int LEGACY_FUNCTION = 7;

    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * The first closure of the account that covers any day from $dateFrom to
     * $dateTo (Y-m-d), null when there is none.
     */
    public function closureCovering(string $account, string $dateFrom, string $dateTo): ?CierreConciliacionRecord
    {
        $row = Query::select(
            $this->entity,
            'SELECT cuenta, periodo1, periodo2, usuario, fecha FROM conciliacion_cierres
              WHERE cuenta = ? AND periodo1 <= ? AND periodo2 >= ? ORDER BY periodo1 LIMIT 1',
            [$account, $dateTo, $dateFrom],
        )[0] ?? null;

        return $row === null ? null : CierreConciliacionRecord::fromRow($row);
    }

    /**
     * The closed reconciliation the voucher's lines are marked with
     * (`comprobante_det.conciliacion_cierre`), the latest when there are
     * several; null when it is in none.
     */
    public function closureOfVoucher(ComprobanteKey $key): ?CierreConciliacionRecord
    {
        $row = Query::select(
            $this->entity,
            'SELECT c.cuenta, c.periodo1, c.periodo2, c.usuario, c.fecha
               FROM comprobante_det d INNER JOIN conciliacion_cierres c ON c.id = d.conciliacion_cierre
              WHERE d.tipo_comp = ? AND d.numerotipo = ? ORDER BY c.periodo2 DESC LIMIT 1',
            [$key->type, $key->number],
        )[0] ?? null;

        return $row === null ? null : CierreConciliacionRecord::fromRow($row);
    }

    /**
     * Refuses a change to the reconciliation of the period when a closure
     * covers any day of it.
     *
     * @throws ConciliacionCerrada
     */
    public function assertOpen(string $account, string $dateFrom, string $dateTo): void
    {
        $closure = $this->closureCovering($account, $dateFrom, $dateTo);
        if ($closure !== null) {
            throw new ConciliacionCerrada(sprintf(
                'La conciliación de la cuenta %s del %s al %s está cerrada; no se puede modificar.',
                $account,
                self::displayDate($closure->dateFrom),
                self::displayDate($closure->dateTo),
            ));
        }
    }

    /**
     * Closes the saved reconciliation of the screen's account and dates.
     *
     * @param  string  $closedAt  Y-m-d H:i:s
     * @param  AuditContext|null  $context  null when the session has no menu module; then only `cont_auditoria` is written
     * @param  string  $functionName  the menu option's name, as the audit report lists it
     *
     * @throws ConciliacionCerrada when a closure already covers the period or the saved reconciliation has a difference
     */
    public function close(
        ConciliacionCriteria $criteria,
        string $closedAt,
        ?AuditContext $context,
        string $functionName,
        string $userDocument,
        string $userName,
        string $ipAddress,
    ): CierreConciliacionRecord {
        $this->entity->begin_transaction();
        try {
            $this->assertOpen($criteria->account, $criteria->dateFrom, $criteria->dateTo);

            $worksheet = (new ConciliacionCalculator($this->entity))->calculate($criteria);
            if ($worksheet->difference != 0.0) {
                throw new ConciliacionCerrada(sprintf(
                    'La conciliación guardada tiene una diferencia de %s. Guarde la conciliación sin diferencia antes de cerrarla.',
                    number_format($worksheet->difference, 2, ',', '.'),
                ));
            }

            Query::execute(
                $this->entity,
                'INSERT INTO conciliacion_cierres (cuenta, periodo1, periodo2, extractobanc, extractocalc, cedula, usuario, fecha) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $criteria->account, $criteria->dateFrom, $criteria->dateTo, $worksheet->statementBalance,
                    $worksheet->calculatedStatementBalance, $userDocument, $userName, $closedAt,
                ],
            );
            $closureId = (string) $this->entity->insert_id;
            (new ComprobanteStore($this->entity))->markReconciliationClosed(
                (int) $closureId,
                $criteria->account,
                $this->reconciledVouchers($criteria->account, $criteria->dateFrom, $criteria->dateTo),
            );

            if ($context !== null) {
                (new AuditLog($this->entity))->record(new AuditEntry(
                    $context,
                    AuditAction::Close,
                    $functionName,
                    $closureId,
                    new AuditDetail([
                        'Cuenta' => $criteria->account,
                        'Periodo' => self::displayDate($criteria->dateFrom).' - '.self::displayDate($criteria->dateTo),
                        'Saldo extracto' => number_format($worksheet->statementBalance, 2, ',', '.'),
                        'Saldo extracto calculado' => number_format($worksheet->calculatedStatementBalance, 2, ',', '.'),
                        'Saldo final en libros' => number_format($worksheet->closingBalance, 2, ',', '.'),
                    ]),
                ));
            }
            Query::execute(
                $this->entity,
                "INSERT INTO cont_auditoria (cont_funciones_id, nombre, accion, cedula, usuario, ip, consecutivo) VALUES (?, '', 'Cerrar', ?, ?, ?, ?)",
                [self::LEGACY_FUNCTION, $userDocument, $userName, $ipAddress, $closureId],
            );

            $this->entity->commit();
        } catch (Throwable $e) {
            $this->entity->rollback();

            throw $e;
        }

        return new CierreConciliacionRecord($criteria->account, $criteria->dateFrom, $criteria->dateTo, $userName, $closedAt);
    }

    /**
     * Opens again the closure of exactly the account and dates given.
     *
     * @param  string  $reason  why it is opened again, required
     * @param  string  $reopenedAt  Y-m-d H:i:s
     * @param  AuditContext|null  $context  null when the session has no menu module; then only `cont_auditoria` is written
     * @param  string  $functionName  the menu option's name, as the audit report lists it
     *
     * @throws ConciliacionCerrada when there is no reason or no such closure
     */
    public function reopen(
        string $account,
        string $dateFrom,
        string $dateTo,
        string $reason,
        string $reopenedAt,
        ?AuditContext $context,
        string $functionName,
        string $userDocument,
        string $userName,
        string $ipAddress,
    ): void {
        $reason = trim($reason);
        if ($reason === '') {
            throw new ConciliacionCerrada('Escriba el motivo para reabrir la conciliación.');
        }

        $this->entity->begin_transaction();
        try {
            $row = Query::select(
                $this->entity,
                'SELECT id, cuenta, periodo1, periodo2, usuario, fecha FROM conciliacion_cierres
                  WHERE cuenta = ? AND periodo1 = ? AND periodo2 = ? FOR UPDATE',
                [$account, $dateFrom, $dateTo],
            )[0] ?? null;
            if ($row === null) {
                throw new ConciliacionCerrada('La conciliación no está cerrada.');
            }
            $closure = CierreConciliacionRecord::fromRow($row);
            $closureId = (string) $row['id'];

            (new ComprobanteStore($this->entity))->clearReconciliationClosure((int) $closureId);
            Query::execute($this->entity, 'DELETE FROM conciliacion_cierres WHERE id = ?', [$closureId]);

            if ($context !== null) {
                (new AuditLog($this->entity))->record(new AuditEntry(
                    $context,
                    AuditAction::Reopen,
                    $functionName,
                    $closureId,
                    new AuditDetail([
                        'Cuenta' => $account,
                        'Periodo' => self::displayDate($dateFrom).' - '.self::displayDate($dateTo),
                        'Cerrada por' => $closure->closedBy,
                        'Cerrada el' => $closure->closedAt,
                        'Motivo' => $reason,
                    ]),
                ));
            }
            Query::execute(
                $this->entity,
                "INSERT INTO cont_auditoria (cont_funciones_id, nombre, accion, cedula, usuario, ip, consecutivo) VALUES (?, ?, 'Reabrir', ?, ?, ?, ?)",
                [self::LEGACY_FUNCTION, mb_substr($reason, 0, 255), $userDocument, $userName, $ipAddress, $closureId],
            );

            $this->entity->commit();
        } catch (Throwable $e) {
            $this->entity->rollback();

            throw $e;
        }
    }

    /**
     * The vouchers reconciled in the period (`conciliacion`), as the
     * calculator checks them: reconciled through a day of the period.
     *
     * @return list<ComprobanteKey>
     */
    private function reconciledVouchers(string $account, string $dateFrom, string $dateTo): array
    {
        $rows = Query::select(
            $this->entity,
            'SELECT DISTINCT id_comp FROM conciliacion WHERE cuenta = ? AND periodo2 BETWEEN ? AND ?',
            [$account, $dateFrom, $dateTo],
        );
        $keys = [];
        foreach ($rows as $row) {
            try {
                $keys[] = ComprobanteKey::fromLineVoucherId((string) $row['id_comp']);
            } catch (InvalidArgumentException) {
                /* A malformed legacy row names no voucher to mark. */
            }
        }

        return $keys;
    }

    /** d/m/Y of a Y-m-d date. */
    private static function displayDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
