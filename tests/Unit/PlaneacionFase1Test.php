<?php

declare(strict_types=1);

/**
 * Pruebas unitarias — Fase 1 (Estabilización MVC Planeación en Parametrización):
 *  - HelperPlaneacion (getIndicadores filtrado por PDT/estado, getCuatrenio, getCuatrenioPorPdt)
 *  - PlanIndicativoModel (transacciones, rollback, duplicados, selectDatos, selectBuscar sin div/0 ni N+1)
 *  - BancoProyectosModel (transacciones, fecha_actualizacion, selectBuscar sin copy-paste/div0, selectDatos)
 *  - InscripcionProyectoModel (regla cuatrenio, anulación que libera inscrito=0, bloqueo por certificado CE,
 *    selectBuscar sin colapso GROUP BY, selectDatos por banco_proyecto_id)
 *
 * Ejecución: php tests/Unit/PlaneacionFase1Test.php
 */

if (!defined('CANT_BTNS')) {
    define('CANT_BTNS', 5);
}

class PlaneacionTestDb
{
    public static ?PDO $pdo = null;
    public static bool $failNextInsertOnTable = false;
    public static string $failTableName = '';

    public static function reset(): void
    {
        self::$failNextInsertOnTable = false;
        self::$failTableName = '';

        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->sqliteCreateFunction('CONCAT', function (...$args) {
            return implode('', array_map('strval', $args));
        });
        $pdo->sqliteCreateFunction('SUBSTRING', function ($str, $start, $len = null) {
            $str = (string) $str;
            $pos = max(0, ((int) $start) - 1);
            return $len === null ? substr($str, $pos) : substr($str, $pos, (int) $len);
        });
        $pdo->sqliteCreateFunction('YEAR', function ($date) {
            if (!$date) {
                return 0;
            }
            return (int) substr((string) $date, 0, 4);
        });
        $pdo->sqliteCreateFunction('DATE_FORMAT', function ($date, $fmt) {
            if (!$date) {
                return '';
            }
            $ts = strtotime((string) $date);
            if ($ts === false) {
                return '';
            }
            $map = ['%d' => 'd', '%m' => 'm', '%Y' => 'Y'];
            return date(strtr((string) $fmt, $map), $ts);
        });

        self::$pdo = $pdo;
        self::createSchema($pdo);
        self::seedBaseData($pdo);
    }

    private static function createSchema(PDO $pdo): void
    {
        $ddls = [
            "CREATE TABLE para_periodos_gobierno (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vigencia_inicial INTEGER NOT NULL,
                vigencia_final INTEGER NOT NULL,
                estado TEXT NOT NULL
            )",
            "CREATE TABLE plan_pdt (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nombre_pdt TEXT NOT NULL,
                periodo_gobierno_id INTEGER NOT NULL,
                estado TEXT NOT NULL
            )",
            "CREATE TABLE plan_eje_estrategico (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                pdt_id INTEGER NOT NULL,
                nombre TEXT NOT NULL,
                estado TEXT NOT NULL
            )",
            "CREATE TABLE ccpetsectores (
                codigo TEXT NOT NULL,
                nombre TEXT NOT NULL,
                version INTEGER NOT NULL DEFAULT 1
            )",
            "CREATE TABLE ccpetprogramas (
                codigo TEXT NOT NULL,
                nombre TEXT NOT NULL,
                codigo_subprograma TEXT NOT NULL,
                nombre_subprograma TEXT NOT NULL,
                version INTEGER NOT NULL DEFAULT 1
            )",
            "CREATE TABLE ccpet_fuentes_cuipo (
                codigo_fuente TEXT NOT NULL,
                nombre TEXT NOT NULL,
                version INTEGER NOT NULL DEFAULT 1
            )",
            "CREATE TABLE ccpetproductos (
                cod_producto TEXT NOT NULL,
                producto TEXT NOT NULL,
                descripcion TEXT NOT NULL,
                unidad_medida TEXT NOT NULL
            )",
            "CREATE TABLE pptouniejecu (
                id_cc TEXT NOT NULL,
                nombre TEXT NOT NULL
            )",
            "CREATE TABLE pptoseccion_presupuestal (
                id_seccion_presupuestal TEXT NOT NULL,
                nombre TEXT NOT NULL,
                vigencia INTEGER NOT NULL
            )",
            "CREATE TABLE planacareas (
                codarea INTEGER NOT NULL,
                nombrearea TEXT NOT NULL
            )",
            "CREATE TABLE plan_indicativo_cab (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                pdt_id INTEGER NOT NULL,
                sector TEXT NOT NULL,
                programa TEXT NOT NULL,
                estado TEXT NOT NULL
            )",
            "CREATE TABLE plan_indicativo_det_lineas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                plan_id INTEGER NOT NULL,
                linea_id INTEGER NOT NULL
            )",
            "CREATE TABLE plan_indicativo_det_indicadores (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                codigo TEXT NOT NULL,
                nombre TEXT NOT NULL,
                tipo TEXT NOT NULL,
                plan_id INTEGER NOT NULL,
                unidad TEXT NOT NULL
            )",
            "CREATE TABLE plan_indicativo_det_metas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                codigo TEXT NOT NULL,
                nombre TEXT NOT NULL,
                cantidad REAL NOT NULL,
                unidad TEXT NOT NULL,
                cuatrenio TEXT NOT NULL,
                indicador TEXT NOT NULL,
                plan_id INTEGER NOT NULL,
                tipo_linea TEXT NOT NULL,
                linea_base REAL NOT NULL,
                tendencia TEXT NOT NULL
            )",
            "CREATE TABLE plan_banco_proyectos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                pdt_id INTEGER NOT NULL,
                sector TEXT NOT NULL,
                programa TEXT NOT NULL,
                subprograma TEXT NOT NULL,
                bpin TEXT NOT NULL,
                seccion TEXT NOT NULL,
                dependencia TEXT NOT NULL,
                objeto TEXT NOT NULL,
                estado_proyecto TEXT NOT NULL,
                estado TEXT NOT NULL,
                fecha_registro TEXT NOT NULL,
                fecha_actualizacion TEXT DEFAULT NULL,
                inscrito INTEGER NOT NULL DEFAULT 0,
                responsable INTEGER NOT NULL
            )",
            "CREATE TABLE plan_banco_proyectos_det (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                banco_proyecto_id INTEGER NOT NULL,
                indicador TEXT NOT NULL,
                fuente TEXT NOT NULL,
                valor REAL NOT NULL,
                meta TEXT NOT NULL,
                medio_pago TEXT NOT NULL,
                vigencia INTEGER NOT NULL
            )",
            "CREATE TABLE plan_banco_proyectos_det_actividades (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                banco_proyecto_id INTEGER NOT NULL,
                indicador TEXT NOT NULL,
                descripcion TEXT NOT NULL
            )",
            "CREATE TABLE plan_inscripcion_proyectos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                banco_proyecto_id INTEGER NOT NULL,
                vigencia INTEGER NOT NULL,
                fecha TEXT NOT NULL,
                valor REAL NOT NULL,
                estado TEXT NOT NULL DEFAULT 'S'
            )",
            "CREATE TABLE plan_certificado_metas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                cab_id INTEGER NOT NULL,
                banco_proyecto_id INTEGER NOT NULL,
                periodo TEXT NOT NULL
            )",
            "CREATE TABLE contrasolicitudproyecto (
                codigo INTEGER PRIMARY KEY,
                estado TEXT NOT NULL
            )"
        ];

        foreach ($ddls as $sql) {
            $pdo->exec($sql);
        }
    }

    private static function seedBaseData(PDO $pdo): void
    {
        $pdo->exec("INSERT INTO para_periodos_gobierno (id, vigencia_inicial, vigencia_final, estado) VALUES (1, 2020, 2023, 'S'), (2, 2024, 2027, 'S')");
        $pdo->exec("INSERT INTO plan_pdt (id, nombre_pdt, periodo_gobierno_id, estado) VALUES (1, 'PDT ANTERIOR', 1, 'S'), (2, 'PDT ACTUAL', 2, 'S')");
        $pdo->exec("INSERT INTO plan_eje_estrategico (id, pdt_id, nombre, estado) VALUES (10, 1, 'EJE ANTIGUO', 'S'), (20, 2, 'EJE SOCIAL', 'S'), (21, 2, 'EJE AMBIENTAL', 'S')");
        $pdo->exec("INSERT INTO ccpetsectores (codigo, nombre, version) VALUES ('22', 'EDUCACION', 1), ('22', 'EDUCACION', 2)");
        $pdo->exec("INSERT INTO ccpetprogramas (codigo, nombre, codigo_subprograma, nombre_subprograma, version) VALUES ('2201', 'CALIDAD EDUCATIVA', '0100', 'SUBPROGRAMA BASE', 1), ('2201', 'CALIDAD EDUCATIVA', '0100', 'SUBPROGRAMA BASE', 2)");
        $pdo->exec("INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre, version) VALUES ('1.2.1.0.00', 'INGRESOS CORRIENTES', 1)");
        $pdo->exec("INSERT INTO ccpetproductos (cod_producto, producto, descripcion, unidad_medida) VALUES ('2201001', 'INFRAESTRUCTURA EDUCATIVA', 'AULAS', 'NUMERO')");
        $pdo->exec("INSERT INTO pptouniejecu (id_cc, nombre) VALUES ('01', 'ALCALDIA')");
        $pdo->exec("INSERT INTO pptoseccion_presupuestal (id_seccion_presupuestal, nombre, vigencia) VALUES ('0101', 'SECRETARIA DE EDUCACION', 2025)");
        $pdo->exec("INSERT INTO planacareas (codarea, nombrearea) VALUES (1, 'OFICINA DE PLANEACION')");
    }
}

class Mysql
{
    protected PDO $conexion;

    public function __construct()
    {
        $this->conexion = PlaneacionTestDb::$pdo;
    }

    public function insert(string $query, array $values)
    {
        if (PlaneacionTestDb::$failNextInsertOnTable && strpos($query, PlaneacionTestDb::$failTableName) !== false) {
            PlaneacionTestDb::$failNextInsertOnTable = false;
            throw new Exception("Fallo simulado al insertar en " . PlaneacionTestDb::$failTableName);
        }
        $stmt = $this->conexion->prepare($query);
        $stmt->execute($values);
        $id = (int) $this->conexion->lastInsertId();
        return $id === 0 ? $stmt->rowCount() : $id;
    }

    public function select(string $query, $values = [])
    {
        $stmt = $this->conexion->prepare($query);
        $stmt->execute($values);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function select_all(string $query, $values = [])
    {
        $stmt = $this->conexion->prepare($query);
        $stmt->execute($values);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function update(string $query, array $values)
    {
        $stmt = $this->conexion->prepare($query);
        return $stmt->execute($values);
    }

    public function delete(string $query, $values = [])
    {
        $stmt = $this->conexion->prepare($query);
        return $stmt->execute($values);
    }

    public function beginTransaction()
    {
        if (!$this->conexion->inTransaction()) {
            return $this->conexion->beginTransaction();
        }
        return true;
    }

    public function inTransaction()
    {
        return $this->conexion->inTransaction();
    }

    public function commit()
    {
        return $this->conexion->inTransaction() ? $this->conexion->commit() : false;
    }

    public function rollBack()
    {
        return $this->conexion->inTransaction() ? $this->conexion->rollBack() : false;
    }

    public function transaction(callable $callback)
    {
        try {
            $this->beginTransaction();
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollBack();
            throw new Exception("Error en transacción: " . $e->getMessage());
        }
    }
}

class HelperVarios
{
    public static function setFecha(array $opts): string
    {
        return date($opts['formato'] ?? 'Y-m-d');
    }
}

function getConexion(): Mysql
{
    return new Mysql();
}

function strClean($val): string
{
    return trim((string) $val);
}

function formatNum($val): string
{
    return '$' . number_format((float) $val, 2, '.', ',');
}

function formatCodigo(string $codigo, array $patron, string $sep = '.'): string
{
    $pos = 0;
    $out = [];
    foreach ($patron as $len) {
        $out[] = substr($codigo, $pos, $len);
        $pos += $len;
    }
    return implode($sep, $out);
}

function getVersionFuentesCcpet(): int
{
    return 1;
}

function getIndicadores(string $programa, int $pdtId = 0): array
{
    return HelperPlaneacion::getIndicadores($programa, $pdtId);
}

function getPttoEstadoRubro(array $opts): array
{
    return ['saldo' => 0];
}

function getProgramasBancoProyectos($sector = ''): array
{
    return [];
}

require_once __DIR__ . '/../../Helpers/HelperPlaneacion.php';
// Cargar Paginacion.php omitiendo únicamente require_once de Helpers.php (ya simulado para pruebas aisladas)
$paginacionCode = file_get_contents(__DIR__ . '/../../Librerias/core/Paginacion.php');
$paginacionCode = preg_replace('/^<\?php\s*/', '', $paginacionCode);
$paginacionCode = str_replace("require_once BASE_URL.'/Librerias/core/Helpers.php';", '', $paginacionCode);
eval($paginacionCode);
require_once __DIR__ . '/../../Modelos/Planeacion/Procesos/PlanIndicativoModel.php';
require_once __DIR__ . '/../../Modelos/Planeacion/Procesos/BancoProyectosModel.php';
require_once __DIR__ . '/../../Modelos/Planeacion/Procesos/InscripcionProyectoModel.php';

// ---- Mini runner con aserciones estrictas ----

$passed = 0;
$failed = 0;

function assertSame($expected, $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf(
            "%s\n  Expected: %s\n  Actual:   %s",
            $msg !== '' ? $msg : 'Assertion failed',
            var_export($expected, true),
            var_export($actual, true)
        ));
    }
}

function assertTrue(bool $cond, string $msg = ''): void
{
    if (!$cond) {
        throw new RuntimeException($msg !== '' ? $msg : 'Expected true, got false');
    }
}

function runTest(string $name, callable $fn): void
{
    global $passed, $failed;
    PlaneacionTestDb::reset();
    try {
        $fn();
        $passed++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
    }
}

// =========================================================================
// 1. PlanIndicativoModel
// =========================================================================

runTest('plan_indicativo_insert_duplicado_y_rollback_transaccional', function () {
    $model = new PlanIndicativoModel();
    $payload = [
        'plan' => 2,
        'estado' => 'S',
        'lineas' => [20, 21],
        'indicadores' => [[
            'codigo' => '220100101',
            'nombre' => 'AULAS CONSTRUIDAS',
            'tipo' => 'Indicador',
            'sector' => '22',
            'programa' => '2201',
            'unidad' => 'NUMERO',
            'metas' => [[
                'codigo' => 'M01',
                'nombre' => 'CONSTRUIR 10 AULAS',
                'cantidad' => 10,
                'unidad' => 'NUMERO',
                'tipo_linea' => 'incremento',
                'linea_base' => 0,
                'tendencia' => 'acumulada',
                'cuatrenio' => [['periodo' => 2024, 'cantidad' => 10, 'observaciones' => '']]
            ]]
        ]]
    ];

    $id = $model->insertDatos($payload);
    assertTrue($id > 0, 'Debe insertar el plan indicativo');

    // Duplicado en el mismo PDT + sector + programa
    $dup = $model->insertDatos($payload);
    assertSame('existe', $dup, 'Debe rechazar plan indicativo duplicado');

    // Simular fallo al insertar metas en otro PDT -> debe revertir cabecera y líneas
    $payloadPdt1 = $payload;
    $payloadPdt1['plan'] = 1;
    $payloadPdt1['lineas'] = [10];
    PlaneacionTestDb::$failNextInsertOnTable = true;
    PlaneacionTestDb::$failTableName = 'plan_indicativo_det_metas';

    $threw = false;
    try {
        $model->insertDatos($payloadPdt1);
    } catch (Exception $e) {
        $threw = true;
    }
    assertTrue($threw, 'Debe propagar excepción cuando falla la transacción');

    $countCab = (int) PlaneacionTestDb::$pdo->query("SELECT COUNT(*) FROM plan_indicativo_cab WHERE pdt_id = 1")->fetchColumn();
    assertSame(0, $countCab, 'El rollback debe revertir la cabecera cuando fallan las metas');
});

runTest('plan_indicativo_update_atomico_y_select_buscar_sin_div0', function () {
    $model = new PlanIndicativoModel();
    $payload = [
        'plan' => 2,
        'estado' => 'S',
        'lineas' => [20],
        'indicadores' => [[
            'codigo' => '220100101',
            'nombre' => 'AULAS CONSTRUIDAS',
            'tipo' => 'Indicador',
            'sector' => '22',
            'programa' => '2201',
            'unidad' => 'NUMERO',
            'metas' => [[
                'codigo' => 'M01',
                'nombre' => 'META ORIGINAL',
                'cantidad' => 5,
                'unidad' => 'NUMERO',
                'tipo_linea' => 'incremento',
                'linea_base' => 0,
                'tendencia' => 'acumulada',
                'cuatrenio' => [['periodo' => 2024, 'cantidad' => 5, 'observaciones' => '']]
            ]]
        ]]
    ];

    $id = (int) $model->insertDatos($payload);

    // Fallo en actualización no debe borrar metas previas
    PlaneacionTestDb::$failNextInsertOnTable = true;
    PlaneacionTestDb::$failTableName = 'plan_indicativo_det_metas';
    try {
        $model->updateDatos($id, $payload);
    } catch (Exception $e) {
        // esperado
    }
    $countMetas = (int) PlaneacionTestDb::$pdo->query("SELECT COUNT(*) FROM plan_indicativo_det_metas WHERE plan_id = {$id}")->fetchColumn();
    assertSame(1, $countMetas, 'El rollback en updateDatos debe preservar las metas anteriores');

    // selectDatos debe generar exactamente 2024..2027 según vigencia_final
    $datos = $model->selectDatos($id);
    assertSame([2024, 2025, 2026, 2027], array_column($datos['cuatrenio'], 'periodo'), 'Cuatrenio debe usar vigencia_inicial..vigencia_final');

    // selectBuscar con intPaginas=0 ("Todo") y filtro por nombre de programa (no subprograma)
    $resTodo = $model->selectBuscar(0, 1, '', '', 'CALIDAD', '', '');
    assertSame(1, $resTodo['total_pages'], 'Paginación con Todo (0) no debe lanzar división por cero');
    assertSame(1, count($resTodo['data']), 'Filtro programa debe buscar por pro.nombre');
    assertSame('EJE SOCIAL', $resTodo['data'][0]['lineas'], 'Debe cargar líneas por lote');
    assertSame('22.01.001.01-AULAS CONSTRUIDAS', $resTodo['data'][0]['indicadores'], 'Debe formatear indicadores sin N+1');
});

// =========================================================================
// 2. HelperPlaneacion (aislamiento por PDT y estado)
// =========================================================================

runTest('helper_planeacion_filtra_por_pdt_y_estado_activo', function () {
    $model = new PlanIndicativoModel();
    // PDT 1 (activo)
    $model->insertDatos([
        'plan' => 1, 'estado' => 'S', 'lineas' => [10],
        'indicadores' => [[
            'codigo' => '220100101', 'nombre' => 'IND PDT 1', 'tipo' => 'Indicador',
            'sector' => '22', 'programa' => '2201', 'unidad' => 'UND', 'metas' => []
        ]]
    ]);
    // PDT 2 (activo)
    $idPdt2 = (int) $model->insertDatos([
        'plan' => 2, 'estado' => 'S', 'lineas' => [20],
        'indicadores' => [[
            'codigo' => '220100102', 'nombre' => 'IND PDT 2', 'tipo' => 'Indicador',
            'sector' => '22', 'programa' => '2201', 'unidad' => 'UND', 'metas' => []
        ]]
    ]);

    $indPdt2 = HelperPlaneacion::getIndicadores('2201', 2);
    assertSame(1, count($indPdt2), 'Debe devolver únicamente indicadores del PDT 2');
    assertSame('220100102', $indPdt2[0]['codigo']);
    assertSame('22', $indPdt2[0]['sector']);

    assertSame([2024, 2025, 2026, 2027], HelperPlaneacion::getCuatrenio($idPdt2));
    assertSame([2024, 2025, 2026, 2027], HelperPlaneacion::getCuatrenioPorPdt(2));
    assertSame([], HelperPlaneacion::getCuatrenio(9999), 'ID inexistente no debe fallar');
    assertSame([], HelperPlaneacion::getCuatrenioPorPdt(9999), 'PDT inexistente no debe fallar');

    // Paginación de sectores y programas del plan indicativo filtrados por PDT y sin div/0
    $secPdt2 = getPaginacionSectoresPlanIndicativo('0', '1', '', 2);
    assertSame(1, $secPdt2['total_pages']);
    assertSame(1, count($secPdt2['data']));
    assertSame(2, (int) $secPdt2['data'][0]['pdt_id']);

    $progPdt2 = getPaginacionProgramasPlanIndicativo('0', '1', '22', '', 2);
    assertSame(1, $progPdt2['total_pages']);
    assertSame(1, count($progPdt2['data']));
    assertSame('2201', $progPdt2['data'][0]['codigo']);
});

// =========================================================================
// 3. BancoProyectosModel
// =========================================================================

runTest('banco_proyectos_insert_update_select_buscar_y_select_datos', function () {
    $piModel = new PlanIndicativoModel();
    $piModel->insertDatos([
        'plan' => 2, 'estado' => 'S', 'lineas' => [20],
        'indicadores' => [[
            'codigo' => '220100101', 'nombre' => 'AULAS', 'tipo' => 'Indicador',
            'sector' => '22', 'programa' => '2201', 'unidad' => 'UND',
            'metas' => [[
                'codigo' => 'M01', 'nombre' => 'META AULAS', 'cantidad' => 4, 'unidad' => 'UND',
                'tipo_linea' => 'incremento', 'linea_base' => 0, 'tendencia' => 'acumulada',
                'cuatrenio' => [['periodo' => 2025, 'cantidad' => 4, 'observaciones' => '']]
            ]]
        ]]
    ]);

    $bpModel = new BancoProyectosModel();
    $proyecto = [
        'plan' => 2,
        'sector' => '22',
        'programa' => '2201',
        'subprograma' => '22010100',
        'bpin' => '2025000000001',
        'seccion' => '01',
        'dependencia' => '0101',
        'objeto' => 'MEJORAMIENTO DE AULAS ESCOLARES',
        'estado_proyecto' => 'viabilizado',
        'estado' => 'S',
        'fecha_registro' => '2025-02-10',
        'responsable' => 1,
        'rubros' => [[
            'indicador' => '220100101',
            'codigo' => '1.2.1.0.00',
            'valor' => 50000000,
            'codigo_meta' => 'M01',
            'medio_pago' => 'CSF',
            'vigencia' => 2025
        ]],
        'indicadores' => [[
            'codigo' => '220100101',
            'actividades' => [
                ['indicador' => '220100101', 'descripcion' => 'ADECUACION DE CUBIERTA']
            ]
        ]]
    ];

    $id = (int) $bpModel->insertDatos($proyecto);
    assertTrue($id > 0, 'Debe insertar proyecto en banco');
    assertSame('existe', $bpModel->insertDatos($proyecto), 'Debe rechazar BPIN duplicado en misma sección y dependencia');

    // Actualizar debe registrar fecha_actualizacion = hoy y conservar fecha_registro
    $proyecto['objeto'] = 'MEJORAMIENTO INTEGRAL DE AULAS';
    $updated = $bpModel->updateDatos($id, $proyecto);
    assertTrue((bool) $updated, 'Debe actualizar proyecto');

    $datos = $bpModel->selectDatos($id);
    assertSame('2025-02-10', $datos['fecha_registro'], 'Debe conservar fecha_registro');
    assertSame(date('Y-m-d'), $datos['fecha_actualizacion'], 'Debe asignar fecha_actualizacion actual');
    assertSame(1, count($datos['rubros']), 'Debe cargar rubros del proyecto');
    assertSame([2024, 2025, 2026, 2027], $datos['cuatrenio']);

    // selectBuscar con Todo (0) y sin campos bogus de plan indicativo
    $buscar = $bpModel->selectBuscar(0, 1, '', '', 'CALIDAD', '', '2025000000001');
    assertSame(1, $buscar['total_pages']);
    assertSame(1, count($buscar['data']));
    assertTrue(!array_key_exists('lineas', $buscar['data'][0]), 'No debe consultar plan_indicativo_det_lineas con id de banco de proyectos');
});

// =========================================================================
// 4. InscripcionProyectoModel (ciclo completo, regla cuatrenio y anulación)
// =========================================================================

runTest('inscripcion_proyecto_ciclo_cuatrenio_anulacion_y_certificados', function () {
    $piModel = new PlanIndicativoModel();
    $piModel->insertDatos([
        'plan' => 2, 'estado' => 'S', 'lineas' => [20],
        'indicadores' => [[
            'codigo' => '220100101', 'nombre' => 'AULAS', 'tipo' => 'Indicador',
            'sector' => '22', 'programa' => '2201', 'unidad' => 'UND',
            'metas' => [[
                'codigo' => 'M01', 'nombre' => 'META AULAS', 'cantidad' => 4, 'unidad' => 'UND',
                'tipo_linea' => 'incremento', 'linea_base' => 0, 'tendencia' => 'acumulada',
                'cuatrenio' => [['periodo' => 2025, 'cantidad' => 4, 'observaciones' => '']]
            ]]
        ]]
    ]);

    $bpModel = new BancoProyectosModel();
    $bpId = (int) $bpModel->insertDatos([
        'plan' => 2, 'sector' => '22', 'programa' => '2201', 'subprograma' => '22010100',
        'bpin' => '2025000000099', 'seccion' => '01', 'dependencia' => '0101',
        'objeto' => 'PROYECTO PRUEBA INSCRIPCION', 'estado_proyecto' => 'viabilizado',
        'estado' => 'S', 'fecha_registro' => '2025-01-15', 'responsable' => 1,
        'rubros' => [[
            'indicador' => '220100101', 'codigo' => '1.2.1.0.00', 'valor' => 80000000,
            'codigo_meta' => 'M01', 'medio_pago' => 'CSF', 'vigencia' => 2025
        ]],
        'indicadores' => [[
            'codigo' => '220100101',
            'actividades' => [['indicador' => '220100101', 'descripcion' => 'ACTIVIDAD PRINCIPAL']]
        ]]
    ]);

    $insModel = new InscripcionProyectoModel();

    // 1. Crear inscripción -> marca inscrito = 1
    $insId1 = (int) $insModel->insertDatos([
        'id' => $bpId, 'fecha' => '2025-02-01', 'valor_proyecto' => 80000000
    ]);
    assertTrue($insId1 > 0, 'Debe crear inscripción');
    $inscrito = (int) PlaneacionTestDb::$pdo->query("SELECT inscrito FROM plan_banco_proyectos WHERE id = {$bpId}")->fetchColumn();
    assertSame(1, $inscrito, 'Debe marcar plan_banco_proyectos.inscrito = 1');

    // 2. Intentar segunda inscripción en otra vigencia del mismo cuatrenio -> existe
    $dupOtroAnio = $insModel->insertDatos([
        'id' => $bpId, 'fecha' => '2026-02-01', 'valor_proyecto' => 80000000
    ]);
    assertSame('existe', $dupOtroAnio, 'Regla de negocio: solo 1 inscripción activa por proyecto en todo el cuatrenio');

    // 3. Con certificado CE expedido -> bloquea anulación y edición
    PlaneacionTestDb::$pdo->exec("INSERT INTO contrasolicitudproyecto (codigo, estado) VALUES (500, 'CE')");
    PlaneacionTestDb::$pdo->exec("INSERT INTO plan_certificado_metas (cab_id, banco_proyecto_id, periodo) VALUES (500, {$bpId}, '2025')");

    assertSame('con_certificado', $insModel->deleteDatos($insId1), 'No debe permitir anular con certificado CE');
    assertSame('bloqueado', $insModel->updateDatos($insId1, ['id' => $bpId, 'fecha' => '2025-03-01', 'valor_proyecto' => 80000000]), 'No debe permitir editar con certificado CE');

    // 4. Sin certificado CE -> anula y libera inscrito = 0
    PlaneacionTestDb::$pdo->exec("DELETE FROM plan_certificado_metas");
    $anulado = $insModel->deleteDatos($insId1);
    assertTrue($anulado === true, 'Debe anular inscripción sin certificados');
    $inscritoPost = (int) PlaneacionTestDb::$pdo->query("SELECT inscrito FROM plan_banco_proyectos WHERE id = {$bpId}")->fetchColumn();
    assertSame(0, $inscritoPost, 'Al anular debe liberar plan_banco_proyectos.inscrito = 0');
    assertSame('ya_anulado', $insModel->deleteDatos($insId1), 'No debe anular dos veces');
    assertSame('bloqueado', $insModel->updateDatos($insId1, ['id' => $bpId, 'fecha' => '2025-03-01', 'valor_proyecto' => 80000000]), 'No debe permitir editar una inscripción anulada');

    // 5. selectDatos sobre inscripción anulada sigue cargando el proyecto exacto (para vista/PDF con marca ANULADO)
    $detalleAnulado = $insModel->selectDatos($insId1);
    assertSame('N', $detalleAnulado['estado_inscripcion'], 'selectDatos debe retornar estado_inscripcion = N');
    assertSame('2025000000099', $detalleAnulado['bpin']);
    assertSame('ACTIVIDAD PRINCIPAL', $detalleAnulado['rubros'][0]['actividades'], 'Rubros debe incluir actividades para vista y PDF');

    // 6. Reinscribir proyecto liberado y verificar que selectBuscar muestra AMBAS inscripciones (anulada + nueva)
    $insId2 = (int) $insModel->insertDatos([
        'id' => $bpId, 'fecha' => '2025-04-01', 'valor_proyecto' => 80000000
    ]);
    assertTrue($insId2 > $insId1, 'Debe permitir reinscribir el proyecto tras anular la inscripción previa');

    $busqueda = $insModel->selectBuscar(0, 1, '', '', '', '2025000000099');
    assertSame(2, count($busqueda['data']), 'selectBuscar no debe colapsar inscripciones distintas por GROUP BY');
    assertSame(1, $busqueda['total_pages'], 'Paginación con Todo (0) debe devolver 1 página');
});

echo "\nResumen: {$passed} pasaron, {$failed} fallaron.\n";
exit($failed > 0 ? 1 : 0);
