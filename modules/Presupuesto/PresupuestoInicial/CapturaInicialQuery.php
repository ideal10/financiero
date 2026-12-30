<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;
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
 * - el reporte (PDF y Excel) es de todo lo capturado en la vigencia, por
 *   unidad ejecutora y dependencia, con las dos situaciones de fondos y
 *   todas las vigencias del gasto (ver reporte()).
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
            'dependencias' => (new CatalogoDependencias($this->db))->activasPorCreacion(),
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
     * El PDF y el Excel: todos los valores guardados de la vigencia, sin los
     * demás filtros de la pantalla. Sale de lo capturado y no de la
     * configuración, para no omitir nada: también lo de una dependencia sin
     * configurar en la vigencia, lo guardado por CPC y lo de cuentas que la
     * dependencia ya no tiene seleccionadas.
     */
    public function reporte(string $vigencia): ReportePresupuestoInicial
    {
        $porDependencia = [];
        foreach ($this->db->table($this->catalogo->tablaInicial())->where('vigencia', $vigencia)
            ->groupBy('seccion_presupuestal', 'cuenta', 'fuente', 'medio_pago', 'vigencia_gasto')
            ->havingRaw('SUM(valor) <> 0')
            ->orderBy('cuenta')->orderBy('fuente')->orderBy('medio_pago')->orderBy('vigencia_gasto')
            ->selectRaw('seccion_presupuestal AS dependencia, cuenta, fuente, medio_pago, vigencia_gasto, SUM(valor) AS valor')
            ->get() as $fila) {
            $porDependencia[(string) $fila->dependencia][] = $fila;
        }
        ksort($porDependencia, SORT_NUMERIC);

        $rubros = new CatalogoRubros($this->db);
        $dependencias = (new CatalogoDependencias($this->db))->paraVigencia($vigencia);
        $unidades = $this->db->table('pptouniejecu')->pluck('nombre', 'id_cc')->all();
        $mayores = $this->db->table($this->catalogo->tablaCuentas())->where('tipo', 'A')
            ->where('version', $this->db->table($this->catalogo->tablaCuentas())->max('version'))->pluck('nombre', 'codigo')->all();

        $secciones = [];
        $vigenciasGasto = [];
        foreach ($porDependencia as $codigo => $detalle) {
            $codigo = (string) $codigo;
            $dependencia = $dependencias[$codigo] ?? ['codigo' => $codigo, 'nombre' => ReportePresupuestoInicial::SIN_CONFIGURAR, 'unidad' => ''];
            $agrupaciones = [];
            $capturadas = [];
            $total = 0.0;
            foreach ($detalle as $fila) {
                $cuenta = (string) $fila->cuenta;
                $valor = (float) $fila->valor;
                $total += $valor;
                $vigenciasGasto[(string) $fila->vigencia_gasto] = true;
                $partes = explode('.', $cuenta);
                while (array_pop($partes) !== null && $partes !== []) {
                    $mayor = implode('.', $partes);
                    if (isset($mayores[$mayor])) {
                        $agrupaciones[$mayor] = ($agrupaciones[$mayor] ?? 0.0) + $valor;
                    }
                }
                $linea = $rubros->describir(new LineaModificacion(
                    $codigo,
                    $this->catalogo === CatalogoPresupuestal::Ingresos ? LineaModificacion::INGRESO : LineaModificacion::GASTO,
                    '',
                    $codigo,
                    (string) $fila->vigencia_gasto,
                    (string) $fila->medio_pago,
                    $cuenta,
                    (string) $fila->fuente,
                    '',
                    '',
                    '',
                    $valor,
                ));
                $capturadas[$cuenta][] = ['tipo' => 'C', 'rubro' => $linea->nombres['rubro'], 'nombre' => $linea->nombres['nombre_rubro'], 'valor' => $valor];
            }

            $codigos = array_map(strval(...), array_keys($agrupaciones + $capturadas));
            sort($codigos, SORT_STRING);
            $cuentas = [];
            foreach ($codigos as $cuenta) {
                // El redondeo evita una agrupación en cero por residuos de decimales.
                if (round($agrupaciones[$cuenta] ?? 0.0, 2) != 0.0) {
                    $cuentas[] = ['tipo' => 'A', 'rubro' => $cuenta, 'nombre' => (string) $mayores[$cuenta], 'valor' => $agrupaciones[$cuenta]];
                }
                array_push($cuentas, ...($capturadas[$cuenta] ?? []));
            }

            $unidad = $dependencia['unidad'];
            $secciones[$unidad] ??= ['codigo' => $unidad, 'nombre' => (string) ($unidades[$unidad] ?? $dependencia['nombre']), 'total' => 0.0, 'dependencias' => []];
            $secciones[$unidad]['dependencias'][] = ['codigo' => $codigo, 'nombre' => $dependencia['nombre'], 'total' => $total, 'cuentas' => $cuentas];
            $secciones[$unidad]['total'] += $total;
        }

        ksort($vigenciasGasto, SORT_STRING);
        $vigencias = [];
        foreach (array_keys($vigenciasGasto) as $codigo) {
            $nombre = (string) ($this->nombreVigenciaGasto((string) $codigo) ?? '');
            $vigencias[] = $nombre === '' ? (string) $codigo : $codigo.' - '.$nombre;
        }

        return new ReportePresupuestoInicial($this->catalogo, $vigencia, $vigencias, array_values($secciones));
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
