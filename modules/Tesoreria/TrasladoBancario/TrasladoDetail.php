<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

/**
 * Un traslado guardado, para Ver y el PDF (ver TrasladoRepository::find()).
 *
 * @phpstan-type Side array{cost_center: string, cost_center_name: string, account: string, number: string, holder: string, holder_name: string}
 */
final readonly class TrasladoDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /**
     * @param  string  $movement  "Interno", "A 18 - EMPRESA" o "De 18 - EMPRESA"
     * @param  bool  $isInternal  entre cuentas propias: solo esos se editan
     * @param  string  $counterpart  su número en la otra entidad; vacío si es interno
     * @param  string  $userName  quien lo registró, vacío en los viejos
     * @param  list<array{transaction: string, origin: Side, destination: Side, funds: string, funds_label: string, returns: int|null, value: float}>  $lines  en cada lado, account es la cuenta contable del banco: vacía si ya no está activa o es de otra entidad
     * @param  int|null  $returnedBy  el traslado activo que devolvió este SSF
     * @param  array{date: string, concept: string, user_name: string}|null  $reversal
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public string $concept,
        public string $movement,
        public bool $isInternal,
        public string $counterpart,
        public string $userName,
        public array $lines,
        public ?int $returnedBy = null,
        public ?array $reversal = null,
        public array $accountingEntries = [],
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isSsf(): bool
    {
        return in_array(Fondos::Ssf->value, array_column($this->lines, 'funds'), true);
    }

    /**
     * Un SSF activo que nadie ha devuelto.
     */
    public function isPendingReturn(): bool
    {
        return $this->isActive() && $this->isSsf() && $this->returnedBy === null;
    }

    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    /**
     * El neto de cada cuenta del comprobante, por cuenta, como lo imprimía el
     * PDF: una que se debita y se acredita por lo mismo sale en cero.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    public function accountBalances(): array
    {
        $balances = [];
        foreach ($this->accountingEntries as $entry) {
            $balances[$entry['account']] ??= ['net' => 0.0] + $entry;
            $balances[$entry['account']]['net'] += $entry['debit'] - $entry['credit'];
        }
        ksort($balances, SORT_STRING);

        return array_values(array_map(static function (array $balance): array {
            $net = round($balance['net'], 2);

            return ['account' => $balance['account'], 'name' => $balance['name'], 'detail' => $balance['detail'], 'debit' => max($net, 0.0), 'credit' => max(-$net, 0.0)];
        }, $balances));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'concept' => $this->concept,
            'movement' => $this->movement,
            'is_internal' => $this->isInternal,
            'counterpart' => $this->counterpart,
            'user_name' => $this->userName,
            'lines' => $this->lines,
            'total' => $this->total(),
            'is_pending_return' => $this->isPendingReturn(),
            'returned_by' => $this->returnedBy,
            'reversal' => $this->reversal,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
