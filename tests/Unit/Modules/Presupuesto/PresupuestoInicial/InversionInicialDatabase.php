<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\PresupuestoInicial\InversionInicialQuery;
use Modules\Presupuesto\PresupuestoInicial\InversionInicialRecorder;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable para Inicial de inversión, con las columnas de
 * producción de las tablas que se escriben, en modo estricto.
 *
 * Plan de desarrollo 1 (el 2 está inactivo): el plan indicativo 1 (sector 19,
 * programa 1905) en la línea 2, con los indicadores 190500100 y 190500200
 * (este por su meta M2); el plan indicativo 2 (sector 45, programa 4599) en
 * las líneas 1 y 2, con el indicador 459903100 (también por su meta M1).
 *
 * Banco de proyectos: B1 "Proyecto salud" (1905, dependencia 21), B2
 * "Proyecto gobierno" y B5 "Proyecto archivo" (4599, dependencia 16), todos
 * de la sección 16; B3 está inactivo y B4 no tiene inscripción activa. B5 se
 * inscribió antes que B2.
 *
 * Planeación 2026: B1 190500100 1.2.1 = 100 + 50, B1 190500200 1.3.2 = 70,
 * B2 459903100 1.2.1 = 300 y 60 (de la meta M1), B5 459903100 1.3.2 = 400;
 * en 2025, B2 = 9.
 *
 * Presupuesto 2026 de B2 (proyecto 1, dependencia 16): 1.2.1 con situación
 * de fondos 250 (meta 0), sin situación 30 (meta vacía), 999 de la meta X,
 * 77 de la meta M1 y 5 guardado por el producto 4599031; el proyecto 2,
 * inactivo, tiene 1000. Las tablas de la ejecución presupuestal
 * (modificaciones, CDP, RP, órdenes de pago y egresos de nómina) están
 * vacías.
 */
trait InversionInicialDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function inversionDatabase(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
        $cuentas = fn (string $tabla): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), nombre VARCHAR(600), tipo VARCHAR(1), codigo_auxiliar VARCHAR(100), nombre_auxiliar VARCHAR(1000), dependencia VARCHAR(3))";
        foreach ([
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
            "CREATE TABLE ccpproyectospresupuesto (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idunidadej VARCHAR(2) NOT NULL, codigo VARCHAR(50) NOT NULL, vigencia INT NOT NULL,
                nombre VARCHAR(200) NOT NULL, descripcion VARCHAR(500) NOT NULL, valortotal DOUBLE NOT NULL, aprobado ENUM('N','S') NOT NULL, estado ENUM('S','N') NOT NULL
            )",
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT NOT NULL, id_fuente VARCHAR(20) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL,
                rubro VARCHAR(100) NOT NULL, clasificacion INT NOT NULL, seccion VARCHAR(30) NOT NULL, divicion VARCHAR(30) NOT NULL, grupo VARCHAR(30) NOT NULL,
                clase VARCHAR(30) NOT NULL, subclase VARCHAR(30) NOT NULL, subproducto VARCHAR(30) NOT NULL, identidad INT NOT NULL, nitentidad VARCHAR(15) NOT NULL,
                codigocuin VARCHAR(20) NOT NULL, valorcsf DOUBLE NOT NULL, valorssf DOUBLE NOT NULL, estado ENUM('S','N') NOT NULL, indicador_producto VARCHAR(11) NOT NULL,
                metas VARCHAR(20) NOT NULL, politicas_publicas VARCHAR(12) NOT NULL, vigencia_gasto VARCHAR(5) NOT NULL, detalle_sectorial VARCHAR(25) NOT NULL,
                area VARCHAR(10) DEFAULT NULL, sectorial_gasto VARCHAR(25) NOT NULL DEFAULT '0'
            )",
            "CREATE TABLE ccpproyectospresupuesto_productos (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT NOT NULL, sector VARCHAR(3) NOT NULL, programa VARCHAR(5) NOT NULL,
                subprograma VARCHAR(5) NOT NULL, producto VARCHAR(10) NOT NULL, indicador VARCHAR(11) NOT NULL, estado ENUM('S','N') NOT NULL, valortotal DOUBLE NOT NULL
            )",
            'CREATE TABLE plan_pdt (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre_pdt VARCHAR(200), fecha_inicio DATE, estado VARCHAR(1))',
            'CREATE TABLE plan_eje_estrategico (id INT NOT NULL PRIMARY KEY, nombre VARCHAR(200))',
            'CREATE TABLE plan_indicativo_cab (id INT NOT NULL PRIMARY KEY, pdt_id INT, sector VARCHAR(5), programa VARCHAR(5))',
            'CREATE TABLE plan_indicativo_det_lineas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, plan_id INT, linea_id INT)',
            'CREATE TABLE plan_indicativo_det_indicadores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20), plan_id INT)',
            'CREATE TABLE plan_indicativo_det_metas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20), nombre VARCHAR(300), indicador VARCHAR(20), plan_id INT)',
            'CREATE TABLE ccpetsectores (codigo VARCHAR(5), nombre VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(5), nombre VARCHAR(200), codigo_subprograma VARCHAR(5), nombre_subprograma VARCHAR(200))',
            'CREATE TABLE ccpetproductos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cod_producto VARCHAR(10), producto VARCHAR(300), codigo_indicador VARCHAR(20), indicador_producto VARCHAR(300))',
            'CREATE TABLE plan_banco_proyectos (id INT NOT NULL PRIMARY KEY, bpin VARCHAR(50), objeto VARCHAR(1000), programa VARCHAR(5), dependencia VARCHAR(5), seccion VARCHAR(5), estado VARCHAR(1), pdt_id INT)',
            "CREATE TABLE plan_inscripcion_proyectos (id INT NOT NULL PRIMARY KEY, banco_proyecto_id INT, estado VARCHAR(1) DEFAULT 'S')",
            "CREATE TABLE plan_banco_proyectos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco_proyecto_id INT, indicador VARCHAR(20), fuente VARCHAR(100), inicial DOUBLE, valor DOUBLE, meta VARCHAR(200), medio_pago VARCHAR(3) DEFAULT 'CSF', vigencia VARCHAR(4))",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE ppto_codigos_sectoriales (codigo VARCHAR(25), concepto VARCHAR(300), sector VARCHAR(20))',
            'CREATE TABLE cuipo_sec_prog_gastos (codigo VARCHAR(25), concepto VARCHAR(300))',
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            "CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT NOT NULL DEFAULT 2026, id_unidad_ejecutora VARCHAR(5) NOT NULL DEFAULT '16')",
            'CREATE TABLE pptouniejecu (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_cc VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpet_politicapublica (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpet_parametros_rubro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE configbasica (meta INT)',
            ...array_map(
                fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5),
                bpim VARCHAR(50), fuente VARCHAR(50), programatico VARCHAR(20), meta VARCHAR(20) NOT NULL DEFAULT '', medio_pago VARCHAR(3), codigo_vigenciag VARCHAR(5) NOT NULL DEFAULT '1', tipo_cuenta VARCHAR(1) NOT NULL DEFAULT 'G')",
                ['ccpet_adiciones', 'ccpet_reducciones', 'ccpet_traslados']
            ),
            ...array_map(fn (string $tabla): string => "CREATE TABLE {$tabla} (consvigencia INT, vigencia VARCHAR(4), tipo_mov VARCHAR(3))", ['ccpetcdp', 'ccpetrp']),
            ...array_map(
                fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT, vigencia VARCHAR(4), tipo_mov VARCHAR(3),
                seccion_presupuestal VARCHAR(5), bpim VARCHAR(50), fuente VARCHAR(50), indicador_producto VARCHAR(20), meta VARCHAR(20) NOT NULL DEFAULT '', medio_pago VARCHAR(3), codigo_vigenciag VARCHAR(5) NOT NULL DEFAULT '1')",
                ['ccpetcdp_detalle', 'ccpetrp_detalle']
            ),
            'CREATE TABLE tesoordenpago (id_orden INT PRIMARY KEY, estado VARCHAR(1))',
            "CREATE TABLE tesoordenpago_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5), bpim VARCHAR(50),
                fuente VARCHAR(50), indicador_producto VARCHAR(20), meta VARCHAR(20) NOT NULL DEFAULT '', medio_pago VARCHAR(3), codigo_vigenciag VARCHAR(5) NOT NULL DEFAULT '1')",
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoegresosnomina_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, seccion_presupuestal VARCHAR(5), bpin VARCHAR(50),
                fuente VARCHAR(50), indicador_producto VARCHAR(20), meta VARCHAR(20) NOT NULL DEFAULT '', medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5) NOT NULL DEFAULT '1')",
            $cuentas('cuentasccpet'),
            $cuentas('cuentasingresosccpet'),
        ] as $sql) {
            $this->db->statement($sql);
        }

        $this->db->table('configbasica')->insert(['meta' => 0]);
        $this->db->table('plan_pdt')->insert([
            ['nombre_pdt' => 'Plan 2024-2027', 'fecha_inicio' => '2024-05-30', 'estado' => 'S'],
            ['nombre_pdt' => 'Plan viejo', 'fecha_inicio' => '2020-01-01', 'estado' => 'N'],
        ]);
        $this->db->table('plan_eje_estrategico')->insert([['id' => 1, 'nombre' => 'Línea uno'], ['id' => 2, 'nombre' => 'Línea dos']]);
        $this->db->table('plan_indicativo_cab')->insert([
            ['id' => 1, 'pdt_id' => 1, 'sector' => '19', 'programa' => '1905'],
            ['id' => 2, 'pdt_id' => 1, 'sector' => '45', 'programa' => '4599'],
            ['id' => 3, 'pdt_id' => 2, 'sector' => '45', 'programa' => '4599'],
        ]);
        $this->db->table('plan_indicativo_det_lineas')->insert([
            ['plan_id' => 1, 'linea_id' => 2], ['plan_id' => 2, 'linea_id' => 1], ['plan_id' => 2, 'linea_id' => 2], ['plan_id' => 3, 'linea_id' => 1],
        ]);
        $this->db->table('plan_indicativo_det_indicadores')->insert([
            ['codigo' => '190500100', 'plan_id' => 1], ['codigo' => '459903100', 'plan_id' => 2], ['codigo' => '', 'plan_id' => 2],
        ]);
        $this->db->table('plan_indicativo_det_metas')->insert([
            ['codigo' => 'M1', 'nombre' => 'Meta archivo', 'indicador' => '459903100', 'plan_id' => 2],
            ['codigo' => 'M2', 'nombre' => 'Meta salud', 'indicador' => '190500200', 'plan_id' => 1],
        ]);
        $this->db->table('ccpetsectores')->insert([['codigo' => '19', 'nombre' => 'Salud'], ['codigo' => '45', 'nombre' => 'Gobierno']]);
        $this->db->table('ccpetprogramas')->insert([
            ['codigo' => '1905', 'nombre' => 'Salud pública', 'codigo_subprograma' => '1000', 'nombre_subprograma' => 'Sub salud'],
            ['codigo' => '4599', 'nombre' => 'Fortalecimiento', 'codigo_subprograma' => '1000', 'nombre_subprograma' => 'Sub gobierno'],
        ]);
        $this->db->table('ccpetproductos')->insert([
            ['cod_producto' => '1905001', 'producto' => 'Servicio de salud', 'codigo_indicador' => '190500100', 'indicador_producto' => 'Personas atendidas'],
            ['cod_producto' => '1905002', 'producto' => 'Servicio de vacunación', 'codigo_indicador' => '190500200', 'indicador_producto' => 'Personas vacunadas'],
            ['cod_producto' => '4599031', 'producto' => 'Servicio de archivo', 'codigo_indicador' => '459903100', 'indicador_producto' => 'Archivos organizados'],
            ['cod_producto' => '4599031', 'producto' => 'Otro nombre', 'codigo_indicador' => '459903100', 'indicador_producto' => 'Otro nombre'],
        ]);
        $proyecto = fn (int $id, string $bpin, string $objeto, string $programa, string $dependencia, string $estado = 'S'): array => [
            'id' => $id, 'bpin' => $bpin, 'objeto' => $objeto, 'programa' => $programa, 'dependencia' => $dependencia, 'seccion' => '16', 'estado' => $estado, 'pdt_id' => 1,
        ];
        $this->db->table('plan_banco_proyectos')->insert([
            $proyecto(1, 'B1', 'Proyecto salud', '1905', '21'),
            $proyecto(2, 'B2', 'Proyecto gobierno', '4599', '16'),
            $proyecto(3, 'B3', 'Proyecto inactivo', '4599', '16', 'N'),
            $proyecto(4, 'B4', 'Proyecto sin inscribir', '4599', '16'),
            $proyecto(5, 'B5', 'Proyecto archivo', '4599', '16'),
        ]);
        $this->db->table('plan_inscripcion_proyectos')->insert([
            ['id' => 1, 'banco_proyecto_id' => 5, 'estado' => 'S'], ['id' => 2, 'banco_proyecto_id' => 2, 'estado' => 'S'],
            ['id' => 3, 'banco_proyecto_id' => 1, 'estado' => 'S'], ['id' => 4, 'banco_proyecto_id' => 3, 'estado' => 'S'],
            ['id' => 5, 'banco_proyecto_id' => 4, 'estado' => 'N'], ['id' => 6, 'banco_proyecto_id' => 2, 'estado' => 'S'],
        ]);
        $planeacion = fn (int $proyecto, string $indicador, string $fuente, float $valor, string $meta = '', string $vigencia = '2026'): array => [
            'banco_proyecto_id' => $proyecto, 'indicador' => $indicador, 'fuente' => $fuente, 'inicial' => $valor, 'valor' => $valor + 999, 'meta' => $meta, 'vigencia' => $vigencia,
        ];
        $this->db->table('plan_banco_proyectos_det')->insert([
            $planeacion(1, '190500100', '1.2.1', 100),
            $planeacion(1, '190500100', '1.2.1', 50),
            $planeacion(1, '190500200', '1.3.2', 70),
            $planeacion(2, '459903100', '1.2.1', 300),
            $planeacion(2, '459903100', '1.2.1', 60, 'M1'),
            $planeacion(5, '459903100', '1.3.2', 400),
            $planeacion(3, '459903100', '1.2.1', 800),
            $planeacion(4, '459903100', '1.2.1', 900),
            $planeacion(2, '459903100', '1.2.1', 9, '', '2025'),
        ]);
        $this->db->table('ccpproyectospresupuesto')->insert([
            ['id' => 1, 'idunidadej' => '16', 'codigo' => 'B2', 'vigencia' => 2026, 'nombre' => 'B2 presupuesto', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'N', 'estado' => 'S'],
            ['id' => 2, 'idunidadej' => '16', 'codigo' => 'B2', 'vigencia' => 2026, 'nombre' => 'B2 anulado', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'N', 'estado' => 'N'],
        ]);
        $detalle = fn (int $proyecto, string $medio, float $valor, string $meta, string $indicador = '459903100'): array => [
            'codproyecto' => $proyecto, 'id_fuente' => '1.2.1', 'medio_pago' => $medio, 'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '',
            'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '',
            'valorcsf' => $medio === 'CSF' ? $valor : 0, 'valorssf' => $medio === 'SSF' ? $valor : 0, 'estado' => 'S', 'indicador_producto' => $indicador,
            'metas' => $meta, 'politicas_publicas' => '1000', 'vigencia_gasto' => '1', 'detalle_sectorial' => '0', 'sectorial_gasto' => '0',
        ];
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            $detalle(1, 'CSF', 250, '0'),
            $detalle(1, 'SSF', 30, ''),
            $detalle(1, 'CSF', 999, 'X'),
            $detalle(1, 'CSF', 77, 'M1'),
            $detalle(1, 'CSF', 5, '', '4599031'),
            $detalle(2, 'CSF', 1000, '0'),
        ]);
        $this->db->table('ccpet_fuentes_cuipo')->insert([
            ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD'], ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP'], ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD viejo'],
        ]);
        $this->db->table('ppto_codigos_sectoriales')->insert([
            ['codigo' => '0', 'concepto' => 'NO APLICA', 'sector' => 'NO APLICA'],
            ['codigo' => '19.01.17', 'concepto' => 'Atención en salud', 'sector' => 'SALUD'],
            ['codigo' => '22.01.01', 'concepto' => 'Educación básica', 'sector' => 'EDUCACION'],
        ]);
        $this->db->table('cuipo_sec_prog_gastos')->insert([['codigo' => '10', 'concepto' => 'Otros'], ['codigo' => '0', 'concepto' => 'NO APLICA'], ['codigo' => '2', 'concepto' => 'Salud pública']]);
        $this->db->table('admbloqueoanio')->insert([['anio' => '2025', 'bloqueado' => 'S'], ['anio' => '2026', 'bloqueado' => 'N']]);
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'Administración central', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '21', 'nombre' => 'Fondo de salud', 'estado' => 'S'],
        ]);
        $this->db->table('pptouniejecu')->insert([
            ['id_cc' => '16', 'nombre' => 'Unidad central', 'estado' => 'S'], ['id_cc' => '18', 'nombre' => 'Concejo', 'estado' => 'S'],
        ]);
        $this->db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'VIGENCIA ACTUAL'], ['codigo' => '2', 'nombre' => 'RESERVAS']]);
        $this->db->table('ccpet_politicapublica')->insert([['codigo' => '1000', 'nombre' => 'NO APLICA'], ['codigo' => '8111', 'nombre' => 'Posconflicto']]);
        $this->db->table('ccpet_parametros_rubro')->insert([
            'tipo' => 'inversion', 'cuenta' => 0, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 1, 'bpin' => 1, 'meta' => 1, 'subprograma' => 1,
        ]);
    }

    private function query(): InversionInicialQuery
    {
        return new InversionInicialQuery($this->db);
    }

    private function recorder(): InversionInicialRecorder
    {
        return new InversionInicialRecorder($this->db, $this->query());
    }

    private static function auditoria(int $modulo = 3): AuditContext
    {
        return new AuditContext($modulo, 7, 1, '127.0.0.1', '2026-12-20 10:00:00');
    }
}
