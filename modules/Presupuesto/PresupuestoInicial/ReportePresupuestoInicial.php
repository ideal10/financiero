<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;

/**
 * Lo capturado en Inicial de ingresos o de gastos de una vigencia, por
 * unidad ejecutora y dependencia
 * (CapturaInicialQuery::reporte()), para el PDF y el Excel.
 */
final readonly class ReportePresupuestoInicial
{
    /** El tipo de cada fila de filas(): la unidad ejecutora, la dependencia, una cuenta de agrupación o un rubro. */
    public const string UNIDAD = 'unidad';

    public const string DEPENDENCIA = 'dependencia';

    public const string AGRUPACION = 'agrupacion';

    public const string RUBRO = 'rubro';

    /** El nombre de una dependencia con valores que no está en `pptoseccion_presupuestal`. */
    public const string SIN_CONFIGURAR = 'DEPENDENCIA SIN CONFIGURAR';

    /**
     * @param  list<string>  $vigenciasGasto  "1 - VIGENCIA ACTUAL"
     * @param  list<array{codigo: string, nombre: string, total: float, dependencias: list<array{
     *     codigo: string, nombre: string, total: float,
     *     cuentas: list<array{tipo: string, rubro: string, nombre: string, valor: float}>
     * }>}>  $secciones
     */
    public function __construct(
        public CatalogoPresupuestal $catalogo,
        public string $vigencia,
        public array $vigenciasGasto,
        public array $secciones,
    ) {
    }

    public function titulo(): string
    {
        return 'Captura inicial del presupuesto de '.$this->catalogo->nombre();
    }

    public function nombreArchivo(string $extension): string
    {
        return 'presupuesto_inicial_'.$this->catalogo->nombre().'.'.$extension;
    }

    /**
     * Los "Tipos" del encabezado legacy: "Ingresos", o en gastos las
     * cuentas 2.1 y 2.2 que aparecen ("2.1 - Funcionamiento, 2.2 - Servicio
     * de la deuda").
     */
    public function tipos(): string
    {
        if ($this->catalogo === CatalogoPresupuestal::Ingresos) {
            return 'Ingresos';
        }
        $tipos = [];
        foreach ($this->filas() as $fila) {
            if ($fila['tipo'] === self::AGRUPACION && in_array($fila['rubro'], ['2.1', '2.2'], true)) {
                $tipos[$fila['rubro']] = $fila['rubro'].' - '.$fila['nombre'];
            }
        }
        ksort($tipos);

        return implode(', ', $tipos);
    }

    public function total(): float
    {
        return array_sum(array_column($this->secciones, 'total'));
    }

    public function vacio(): bool
    {
        return $this->secciones === [];
    }

    /** Las vigencias del gasto que aparecen: "1 - VIGENCIA ACTUAL, 2 - RESERVAS". */
    public function vigenciasGastoMostradas(): string
    {
        return implode(', ', $this->vigenciasGasto);
    }

    /**
     * Las filas del listado en orden: cada unidad ejecutora con su total,
     * cada dependencia con el suyo y sus cuentas.
     *
     * @return list<array{tipo: string, rubro: string, nombre: string, valor: float}>
     */
    public function filas(): array
    {
        $filas = [];
        foreach ($this->secciones as $seccion) {
            $filas[] = ['tipo' => self::UNIDAD, 'rubro' => 'Sección '.$seccion['codigo'], 'nombre' => $seccion['nombre'], 'valor' => $seccion['total']];
            foreach ($seccion['dependencias'] as $dependencia) {
                $filas[] = ['tipo' => self::DEPENDENCIA, 'rubro' => 'Dependencia '.$dependencia['codigo'], 'nombre' => $dependencia['nombre'], 'valor' => $dependencia['total']];
                foreach ($dependencia['cuentas'] as $cuenta) {
                    $filas[] = [
                        'tipo' => $cuenta['tipo'] === 'A' ? self::AGRUPACION : self::RUBRO,
                        'rubro' => $cuenta['rubro'],
                        'nombre' => $cuenta['nombre'],
                        'valor' => $cuenta['valor'],
                    ];
                }
            }
        }

        return $filas;
    }
}
