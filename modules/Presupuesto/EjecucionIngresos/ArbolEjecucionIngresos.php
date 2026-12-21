<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

/**
 * Arma las filas de la ejecución de ingresos como cuentasMayoresAux() de la
 * legacy: una fila por rubro (cuenta, dependencia, vigencia del gasto,
 * fuente, medio de pago y clasificador de una base) con todos sus valores, el
 * desglose por CPC de sus recaudos debajo de ella, y los mayores del catálogo
 * con la suma de los rubros que se muestran. Ordena como texto, igual que la
 * legacy, y deja las cuentas hasta el nivel pedido.
 */
final readonly class ArbolEjecucionIngresos
{
    public function __construct(private CatalogoIngresos $catalogo)
    {
    }

    /**
     * Las filas y el total: la suma de los rubros que se muestran, que no
     * cambia con el nivel.
     *
     * @param  list<MovimientoIngreso>  $movimientos
     * @return array{filas: list<FilaIngresos>, total: ValoresIngresos}
     */
    public function construir(array $movimientos, string $nivel = ''): array
    {
        /** @var array<string, array{movimiento: MovimientoIngreso, valores: ValoresIngresos}> $rubros */
        $rubros = [];
        /** @var array<string, array{movimiento: MovimientoIngreso, valores: ValoresIngresos}> $desgloses */
        $desgloses = [];
        foreach ($movimientos as $movimiento) {
            $clave = $movimiento->claveRubro();
            $rubros[$clave] ??= ['movimiento' => $movimiento, 'valores' => new ValoresIngresos()];
            $rubros[$clave]['valores'] = $rubros[$clave]['valores']->mas($movimiento->valores());
            if ($movimiento->cpc !== '') {
                $claveCpc = $clave."\x1f".$movimiento->cpc;
                $desgloses[$claveCpc] ??= ['movimiento' => $movimiento, 'valores' => new ValoresIngresos()];
                $desgloses[$claveCpc]['valores'] = $desgloses[$claveCpc]['valores']->mas($movimiento->valores());
            }
        }

        $filas = [];
        /** @var array<string, ValoresIngresos> $mayores */
        $mayores = [];
        $total = new ValoresIngresos();
        foreach ($rubros as ['movimiento' => $movimiento, 'valores' => $valores]) {
            if (! $valores->seMuestra()) {
                continue;
            }
            $filas[] = $this->fila(FilaIngresos::RUBRO, $movimiento, $valores);
            $total = $total->mas($valores);
            foreach ($this->mayores($movimiento->cuenta) as $mayor) {
                $mayores[$mayor] = ($mayores[$mayor] ?? new ValoresIngresos())->mas($valores);
            }
        }
        foreach ($desgloses as ['movimiento' => $movimiento, 'valores' => $valores]) {
            if ($valores->seMuestra()) {
                $filas[] = $this->fila(FilaIngresos::CPC, $movimiento, $valores);
            }
        }
        foreach ($mayores as $codigo => $valores) {
            $filas[] = new FilaIngresos(FilaIngresos::MAYOR, (string) $codigo, $this->catalogo->nombreCuenta((string) $codigo), $valores);
        }

        if ($nivel !== '') {
            $filas = array_values(array_filter($filas, fn (FilaIngresos $fila): bool => $fila->nivel() <= (int) $nivel));
        }
        usort($filas, fn (FilaIngresos $a, FilaIngresos $b): int => strcmp($a->claveOrden(), $b->claveOrden()));

        return ['filas' => $filas, 'total' => $total];
    }

    /**
     * Las cuentas del catálogo que contienen a una cuenta: sus prefijos hasta
     * un punto (o hasta el guion del auxiliar), del más corto al más largo.
     *
     * @return list<string>
     */
    public function mayores(string $cuenta): array
    {
        $mayores = [];
        $largo = strlen($cuenta);
        for ($i = 1; $i < $largo; $i++) {
            if ($cuenta[$i] !== '.' && $cuenta[$i] !== '-') {
                continue;
            }
            $prefijo = substr($cuenta, 0, $i);
            if ($this->catalogo->existe($prefijo)) {
                $mayores[] = $prefijo;
            }
        }

        return $mayores;
    }

    private function fila(string $tipo, MovimientoIngreso $movimiento, ValoresIngresos $valores): FilaIngresos
    {
        $cpc = $tipo === FilaIngresos::CPC ? $movimiento->cpc : '';

        return new FilaIngresos(
            $tipo,
            $movimiento->cuenta,
            $this->catalogo->nombreCuenta($movimiento->cuenta),
            $valores,
            $movimiento->unidad,
            $movimiento->seccion,
            $this->catalogo->nombreSeccion($movimiento->unidad, $movimiento->seccion),
            $movimiento->vigenciaGasto,
            $movimiento->fuente,
            $this->catalogo->fuentes[$movimiento->fuente] ?? '',
            $movimiento->medioPago,
            $cpc,
            $cpc === '' ? '' : ($this->catalogo->cpc[$cpc] ?? ''),
            $movimiento->clasificador,
            $this->catalogo->nombreClasificador($movimiento->cuenta, $movimiento->clasificador),
        );
    }
}
