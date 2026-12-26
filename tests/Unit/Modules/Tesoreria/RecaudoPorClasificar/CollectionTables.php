<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use App\Query;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables of the unclassified collections and
 * of what their screens look up, with the columns of the production ones,
 * and the data every test starts from: the user jdoe (fiscal year 2025, free
 * to change documents from 1900), the income 99 for unclassified
 * collections, the cost centers 01 and 02, and a bank account at 111005.
 * Identifications (`tesoidentificar`, with the columns of the production
 * tables) start empty.
 */
trait CollectionTables
{
    use ThrowawayDatabase;

    private function collectionDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        // Production runs without strict mode (legacy sets sql_mode='' too): a value that does not fit its column is cut or zeroed, with a warning.
        $con->query("SET SESSION sql_mode=''");
        $this->createConceptAccountsTable($con);
        $this->createVoucherTables($con);
        foreach ([
            "CREATE TABLE tesosinidentificar (id_recaudo FLOAT NOT NULL, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, usuario VARCHAR(50) NOT NULL, PRIMARY KEY (id_recaudo, tipo_mov))",
            "CREATE TABLE tesosinidentificar_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)",
            'CREATE TABLE tesoidentificar (id INT(11) NOT NULL AUTO_INCREMENT, idcomp INT(11) NOT NULL, fecha DATE NOT NULL, vigencia INT(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(2) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id, estado, tipo_mov))',
            'CREATE TABLE tesoidentificar_det (id INT(11) NOT NULL AUTO_INCREMENT, id_identificar INT(11) NOT NULL, ingreso VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id))',
            'CREATE TABLE tesoidentidicadoscont (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_identificado INT DEFAULT NULL, comprobante INT DEFAULT NULL)',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, is_tercero INT DEFAULT NULL, is_cuenta INT DEFAULT NULL)',
            'CREATE TABLE tesoingresos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL DEFAULT \'\', estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL DEFAULT \'\', seccion VARCHAR(2) NOT NULL DEFAULT \'\')',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            'CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }

        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final, tipo) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '1900-01-01', '2025')",
            "INSERT INTO dominios (nombre_dominio, valor_inicial, descripcion_valor) VALUES ('INGRESOS_IDENTIFICAR', '99', 'Aportes ñandú')",
            "INSERT INTO usuarios VALUES ('jdoe')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S'), ('02', 'SALUD', 'S'), ('03', 'CERRADO', 'N')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'CUENTA CORRIENTE AGRARIO', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', '')",
            "INSERT INTO tesoingresos (codigo, nombre, tipo, estado) VALUES ('99', 'INGRESOS POR CLASIFICAR', 'N', 'S')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->income($con, '99', 'C9', '100', '2026');
        $this->conceptAccount($con, 'C9', '240', false);

        return $con;
    }

    /**
     * Gives the income 99 the concept 57 instead of C9, as the production
     * ones are numbers, which the identification compares as numbers.
     */
    private function numericConcept(mysqli $con): void
    {
        $con->query("UPDATE tesoingresos_det SET concepto = '57' WHERE concepto = 'C9'");
        $con->query("UPDATE conceptoscontables_det SET codigo = '57' WHERE codigo = 'C9'");
    }

    /**
     * A row of the latest version of an income (`tesoingresos_det`).
     */
    private function income(mysqli $con, string $code, string $concept, string $percentage, string $year): void
    {
        $stmt = $con->prepare("INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, estado, vigencia) VALUES (?, ?, '4', 'C', ?, '', 'S', ?)");
        $stmt->bind_param('ssss', $code, $concept, $percentage, $year);
        $stmt->execute();
    }

    /**
     * One account of a concept (module 4, type C): $isDebit is its `debito` column.
     */
    private function conceptAccount(mysqli $con, string $concept, string $account, bool $isDebit, string $startsOn = '2022-01-01', string $costCenter = '01'): void
    {
        $debit = $isDebit ? 'S' : 'N';
        $credit = $isDebit ? 'N' : 'S';
        $stmt = $con->prepare(
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra)
             VALUES (?, 'C', 'N', ?, ?, ?, ?, 'S', '4', ?, '', '')"
        );
        $stmt->bind_param('ssssss', $concept, $account, $costCenter, $debit, $credit, $startsOn);
        $stmt->execute();
    }

    /**
     * A collection as the legacy screen saved it, without its voucher.
     *
     * @param  list<string>  $values
     */
    private function savedCollection(mysqli $con, int $number, string $date = '2026-03-10', string $status = 'S', string $concept = 'APORTES', string $thirdParty = '900', array $values = ['1000'], string $movement = '201'): void
    {
        $total = (string) array_sum(array_map('floatval', $values));
        $stmt = $con->prepare("INSERT INTO tesosinidentificar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, tipo_mov, usuario) VALUES (?, '', ?, '2025', '800', '123-45', ?, ?, '01', ?, ?, ?, 'jdoe')");
        $stmt->bind_param('issssss', $number, $date, $concept, $thirdParty, $total, $status, $movement);
        $stmt->execute();
        foreach ($values as $value) {
            $stmt = $con->prepare("INSERT INTO tesosinidentificar_det (id_recaudo, ingreso, valor, estado, tipo_mov) VALUES (?, '99', ?, ?, ?)");
            $stmt->bind_param('isss', $number, $value, $status, $movement);
            $stmt->execute();
        }
    }

    /**
     * An identification as the legacy screen saved it, without its voucher.
     *
     * @param  list<string>  $values
     */
    private function savedIdentification(mysqli $con, int $id, int $collection = 6, string $date = '2026-04-01', string $status = 'S', string $concept = 'IDENTIFICADO', array $values = ['1000'], string $movement = '201', string $thirdParty = '900'): void
    {
        $total = (string) array_sum(array_map('floatval', $values));
        $stmt = $con->prepare("INSERT INTO tesoidentificar (id, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, tipo_mov) VALUES (?, ?, ?, 2025, '800', '123-45', ?, ?, '01', ?, ?, ?)");
        $stmt->bind_param('iissssss', $id, $collection, $date, $concept, $thirdParty, $total, $status, $movement);
        $stmt->execute();
        foreach ($values as $value) {
            $stmt = $con->prepare("INSERT INTO tesoidentificar_det (id_identificar, ingreso, valor, estado, tipo_mov) VALUES (?, '99', ?, ?, ?)");
            $stmt->bind_param('isss', $id, $value, $status, $movement);
            $stmt->execute();
        }
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
