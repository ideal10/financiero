<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Closure;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;
use Modules\Presupuesto\SolicitudCdp\RubroInversionQuery;
use Modules\Presupuesto\SolicitudCdp\SaldoSolicitudQuery;

/**
 * Los rubros que se pueden agregar a una modificación, en la base de la
 * sección elegida, con su saldo, como los buscaban
 * HelperPaginacion::rubrosIngresos(), rubrosGastos() y rubrosInversion():
 * cada combinación de cuenta (o proyecto e indicador), fuente, dependencia,
 * vigencia del gasto y medio de pago que tiene presupuesto inicial o alguna
 * modificación en la vigencia.
 *
 * Se conserva: ingresos busca el texto en cualquier parte del código, el
 * nombre o la fuente; gastos e inversión, al comienzo. En gastos se filtra
 * por el comienzo de la cuenta según el tipo de gasto (2.1, 2.2 o 2.4).
 *
 * Diferencias deliberadas:
 * - en ingresos el texto también se busca en el rubro completo
 *   (1.2.03.02-1.3.1.1.03-16-1-CSF), entero o una parte, como se muestra en
 *   la ejecución;
 * - el saldo se calcula siempre en la base de la sección (la de ingresos
 *   usaba la base propia);
 * - un rubro escrito completo se reconoce como se muestra según la
 *   parametrización o sin formato (CatalogoRubros::coincideCon()), así que
 *   sirven las cuentas con auxiliar (2.1.1.01-01), el indicador con puntos
 *   y la meta solo en las entidades que la manejan; la legacy partía el
 *   texto por guiones en posiciones fijas;
 * - se puede filtrar por dependencia, vigencia del gasto, medio de pago y,
 *   en inversión, por sector, programa y producto (FiltrosRubro), como el
 *   buscador de rubros de la solicitud de CDP; la legacy solo buscaba por
 *   texto.
 *
 * El CDP básico usa el mismo buscador con su propio saldo (el disponible
 * para CDP, BusquedaRubroCdp), y la solicitud de CDP con el suyo
 * (BusquedaRubroSolicitud): por eso el saldo se puede dar como función.
 */
final readonly class BusquedaRubroQuery
{
    public const string INGRESO = 'ingreso';

    public const string GASTO = 'gasto';

    public const string INVERSION = 'inversion';

    /** El comienzo de la cuenta de cada tipo de gasto. */
    public const array PREFIJOS_GASTO = ['1' => '2.1', '2' => '2.2', '4' => '2.4'];

    /**
     * @param  (Closure(LineaModificacion, string): float)|null  $saldo  el saldo de cada fila; sin él, el de la modificación (SaldoRubroModificacion)
     */
    public function __construct(
        private SeccionRed $seccion,
        private CatalogoRubros $catalogo,
        private string $vigencia,
        private ?Closure $saldo = null,
    ) {
    }

    /**
     * @return array{filas: list<array<string, mixed>>, total: int, paginas: int}
     */
    public function buscar(string $clase, string $texto, string $tipoGasto, string $rubro, int $pagina, int $porPagina, FiltrosRubro $filtros = new FiltrosRubro()): array
    {
        $db = $this->seccion->conexion();
        [$sql, $parametros] = match ($clase) {
            self::INGRESO => $this->ingresos($texto, $rubro, $filtros),
            self::INVERSION => $this->inversion($texto, $rubro, $filtros),
            default => $this->gastos($texto, self::PREFIJOS_GASTO[$tipoGasto] ?? '2.1', $rubro, $filtros),
        };

        $porPagina = max(1, $porPagina);
        $pagina = max(1, $pagina);
        if ($rubro === '') {
            $total = (int) ($db->selectOne("SELECT COUNT(*) AS total FROM ({$sql}) AS rubros", $parametros)->total ?? 0);
            $filas = $db->select($sql.' LIMIT '.(($pagina - 1) * $porPagina).', '.$porPagina, $parametros);
        } else {
            $filas = array_values(array_filter(
                $db->select($sql, $parametros),
                fn (object $fila): bool => CatalogoRubros::coincideCon($this->catalogo->describir($this->linea($clase, $fila)), $rubro),
            ));
            $total = count($filas);
            $filas = array_slice($filas, ($pagina - 1) * $porPagina, $porPagina);
        }

        $saldo = $this->saldo ?? (new SaldoRubroModificacion($db))->saldo(...);
        $resultado = [];
        foreach ($filas as $fila) {
            $linea = $this->linea($clase, $fila);
            $descrita = $this->catalogo->describir($linea, $this->seccion->nombre);
            $resultado[] = [
                ...$descrita->toArray(),
                'meta' => $linea->meta,
                'nombre' => (string) $fila->nombre,
                'nombre_dependencia' => (string) ($fila->nombre_dependencia ?? '') !== '' ? (string) $fila->nombre_dependencia : $descrita->nombre('nombre_dependencia'),
                'nombre_vigencia' => (string) ($fila->nombre_vigencia ?? '') !== '' ? (string) $fila->nombre_vigencia : $descrita->nombre('nombre_vigencia'),
                'saldo' => $saldo($linea, $this->vigencia),
            ];
        }

        return ['filas' => $resultado, 'total' => $total, 'paginas' => max(1, (int) ceil($total / $porPagina))];
    }

    private function linea(string $clase, object $fila): LineaModificacion
    {
        return new LineaModificacion(
            $this->seccion->codigo,
            $clase === self::INGRESO ? LineaModificacion::INGRESO : LineaModificacion::GASTO,
            '',
            (string) $fila->dependencia,
            (string) $fila->vigencia_gasto,
            (string) $fila->medio_pago,
            (string) ($fila->cuenta ?? ''),
            (string) $fila->fuente,
            (string) ($fila->bpin ?? ''),
            (string) ($fila->indicador ?? ''),
            (string) ($fila->meta ?? ''),
            0.0,
        );
    }

    /**
     * Las opciones de los filtros (FiltrosRubro) en la base de la sección:
     * las dependencias activas y las vigencias del gasto y, para inversión,
     * los sectores, programas y productos del banco de proyectos, los mismos
     * de la solicitud de CDP (RubroInversionQuery::filters()).
     *
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, vigencias: list<array{codigo: string, nombre: string}>, sectores: list<array{codigo: string, nombre: string}>, programas: list<array{codigo: string, nombre: string, sector: string}>, productos: list<array{codigo: string, nombre: string, programa: string}>}
     */
    public function opcionesFiltro(string $clase): array
    {
        $db = $this->seccion->conexion();
        $opcion = static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre];
        $opciones = [
            'dependencias' => (new CatalogoDependencias($db))->activas(),
            'vigencias' => array_map($opcion, $db->select('SELECT codigo, nombre FROM ccpet_vigenciadelgasto ORDER BY codigo')),
            'sectores' => [],
            'programas' => [],
            'productos' => [],
        ];
        if ($clase !== self::INVERSION) {
            return $opciones;
        }

        $banco = (new RubroInversionQuery($db, new SaldoSolicitudQuery($db)))->filters();
        $opciones['sectores'] = array_map(fn (array $s): array => ['codigo' => $s['code'], 'nombre' => $s['name']], $banco['sectors']);
        $opciones['programas'] = array_map(fn (array $p): array => ['codigo' => $p['code'], 'nombre' => $p['name'], 'sector' => $p['sector']], $banco['programs']);
        $opciones['productos'] = array_map(fn (array $p): array => ['codigo' => $p['code'], 'nombre' => $p['name'], 'programa' => $p['program']], $banco['products']);

        return $opciones;
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function ingresos(string $texto, string $rubro, FiltrosRubro $filtros): array
    {
        $codigos = $this->catalogo->codigosIngresoSql('det');
        $parametros = [$this->vigencia, '%'.$texto.'%', '%'.$texto.'%', '%'.$texto.'%', ...array_fill(0, count($codigos), '%'.CatalogoRubros::sinEspacios($texto).'%')];
        $porRubro = implode('', array_map(static fn (string $codigo): string => " OR {$codigo} LIKE ?", $codigos));
        $sql = "SELECT
                IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.codigo, CONCAT(cab.codigo, '-', cab.codigo_auxiliar)) AS cuenta,
                IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.nombre, CONCAT(cab.nombre, '-', cab.nombre_auxiliar)) AS nombre,
                det.fuente, det.seccion_presupuestal AS dependencia, secp.nombre AS nombre_dependencia,
                det.vigencia_gasto, vig.nombre AS nombre_vigencia, det.medio_pago
            FROM cuentasingresosccpet cab
            JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia, 1 AS orden FROM ccpetinicialing
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia, 2 FROM ccpet_traslados
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia, 3 FROM ccpet_adiciones
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia, 4 FROM ccpet_reducciones
            ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
            JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = det.seccion_presupuestal
            JOIN ccpet_vigenciadelgasto vig ON vig.codigo = det.vigencia_gasto
            WHERE det.vigencia = ? AND (cab.nombre LIKE ? OR cab.codigo LIKE ? OR det.fuente LIKE ?{$porRubro})";
        [$filtro, $parametrosFiltro] = $this->filtroCuenta($rubro, $filtros);

        return [$sql.$filtro.' GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago ORDER BY MIN(det.orden), cuenta, det.fuente', [...$parametros, ...$parametrosFiltro]];
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function gastos(string $texto, string $prefijo, string $rubro, FiltrosRubro $filtros): array
    {
        $parametros = [$this->vigencia, $texto.'%', $texto.'%', $texto.'%', $prefijo.'%'];
        $sql = "SELECT
                IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.codigo, CONCAT(cab.codigo, '-', cab.codigo_auxiliar)) AS cuenta,
                IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.nombre, CONCAT(cab.nombre, '-', cab.nombre_auxiliar)) AS nombre,
                det.fuente, det.seccion_presupuestal AS dependencia, secp.nombre AS nombre_dependencia,
                det.vigencia_gasto, vig.nombre AS nombre_vigencia, det.medio_pago
            FROM cuentasccpet cab
            JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia, 1 AS orden FROM ccpetinicialgastosfun
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia, 2 FROM ccpet_traslados
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia, 3 FROM ccpet_adiciones
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia, 4 FROM ccpet_reducciones
            ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
            LEFT JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = det.seccion_presupuestal
            LEFT JOIN ccpet_vigenciadelgasto vig ON vig.codigo = det.vigencia_gasto
            WHERE det.vigencia = ? AND cab.tipo = 'C' AND (cab.nombre LIKE ? OR cab.codigo LIKE ? OR det.fuente LIKE ?) AND det.cuenta LIKE ?";
        [$filtro, $parametrosFiltro] = $this->filtroCuenta($rubro, $filtros);

        return [$sql.$filtro.' GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago ORDER BY MIN(det.orden), cuenta, det.fuente', [...$parametros, ...$parametrosFiltro]];
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function inversion(string $texto, string $rubro, FiltrosRubro $filtros): array
    {
        $meta = "IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta))";
        $modificacion = fn (string $tabla, int $orden): string => "SELECT cap.id, cap.codigo, cap.nombre, cap.id AS proyecto_id, pp.vigencia AS vigencia_proyecto, pp.fuente,
                pp.seccion_presupuestal AS seccion, pp.codigo_vigenciag AS vigencia, pp.medio_pago AS pago, pp.programatico AS indicador, {$meta} AS meta, {$orden} AS orden
            FROM {$tabla} pp JOIN ccpproyectospresupuesto cap ON cap.codigo = pp.bpim";
        $sql = "SELECT cpp.codigo AS bpin, cpp.nombre, cpp.indicador, cpp.fuente, cpp.seccion AS dependencia, secp.nombre AS nombre_dependencia,
                cpp.vigencia AS vigencia_gasto, vig.nombre AS nombre_vigencia, cpp.pago AS medio_pago, cpp.meta
            FROM (
                SELECT cap.id, cap.codigo, cap.nombre, pp.codproyecto AS proyecto_id, cap.vigencia AS vigencia_proyecto, pp.id_fuente AS fuente,
                    cap.idunidadej AS seccion, pp.vigencia_gasto AS vigencia, pp.medio_pago AS pago, pp.indicador_producto AS indicador,
                    IF(pp.metas IS NULL OR TRIM(pp.metas) = '' OR TRIM(pp.metas) = '0', '', TRIM(pp.metas)) AS meta, 1 AS orden
                FROM ccpproyectospresupuesto_presupuesto pp JOIN ccpproyectospresupuesto cap ON cap.id = pp.codproyecto
                UNION ALL {$modificacion('ccpet_traslados', 2)}
                UNION ALL {$modificacion('ccpet_adiciones', 3)}
                UNION ALL {$modificacion('ccpet_reducciones', 4)}
            ) cpp
            LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
            JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
            JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
            WHERE cp.estado = 'S' AND (cpp.codigo LIKE ? OR cpp.nombre LIKE ? OR cpp.fuente LIKE ?) AND cp.vigencia = ? AND cpp.vigencia_proyecto = ?";
        $parametros = [$texto.'%', $texto.'%', $texto.'%', $this->vigencia, $this->vigencia];

        if ($rubro !== '') {
            $sql .= ' AND INSTR(?, cpp.codigo) > 0';
            $parametros[] = $rubro;
        }
        $porFiltro = [
            'cpp.seccion' => $filtros->dependencia,
            'cpp.vigencia' => $filtros->vigenciaGasto,
            'cpp.pago' => $filtros->medioPago,
            'SUBSTR(cpp.indicador, 1, 2)' => $filtros->sector,
            'SUBSTR(cpp.indicador, 1, 4)' => $filtros->programa,
            'SUBSTR(cpp.indicador, 1, 7)' => $filtros->producto,
        ];
        foreach ($porFiltro as $columna => $valor) {
            if ($valor !== '') {
                $sql .= " AND {$columna} = ?";
                $parametros[] = $valor;
            }
        }

        return [$sql.' GROUP BY cpp.codigo, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.indicador, cpp.meta ORDER BY MAX(cpp.id) DESC, cpp.codigo, cpp.indicador, cpp.fuente', $parametros];
    }

    /**
     * Los filtros de dependencia, vigencia del gasto, medio de pago y
     * comienzo de la cuenta y, si se
     * escribió un rubro, solo las cuentas con que empieza (la comparación
     * exacta se hace después con CatalogoRubros::coincideCon()).
     *
     * @return array{0: string, 1: list<string>}
     */
    private function filtroCuenta(string $rubro, FiltrosRubro $filtros): array
    {
        $sql = '';
        $parametros = [];
        foreach (['det.seccion_presupuestal' => $filtros->dependencia, 'det.vigencia_gasto' => $filtros->vigenciaGasto, 'det.medio_pago' => $filtros->medioPago] as $columna => $valor) {
            if ($valor !== '') {
                $sql .= " AND {$columna} = ?";
                $parametros[] = $valor;
            }
        }
        if ($filtros->cuenta !== '') {
            $sql .= ' AND det.cuenta LIKE ?';
            $parametros[] = $filtros->cuenta.'%';
        }
        if ($rubro !== '') {
            $sql .= ' AND INSTR(?, det.cuenta) = 1';
            $parametros[] = $rubro;
        }

        return [$sql, $parametros];
    }
}
