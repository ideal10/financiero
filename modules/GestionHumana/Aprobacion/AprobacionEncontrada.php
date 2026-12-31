<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

/** Una fila de Aprobar liquidación > Buscar. */
final readonly class AprobacionEncontrada
{
    /**
     * @param  string  $mes  AAAA-MM, el de la liquidación
     * @param  float  $valor  el del RP
     */
    public function __construct(
        public int $numero,
        public string $fecha,
        public string $mes,
        public string $descripcion,
        public string $tercero,
        public string $nombre,
        public int $liquidacion,
        public int $cdp,
        public int $rp,
        public float $valor,
        public EstadoAprobacion $estado,
    ) {
    }

    /** @return array<string, int|float|string>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['id' => $this->numero, 'estado' => $this->estado->value] + get_object_vars($this);
    }
}
