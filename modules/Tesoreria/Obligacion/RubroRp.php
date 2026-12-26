<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Modules\Presupuesto\Rp\LineaRp;

/**
 * Un rubro del RP que se puede obligar: su saldo y las cuentas que le dio
 * Radicar destino de compra.
 */
final readonly class RubroRp
{
    /**
     * @param  float  $balance  lo que falta por obligar, sin contar la obligación que se edita
     * @param  string  $accountName  el nombre de la cuenta presupuestal, que va en el detalle del comprobante
     * @param  list<array{debit: string, credit: string}>  $accounts  los pares que se pueden escoger; el primero es el principal
     * @param  bool  $isPosted  si se contabiliza (`ccpetdc_detalle.contabiliza`)
     */
    public function __construct(
        public LineaRp $line,
        public float $balance,
        public string $accountName,
        public string $costCenter,
        public array $accounts,
        public bool $isPosted,
    ) {
    }

    /**
     * Lo que identifica un rubro: con esto se unen el RP, sus reversiones, sus
     * obligaciones y su destino de compra. Un detalle sectorial o una meta en
     * '0' es lo mismo que vacío. El tipo de gasto no cuenta: la pantalla
     * anterior no lo guardaba.
     *
     * @param  array<string, mixed>  $row  una fila de `ccpetrp_detalle`, o de otra tabla con sus nombres de columna
     */
    public static function key(array $row): string
    {
        $text = static fn (string $column): string => trim((string) ($row[$column] ?? ''));
        $orEmpty = static fn (string $value): string => $value === '0' ? '' : $value;

        return implode('|', [
            $text('cuenta'), $text('fuente'), $text('productoservicio'), $text('indicador_producto'), $text('codigo_vigenciag'),
            $text('medio_pago'), $text('seccion_presupuestal'), $text('bpim'), $orEmpty($text('detalle_sectorial')),
        ]);
    }

    /**
     * Como key(), sin el detalle sectorial: para las cuentas de una obligación,
     * que la pantalla anterior guardaba sin él.
     *
     * @param  array<string, mixed>  $row
     */
    public static function accountKey(array $row): string
    {
        return self::key(['detalle_sectorial' => ''] + $row);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'line' => $this->line->id,
            'account' => $this->line->account,
            'account_name' => $this->accountName,
            'source' => $this->line->source,
            'product' => $this->line->productOrService,
            'program' => $this->line->program,
            'project' => $this->line->project,
            'goal' => $this->line->goal,
            'section' => $this->line->budgetSection,
            'expense_validity' => $this->line->expenseValidity,
            'expense_type' => $this->line->expenseType,
            'medium' => $this->line->paymentMethod,
            'registered' => $this->line->value,
            'balance' => $this->balance,
            'cost_center' => $this->costCenter,
            'accounts' => $this->accounts,
            'posted' => $this->isPosted,
        ];
    }
}
