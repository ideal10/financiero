<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * El resultado de la ejecución de gastos por CPC: las filas, el total de los
 * rubros y las bases de la red que no se pudieron leer.
 */
final readonly class EjecucionGastosCpc
{
    public const string TITULO = 'Ejecución presupuestal de gastos - CPC - Funcionamiento';

    /**
     * @param  list<FilaGastosCpc>  $filas
     * @param  list<string>  $sinLeer
     */
    public function __construct(
        public FiltrosGastosCpc $filtros,
        public array $filas,
        public ValoresEjecucion $total,
        public array $sinLeer = [],
    ) {
    }

    /**
     * El rango de fechas, como en los encabezados (`01/01/2025 a 31/12/2025`).
     */
    public function rango(): string
    {
        $fecha = static fn (string $iso): string => implode('/', array_reverse(explode('-', $iso)));

        return $fecha($this->filtros->fechaInicial).' a '.$fecha($this->filtros->fechaFinal);
    }

    /**
     * Los filtros elegidos, para los encabezados; "Sin filtros" si no hay.
     *
     * @param  array<string, string>  $nombres  el texto de cada filtro elegido (`unidad`, `seccion`, `vigencia_gasto`, `clasificador`)
     */
    public function descripcionFiltros(array $nombres = []): string
    {
        $filtros = $this->filtros;
        $partes = [];
        foreach (['unidad' => 'Sección presupuestal', 'seccion' => 'Dependencia', 'vigencia_gasto' => 'Vigencia del gasto', 'clasificador' => 'Clasificador'] as $campo => $etiqueta) {
            $valor = $filtros->toArray()[$campo];
            if ($valor !== '') {
                $partes[] = $etiqueta.' '.($nombres[$campo] ?? $valor);
            }
        }
        if ($filtros->medioPago !== '') {
            $partes[] = $filtros->medioPago;
        }
        if ($filtros->fuentes !== []) {
            $partes[] = (count($filtros->fuentes) === 1 ? 'Fuente ' : 'Fuentes ').implode(', ', $filtros->fuentes);
        }
        if ($filtros->soloBienesYServicios) {
            $partes[] = 'Solo bienes y servicios diferentes de activos';
        }

        return $partes === [] ? 'Sin filtros' : implode(' · ', $partes);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'ejecucion-gastos-cpc-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
