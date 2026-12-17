<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\LegacyNumber;

/**
 * One line of an identification (`tesoidentificar_det`), which is a line of
 * the collection being identified (`tesosinidentificar_det`): the income it
 * was classified under and its value, kept as the text the database gave so
 * it is saved as the legacy screen saved it.
 */
final readonly class IdentificationLine
{
    public function __construct(
        public string $incomeCode,
        public string $incomeName,
        public string $value,
    ) {
    }

    /**
     * The value as the legacy screen added it up and multiplied it (PHP 7.4
     * arithmetic on the text).
     */
    public function amount(): int|float
    {
        $amount = LegacyNumber::of($this->value);

        return is_int($amount) || is_float($amount) ? $amount : 0;
    }
}
