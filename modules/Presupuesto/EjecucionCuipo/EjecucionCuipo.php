<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * La ejecución CUIPO de inversión de un rango de fechas: las filas, el total
 * y los textos de los encabezados.
 */
final readonly class EjecucionCuipo
{
    public const string TITULO = 'Ejecución presupuestal CUIPO - Inversión';

    /**
     * @param  list<FilaCuipo>  $filas
     * @param  list<string>  $sinLeer  las bases que no se pudieron abrir
     */
    public function __construct(
        public FiltrosCuipo $filtros,
        public array $filas,
        public ValoresEjecucion $total,
        public array $sinLeer = [],
    ) {
    }

    public function rango(): string
    {
        $fecha = static fn (string $iso): string => implode('/', array_reverse(explode('-', $iso)));

        return $fecha($this->filtros->ejecucion->fechaInicial).' a '.$fecha($this->filtros->ejecucion->fechaFinal);
    }

    /**
     * La agrupación y los filtros elegidos, para los encabezados.
     *
     * @param  array<string, string>  $nombres  el texto de `unidad`, `seccion`, `vigencia_gasto` y `clasificador`
     */
    public function descripcionFiltros(array $nombres = []): string
    {
        $ejecucion = $this->filtros->ejecucion;
        $partes = [FiltrosCuipo::NOMBRES_AGRUPACION[$this->filtros->agrupar]];
        foreach (['unidad' => 'Sección presupuestal', 'seccion' => 'Dependencia', 'vigencia_gasto' => 'Vigencia del gasto', 'clasificador' => 'Clasificador'] as $campo => $etiqueta) {
            $valor = $ejecucion->toArray()[$campo];
            if ($valor !== '') {
                $partes[] = $etiqueta.' '.($nombres[$campo] ?? $valor);
            }
        }
        if ($ejecucion->medioPago !== '') {
            $partes[] = $ejecucion->medioPago;
        }
        if ($ejecucion->fuentes !== []) {
            $partes[] = (count($ejecucion->fuentes) === 1 ? 'Fuente ' : 'Fuentes ').implode(', ', $ejecucion->fuentes);
        }

        return implode(' · ', $partes);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'ejecucion-cuipo-inversion-'.$this->filtros->ejecucion->fechaInicial.'-'.$this->filtros->ejecucion->fechaFinal.'.'.$extension;
    }
}
