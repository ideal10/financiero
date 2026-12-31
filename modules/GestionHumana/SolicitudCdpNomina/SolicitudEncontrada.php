<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

/** Una fila de Solicitud de CDP > Buscar. */
final readonly class SolicitudEncontrada
{
    /** @param  string  $mes  AAAA-MM, el de la liquidación */
    public function __construct(
        public int $numero,
        public string $fecha,
        public string $mes,
        public string $descripcion,
        public int $liquidacion,
        public ?int $cdp,
        public float $total,
        public EstadoSolicitud $estado,
    ) {
    }

    /** @return array<string, int|float|string|null>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['id' => $this->numero, 'estado' => $this->estado->value] + get_object_vars($this);
    }
}
