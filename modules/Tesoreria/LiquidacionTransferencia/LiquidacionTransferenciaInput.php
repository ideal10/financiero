<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use App\LegacyText;
use DateTimeImmutable;

/**
 * What Crear and Ver post of a transfer settlement, shared by
 * NuevaLiquidacionTransferencia and CambioLiquidacionTransferencia: the
 * date, the contributor, whether it is accounted, the payment medium and the
 * income lines.
 *
 * The concept is cleaned as the legacy page did (replaceChar() then
 * strClean()) and uppercased with strtoupper(), which leaves accented
 * letters as they are; the "does not require accounting" prefix is not part
 * of it (see LiquidacionTransferencia::concept()).
 */
final class LiquidacionTransferenciaInput
{
    public const string MISSING_DATE = 'La fecha es obligatoria.';

    public const string MISSING_THIRD_PARTY = 'El tercero es obligatorio.';

    public const string INVALID_ACCOUNTING = 'La causación contable no es válida.';

    public const string INVALID_PAYMENT = 'El medio de pago no es válido.';

    public const string MISSING_CONCEPT = 'El concepto es obligatorio.';

    public const string NO_LINES = 'Debe agregar al menos un ingreso al detalle.';

    private function __construct()
    {
    }

    /**
     * @throws InvalidLiquidacionTransferencia
     */
    public static function date(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidLiquidacionTransferencia(self::MISSING_DATE);
        }

        return $date;
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    public static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }

    /**
     * Whether it is accounted: causacion 1 (Sí) or 2 (No).
     *
     * @throws InvalidLiquidacionTransferencia
     */
    public static function accounted(string $accounting): bool
    {
        return match ($accounting) {
            '1' => true,
            '2' => false,
            default => throw new InvalidLiquidacionTransferencia(self::INVALID_ACCOUNTING),
        };
    }

    /**
     * Whether it is with financing: mediopago CSF, or SSF.
     *
     * @throws InvalidLiquidacionTransferencia
     */
    public static function withFunds(string $payment): bool
    {
        return match ($payment) {
            'CSF' => true,
            'SSF' => false,
            default => throw new InvalidLiquidacionTransferencia(self::INVALID_PAYMENT),
        };
    }

    /**
     * The concept as it is stored (without the prefix): cleaned and uppercased.
     *
     * @throws InvalidLiquidacionTransferencia when nothing is left of it
     */
    public static function concept(string $concept): string
    {
        $clean = strtoupper(LegacyText::clean(LegacyText::withoutAccents($concept)));
        if ($clean === '') {
            throw new InvalidLiquidacionTransferencia(self::MISSING_CONCEPT);
        }

        return $clean;
    }

    /**
     * The lines of detalle, a JSON list or an array.
     *
     * @param  array<array-key, mixed>  $input
     * @return list<LiquidacionTransferenciaLineInput>
     *
     * @throws InvalidLiquidacionTransferencia
     */
    public static function lines(array $input): array
    {
        $detail = $input['detalle'] ?? [];
        if (is_string($detail)) {
            $detail = json_decode($detail, true);
        }
        if (! is_array($detail) || $detail === []) {
            throw new InvalidLiquidacionTransferencia(self::NO_LINES);
        }

        $lines = [];
        foreach (array_values($detail) as $index => $line) {
            $lines[] = LiquidacionTransferenciaLineInput::fromInput(is_array($line) ? $line : [], $index + 1);
        }

        return $lines;
    }
}
