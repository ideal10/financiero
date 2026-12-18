<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A stored line of a CDP (`ccpetcdp_detalle`), with the classifiers its
 * balance and its reversal are matched on, and the requesting area and
 * goal a line made from a CDP request carries (null and '' on the others).
 */
final readonly class LineaCdp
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
        public string $sectoralDetail,
        public ?string $area = null,
        public string $goal = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `ccpetcdp_detalle` row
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
            sectoralDetail: $text('detalle_sectorial'),
            area: isset($row['area']) ? (string) $row['area'] : null,
            goal: $text('meta'),
        );
    }

    /**
     * @return array<string, int|float|string>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
