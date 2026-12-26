<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\TipoRecibo;

/**
 * What a cash receipt collects, as typing its number in No Liquidación filled
 * the Recibo de Caja screen: a property tax settlement (`tesoliquidapredial`),
 * an industry and commerce one (`tesoindustria`) or another collection
 * (`tesorecaudos`), with the lines the receipt is saved with.
 */
final readonly class LiquidacionReciboCaja
{
    /**
     * @param  string  $value  the settlement's value (Valor), not the lines' total: for industry and commerce it is the whole tax, not the installment
     * @param  string  $installment  the installment this receipt pays (No Cuota), empty for other collections
     * @param  string  $installments  how many installments the settlement has
     * @param  string  $taxType  the industry and commerce income (`tesoindustria.tipoingreso`)
     * @param  list<ReciboCajaLine>  $lines
     * @param  string  $date  Y-m-d, la de la liquidación: el recibo no puede ser anterior
     */
    public function __construct(
        public TipoRecibo $type,
        public string $number,
        public bool $found,
        public string $concept = '',
        public string $value = '',
        public string $thirdParty = '',
        public string $thirdPartyName = '',
        public string $installment = '',
        public string $installments = '',
        public string $taxType = '',
        public array $lines = [],
        public string $date = '',
    ) {
    }

    public static function notFound(TipoRecibo $type, string $number): self
    {
        return new self($type, $number, false);
    }

    /**
     * The sum of the lines, added as the screen added them (0 plus each
     * amount), so it prints as the legacy screen saved it.
     */
    public function total(): int|float
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total = $total + (is_numeric($line->value) ? $line->value + 0 : 0);
        }

        return $total;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'number' => $this->number,
            'found' => $this->found,
            'date' => $this->date,
            'concept' => $this->concept,
            'value' => $this->value,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'installment' => $this->installment,
            'installments' => $this->installments,
            'lines' => array_map(fn (ReciboCajaLine $line): array => $line->toArray(), $this->lines),
            'total' => (float) $this->total(),
        ];
    }
}
