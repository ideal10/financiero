<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;

/**
 * Las lecturas de Presupuesto > Captura de presupuesto inicial > Inicial de
 * ingresos y de gastos (de funcionamiento y servicio de la deuda), como las
 * hacían IngresosInicialModel, GastosInicialModel y los helpers de
 * HelperPresupuesto.php. Las dos pantallas son la misma con otro catálogo
 * (CatalogoPresupuestal: sus cuentas, seleccionadas y tabla del inicial).
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - las cuentas de la dependencia son sus seleccionadas y las de agrupación
 *   (A) de la última versión del catálogo cuyo código es prefijo de alguna,
 *   en orden de código;
 * - el valor de una cuenta suma lo capturado de las cuentas que empiezan
 *   por su código, sin producto o servicio, en el filtro: así una cuenta de
 *   agrupación suma todo lo de debajo (también lo de cuentas que la
 *   dependencia ya no tiene seleccionadas) y no lo guardado por CPC;
 * - un auxiliar por CPC ("1.1.02.05.001-83111") se guarda como la cuenta
 *   base con el auxiliar en `producto_servicio`; uno por consecutivo, como
 *   el código completo ("1.1.01.02.201-01") sin producto (ver rubro());
 * - los atributos (solo de ingresos) son de la cuenta, la fuente y la
 *   dependencia;
 * - el reporte (PDF y Excel) es de todas las dependencias de la vigencia
 *   (`pptoseccion_presupuestal.vigencia`), por unidad ejecutora, con las
 *   dos situaciones de fondos (ver reporte()).
 */
final class CapturaInicialQuery
{
    /** @var array<string, int>|null "codigo-auxiliar" => cpc, de la primera fila del catálogo */
    private ?array $auxiliaresCpc = null;

    public function __construct(private readonly Connection $db, public readonly CatalogoPresupuestal $catalogo)
    {
    }

    /**
     * Las listas de la pantalla.
     *
     * @return array{
     *     dependencias: list<array{codigo: string, nombre: string}>,
     *     vigencias: list<string>,
     *     vigencias_gasto: list<array{codigo: string, nombre: string}>
     * }
     */
    public function datosIniciales(): array
    {
        return [
            'dependencias' => self::pares($this->db->table('pptoseccion_presupuestal')->where('estado', 'S')->orderBy('id')
                ->get(['id_seccion_presupuestal AS codigo', 'nombre'])->all()),
            'vigencias' => $this->vigencias(),
            'vigencias_gasto' => self::pares($this->db->table('ccpet_vigenciadelgasto')->orderBy('id')->get(['codigo', 'nombre'])->all()),
        ];
    }

    /**
     * Las listas de los atributos CUIPO de ingresos.
     *
     * @return array{
     *     detalles_sectorial: list<array{codigo: string, nombre: string}>,
     *     tipos_norma: list<array{codigo: string, nombre: string}>,
     *     politicas_publicas: list<array{codigo: string, nombre: string}>
     * }
     */
    public function listasAtributos(): array
    {
        $parametros = fn (int $tipo): array => self::pares($this->db->table('ccpparametroscuipo')->where('tipo', $tipo)->where('estado', 'S')
            ->orderByRaw('CAST(codigo AS UNSIGNED)')->get(['codigo', 'nombre'])->all());

        return [
            'detalles_sectorial' => $parametros(1),
            'tipos_norma' => $parametros(2),
            'politicas_publicas' => self::pares($this->db->table('ccpet_politicapublica')->orderBy('codigo')->get(['codigo', 'nombre'])->all()),
        ];
    }

    /**
     * @param  list<object>  $filas
     * @return list<array{codigo: string, nombre: string}>
     */
    private static function pares(array $filas): array
    {
        return array_map(fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre], $filas);
    }

    /**
     * @return list<string> las vigencias no bloqueadas, de la más antigua
     */
    public function vigencias(): array
    {
        return $this->db->table('admbloqueoanio')->where('bloqueado', 'N')->orderBy('anio')->pluck('anio')
            ->map(fn ($anio): string => (string) $anio)->all();
    }

    /**
     * Las cuentas de la dependencia con su valor en el filtro.
     *
     * @return list<array{codigo: string, nombre: string, tipo: string, nivel: int, valor: float}>
     */
    public function cuentas(FiltroCapturaInicial $filtro): array
    {
        $capturado = $this->db->table($this->catalogo->tablaInicial())
            ->where('seccion_presupuestal', $filtro->dependencia)
            ->where('vigencia_gasto', $filtro->vigenciaGasto)
            ->where('medio_pago', $filtro->medioPago)
            ->where('vigencia', $filtro->vigencia)
            ->get(['cuenta', 'producto_servicio', 'valor'])->all();

        return array_map(function (array $cuenta) use ($capturado): array {
            [$prefijo, $producto] = $this->rubro($cuenta['codigo']);
            $valor = 0.0;
            foreach ($capturado as $fila) {
                if ((string) $fila->producto_servicio === $producto && str_starts_with(strtolower((string) $fila->cuenta), strtolower($prefijo))) {
                    $valor += (float) $fila->valor;
                }
            }

            return [...$cuenta, 'valor' => round($valor, 2)];
        }, $this->catalogo($filtro->dependencia));
    }

    /**
     * El total capturado en el filtro, con lo guardado por CPC.
     */
    public function total(FiltroCapturaInicial $filtro): float
    {
        return round((float) $this->db->table($this->catalogo->tablaInicial())
            ->where('seccion_presupuestal', $filtro->dependencia)
            ->where('vigencia_gasto', $filtro->vigenciaGasto)
            ->where('medio_pago', $filtro->medioPago)
            ->where('vigencia', $filtro->vigencia)
            ->sum('valor'), 2);
    }

    /**
     * Todas las fuentes con el valor de la cuenta en cada una.
     *
     * @return list<array{codigo: string, nombre: string, valor: float}>
     */
    public function fuentes(FiltroCapturaInicial $filtro, string $cuenta): array
    {
        [$cuentaGuardada, $producto] = $this->rubro($cuenta);
        $valores = $this->db->table($this->catalogo->tablaInicial())
            ->where('cuenta', $cuentaGuardada)
            ->where('seccion_presupuestal', $filtro->dependencia)
            ->where('vigencia_gasto', $filtro->vigenciaGasto)
            ->where('medio_pago', $filtro->medioPago)
            ->where('vigencia', $filtro->vigencia)
            ->where('producto_servicio', $producto)
            ->groupBy('fuente')
            ->selectRaw('fuente, SUM(valor) AS valor')
            ->pluck('valor', 'fuente')->all();

        return array_map(fn (object $fuente): array => [
            'codigo' => (string) $fuente->codigo,
            'nombre' => (string) $fuente->nombre,
            'valor' => round((float) ($valores[(string) $fuente->codigo] ?? 0), 2),
        ], $this->db->table('ccpet_fuentes_cuipo')->orderBy('codigo_fuente')->get(['codigo_fuente AS codigo', 'nombre'])->all());
    }

    /**
     * Los atributos guardados de la cuenta y la fuente en la dependencia (o
     * los de por defecto) con el NIT y el nombre del tercero oficial.
     *
     * @return array{atributos: AtributosIngreso, guardados: bool, tercero: array{nit: string, nombre: string}|null}
     */
    public function atributos(string $dependencia, string $cuenta, string $fuente): array
    {
        $fila = $this->db->table('ccpet_destinoespecifico')
            ->where('cuenta', $cuenta)->where('fuente', $fuente)->where('seccion', $dependencia)
            ->orderBy('id')->first();
        $atributos = $fila === null ? new AtributosIngreso() : AtributosIngreso::fromRow($fila);

        return ['atributos' => $atributos, 'guardados' => $fila !== null, 'tercero' => $this->tercero($atributos->idEntidad)];
    }

    /**
     * @return array{nit: string, nombre: string}|null
     */
    public function tercero(int $idEntidad): ?array
    {
        if ($idEntidad === 0) {
            return null;
        }
        $fila = $this->db->table('ccpet_cuin')->where('id_entidad', $idEntidad)->orderBy('id')->first(['nit', 'nombre']);

        return $fila === null ? null : ['nit' => (string) $fila->nit, 'nombre' => (string) $fila->nombre];
    }

    /**
     * Una página de los terceros oficiales (CUIN) cuyo NIT o nombre contiene el texto.
     *
     * @return array{terceros: list<array{id_entidad: int, nit: string, nombre: string}>, pagina: int, paginas: int, total: int}
     */
    public function terceros(string $texto, int $pagina, int $porPagina): array
    {
        $consulta = $this->db->table('ccpet_cuin');
        if ($texto !== '') {
            $consulta->whereRaw("CONCAT_WS(' ', nit, nombre) LIKE ?", ['%'.addcslashes($texto, '%_\\').'%']);
        }
        $total = (clone $consulta)->count();
        $paginas = max(1, (int) ceil($total / $porPagina));
        $pagina = min(max(1, $pagina), $paginas);

        return [
            'terceros' => array_map(fn (object $fila): array => [
                'id_entidad' => (int) $fila->id_entidad, 'nit' => (string) $fila->nit, 'nombre' => (string) $fila->nombre,
            ], $consulta->orderBy('id')->offset(($pagina - 1) * $porPagina)->limit($porPagina)->get(['id_entidad', 'nit', 'nombre'])->all()),
            'pagina' => $pagina,
            'paginas' => $paginas,
            'total' => $total,
        ];
    }

    /**
     * La cuenta de captura seleccionada por la dependencia, o null.
     *
     * @return array{codigo: string, nombre: string}|null
     */
    public function cuentaCaptura(string $dependencia, string $codigo): ?array
    {
        $fila = $this->db->table($this->catalogo->tablaSeleccionadas())
            ->where('dependencia', $dependencia)->where('codigo', $codigo)->where('tipo', 'C')
            ->orderBy('id')->first(['codigo', 'nombre']);

        return $fila === null ? null : ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre];
    }

    public function nombreFuente(string $codigo): ?string
    {
        $nombre = $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $codigo)->value('nombre');

        return $nombre === null ? null : (string) $nombre;
    }

    public function nombreVigenciaGasto(string $codigo): ?string
    {
        $nombre = $this->db->table('ccpet_vigenciadelgasto')->where('codigo', $codigo)->value('nombre');

        return $nombre === null ? null : (string) $nombre;
    }

    /**
     * Cómo se guarda la cuenta en la tabla del inicial: [cuenta, producto_servicio].
     * Un auxiliar marcado por CPC en el catálogo (la primera fila de la
     * cuenta y el auxiliar, de cualquier versión) va como la cuenta base con
     * el auxiliar de producto; cualquier otro código va completo y sin
     * producto.
     *
     * @return array{0: string, 1: string}
     */
    public function rubro(string $cuenta): array
    {
        $partes = explode('-', $cuenta);
        if (count($partes) < 2 || $partes[1] === '') {
            return [$cuenta, ''];
        }
        if ($this->auxiliaresCpc === null) {
            $this->auxiliaresCpc = [];
            foreach ($this->db->table($this->catalogo->tablaCuentas())->whereNotNull('codigo_auxiliar')->where('codigo_auxiliar', '<>', '')
                ->orderBy('id')->get(['codigo', 'codigo_auxiliar', 'cpc'])->all() as $fila) {
                $this->auxiliaresCpc[$fila->codigo.'-'.$fila->codigo_auxiliar] ??= (int) $fila->cpc;
            }
        }

        return ($this->auxiliaresCpc[$partes[0].'-'.$partes[1]] ?? 0) !== 0 ? [$partes[0], $partes[1]] : [$cuenta, ''];
    }

    /**
     * Lo capturado de la vigencia y la vigencia del gasto, para el PDF y el
     * Excel, como getDatosPdf() de los modelos legacy:
     * - las dependencias activas de la vigencia, por código numérico,
     *   agrupadas por unidad ejecutora; se saltan las que no tienen valores;
     * - de cada una, lo capturado por cuenta, fuente, situación de fondos y
     *   vigencia del gasto (sin separar el producto o servicio) que no suma
     *   cero, solo de las cuentas que la dependencia tiene seleccionadas; un
     *   rubro por fila, con su código y nombre (CatalogoRubros);
     * - las cuentas de agrupación con algún valor debajo, con la suma de los
     *   rubros que se muestran.
     */
    public function reporte(string $vigencia, string $vigenciaGasto): ReportePresupuestoInicial
    {
        $rubros = new CatalogoRubros($this->db);
        $dependencias = $this->db->table('pptoseccion_presupuestal')->where('estado', 'S')->where('vigencia', $vigencia)
            ->orderBy('id')->get(['id_seccion_presupuestal AS codigo', 'nombre', 'id_unidad_ejecutora AS unidad'])->all();
        usort($dependencias, fn (object $a, object $b): int => (int) $a->codigo <=> (int) $b->codigo);
        $unidades = $this->db->table('pptouniejecu')->pluck('nombre', 'id_cc')->all();

        $secciones = [];
        foreach ($dependencias as $dependencia) {
            $codigo = (string) $dependencia->codigo;
            $detalle = $this->db->table($this->catalogo->tablaInicial().' AS i')
                ->leftJoin('ccpet_fuentes_cuipo AS f', 'f.codigo_fuente', '=', 'i.fuente')
                ->where('i.seccion_presupuestal', $codigo)->where('i.vigencia_gasto', $vigenciaGasto)->where('i.vigencia', $vigencia)
                ->groupBy('i.cuenta', 'i.fuente', 'f.nombre', 'i.medio_pago', 'i.vigencia_gasto')
                ->havingRaw('SUM(i.valor) <> 0')
                ->orderBy('i.cuenta')->orderBy('i.fuente')->orderBy('i.medio_pago')
                ->selectRaw('i.cuenta, i.fuente, i.medio_pago, i.vigencia_gasto, SUM(i.valor) AS valor')
                ->get()->all();
            if ($detalle === []) {
                continue;
            }

            $cuentas = [];
            foreach ($this->catalogo($codigo) as $cuenta) {
                if ($cuenta['tipo'] === 'A') {
                    foreach ($detalle as $fila) {
                        if (str_starts_with((string) $fila->cuenta, $cuenta['codigo'])) {
                            $cuentas[] = ['tipo' => 'A', 'codigo' => $cuenta['codigo'], 'rubro' => $cuenta['codigo'], 'nombre' => $cuenta['nombre'], 'valor' => 0.0];
                            break;
                        }
                    }

                    continue;
                }
                foreach ($detalle as $fila) {
                    if ((string) $fila->cuenta !== $cuenta['codigo']) {
                        continue;
                    }
                    $linea = $rubros->describir(new LineaModificacion(
                        $codigo,
                        $this->catalogo === CatalogoPresupuestal::Ingresos ? LineaModificacion::INGRESO : LineaModificacion::GASTO,
                        '',
                        $codigo,
                        (string) $fila->vigencia_gasto,
                        (string) $fila->medio_pago,
                        (string) $fila->cuenta,
                        (string) $fila->fuente,
                        '',
                        '',
                        '',
                        (float) $fila->valor,
                    ));
                    $cuentas[] = [
                        'tipo' => 'C', 'codigo' => $cuenta['codigo'], 'rubro' => $linea->nombres['rubro'], 'nombre' => $linea->nombres['nombre_rubro'],
                        'valor' => (float) $fila->valor,
                    ];
                }
            }
            if ($cuentas === []) {
                continue;
            }

            $captura = array_filter($cuentas, fn (array $c): bool => $c['tipo'] === 'C');
            foreach ($cuentas as $i => $cuenta) {
                if ($cuenta['tipo'] === 'A') {
                    $cuentas[$i]['valor'] = array_sum(array_map(
                        fn (array $c): float => str_starts_with($c['codigo'], $cuenta['codigo'].'.') ? $c['valor'] : 0.0,
                        $captura,
                    ));
                }
            }
            $total = array_sum(array_column($captura, 'valor'));
            $unidad = (string) $dependencia->unidad;
            $secciones[$unidad] ??= ['codigo' => $unidad, 'nombre' => (string) ($unidades[$unidad] ?? $dependencia->nombre), 'total' => 0.0, 'dependencias' => []];
            $secciones[$unidad]['dependencias'][] = [
                'codigo' => $codigo,
                'nombre' => (string) $dependencia->nombre,
                'total' => $total,
                'cuentas' => array_map(fn (array $c): array => ['tipo' => $c['tipo'], 'rubro' => $c['rubro'], 'nombre' => $c['nombre'], 'valor' => $c['valor']], $cuentas),
            ];
            $secciones[$unidad]['total'] += $total;
        }

        return new ReportePresupuestoInicial($this->catalogo, $vigencia, $vigenciaGasto, (string) ($this->nombreVigenciaGasto($vigenciaGasto) ?? ''), array_values($secciones));
    }

    /**
     * Las cuentas que ve la dependencia: sus seleccionadas y las de
     * agrupación de la última versión que son prefijo de alguna, en orden de
     * código.
     *
     * @return list<array{codigo: string, nombre: string, tipo: string, nivel: int}>
     */
    public function catalogo(string $dependencia): array
    {
        $fila = fn (object $f): array => ['codigo' => (string) $f->codigo, 'nombre' => (string) $f->nombre, 'tipo' => (string) $f->tipo, 'nivel' => (int) $f->nivel];
        $seleccionadas = array_map($fila, $this->db->table($this->catalogo->tablaSeleccionadas())
            ->where('dependencia', $dependencia)->orderBy('codigo')->get(['codigo', 'nombre', 'tipo', 'nivel'])->all());
        $version = $this->db->table($this->catalogo->tablaCuentas())->max('version');
        $mayores = array_filter(
            array_map($fila, $this->db->table($this->catalogo->tablaCuentas())->where('version', $version)->where('tipo', 'A')->get(['codigo', 'nombre', 'tipo', 'nivel'])->all()),
            function (array $mayor) use ($seleccionadas): bool {
                foreach ($seleccionadas as $cuenta) {
                    if (str_starts_with($cuenta['codigo'], $mayor['codigo'])) {
                        return true;
                    }
                }

                return false;
            },
        );
        $cuentas = [...$seleccionadas, ...array_values($mayores)];
        usort($cuentas, fn (array $a, array $b): int => strcmp($a['codigo'], $b['codigo']));

        return $cuentas;
    }
}
