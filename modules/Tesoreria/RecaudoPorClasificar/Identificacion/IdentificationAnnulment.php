<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Query;
use mysqli;
use Throwable;

/**
 * Annuls an identification as the Anular button of teso-buscaidentificar.php
 * did: the user must be allowed to change documents of the identification's
 * date, its voucher (type 35, with the identification's number) is annulled
 * through the voucher store, every row of the identification in
 * `tesoidentificar` gets estado N and every row of the collection it
 * identified in `tesosinidentificar` goes back to estado S, whatever it was
 * (so a collection annulled in the meantime is waiting again), its lines
 * staying as they are, all in one transaction. The legacy screen left no
 * audit record and neither does this.
 *
 * Only an active identification (estado S) offers the button.
 */
final class IdentificationAnnulment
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
     * @throws InvalidIdentification when the identification does not exist, is not active or the user may not change its date
     * @throws InvalidComprobanteWrite when the voucher store refuses to annul the voucher
     */
    public function annul(string $number, WriteGuard $guard): void
    {
        $row = Query::select($this->connection, "SELECT idcomp, fecha, estado FROM tesoidentificar WHERE id = ? AND tipo_mov = '201' LIMIT 1", [$number])[0] ?? null;
        if ($row === null) {
            throw new InvalidIdentification("El ingreso identificado {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidIdentification(self::NOT_ACTIVE);
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $row['fecha'])) {
            throw new InvalidIdentification(self::NOT_ALLOWED);
        }

        $key = new ComprobanteKey(IdentificationRecorder::VOUCHER_TYPE, (int) $number);
        $this->connection->begin_transaction();
        try {
            // An identification without an active voucher has nothing to annul there.
            if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesoidentificar SET estado = 'N' WHERE id = ?", [$number]);
            Query::execute($this->connection, "UPDATE tesosinidentificar SET estado = 'S' WHERE id_recaudo = ?", [$row['idcomp']]);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
