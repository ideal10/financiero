<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;

/**
 * El árbol de la inversión de la liquidación, armado como el de la ejecución
 * presupuestal por dependencia (presupuesto/reportes/ejecuciones/gastos,
 * getCuentasGastosInversion() y filtrarInversion() de la legacy): encima de
 * los rubros de cada indicador van su sector, programa, subprograma, producto
 * e indicador, con los códigos con puntos de ese reporte ("17", "17.02",
 * "17.02.1100", "17.02.1100.010", "17.02.1100.010.00") y la suma de los
 * rubros que tienen debajo.
 *
 * Sigue los parámetros del rubro de inversión (`ccpet_parametros_rubro`, ver
 * CatalogoRubros): con el subprograma apagado no va el nivel de subprograma
 * y su tramo no entra en los códigos del producto y del indicador, para que
 * cada código del árbol sea el comienzo del código de sus rubros.
 *
 * Diferencias deliberadas con el reporte por dependencia:
 * - el subprograma suma solo los rubros de su programa que tiene debajo (en
 *   el reporte, igual, porque cada programa tiene un subprograma);
 * - un rubro cuyo indicador no está en el catálogo vigente no se pierde: sus
 *   niveles salen con el código y sin nombre. Uno sin indicador va sin
 *   niveles, antes que los demás;
 * - los niveles se llaman "Sector:", "Programa:", "Subprograma:",
 *   "Producto:" e "Indicador:" (el reporte los escribía en minúscula).
 */
final readonly class ArbolInversion
{
    /**
     * @param  array<string, string>  $sectores  por código de 2 dígitos
     * @param  array<string, array{nombre: string, subprograma: string, nombre_subprograma: string}>  $programas  por código de 4 dígitos
     * @param  array<string, string>  $productos  por código de 7 dígitos
     * @param  array<string, string>  $indicadores  por código de 9 dígitos
     * @param  bool  $conSubprograma  el parámetro `subprograma` del rubro de inversión
     */
    public function __construct(
        private array $sectores = [],
        private array $programas = [],
        private array $productos = [],
        private array $indicadores = [],
        private bool $conSubprograma = true,
    ) {
    }

    /**
     * Los catálogos de la versión vigente de una base y su parámetro del
     * subprograma.
     */
    public static function desde(Connection $db, CatalogoRubros $rubros): self
    {
        $vigente = fn (string $tabla) => $db->table($tabla)->where('version', $db->table($tabla)->max('version'));
        $sectores = [];
        foreach ($vigente('ccpetsectores')->orderBy('id')->get(['codigo', 'nombre']) as $fila) {
            $sectores[(string) $fila->codigo] ??= (string) $fila->nombre;
        }
        $programas = [];
        foreach ($vigente('ccpetprogramas')->orderBy('id')->get(['codigo', 'nombre', 'codigo_subprograma', 'nombre_subprograma']) as $fila) {
            $programas[(string) $fila->codigo] ??= ['nombre' => (string) $fila->nombre, 'subprograma' => (string) $fila->codigo_subprograma, 'nombre_subprograma' => (string) $fila->nombre_subprograma];
        }
        $productos = [];
        $indicadores = [];
        foreach ($vigente('ccpetproductos')->orderBy('id')->get(['cod_producto', 'producto', 'codigo_indicador', 'indicador_producto']) as $fila) {
            $productos[(string) $fila->cod_producto] ??= (string) $fila->producto;
            $indicadores[(string) $fila->codigo_indicador] ??= (string) $fila->indicador_producto;
        }

        return new self($sectores, $programas, $productos, $indicadores, $rubros->usaSubprograma());
    }

    /**
     * Las filas de la inversión de una dependencia: los niveles de cada
     * indicador (agrupaciones con su suma) y sus rubros, en el orden del
     * indicador y luego en el de llegada. La profundidad del sector es 0 y
     * la del rubro, el número de niveles que tiene encima.
     *
     * @param  list<array{indicador: string, rubro: string, nombre: string, valor: float}>  $rubros
     * @return list<array{tipo: string, rubro: string, nombre: string, valor: float, profundidad: int}>
     */
    public function filas(array $rubros): array
    {
        $ordenados = array_keys($rubros);
        usort($ordenados, fn (int $a, int $b): int => [$rubros[$a]['indicador'], $a] <=> [$rubros[$b]['indicador'], $b]);

        /** @var array<string, int> $posiciones */
        $posiciones = [];
        $filas = [];
        foreach ($ordenados as $indice) {
            $rubro = $rubros[$indice];
            $niveles = $this->niveles($rubro['indicador']);
            foreach ($niveles as $profundidad => [$codigo, $nombre]) {
                if (! isset($posiciones[$codigo])) {
                    $posiciones[$codigo] = count($filas);
                    $filas[] = ['tipo' => LiquidacionPresupuesto::AGRUPACION, 'rubro' => $codigo, 'nombre' => $nombre, 'valor' => 0.0, 'profundidad' => $profundidad];
                }
                $filas[$posiciones[$codigo]]['valor'] = round($filas[$posiciones[$codigo]]['valor'] + $rubro['valor'], 2);
            }
            $filas[] = ['tipo' => LiquidacionPresupuesto::RUBRO, 'rubro' => $rubro['rubro'], 'nombre' => $rubro['nombre'], 'valor' => $rubro['valor'], 'profundidad' => count($niveles)];
        }

        return $filas;
    }

    /**
     * Los niveles de un indicador (sector, programa, subprograma, producto,
     * indicador), cada uno con su código con puntos y su nombre.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function niveles(string $indicador): array
    {
        if ($indicador === '') {
            return [];
        }
        $sector = substr($indicador, 0, 2);
        $programa = substr($indicador, 0, 4);
        $producto = substr($indicador, 0, 7);
        $datosPrograma = $this->programas[$programa] ?? null;
        $subprograma = $this->conSubprograma ? ($datosPrograma['subprograma'] ?? '') : '';

        $prefijo = $sector.'.'.substr($indicador, 2, 2);
        $niveles = [
            [$sector, 'Sector: '.($this->sectores[$sector] ?? '')],
            [$prefijo, 'Programa: '.($datosPrograma['nombre'] ?? '')],
        ];
        if ($subprograma !== '') {
            $prefijo .= '.'.$subprograma;
            $niveles[] = [$prefijo, 'Subprograma: '.($datosPrograma['nombre_subprograma'] ?? '')];
        }
        if (strlen($indicador) > 4) {
            $prefijo .= '.'.substr($indicador, 4, 3);
            $niveles[] = [$prefijo, 'Producto: '.($this->productos[$producto] ?? '')];
        }
        if (strlen($indicador) > 7) {
            $niveles[] = [$prefijo.'.'.substr($indicador, 7, 2), 'Indicador: '.($this->indicadores[$indicador] ?? '')];
        }

        return array_map(fn (array $nivel): array => [$nivel[0], rtrim($nivel[1])], $niveles);
    }
}
