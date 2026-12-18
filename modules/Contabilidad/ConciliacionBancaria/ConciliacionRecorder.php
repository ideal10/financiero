<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use Illuminate\Database\Connection;

/**
 * Saves a bank account's reconciliation as the legacy screen did
 * (ConciliacionModel::insertCab() and insertDet()), for the whole months of
 * the screen's dates (see ConciliacionCriteria::savedPeriod()):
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
 * As on the legacy screen there is no transaction. The audit log (`auditoria`)
 * is written through the AuditLog it is given, which keeps its own mysqli
 * connection.
 */
final class ConciliacionRecorder
{
    /** The `cont_funciones` row of the bank reconciliation. */
    private const int LEGACY_FUNCTION = 7;

    public function __construct(private readonly Connection $db, private readonly AuditLog $auditLog)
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
        ConciliacionCriteria $criteria,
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

        $this->db->table('conciliacion_cab')
            ->where('cuenta', $criteria->account)
            ->where('periodo1', $from)
            ->where('periodo2', $to)
            ->delete();
        $headerId = (int) $this->db->table('conciliacion_cab')->insertGetId([
            'cuenta' => $criteria->account,
            'extractobanc' => $statementBalance,
            'extractocalc' => $calculatedBalance,
            'diferencia' => $difference,
            'fecha' => $today,
            'vigencia' => $year,
            'periodo1' => $from,
            'periodo2' => $to,
        ]);

        if ($context !== null) {
            $this->auditLog->record(new AuditEntry($context, AuditAction::Create, $functionName, (string) $headerId));
        }
        $this->db->table('cont_auditoria')->insert([
            'cont_funciones_id' => self::LEGACY_FUNCTION,
            'nombre' => '',
            'accion' => 'Crear',
            'cedula' => $userDocument,
            'usuario' => $userName,
            'ip' => $ipAddress,
            'consecutivo' => (string) $headerId,
        ]);

        foreach ($entries as $entry) {
            if (! $entry->canToggle) {
                continue;
            }
            $this->db->table('conciliacion')
                ->where('id_comp', $entry->voucherKey)
                ->where('cuenta', $criteria->account)
                ->whereBetween('periodo2', [$from, $to])
                ->delete();
            if ($entry->isChecked) {
                $this->db->table('conciliacion')->insert([
                    'id_comp' => $entry->voucherKey,
                    'cuenta' => $entry->account,
                    'id_det' => $entry->lineId,
                    'valordeb' => $entry->debit,
                    'valorcred' => $entry->credit,
                    'fecha' => $today,
                    'vigencia' => $year,
                    'periodo1' => $from,
                    'periodo2' => $entry->reconciledThrough !== '' ? $entry->reconciledThrough : $to,
                ]);
            }
        }

        return $headerId;
    }
}
