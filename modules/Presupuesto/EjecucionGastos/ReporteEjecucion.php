<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Lo que el PDF y el Excel de una ejecución de gastos necesitan: el título,
 * las filas del árbol, los renglones de total (el primero es el total
 * general), el rango de fechas, los filtros elegidos, el nombre del archivo
 * y las bases que no se pudieron leer. Lo cumplen la ejecución general y la
 * de inversión.
 */
interface ReporteEjecucion
{
    public function titulo(): string;

    /**
     * @return list<FilaEjecucion>
     */
    public function filas(): array;

    /**
     * @return non-empty-list<array{nombre: string, valores: ValoresEjecucion}>
     */
    public function totales(): array;

    public function rango(): string;

    /**
     * @param  array<string, string>  $nombres  el texto de cada filtro elegido
     */
    public function descripcionFiltros(array $nombres = []): string;

    public function nombreArchivo(string $extension): string;

    /**
     * @return list<string>
     */
    public function basesSinLeer(): array;
}
