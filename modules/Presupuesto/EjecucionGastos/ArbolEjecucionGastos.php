<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Arma las filas de la ejecución de gastos con los movimientos ya sumados,
 * como cuentasMayoresAux() de la pantalla legacy:
 * - funcionamiento (y deuda y 2.4): un rubro por cuenta, fuente, dependencia,
 *   vigencia del gasto y medio de pago, con sus cuentas mayores encima,
 *   ordenadas como el sort() de la legacy (por cuenta, y en la misma cuenta
 *   por fuente, dependencia, vigencia y medio);
 * - inversión: un rubro por programático, BPIN, fuente, dependencia,
 *   vigencia del gasto y medio de pago, debajo de su sector, programa,
 *   subprograma (el del proyecto), producto y programático.
 *
 * Diferencias deliberadas con la legacy (ver docs/es/presupuesto/ejecucion-gastos-general.md):
 * - cada mayor es la suma de los rubros que tiene debajo. La legacy sumaba
 *   cada arreglo por prefijo, así que un movimiento sin rubro (un CDP o un
 *   pago sin presupuesto, una adición a un BPIN con otro programático, un
 *   egreso de nómina sin BPIN) quedaba en los mayores y no en el detalle ni
 *   en el total de inversión; ahora tiene su rubro. Y el subprograma sumaba
 *   todo el programa;
 * - la inversión va en el orden del programático; la legacy la dejaba en el
 *   orden en que aparecían los proyectos;
 * - el rubro lleva la base: dos bases con la misma llave no se juntan (la
 *   legacy dejaba solo la primera).
 * Un rubro sale cuando tiene presupuesto (aunque sea cero, como la legacy) o
 * un valor de ejecución distinto de cero.
 */
final readonly class ArbolEjecucionGastos
{
    private const array PRESUPUESTO = ['inicial', 'adicion', 'reduccion', 'credito', 'contracredito'];

    /** El código del subprograma de un rubro sin subprograma (ningún subprograma CCPET es 0000). */
    public const string SIN_SUBPROGRAMA = '0000';

    /**
     * @param  array<string, string>  $unidades  nombre de cada base por código
     * @param  bool  $conSinSubprograma  un rubro de inversión sin subprograma (su BPIN no está en el banco y ningún proyecto tiene su programático) cuelga de un subprograma "sin subprograma" en vez de pasar del programa al producto; la ejecución de inversión lo pide para que el corte por subprograma no lo pierda
     */
    public function __construct(private CatalogoEjecucion $catalogo, private array $unidades = [], private bool $conSinSubprograma = false)
    {
    }

    /**
     * @param  iterable<Movimiento>  $movimientos
     * @return array{funcionamiento: list<FilaEjecucion>, inversion: list<FilaEjecucion>}
     */
    public function construir(iterable $movimientos): array
    {
        /** @var array<string, array{movimiento: Movimiento, valores: ValoresEjecucion}> $rubros */
        $rubros = [];
        foreach ($movimientos as $movimiento) {
            if ($movimiento->valor == 0.0 && ! in_array($movimiento->columna, self::PRESUPUESTO, true)) {
                continue;
            }
            $llave = $movimiento->llave();
            $rubros[$llave] ??= ['movimiento' => $movimiento, 'valores' => new ValoresEjecucion()];
            $rubros[$llave]['valores'] = $rubros[$llave]['valores']->con($movimiento->columna, $movimiento->valor);
        }

        $funcionamiento = array_filter($rubros, fn (array $rubro): bool => $rubro['movimiento']->clase === Movimiento::FUNCIONAMIENTO);
        $inversion = array_filter($rubros, fn (array $rubro): bool => $rubro['movimiento']->clase === Movimiento::INVERSION);

        return [
            'funcionamiento' => $this->funcionamiento(array_values($funcionamiento)),
            'inversion' => $this->inversion(array_values($inversion)),
        ];
    }

    /**
     * @param  list<array{movimiento: Movimiento, valores: ValoresEjecucion}>  $rubros
     * @return list<FilaEjecucion>
     */
    private function funcionamiento(array $rubros): array
    {
        /** @var array<string, ValoresEjecucion> $mayores */
        $mayores = [];
        $filas = [];
        foreach ($rubros as ['movimiento' => $movimiento, 'valores' => $valores]) {
            foreach ($this->catalogo->mayoresDe($movimiento->cuenta) as $mayor) {
                $mayores[$mayor] = isset($mayores[$mayor]) ? $mayores[$mayor]->mas($valores) : $valores;
            }
            $filas[] = $this->rubro($movimiento, $valores, $movimiento->cuenta, $this->catalogo->nombreCuenta($movimiento->cuenta), self::profundidadCuenta($movimiento->cuenta), FilaEjecucion::CUENTA);
        }
        foreach ($mayores as $cuenta => $valores) {
            $cuenta = (string) $cuenta;
            $filas[] = new FilaEjecucion(Movimiento::FUNCIONAMIENTO, FilaEjecucion::MAYOR, FilaEjecucion::CUENTA, self::profundidadCuenta($cuenta), $cuenta, $this->catalogo->nombreCuenta($cuenta), $valores);
        }

        $orden = static fn (FilaEjecucion $fila): string => implode(',', [$fila->codigo, $fila->nombre, $fila->tipo, $fila->fuente, $fila->seccion, $fila->vigenciaGasto, $fila->medioPago, $fila->unidad]);
        usort($filas, static fn (FilaEjecucion $a, FilaEjecucion $b): int => strcmp($orden($a), $orden($b)));

        return $filas;
    }

    /**
     * @param  list<array{movimiento: Movimiento, valores: ValoresEjecucion}>  $rubros
     * @return list<FilaEjecucion>
     */
    private function inversion(array $rubros): array
    {
        $ordenados = [];
        foreach ($rubros as $rubro) {
            $movimiento = $rubro['movimiento'];
            $programatico = $movimiento->programatico;
            $subprograma = $this->catalogo->subprogramaDe($movimiento->bpim, $programatico);
            if ($subprograma === '' && $this->conSinSubprograma && $programatico !== '') {
                $subprograma = self::SIN_SUBPROGRAMA;
            }
            $niveles = [
                [FilaEjecucion::SECTOR, substr($programatico, 0, 2), substr($programatico, 0, 2)],
                [FilaEjecucion::PROGRAMA, substr($programatico, 0, 4), substr($programatico, 0, 4)],
                // La legacy muestra el subprograma pegado a su programa (`1206` + `0800`).
                [FilaEjecucion::SUBPROGRAMA, $subprograma === '' ? '' : substr($programatico, 0, 4).$subprograma, $subprograma],
                [FilaEjecucion::PRODUCTO, substr($programatico, 0, 7), substr($programatico, 0, 7)],
                [FilaEjecucion::PROGRAMATICO, $programatico, $programatico],
            ];
            $ruta = array_values(array_filter($niveles, fn (array $nivel): bool => $nivel[1] !== ''));
            $orden = array_merge(array_map(fn (array $paso): string => $paso[1], $ruta), [$movimiento->bpim, $movimiento->fuente, $movimiento->seccion, $movimiento->vigenciaGasto, $movimiento->medioPago, $movimiento->unidad]);
            $ordenados[] = ['orden' => $orden, 'ruta' => $ruta] + $rubro;
        }
        usort($ordenados, static function (array $a, array $b): int {
            foreach ($a['orden'] as $i => $parte) {
                $diferencia = strcmp($parte, $b['orden'][$i] ?? '');
                if ($diferencia !== 0) {
                    return $diferencia;
                }
            }

            return 0;
        });

        /** @var array<string, array{nivel: string, codigo: string, clave: string, profundidad: int, valores: ValoresEjecucion}> $mayores */
        $mayores = [];
        $filas = [];
        foreach ($ordenados as ['ruta' => $ruta, 'movimiento' => $movimiento, 'valores' => $valores]) {
            $camino = '';
            foreach ($ruta as $profundidad => [$nivel, $codigo, $clave]) {
                $camino .= '/'.$codigo;
                if (! isset($mayores[$camino])) {
                    $mayores[$camino] = ['nivel' => $nivel, 'codigo' => $codigo, 'clave' => $clave, 'profundidad' => $profundidad, 'valores' => new ValoresEjecucion()];
                    $filas[] = $camino;
                }
                $mayores[$camino]['valores'] = $mayores[$camino]['valores']->mas($valores);
            }
            $filas[] = $this->rubro(
                $movimiento,
                $valores,
                trim($movimiento->programatico.'-'.$movimiento->bpim, '-'),
                'Proyecto: '.($this->catalogo->nombreProyecto($movimiento->bpim) ?: ($movimiento->bpim === '' ? 'sin BPIN' : 'no está en el banco de proyectos')),
                count($ruta),
                FilaEjecucion::PROYECTO,
            );
        }

        return array_map(fn (FilaEjecucion|string $fila): FilaEjecucion => $fila instanceof FilaEjecucion ? $fila : $this->mayorInversion($mayores[$fila]), $filas);
    }

    /**
     * @param  array{nivel: string, codigo: string, clave: string, profundidad: int, valores: ValoresEjecucion}  $mayor
     */
    private function mayorInversion(array $mayor): FilaEjecucion
    {
        [$etiqueta, $nombres] = match ($mayor['nivel']) {
            FilaEjecucion::SECTOR => ['Sector', $this->catalogo->sectores],
            FilaEjecucion::PROGRAMA => ['Programa', $this->catalogo->programas],
            FilaEjecucion::SUBPROGRAMA => ['Subprograma', [self::SIN_SUBPROGRAMA => 'sin subprograma'] + $this->catalogo->subprogramas],
            FilaEjecucion::PRODUCTO => ['Producto', $this->catalogo->productos],
            default => ['Programático', $this->catalogo->programaticos],
        };

        return new FilaEjecucion(
            Movimiento::INVERSION,
            FilaEjecucion::MAYOR,
            $mayor['nivel'],
            $mayor['profundidad'],
            $mayor['codigo'],
            $etiqueta.': '.mb_strtolower($nombres[$mayor['clave']] ?? ''),
            $mayor['valores'],
        );
    }

    private function rubro(Movimiento $movimiento, ValoresEjecucion $valores, string $codigo, string $nombre, int $profundidad, string $nivel): FilaEjecucion
    {
        return new FilaEjecucion(
            $movimiento->clase,
            FilaEjecucion::RUBRO,
            $nivel,
            $profundidad,
            $codigo,
            $nombre,
            $valores,
            $movimiento->fuente,
            $this->catalogo->nombreFuente($movimiento->fuente),
            $movimiento->seccion,
            $movimiento->vigenciaGasto,
            $movimiento->medioPago,
            $movimiento->unidad,
            $this->unidades[$movimiento->unidad] ?? '',
            $movimiento->cuenta,
            $movimiento->programatico,
            $movimiento->bpim,
        );
    }

    private static function profundidadCuenta(string $cuenta): int
    {
        return substr_count($cuenta, '.') + (str_contains($cuenta, '-') ? 1 : 0);
    }
}
