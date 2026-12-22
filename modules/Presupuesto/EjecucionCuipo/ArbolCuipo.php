<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Arma las filas de la ejecución CUIPO de inversión a partir de los
 * movimientos separados por cuenta y CPC (EjecucionGastosQuery::leer() con
 * `porCuenta`).
 * - Por proyecto: cada proyecto (programático, BPIN, fuente, dependencia,
 *   vigencia del gasto, medio y base) con su presupuesto; debajo, su
 *   ejecución por cuenta CCPET.
 * - Por cuenta: los mayores desde la 2.3 y las cuentas; debajo de cada
 *   cuenta, los proyectos que la ejecutaron.
 * Lo ejecutado se abre por CPC solo cuando tiene más de uno; si es uno, va
 * en la misma fila. Lo que se ejecutó sin CPC cuenta como uno más.
 */
final readonly class ArbolCuipo
{
    private const string INVERSION = '2.3';

    /**
     * @param  array<string, string>  $nombresCpc
     */
    public function __construct(private CatalogoEjecucion $catalogo, private array $nombresCpc = [])
    {
    }

    /**
     * @param  iterable<Movimiento>  $movimientos  de inversión
     * @return array{filas: list<FilaCuipo>, total: ValoresEjecucion}
     */
    public function construir(iterable $movimientos, string $agrupar = FiltrosCuipo::POR_PROYECTO): array
    {
        $total = new ValoresEjecucion();
        /** @var array<string, array{movimiento: Movimiento, valores: ValoresEjecucion}> $proyectos */
        $proyectos = [];
        /** @var array<string, array<string, array<string, ValoresEjecucion>>> $ejecucion por proyecto, cuenta y CPC */
        $ejecucion = [];
        foreach ($movimientos as $movimiento) {
            $esEjecucion = in_array($movimiento->columna, ['cdp', 'rp', 'cxp', 'egreso'], true);
            if ($esEjecucion && $movimiento->valor == 0.0) {
                continue;
            }
            $llave = self::llaveProyecto($movimiento);
            $total = $total->con($movimiento->columna, $movimiento->valor);
            $proyectos[$llave] ??= ['movimiento' => $movimiento, 'valores' => new ValoresEjecucion()];
            $proyectos[$llave]['valores'] = $proyectos[$llave]['valores']->con($movimiento->columna, $movimiento->valor);
            if ($esEjecucion) {
                $ejecucion[$llave][$movimiento->cuenta][$movimiento->cpc] = ($ejecucion[$llave][$movimiento->cuenta][$movimiento->cpc] ?? new ValoresEjecucion())
                    ->con($movimiento->columna, $movimiento->valor);
            }
        }
        ksort($proyectos, SORT_STRING);

        return [
            'filas' => $agrupar === FiltrosCuipo::POR_CUENTA ? $this->porCuenta($proyectos, $ejecucion, $total) : $this->porProyecto($proyectos, $ejecucion),
            'total' => $total,
        ];
    }

    /**
     * @param  array<string, array{movimiento: Movimiento, valores: ValoresEjecucion}>  $proyectos
     * @param  array<string, array<string, array<string, ValoresEjecucion>>>  $ejecucion
     * @return list<FilaCuipo>
     */
    private function porProyecto(array $proyectos, array $ejecucion): array
    {
        $filas = [];
        foreach ($proyectos as $llave => ['movimiento' => $proyecto, 'valores' => $valores]) {
            $filas[] = $this->fila(FilaCuipo::PROYECTO, 0, $valores, $proyecto, conPresupuesto: true);
            $cuentas = $ejecucion[$llave] ?? [];
            ksort($cuentas, SORT_STRING);
            foreach ($cuentas as $cuenta => $porCpc) {
                array_push($filas, ...$this->conCpc(FilaCuipo::CUENTA, 1, $porCpc, $proyecto, (string) $cuenta));
            }
        }

        return $filas;
    }

    /**
     * La 2.3 lleva el presupuesto: todo el de inversión es suyo, aunque no se
     * sepa de qué cuenta de detalle.
     *
     * @param  array<string, array{movimiento: Movimiento, valores: ValoresEjecucion}>  $proyectos
     * @param  array<string, array<string, array<string, ValoresEjecucion>>>  $ejecucion
     * @return list<FilaCuipo>
     */
    private function porCuenta(array $proyectos, array $ejecucion, ValoresEjecucion $total): array
    {
        if ($proyectos === []) {
            return [];
        }
        /** @var array<string, ValoresEjecucion> $cuentas */
        $cuentas = [];
        /** @var array<string, ValoresEjecucion> $mayores */
        $mayores = [];
        /** @var array<string, list<FilaCuipo>> $detalle */
        $detalle = [];
        foreach ($proyectos as $llave => ['movimiento' => $proyecto]) {
            foreach ($ejecucion[$llave] ?? [] as $cuenta => $porCpc) {
                $cuenta = (string) $cuenta;
                $filas = $this->conCpc(FilaCuipo::PROYECTO, substr_count($cuenta, '.'), $porCpc, $proyecto, $cuenta);
                if ($filas === []) {
                    continue;
                }
                $detalle[$cuenta] = [...($detalle[$cuenta] ?? []), ...$filas];
                $cuentas[$cuenta] = ($cuentas[$cuenta] ?? new ValoresEjecucion())->mas($filas[0]->valores);
                foreach ($this->catalogo->mayoresDe($cuenta) as $mayor) {
                    if ($mayor !== self::INVERSION && str_starts_with($mayor, self::INVERSION)) {
                        $mayores[$mayor] = ($mayores[$mayor] ?? new ValoresEjecucion())->mas($filas[0]->valores);
                    }
                }
            }
        }
        $filas = [new FilaCuipo(FilaCuipo::MAYOR, 0, $total, true, self::INVERSION, $this->catalogo->nombreCuenta(self::INVERSION))];
        $codigos = array_unique([...array_map(strval(...), array_keys($mayores)), ...array_map(strval(...), array_keys($cuentas))]);
        sort($codigos, SORT_STRING);
        foreach ($codigos as $codigo) {
            $esCuenta = isset($cuentas[$codigo]);
            $filas[] = new FilaCuipo(
                $esCuenta ? FilaCuipo::CUENTA : FilaCuipo::MAYOR,
                substr_count($codigo, '.') - 1,
                $esCuenta ? $cuentas[$codigo] : $mayores[$codigo],
                false,
                $codigo,
                $this->catalogo->nombreCuenta($codigo),
            );
            array_push($filas, ...($detalle[$codigo] ?? []));
        }

        return $filas;
    }

    /**
     * La fila con la ejecución de un proyecto en una cuenta y, si tiene más de
     * un CPC, una fila por cada uno. Lo que quedó en cero (un documento
     * reversado del todo) no sale.
     *
     * @param  array<string, ValoresEjecucion>  $porCpc
     * @return list<FilaCuipo>
     */
    private function conCpc(string $tipo, int $profundidad, array $porCpc, Movimiento $proyecto, string $cuenta): array
    {
        $porCpc = array_filter($porCpc, static fn (ValoresEjecucion $valores): bool => ! $valores->vacio());
        if ($porCpc === []) {
            return [];
        }
        ksort($porCpc, SORT_STRING);
        $suma = new ValoresEjecucion();
        foreach ($porCpc as $valores) {
            $suma = $suma->mas($valores);
        }
        $unico = count($porCpc) === 1 ? (string) array_key_first($porCpc) : '';
        $filas = [$this->fila($tipo, $profundidad, $suma, $proyecto, $cuenta, $unico)];
        if (count($porCpc) > 1) {
            foreach ($porCpc as $cpc => $valores) {
                $filas[] = $this->fila(FilaCuipo::CPC, $profundidad + 1, $valores, $proyecto, $cuenta, (string) $cpc);
            }
        }

        return $filas;
    }

    private function fila(string $tipo, int $profundidad, ValoresEjecucion $valores, Movimiento $proyecto, string $cuenta = '', string $cpc = '', bool $conPresupuesto = false): FilaCuipo
    {
        return new FilaCuipo(
            $tipo,
            $profundidad,
            $valores,
            $conPresupuesto,
            $cuenta,
            $cuenta === '' ? '' : $this->catalogo->nombreCuenta($cuenta),
            $proyecto->programatico,
            $proyecto->bpim,
            $this->catalogo->nombreProyecto($proyecto->bpim) ?: ($proyecto->bpim === '' ? 'Sin BPIN' : 'No está en el banco de proyectos'),
            $cpc,
            $this->nombresCpc[$cpc] ?? '',
            $proyecto->fuente,
            $this->catalogo->nombreFuente($proyecto->fuente),
            $proyecto->seccion,
            $proyecto->vigenciaGasto,
            $proyecto->medioPago,
            $proyecto->unidad,
        );
    }

    /**
     * La llave del proyecto, que también es su orden: el programático, el
     * BPIN, la fuente, la dependencia, la vigencia del gasto, el medio y la base.
     */
    private static function llaveProyecto(Movimiento $movimiento): string
    {
        return implode("\x1f", [$movimiento->programatico, $movimiento->bpim, $movimiento->fuente, $movimiento->seccion, $movimiento->vigenciaGasto, $movimiento->medioPago, $movimiento->unidad]);
    }
}
