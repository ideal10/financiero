<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * Lo que envía Crear: la liquidación que se reversa, la fecha y el concepto de
 * la reversión, que quedan igual en la liquidación y en el comprobante.
 */
final readonly class NuevaReversion
{
    public const string MISSING_DATE = 'La fecha de reversión es requerida.';

    public const string MISSING_LIQUIDATION = 'El documento de liquidación es requerido.';

    public const string MISSING_CONCEPT = 'El concepto de reversión es requerido.';

    /** Los caracteres de `comprobante_cab.concepto`. */
    public const int MAX_CONCEPT = 500;

    public const string LONG_CONCEPT = 'El concepto de reversión no puede pasar de 500 caracteres.';

    public function __construct(
        public int $liquidation,
        public string $date,
        public string $concept,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  liquidacion, fecha, concepto
     *
     * @throws InvalidReversion
     */
    public static function fromInput(array $input): self
    {
        $draft = self::draft($input);
        $concept = self::text($input, 'concepto');
        if ($concept === '') {
            throw new InvalidReversion(self::MISSING_CONCEPT);
        }
        if (mb_strlen($concept) > self::MAX_CONCEPT) {
            throw new InvalidReversion(self::LONG_CONCEPT);
        }

        return new self($draft->liquidation, $draft->date, $concept);
    }

    /**
     * Lo que ya permite ver el asiento, sin concepto.
     *
     * @param  array<array-key, mixed>  $input  liquidacion, fecha
     *
     * @throws InvalidReversion
     */
    public static function draft(array $input): self
    {
        $date = self::text($input, 'fecha');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidReversion(self::MISSING_DATE);
        }
        $liquidation = self::text($input, 'liquidacion');
        if (! ctype_digit($liquidation) || (int) $liquidation < 1) {
            throw new InvalidReversion(self::MISSING_LIQUIDATION);
        }

        return new self((int) $liquidation, $date, '');
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
