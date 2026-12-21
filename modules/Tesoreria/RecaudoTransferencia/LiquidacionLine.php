<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * One income line of a transfer settlement (`tesorecaudotransferencialiquidar_det`)
 * as the collection shows and books it: the income, the budget section and the
 * source it was settled with. The value is the decimal text the database holds,
 * so the collection writes the very same digits.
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
     * From a row of the settlement's lines (the one boundary that knows its
     * columns): `ingreso`, `nombre_ingreso`, `cc`, `nombre_centro`, `fuente`,
     * `nombre_fuente` and `valor` as text.
     *
     * @param  array<string, mixed>|object  $row
     */
    public static function fromRow(array|object $row): self
    {
        $row = (array) $row;

        return new self(
            (string) $row['ingreso'],
            (string) $row['nombre_ingreso'],
            (string) $row['cc'],
            (string) $row['nombre_centro'],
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
