<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Arma las filas de la ejecución de gastos por CPC a partir de los
 * movimientos: un rubro por cuenta, base, dependencia, vigencia del gasto,
 * fuente y medio con todo lo suyo; debajo, el desglose de su ejecución por
 * CPC; arriba, los mayores del catálogo que lo contienen.
 */
final readonly class ArbolGastosCpc
{
    public function __construct(private CatalogoGastosCpc $catalogo)
    {
    }

    /**
     * Las reglas de la legacy que se mantienen:
     * - un rubro sale si su definitivo o su disponibilidad no son negativos
     *   (`$definitivo >= 0 || $disponibilidad >= 0`);
     * - un mayor sale si su definitivo es mayor que cero;
     * - con `soloBienesYServicios`, solo los mayores de 2.1.2.02 hacia abajo
     *   (la legacy filtraba la lista de cuentas, con sus mayores, por el
     *   inicio del código).
     * Los mayores y el total suman los rubros que salen.
     *
     * @param  list<MovimientoGastoCpc>  $movimientos
     * @return array{filas: list<FilaGastosCpc>, total: ValoresEjecucion}
     */
    public function construir(array $movimientos, bool $soloBienesYServicios = false): array
    {
        /** @var array<string, array{movimiento: MovimientoGastoCpc, valores: ValoresEjecucion}> $rubros */
        $rubros = [];
        /** @var array<string, array<string, array{movimiento: MovimientoGastoCpc, valores: ValoresEjecucion}>> $desgloses */
        $desgloses = [];
        foreach ($movimientos as $movimiento) {
            $clave = $movimiento->claveRubro();
            $rubros[$clave] ??= ['movimiento' => $movimiento, 'valores' => new ValoresEjecucion()];
            $rubros[$clave]['valores'] = $rubros[$clave]['valores']->mas($movimiento->valores());
            if ($movimiento->cpc !== '') {
                $desgloses[$clave][$movimiento->cpc] ??= ['movimiento' => $movimiento, 'valores' => new ValoresEjecucion()];
                $desgloses[$clave][$movimiento->cpc]['valores'] = $desgloses[$clave][$movimiento->cpc]['valores']->mas($movimiento->valores());
            }
        }

        $filas = [];
        /** @var array<string, ValoresEjecucion> $mayores */
        $mayores = [];
        $total = new ValoresEjecucion();
        foreach ($rubros as $clave => ['movimiento' => $movimiento, 'valores' => $valores]) {
            if ($valores->definitivo() < 0 && $valores->cdp < 0) {
                continue;
            }
            $filas[] = $this->fila(FilaGastosCpc::RUBRO, $movimiento, $valores);
            foreach ($desgloses[$clave] ?? [] as ['movimiento' => $conCpc, 'valores' => $valoresCpc]) {
                $filas[] = $this->fila(FilaGastosCpc::CPC, $conCpc, $valoresCpc);
            }
            $total = $total->mas($valores);
            foreach ($this->mayores($movimiento->cuenta) as $mayor) {
                $mayores[$mayor] = ($mayores[$mayor] ?? new ValoresEjecucion())->mas($valores);
            }
        }
        foreach ($mayores as $codigo => $valores) {
            $codigo = (string) $codigo;
            if ($valores->definitivo() <= 0 || ($soloBienesYServicios && ! str_starts_with($codigo, FiltrosGastosCpc::BIENES_Y_SERVICIOS))) {
                continue;
            }
            $filas[] = new FilaGastosCpc(FilaGastosCpc::MAYOR, $codigo, $this->catalogo->nombreCuenta($codigo), $valores);
        }
        usort($filas, fn (FilaGastosCpc $a, FilaGastosCpc $b): int => strcmp($a->claveOrden(), $b->claveOrden()));

        return ['filas' => $filas, 'total' => $total];
    }

    /**
     * Los mayores del catálogo que contienen a una cuenta: sus prefijos hasta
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
            if ($this->catalogo->esMayor($prefijo)) {
                $mayores[] = $prefijo;
            }
        }

        return $mayores;
    }

    private function fila(string $tipo, MovimientoGastoCpc $movimiento, ValoresEjecucion $valores): FilaGastosCpc
    {
        $esCpc = $tipo === FilaGastosCpc::CPC;
        if ($esCpc) {
            $valores = new ValoresEjecucion(cdp: $valores->cdp, rp: $valores->rp, cxp: $valores->cxp, egreso: $valores->egreso);
        }

        return new FilaGastosCpc(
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
            $esCpc ? $movimiento->cpc : '',
            $esCpc ? ($this->catalogo->cpc[$movimiento->cpc] ?? '') : '',
        );
    }
}
