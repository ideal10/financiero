<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * A stored line of a budget registration (`ccpetrp_detalle`), with the
 * classifiers its balance and its reversal are matched on.
 */
final readonly class LineaRp
{
    public function __construct(
        public int $id,
        public string $account,
        public string $productOrService,
        public string $source,
        public float $value,
        public string $program,
        public string $paymentMethod,
        public string $expenseValidity,
        public string $project,
        public string $budgetSection,
        public string $expenseType,
        public string $divipola,
        public string $chip,
        public ?string $area,
        public string $sectoralDetail,
        public string $goal,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `ccpetrp_detalle` row
     */
    public static function fromRow(array $row): self
    {
        $text = static fn (string $column): string => (string) ($row[$column] ?? '');

        return new self(
            id: (int) ($row['id_cdpdetalle'] ?? 0),
            account: $text('cuenta'),
            productOrService: $text('productoservicio'),
            source: $text('fuente'),
            value: (float) ($row['valor'] ?? 0),
            program: $text('indicador_producto'),
            paymentMethod: $text('medio_pago'),
            expenseValidity: $text('codigo_vigenciag'),
            project: $text('bpim'),
            budgetSection: $text('seccion_presupuestal'),
            expenseType: $text('tipo_gasto'),
            divipola: $text('divipola'),
            chip: $text('chip'),
            area: isset($row['area']) ? (string) $row['area'] : null,
            sectoralDetail: $text('detalle_sectorial'),
            goal: $text('meta'),
        );
    }

    /**
     * @return array<string, int|float|string|null>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
