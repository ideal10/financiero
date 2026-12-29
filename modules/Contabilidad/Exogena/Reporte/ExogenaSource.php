<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

/**
 * What the report reads, so its calculation is tested without a database.
 */
interface ExogenaSource
{
    /**
     * @return list<ColumnaReporte>
     */
    public function columns(string $format): array;

    /**
     * @return list<CuentaReporte>
     */
    public function accounts(string $format): array;

    /**
     * The movements of the year of the accounts whose code starts with $account.
     *
     * @return list<MovimientoReporte>
     */
    public function movements(string $account, int $year): array;

    /**
     * What the third party had in the account when the year began.
     */
    public function openingBalance(string $account, string $thirdParty, int $year): float;

    /**
     * @return array<array-key, TerceroReporte> by document
     */
    public function thirdParties(): array;
}
