<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * Lo que dicen los catálogos sobre los códigos de las retenciones que se
 * revisan. Lo arma RetencionParametrizacionCheck.
 */
final readonly class RetencionFacts
{
    /**
     * @param  array<string, true>  $concepts  "TIPO|código" de los conceptos con alguna cuenta contable activa
     * @param  array<string, true>  $enabledAccounts  cuentas de ingresos seleccionadas
     * @param  array<string, true>  $classifiedAccounts  cuentas con clasificador (CUIN, bienes o servicios)
     * @param  array<string, true>  $sources  fuentes que existen
     */
    public function __construct(
        public array $concepts = [],
        public array $enabledAccounts = [],
        public array $classifiedAccounts = [],
        public array $sources = [],
    ) {
    }

    /**
     * Un código como lo compara la base: sin distinguir mayúsculas.
     */
    public static function key(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * Si la cuenta está en el catálogo; una auxiliar ("código-auxiliar") vale por la suya.
     *
     * @param  array<string, true>  $catalog
     */
    public static function hasAccount(array $catalog, string $account): bool
    {
        return isset($catalog[self::key($account)]) || isset($catalog[self::key(explode('-', $account, 2)[0])]);
    }
}
