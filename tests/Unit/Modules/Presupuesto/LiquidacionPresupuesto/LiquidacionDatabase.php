<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\LiquidacionPresupuesto;

use App\Providers\DatabaseServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Tests\Unit\ThrowawayDatabase;
use Tests\Unit\Modules\Presupuesto\PresupuestoInicial\VigenciaFinalizada;

/**
 * Dos bases desechables con el esquema que lee la liquidación del
 * presupuesto inicial: la propia ($db) y otra de la red ($red).
 *
 * Vigencia 2026 en la propia: ingresos 600 (dependencia 16, ICLD) y 400
 * (dependencia 21, SGP); funcionamiento 500 (16, ICLD); inversión 100 (16,
 * BPIN1, ICLD) y 400 (21, BPIN2, SGP, sin situación de fondos). Ingresos y
 * gastos de 1.000, cada fuente cuadra. Ruido que no cuenta: un rubro que suma
 * cero, un proyecto anulado y 2025.
 *
 * Actos: 10 inicial de 2025 por 1.000 (el que liquida), 11 de modificación,
 * 12 inicial anulado, 13 inicial de 2024, 14 inicial de 2026 por 900.
 */
trait LiquidacionDatabase
{
    use ThrowawayDatabase {
        tearDown as throwawayTearDown;
    }
    use VigenciaFinalizada;

    private Connection $db;

    private ?Connection $red = null;

    private ?string $baseRed = null;

    private ?Capsule $capsulaRed = null;

    protected function tearDown(): void
    {
        $this->capsulaRed?->getDatabaseManager()->disconnect('red');
        if ($this->con !== null && $this->baseRed !== null) {
            $this->con->query("DROP DATABASE `{$this->baseRed}`");
        }
        $this->capsulaRed = null;
        $this->baseRed = null;
        $this->red = null;
        $this->throwawayTearDown();
    }

    private function liquidacionDatabase(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->crearTablas($this->db);

        $this->db->table('admbloqueoanio')->insert([['anio' => '2026', 'bloqueado' => 'N'], ['anio' => '2025', 'bloqueado' => 'N'], ['anio' => '2024', 'bloqueado' => 'S']]);
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'NOMBRE VIEJO', 'estado' => 'S', 'vigencia' => 2025],
            ['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S', 'vigencia' => 2026],
            ['id_seccion_presupuestal' => '21', 'nombre' => 'FONDO LOCAL DE SALUD', 'estado' => 'S', 'vigencia' => 2026],
        ]);
        $this->db->table('cuentasingresosccpet')->insert([
            ['codigo' => '1', 'nombre' => 'Ingresos', 'tipo' => 'A', 'version' => 1],
            ['codigo' => '1.1', 'nombre' => 'Ingresos corrientes', 'tipo' => 'A', 'version' => 1],
            ['codigo' => '1.1.01', 'nombre' => 'Predial', 'tipo' => 'C', 'version' => 1],
            ['codigo' => '1.1.02', 'nombre' => 'Industria y comercio', 'tipo' => 'C', 'version' => 1],
            ['codigo' => '1.2', 'nombre' => 'Recursos de capital', 'tipo' => 'A', 'version' => 1],
            ['codigo' => '1.1', 'nombre' => 'Versión vieja', 'tipo' => 'A', 'version' => 0],
        ]);
        $this->db->table('cuentasccpet')->insert([
            ['codigo' => '2', 'nombre' => 'Gastos', 'tipo' => 'A', 'version' => 1],
            ['codigo' => '2.1', 'nombre' => 'Funcionamiento', 'tipo' => 'A', 'version' => 1],
            ['codigo' => '2.1.1', 'nombre' => 'Gastos de personal', 'tipo' => 'C', 'version' => 1],
        ]);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD'], ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP']]);
        $this->db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'Vigencia actual']]);
        $this->db->table('ccpetsectores')->insert([
            ['codigo' => '24', 'nombre' => 'TRANSPORTE', 'version' => 2],
            ['codigo' => '19', 'nombre' => 'SALUD', 'version' => 2],
            ['codigo' => '24', 'nombre' => 'TRANSPORTE VIEJO', 'version' => 1],
        ]);
        $this->db->table('ccpetprogramas')->insert([
            ['codigo' => '2402', 'nombre' => 'INFRAESTRUCTURA VIAL', 'codigo_subprograma' => '1500', 'nombre_subprograma' => 'RED VIAL', 'version' => 1],
            ['codigo' => '1902', 'nombre' => 'SALUD PÚBLICA', 'codigo_subprograma' => '1300', 'nombre_subprograma' => 'PRESTACIÓN', 'version' => 1],
        ]);
        $this->db->table('ccpetproductos')->insert([
            ['cod_producto' => '2402013', 'producto' => 'VÍA MEJORADA', 'codigo_indicador' => '240201300', 'indicador_producto' => 'KILÓMETROS MEJORADOS', 'version' => 1],
            ['cod_producto' => '1902011', 'producto' => 'SERVICIO DE SALUD', 'codigo_indicador' => '190201100', 'indicador_producto' => 'PERSONAS ATENDIDAS', 'version' => 1],
        ]);
        $fila = fn (string $cuenta, string $fuente, string $dependencia, float $valor, string $vigencia = '2026'): array => [
            'cuenta' => $cuenta, 'fuente' => $fuente, 'seccion_presupuestal' => $dependencia, 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => $vigencia, 'valor' => $valor,
        ];
        $this->db->table('ccpetinicialing')->insert([
            $fila('1.1.01', '1.2.1', '16', 600),
            $fila('1.1.02', '1.3.2', '21', 400),
            $fila('1.1.02', '1.2.1', '21', 100),
            $fila('1.1.02', '1.2.1', '21', -100),
            $fila('1.1.01', '1.2.1', '16', 9999, '2025'),
        ]);
        $this->db->table('ccpetinicialgastosfun')->insert([$fila('2.1.1', '1.2.1', '16', 500)]);
        $this->db->table('ccpproyectospresupuesto')->insert([
            ['id' => 1, 'idunidadej' => '16', 'codigo' => 'BPIN1', 'vigencia' => 2026, 'nombre' => 'Vías', 'estado' => 'S'],
            ['id' => 2, 'idunidadej' => '21', 'codigo' => 'BPIN2', 'vigencia' => 2026, 'nombre' => 'Salud', 'estado' => 'S'],
            ['id' => 3, 'idunidadej' => '16', 'codigo' => 'BPIN3', 'vigencia' => 2026, 'nombre' => 'Anulado', 'estado' => 'N'],
        ]);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '240201300', 'metas' => '0', 'vigencia_gasto' => '1', 'valorcsf' => 100, 'valorssf' => 0],
            ['codproyecto' => 2, 'id_fuente' => '1.3.2', 'medio_pago' => 'SSF', 'indicador_producto' => '190201100', 'metas' => '', 'vigencia_gasto' => '1', 'valorcsf' => 0, 'valorssf' => 400],
            ['codproyecto' => 3, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '240201300', 'metas' => '0', 'vigencia_gasto' => '1', 'valorcsf' => 999, 'valorssf' => 0],
        ]);
        $acto = fn (int $id, string $tipo, string $vigencia, float $valor, string $estado = 'S'): array => [
            'id_acuerdo' => $id, 'consecutivo' => $id - 5, 'numero_acuerdo' => 'Acto '.$id, 'fecha' => $vigencia.'-12-10', 'vigencia' => $vigencia,
            'valoradicion' => 0, 'valorreduccion' => 0, 'valortraslado' => 0, 'valorinicial' => $valor, 'estado' => $estado, 'tipo' => $tipo, 'tipo_acto_adm' => 3, 'archivo' => '', 'plan_acuerdo_id' => 0,
        ];
        $this->db->table('ccpetacuerdos')->insert([
            $acto(10, 'I', '2025', 1000), $acto(11, 'M', '2026', 1000), $acto(12, 'I', '2026', 1000, 'N'), $acto(13, 'I', '2024', 1000), $acto(14, 'I', '2026', 900),
        ]);
    }

    /**
     * La otra base de la red, con 50 de funcionamiento de la fuente 1.2.1 en su dependencia 01.
     */
    private function baseDeLaRed(float $funcionamiento = 50): Connection
    {
        $this->baseRed = $this->database.'_red';
        $this->con->query("CREATE DATABASE `{$this->baseRed}`");
        $capsula = new Capsule(new Container());
        $capsula->addConnection(DatabaseServiceProvider::connectionConfig([
            'host' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'port' => (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'database' => $this->baseRed,
            'username' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'password' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ]), 'red');
        $this->capsulaRed = $capsula;
        $this->red = $capsula->getConnection('red');
        $this->crearTablas($this->red);
        $this->red->table('pptoseccion_presupuestal')->insert([['id_seccion_presupuestal' => '01', 'nombre' => 'CONCEJO', 'estado' => 'S', 'vigencia' => 2026]]);
        $this->red->table('cuentasccpet')->insert([['codigo' => '2.1.1', 'nombre' => 'Gastos de personal', 'tipo' => 'C', 'version' => 1]]);
        $this->red->table('ccpetinicialgastosfun')->insert([[
            'cuenta' => '2.1.1', 'fuente' => '1.2.1', 'seccion_presupuestal' => '01', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => $funcionamiento,
        ]]);

        return $this->red;
    }

    /**
     * @return list<SeccionRed>
     */
    private function secciones(bool $conRed = false): array
    {
        $secciones = [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)];
        if ($conRed) {
            $red = $this->red ?? $this->baseDeLaRed();
            $secciones[] = new SeccionRed('30', 'Concejo', fn (): Connection => $red);
        }

        return $secciones;
    }

    private function crearTablas(Connection $db): void
    {
        $catalogo = fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL,
            tipo VARCHAR(1) NOT NULL, version INT NOT NULL, codigo_auxiliar VARCHAR(100) NOT NULL DEFAULT '', nombre_auxiliar VARCHAR(1000) NOT NULL DEFAULT '', dependencia VARCHAR(3) NOT NULL DEFAULT '')";
        $inicial = fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL,
            seccion_presupuestal VARCHAR(45) NOT NULL, vigencia_gasto VARCHAR(45) NOT NULL, medio_pago VARCHAR(45) NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL)";
        foreach ([
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT)',
            $catalogo('cuentasingresosccpet'),
            $catalogo('cuentasccpet'),
            $inicial('ccpetinicialing'),
            $inicial('ccpetinicialgastosfun'),
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, idunidadej VARCHAR(2), codigo VARCHAR(50), vigencia INT, nombre VARCHAR(200), estado VARCHAR(1))',
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, id_fuente VARCHAR(20), medio_pago VARCHAR(3),
                indicador_producto VARCHAR(11), metas VARCHAR(20), vigencia_gasto VARCHAR(5), valorcsf DOUBLE, valorssf DOUBLE)",
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE configbasica (meta INT)',
            'CREATE TABLE ccpet_parametros_rubro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(200))',
            'CREATE TABLE ccpetsectores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(3), nombre VARCHAR(200), version INT)',
            "CREATE TABLE ccpetprogramas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10), nombre VARCHAR(200) NOT NULL DEFAULT '', codigo_subprograma VARCHAR(10),
                nombre_subprograma VARCHAR(200) NOT NULL DEFAULT '', version INT NOT NULL DEFAULT 1)",
            "CREATE TABLE ccpetproductos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cod_producto VARCHAR(10) NOT NULL DEFAULT '', producto VARCHAR(200) NOT NULL DEFAULT '',
                codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200), version INT NOT NULL DEFAULT 1)",
            "CREATE TABLE ccpetacuerdos (id_acuerdo SMALLINT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo SMALLINT NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL,
                fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valoradicion DOUBLE NOT NULL, valorreduccion DOUBLE NOT NULL, valortraslado DOUBLE NOT NULL,
                valorinicial DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL, tipo_acto_adm INT NOT NULL, archivo VARCHAR(255) NOT NULL, plan_acuerdo_id SMALLINT NOT NULL)",
        ] as $sql) {
            $db->statement($sql);
        }
        $this->crearTablaCierre($db);
    }

}
