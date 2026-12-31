<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** Las horas extras y los recargos de una persona: la variable 02 y su detalle en `hum_novedadextras`. */
final readonly class RenglonHoras
{
    /**
     * @param  array<string, int>  $horas  por TipoHora::value
     * @param  float  $total  lo que se paga; en una guardada puede no ser el de los recargos de hoy
     * @param  list<array{code: int, name: string}>  $cargos  los que tuvo en el mes, si fue más de uno
     * @param  list<string>  $avisos
     */
    public function __construct(
        public int $contrato,
        public ?int $cargo,
        public string $documento,
        public string $nombre,
        public float $salario,
        public array $horas,
        public float $extras,
        public float $recargos,
        public float $total,
        public Aportes $aportes,
        public array $cargos = [],
        public array $avisos = [],
    ) {
    }

    /** @return array<string, mixed>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['aportes' => $this->aportes->activos] + get_object_vars($this);
    }
}
