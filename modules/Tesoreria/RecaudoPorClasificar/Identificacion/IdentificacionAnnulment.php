<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Annuls an identification as the Anular button of teso-buscaidentificar.php
 * did: the user must be allowed to change documents of the identification's
 * date, its voucher (type 35, with the identification's number) is annulled
 * through the voucher store, every row of the identification in
 * `tesoidentificar` gets estado N and the collection it identified goes back
 * to estado S in `tesosinidentificar`, its lines staying as they are, all in
 * one transaction.
 *
 * Se corrigió a propósito: el recaudo solo vuelve a quedar por clasificar si
 * estaba identificado y no le queda otro ingreso identificado activo (hay
 * recaudos viejos identificados dos veces), y la anulación queda en la
 * auditoría.
 *
 * Only an active identification (estado S) offers the button.
 */
final class IdentificacionAnnulment
{
    public const string NOT_ALLOWED = 'No tiene permisos para anular este documento.';

    public const string NOT_ACTIVE = 'Solo se pueden anular los ingresos identificados activos.';

    /** @var array<string, bool> by user and date */
    private array $openDates = [];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Whether the button is offered: the identification is active and the
     * user may change documents of its date.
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
     * @param  AuditContext|null  $audit  quién anula; null no deja auditoría (una sesión sin módulo)
     *
     * @throws InvalidIdentificacion when the identification does not exist, is not active or the user may not change its date
     * @throws InvalidComprobanteWrite when the voucher store refuses to annul the voucher
     */
    public function annul(string $number, WriteGuard $guard, ?AuditContext $audit = null): void
    {
        $row = Query::select($this->connection, "SELECT idcomp, fecha, estado, concepto, CAST(valortotal AS CHAR) AS valortotal FROM tesoidentificar WHERE id = ? AND tipo_mov = '201' LIMIT 1", [$number])[0] ?? null;
        if ($row === null) {
            throw new InvalidIdentificacion("El ingreso identificado {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidIdentificacion(self::NOT_ACTIVE);
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $row['fecha'])) {
            throw new InvalidIdentificacion(self::NOT_ALLOWED);
        }

        $key = new ComprobanteKey(IdentificacionRecorder::VOUCHER_TYPE, (int) $number);
        $this->connection->begin_transaction();
        try {
            // An identification without an active voucher has nothing to annul there.
            if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesoidentificar SET estado = 'N' WHERE id = ?", [$number]);
            $other = Query::select($this->connection, "SELECT id FROM tesoidentificar WHERE idcomp = ? AND id <> ? AND tipo_mov = '201' AND estado IN ('S', 'P') LIMIT 1", [$row['idcomp'], $number])[0]['id'] ?? null;
            if ($other === null) {
                Query::execute($this->connection, "UPDATE tesosinidentificar SET estado = 'S' WHERE id_recaudo = ? AND estado = 'I'", [$row['idcomp']]);
            }
            if ($audit !== null) {
                (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Annul, IdentificacionRecorder::AUDIT_FUNCTION, $number, new AuditDetail([
                    'Ingreso' => $number,
                    'Recaudo por clasificar' => (string) $row['idcomp'],
                    'Fecha' => (string) $row['fecha'],
                    'Concepto' => (string) $row['concepto'],
                    'Valor' => AuditDetail::amount((float) $row['valortotal']),
                    'Estado' => 'Activo → Anulado',
                    'Estado del recaudo' => $other === null ? 'Identificado → Por clasificar' : "Sigue identificado con el ingreso {$other}",
                ])));
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
