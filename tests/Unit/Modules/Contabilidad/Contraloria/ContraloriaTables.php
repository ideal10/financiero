<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Contraloria;

use mysqli;
use Tests\Unit\ThrowawayDatabase;

/** The tables the reports for the Contraloria read and write, in a throwaway database. */
trait ContraloriaTables
{
    use ThrowawayDatabase;

    private function contraloriaDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE nivelesctas (id_nivel int, posiciones int, estado varchar(1))',
            'CREATE TABLE cuentas (cuenta varchar(20), tipo varchar(10), estado varchar(1))',
            'CREATE TABLE cuentasnicsp (cuenta varchar(20), nombre varchar(400), tipo varchar(10), estado varchar(1))',
            'CREATE TABLE centrocosto (id_cc varchar(2), entidad varchar(1))',
            'CREATE TABLE comprobante_cab (numerotipo double, tipo_comp int, fecha date, estado varchar(1))',
            'CREATE TABLE comprobante_det (tipo_comp int, numerotipo double, cuenta varchar(10), centrocosto varchar(2), valdebito double, valcredito double)',
            'CREATE TABLE configbasica (nit varchar(30), razonsocial varchar(200), codcontaduria varchar(20), estado varchar(1))',
            'CREATE TABLE chipcarga_cab (entidad varchar(20), nombre_entidad varchar(80), vigencia varchar(4), fecha date, periodo varchar(5), estado varchar(1))',
            "CREATE TABLE chipcarga_det (entidad varchar(20), vigencia varchar(4), periodo varchar(5), cuenta varchar(6), saldoinicial double, debitos double, creditos double, saldofinal double, saldofincte varchar(1), saldofincteno varchar(1), id_entidad varchar(30) NOT NULL DEFAULT '')",
            'CREATE TABLE auditoria (modulo_id int, opcion_id int, usuario_id int, accion varchar(20), ip varchar(50), nombre_funcion varchar(100), fecha datetime, consecutivo text, detalle text)',
            'CREATE TABLE tesobancosctas (cuenta varchar(20), tercero varchar(30), ncuentaban varchar(50), estado varchar(1))',
            'CREATE TABLE conciliacion_cab (cuenta varchar(10), extractobanc double, periodo1 date, periodo2 date)',
            'CREATE TABLE terceros (cedulanit varchar(30), persona int, nombre1 varchar(50), nombre2 varchar(50), apellido1 varchar(50), apellido2 varchar(50), razonsocial varchar(200))',
        ] as $sql) {
            $con->query($sql);
        }
        $con->query("INSERT INTO nivelesctas VALUES (1, 1, 'S'), (2, 2, 'S'), (3, 4, 'S'), (4, 6, 'S'), (5, 9, 'S')");

        return $con;
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string}>  $lines  account, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $number, int $type, string $date, array $lines): void
    {
        $con->query("INSERT INTO comprobante_cab VALUES ({$number}, {$type}, '{$date}', '1')");
        foreach ($lines as $line) {
            $costCenter = $line[3] ?? '01';
            $con->query("INSERT INTO comprobante_det VALUES ({$type}, {$number}, '{$line[0]}', '{$costCenter}', {$line[1]}, {$line[2]})");
        }
    }
}
