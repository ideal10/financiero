<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * The charge per receipt (`dominios` COBRO_RECIBOS of a year): an income the
 * Recibo de Caja screen put first on every receipt when its type is 'S'. No
 * tenant has one set today, but the screen still honours it.
 */
final readonly class CobroRecibo
{
    /**
     * @param  string  $incomeCode  the `tesoingresos` code (valor_inicial)
     * @param  string  $value  the amount (valor_final), as the screen carried it
     */
    public function __construct(
        public string $incomeCode = '',
        public string $value = '',
        public bool $applies = false,
    ) {
    }

    public static function none(): self
    {
        return new self();
    }
}
