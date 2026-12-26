<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

/**
 * An identification to save, as the Identificar recaudo por clasificar
 * screen (teso-identificar.php, movement 201) posts it: recaudo (the number
 * of the collection picked), fecha (Y-m-d) and concepto.
 *
 * Those are the only things the legacy screen took from the form. The
 * lines, the taxpayer, the cost center and the bank always came from the
 * collection, read again on every request, so they are not part of the
 * input (see IdentificationRecorder).
 */
final readonly class Identificacion
{
    public const string MISSING_DATA = 'Falta informacion para Crear la Cuenta';

    public function __construct(
        public int $collectionNumber,
        public string $date,
        public string $concept,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidIdentificacion when the collection, the date or the concept are missing, as the screen checked
     */
    public static function fromInput(array $input): self
    {
        $identification = self::draft($input);
        if (trim($identification->concept) === '') {
            throw new InvalidIdentificacion(self::MISSING_DATA);
        }

        return $identification;
    }

    /**
     * Lo que se lleva escrito, para ver el asiento: el concepto puede faltar.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidIdentificacion si falta el recaudo o la fecha
     */
    public static function draft(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $number = trim($text('recaudo'));
        $date = trim($text('fecha'));
        $concept = $text('concepto');
        if (preg_match('/^\d+$/', $number) !== 1 || (int) $number < 1 || ! self::isDate($date)) {
            throw new InvalidIdentificacion(self::MISSING_DATA);
        }

        return new self((int) $number, $date, $concept);
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
