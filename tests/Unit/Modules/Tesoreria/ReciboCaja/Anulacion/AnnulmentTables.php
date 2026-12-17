<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja\Anulacion;

use mysqli;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\CashReceiptTables;

/**
 * The cash receipt tables plus those only Anular recibo de caja reads
 * (`tesopredios`, `tesoabono`), with one receipt of each type:
 *
 * - 10: property tax, settlement 31 (owner 900, years 2025 and 2026), by bank;
 * - 11: industry and commerce, settlement 50;
 * - 12: other collections, settlement 40, in cash account 110505;
 * - 13: property tax whose settlement 77 does not exist;
 * - 14: of an unknown type.
 */
trait AnnulmentTables
{
    use CashReceiptTables;

    private function annulmentDatabase(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $con->query('CREATE TABLE tesopredios (cedulacatastral varchar(30) NOT NULL, ord varchar(4) NOT NULL, tot varchar(4) NOT NULL, e varchar(1) NOT NULL, d varchar(1) NOT NULL, documento varchar(30) NOT NULL, nombrepropietario varchar(150) NOT NULL, direccion varchar(150) NOT NULL, ha varchar(7) NOT NULL, met2 varchar(15) NOT NULL, areacon varchar(15) NOT NULL, avaluo double NOT NULL, vigencia varchar(4) NOT NULL, estado varchar(1) NOT NULL, tipopredio varchar(6) NOT NULL, clasifica varchar(6) NOT NULL, estratos varchar(6) NOT NULL) DEFAULT CHARSET=latin1');
        $con->query("CREATE TABLE tesoabono (id_abono int(11) NOT NULL, idacuerdo int(11) NOT NULL, fecha date NOT NULL, tercero varchar(30) NOT NULL, valortotal double NOT NULL, concepto varchar(300) NOT NULL, estado enum('S','N','R') NOT NULL, tipomovimiento varchar(3) NOT NULL, cierre int(11) NOT NULL, recaudado varchar(8) NOT NULL, cuentacaja varchar(30) NOT NULL, cuentabanco varchar(30) NOT NULL, usuario varchar(20) DEFAULT NULL, recibo int(11) NOT NULL DEFAULT 0) DEFAULT CHARSET=latin1");

        $this->insert($con, 'terceros', ['cedulanit' => '900', 'razonsocial' => 'ANA PEREZ']);
        $this->insert($con, 'terceros', ['cedulanit' => '800', 'razonsocial' => 'BANCO UNO']);
        $this->insert($con, 'tesobancosctas', ['cuenta' => '111005', 'tercero' => '800', 'ncuentaban' => '123-45', 'tipo' => 'Ahorros', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos', ['codigo' => '01', 'nombre' => 'Predial vigente', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos', ['codigo' => '07', 'nombre' => 'Arriendos', 'estado' => 'S']);

        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 31, 'codigocatastral' => '01020003', 'tercero' => '900', 'totaliquida' => 1700, 'concepto' => 'Predial', 'estado' => 'P']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2025', 'totaliquidavig' => 500, 'estado' => 'S']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2026', 'totaliquidavig' => 1200, 'estado' => 'S']);
        $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '01020003', 'vigencia' => '2025', 'pago' => 'S']);
        $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '01020003', 'vigencia' => '2026', 'pago' => 'S']);
        $this->insert($con, 'tesoindustria', ['id_industria' => 50, 'ageliquidado' => '2025', 'tercero' => '800', 'valortotal' => 300, 'estado' => 'P', 'tipo_mov' => '201']);
        $this->insert($con, 'tesorecaudos', ['id_recaudo' => 40, 'tercero' => '900', 'concepto' => 'Arriendo local', 'valortotal' => 1000, 'estado' => 'P']);

        $receipt = fn (int $number, int $settlement, string $type, string $mode = 'caja') => $this->insert($con, 'tesoreciboscaja', [
            'id_recibos' => $number, 'fecha' => '2026-03-10', 'vigencia' => '2026', 'id_recaudo' => $settlement, 'recaudado' => $mode,
            'cuentacaja' => $mode === 'caja' ? '110505' : '', 'cuentabanco' => $mode === 'banco' ? '111005' : '', 'valor' => 1000,
            'estado' => 'S', 'tipo' => $type, 'descripcion' => 'Arriendo', 'usuario' => 'ANA', 'tipo_mov' => '101',
        ]);
        $receipt(10, 31, '1', 'banco');
        $receipt(11, 50, '2');
        $receipt(12, 40, '3');
        $receipt(13, 77, '1');
        $receipt(14, 40, '9');
        $this->insert($con, 'tesoreciboscaja_det', ['id_recibos' => 10, 'ingreso' => '01', 'valor' => 500]);
        $this->insert($con, 'tesoreciboscaja_det', ['id_recibos' => 10, 'ingreso' => '01', 'valor' => 1200]);
        $this->insert($con, 'tesoreciboscaja_det', ['id_recibos' => 12, 'ingreso' => '07', 'valor' => 1000]);
        $this->insert($con, 'tesoreciboscaja_det', ['id_recibos' => 13, 'ingreso' => '07', 'valor' => 1000]);

        return $con;
    }
}
