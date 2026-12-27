<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use App\Audit\AuditContext;

/**
 * Saves the bank change of a disbursement, with the rules of the legacy
 * teso-egresobancover.php: one change per disbursement, only in an open
 * period of the user, and only when something changes. The new account needs
 * enough book balance for the payment (SaldoContable). The repository's
 * book says whether it is a disbursement or a payroll disbursement. Every
 * change is also written to the audit log, with the payment before and
 * after, in the same transaction.
 */
final class CambioBancoRecorder
{
    public function __construct(
        private readonly CambioBancoRepository $repository,
        private readonly PeriodoCerrado $closedPeriod,
        private readonly SaldoContable $funds,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  the view's form (see CambioBancoRequest::fromInput())
     * @param  string  $userId  the user's ID document, which the closed period is set for
     * @param  string  $userName  the user's login, which the change log keeps
     * @param  string  $today  Y-m-d, the date the change is logged with
     * @param  AuditContext  $audit  who makes the change, from where and when, for the audit log
     *
     * @throws InvalidCambioBanco
     */
    public function record(array $input, string $userId, string $userName, string $today, AuditContext $audit): void
    {
        $accounts = $this->repository->bankAccounts();
        $request = CambioBancoRequest::fromInput($input, $accounts);

        $current = $this->repository->disbursement($request->disbursement);
        if ($current === null) {
            throw new InvalidCambioBanco('El egreso no existe.');
        }

        $blocker = $current->changeBlocker();
        if ($blocker !== null) {
            throw new InvalidCambioBanco($blocker);
        }

        if (! $this->closedPeriod->isOpenFor($userId, $current->date)) {
            throw new InvalidCambioBanco('El periodo del egreso está cerrado para su usuario: no puede modificar documentos con fecha '.$current->date.'.');
        }

        if (! $request->changes($current)) {
            throw new InvalidCambioBanco('No hay ningún cambio en el comprobante.');
        }

        $entry = CambioBancoAudit::entry($audit, $this->repository->book(), $current, $request, $accounts);
        $this->repository->record($request, $current, $userName, $today, WriteGuard::forUser($this->closedPeriod, $userId), $this->funds, $entry);
    }
}
