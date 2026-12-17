<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

/**
 * The period's debits and credits of one third party in one account, as the
 * legacy screen listed them under the account.
 */
final readonly class TrialBalanceByThirdPartyEntry
{
    public function __construct(
        public string $thirdParty,
        public string $thirdPartyName,
        public float $debits,
        public float $credits,
    ) {
    }
}
