<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;

/**
 * Saves a bank account's reconciliation as the legacy screen did
 * (ConciliacionModel::insertCab() and insertDet()), for the whole months of
 * the screen's dates (see ReconciliationCriteria::savedPeriod()):
 *
 * - replaces the period's header (`conciliacion_cab`) with the statement
 *   balance, the calculated balance and the difference the screen sent, and
 *   logs it in `auditoria` (when the session has a menu module, under the
 *   menu option's name) and in `cont_auditoria` (function 7);
 * - for each voucher the screen lets change, removes its reconciliation
 *   ending in the period (`conciliacion`) and, when it is checked, writes it
 *   again with the debit and credit the screen sent, through the period's
 *   end or the end it already had.
 *
 * As on the legacy screen there is no transaction.
 */
final class ReconciliationRecorder
{
    /** The `cont_funciones` row of the bank reconciliation. */
    private const int LEGACY_FUNCTION = 7;

    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * @param  list<ReconciliationEntry>  $entries  the screen's rows
     * @param  string  $today  Y-m-d
     * @param  AuditContext|null  $context  null when the session has no menu module, which the legacy log skipped
     * @param  string  $functionName  the menu option's name, as the audit report lists it
     * @return int the id of the header written
     */
    public function record(
        ReconciliationCriteria $criteria,
        float $statementBalance,
        float $calculatedBalance,
        float $difference,
        array $entries,
        string $today,
        ?AuditContext $context,
        string $functionName,
        string $userDocument,
        string $userName,
        string $ipAddress,
    ): int {
        [$from, $to] = $criteria->savedPeriod();
        $year = substr($today, 0, 4);

        Query::execute(
            $this->entity,
            'DELETE FROM conciliacion_cab WHERE cuenta = ? AND periodo1 = ? AND periodo2 = ?',
            [$criteria->account, $from, $to],
        );
        Query::execute(
            $this->entity,
            'INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$criteria->account, $statementBalance, $calculatedBalance, $difference, $today, $year, $from, $to],
        );
        $headerId = (int) $this->entity->insert_id;

        if ($context !== null) {
            (new AuditLog($this->entity))->record(new AuditEntry($context, AuditAction::Create, $functionName, (string) $headerId));
        }
        Query::execute(
            $this->entity,
            "INSERT INTO cont_auditoria (cont_funciones_id, nombre, accion, cedula, usuario, ip, consecutivo) VALUES (?, '', 'Crear', ?, ?, ?, ?)",
            [self::LEGACY_FUNCTION, $userDocument, $userName, $ipAddress, (string) $headerId],
        );

        foreach ($entries as $entry) {
            if (! $entry->canToggle) {
                continue;
            }
            Query::execute(
                $this->entity,
                'DELETE FROM conciliacion WHERE id_comp = ? AND cuenta = ? AND periodo2 BETWEEN ? AND ?',
                [$entry->voucherKey, $criteria->account, $from, $to],
            );
            if ($entry->isChecked) {
                Query::execute(
                    $this->entity,
                    'INSERT INTO conciliacion (id_comp, cuenta, id_det, valordeb, valorcred, fecha, vigencia, periodo1, periodo2) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$entry->voucherKey, $entry->account, $entry->lineId, $entry->debit, $entry->credit, $today, $year, $from, $entry->reconciledThrough !== '' ? $entry->reconciledThrough : $to],
                );
            }
        }

        return $headerId;
    }
}
