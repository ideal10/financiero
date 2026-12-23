<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * Una línea de la parametrización de una retención como la leen los procesos
 * que la contabilizan (`tesoretenciones_det` con su
 * `tesoretenciones_det_presu`). Un concepto vacío es '' aunque se haya
 * guardado como -1.
 */
final readonly class RetencionDefinicionLinea
{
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
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $text = static fn (string $column): string => trim((string) ($row[$column] ?? ''));
        $concept = static fn (string $column): string => $text($column) === RetencionPagoLinea::NO_CONCEPT ? '' : $text($column);

        return new self(
            $concept('conceptocausa'),
            $concept('conceptoingreso'),
            $concept('conceptosgr'),
            (float) ($row['porcentaje'] ?? 0),
            $text('destino'),
            $text('cuentapres'),
            $text('cuenta_clasificadora'),
            $text('fuente'),
            $text('seccion'),
        );
    }
}
