<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Saves the manual identification of an unclassified collection as the
 * "Guardar identificacion manual" button of teso-editasinidentificar.php
 * did: every row of the collection gets estado I and the number of the
 * voucher it was identified with is saved in `tesoidentidicadoscont` (the
 * name is misspelled in the database), updated when the collection has one
 * and added otherwise.
 *
 * Kept from the legacy screen, on purpose: the voucher number is handed to
 * the integer column `comprobante` as typed, so the database (not strict, as
 * in production) keeps its leading number and stores 0 for a blank or
 * non-numeric one, which the screens read as no voucher and leaves the
 * collection identified and read only; the collection's status and the
 * user's period lock are not checked (so an annulled one can be identified),
 * and no voucher is written. A propósito, ahora queda en la auditoría.
 */
final class IdentificacionManual
{
    /** Como sale en el reporte de auditoría. */
    public const string AUDIT_FUNCTION = 'Identificación manual de recaudo por clasificar';

    public const string UPDATED = 'Se ha Actualizado el Comprobante Manual por identificar con Exito';

    public const string SAVED = 'Se ha Almacenado el Comprobante Manual por identificar con Exito';

    public const string LOCKED = 'El recaudo ya está identificado con un comprobante.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  AuditContext|null  $audit  quién la guarda; null no deja auditoría
     * @return string the message to show
     *
     * @throws InvalidRecaudo when the collection does not exist or the screen did not offer the identification (identified with no voucher number, 0 or none, saved)
     */
    public function identify(string $number, string $voucher, ?AuditContext $audit = null): string
    {
        $status = Query::select($this->connection, "SELECT estado FROM tesosinidentificar WHERE id_recaudo = ? AND tipo_mov = '201' LIMIT 1", [$number])[0]['estado'] ?? null;
        if ($status === null) {
            throw new InvalidRecaudo("El recaudo {$number} no existe.");
        }

        $saved = Query::select($this->connection, 'SELECT id_identificado, comprobante FROM tesoidentidicadoscont WHERE id_identificado = ?', [$number])[0] ?? null;
        $state = RecaudoDetail::manualState((string) $status, $saved === null || $saved['comprobante'] === null ? null : (string) $saved['comprobante']);
        if ($state['mode'] === RecaudoDetail::MANUAL_LOCKED) {
            throw new InvalidRecaudo(self::LOCKED);
        }

        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, "UPDATE tesosinidentificar SET estado = 'I' WHERE id_recaudo = ?", [$number]);
            if ($saved !== null) {
                Query::execute($this->connection, 'UPDATE tesoidentidicadoscont SET comprobante = ? WHERE id_identificado = ?', [$voucher, $number]);
                $message = self::UPDATED;
            } else {
                Query::execute($this->connection, 'INSERT INTO tesoidentidicadoscont (id_identificado, comprobante) VALUES (?, ?)', [$number, $voucher]);
                $message = self::SAVED;
            }
            if ($audit !== null) {
                $stored = (string) Query::select($this->connection, 'SELECT comprobante FROM tesoidentidicadoscont WHERE id_identificado = ?', [$number])[0]['comprobante'];
                (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $number, AuditDetail::changes(
                    ['Recaudo' => $number],
                    ['Estado' => RecaudoDetail::STATUSES[$status] ?? (string) $status, 'Comprobante manual' => (string) ($saved['comprobante'] ?? '')],
                    ['Estado' => RecaudoDetail::STATUSES[RecaudoDetail::IDENTIFIED], 'Comprobante manual' => $stored],
                )));
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $message;
    }
}
