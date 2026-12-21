<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;

/**
 * Liquidación del presupuesto inicial: todo lo capturado de una vigencia, por
 * base de la red y dependencia, para revisarlo y finalizarlo. Reemplaza los
 * informes de captura de ingresos y de gastos (cpp-informeCapturaIngresos,
 * ccp-informeCapturaGastos), que listaban por sección las cuentas mayores
 * con valor y las de captura por fuente y medio de pago.
 *
 * Suma lo mismo que ResumenPresupuestoInicialQuery (los ingresos de la base
 * propia; los gastos de funcionamiento y deuda y la inversión de cada base de
 * la red, de los proyectos de la vigencia en estado S), pero rubro por rubro:
 * - ingresos y funcionamiento: cuenta, fuente, vigencia del gasto y medio de
 *   pago de la dependencia (`seccion_presupuestal`), con sus cuentas mayores
 *   (tipo A del catálogo vigente) sumadas encima, como los informes legacy;
 * - inversión: por proyecto (BPIN) de la dependencia (`idunidadej`), su
 *   indicador, meta, fuente, vigencia del gasto y medio de pago, con el
 *   árbol de la ejecución por dependencia encima (sector, programa,
 *   subprograma, producto e indicador, ver ArbolInversion).
 * El código y el nombre del rubro son los de CatalogoRubros (los de la
 * modificación presupuestal, según los parámetros del rubro). Las dependencias van por código y llevan el
 * nombre de `pptoseccion_presupuestal` de su base (el de la vigencia, si lo
 * hay); los rubros, por código. Un rubro que suma cero no se muestra.
 *
 * Una base de la red que no se puede abrir queda en `sinLeer`.
 */
final readonly class LiquidacionPresupuestoQuery
{
    /**
     * @param  list<SeccionRed>  $secciones  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $secciones)
    {
    }

    /**
     * @return list<string> las vigencias no bloqueadas, de la más reciente
     */
    public function vigencias(): array
    {
        return (new ResumenPresupuestoInicialQuery($this->propia, $this->secciones))->vigencias();
    }

    public function liquidacion(string $vigencia): LiquidacionPresupuesto
    {
        $bases = [];
        $sinLeer = [];
        $hayPropia = false;
        foreach ($this->secciones as $seccion) {
            try {
                $db = $seccion->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $seccion->codigo.' - '.$seccion->nombre;

                continue;
            }
            $propia = $db === $this->propia || $db->getDatabaseName() === $this->propia->getDatabaseName();
            $hayPropia = $hayPropia || $propia;
            $dependencias = $this->dependencias($db, $vigencia, $propia);
            if ($dependencias !== []) {
                $bases[] = ['codigo' => $seccion->codigo, 'nombre' => $seccion->nombre, 'dependencias' => $dependencias];
            }
        }
        if (! $hayPropia) {
            $dependencias = $this->dependencias($this->propia, $vigencia, true, soloIngresos: true);
            if ($dependencias !== []) {
                array_unshift($bases, ['codigo' => '', 'nombre' => 'Propia', 'dependencias' => $dependencias]);
            }
        }

        return new LiquidacionPresupuesto($vigencia, $bases, $sinLeer, count($this->secciones) > 1);
    }

    /**
     * Los actos administrativos de presupuesto inicial que pueden liquidar la
     * vigencia: los no anulados de la vigencia o de la anterior (el decreto de
     * liquidación suele expedirse en diciembre del año anterior), del más
     * reciente.
     *
     * @return list<array{id: int, consecutivo: int, descripcion: string, fecha: string, vigencia: string, valor: float, estado: string}>
     */
    public function actos(string $vigencia): array
    {
        return $this->propia->table('ccpetacuerdos')->where('tipo', 'I')->where('estado', '!=', 'N')
            ->whereIn('vigencia', [(string) ((int) $vigencia - 1), $vigencia])
            ->orderByDesc('fecha')->orderByDesc('id_acuerdo')->get()
            ->map(fn (object $acto): array => [
                'id' => (int) $acto->id_acuerdo,
                'consecutivo' => (int) $acto->consecutivo,
                'descripcion' => (string) $acto->numero_acuerdo,
                'fecha' => (string) $acto->fecha,
                'vigencia' => (string) $acto->vigencia,
                'valor' => round((float) $acto->valorinicial, 2),
                'estado' => (string) $acto->estado,
            ])->values()->all();
    }

    /**
     * @return list<array{codigo: string, nombre: string, grupos: list<array{tipo: string, filas: list<array{tipo: string, rubro: string, nombre: string, valor: float, profundidad: int}>}>}>
     */
    private function dependencias(Connection $db, string $vigencia, bool $propia, bool $soloIngresos = false): array
    {
        $rubros = new CatalogoRubros($db);
        $grupos = [];
        $catalogos = $soloIngresos ? [CatalogoPresupuestal::Ingresos] : ($propia ? [CatalogoPresupuestal::Ingresos, CatalogoPresupuestal::Gastos] : [CatalogoPresupuestal::Gastos]);
        foreach ($catalogos as $catalogo) {
            $tipo = $catalogo === CatalogoPresupuestal::Ingresos ? LiquidacionPresupuesto::INGRESOS : LiquidacionPresupuesto::FUNCIONAMIENTO;
            foreach ($this->porCuenta($db, $catalogo, $vigencia, $rubros) as $dependencia => $filas) {
                $grupos[$dependencia][$tipo] = $filas;
            }
        }
        if (! $soloIngresos) {
            foreach ($this->inversion($db, $vigencia, $rubros) as $dependencia => $filas) {
                $grupos[$dependencia][LiquidacionPresupuesto::INVERSION] = $filas;
            }
        }
        uksort($grupos, fn (string|int $a, string|int $b): int => [(int) $a, (string) $a] <=> [(int) $b, (string) $b]);

        $nombres = $this->nombresDependencias($db, $vigencia);
        $dependencias = [];
        foreach ($grupos as $codigo => $porTipo) {
            $lista = [];
            foreach ([LiquidacionPresupuesto::INGRESOS, LiquidacionPresupuesto::FUNCIONAMIENTO, LiquidacionPresupuesto::INVERSION] as $tipo) {
                if (isset($porTipo[$tipo])) {
                    $lista[] = ['tipo' => $tipo, 'filas' => $porTipo[$tipo]];
                }
            }
            $dependencias[] = ['codigo' => (string) $codigo, 'nombre' => $nombres[(string) $codigo] ?? '', 'grupos' => $lista];
        }

        return $dependencias;
    }

    /**
     * @return array<string, list<array{tipo: string, rubro: string, nombre: string, valor: float, profundidad: int}>> por dependencia
     */
    private function porCuenta(Connection $db, CatalogoPresupuestal $catalogo, string $vigencia, CatalogoRubros $rubros): array
    {
        $capturado = $db->table($catalogo->tablaInicial())->where('vigencia', $vigencia)
            ->groupBy('seccion_presupuestal', 'cuenta', 'fuente', 'vigencia_gasto', 'medio_pago')
            ->havingRaw('ROUND(SUM(valor), 2) <> 0')
            ->orderBy('cuenta')->orderBy('fuente')->orderBy('vigencia_gasto')->orderBy('medio_pago')
            ->selectRaw('seccion_presupuestal, cuenta, fuente, vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
        if ($capturado->isEmpty()) {
            return [];
        }
        $tabla = $catalogo->tablaCuentas();
        $version = $db->table($tabla)->max('version');
        $mayores = $db->table($tabla)->where('version', $version)->where('tipo', 'A')->orderBy('codigo')->get(['codigo', 'nombre'])
            ->map(fn (object $c): array => ['codigo' => (string) $c->codigo, 'nombre' => (string) $c->nombre])->all();
        $tipoLinea = $catalogo === CatalogoPresupuestal::Ingresos ? LineaModificacion::INGRESO : LineaModificacion::GASTO;

        $porDependencia = [];
        foreach ($capturado as $fila) {
            $porDependencia[(string) $fila->seccion_presupuestal][] = $fila;
        }
        $resultado = [];
        foreach ($porDependencia as $dependencia => $filas) {
            $dependencia = (string) $dependencia;
            $lineas = [];
            foreach ($filas as $fila) {
                $linea = $rubros->describir(new LineaModificacion(
                    $dependencia,
                    $tipoLinea,
                    '',
                    $dependencia,
                    (string) $fila->vigencia_gasto,
                    (string) $fila->medio_pago,
                    (string) $fila->cuenta,
                    (string) $fila->fuente,
                    '',
                    '',
                    '',
                    (float) $fila->valor,
                ));
                $lineas[] = ['cuenta' => (string) $fila->cuenta, 'rubro' => $linea->nombres['rubro'], 'nombre' => $linea->nombres['nombre_rubro'], 'valor' => round((float) $fila->valor, 2)];
            }
            $resultado[$dependencia] = self::conMayores($lineas, $mayores);
        }

        return $resultado;
    }

    /**
     * Las cuentas mayores con valor, cada una antes de sus cuentas, con la suma
     * de lo que tiene debajo. La profundidad de una mayor es el número de
     * mayores que tiene encima, y la de un rubro, el de mayores que lo
     * contienen.
     *
     * @param  list<array{cuenta: string, rubro: string, nombre: string, valor: float}>  $lineas  ordenadas por cuenta
     * @param  list<array{codigo: string, nombre: string}>  $mayores  ordenadas por código
     * @return list<array{tipo: string, rubro: string, nombre: string, valor: float, profundidad: int}>
     */
    private static function conMayores(array $lineas, array $mayores): array
    {
        $bajo = static fn (string $cuenta, string $mayor): bool => str_starts_with($cuenta, $mayor.'.') || str_starts_with($cuenta, $mayor.'-');
        $filas = [];
        $puestas = [];
        foreach ($lineas as $linea) {
            $encima = 0;
            foreach ($mayores as $mayor) {
                if (! $bajo($linea['cuenta'], $mayor['codigo'])) {
                    continue;
                }
                if (! isset($puestas[$mayor['codigo']])) {
                    $puestas[$mayor['codigo']] = true;
                    $suma = 0.0;
                    foreach ($lineas as $otra) {
                        $suma += $bajo($otra['cuenta'], $mayor['codigo']) ? $otra['valor'] : 0.0;
                    }
                    $filas[] = ['tipo' => LiquidacionPresupuesto::AGRUPACION, 'rubro' => $mayor['codigo'], 'nombre' => $mayor['nombre'], 'valor' => round($suma, 2), 'profundidad' => $encima];
                }
                $encima++;
            }
            $filas[] = ['tipo' => LiquidacionPresupuesto::RUBRO, 'rubro' => $linea['rubro'], 'nombre' => $linea['nombre'], 'valor' => $linea['valor'], 'profundidad' => $encima];
        }

        return $filas;
    }

    /**
     * @return array<string, list<array{tipo: string, rubro: string, nombre: string, valor: float, profundidad: int}>> por dependencia
     */
    private function inversion(Connection $db, string $vigencia, CatalogoRubros $rubros): array
    {
        $capturado = $db->table('ccpproyectospresupuesto AS cab')
            ->join('ccpproyectospresupuesto_presupuesto AS det', 'cab.id', '=', 'det.codproyecto')
            ->where('cab.vigencia', $vigencia)->where('cab.estado', 'S')
            ->groupBy('cab.idunidadej', 'cab.codigo', 'det.indicador_producto', 'det.metas', 'det.id_fuente', 'det.vigencia_gasto', 'det.medio_pago')
            ->havingRaw('ROUND(SUM(det.valorcsf + det.valorssf), 2) <> 0')
            ->orderBy('cab.codigo')->orderBy('det.indicador_producto')->orderBy('det.metas')->orderBy('det.id_fuente')->orderBy('det.vigencia_gasto')->orderBy('det.medio_pago')
            ->selectRaw('cab.idunidadej AS dependencia, cab.codigo AS bpin, det.indicador_producto AS indicador, det.metas AS meta, det.id_fuente AS fuente,'
                .' det.vigencia_gasto, det.medio_pago, SUM(det.valorcsf + det.valorssf) AS valor')
            ->get();

        if ($capturado->isEmpty()) {
            return [];
        }

        $porDependencia = [];
        foreach ($capturado as $fila) {
            $dependencia = (string) $fila->dependencia;
            $bpin = (string) $fila->bpin;
            $linea = $rubros->describir(new LineaModificacion(
                $dependencia,
                LineaModificacion::GASTO,
                '',
                $dependencia,
                (string) $fila->vigencia_gasto,
                (string) $fila->medio_pago,
                '',
                (string) $fila->fuente,
                $bpin,
                (string) $fila->indicador,
                in_array((string) $fila->meta, ['0', ''], true) ? '' : (string) $fila->meta,
                (float) $fila->valor,
            ));
            $porDependencia[$dependencia][] = ['indicador' => (string) $fila->indicador, 'rubro' => $linea->nombres['rubro'], 'nombre' => $linea->nombres['nombre_rubro'], 'valor' => round((float) $fila->valor, 2)];
        }

        $arbol = ArbolInversion::desde($db, $rubros);

        return array_map(fn (array $lineas): array => $arbol->filas($lineas), $porDependencia);
    }

    /**
     * @return array<string, string>
     */
    private function nombresDependencias(Connection $db, string $vigencia): array
    {
        $nombres = [];
        foreach ($db->table('pptoseccion_presupuestal')->orderByRaw('vigencia = ?', [$vigencia])->orderBy('vigencia')->get(['id_seccion_presupuestal', 'nombre']) as $fila) {
            $nombres[(string) $fila->id_seccion_presupuestal] = (string) $fila->nombre;
        }

        return $nombres;
    }
}
