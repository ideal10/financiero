<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

/**
 * El presupuesto inicial de una vigencia por base de la red y dependencia
 * (ver LiquidacionPresupuestoQuery): en cada dependencia los ingresos, los
 * gastos de funcionamiento y servicio de la deuda y la inversión, con sus
 * agrupaciones (cuentas mayores o proyectos) y rubros. Lo leen la pantalla,
 * el PDF y el Excel.
 */
final readonly class LiquidacionPresupuesto
{
    public const string TITULO = 'Liquidación del presupuesto inicial';

    public const string INGRESOS = 'ingresos';

    public const string FUNCIONAMIENTO = 'funcionamiento';

    public const string INVERSION = 'inversion';

    /** Tipos de fila de filas(). */
    public const string BASE = 'base';

    public const string DEPENDENCIA = 'dependencia';

    public const string GRUPO = 'grupo';

    public const string AGRUPACION = 'agrupacion';

    public const string RUBRO = 'rubro';

    public const array NOMBRES_GRUPOS = [
        self::INGRESOS => 'Ingresos',
        self::FUNCIONAMIENTO => 'Gastos de funcionamiento y servicio de la deuda',
        self::INVERSION => 'Gastos de inversión',
    ];

    /**
     * @param  list<array{codigo: string, nombre: string, dependencias: list<array{codigo: string, nombre: string, grupos: list<array{tipo: string, filas: list<array{tipo: string, rubro: string, nombre: string, valor: float, profundidad?: int}>}>}>}>  $bases
     * @param  list<string>  $sinLeer  las bases de la red que no se pudieron abrir
     * @param  bool  $red  si hay más de una base (las bases se muestran como bandas)
     */
    public function __construct(
        public string $vigencia,
        public array $bases,
        public array $sinLeer = [],
        public bool $red = false,
    ) {
    }

    /**
     * Lo de cada dependencia, con el total de cada grupo.
     *
     * @return list<array{base: string, codigo: string, nombre: string, ingresos: float, funcionamiento: float, inversion: float, gastos: float}>
     */
    public function dependencias(): array
    {
        $lista = [];
        foreach ($this->bases as $base) {
            foreach ($base['dependencias'] as $dependencia) {
                $totales = [self::INGRESOS => 0.0, self::FUNCIONAMIENTO => 0.0, self::INVERSION => 0.0];
                foreach ($dependencia['grupos'] as $grupo) {
                    $totales[$grupo['tipo']] = self::totalGrupo($grupo['filas']);
                }
                $lista[] = [
                    'base' => $base['nombre'],
                    'codigo' => $dependencia['codigo'],
                    'nombre' => $dependencia['nombre'],
                    'ingresos' => $totales[self::INGRESOS],
                    'funcionamiento' => $totales[self::FUNCIONAMIENTO],
                    'inversion' => $totales[self::INVERSION],
                    'gastos' => round($totales[self::FUNCIONAMIENTO] + $totales[self::INVERSION], 2),
                ];
            }
        }

        return $lista;
    }

    /**
     * @return array{ingresos: float, funcionamiento: float, inversion: float, gastos: float, diferencia: float}
     */
    public function totales(): array
    {
        $totales = ['ingresos' => 0.0, 'funcionamiento' => 0.0, 'inversion' => 0.0];
        foreach ($this->dependencias() as $dependencia) {
            foreach ($totales as $clave => $valor) {
                $totales[$clave] = $valor + $dependencia[$clave];
            }
        }
        $totales = array_map(fn (float $valor): float => round($valor, 2), $totales);

        return [
            ...$totales,
            'gastos' => round($totales['funcionamiento'] + $totales['inversion'], 2),
            'diferencia' => round($totales['ingresos'] - $totales['funcionamiento'] - $totales['inversion'], 2),
        ];
    }

    public function vacia(): bool
    {
        return $this->bases === [];
    }

    /**
     * Las filas del PDF y del Excel, en orden: la base (si hay red), la
     * dependencia con sus totales de ingresos y gastos, cada grupo con su
     * total, y sus agrupaciones y rubros. Los ingresos van en la columna de
     * ingresos y los gastos en la de gastos. La profundidad es la sangría
     * dentro del grupo (0 para la base, la dependencia y el grupo).
     *
     * @return list<array{tipo: string, rubro: string, nombre: string, ingresos: float|null, gastos: float|null, profundidad: int}>
     */
    public function filas(): array
    {
        $filas = [];
        $resumen = $this->dependencias();
        $i = 0;
        foreach ($this->bases as $base) {
            if ($this->red) {
                $filas[] = ['tipo' => self::BASE, 'rubro' => $base['codigo'], 'nombre' => $base['nombre'], 'ingresos' => null, 'gastos' => null, 'profundidad' => 0];
            }
            foreach ($base['dependencias'] as $dependencia) {
                $totales = $resumen[$i++];
                $filas[] = [
                    'tipo' => self::DEPENDENCIA, 'rubro' => $dependencia['codigo'], 'nombre' => $dependencia['nombre'] !== '' ? $dependencia['nombre'] : 'Dependencia '.$dependencia['codigo'],
                    'ingresos' => $totales['ingresos'], 'gastos' => $totales['gastos'], 'profundidad' => 0,
                ];
                foreach ($dependencia['grupos'] as $grupo) {
                    $esIngreso = $grupo['tipo'] === self::INGRESOS;
                    $total = self::totalGrupo($grupo['filas']);
                    $filas[] = ['tipo' => self::GRUPO, 'rubro' => '', 'nombre' => self::NOMBRES_GRUPOS[$grupo['tipo']], 'ingresos' => $esIngreso ? $total : null, 'gastos' => $esIngreso ? null : $total, 'profundidad' => 0];
                    foreach ($grupo['filas'] as $fila) {
                        $filas[] = ['tipo' => $fila['tipo'], 'rubro' => $fila['rubro'], 'nombre' => $fila['nombre'], 'ingresos' => $esIngreso ? $fila['valor'] : null, 'gastos' => $esIngreso ? null : $fila['valor'],
                            'profundidad' => $fila['profundidad'] ?? 0];
                    }
                }
            }
        }

        return $filas;
    }

    public function nombreArchivo(string $extension): string
    {
        return 'liquidacion_presupuesto_inicial_'.$this->vigencia.'.'.$extension;
    }

    /**
     * @param  list<array{tipo: string, valor: float}>  $filas
     */
    private static function totalGrupo(array $filas): float
    {
        $total = 0.0;
        foreach ($filas as $fila) {
            $total += $fila['tipo'] === self::RUBRO ? $fila['valor'] : 0.0;
        }

        return round($total, 2);
    }
}
