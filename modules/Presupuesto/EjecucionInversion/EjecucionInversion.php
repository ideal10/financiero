<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionInversion;

use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\ReporteEjecucion;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * La ejecución presupuestal de inversión de un rango de fechas: el árbol
 * sector, programa, subprograma, producto, programático y proyecto, cortado
 * en el nivel elegido, y el total de inversión.
 *
 * Con un nivel, las filas de ese nivel pasan a ser rubros (tipo C, como la
 * legacy) y lo que tienen debajo no sale. Un rubro al que le falta ese nivel
 * (sin programático) sale como rubro donde está. El total es la suma de los
 * proyectos, así que no cambia con el nivel. La legacy, con el nivel
 * programático, mostraba igual los proyectos; ahora se corta en el
 * programático.
 */
final readonly class EjecucionInversion implements ReporteEjecucion
{
    public const string TITULO = 'Ejecución presupuestal de inversión';

    /** El nombre de cada nivel, para la lista de la pantalla y los encabezados. */
    public const array NOMBRES_NIVEL = [1 => 'Sector', 2 => 'Programa', 3 => 'Subprograma', 4 => 'Producto', 5 => 'Programático'];

    /**
     * @param  list<FilaEjecucion>  $filas  ya cortadas en el nivel
     * @param  list<string>  $sinLeer
     */
    public function __construct(
        public FiltrosInversion $filtros,
        public array $filas,
        public ValoresEjecucion $total,
        public array $sinLeer = [],
    ) {
    }

    /**
     * La ejecución con el árbol completo de inversión (ver ArbolEjecucionGastos).
     *
     * @param  list<FilaEjecucion>  $arbol
     * @param  list<string>  $sinLeer
     */
    public static function desde(FiltrosInversion $filtros, array $arbol, array $sinLeer = []): self
    {
        $total = new ValoresEjecucion();
        foreach ($arbol as $fila) {
            if ($fila->esRubro()) {
                $total = $total->mas($fila->valores);
            }
        }

        return new self($filtros, self::cortar($arbol, $filtros->nivel), $total, $sinLeer);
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
        return $this->filas;
    }

    /**
     * @return non-empty-list<array{nombre: string, valores: ValoresEjecucion}>
     */
    public function totales(): array
    {
        return [['nombre' => 'Total gastos de inversión', 'valores' => $this->total]];
    }

    public function rango(): string
    {
        $fecha = static fn (string $iso): string => implode('/', array_reverse(explode('-', $iso)));

        return $fecha($this->filtros->ejecucion->fechaInicial).' a '.$fecha($this->filtros->ejecucion->fechaFinal);
    }

    /**
     * Los filtros elegidos, para los encabezados; "Sin filtros" si no hay.
     *
     * @param  array<string, string>  $nombres  el texto de `unidad`, `seccion`, `vigencia_gasto` y `clasificador`
     */
    public function descripcionFiltros(array $nombres = []): string
    {
        $ejecucion = $this->filtros->ejecucion;
        $partes = [];
        foreach (['unidad' => 'Sección presupuestal', 'seccion' => 'Dependencia', 'vigencia_gasto' => 'Vigencia del gasto', 'clasificador' => 'Clasificador'] as $campo => $etiqueta) {
            $valor = $ejecucion->toArray()[$campo];
            if ($valor !== '') {
                $partes[] = $etiqueta.' '.($nombres[$campo] ?? $valor);
            }
        }
        if ($ejecucion->medioPago !== '') {
            $partes[] = $ejecucion->medioPago;
        }
        $listas = [
            ['Fuente', 'Fuentes', $ejecucion->fuentes],
            ['Sector', 'Sectores', $this->filtros->sectores],
            ['Programa', 'Programas', $this->filtros->programas],
            ['Subprograma', 'Subprogramas', $this->filtros->subprogramas],
            ['Producto', 'Productos', $this->filtros->productos],
        ];
        foreach ($listas as [$singular, $plural, $codigos]) {
            if ($codigos !== []) {
                $partes[] = (count($codigos) === 1 ? $singular : $plural).' '.implode(', ', $codigos);
            }
        }
        if ($this->filtros->nivel !== 0) {
            $partes[] = 'Hasta '.mb_strtolower(self::NOMBRES_NIVEL[$this->filtros->nivel]);
        }

        return $partes === [] ? 'Sin filtros' : implode(' · ', $partes);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'ejecucion-inversion-'.$this->filtros->ejecucion->fechaInicial.'-'.$this->filtros->ejecucion->fechaFinal.'.'.$extension;
    }

    /**
     * @return list<string>
     */
    public function basesSinLeer(): array
    {
        return $this->sinLeer;
    }

    /**
     * Corta el árbol (en el orden del programático, cada mayor antes de lo
     * que tiene debajo) en el nivel: las filas de ese nivel quedan como
     * rubros, las de debajo se quitan, y un rubro que no quedó debajo de
     * ninguna se deja.
     *
     * @param  list<FilaEjecucion>  $arbol
     * @return list<FilaEjecucion>
     */
    private static function cortar(array $arbol, int $nivel): array
    {
        if ($nivel === 0) {
            return $arbol;
        }
        $filas = [];
        $cortadaEn = null;
        foreach ($arbol as $fila) {
            if ($cortadaEn !== null && $fila->profundidad > $cortadaEn) {
                continue;
            }
            $cortadaEn = null;
            $rango = FiltrosInversion::rango($fila);
            if ($fila->esRubro() || $rango < $nivel) {
                $filas[] = $fila;
            } elseif ($rango === $nivel) {
                $filas[] = $fila->comoRubro();
                $cortadaEn = $fila->profundidad;
            }
        }

        return $filas;
    }
}
