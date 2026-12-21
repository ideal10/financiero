<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * What Crear posts: the liquidation to reverse, the reversal's date and its
 * concept. The concept is stored as typed in the liquidation; the voucher
 * takes it cleaned as the legacy model did (replaceChar(strClean())), which
 * the controller computes because those are legacy global functions.
 */
final readonly class NuevaReversion
{
    public const string MISSING_DATE = 'La fecha de reversión es requerida.';

    public const string MISSING_LIQUIDATION = 'El documento de liquidación es requerido.';

    public const string MISSING_CONCEPT = 'El concepto de reversión es requerido.';

    public function __construct(
        public int $liquidation,
        public string $date,
        public string $concept,
        public string $voucherConcept,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  liquidacion, fecha, concepto
     *
     * @throws InvalidReversion
     */
    public static function fromInput(array $input, string $voucherConcept): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $date = $text('fecha');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidReversion(self::MISSING_DATE);
        }
        $liquidation = $text('liquidacion');
        if (preg_match('/^\d+$/', $liquidation) !== 1 || (int) $liquidation < 1) {
            throw new InvalidReversion(self::MISSING_LIQUIDATION);
        }
        $concept = $text('concepto');
        if ($concept === '') {
            throw new InvalidReversion(self::MISSING_CONCEPT);
        }

        return new self((int) $liquidation, $date, $concept, trim($voucherConcept));
    }
}
