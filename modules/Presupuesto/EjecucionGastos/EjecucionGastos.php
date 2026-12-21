<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * La ejecución presupuestal de gastos de un rango de fechas: las filas de
 * funcionamiento (con deuda y 2.4) y de inversión (ver ArbolEjecucionGastos)
 * y sus totales, como los tres renglones de total de la legacy (gastos,
 * funcionamiento y servicio de la deuda, inversión). `sinLeer` son las bases
 * de la red que no se pudieron abrir.
 */
final readonly class EjecucionGastos implements ReporteEjecucion
{
    public const string TITULO = 'Ejecución presupuestal de gastos - General';

    /**
     * @param  list<FilaEjecucion>  $funcionamiento
     * @param  list<FilaEjecucion>  $inversion
     * @param  list<string>  $sinLeer
     */
    public function __construct(
        public FiltrosEjecucion $filtros,
        public array $funcionamiento,
        public array $inversion,
        public array $sinLeer = [],
    ) {
    }

    public function titulo(): string
    {
        return self::TITULO;
    }

    /**
     * @return list<FilaEjecucion>
     */
    public function filas(): array
    {
        return [...$this->funcionamiento, ...$this->inversion];
    }

    public function totalFuncionamiento(): ValoresEjecucion
    {
        return self::sumaRubros($this->funcionamiento);
    }

    public function totalInversion(): ValoresEjecucion
    {
        return self::sumaRubros($this->inversion);
    }

    public function total(): ValoresEjecucion
    {
        return $this->totalFuncionamiento()->mas($this->totalInversion());
    }

    /**
     * Los renglones de total, en el orden de la legacy (solo los que tienen filas).
     *
     * @return non-empty-list<array{nombre: string, valores: ValoresEjecucion}>
     */
    public function totales(): array
    {
        $totales = [['nombre' => 'Total gastos', 'valores' => $this->total()]];
        if ($this->funcionamiento !== []) {
            $totales[] = ['nombre' => 'Total gastos de funcionamiento, servicio de la deuda', 'valores' => $this->totalFuncionamiento()];
        }
        if ($this->inversion !== []) {
            $totales[] = ['nombre' => 'Total gastos de inversión', 'valores' => $this->totalInversion()];
        }

        return $totales;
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
     * @param  array<string, string>  $nombres  el texto de cada filtro elegido (`unidad`, `seccion`, `vigencia_gasto`, `tipo_gasto`, `clasificador`)
     */
    public function descripcionFiltros(array $nombres = []): string
    {
        $filtros = $this->filtros;
        $partes = [];
        foreach (['unidad' => 'Sección presupuestal', 'seccion' => 'Dependencia', 'vigencia_gasto' => 'Vigencia del gasto', 'tipo_gasto' => 'Tipo', 'clasificador' => 'Clasificador'] as $campo => $etiqueta) {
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

        return $partes === [] ? 'Sin filtros' : implode(' · ', $partes);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'ejecucion-gastos-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }

    /**
     * @return list<string>
     */
    public function basesSinLeer(): array
    {
        return $this->sinLeer;
    }

    /**
     * @param  list<FilaEjecucion>  $filas
     */
    private static function sumaRubros(array $filas): ValoresEjecucion
    {
        $suma = new ValoresEjecucion();
        foreach ($filas as $fila) {
            if ($fila->esRubro()) {
                $suma = $suma->mas($fila->valores);
            }
        }

        return $suma;
    }
}
