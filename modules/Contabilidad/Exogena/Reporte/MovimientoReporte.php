<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

/**
 * What a third party moved in an account with one voucher number.
 */
final readonly class MovimientoReporte
{
    public function __construct(public string $account, public string $thirdParty, public float $debit, public float $credit, public string $voucher)
    {
    }
}
