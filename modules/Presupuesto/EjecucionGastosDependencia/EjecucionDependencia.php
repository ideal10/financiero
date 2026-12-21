<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * La ejecución de gastos por dependencia ya armada: las bases de la red,
 * cada una con sus dependencias activas y las filas de cada dependencia, y
 * los totales generales. Las bases que no se pudieron abrir quedan en
 * `sinLeer`.
 */
final readonly class EjecucionDependencia
{
    public const string TITULO = 'Ejecución presupuestal de gastos por dependencia';

    /**
     * @param  list<BaseEjecucion>  $bases
     * @param  list<string>  $sinLeer
     */
    public function __construct(public FiltrosDependencia $filtros, public array $bases, public array $sinLeer = [])
    {
    }

    /**
     * @return array{gastos: ValoresDependencia, funcionamiento: ValoresDependencia, inversion: ValoresDependencia}
     */
    public function totales(): array
    {
        return self::sumar(array_map(fn (BaseEjecucion $base): array => $base->totales(), $this->bases));
    }

    /**
     * Los sectores de inversión de todas las bases leídas, con el
     * definitivo, los compromisos, las obligaciones y los pagos del
     * periodo, para las gráficas de inversión.
     *
     * Diferencias deliberadas: la legacy graficaba solo los sectores de la
     * primera base y con los compromisos sin restar sus liberaciones; aquí
     * van todas las bases y los compromisos netos, los mismos de la tabla.
     *
     * @return list<array{codigo: string, nombre: string, definitivo: float, compromisos: float, obligacion: float, pagos: float}>
     */
    public function sectores(): array
    {
        /** @var array<string, array{nombre: string, valores: ValoresDependencia}> $sectores */
        $sectores = [];
        foreach ($this->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                foreach ($dependencia->sectores() as $codigo => $sector) {
                    $codigo = (string) $codigo;
                    $sectores[$codigo] = isset($sectores[$codigo])
                        ? ['nombre' => $sectores[$codigo]['nombre'], 'valores' => $sectores[$codigo]['valores']->mas($sector['valores'])]
                        : $sector;
                }
            }
        }
        ksort($sectores, SORT_STRING);
        $lista = [];
        foreach ($sectores as $codigo => $sector) {
            $pantalla = $sector['valores']->pantalla();
            $lista[] = [
                'codigo' => (string) $codigo,
                'nombre' => preg_replace('/^Sector: /', '', $sector['nombre']) ?? $sector['nombre'],
                'definitivo' => $pantalla['definitivo'],
                'compromisos' => $pantalla['compromisos'],
                'obligacion' => $pantalla['obligacion'],
                'pagos' => $pantalla['pagos'],
            ];
        }

        return $lista;
    }

    /**
     * Cuántos rubros van en amarillo.
     */
    public function alertas(): int
    {
        $alertas = 0;
        foreach ($this->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                foreach ($dependencia->filas as $fila) {
                    if ($fila->esRubro() && $fila->valores->alerta()) {
                        $alertas++;
                    }
                }
            }
        }

        return $alertas;
    }

    /**
     * Los filtros como los encabezados del Excel legacy (Fecha, Situación,
     * Secciones, Dependencias, Vigencias del gasto, Tipos, Clasificadores),
     * más los demás que se hayan usado. Las secciones y dependencias van con
     * su nombre cuando se leyeron.
     *
     * @return array<string, string>
     */
    public function descripcionFiltros(): array
    {
        $f = $this->filtros;
        $fecha = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));
        $nombresBases = [];
        $nombresDependencias = [];
        foreach ($this->bases as $base) {
            $nombresBases[$base->codigo] = $base->codigo.' - '.$base->nombre;
            foreach ($base->dependencias as $dependencia) {
                $nombresDependencias[$dependencia->codigo] = $dependencia->codigo.' - '.$dependencia->nombre;
            }
        }
        $lista = static fn (array $codigos, array $nombres = [], string $vacio = 'Todo'): string => $codigos === []
            ? $vacio
            : implode(', ', array_map(fn (string $codigo): string => $nombres[$codigo] ?? $codigo, $codigos));
        $descripcion = [
            'Fecha' => 'Desde '.$fecha($f->fechaInicial).' hasta '.$fecha($f->fechaFinal),
            'Situación' => $f->medioPago === '' ? 'Todo' : $f->medioPago,
            'Secciones' => $lista($f->secciones, $nombresBases),
            'Dependencias' => $lista($f->dependencias, $nombresDependencias),
            'Vigencias del gasto' => $lista($f->vigenciasGasto),
            'Tipos' => $lista($f->tipos),
            'Clasificadores' => $lista($f->clasificadores, [], 'Ninguno'),
        ];
        foreach (['Sectores' => $f->sectores, 'Programas' => $f->programas, 'Productos' => $f->productos, 'Indicadores' => $f->indicadores, 'Metas' => $f->metas, 'Fuentes' => $f->fuentes] as $nombre => $codigos) {
            if ($codigos !== []) {
                $descripcion[$nombre] = $lista($codigos);
            }
        }
        if ($f->cuentaInicial !== '' && $f->cuentaFinal !== '') {
            $descripcion['Rubros'] = $f->cuentaInicial.' a '.$f->cuentaFinal;
        }

        return $descripcion;
    }

    /**
     * El nombre del PDF o del Excel: `ejecucion_gastos_dependencia_<desde>_<hasta>`.
     */
    public function nombreArchivo(string $extension, string $tipo = ''): string
    {
        return 'ejecucion_gastos_dependencia'.($tipo === '' ? '' : '_'.$tipo).'_'.$this->filtros->fechaInicial.'_'.$this->filtros->fechaFinal.'.'.$extension;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'bases' => array_map(fn (BaseEjecucion $base): array => $base->toArray(), $this->bases),
            'totales' => self::pantallaDe($this->totales()),
            'sectores' => $this->sectores(),
            'alertas' => $this->alertas(),
            'sin_leer' => $this->sinLeer,
        ];
    }

    /**
     * @param  list<array{gastos: ValoresDependencia, funcionamiento: ValoresDependencia, inversion: ValoresDependencia}>  $partes
     * @return array{gastos: ValoresDependencia, funcionamiento: ValoresDependencia, inversion: ValoresDependencia}
     */
    public static function sumar(array $partes): array
    {
        $totales = ['gastos' => ValoresDependencia::vacios(), RubroDependencia::FUNCIONAMIENTO => ValoresDependencia::vacios(), RubroDependencia::INVERSION => ValoresDependencia::vacios()];
        foreach ($partes as $parte) {
            foreach ($parte as $clave => $valores) {
                $totales[$clave] = $totales[$clave]->mas($valores);
            }
        }

        return $totales;
    }

    /**
     * @param  array<string, ValoresDependencia>  $totales
     * @return array<string, array<string, float>>
     */
    public static function pantallaDe(array $totales): array
    {
        return array_map(fn (ValoresDependencia $valores): array => $valores->pantalla(), $totales);
    }
}
