<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use App\Audit\AuditContext;
use Closure;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * The tables the CHIP reports read and write, with vouchers to add up.
 */
trait InformesChipDatabase
{
    use ThrowawayDatabase;

    private int $voucher = 0;

    private function chipDatabase(): Connection
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        foreach ([
            'CREATE TABLE nivelesctas (id_nivel INT NOT NULL, estado VARCHAR(1) NOT NULL, posiciones INT NOT NULL)',
            'CREATE TABLE cuentas (cuenta VARCHAR(20) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, naturaleza VARCHAR(10) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL, entidad VARCHAR(1) NOT NULL)',
            'CREATE TABLE tipo_comprobante (codigo INT NOT NULL)',
            'CREATE TABLE cuentasaldos (cuenta VARCHAR(20) NOT NULL, saldofinal VARCHAR(20) NOT NULL, vigencia INT NOT NULL, trimestre INT NOT NULL, id DOUBLE NOT NULL)',
            'CREATE TABLE configbasica (nit VARCHAR(20) NOT NULL, razonsocial VARCHAR(100) NOT NULL, codcontaduria VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE chipcarga_cab (entidad VARCHAR(20) NOT NULL, nombre_entidad VARCHAR(80) NOT NULL, vigencia VARCHAR(4) NOT NULL, fecha DATE NOT NULL, periodo VARCHAR(5) NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (entidad, vigencia, periodo)) ENGINE=InnoDB',
            'CREATE TABLE chipcarga_det (entidad VARCHAR(20) NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo VARCHAR(5) NOT NULL, cuenta VARCHAR(6) NOT NULL, saldoinicial DOUBLE NOT NULL, debitos DOUBLE NOT NULL, creditos DOUBLE NOT NULL, saldofinal DOUBLE NOT NULL, saldofincte VARCHAR(1) NOT NULL, saldofincteno VARCHAR(1) NOT NULL, id_entidad VARCHAR(30) NOT NULL, PRIMARY KEY (entidad, vigencia, periodo, cuenta, id_entidad)) ENGINE=InnoDB',
            'CREATE TABLE conta_notas (hora VARCHAR(5) NOT NULL, fecha DATE NOT NULL, usuario VARCHAR(10) NOT NULL, modulo VARCHAR(10) NOT NULL, vigencia INT NOT NULL, periodo VARCHAR(10) NOT NULL, cuenta INT NOT NULL, notas VARCHAR(900) NOT NULL, saldofinal DOUBLE NOT NULL, PRIMARY KEY (modulo, vigencia, periodo, cuenta)) ENGINE=InnoDB',
            'CREATE TABLE cuentasreciprocas (id INT AUTO_INCREMENT PRIMARY KEY, cuenta INT NOT NULL, tercero VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE ccpet_chip (codigo VARCHAR(30) NOT NULL, nit VARCHAR(20) NOT NULL)',
            'CREATE TABLE auditoria (modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            "INSERT INTO nivelesctas VALUES (1, 'S', 1), (2, 'S', 2), (3, 'S', 4), (4, 'S', 6), (5, 'S', 9)",
            "INSERT INTO tipo_comprobante VALUES (102)",
            "INSERT INTO centrocosto VALUES ('01', 'S'), ('07', 'N')",
            "INSERT INTO configbasica VALUES ('800', 'Alcaldía de prueba', '210000000', 'S')",
        ] as $statement) {
            $con->query($statement);
        }

        return $this->throwawayConnection();
    }

    /**
     * An account of both charts.
     */
    private function account(string $account, string $name, string $nature = 'DEBITO'): void
    {
        $this->con->execute_query("INSERT INTO cuentas VALUES (?, 'Auxiliar', 'S')", [$account]);
        $this->con->execute_query("INSERT INTO cuentasnicsp VALUES (?, ?, ?, 'Auxiliar', 'S')", [$account, $name, $nature]);
    }

    /**
     * An active voucher with one line.
     */
    private function movement(int $type, string $date, string $account, float $debit, float $credit = 0, string $costCenter = '01', string $thirdParty = ''): void
    {
        $number = ++$this->voucher;
        $this->con->execute_query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, '', 0, 0, 0, 0, '1')", [$number, $type, $date]);
        $this->con->execute_query(
            "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral) VALUES ('', ?, ?, ?, '', '', ?, ?, '1', '', ?, ?, 0, 0, '')",
            [$account, $thirdParty, $costCenter, $debit, $credit, $type, $number],
        );
    }

    /** A closing balance loaded from the CHIP. */
    private function loaded(string $account, string $amount, int $quarter, int $year): void
    {
        $this->con->execute_query('INSERT INTO cuentasaldos VALUES (?, ?, ?, ?, ?)', [$account, $amount, $year, $quarter, ++$this->voucher]);
    }

    /**
     * A network of the throwaway database, once or several times.
     */
    private function network(int $members = 1): RedContable
    {
        $open = Closure::fromCallable(fn (): mysqli => $this->con);

        return new RedContable(array_fill(0, $members, $open));
    }

    /** The second quarter of 2025. */
    private static function secondQuarter(int $id = 2): RangoChip
    {
        return new RangoChip(2025, new PeriodoChip($id, '10406', 'Abr-Jun'));
    }

    private static function auditContext(): AuditContext
    {
        return new AuditContext(1, 2, 3, '127.0.0.1', '2026-01-01 10:00:00');
    }
}
