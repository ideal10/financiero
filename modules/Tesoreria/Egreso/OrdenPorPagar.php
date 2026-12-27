<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * An active payment order (`tesoordenpago`, movement 201) as the
 * disbursement screen loads it: who is paid, what (its active budget
 * lines), the withholdings it applied and the payment medium it was
 * registered with (1 with the financial system, 2 without: paid through a
 * payment medium instead of a bank account).
 */
final readonly class OrdenPorPagar
{
    public const string WITHOUT_FINANCIAL_SYSTEM = '2';

    /**
     * @param  list<OrdenPorPagarLinea>  $lines
     * @param  list<RetencionOrden>  $withholdings  every withholding row of the order
     */
    public function __construct(
        public string $number,
        public string $fiscalYear,
        public string $date,
        public string $rpNumber,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $thirdPartyAccount,
        public string $concept,
        public float $orderValue,
        public float $withholdingsValue,
        public float $base,
        public float $vat,
        public string $paymentMedium,
        public array $lines,
        public array $withholdings,
    ) {
    }

    /**
     * What is paid: the order's value minus its withholdings, as the legacy
     * screen computed `valorpagar`.
     */
    public function netValue(): float
    {
        return $this->orderValue - $this->withholdingsValue;
    }

    public function linesTotal(): float
    {
        return array_sum(array_map(fn (OrdenPorPagarLinea $line): float => $line->value, $this->lines));
    }

    /**
     * Las fuentes de sus rubros, que pueden limitar los bancos.
     *
     * @return list<string>
     */
    public function sources(): array
    {
        return array_values(array_unique(array_map(static fn (OrdenPorPagarLinea $line): string => $line->source, $this->lines)));
    }

    public function isPaidThroughMedium(): bool
    {
        return $this->paymentMedium === self::WITHOUT_FINANCIAL_SYSTEM;
    }

    /**
     * The withholdings the screen lists: the active ones.
     *
     * @return list<RetencionOrden>
     */
    public function activeWithholdings(): array
    {
        return array_values(array_filter($this->withholdings, fn (RetencionOrden $withholding): bool => $withholding->status === 'S'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'fiscal_year' => $this->fiscalYear,
            'date' => $this->date,
            'rp' => $this->rpNumber,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'third_party_account' => $this->thirdPartyAccount,
            'concept' => $this->concept,
            'order_value' => $this->orderValue,
            'withholdings_value' => $this->withholdingsValue,
            'net_value' => $this->netValue(),
            'base' => $this->base,
            'vat' => $this->vat,
            'payment_medium' => $this->paymentMedium,
            'paid_through_medium' => $this->isPaidThroughMedium(),
            'lines' => array_map(fn (OrdenPorPagarLinea $line): array => $line->toArray(), $this->lines),
            'lines_total' => $this->linesTotal(),
            'withholdings' => array_map(fn (RetencionOrden $withholding): array => $withholding->toArray(), $this->activeWithholdings()),
        ];
    }
}
