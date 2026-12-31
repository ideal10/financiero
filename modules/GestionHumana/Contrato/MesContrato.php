<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/** Un contrato en un mes de nómina: cuántos días se pagan y con qué salario. */
final readonly class MesContrato
{
    /**
     * @param  string|null  $retiro  Y-m-d, si está terminado y se sabe cuándo
     * @param  int  $cargo  con el que se paga al final del mes, o al retirarse
     * @param  float  $salario  el de ese cargo
     * @param  int  $periodo  los días del periodo de pago, entre los que se divide el salario
     * @param  list<TramoNomina>  $tramos  vacío si ese mes no trabajó
     * @param  list<string>  $avisos  lo que conviene revisar
     */
    public function __construct(
        public int $id,
        public string $documento,
        public string $nombre,
        public TipoVinculacion $vinculacion,
        public ?string $retiro,
        public int $cargo,
        public string $nombreCargo,
        public float $salario,
        public int $periodo,
        public array $tramos,
        public array $avisos = [],
    ) {
    }

    public function tramo(int $cargo): ?TramoNomina
    {
        return array_find($this->tramos, static fn (TramoNomina $tramo): bool => $tramo->cargo === $cargo);
    }

    public function dias(): int
    {
        return array_sum(array_column($this->tramos, 'dias'));
    }
}
