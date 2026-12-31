<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** Los pagos de una preliquidación, calculados o guardados. */
final readonly class ResultadoPreliquidacion
{
    /**
     * @param  list<RenglonSueldo>  $sueldos
     * @param  list<RenglonHoras>  $horas
     * @param  list<RenglonPago>  $pagos
     */
    public function __construct(public array $sueldos, public array $horas, public array $pagos)
    {
    }

    public function total(): float
    {
        return array_sum(array_map(static fn (RenglonSueldo $fila): float => $fila->sueldo + $fila->alimentacion + $fila->transporte, $this->sueldos))
            + array_sum(array_column($this->horas, 'total')) + array_sum(array_column($this->pagos, 'valor'));
    }

    /** @return array{sueldos: list<array<string, mixed>>, horas: list<array<string, mixed>>, pagos: list<array<string, mixed>>} */
    public function filas(): array
    {
        return [
            'sueldos' => array_map(static fn (RenglonSueldo $fila): array => $fila->fila(), $this->sueldos),
            'horas' => array_map(static fn (RenglonHoras $fila): array => $fila->fila(), $this->horas),
            'pagos' => array_map(static fn (RenglonPago $fila): array => $fila->fila(), $this->pagos),
        ];
    }
}
