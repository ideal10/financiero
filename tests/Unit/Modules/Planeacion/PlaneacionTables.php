<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas de los parámetros de planeación, con las columnas de producción,
 * y estos datos: periodo 1 (2024-2027) y periodo 2 (2020-2023, inactivo);
 * plan 1 del periodo 1, activo; líneas 1 y 2 del plan 1, activas. Nada está en
 * uso todavía.
 */
trait PlaneacionTables
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = ''");
        foreach ([
            'CREATE TABLE para_periodos_gobierno (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia_inicial YEAR NOT NULL, vigencia_final YEAR NOT NULL, estado CHAR(1) NOT NULL)',
            'CREATE TABLE plan_pdt (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre_pdt VARCHAR(100) NOT NULL, periodo_gobierno_id INT NOT NULL, nombre_mandatario TEXT NOT NULL,
                fecha_inicio DATE NOT NULL, fecha_final DATE NOT NULL, vision TEXT NOT NULL, objetivos TEXT NOT NULL, estado CHAR(1) NOT NULL)',
            'CREATE TABLE plan_eje_estrategico (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, pdt_id INT NOT NULL, nombre VARCHAR(100) NOT NULL, descripcion TEXT NOT NULL,
                prioridad INT(1) NOT NULL, color_representativo VARCHAR(11) NOT NULL, estado CHAR(1) NOT NULL)',
            "CREATE TABLE plan_indicativo_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, pdt_id INT NOT NULL, sector VARCHAR(3) NOT NULL, programa VARCHAR(5) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE plan_indicativo_det_lineas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, plan_id INT NOT NULL, linea_id INT NOT NULL)',
            'CREATE TABLE plan_indicativo_det_indicadores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, plan_id INT NOT NULL, codigo VARCHAR(200) NOT NULL DEFAULT \'\', nombre VARCHAR(200) NOT NULL DEFAULT \'\', unidad VARCHAR(50) NOT NULL DEFAULT \'\')',
            "CREATE TABLE plan_indicativo_det_metas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, plan_id INT NOT NULL, codigo VARCHAR(200) NOT NULL DEFAULT '', indicador VARCHAR(20) NOT NULL DEFAULT '',
                nombre VARCHAR(200) NOT NULL DEFAULT '', cantidad DOUBLE NOT NULL DEFAULT 0, cuatrenio TEXT, tipo_linea VARCHAR(50) NOT NULL DEFAULT '', linea_base FLOAT NOT NULL DEFAULT 0, tendencia VARCHAR(20) NOT NULL DEFAULT '')",
            "CREATE TABLE plan_banco_proyectos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, pdt_id INT NOT NULL, bpin VARCHAR(200) NOT NULL, objeto TEXT NOT NULL, estado_proyecto VARCHAR(20) NOT NULL,
                estado VARCHAR(1) NOT NULL DEFAULT 'S', inscrito TINYINT(1) NOT NULL DEFAULT 1, sector VARCHAR(2) NOT NULL DEFAULT '', programa VARCHAR(5) NOT NULL DEFAULT '', subprograma VARCHAR(8) NOT NULL DEFAULT '',
                seccion VARCHAR(5) NOT NULL DEFAULT '', dependencia VARCHAR(2) NOT NULL DEFAULT '', fecha_registro DATE, fecha_actualizacion DATE, responsable INT NOT NULL DEFAULT 0)",
            "CREATE TABLE plan_banco_proyectos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco_proyecto_id INT NOT NULL, valor DOUBLE NOT NULL, inicial DOUBLE NOT NULL DEFAULT 0, adicion DOUBLE NOT NULL DEFAULT 0, reduccion DOUBLE NOT NULL DEFAULT 0, credito DOUBLE NOT NULL DEFAULT 0, contracredito DOUBLE NOT NULL DEFAULT 0, indicador VARCHAR(20) NOT NULL DEFAULT '', meta VARCHAR(200) NOT NULL DEFAULT '',
                fuente VARCHAR(100) NOT NULL DEFAULT '', medio_pago VARCHAR(3) NOT NULL DEFAULT '', vigencia VARCHAR(4) NOT NULL DEFAULT '')",
            'CREATE TABLE plan_banco_proyectos_det_actividades (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco_proyecto_id INT NOT NULL, indicador VARCHAR(20) NOT NULL, descripcion TEXT NOT NULL)',
            "CREATE TABLE pptouniejecu (id_cc VARCHAR(5) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            "CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5) NOT NULL, id_unidad_ejecutora VARCHAR(5) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', vigencia VARCHAR(4) NOT NULL)",
            "CREATE TABLE planacareas (codarea INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombrearea VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            "CREATE TABLE plan_inscripcion_proyectos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco_proyecto_id INT NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', valor DOUBLE NOT NULL DEFAULT 0, fecha DATE, vigencia INT NOT NULL DEFAULT 0)",
            "CREATE TABLE plan_solicitud_proyectos_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, pdt_id INT NOT NULL, objeto TEXT NOT NULL, total DOUBLE NOT NULL, fecha_solicitud DATE NOT NULL, fecha_vencimiento DATE NOT NULL,
                solicita INT NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', sector VARCHAR(2) NOT NULL, programa VARCHAR(4) NOT NULL, numero_vigencia_futura TEXT NOT NULL, objeto_vigencia_futura TEXT NOT NULL, total_vigencia_futura DOUBLE NOT NULL)",
            "CREATE TABLE plan_solicitud_proyectos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL, sector VARCHAR(2) NOT NULL, programa VARCHAR(4) NOT NULL, producto VARCHAR(7) NOT NULL, valor DOUBLE NOT NULL,
                fuente VARCHAR(100) NOT NULL, meta VARCHAR(100) NOT NULL, indicador VARCHAR(20) NOT NULL, banco_proyecto_id INT NOT NULL, medio_pago VARCHAR(3) NOT NULL DEFAULT 'CSF')",
            'CREATE TABLE plan_solicitud_proyectos_det_actividades (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL, producto VARCHAR(20) NOT NULL, descripcion TEXT NOT NULL, indicador VARCHAR(20) NOT NULL, banco_proyecto_id INT NOT NULL)',
            'CREATE TABLE plan_solicitud_proyectos_cab_vigencias_futuras (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL, vigencia VARCHAR(4) NOT NULL, sector TEXT NOT NULL, proyecto TEXT NOT NULL, fuente TEXT NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE contrasolicitudproyecto (codigo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codsolicitud VARCHAR(50) NOT NULL, codproyecto VARCHAR(50) NOT NULL, vigencia VARCHAR(20) NOT NULL, estado VARCHAR(20) NOT NULL, fecha VARCHAR(50) NOT NULL,
                val_actividad DOUBLE NOT NULL, apor_convenio DOUBLE NOT NULL, apor_municipio DOUBLE NOT NULL, observaciones VARCHAR(900) NOT NULL, descripcion VARCHAR(200) NOT NULL, fecha_certi VARCHAR(60) NOT NULL, tipo VARCHAR(20) NOT NULL,
                metascert VARCHAR(200) NOT NULL, solicitud_id INT NOT NULL, pdt_id INT NOT NULL, consecutivo INT NOT NULL)',
            'CREATE TABLE plan_solicitud_cdp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consecutivo INT NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE plan_solicitud_cdp_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_solicitud_cdp INT NOT NULL, certificado_id INT NOT NULL DEFAULT 0)',
            'CREATE TABLE plan_certificado_metas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cab_id INT NOT NULL, codigo VARCHAR(200) NOT NULL, producto VARCHAR(20) NOT NULL, indicador VARCHAR(20) NOT NULL, periodo VARCHAR(20) NOT NULL, cantidad DOUBLE NOT NULL, banco_proyecto_id INT NOT NULL)',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(11) NOT NULL, indicador_producto VARCHAR(200) NOT NULL, unidad_medida VARCHAR(30) NOT NULL)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL, version INT NOT NULL DEFAULT 1)',
            'CREATE TABLE ccpproyectospresupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idunidadej VARCHAR(2) NOT NULL, codigo VARCHAR(50) NOT NULL, vigencia INT NOT NULL, nombre VARCHAR(500) NOT NULL DEFAULT \'\')',
            'CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT NOT NULL, id_fuente VARCHAR(20) NOT NULL, valorcsf DOUBLE NOT NULL, valorssf DOUBLE NOT NULL, indicador_producto VARCHAR(11) NOT NULL, metas VARCHAR(20) NOT NULL, vigencia_gasto VARCHAR(5) NOT NULL)',
            ...array_map(static fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, bpim VARCHAR(50) NOT NULL, seccion_presupuestal VARCHAR(5) NOT NULL, vigencia VARCHAR(4) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL,
                programatico VARCHAR(20) NOT NULL, meta VARCHAR(50) NOT NULL, fuente VARCHAR(50) NOT NULL, medio_pago VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, tipo VARCHAR(2) NOT NULL, tipo_cuenta VARCHAR(2) NOT NULL, id_acuerdo INT NOT NULL)", ['ccpet_adiciones', 'ccpet_reducciones', 'ccpet_traslados', 'plan_adiciones', 'plan_reducciones', 'plan_traslados']),
            'CREATE TABLE plan_acuerdos (id_acuerdo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo INT NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE ccpetacuerdos (id_acuerdo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo INT NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, plan_acuerdo_id SMALLINT NOT NULL)',
            'CREATE TABLE ccpetcdp_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, bpim VARCHAR(50) NOT NULL, seccion_presupuestal VARCHAR(5) NOT NULL, vigencia VARCHAR(4) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL,
                indicador_producto VARCHAR(20) NOT NULL, meta VARCHAR(50) NOT NULL, fuente VARCHAR(50) NOT NULL, medio_pago VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, tipo_mov VARCHAR(5) NOT NULL)',
            'CREATE TABLE planaccargos (codcargo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codpadre INT NOT NULL, nombrecargo VARCHAR(100) NOT NULL, dependencia INT NOT NULL, estado VARCHAR(2) NOT NULL)',
            'CREATE TABLE planestructura_terceros (codestter INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codcargo VARCHAR(20) NOT NULL, cedulanit VARCHAR(20) NOT NULL, estado VARCHAR(3) NOT NULL)',
            'CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)',
            'CREATE TABLE ccpetsectores (codigo VARCHAR(3) NOT NULL, nombre VARCHAR(100) NOT NULL)',
            "CREATE TABLE ccpetprogramas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5) NOT NULL, nombre VARCHAR(100) NOT NULL, codigo_subprograma VARCHAR(5) NOT NULL DEFAULT '', nombre_subprograma VARCHAR(200) NOT NULL DEFAULT '')",
            'CREATE TABLE configbasica (representante VARCHAR(100) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('para_periodos_gobierno')->insert([
            ['vigencia_inicial' => 2024, 'vigencia_final' => 2027, 'estado' => 'S'],
            ['vigencia_inicial' => 2020, 'vigencia_final' => 2023, 'estado' => 'N'],
        ]);
        $this->db->table('plan_pdt')->insert([
            'nombre_pdt' => 'PLAN UNO', 'periodo_gobierno_id' => 1, 'nombre_mandatario' => 'Ana Ruiz', 'fecha_inicio' => '2024-01-01', 'fecha_final' => '2027-12-31',
            'vision' => 'UN MUNICIPIO MEJOR', 'objetivos' => '["Salud","Vías"]', 'estado' => 'S',
        ]);
        $this->db->table('plan_eje_estrategico')->insert([
            ['pdt_id' => 1, 'nombre' => 'SOCIAL', 'descripcion' => 'LO SOCIAL', 'prioridad' => 2, 'color_representativo' => '#255290', 'estado' => 'S'],
            ['pdt_id' => 1, 'nombre' => 'AMBIENTE', 'descripcion' => 'LO VERDE', 'prioridad' => 1, 'color_representativo' => '00aa33', 'estado' => 'S'],
        ]);
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(13, 458, 7, '10.0.0.1', '2026-12-23 10:00:00');
    }

    /** Un plan indicativo del plan 1 con la línea 1. */
    private function usarPlan(string $estado = 'S'): void
    {
        $id = $this->db->table('plan_indicativo_cab')->insertGetId(['pdt_id' => 1, 'sector' => '19', 'programa' => '1905', 'estado' => $estado]);
        $this->db->table('plan_indicativo_det_lineas')->insert(['plan_id' => $id, 'linea_id' => 1]);
    }

    /**
     * La única entrada de auditoría: su acción, su consecutivo y su detalle.
     *
     * @return array{string, string, string}
     */
    private function auditado(): array
    {
        $entrada = $this->db->table('auditoria')->sole();

        return [(string) $entrada->accion, (string) $entrada->consecutivo, (string) $entrada->detalle];
    }

    /**
     * La acción se rechaza por ese campo y no escribe nada.
     *
     * @param  class-string<\Throwable>  $error
     */
    private function rechaza(callable $accion, string $error, string $campo, string $tabla): void
    {
        $antes = $this->db->table($tabla)->orderBy('id')->get()->all();
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (\RuntimeException $excepcion) {
            $this->assertInstanceOf($error, $excepcion);
            $this->assertSame($campo, $excepcion->campo ?? null, $excepcion->getMessage());
        }
        $this->assertEquals($antes, $this->db->table($tabla)->orderBy('id')->get()->all());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }
}
