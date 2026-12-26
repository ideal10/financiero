<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpcQuery;
use Modules\Presupuesto\EjecucionInversion\EjecucionInversionQuery;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Lee la ejecución CUIPO de inversión. Reemplaza
 * ccp-ejecucionpresupuestalcuipo.php, que recorría las cuentas CCPET una por
 * una y leía el presupuesto de tablas que no se usan desde 2022. Lee con
 * EjecucionGastosQuery (las mismas reglas de la ejecución de inversión, con
 * la que cuadra) separando la ejecución por cuenta y CPC. Diferencias con la
 * legacy: docs/es/presupuesto/ejecucion-cuipo.md.
 */
final readonly class EjecucionCuipoQuery
{
    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    public function ejecucion(FiltrosCuipo $filtros): EjecucionCuipo
    {
        $gastos = new EjecucionGastosQuery($this->propia, $this->bases);
        $lectura = $gastos->leer($filtros->ejecucion, porCuenta: true);
        $clasificador = $gastos->clasificador($filtros->ejecucion->clasificador);
        $movimientos = array_values(array_filter($lectura->movimientos, static fn (Movimiento $movimiento): bool => $movimiento->clase === Movimiento::INVERSION
            && ($clasificador === null || $clasificador->incluye($movimiento))));
        $codigos = array_values(array_unique(array_filter(array_map(static fn (Movimiento $movimiento): string => $movimiento->cpc, $movimientos))));
        $nombresCpc = (new EjecucionGastosCpcQuery($this->propia, $this->bases))->nombresCpc($codigos);
        $arbol = (new ArbolCuipo($lectura->catalogo, $nombresCpc))->construir($movimientos, $filtros->agrupar);

        return new EjecucionCuipo($filtros, $arbol['filas'], $arbol['total'], $lectura->sinLeer);
    }

    /**
     * Las listas de los filtros: las secciones de la red con sus dependencias
     * y la de por defecto, las vigencias del gasto, los clasificadores de gastos
     * y las vigencias sin bloquear.
     *
     * @return array{unidades: list<array{codigo: string, nombre: string, secciones: list<array{codigo: string, nombre: string}>}>, unidad: string, vigencias_gasto: list<array{codigo: string, nombre: string}>, clasificadores: list<array{codigo: string, nombre: string}>, vigencias: list<string>}
     */
    public function opciones(): array
    {
        return (new EjecucionGastosCpcQuery($this->propia, $this->bases))->opciones();
    }

    /**
     * Las fuentes con inversión en la vigencia.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        return (new EjecucionInversionQuery($this->propia, $this->bases))->fuentes($vigencia);
    }
}
