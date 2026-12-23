<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

/**
 * Un ingreso de la liquidación (`tesosinrecaudos_det`), con su sección
 * presupuestal y su fuente. El valor es el texto decimal de la base, para que
 * una línea que se guarda otra vez conserve sus cifras.
 */
final readonly class LiquidacionLine
{
    public function __construct(
        public string $income,
        public string $incomeName,
        public string $section,
        public string $sectionName,
        public string $source,
        public string $sourceName,
        public string $value,
    ) {
    }

    /**
     * La sección presupuestal está en la columna `cc`; la columna `seccion`
     * es de una página anterior y no se lee.
     *
     * @param  array<string, mixed>|object  $row  ingreso, nombre_ingreso, cc, nombre_seccion, fuente, nombre_fuente y valor
     */
    public static function fromRow(array|object $row): self
    {
        $row = (array) $row;

        return new self(
            (string) $row['ingreso'],
            (string) $row['nombre_ingreso'],
            (string) $row['cc'],
            (string) $row['nombre_seccion'],
            (string) $row['fuente'],
            (string) $row['nombre_fuente'],
            (string) $row['valor'],
        );
    }

    /**
     * @return array{income: string, income_name: string, section: string, section_name: string, source: string, source_name: string, value: float}
     */
    public function toArray(): array
    {
        return [
            'income' => $this->income,
            'income_name' => $this->incomeName,
            'section' => $this->section,
            'section_name' => $this->sectionName,
            'source' => $this->source,
            'source_name' => $this->sourceName,
            'value' => (float) $this->value,
        ];
    }
}
