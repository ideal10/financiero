<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

/**
 * One account of the F01, classified. The amounts are the text the classification
 * saves (see amount()), which is what the legacy page rounded and summed.
 */
final readonly class FilaClasificacion
{
    /** The digits of the accounts that are classified and go to the TXT. */
    public const int DIGITS = 6;

    public function __construct(
        public string $code,
        public string $name,
        public string $opening,
        public string $debits,
        public string $credits,
        public string $closing,
    ) {
    }

    /** An amount as the legacy page saved it: rounded to cents. */
    public static function amount(float $value): string
    {
        return (string) round($value, 2);
    }

    public function isDetail(): bool
    {
        return strlen($this->code) === self::DIGITS;
    }

    /**
     * Non current when the account is of class 3 to 9 or of group 16, 17, 18
     * or 27, as the legacy page decided it (its two checkboxes were never read).
     */
    public function isNonCurrent(): bool
    {
        return in_array(substr($this->code, 0, 2), ['16', '17', '18', '27'], true)
            || in_array(substr($this->code, 0, 1), ['3', '4', '5', '6', '7', '8', '9'], true);
    }
}
