<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeleccionCuentas;

use Illuminate\Database\Connection;
use Modules\Presupuesto\SeleccionCuentas\CatalogoCuentasQuery;
use Modules\Presupuesto\SeleccionCuentas\SeleccionCuentasRecorder;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable para el catálogo de cuentas de la entidad, con las
 * columnas de producción de las tablas que se escriben, en modo estricto.
 *
 * Datos (gastos, versión 2; la versión 1 es vieja): 2.1 (A), 2.1.1 (A),
 * 2.1.1.01 (C), 2.1.1.02 (C), 2.1.10 (A, prefijo de texto de nada); el
 * auxiliar 2.1.1.01-01 de la dependencia 16 y el 2.1.1.01-01 de la 21; en
 * ingresos 1.1.01 (C). Dependencias activas 16 y 21 y la 17 inactiva.
 */
trait SeleccionCuentasDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function seleccionDatabase(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
        $catalogo = fn (string $tabla, int $largo): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, padre VARCHAR(100) NOT NULL,
            nivel INT NOT NULL, version INT NOT NULL, tipo VARCHAR(1) NOT NULL, municipio INT(1) NOT NULL, departamento INT(1) NOT NULL,
            codigo_auxiliar VARCHAR(100) NULL, nombre_auxiliar VARCHAR({$largo}) NULL, dependencia VARCHAR(3) NULL, utilizadas VARCHAR(1) NOT NULL DEFAULT 'S',
            cpc TINYINT NOT NULL DEFAULT 0)";
        $seleccionadas = fn (string $tabla): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre TEXT NOT NULL, tipo VARCHAR(1) NOT NULL, nivel INT(2) NOT NULL,
            user VARCHAR(50) NOT NULL, dependencia VARCHAR(3) NOT NULL DEFAULT '01')";
        $presupuesto = fn (string $tabla): string => "CREATE TABLE {$tabla} (cuenta VARCHAR(50) NOT NULL, seccion_presupuestal VARCHAR(5) NOT NULL)";
        foreach ([
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
            $catalogo('cuentasccpet', 100),
            $catalogo('cuentasingresosccpet', 1000),
            $seleccionadas('cuentasgastosccpetseleccionadas'),
            $seleccionadas('cuentasingresosccpetseleccionadas'),
            $presupuesto('ccpetinicialgastosfun'),
            $presupuesto('ccpetinicialing'),
            $presupuesto('ccpet_adiciones'),
            $presupuesto('ccpet_reducciones'),
            $presupuesto('ccpet_traslados'),
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia VARCHAR(4))',
            'CREATE TABLE ccpetservicios (grupo VARCHAR(10), titulo VARCHAR(300), version INT)',
            'CREATE TABLE ccpetbienestransportables (version INT)',
        ] as $sql) {
            $this->db->statement($sql);
        }

        $cuenta = fn (string $codigo, string $tipo, int $nivel, array $extra = []): array => [
            'codigo' => $codigo, 'nombre' => 'Cuenta '.$codigo, 'padre' => '', 'nivel' => $nivel, 'version' => 2, 'tipo' => $tipo,
            'municipio' => 1, 'departamento' => 0, 'codigo_auxiliar' => null, 'nombre_auxiliar' => null, 'dependencia' => null, ...$extra,
        ];
        $this->db->table('cuentasccpet')->insert([
            $cuenta('2.1.1.02', 'C', 4),
            $cuenta('2.1', 'A', 2),
            $cuenta('2.1.1', 'A', 3),
            $cuenta('2.1.1.01', 'C', 4, ['padre' => '2.1.1']),
            $cuenta('2.1.10', 'A', 3),
            $cuenta('2.1.1.01', 'C', 4, ['codigo_auxiliar' => '01', 'nombre_auxiliar' => 'Planta', 'dependencia' => '16']),
            $cuenta('2.1.1.01', 'C', 4, ['codigo_auxiliar' => '01', 'nombre_auxiliar' => 'Del concejo', 'dependencia' => '21']),
            $cuenta('2.9', 'C', 2, ['version' => 1]),
        ]);
        $this->db->table('cuentasingresosccpet')->insert($cuenta('1.1.01', 'C', 3));
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'Administración central', 'estado' => 'S', 'vigencia' => '2026'],
            ['id_seccion_presupuestal' => '17', 'nombre' => 'Inactiva', 'estado' => 'N', 'vigencia' => '2026'],
            ['id_seccion_presupuestal' => '21', 'nombre' => 'Concejo', 'estado' => 'S', 'vigencia' => '2026'],
        ]);
        $this->db->table('ccpetbienestransportables')->insert([['version' => 1], ['version' => 2]]);
        $this->db->table('ccpetservicios')->insert([
            ['grupo' => '83111', 'titulo' => 'Servicios de consultoria', 'version' => 2],
            ['grupo' => '83112', 'titulo' => 'Servicios de auditoria', 'version' => 2],
            ['grupo' => '8311', 'titulo' => 'Clase, no grupo', 'version' => 2],
            ['grupo' => '83113', 'titulo' => 'Version vieja', 'version' => 1],
        ]);
    }

    private function query(): CatalogoCuentasQuery
    {
        return new CatalogoCuentasQuery($this->db);
    }

    private function recorder(): SeleccionCuentasRecorder
    {
        return new SeleccionCuentasRecorder($this->db, $this->query());
    }
}
