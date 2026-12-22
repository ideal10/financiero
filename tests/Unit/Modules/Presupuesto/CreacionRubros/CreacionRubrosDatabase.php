<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\CreacionRubros;

use Illuminate\Database\Connection;
use Modules\Presupuesto\CreacionRubros\RubrosExistentesQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable para la creación de rubros, con los catálogos, el
 * banco de proyectos y las tablas que se escriben con las columnas de
 * producción, en modo estricto: falla una escritura que omita una columna
 * obligatoria.
 *
 * Datos: vigencia 2026; cuentas de gastos 2.1.1.01 (C, versión 2),
 * 2.1.1 (A) y 2.9.9 (versión 1, vieja); ingresos 1.1.01 (seleccionada) y
 * 1.1.02 (no seleccionada); fuentes 1.2.1 y 1.3.2 (versión 1) y 9.9 (versión
 * 2); dependencias 16 (activa en 2026), 17 (inactiva) y 18 (de 2025);
 * proyecto inscrito 2026000001 (id 1, sector 40, programa 4003) con el
 * indicador 4003017000 y la meta M1 en 2026, y 2026000002 sin inscribir.
 */
trait CreacionRubrosDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function creacionDatabase(bool $usaMeta = false): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
        $inicial = fn (string $tabla, string $extra): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
            vigencia_gasto VARCHAR(45) NOT NULL, medio_pago VARCHAR(45) NOT NULL, vigencia VARCHAR(4) NOT NULL, producto_servicio VARCHAR(45) NOT NULL,
            valor DOUBLE NOT NULL, finalizar ENUM('N','S','F') NOT NULL, {$extra})";
        $modificacion = fn (string $tabla): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, cuenta VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL,
            seccion_presupuestal VARCHAR(3) NOT NULL, codigo_vigenciag VARCHAR(10) NOT NULL, medio_pago VARCHAR(3) NOT NULL,
            bpim VARCHAR(20) NOT NULL DEFAULT '', programatico VARCHAR(30) NOT NULL DEFAULT '', meta VARCHAR(200) NOT NULL DEFAULT '')";
        foreach ([
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
            "CREATE TABLE configbasica (meta INT NOT NULL DEFAULT 0, area VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE ccpet_parametros_rubro (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20) NOT NULL, cuenta INT NOT NULL, fuente INT NOT NULL, dependencia INT NOT NULL,
                vigencia INT NOT NULL, medio_pago INT NOT NULL, indicador INT NOT NULL, bpin INT NOT NULL, meta INT NOT NULL, subprograma INT NOT NULL
            )',
            'CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), codigo_auxiliar VARCHAR(20), nombre VARCHAR(200),
                nombre_auxiliar VARCHAR(200), dependencia VARCHAR(5), tipo VARCHAR(1), version INT)',
            'CREATE TABLE cuentasingresosccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), codigo_auxiliar VARCHAR(20), nombre VARCHAR(200),
                nombre_auxiliar VARCHAR(200), dependencia VARCHAR(5), tipo VARCHAR(1), version INT)',
            'CREATE TABLE cuentasingresosccpetseleccionadas (codigo VARCHAR(50))',
            "CREATE TABLE cuentasgastosccpetseleccionadas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), nombre VARCHAR(600), tipo VARCHAR(1), dependencia VARCHAR(3) NOT NULL DEFAULT '01')",
            $inicial('ccpetinicialgastosfun', 'area VARCHAR(10) NULL'),
            $inicial('ccpetinicialing', 'cuenta_cuin VARCHAR(100) NULL'),
            $modificacion('ccpet_adiciones'),
            $modificacion('ccpet_reducciones'),
            $modificacion('ccpet_traslados'),
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(30), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(10), nombre VARCHAR(100), version INT)',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia VARCHAR(4))',
            "CREATE TABLE ccpproyectospresupuesto (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idunidadej VARCHAR(2) NOT NULL, codigo VARCHAR(50) NOT NULL, vigencia INT NOT NULL,
                nombre VARCHAR(200) NOT NULL, descripcion VARCHAR(500) NOT NULL, valortotal DOUBLE NOT NULL, aprobado ENUM('N','S') NOT NULL, estado ENUM('S','N') NOT NULL
            )",
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT NOT NULL, id_fuente VARCHAR(20) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL,
                rubro VARCHAR(100) NOT NULL, clasificacion INT NOT NULL, seccion VARCHAR(30) NOT NULL, divicion VARCHAR(30) NOT NULL, grupo VARCHAR(30) NOT NULL,
                clase VARCHAR(30) NOT NULL, subclase VARCHAR(30) NOT NULL, subproducto VARCHAR(30) NOT NULL, identidad INT NOT NULL, nitentidad VARCHAR(15) NOT NULL,
                codigocuin VARCHAR(20) NOT NULL, valorcsf DOUBLE NOT NULL, valorssf DOUBLE NOT NULL, estado ENUM('S','N') NOT NULL,
                indicador_producto VARCHAR(11) NOT NULL, metas VARCHAR(20) NOT NULL, politicas_publicas VARCHAR(12) NOT NULL, vigencia_gasto VARCHAR(5) NOT NULL,
                detalle_sectorial VARCHAR(25) NOT NULL, area VARCHAR(10) NULL, sectorial_gasto VARCHAR(25) NOT NULL DEFAULT '0'
            )",
            "CREATE TABLE ccpproyectospresupuesto_productos (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT NOT NULL, sector VARCHAR(3) NOT NULL, programa VARCHAR(5) NOT NULL,
                subprograma VARCHAR(5) NOT NULL, producto VARCHAR(10) NOT NULL, indicador VARCHAR(11) NOT NULL, estado ENUM('S','N') NOT NULL, valortotal DOUBLE NOT NULL
            )",
            'CREATE TABLE plan_pdt (id INT NOT NULL PRIMARY KEY)',
            'CREATE TABLE ccpetsectores (codigo VARCHAR(3), nombre VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(5), nombre VARCHAR(200), codigo_subprograma VARCHAR(5))',
            'CREATE TABLE plan_banco_proyectos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, bpin VARCHAR(50), objeto VARCHAR(500), sector VARCHAR(3),
                programa VARCHAR(5), seccion VARCHAR(5), dependencia VARCHAR(5), inscrito INT, pdt_id INT)',
            "CREATE TABLE plan_banco_proyectos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco_proyecto_id INT NOT NULL, indicador VARCHAR(20) NOT NULL,
                fuente VARCHAR(100) NOT NULL DEFAULT '', valor DOUBLE NOT NULL DEFAULT 0, meta VARCHAR(200) NOT NULL DEFAULT '', medio_pago VARCHAR(3) NOT NULL DEFAULT 'CSF', vigencia VARCHAR(4) NOT NULL)",
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(11), indicador_producto VARCHAR(300))',
            'CREATE TABLE plan_inscripcion_proyectos (banco_proyecto_id INT)',
            'CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT)',
            'CREATE TABLE plan_indicativo_det_metas (plan_id INT, indicador VARCHAR(20), codigo VARCHAR(20), nombre VARCHAR(300))',
        ] as $sql) {
            $this->db->statement($sql);
        }

        $this->db->table('configbasica')->insert(['meta' => $usaMeta ? 1 : 0]);
        $this->db->table('ccpet_parametros_rubro')->insert([
            ['tipo' => 'funcionamiento', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0],
            ['tipo' => 'inversion', 'cuenta' => 0, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 1, 'bpin' => 1, 'meta' => 1, 'subprograma' => 0],
        ]);
        $this->db->table('cuentasccpet')->insert([
            ['codigo' => '2.1.1', 'codigo_auxiliar' => '', 'nombre' => 'Personal', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1.1.01', 'codigo_auxiliar' => '', 'nombre' => 'Sueldo basico', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.1.1.01', 'codigo_auxiliar' => '01', 'nombre' => 'Sueldo basico', 'nombre_auxiliar' => 'Planta', 'dependencia' => '', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.9.9', 'codigo_auxiliar' => '', 'nombre' => 'Vieja', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C', 'version' => 1],
            ['codigo' => '2.1.1.02', 'codigo_auxiliar' => '', 'nombre' => 'Horas extras', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.1.1.02', 'codigo_auxiliar' => '01', 'nombre' => 'Horas extras', 'nombre_auxiliar' => 'Salud', 'dependencia' => '21', 'tipo' => 'C', 'version' => 2],
        ]);
        $marcada = fn (string $codigo, string $dependencia): array => ['codigo' => $codigo, 'nombre' => $codigo, 'tipo' => 'C', 'dependencia' => $dependencia];
        $this->db->table('cuentasgastosccpetseleccionadas')->insert([
            $marcada('2.1.1.01', '16'), $marcada('2.1.1.01-01', '16'), $marcada('2.9.9', '16'),
            $marcada('2.1.1.02', '21'), $marcada('2.1.1.02-01', '21'), $marcada('2.1.1.02-01', '16'),
        ]);
        $this->db->table('cuentasingresosccpet')->insert([
            ['codigo' => '1.1.01', 'codigo_auxiliar' => '', 'nombre' => 'Predial', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C', 'version' => 1],
            ['codigo' => '1.1.02', 'codigo_auxiliar' => '', 'nombre' => 'Industria', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C', 'version' => 1],
        ]);
        $this->db->table('cuentasingresosccpetseleccionadas')->insert(['codigo' => '1.1.01']);
        $this->db->table('ccpet_fuentes_cuipo')->insert([
            ['codigo_fuente' => '1.2.1', 'nombre' => 'Ingresos corrientes', 'version' => '1'],
            ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP educacion', 'version' => '1'],
            ['codigo_fuente' => '9.9', 'nombre' => 'Fuente nueva', 'version' => '2'],
        ]);
        $this->db->table('ccpet_vigenciadelgasto')->insert([
            ['codigo' => '1', 'nombre' => 'Vigencia actual', 'version' => 1],
            ['codigo' => '2', 'nombre' => 'Reservas', 'version' => 1],
        ]);
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'Despacho', 'estado' => 'S', 'vigencia' => '2026'],
            ['id_seccion_presupuestal' => '17', 'nombre' => 'Inactiva', 'estado' => 'N', 'vigencia' => '2026'],
            ['id_seccion_presupuestal' => '18', 'nombre' => 'Del año pasado', 'estado' => 'S', 'vigencia' => '2025'],
        ]);
        $this->db->table('plan_pdt')->insert(['id' => 1]);
        $this->db->table('ccpetsectores')->insert([['codigo' => '40', 'nombre' => 'Vivienda'], ['codigo' => '22', 'nombre' => 'Educacion']]);
        $this->db->table('ccpetprogramas')->insert([
            ['codigo' => '4003', 'nombre' => 'Acceso al agua', 'codigo_subprograma' => '1400'],
            ['codigo' => '2201', 'nombre' => 'Calidad educativa', 'codigo_subprograma' => '1100'],
        ]);
        $this->db->table('plan_banco_proyectos')->insert([
            ['id' => 1, 'bpin' => '2026000001', 'objeto' => 'Acueducto rural', 'sector' => '40', 'programa' => '4003', 'seccion' => '1', 'dependencia' => '16', 'inscrito' => 1, 'pdt_id' => 1],
            ['id' => 2, 'bpin' => '2026000002', 'objeto' => 'Sin inscribir', 'sector' => '40', 'programa' => '4003', 'seccion' => '1', 'dependencia' => '16', 'inscrito' => 0, 'pdt_id' => 1],
            ['id' => 3, 'bpin' => '2026000003', 'objeto' => 'Colegio nuevo', 'sector' => '22', 'programa' => '2201', 'seccion' => '1', 'dependencia' => '16', 'inscrito' => 1, 'pdt_id' => 1],
        ]);
        $this->db->table('plan_banco_proyectos_det')->insert([
            ['banco_proyecto_id' => 1, 'indicador' => '400301700', 'meta' => 'M1', 'vigencia' => '2026'],
            ['banco_proyecto_id' => 1, 'indicador' => '400301700', 'meta' => 'M0', 'vigencia' => '2025'],
            ['banco_proyecto_id' => 1, 'indicador' => '400302000', 'meta' => 'M2', 'vigencia' => '2025'],
            ['banco_proyecto_id' => 3, 'indicador' => '220100100', 'meta' => 'M3', 'vigencia' => '2026'],
        ]);
        $this->db->table('ccpetproductos')->insert([
            ['codigo_indicador' => '400301700', 'indicador_producto' => 'Acueductos construidos'],
            ['codigo_indicador' => '400302000', 'indicador_producto' => 'Pozos construidos'],
            ['codigo_indicador' => '220100100', 'indicador_producto' => 'Aulas construidas'],
        ]);
        $this->db->table('plan_inscripcion_proyectos')->insert([['banco_proyecto_id' => 1], ['banco_proyecto_id' => 3]]);
        $this->db->table('plan_indicativo_cab')->insert(['id' => 1, 'pdt_id' => 1]);
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'indicador' => '400301700', 'codigo' => 'M1', 'nombre' => 'Construir 2 acueductos']);
    }

    /**
     * @param  array<string, mixed>  $valores
     */
    private function rubroInicial(string $tabla, array $valores = []): void
    {
        $this->db->table($tabla)->insert([
            'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 0, 'finalizar' => 'N', ...$valores,
        ]);
    }

    /**
     * Un proyecto de la vigencia con una línea de presupuesto.
     *
     * @param  array<string, mixed>  $linea
     */
    private function proyectoPresupuesto(string $bpin = '2026000001', array $linea = [], int $vigencia = 2026, string $estado = 'S'): int
    {
        $id = $this->db->table('ccpproyectospresupuesto')->insertGetId([
            'idunidadej' => '16', 'codigo' => $bpin, 'vigencia' => $vigencia, 'nombre' => 'Acueducto rural', 'descripcion' => 'Acueducto rural',
            'valortotal' => 0, 'aprobado' => 'N', 'estado' => $estado,
        ]);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            'codproyecto' => $id, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '',
            'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '', 'valorcsf' => 0,
            'valorssf' => 0, 'estado' => 'S', 'indicador_producto' => '400301700', 'metas' => '', 'politicas_publicas' => '', 'vigencia_gasto' => '1',
            'detalle_sectorial' => '', ...$linea,
        ]);

        return $id;
    }

    private function existentes(): RubrosExistentesQuery
    {
        return new RubrosExistentesQuery($this->db, new CatalogoRubros($this->db));
    }
}
