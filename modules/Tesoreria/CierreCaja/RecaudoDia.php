<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

/**
 * Lo que se recaudó en un día (ver RecaudoDiaReader), con sus totales. Los
 * anulados y los recibos que solo legalizan abonos se muestran y no suman.
 */
final readonly class RecaudoDia
{
    /**
     * @param  list<ReciboDia>  $receipts
     * @param  list<ReciboDia>  $annulled
     */
    public function __construct(
        public string $date,
        public array $receipts,
        public array $annulled = [],
        public ?int $firstReceipt = null,
        public ?int $lastReceipt = null,
    ) {
    }

    /**
     * Lo recaudado, todo o solo una parte.
     *
     * @param  string|null  $category  una de ReciboDia
     * @param  bool|null  $isCash  true, en caja; false, en banco
     */
    public function total(?string $category = null, ?bool $isCash = null): float
    {
        $total = 0.0;
        foreach ($this->counted() as $receipt) {
            if (($category === null || $receipt->category === $category) && ($isCash === null || $receipt->isCash === $isCash)) {
                $total += $receipt->value;
            }
        }

        return round($total, 2);
    }

    /**
     * @return list<ReciboDia>
     */
    public function counted(): array
    {
        return array_values(array_filter($this->receipts, static fn (ReciboDia $receipt): bool => $receipt->isCounted));
    }

    /**
     * Cuánto entró por cada ingreso, en el orden en que aparecen. Suma lo mismo
     * que total().
     *
     * @return list<array{code: string, name: string, value: float}>
     */
    public function incomes(): array
    {
        $incomes = [];
        foreach ($this->counted() as $receipt) {
            foreach ($receipt->lines as $line) {
                // Como llave, "15" pasaría a ser un número.
                $key = 'c'.$line['code'];
                $incomes[$key] ??= ['code' => $line['code'], 'name' => $line['name'], 'value' => 0.0];
                $incomes[$key]['value'] = round($incomes[$key]['value'] + $line['value'], 2);
            }
        }

        return array_values($incomes);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $toArray = static fn (ReciboDia $receipt): array => $receipt->toArray();

        return [
            'date' => $this->date,
            'receipts' => array_map($toArray, $this->receipts),
            'annulled' => array_map($toArray, $this->annulled),
            'incomes' => $this->incomes(),
            'total' => $this->total(),
            'cash' => $this->total(isCash: true),
            'bank' => $this->total(isCash: false),
            'property_tax' => $this->total(ReciboDia::PROPERTY_TAX),
            'industry' => $this->total(ReciboDia::INDUSTRY_AND_COMMERCE),
            'other' => $this->total(ReciboDia::OTHER),
        ];
    }
}
