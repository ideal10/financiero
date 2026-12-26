<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

/**
 * Algo que no cuadra en un proyecto: qué pasa, por qué y cómo se arregla, con
 * las pantallas donde se hace.
 */
final readonly class Hallazgo
{
    /** Impide certificar o dice que se gastó de más. */
    public const string ERROR = 'error';

    /** Planeación y Presupuesto no coinciden. */
    public const string AVISO = 'aviso';

    /** Un paso pendiente: no es un descuadre. */
    public const string PENDIENTE = 'pendiente';

    /**
     * @param  string  $rubro  a qué recurso se refiere, o vacío si es de todo el proyecto
     * @param  list<Enlace>  $enlaces
     */
    public function __construct(
        public string $nivel,
        public string $titulo,
        public string $rubro,
        public float $valor,
        public string $porque,
        public string $solucion,
        public array $enlaces = [],
    ) {
    }

    public function nombreNivel(): string
    {
        return match ($this->nivel) {
            self::ERROR => 'Problema',
            self::AVISO => 'Diferencia',
            default => 'Pendiente',
        };
    }
}
