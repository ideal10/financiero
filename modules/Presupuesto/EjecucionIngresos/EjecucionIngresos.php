<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

/**
 * La ejecución presupuestal de ingresos de un rango de fechas: las filas del
 * árbol, el total (la suma de los rubros que se muestran) y las bases de la
 * red que no se pudieron leer.
 */
final readonly class EjecucionIngresos
{
    public const string TITULO = 'Ejecución presupuestal de ingresos';

    /**
     * @param  list<FilaIngresos>  $filas
     * @param  list<string>  $sinLeer
     */
    public function __construct(
        public FiltrosIngresos $filtros,
        public array $filas,
        public ValoresIngresos $total,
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
        if ($filtros->nivel !== '') {
            $partes[] = 'Hasta el nivel '.$filtros->nivel;
        }

        return $partes === [] ? 'Sin filtros' : implode(' · ', $partes);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'ejecucion-ingresos-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
