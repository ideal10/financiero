<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * Una obligación ya revisada y calculada por el servidor: es lo que se guarda y
 * lo que muestra la vista previa.
 */
final readonly class ObligacionLiquidada
{
    /**
     * @param  string  $medium  CSF o SSF, el de sus rubros
     * @param  float  $base  la de las retenciones
     * @param  list<RubroObligado>  $lines
     * @param  list<RetencionAplicada>  $withholdings
     * @param  list<array{order: int, value: float, account: string}>  $amortizations  account: la débito de la obligación que se amortiza
     * @param  list<ComprobanteLine>  $entries  vacías si algo impide armarlas
     * @param  string  $refusal  por qué no se puede guardar, o vacío
     */
    public function __construct(
        public RpObligable $rp,
        public string $medium,
        public float $total,
        public float $base,
        public array $lines,
        public array $withholdings,
        public array $amortizations,
        public array $entries,
        public string $refusal = '',
    ) {
    }

    public function withheld(): float
    {
        return round(array_sum(array_map(static fn (RetencionAplicada $withholding): float => $withholding->value, $this->withholdings)), 2);
    }

    /** Lo que recibe el tercero. */
    public function net(): float
    {
        return round($this->total - $this->withheld(), 2);
    }

    /**
     * El saldo de cada rubro del RP después de guardarla.
     *
     * @return array<int, float> por id del rubro
     */
    public function remaining(): array
    {
        $remaining = [];
        foreach ($this->rp->lines as $line) {
            $remaining[$line->line->id] = $line->balance;
        }
        foreach ($this->lines as $line) {
            $remaining[$line->rubro->line->id] = round($remaining[$line->rubro->line->id] - $line->value, 2);
        }

        return $remaining;
    }
}
