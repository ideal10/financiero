<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

/** Un mes de sueldo de un contrato: cuántos días le quitó la nómina y cuántos hay registrados. */
final readonly class MesDescontado
{
    /** @param  int|null  $liquidacion  el pago de empleados, si no está anulado */
    public function __construct(public int $preliquidacion, public ?int $liquidacion, public int $descontados, public int $registrados)
    {
    }

    /** Ya está liquidado con estos días: cambiarlos dejaría la nómina distinta de la novedad. */
    public function tomado(): bool
    {
        return $this->liquidacion !== null && $this->descontados > 0 && $this->descontados === $this->registrados;
    }

    /** Se liquidó con otros días, o sin ellos. */
    public function difiere(): bool
    {
        return $this->liquidacion !== null && $this->descontados !== $this->registrados;
    }

    /** @return array{preliquidacion: int, liquidacion: int|null, descontados: int, registrados: int, tomado: bool, difiere: bool} */
    public function fila(): array
    {
        return ['preliquidacion' => $this->preliquidacion, 'liquidacion' => $this->liquidacion, 'descontados' => $this->descontados, 'registrados' => $this->registrados, 'tomado' => $this->tomado(), 'difiere' => $this->difiere()];
    }
}
