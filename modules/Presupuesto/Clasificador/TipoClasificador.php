<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

/**
 * Los dos clasificadores presupuestales de rubros: se guardan igual, cada uno
 * en sus tablas, y se diferencian en la ejecución de donde salen sus rubros.
 */
enum TipoClasificador: string
{
    case Ingresos = 'ingresos';

    case Gastos = 'gastos';

    /** El título de las pantallas y el nombre de la función en la auditoría. */
    public function titulo(): string
    {
        return 'Clasificadores de '.$this->value;
    }

    /** De dónde salen los rubros, para los textos. */
    public function ejecucion(): string
    {
        return 'la ejecución de '.$this->value;
    }

    public function cabecera(): string
    {
        return "ccpet_clasificador{$this->value}_cab";
    }

    public function detalle(): string
    {
        return "ccpet_clasificador{$this->value}_det";
    }
}
