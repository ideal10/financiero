<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

/**
 * A budget line of an RP (`ccpetrp_detalle`) or of a filed purchase
 * destination (`ccpetdc_detalle`, which copies it): its budget account,
 * product or service, source, value, product indicator, payment method,
 * spending period, public policy, BPIN, budget section and sector, each with
 * its name. Every value is text, as the database gives it.
 */
final readonly class BudgetLine
{
    /**
     * The names of the codes, for a SELECT over `det` with the joins of
     * joins() and `vg` (the spending period) joined by the caller.
     */
    public const string NAMES = "COALESCE(c.nombre, '') AS nombre_cuenta,
            COALESCE(NULLIF(srv.titulo, ''), bt.titulo, '') AS nombre_productoservicio,
            COALESCE(NULLIF(f.fuente_financiacion, ''), fc.nombre, '') AS nombre_fuente,
            COALESCE(ind.indicador_producto, '') AS nombre_indicador,
            COALESCE(vg.nombre, '') AS nombre_vigenciag,
            COALESCE(sp.nombre, '') AS nombre_seccion_presupuestal,
            COALESCE(sec.nombre, '') AS nombre_sector";

    /**
     * @param  string  $budgetLineId  the RP line (`ccpetrp_detalle.id_cdpdetalle`); empty on a filed line
     */
    public function __construct(
        public string $budgetLineId,
        public string $account,
        public string $accountName,
        public string $product,
        public string $productName,
        public string $source,
        public string $sourceName,
        public string $value,
        public string $status,
        public string $productIndicator,
        public string $indicatorName,
        public string $paymentMethod,
        public string $spendingPeriod,
        public string $spendingPeriodName,
        public string $publicPolicy,
        public string $bpin,
        public string $budgetSection,
        public string $budgetSectionName,
        public string $sector,
        public string $sectorName,
    ) {
    }

    /**
     * The joins that name the codes of `det`: the budget section, the budget
     * account in the chart version bound as the first parameter, the source,
     * the product indicator, the product or service and the sector, joined
     * on $sectorCondition.
     */
    public static function joins(string $sectorCondition): string
    {
        return "LEFT JOIN pptoseccion_presupuestal AS sp
                ON CAST(det.seccion_presupuestal AS UNSIGNED) = CAST(sp.id_seccion_presupuestal AS UNSIGNED)
            LEFT JOIN cuentasccpet AS c
                ON c.version = ?
                AND (
                    (c.codigo = det.cuenta AND (c.codigo_auxiliar = '' OR c.codigo_auxiliar IS NULL))
                    OR CONCAT(c.codigo, '-', c.codigo_auxiliar) = det.cuenta
                )
            LEFT JOIN ccpet_fuentes AS f ON det.fuente = f.id_fuente
            LEFT JOIN ccpet_fuentes_cuipo AS fc ON det.fuente = fc.codigo_fuente
            LEFT JOIN (
                SELECT codigo_indicador, MAX(indicador_producto) AS indicador_producto
                FROM ccpetproductos
                GROUP BY codigo_indicador
            ) AS ind
                ON det.indicador_producto = ind.codigo_indicador AND det.indicador_producto != ''
            LEFT JOIN ccpetservicios AS srv ON det.productoservicio = srv.grupo AND det.productoservicio != ''
            LEFT JOIN ccpetbienestransportables AS bt ON det.productoservicio = bt.grupo AND det.productoservicio != ''
            LEFT JOIN ccpetsectores AS sec ON {$sectorCondition}";
    }

    /**
     * @param  array<string, mixed>  $row  the columns of the legacy queries
     */
    public static function fromRow(array $row): self
    {
        $text = fn (string $column): string => (string) ($row[$column] ?? '');

        return new self(
            $text('id_cdpdetalle'),
            $text('cuenta'),
            $text('nombre_cuenta'),
            $text('productoservicio'),
            $text('nombre_productoservicio'),
            $text('fuente'),
            $text('nombre_fuente'),
            $text('valor'),
            $text('estado'),
            $text('indicador_producto'),
            $text('nombre_indicador'),
            $text('medio_pago'),
            $text('codigo_vigenciag'),
            $text('nombre_vigenciag'),
            $text('codigo_politicap'),
            $text('bpim'),
            $text('seccion_presupuestal'),
            $text('nombre_seccion_presupuestal'),
            $text('codigo_sector'),
            $text('nombre_sector'),
        );
    }

    /**
     * The line with its codes as the filing stores them: trimmed, with runs
     * of spaces as one, as the legacy screen cleaned what it posted.
     */
    public function stored(): self
    {
        $text = PurchaseDestinationEditor::storedText(...);

        return new self(
            $this->budgetLineId,
            $text($this->account),
            $this->accountName,
            $text($this->product),
            $this->productName,
            $text($this->source),
            $this->sourceName,
            $this->value,
            $this->status,
            $text($this->productIndicator),
            $this->indicatorName,
            $text($this->paymentMethod),
            $text($this->spendingPeriod),
            $this->spendingPeriodName,
            $text($this->publicPolicy),
            $text($this->bpin),
            $text($this->budgetSection),
            $this->budgetSectionName,
            $text($this->sector),
            $this->sectorName,
        );
    }

    /**
     * The budget section as the filing stores it: at least two digits.
     */
    public function storedBudgetSection(): string
    {
        return str_pad($this->budgetSection, 2, '0', STR_PAD_LEFT);
    }
}
