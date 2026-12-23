<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\RecaudoTransferencia\CuentaRecaudo;
use Modules\Tesoreria\RecaudoTransferencia\Liquidacion as LiquidacionRecaudada;
use Modules\Tesoreria\RecaudoTransferencia\LiquidacionLine as LineaRecaudada;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferencia;

/**
 * Un recaudo de ingresos internos (`tesosinreciboscaja`, movimiento 101) con
 * la liquidación que cobró, dónde entró el dinero, las filas del presupuesto
 * que afectó y las líneas de su comprobante.
 */
final readonly class Recaudo
{
    public const string ACTIVE = 'S';

    public const string ANNULLED = 'N';

    public const string REVERSED = 'R';

    public const array STATUSES = [self::ACTIVE => 'Activo', self::ANNULLED => 'Anulado', self::REVERSED => 'Reversado'];

    /**
     * @param  string  $total  el texto decimal de la base
     * @param  list<array{account: string, name: string, source: string, section: string, medium: string, expenseValidity: string, value: string}>  $budget
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  string  $ownConcept  el que se le cambió al recaudo; vacío si es el de la liquidación
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $status,
        public string $total,
        public string $form,
        public CuentaRecaudo $collectedIn,
        public Liquidacion $settlement,
        public array $budget = [],
        public array $accountingEntries = [],
        public string $ownConcept = '',
    ) {
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /**
     * El concepto del comprobante y del PDF.
     */
    public function concept(): string
    {
        return $this->ownConcept === '' ? $this->settlement->concept : $this->ownConcept;
    }

    /**
     * Como lo imprime RecaudoTransferenciaPdf: el comprobante, sumado por cuenta.
     */
    public function toPdf(): RecaudoTransferencia
    {
        $settlement = $this->settlement;
        $voucher = [];
        foreach ($this->accountingEntries as $entry) {
            $sum = $voucher[$entry['account']] ?? ['debit' => 0.0, 'credit' => 0.0] + $entry;
            $sum['debit'] += $entry['debit'];
            $sum['credit'] += $entry['credit'];
            $voucher[$entry['account']] = $sum;
        }
        ksort($voucher, SORT_STRING);

        return new RecaudoTransferencia(
            $this->number,
            $this->date,
            $this->status,
            new LiquidacionRecaudada(
                $settlement->number,
                $settlement->date,
                $settlement->thirdParty,
                $settlement->thirdPartyName,
                $this->concept(),
                $this->total,
                $settlement->isCollectedInMedium() ? 2 : 1,
                $settlement->status,
                array_map(static fn (LiquidacionLine $line): LineaRecaudada => LineaRecaudada::fromRow([
                    'ingreso' => $line->income, 'nombre_ingreso' => $line->incomeName, 'cc' => $line->section, 'nombre_centro' => $line->sectionName,
                    'fuente' => $line->source, 'nombre_fuente' => $line->sourceName, 'valor' => $line->value,
                ]), $settlement->lines),
            ),
            $this->collectedIn,
            $settlement->isCollectedInMedium() ? '2' : '1',
            array_map(static fn (array $row): array => ['account' => $row['account'], 'name' => $row['name'], 'value' => $row['value']], $this->budget),
            array_values($voucher),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => substr($this->date, 0, 4),
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status),
            'total' => (float) $this->total,
            'concept' => Liquidacion::withoutPrefix($this->concept()),
            'form' => $this->form,
            'collected_in' => $this->collectedIn->toArray(),
            'settlement' => $this->settlement->toCollect(),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
