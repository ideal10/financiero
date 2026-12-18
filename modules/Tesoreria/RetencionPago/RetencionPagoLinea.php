<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * One line of a withholding as Crear and Editar send it: the accounting
 * concepts of causation, income and SGR (`conceptoscontables` codes of
 * module 4, types RE, RI and SR), the share of the withholding it takes,
 * its destination (N, D, M or '' for Otros) and, unless the withholding is
 * for third parties, the income budget account, its classifier account
 * (CUIN, goods or services), the source and the budget section.
 */
final readonly class RetencionPagoLinea
{
    /** What the legacy screen stored for a concept left empty. */
    public const string NO_CONCEPT = '-1';

    public const array DESTINATIONS = ['' => 'Otros', 'N' => 'Nacional', 'D' => 'Departamental', 'M' => 'Municipal'];

    public function __construct(
        public string $causationConcept,
        public string $incomeConcept,
        public string $sgrConcept,
        public float $percentage,
        public string $destination = '',
        public string $account = '',
        public string $classifierAccount = '',
        public string $source = '',
        public string $section = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  causacion, ingreso, sgr, porcentaje, destino, cuenta, clasificadora, fuente, seccion
     *
     * @throws InvalidRetencionPago when the share is not a number from 0 to 100
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $percentage = $text('porcentaje');
        if (! is_numeric($percentage) || (float) $percentage < 0 || (float) $percentage > 100) {
            throw new InvalidRetencionPago('La división de la retención no puede ser mayor a 100 ni menor a 0.');
        }
        $destination = $text('destino');

        return new self(
            $text('causacion'),
            $text('ingreso'),
            $text('sgr'),
            (float) $percentage,
            array_key_exists($destination, self::DESTINATIONS) ? $destination : '',
            $text('cuenta'),
            $text('clasificadora'),
            $text('fuente'),
            $text('seccion'),
        );
    }

    /**
     * A concept as the legacy controller stored it: -1 when none was chosen.
     */
    public static function storedConcept(string $concept): string
    {
        return $concept === '' ? self::NO_CONCEPT : $concept;
    }

    public static function destinationLabel(string $destination): string
    {
        return self::DESTINATIONS[$destination] ?? 'Otros';
    }
}
