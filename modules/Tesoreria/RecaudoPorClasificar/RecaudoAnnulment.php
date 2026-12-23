<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use mysqli;
use Throwable;

/**
 * Anula un recaudo por clasificar como el botón Anular de
 * teso-buscasinidentificar.php: anula su comprobante (tipo 27), si está activo,
 * y deja en estado N todas las filas del recaudo en `tesosinidentificar` (la
 * creación y cualquier reversión); sus líneas quedan como estaban.
 *
 * Cambia a propósito: bloquea la fila, no deja anular uno que ya se identificó
 * (aunque su estado siga activo) y queda en la auditoría.
 */
final class RecaudoAnnulment
{
    public const string NOT_ALLOWED = 'No tiene permisos para anular este documento.';

    public const string NOT_ACTIVE = 'Solo se pueden anular los recaudos pendientes de identificar.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @throws InvalidRecaudo si no existe, no está activo, ya se identificó o su fecha está cerrada para el usuario
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            $stored = (new RecaudoCatalog($this->connection))->lockPending($number, self::NOT_ACTIVE);
            self::assertOpen($guard, $stored['date']);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(RecaudoRecorder::VOUCHER_TYPE, $number);
            // Un recaudo sin comprobante activo se anula igual.
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesosinidentificar SET estado = 'N' WHERE id_recaudo = ?", [$number]);
            $this->audit($number, $hasVoucher, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    private function audit(int $number, bool $hasVoucher, AuditContext $audit): void
    {
        $row = Query::select($this->connection, "SELECT fecha, concepto, tercero, ncuentaban, valortotal FROM tesosinidentificar WHERE id_recaudo = ? AND tipo_mov = '201'", [$number])[0];
        (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Annul, RecaudoRecorder::AUDIT_FUNCTION, (string) $number, new AuditDetail([
            'Recaudo' => (string) $number,
            'Fecha' => (string) $row['fecha'],
            'Cuenta bancaria' => (string) $row['ncuentaban'],
            'Concepto' => (string) $row['concepto'],
            'Contribuyente' => trim($row['tercero'].' - '.(new LegacyNames($this->connection))->thirdParty((string) $row['tercero']), ' -'),
            'Valor' => AuditDetail::amount((float) $row['valortotal']),
            'Estado' => 'Pendiente de identificar → Anulado',
            'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
        ])));
    }

    /**
     * @throws InvalidRecaudo
     */
    private static function assertOpen(WriteGuard $guard, string $date): void
    {
        try {
            $guard->assertOpen([$date]);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidRecaudo(self::NOT_ALLOWED);
        }
    }
}
