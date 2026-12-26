<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\LiquidacionPresupuesto\ArbolInversion;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * Arma las filas de una dependencia con sus rubros ya sumados, como el
 * árbol de la liquidación del presupuesto (LiquidacionPresupuestoQuery):
 * - funcionamiento: cada rubro debajo de sus cuentas mayores CCPET;
 * - inversión: cada rubro debajo de su sector, programa, subprograma,
 *   producto e indicador (ArbolInversion::niveles()), con sus códigos con
 *   puntos ("17", "17.02", "17.02.1100", "17.02.1100.010",
 *   "17.02.1100.010.00"); sin el subprograma si la parametrización lo apaga.
 *
 * El código y el nombre de cada rubro son los de CatalogoRubros::describir(),
 * según la parametrización del rubro (`ccpet_parametros_rubro`):
 * "2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF" con "Sueldo básico  -1.2.1.0.00-
 * Ingresos corrientes de Libre Destinación", o
 * "17.02.1100.017.00-2024506830009-17.2-1.2.4.3.03" con "<proyecto> -  Meta:
 * <meta> -1.2.4.3.03-<fuente>", y " / Sin situación de fondos" si es SSF.
 * Un rubro sin meta no toma la de su proyecto (la liquidación sí).
 *
 * Diferencias deliberadas, las mismas de la ejecución general (ver
 * docs/es/presupuesto/ejecucion-gastos-general.md): un rubro cuya cuenta o programático
 * no está en el catálogo vigente igual sale (la legacy lo sumaba en los
 * totales pero no lo mostraba); las filas van en el orden del código.
 */
final readonly class ArbolDependencia
{
    public function __construct(
        private CatalogoEjecucion $catalogo,
        private CatalogoRubros $rubros,
        private ArbolInversion $niveles,
    ) {
    }

    /**
     * @param  list<array{rubro: RubroDependencia, valores: ValoresDependencia}>  $rubros
     * @return list<FilaDependencia>
     */
    public function construir(array $rubros): array
    {
        $funcionamiento = array_values(array_filter($rubros, fn (array $rubro): bool => $rubro['rubro']->clase === RubroDependencia::FUNCIONAMIENTO));
        $inversion = array_values(array_filter($rubros, fn (array $rubro): bool => $rubro['rubro']->clase === RubroDependencia::INVERSION));

        return [...$this->funcionamiento($funcionamiento), ...$this->inversion($inversion)];
    }

    /**
     * @param  list<array{rubro: RubroDependencia, valores: ValoresDependencia}>  $rubros
     * @return list<FilaDependencia>
     */
    private function funcionamiento(array $rubros): array
    {
        /** @var array<string, ValoresDependencia> $mayores */
        $mayores = [];
        $filas = [];
        foreach ($rubros as ['rubro' => $rubro, 'valores' => $valores]) {
            foreach ($this->catalogo->mayoresDe($rubro->cuenta) as $mayor) {
                $mayores[$mayor] = isset($mayores[$mayor]) ? $mayores[$mayor]->mas($valores) : $valores;
            }
            $filas[] = $this->rubro($rubro, $valores, self::profundidadCuenta($rubro->cuenta), FilaDependencia::CUENTA);
        }
        foreach ($mayores as $cuenta => $valores) {
            $cuenta = (string) $cuenta;
            $filas[] = new FilaDependencia(RubroDependencia::FUNCIONAMIENTO, FilaDependencia::MAYOR, FilaDependencia::CUENTA, self::profundidadCuenta($cuenta), $cuenta, $this->catalogo->nombreCuenta($cuenta), $valores);
        }
        $orden = static fn (FilaDependencia $fila): string => implode(',', [$fila->rubro->cuenta ?? $fila->codigo, $fila->tipo, $fila->rubro?->fuente, $fila->rubro?->vigenciaGasto, $fila->rubro?->medioPago]);
        usort($filas, static fn (FilaDependencia $a, FilaDependencia $b): int => strcmp($orden($a), $orden($b)));

        return $filas;
    }

    /**
     * @param  list<array{rubro: RubroDependencia, valores: ValoresDependencia}>  $rubros
     * @return list<FilaDependencia>
     */
    private function inversion(array $rubros): array
    {
        $orden = static fn (RubroDependencia $r): array => [$r->programatico, $r->bpim, $r->meta, $r->fuente, $r->vigenciaGasto, $r->medioPago];
        usort($rubros, static fn (array $a, array $b): int => $orden($a['rubro']) <=> $orden($b['rubro']));

        /** @var array<string, int> $posiciones */
        $posiciones = [];
        /** @var list<FilaDependencia|array{nivel: string, codigo: string, nombre: string, profundidad: int, valores: ValoresDependencia}> $filas */
        $filas = [];
        foreach ($rubros as ['rubro' => $rubro, 'valores' => $valores]) {
            $niveles = $this->niveles->niveles($rubro->programatico);
            foreach ($niveles as $profundidad => [$codigo, $nombre]) {
                if (! isset($posiciones[$codigo])) {
                    $posiciones[$codigo] = count($filas);
                    $filas[] = ['nivel' => self::nivelDe($nombre), 'codigo' => $codigo, 'nombre' => $nombre, 'profundidad' => $profundidad, 'valores' => ValoresDependencia::vacios()];
                }
                $filas[$posiciones[$codigo]]['valores'] = $filas[$posiciones[$codigo]]['valores']->mas($valores);
            }
            $filas[] = $this->rubro($rubro, $valores, count($niveles), FilaDependencia::PROYECTO);
        }

        return array_map(
            fn (FilaDependencia|array $fila): FilaDependencia => $fila instanceof FilaDependencia ? $fila
                : new FilaDependencia(RubroDependencia::INVERSION, FilaDependencia::MAYOR, $fila['nivel'], $fila['profundidad'], $fila['codigo'], $fila['nombre'], $fila['valores']),
            $filas,
        );
    }

    /** El nivel de una agrupación de ArbolInversion por su etiqueta ("Sector: …"). */
    private static function nivelDe(string $nombre): string
    {
        return match (strstr($nombre, ':', true)) {
            'Sector' => FilaDependencia::SECTOR,
            'Programa' => FilaDependencia::PROGRAMA,
            'Subprograma' => FilaDependencia::SUBPROGRAMA,
            'Producto' => FilaDependencia::PRODUCTO,
            default => FilaDependencia::PROGRAMATICO,
        };
    }

    /**
     * Un rubro con el código y el nombre de CatalogoRubros::describir(). Un
     * rubro de inversión sin BPIN o sin programático (que describir() no
     * reconoce como inversión) lleva su código completo y el nombre del
     * proyecto con la fuente.
     */
    public function describir(RubroDependencia $rubro): FilaDependencia
    {
        return $rubro->clase === RubroDependencia::FUNCIONAMIENTO
            ? $this->rubro($rubro, ValoresDependencia::vacios(), self::profundidadCuenta($rubro->cuenta), FilaDependencia::CUENTA)
            : $this->rubro($rubro, ValoresDependencia::vacios(), count($this->niveles->niveles($rubro->programatico)), FilaDependencia::PROYECTO);
    }

    /**
     * Las cuentas mayores o los niveles del programático que un rubro tiene
     * encima, del más general al más específico: el código y el nombre.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function mayores(RubroDependencia $rubro): array
    {
        return $rubro->clase === RubroDependencia::FUNCIONAMIENTO
            ? array_map(fn (string $mayor): array => [$mayor, $this->catalogo->nombreCuenta($mayor)], $this->catalogo->mayoresDe($rubro->cuenta))
            : $this->niveles->niveles($rubro->programatico);
    }

    private function rubro(RubroDependencia $rubro, ValoresDependencia $valores, int $profundidad, string $nivel): FilaDependencia
    {
        $nombreFuente = $this->catalogo->nombreFuente($rubro->fuente);
        $inversion = $rubro->clase === RubroDependencia::INVERSION;
        if ($inversion && ($rubro->bpim === '' || $rubro->programatico === '')) {
            $codigo = $rubro->original();
            $nombre = ($this->catalogo->nombreProyecto($rubro->bpim) ?: 'Proyecto sin BPIN').' -'.$rubro->fuente.'-'.$nombreFuente;
        } else {
            $linea = $this->rubros->describir(new LineaModificacion(
                $rubro->dependencia,
                LineaModificacion::GASTO,
                '',
                $rubro->dependencia,
                $rubro->vigenciaGasto,
                $rubro->medioPago,
                $inversion ? '' : $rubro->cuenta,
                $rubro->fuente,
                $inversion ? $rubro->bpim : '',
                $inversion ? $rubro->programatico : '',
                $rubro->meta,
                0.0,
            ), metaDelProyecto: false);
            $codigo = $linea->nombre('rubro');
            $nombre = $linea->nombre('nombre_rubro');
        }

        return new FilaDependencia($rubro->clase, FilaDependencia::RUBRO, $nivel, $profundidad, $codigo, $nombre, $valores, $rubro, $nombreFuente);
    }

    private static function profundidadCuenta(string $cuenta): int
    {
        return substr_count($cuenta, '.') + (str_contains($cuenta, '-') ? 1 : 0);
    }
}
