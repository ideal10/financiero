<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;
use Throwable;

/**
 * Annuls a commission refund as the Anular button of
 * teso-devolucion-comision-buscar.php did (DevolucionComisionModel::anulaDevolucion()):
 * the refund gets estado N, its voucher (type 49), when it has an active
 * one, is annulled through the voucher store, and the "Anular" audit
 * entries are written, all in one transaction.
 *
 * The legacy screen offered the button for an active refund dated after
 * the user's lock date; the server now checks it is active and that the
 * user may change documents of its date (on or after the lock date, the
 * voucher store's rule).
 */
final class DevolucionComisionAnnulment
{
    public const string NOT_ACTIVE = 'Solo se pueden anular las devoluciones activas.';

    public const string NOT_ALLOWED = 'No se puede anular documento, fecha bloqueada';

    /** @var array<string, bool> by user and date */
    private array $openDates = [];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Whether the button is offered: the refund is active and the user may
     * change documents of its date.
     */
    public function canAnnul(string $status, string $date, string $userDocument): bool
    {
        if ($status !== 'S') {
            return false;
        }
        $key = $userDocument.'|'.$date;
        $this->openDates[$key] ??= (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $date);

        return $this->openDates[$key];
    }

    /**
     * @throws InvalidDevolucionComision when the refund does not exist, is not active or its date is locked for the user
     * @throws InvalidComprobanteWrite when the voucher store refuses to annul the voucher
     */
    public function annul(int $number, WriteGuard $guard, AuditoriaDevolucion $audit): void
    {
        $row = Query::select($this->connection, 'SELECT fecha, estado, cod_obligacion, CAST(valor_devolucion AS CHAR) AS valor_devolucion, detalle FROM teso_devolucion_comision WHERE id = ?', [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidDevolucionComision("La devolución de comisión {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidDevolucionComision(self::NOT_ACTIVE);
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $row['fecha'])) {
            throw new InvalidDevolucionComision(self::NOT_ALLOWED);
        }

        $key = new ComprobanteKey(DevolucionComisionRecorder::VOUCHER_TYPE, $number);
        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, "UPDATE teso_devolucion_comision SET estado = 'N' WHERE id = ?", [(string) $number]);
            if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            }
            (new AuditoriaDevolucionLog($this->connection))->record($audit, AuditAction::Annul, $number, new AuditDetail([
                'Devolución' => (string) $number,
                'Fecha' => (string) $row['fecha'],
                'Obligación' => (string) $row['cod_obligacion'],
                'Valor devolución' => AuditDetail::amount((float) $row['valor_devolucion']),
                'Detalle' => (string) $row['detalle'],
                'Estado' => 'Activo → Anulado',
            ]));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
