<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

/**
 * Un recaudo del día: un recibo de caja, un recaudo de ingresos internos o un
 * abono a un acuerdo de pago, repartido en sus ingresos.
 */
final readonly class ReciboDia
{
    public const string PROPERTY_TAX = 'predial';

    public const string INDUSTRY_AND_COMMERCE = 'industria';

    public const string OTHER = 'otros';

    /**
     * @param  string  $category  en cuál de los tres totales del cierre va
     * @param  bool  $isCash  si entró en caja; si no, en el banco
     * @param  bool  $isCounted  si entró dinero ese día: no, en el recibo que solo legaliza los abonos de un acuerdo
     * @param  list<array{code: string, name: string, value: float}>  $lines  suman lo mismo que value
     */
    public function __construct(
        public int $number,
        public string $settlement,
        public string $type,
        public string $category,
        public string $concept,
        public bool $isCash,
        public float $value,
        public array $lines = [],
        public bool $isCounted = true,
    ) {
    }

    public function medium(): string
    {
        return $this->isCash ? 'Caja' : 'Banco';
    }

    /**
     * @return array{number: int, settlement: string, type: string, concept: string, medium: string, value: float, is_counted: bool, lines: list<array{code: string, name: string, value: float}>}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'settlement' => $this->settlement,
            'type' => $this->type,
            'concept' => $this->concept,
            'medium' => $this->medium(),
            'value' => $this->value,
            'is_counted' => $this->isCounted,
            'lines' => $this->lines,
        ];
    }
}
