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
 *
 * Además de lo que pedía la pantalla legacy, los porcentajes suman 100, se
 * define si es de terceros y cada línea lleva los conceptos y la fuente que
 * necesitan los procesos; RetencionPagoValidator revisa que los códigos existan.
 */
final readonly class RetencionPago
{
    public const string MISSING_DATA = 'Los campos con (*) son obligatorios.';

    public const string NO_LINES = 'Debe agregar al menos un detalle.';

    public const string NOT_100 = 'Los porcentajes del detalle suman %s y deben sumar 100.';

    public const string NO_THIRD_PARTIES = 'Defina si la retención es de terceros.';

    public const string BAD_VALUE = 'El valor de la retención debe ser un número entre 0 y 100.';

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
     * @param  bool  $usesSgr  si la entidad es de regalías (RetencionPagoCatalog::isEntidadRegalias())
     *
     * @throws InvalidRetencionPago con lo que falta o está mal
     */
    public static function fromInput(array $input, bool $usesSgr = true): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $name = self::storedName($text('nombre'));
        if ($name === '') {
            throw new InvalidRetencionPago(self::MISSING_DATA);
        }
        if (! is_numeric($text('retencion')) || (float) $text('retencion') < 0 || (float) $text('retencion') > 100) {
            throw new InvalidRetencionPago(self::BAD_VALUE);
        }
        if (! in_array($text('terceros'), ['0', '1'], true)) {
            throw new InvalidRetencionPago(self::NO_THIRD_PARTIES);
        }
        $forThirdParties = $text('terceros') === '1';

        $posted = json_decode(is_string($input['detalles'] ?? null) ? $input['detalles'] : '[]', true);
        $lines = [];
        foreach (is_array($posted) ? array_values($posted) : [] as $index => $line) {
            try {
                $lines[] = RetencionPagoLinea::fromInput(is_array($line) ? $line : [], $forThirdParties, $usesSgr);
            } catch (InvalidRetencionPago $e) {
                throw new InvalidRetencionPago('Detalle '.($index + 1).': '.$e->getMessage(), previous: $e);
            }
        }
        if ($lines === []) {
            throw new InvalidRetencionPago(self::NO_LINES);
        }

        $total = round(array_sum(array_map(static fn (RetencionPagoLinea $line): float => $line->percentage, $lines)), 6);
        if ($total !== 100.0) {
            throw new InvalidRetencionPago(sprintf(self::NOT_100, $total));
        }

        return new self(
            $name,
            (float) $text('retencion'),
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
