<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\LegacyText;

/**
 * A withholding as Crear and Editar send it: its name, its value, whether it
 * is for third parties, VAT or payroll, and its lines.
 *
 * Kept from the legacy screen: the name is stored as the legacy controller
 * cleaned it, replaceChar(strClean(strtoupper())): strtoupper() changes only
 * ASCII letters, so an accented lowercase letter loses its accent but stays
 * lowercase ("Retención" is stored "RETENCIoN").
 */
final readonly class RetencionPago
{
    public const string MISSING_DATA = 'Los campos con (*) son obligatorios.';

    public const string NO_LINES = 'Debe agregar al menos un detalle.';

    public const string NO_ACCOUNT = 'El detalle debe tener cuentas presupuestales.';

    public const string ABOVE_100 = 'La suma de porcentajes no debe ser mayor a 100';

    /**
     * @param  list<RetencionPagoLinea>  $lines
     */
    public function __construct(
        public string $name,
        public float $value,
        public bool $forThirdParties,
        public bool $isVat,
        public bool $isPayroll,
        public array $lines,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  nombre, retencion, terceros, iva, nomina (1 or 0) and detalles (JSON list, see RetencionPagoLinea::fromInput())
     *
     * @throws InvalidRetencionPago when the name or the lines are missing, a line without third parties has no account or the shares pass 100
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $name = self::storedName($text('nombre'));
        if ($name === '') {
            throw new InvalidRetencionPago(self::MISSING_DATA);
        }

        $posted = json_decode(is_string($input['detalles'] ?? null) ? $input['detalles'] : '[]', true);
        $lines = array_map(
            fn (mixed $line): RetencionPagoLinea => RetencionPagoLinea::fromInput(is_array($line) ? $line : []),
            is_array($posted) ? array_values($posted) : [],
        );
        if ($lines === []) {
            throw new InvalidRetencionPago(self::NO_LINES);
        }

        $forThirdParties = $text('terceros') === '1';
        if (! $forThirdParties && array_filter($lines, fn (RetencionPagoLinea $line): bool => $line->account === '') !== []) {
            throw new InvalidRetencionPago(self::NO_ACCOUNT);
        }
        if (round(array_sum(array_map(fn (RetencionPagoLinea $line): float => $line->percentage, $lines)), 6) > 100) {
            throw new InvalidRetencionPago(self::ABOVE_100);
        }

        return new self(
            $name,
            is_numeric($text('retencion')) ? (float) $text('retencion') : 0.0,
            $forThirdParties,
            $text('iva') === '1',
            $text('nomina') === '1',
            $lines,
        );
    }

    /**
     * The name as the legacy controller stored it.
     */
    public static function storedName(string $name): string
    {
        return LegacyText::withoutAccents(LegacyText::clean(strtoupper($name)));
    }
}
