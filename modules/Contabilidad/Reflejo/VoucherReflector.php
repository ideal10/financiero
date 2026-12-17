<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo;

use Modules\Contabilidad\ClosedPeriod;
use Modules\Contabilidad\Comprobante\InvalidVoucherWrite;
use Modules\Contabilidad\Comprobante\VoucherDraft;
use Modules\Contabilidad\Comprobante\VoucherStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Closure;
use mysqli;
use Throwable;

/**
 * Writes a document's voucher again (the "reflejar" of the accounting
 * tools) through VoucherStore, for the session's user: rewritten from the
 * document, and annulled when the document is annulled. The store checks
 * the closed period, the balance and closed bank reconciliations. It runs
 * in one transaction with whatever else the reflect page writes, so a
 * refusal leaves everything as it was.
 */
final class VoucherReflector
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  (Closure(mysqli): void)|null  $alongside  what else the page writes, inside the same transaction
     *
     * @throws InvalidVoucherWrite
     */
    public function reflect(VoucherDraft $draft, string $userDocument, bool $isActive, ?Closure $alongside = null): void
    {
        $guard = WriteGuard::forUser(new ClosedPeriod($this->connection), $userDocument);
        $this->connection->begin_transaction();
        try {
            if ($alongside !== null) {
                $alongside($this->connection);
            }
            $draft->reflect(new VoucherStore($this->connection), $guard, $isActive);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
