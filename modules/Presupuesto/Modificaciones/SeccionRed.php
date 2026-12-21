<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Closure;
use Illuminate\Database\Connection;
use Throwable;

/**
 * Una sección de la red (una entidad que entra al reporte CUIPO, como las
 * listaba getBases()): su código, que es el `seccion` de las líneas, su
 * nombre y cómo abrir su base. El detalle de una modificación se guarda en la
 * base de la sección de cada línea.
 */
final class SeccionRed
{
    private ?Connection $conexion = null;

    /**
     * @param  Closure(): Connection  $abrir
     */
    public function __construct(
        public readonly string $codigo,
        public readonly string $nombre,
        private readonly Closure $abrir,
    ) {
    }

    /**
     * La base de la sección, abierta y probada con una consulta.
     *
     * @throws InvalidModificacion cuando no se puede abrir
     */
    public function conexion(): Connection
    {
        if ($this->conexion === null) {
            try {
                $conexion = ($this->abrir)();
                $conexion->select('SELECT 1');
            } catch (Throwable) {
                throw new InvalidModificacion("No se pudo abrir la base de la sección {$this->codigo} - {$this->nombre}.");
            }
            $this->conexion = $conexion;
        }

        return $this->conexion;
    }

    /**
     * @param  list<self>  $secciones
     */
    public static function buscar(array $secciones, string $codigo): ?self
    {
        foreach ($secciones as $seccion) {
            if ($seccion->codigo === $codigo) {
                return $seccion;
            }
        }

        return null;
    }

    /**
     * @return array{codigo: string, nombre: string}
     */
    public function toArray(): array
    {
        return ['codigo' => $this->codigo, 'nombre' => $this->nombre];
    }
}
