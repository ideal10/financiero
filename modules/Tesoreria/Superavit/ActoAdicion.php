<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use Modules\Presupuesto\AuxiliarPresupuestal\ModificacionesAuxiliar;

/**
 * El acto administrativo (`ccpetacuerdos`) que adicionó los ingresos de un
 * superávit: cuánto adicionó y cuánto han recaudado los superávit y las reservas activos.
 */
final readonly class ActoAdicion
{
    /** El estado de un acto que Presupuesto ya cerró. */
    private const string FINISHED = 'F';

    public function __construct(
        public int $id,
        public string $label,
        public string $name,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public float $added = 0.0,
        public float $collected = 0.0,
        public bool $hasBalanceResources = false,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_acuerdo, consecutivo, numero_acuerdo, fecha, vigencia, estado, tipo_acto_adm y, si se calcularon, adicionado, recaudado y del_balance
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_acuerdo'],
            self::labelOf((int) $row['tipo_acto_adm'], (string) $row['consecutivo'], (string) $row['vigencia']),
            (string) $row['numero_acuerdo'],
            (string) $row['fecha'],
            (string) $row['vigencia'],
            (string) $row['estado'],
            round((float) ($row['adicionado'] ?? 0), 2),
            round((float) ($row['recaudado'] ?? 0), 2),
            (int) ($row['del_balance'] ?? 0) === 1,
        );
    }

    /**
     * "Decreto 44 de 2026".
     */
    public static function labelOf(int $type, string $number, string $fiscalYear): string
    {
        return (ModificacionesAuxiliar::TIPOS_ACTO[$type] ?? 'Decreto')." {$number} de {$fiscalYear}";
    }

    public function pending(): float
    {
        return max(0.0, round($this->added - $this->collected, 2));
    }

    /**
     * @return array{id: int, label: string, name: string, date: string, fiscal_year: string, is_finished: bool, added: float, collected: float, pending: float, has_balance: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'name' => $this->name,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'is_finished' => $this->status === self::FINISHED,
            'added' => $this->added,
            'collected' => $this->collected,
            'pending' => $this->pending(),
            'has_balance' => $this->hasBalanceResources,
        ];
    }
}
