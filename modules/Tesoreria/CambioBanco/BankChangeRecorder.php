<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;

/**
 * Saves the bank change of a disbursement, with the rules of the legacy
 * teso-egresobancover.php: one change per disbursement, only in an open
 * period of the user, and only when something changes. The repository's
 * book says whether it is a disbursement or a payroll disbursement. Every
 * change is also written to the audit log, with the payment before and
 * after, in the same transaction.
 */
final class BankChangeRecorder
{
    public function __construct(
        private readonly BankChangeRepository $repository,
        private readonly PeriodoCerrado $closedPeriod,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  the view's form (see BankChangeRequest::fromInput())
     * @param  string  $userId  the user's ID document, which the closed period is set for
     * @param  string  $userName  the user's login, which the change log keeps
     * @param  string  $today  Y-m-d, the date the change is logged with
     * @param  AuditContext  $audit  who makes the change, from where and when, for the audit log
     *
     * @throws InvalidBankChange
     */
    public function record(array $input, string $userId, string $userName, string $today, AuditContext $audit): void
    {
        $accounts = $this->repository->bankAccounts();
        $request = BankChangeRequest::fromInput($input, $accounts);

        $current = $this->repository->disbursement($request->disbursement);
        if ($current === null) {
            throw new InvalidBankChange('El egreso no existe.');
        }

        $blocker = $current->changeBlocker();
        if ($blocker !== null) {
            throw new InvalidBankChange($blocker);
        }

        if (! $this->closedPeriod->isOpenFor($userId, $current->date)) {
            throw new InvalidBankChange('El periodo del egreso está cerrado para su usuario: no puede modificar documentos con fecha '.$current->date.'.');
        }

        if (! $request->changes($current)) {
            throw new InvalidBankChange('No hay ningún cambio en el comprobante.');
        }

        $entry = BankChangeAudit::entry($audit, $this->repository->book(), $current, $request, $accounts);
        $this->repository->record($request, $current, $userName, $today, WriteGuard::forUser($this->closedPeriod, $userId), $entry);
    }
}
