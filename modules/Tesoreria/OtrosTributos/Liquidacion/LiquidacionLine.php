<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

/**
 * Un ingreso de la liquidación (`tesorecaudos_det`). El valor es el texto
 * decimal de la base, para que una línea que se guarda otra vez conserve sus
 * cifras. La cantidad de un ingreso con precio fijo no tiene columna: solo se
 * guarda el valor.
 */
final readonly class LiquidacionLine
{
    public function __construct(
        public string $income,
        public string $incomeName,
        public string $value,
    ) {
    }

    /**
     * @param  array<string, mixed>|object  $row  ingreso, nombre_ingreso y valor
     */
    public static function fromRow(array|object $row): self
    {
        $row = (array) $row;

        return new self((string) $row['ingreso'], (string) $row['nombre_ingreso'], (string) $row['valor']);
    }

    /**
     * @return array{income: string, income_name: string, value: float}
     */
    public function toArray(): array
    {
        return ['income' => $this->income, 'income_name' => $this->incomeName, 'value' => (float) $this->value];
    }
}
