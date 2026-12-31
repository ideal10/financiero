<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

/** Lo que calcula CalculoNovedad de unas fechas. */
final readonly class ResultadoNovedad
{
    /**
     * @param  list<LineaNovedad>  $lineas  lo que se propone en cada mes
     * @param  list<string>  $avisos  lo que conviene saber antes de guardar
     * @param  string  $pago  de unas vacaciones, lo que se va a pagar por ellas
     */
    public function __construct(public string $documento, public float $salario, public array $lineas, public array $avisos, public string $pago = '')
    {
    }

    /** @return array{salario: float, lineas: list<array<string, mixed>>, avisos: list<string>, pago: string} */
    public function fila(): array
    {
        return ['salario' => $this->salario, 'lineas' => array_map(static fn (LineaNovedad $linea): array => $linea->fila(), $this->lineas), 'avisos' => $this->avisos, 'pago' => $this->pago];
    }
}
