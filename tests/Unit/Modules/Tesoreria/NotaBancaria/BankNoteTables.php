<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use App\Audit\AuditContext;
use App\Query;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\NotaBancaria\NotaBancariaCatalog;
use Modules\Tesoreria\NotaBancaria\NotaBancariaRecorder;
use Modules\Tesoreria\NotaBancaria\NotaBancariaRepository;
use Modules\Tesoreria\NotaBancaria\NuevaNotaBancaria;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables a bank note reads and writes, with
 * the columns of the production ones, and the data every test starts from:
 * - the user jdoe, free to change documents from 2026-01-01;
 * - cost centers 01 and 02 (and 05, not of the entity);
 * - the movement types 101 and 201;
 * - the active accounts 123-45 (111005, BANCO AGRARIO) and 678 (111006,
 *   BANCO POPULAR) and the inactive 999;
 * - the charges 01 GRAVAMEN (G, concept 01: 5105 in cost center 01 from
 *   2020, 5199 from 2026-06-01, none in 02), 04 INTERESES (I, concept 04:
 *   4805 in 01 and 4806 in 02; its latest row, of 2026, has the budget line
 *   1.2.05.03 / 1.3.2.2.03 / CL2) and the inactive 03 COMISIONES (G, no
 *   account).
 */
trait BankNoteTables
{
    use ThrowawayDatabase;

    private function bankNoteDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        foreach ([
            "CREATE TABLE tesonotasbancarias_cab (id_notaban INT(11) NOT NULL AUTO_INCREMENT, id_comp INT(11) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, user VARCHAR(100) DEFAULT NULL, PRIMARY KEY (id_notaban, tipo_mov))",
            'CREATE TABLE tesonotasbancarias_det (id_notabandet INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_notabancab INT(11) NOT NULL, docban VARCHAR(80) NOT NULL, cc VARCHAR(4) NOT NULL, ncuentaban VARCHAR(40) NOT NULL, tercero VARCHAR(30) NOT NULL, gastoban VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(10) NOT NULL)',
            "CREATE TABLE tesonotasbancarias_anu (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp INT(11) NOT NULL, fecha DATE NOT NULL, detalle VARCHAR(200) NOT NULL, usuario VARCHAR(100) NOT NULL, estado ENUM('S','N') NOT NULL)",
            'CREATE TABLE pptonotasbanppto (id DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, rp VARCHAR(10) DEFAULT NULL, fuente VARCHAR(50) NOT NULL, condigo VARCHAR(2) NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(2) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL)',
            'CREATE TABLE tesogastosbancarios (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesogastosbancarios_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, cuentapres VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(50) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL)',
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL)',
            'CREATE TABLE tipo_movdocumentos (id INT(11) NOT NULL, codigo VARCHAR(2) NOT NULL, descripcion VARCHAR(150) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(4) NOT NULL, PRIMARY KEY (id, codigo, modulo))',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '')",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE usuarios (id_usu INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL, usu_usu VARCHAR(50) NOT NULL)',
            'CREATE TABLE pptofirmas (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comprobante VARCHAR(5) NOT NULL, id_cargo VARCHAR(10) NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            'CREATE TABLE planestructura_terceros (codcargo VARCHAR(10) NOT NULL, cedulanit VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE planaccargos (codcargo VARCHAR(10) NOT NULL, nombrecargo VARCHAR(200) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }
        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO usuarios VALUES (3, 'Jane Doe', 'jdoe', 'jdoe')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', 'S'), ('02', 'CONCEJO', 'S', 'S'), ('05', 'OTRA', 'S', 'N')",
            "INSERT INTO tipo_movdocumentos VALUES (1, '01', 'CREAR DOCUMENTO', 'S', '3'), (2, '01', 'CREAR DOCUMENTO MOVIMIENTO', 'S', '3'), (3, '02', 'REVERSAR PARCIAL', 'S', '3'), (1, '01', 'OTRO MODULO', 'S', '4')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('801', 'BANCO', 'POPULAR')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S'), ('111006', '801', '678', 'Ahorros', 'S'), ('111007', '800', '999', 'Ahorros', 'N')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'AGRARIO CORRIENTE'), ('111006', 'POPULAR AHORROS'), ('111007', 'AGRARIO INACTIVA'), ('5105', 'GMF'), ('4805', 'INTERESES')",
            "INSERT INTO tesogastosbancarios VALUES ('01', 'GRAVAMEN', 'G', 'S'), ('04', 'INTERESES', 'I', 'S'), ('03', 'COMISIONES', 'G', 'N')",
            "INSERT INTO tesogastosbancarios_det (codigo, concepto, modulo, tipoconce, cuentapres, estado, vigencia, fuente, cuenta_clasificadora) VALUES
                ('01', '01', '4', 'GB', '', 'S', '2022', '', ''),
                ('04', '09', '4', 'GB', '1.2.05.02', 'S', '2022', '1.3.2.2.08', 'CL1'),
                ('04', '04', '4', 'GB', '1.2.05.03', 'S', '2026', '1.3.2.2.03', 'CL2'),
                ('03', '03', '4', 'GB', '', 'S', '2022', '', '')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('01', 'GB', 'N', '5105', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('01', 'GB', 'N', '5199', '01', 'S', 'N', 'S', '4', '2026-06-01', '', ''),
                ('04', 'GB', 'N', '4805', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('04', 'GB', 'N', '4806', '02', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('09', 'GB', 'N', '4899', '01', 'N', 'S', 'S', '4', '2020-01-01', '', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): NotaBancariaCatalog
    {
        return new NotaBancariaCatalog($this->connection());
    }

    private function recorder(mysqli $con): NotaBancariaRecorder
    {
        return new NotaBancariaRecorder($con, $this->catalog());
    }

    private function repository(): NotaBancariaRepository
    {
        return new NotaBancariaRepository($this->connection());
    }

    private function connection(): Connection
    {
        return $this->throwawayConnection();
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 77, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * The GMF of 1,000 on 123-45 and the interest of 250.50 on 678, both in
     * cost center 01, on 2026-03-10.
     *
     * @param  array<string, mixed>  $input
     */
    private function newNote(array $input = []): NuevaNotaBancaria
    {
        return NuevaNotaBancaria::fromInput([
            'fecha' => '2026-03-10',
            'concepto' => 'GMF E INTERESES MARZO',
            'lineas' => json_encode([
                ['centro_costo' => '01', 'documento' => 'EXT-1', 'cuenta_bancaria' => '123-45', 'gasto' => '01', 'valor' => '1000'],
                ['centro_costo' => '01', 'documento' => 'EXT-2', 'cuenta_bancaria' => '678', 'gasto' => '04', 'valor' => '250.50'],
            ]),
            ...$input,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function create(mysqli $con, array $input = []): int
    {
        return $this->recorder($con)->create($this->newNote($input), $this->guard($con), $this->audit(), 'jdoe');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
