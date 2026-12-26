<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/** Un rubro del proyecto en una modificación, de Planeación o de Presupuesto. */
final readonly class ModificacionRubro
{
    /**
     * @param  string  $rubro  RubroProyecto::llaveDe()
     * @param  int  $actoPlaneacion  el de Planeación al que está enlazado el de Presupuesto, o 0
     */
    public function __construct(
        public bool $planeacion,
        public TipoModificacion $tipo,
        public bool $contracredito,
        public string $rubro,
        public string $indicador,
        public string $fuente,
        public string $medioPago,
        public float $valor,
        public int $acto,
        public string $consecutivo,
        public string $descripcion,
        public string $fecha,
        public string $estado,
        public int $actoPlaneacion = 0,
    ) {
    }

    /** Lo que le suma o le resta al rubro. */
    public function movimiento(): float
    {
        return $this->valor * $this->tipo->signo($this->contracredito ? LineaModificacion::CONTRACREDITO : '');
    }

    public function nombre(): string
    {
        return match (true) {
            $this->tipo !== TipoModificacion::Traslado => $this->tipo->nombre(),
            $this->contracredito => 'Contracrédito',
            default => 'Crédito',
        };
    }

    public function nombreEstado(): string
    {
        return ActoModificable::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function enlace(): Enlace
    {
        return Enlace::modificacion($this->planeacion, $this->tipo->value, $this->acto, "Abrir el acto {$this->consecutivo} de ".($this->planeacion ? 'Planeación' : 'Presupuesto'));
    }
}
