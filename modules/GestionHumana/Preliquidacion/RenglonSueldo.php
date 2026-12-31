<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** El sueldo de una persona con un cargo, y sus auxilios: en `hum_novedadespagos` son las variables 01, 04 y 05. */
final readonly class RenglonSueldo
{
    /**
     * @param  int|null  $propuestos  los días que da el contrato; null en uno guardado
     * @param  int  $laborados  los días sin los de vacaciones e incapacidad
     * @param  bool  $auxilios  si se le pagan, cuando no pasa sus topes
     * @param  list<string>  $avisos
     */
    public function __construct(
        public int $contrato,
        public ?int $cargo,
        public string $documento,
        public string $nombre,
        public string $nombreCargo,
        public float $salario,
        public int $dias,
        public ?int $propuestos,
        public int $vacaciones,
        public int $incapacidad,
        public int $laborados,
        public float $sueldo,
        public bool $auxilios,
        public float $alimentacion,
        public float $transporte,
        public Aportes $aportes,
        public array $avisos = [],
    ) {
    }

    /** @return array<string, mixed>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['aportes' => $this->aportes->activos] + get_object_vars($this);
    }
}
