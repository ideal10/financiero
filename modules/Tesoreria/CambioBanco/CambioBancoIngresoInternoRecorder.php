<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;

/**
 * Saves the bank change of an internal income receipt, with the rules of
 * the legacy teso-modificarBancoIngresoEditar.php plus the ones it lacked:
 * only an active receipt collected by bank whose voucher posts to its bank
 * account, only in an open period of the user, and only when the account
 * changes. A receipt may be changed more than once. Every change is also
 * written to the audit log, in the same transaction.
 */
final class CambioBancoIngresoInternoRecorder
{
    public function __construct(
        private readonly CambioBancoIngresoInternoRepository $repository,
        private readonly PeriodoCerrado $closedPeriod,
        private readonly CuentaBancariaDirectory $accounts,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  the view's form (see CambioBancoReciboRequest::fromInput())
     * @param  string  $userId  the user's ID document, which the closed period is set for and the change log keeps
     * @param  AuditContext  $audit  who makes the change, from where and when (its moment is the change's too)
     *
     * @throws InvalidCambioBanco
     */
    public function record(array $input, string $userId, AuditContext $audit): void
    {
        $request = CambioBancoReciboRequest::fromInput($input, $this->accounts->active());

        $current = $this->repository->receipt($request->receipt);
        if ($current === null) {
            throw new InvalidCambioBanco('El recibo no existe.');
        }

        $blocker = $current->changeBlocker();
        if ($blocker !== null) {
            throw new InvalidCambioBanco($blocker);
        }

        if (! $this->closedPeriod->isOpenFor($userId, $current->date)) {
            throw new InvalidCambioBanco('El periodo del recibo está cerrado para su usuario: no puede modificar documentos con fecha '.$current->date.'.');
        }

        if ($request->account->account === $current->account) {
            throw new InvalidCambioBanco('El recibo ya está en esa cuenta bancaria.');
        }

        $entry = CambioBancoIngresoInternoAudit::entry($audit, $current, $request);
        $this->repository->record($request, $current, $userId, $audit->recordedAt, WriteGuard::forUser($this->closedPeriod, $userId), $entry);
    }
}
