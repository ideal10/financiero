<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

/**
 * The three transfers the screen makes, with the accounts of `dominios`
 * (set in Parámetros de Cierre): urban property tax
 * (CUENTA_EMISORA_PREDIAL to CUENTA_RECEPTORA_PREDIAL), rural property tax
 * (CUENTA_EMISORA_PREDIAL_RURAL to CUENTA_RECEPTORA_PREDIAL_RURAL) and fire
 * levy (CUENTA_EMISORA_BOMBERIL to CUENTA_RECEPTORA_BOMBERIL).
 */
final readonly class PropertyTaxTransferSettings
{
    public function __construct(
        public PropertyTaxTransferAccounts $urbanPropertyTax,
        public PropertyTaxTransferAccounts $ruralPropertyTax,
        public PropertyTaxTransferAccounts $fireLevy,
    ) {
    }
}
