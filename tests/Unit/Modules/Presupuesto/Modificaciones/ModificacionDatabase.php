<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use App\Providers\DatabaseServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Tests\Unit\ThrowawayDatabase;

/**
 * Bases desechables para las modificaciones presupuestales: la propia (con
 * los actos, los catálogos y la auditoría) y, si se pide, la de otra sección
 * de la red con solo las tablas del detalle. Las tablas que se escriben
 * tienen las columnas de producción y la base está en modo estricto, para
 * que falle una escritura que omita una columna obligatoria.
 */
trait ModificacionDatabase
{
    use ThrowawayDatabase {
        tearDown as dropThrowawayDatabase;
    }

    private Connection $db;

    private ?Connection $otra = null;

    private ?string $otraBase = null;

    private ?Capsule $otraCapsule = null;

    protected function tearDown(): void
    {
        $this->otraCapsule?->getDatabaseManager()->disconnect('tenant');
        if ($this->otraBase !== null && $this->con !== null) {
            $this->con->query("DROP DATABASE `{$this->otraBase}`");
        }
        $this->otraCapsule = null;
        $this->otra = null;
        $this->otraBase = null;
        $this->dropThrowawayDatabase();
    }

    private function modificacionDatabase(bool $usaArea = true): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
        foreach ([
            'CREATE TABLE ccpetacuerdos (
                id_acuerdo SMALLINT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo SMALLINT NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL,
                fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valoradicion DOUBLE NOT NULL, valorreduccion DOUBLE NOT NULL,
                valortraslado DOUBLE NOT NULL, valorinicial DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL,
                tipo_acto_adm INT(1) NOT NULL, archivo VARCHAR(255) NOT NULL, plan_acuerdo_id SMALLINT NOT NULL
            )',
            'CREATE TABLE plan_acuerdos (
                id_acuerdo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo INT NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL,
                fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valoradicion DOUBLE NOT NULL, valorreduccion DOUBLE NOT NULL,
                valortraslado DOUBLE NOT NULL, valorinicial DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL,
                tipo_acto_adm INT(1) NOT NULL, archivo VARCHAR(255) NOT NULL
            )',
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
            "CREATE TABLE configbasica (estado VARCHAR(1) NOT NULL DEFAULT 'S', meta INT NOT NULL DEFAULT 0, area VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE ccpet_parametros_rubro (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20) NOT NULL, cuenta INT NOT NULL, fuente INT NOT NULL, dependencia INT NOT NULL,
                vigencia INT NOT NULL, medio_pago INT NOT NULL, indicador INT NOT NULL, bpin INT NOT NULL, meta INT NOT NULL, subprograma INT NOT NULL
            )',
            'CREATE TABLE cuentasccpet (codigo VARCHAR(50), codigo_auxiliar VARCHAR(20), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(5), tipo VARCHAR(1))',
            'CREATE TABLE cuentasingresosccpet (codigo VARCHAR(50), codigo_auxiliar VARCHAR(20), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(5), tipo VARCHAR(1))',
            "CREATE TABLE ccpproyectospresupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idunidadej VARCHAR(2), codigo VARCHAR(50), vigencia INT, nombre VARCHAR(200), estado VARCHAR(1) DEFAULT 'S')",
            'CREATE TABLE ccpproyectospresupuesto_presupuesto (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, id_fuente VARCHAR(20), medio_pago VARCHAR(3), valorcsf DOUBLE, valorssf DOUBLE,
                indicador_producto VARCHAR(11), metas VARCHAR(20), vigencia_gasto VARCHAR(5)
            )',
            'CREATE TABLE plan_banco_proyectos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, bpin VARCHAR(50), objeto VARCHAR(300))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(4), codigo_subprograma VARCHAR(4))',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(30), nombre VARCHAR(200))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(10), nombre VARCHAR(100))',
            "CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1) DEFAULT 'S', vigencia INT NOT NULL DEFAULT 2026)",
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(11), indicador_producto VARCHAR(300))',
            'CREATE TABLE ccpetinicialgastosfun (cuenta VARCHAR(50), fuente VARCHAR(30), vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5), medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), producto_servicio VARCHAR(20) NULL, valor DOUBLE)',
            'CREATE TABLE ccpetinicialing (cuenta VARCHAR(50), fuente VARCHAR(30), vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5), medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), valor DOUBLE)',
            'CREATE TABLE ccpet_modificacion_justificacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, tipo TINYINT NOT NULL, justificacion VARCHAR(300) NOT NULL,
                usuario_id INT NOT NULL DEFAULT 0, fecha DATETIME NULL DEFAULT NULL, UNIQUE KEY acuerdo_tipo (id_acuerdo, tipo)
            )',
            'CREATE TABLE ccpet_modificacion_planeacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, tipo TINYINT NOT NULL, plan_acuerdo_id INT NOT NULL,
                rubros LONGTEXT NOT NULL, usuario_id INT NOT NULL DEFAULT 0, fecha DATETIME NOT NULL, UNIQUE KEY acuerdo_tipo (id_acuerdo, tipo)
            )',
            'CREATE TABLE ccpetcdp_detalle (
                cuenta VARCHAR(50), fuente VARCHAR(30), vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5), medio_pago VARCHAR(3), codigo_vigenciag VARCHAR(5),
                bpim VARCHAR(20), indicador_producto VARCHAR(30), meta VARCHAR(20), productoservicio VARCHAR(20) NULL, tipo_mov VARCHAR(3), valor DOUBLE
            )',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->crearTablasDetalle($this->db, planeacion: true);
        $this->db->table('configbasica')->insert(['meta' => 0, 'area' => $usaArea ? 'S' : 'N']);
        $this->db->table('ccpet_parametros_rubro')->insert([
            ['tipo' => 'funcionamiento', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0],
            ['tipo' => 'inversion', 'cuenta' => 0, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 1, 'bpin' => 1, 'meta' => 1, 'subprograma' => 1],
        ]);
        $this->db->table('cuentasccpet')->insert([
            ['codigo' => '2.1.1.01', 'codigo_auxiliar' => '', 'nombre' => 'Sueldo basico', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C'],
            ['codigo' => '2.1.2.02', 'codigo_auxiliar' => '', 'nombre' => 'Materiales', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C'],
        ]);
        $this->db->table('cuentasingresosccpet')->insert(['codigo' => '1.1.01', 'codigo_auxiliar' => '', 'nombre' => 'Predial', 'nombre_auxiliar' => '', 'dependencia' => '', 'tipo' => 'C']);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1', 'nombre' => 'Ingresos corrientes'], ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP']]);
        $this->db->table('ccpet_vigenciadelgasto')->insert(['codigo' => '1', 'nombre' => 'Vigencia actual']);
        $this->db->table('pptoseccion_presupuestal')->insert(['id_seccion_presupuestal' => '16', 'nombre' => 'Despacho']);
        $this->db->table('ccpproyectospresupuesto')->insert(['id' => 1, 'idunidadej' => '16', 'codigo' => '2026000001', 'vigencia' => 2026, 'nombre' => 'Acueducto rural']);
        $this->db->table('ccpetprogramas')->insert(['codigo' => '4003', 'codigo_subprograma' => '1400']);
        $this->db->table('ccpetproductos')->insert(['codigo_indicador' => '4003017000', 'indicador_producto' => 'Acueductos construidos']);
    }

    /**
     * La base de otra sección de la red, con solo las tablas del detalle.
     */
    private function otraSeccion(): Connection
    {
        $this->otraBase = $this->database.'_b';
        $this->con->query("CREATE DATABASE `{$this->otraBase}`");
        $capsule = new Capsule(new Container());
        $capsule->addConnection(DatabaseServiceProvider::connectionConfig([
            'host' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'port' => (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'database' => $this->otraBase,
            'username' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'password' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ]), 'tenant');
        $this->otraCapsule = $capsule;
        $this->otra = $capsule->getConnection('tenant');
        $this->otra->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
        $this->crearTablasDetalle($this->otra);

        return $this->otra;
    }

    private function crearTablasDetalle(Connection $db, bool $planeacion = false): void
    {
        $comunes = 'fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, %s VARCHAR(15) NOT NULL, tipo_gasto VARCHAR(15) NOT NULL,
            seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago ENUM(\'CSF\',\'SSF\') NOT NULL, codigo_vigenciag VARCHAR(10) NOT NULL,
            bpim VARCHAR(20) NOT NULL, programatico VARCHAR(30) NOT NULL, cuenta VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL,
            valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL';
        $prefijos = $planeacion ? ['ccpet', 'plan'] : ['ccpet'];
        foreach ($prefijos as $prefijo) {
            $db->statement("CREATE TABLE {$prefijo}_adiciones (id_adicion INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, ".sprintf($comunes, 'tipo_cuenta').",
                origen VARCHAR(2) NOT NULL, clasificador VARCHAR(20) NOT NULL, area VARCHAR(10) DEFAULT NULL, meta VARCHAR(200) NOT NULL)");
            $db->statement("CREATE TABLE {$prefijo}_reducciones (id_adicion INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, ".sprintf($comunes, 'tipo_cuenta').",
                area VARCHAR(10) DEFAULT NULL, producto_servicio VARCHAR(10) DEFAULT NULL, meta VARCHAR(200) NOT NULL)");
            $db->statement("CREATE TABLE {$prefijo}_traslados (id_traslado INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, ".sprintf($comunes, 'tipo').",
                area VARCHAR(10) DEFAULT NULL, producto_servicio VARCHAR(10) DEFAULT NULL, meta VARCHAR(200) NOT NULL)");
        }
    }

    /**
     * @param  array<string, mixed>  $valores
     */
    private function acto(int $consecutivo, array $valores = [], bool $planeacion = false): int
    {
        $fila = [
            'consecutivo' => $consecutivo, 'numero_acuerdo' => 'Acuerdo '.$consecutivo, 'fecha' => '2026-03-10', 'vigencia' => '2026',
            'valoradicion' => 0, 'valorreduccion' => 0, 'valortraslado' => 0, 'valorinicial' => 0, 'estado' => 'S', 'tipo' => 'M',
            'tipo_acto_adm' => 1, 'archivo' => '', ...$valores,
        ];
        if (! $planeacion) {
            $fila += ['plan_acuerdo_id' => 0];
        }

        return (int) $this->db->table($planeacion ? 'plan_acuerdos' : 'ccpetacuerdos')->insertGetId($fila, 'id_acuerdo');
    }

    /**
     * Una fila guardada del detalle; $valores cambia los valores por defecto.
     *
     * @param  array<string, mixed>  $valores
     */
    private function filaDetalle(Connection $db, string $tabla, int $acto, array $valores = []): void
    {
        $tipo = str_ends_with($tabla, 'traslados') ? 'tipo' : 'tipo_cuenta';
        $fila = [
            'id_acuerdo' => $acto, 'fecha' => '2026-03-10', 'vigencia' => '2026', $tipo => 'G', 'tipo_gasto' => 'Funcionamiento',
            'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'bpim' => '', 'programatico' => '',
            'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'valor' => 100, 'estado' => 'S', 'meta' => '', ...$valores,
        ];
        $fila += str_ends_with($tabla, 'adiciones') ? ['origen' => 'IN', 'clasificador' => '', 'area' => ''] : ['area' => '', 'producto_servicio' => ''];
        $db->table($tabla)->insert($fila);
    }

    /**
     * Las secciones de la prueba: la propia (16) y, si existe, la otra (21).
     *
     * @return list<SeccionRed>
     */
    private function secciones(): array
    {
        $secciones = [new SeccionRed('16', 'Administración central', fn (): Connection => $this->db)];
        if ($this->otra !== null) {
            $otra = $this->otra;
            $secciones[] = new SeccionRed('21', 'Concejo', fn (): Connection => $otra);
        }

        return $secciones;
    }

    private function catalogo(): CatalogoRubros
    {
        return new CatalogoRubros($this->db);
    }
}
