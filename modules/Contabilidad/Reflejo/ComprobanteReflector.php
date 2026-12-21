<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteDraft;
use Modules\Contabilidad\Comprobante\ComprobanteGuardado;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Closure;
use mysqli;
use Throwable;

/**
 * Writes a document's voucher again (the "reflejar" of the accounting
 * tools) through ComprobanteStore, for the session's user: rewritten from the
 * document, and annulled when the document is annulled. The store checks
 * the closed period, the balance and closed bank reconciliations. It runs
 * in one transaction with whatever else the reflect page writes, so a
 * refusal leaves everything as it was.
 */
final class ComprobanteReflector
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  (Closure(mysqli): void)|null  $alongside  what else the page writes, inside the same transaction, before the voucher
     * @param  (Closure(mysqli, ComprobanteGuardado): void)|null  $afterWrite  what the page writes once the voucher has its new header, in the same transaction
     *
     * @throws InvalidComprobanteWrite
     */
    public function reflect(ComprobanteDraft $draft, string $userDocument, bool $isActive, ?Closure $alongside = null, ?Closure $afterWrite = null): void
    {
        $guard = WriteGuard::forUser(new PeriodoCerrado($this->connection), $userDocument);
        $this->connection->begin_transaction();
        try {
            if ($alongside !== null) {
                $alongside($this->connection);
            }
            $stored = $draft->reflect(new ComprobanteStore($this->connection), $guard, $isActive);
            if ($afterWrite !== null) {
                $afterWrite($this->connection, $stored);
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
