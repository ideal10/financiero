<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * Where a bank account's reconciliation of the period stands on the Informe
 * Conciliación report, as the legacy screen worked it out (see
 * BankReconciliationLine::compute()).
 */
enum ConciliacionBancariaStatus: string
{
    case Reconciled = 'reconciled';

    case InProgress = 'in_progress';

    case NotReconciled = 'not_reconciled';

    /**
     * The text the legacy screen gave each status, which its PDF and Excel
     * printed.
     */
    public function label(): string
    {
        return match ($this) {
            self::Reconciled => 'Conciliado',
            self::InProgress => 'En Proceso',
            self::NotReconciled => 'Sin Conciliar',
        };
    }
}
