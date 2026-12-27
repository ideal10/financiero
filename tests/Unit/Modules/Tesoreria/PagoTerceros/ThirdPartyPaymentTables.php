<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoTerceros;

use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\PagoTerceros\LiquidacionPago;
use Modules\Tesoreria\PagoTerceros\PagoLinea;
use Modules\Tesoreria\PagoTerceros\PagoTerceros;
use Modules\Tesoreria\PagoTerceros\PagoTercerosCatalog;
use Modules\Tesoreria\PagoTerceros\PagoTercerosLiquidacion;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRecorder;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRepository;
use mysqli;
use Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal\DisbursementTables;

/**
 * La base de los egresos no presupuestales con lo que se retiene y se recauda
 * para terceros. Causa las retenciones en la orden de pago. En marzo de 2026:
 *
 * - la retención 01 (id 13, cuenta 243601): orden 50 por 1.000,50, con sus rubros 60/40
 *   en los centros 01 y 02; orden 51 por 2.000;
 * - la compuesta 10 (id 10): 80 % departamental (240701) y 20 % municipal (240702),
 *   en la orden 50 por 100;
 * - el ingreso 90 (cuenta 290579): la liquidación interna 70 por 300.
 */
trait ThirdPartyPaymentTables
{
    use DisbursementTables;

    private const string PAYROLL = 'INSERT INTO humparametrosliquida VALUES (13)';

    private function paymentDatabase(): mysqli
    {
        $con = $this->disbursementDatabase();
        foreach ([
            "CREATE TABLE tesopagoterceros (id_pago FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, tercero VARCHAR(30) NOT NULL, banco VARCHAR(30) NOT NULL, cheque VARCHAR(30) NOT NULL, transferencia VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, mes VARCHAR(4) NOT NULL, concepto VARCHAR(150) NOT NULL, cc VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, ajuste VARCHAR(4) NOT NULL, anos INT(4) NOT NULL, desde DATE NOT NULL, hasta DATE NOT NULL, diferencia DOUBLE NOT NULL)",
            "CREATE TABLE tesopagoterceros_det (id_pago FLOAT NOT NULL, movimiento VARCHAR(4) NOT NULL, tipo VARCHAR(1) NOT NULL, valor DOUBLE NOT NULL, cuenta VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL, mes VARCHAR(10) NOT NULL, anio VARCHAR(4) NOT NULL, id_det DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY, cc VARCHAR(2) NOT NULL, destino VARCHAR(20) NOT NULL, consecutivo INT(11) NOT NULL, origen VARCHAR(20) NOT NULL DEFAULT '')",
            'CREATE TABLE tesoordenpago (id_orden INT NOT NULL, tipo_mov VARCHAR(5) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL)',
            'CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT NOT NULL, tipo_mov VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, cc VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesoordenpago_retenciones (id_retencion INT NOT NULL, id_orden INT NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesoegresos (id_egreso INT NOT NULL, id_orden INT NOT NULL, tipo_mov VARCHAR(5) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL)',
            'CREATE TABLE humparametrosliquida (retencion DOUBLE NOT NULL)',
            'CREATE TABLE humnomina (id_nom INT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE humnomina_det_desc (id_nom INT NOT NULL, tipo_descuento VARCHAR(4) NOT NULL, tipo_retencion VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesorecaudos (id_recaudo INT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesorecaudos_det (id_recaudo INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesoreciboscaja (id_recibos INT NOT NULL, id_recaudo INT NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL)',
            'CREATE TABLE tesosinrecaudos (id_recaudo INT NOT NULL, tipo_mov VARCHAR(5) NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesosinrecaudos_det (id_recaudo INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, cc VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesosinreciboscaja (id_recibos INT NOT NULL, id_recaudo INT NOT NULL, tipo_mov VARCHAR(5) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL)',
            'CREATE TABLE tesorecaudotransferencia (id_recaudo INT NOT NULL, tipo_mov VARCHAR(5) NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesorecaudotransferencia_det (id_recaudo INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL)',
            "ALTER TABLE tesoparametros ADD conta_pago VARCHAR(2) NOT NULL DEFAULT '1'",
            "ALTER TABLE tesoingresos_det ADD porcentaje VARCHAR(5) NOT NULL DEFAULT '100'",
            "INSERT INTO dominios (nombre_dominio, valor_inicial) VALUES ('CUENTA_MILES', '580490')",
            "INSERT INTO cuentasnicsp VALUES ('580490', 'AJUSTE A MILES', 'Auxiliar')",
            "INSERT INTO tesoingresos VALUES ('90', 'TURISMO', 'S', 'D', 1), ('91', 'REPARTIDO', 'S', '', 1), ('92', 'SIN CUENTA', 'S', '', 1)",
            "INSERT INTO tesoingresos_det (codigo, concepto, vigencia, porcentaje) VALUES ('90', 'C1', '2026', '100'), ('91', 'C1', '2026', '33.3'), ('91', 'C2', '2026', '66.7'), ('92', 'NADA', '2026', '100')",
            "INSERT INTO tesoordenpago VALUES (50, '201', 'P', '2026-03-05'), (51, '201', 'S', '2026-03-31'), (51, '401', 'S', '2026-03-31'), (52, '201', 'N', '2026-03-10'), (53, '201', 'R', '2026-03-10'), (54, '201', 'P', '2026-04-01')",
            "INSERT INTO tesoordenpago_det (id_orden, tipo_mov, valor, cc) VALUES (50, '201', 600, '01'), (50, '201', 400, '02'), (51, '201', 900, '01'), (51, '401', 900, '02'), (52, '201', 1, '01'), (53, '201', 1, '01'), (54, '201', 1, '01')",
            'INSERT INTO tesoordenpago_retenciones VALUES (13, 50, 1000.5), (10, 50, 100), (13, 51, 2000), (13, 52, 7), (13, 53, 7), (13, 54, 7)',
            "INSERT INTO tesosinrecaudos VALUES (70, '101', '2026-03-31', 'P')",
            "INSERT INTO tesosinrecaudos_det VALUES (70, '90', 300, '')",
            "INSERT INTO tesosinreciboscaja VALUES (71, 70, '101', 'S', '2026-04-08')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->defineWithholding($con, 10, '10', 'COMPUESTA', [['income' => 'E1', 'percentage' => 80, 'destination' => 'D'], ['income' => 'E2', 'percentage' => 20, 'destination' => 'M']], type: 'C');

        return $con;
    }

    /**
     * Lo que envía la pantalla: por defecto, la retención 01 de marzo con una transferencia.
     *
     * @param  array<string, mixed>  $changes  conceptos, como [tipo, movimiento, destino]
     * @return array<string, string>
     */
    private function paymentInput(array $changes = []): array
    {
        $input = [...[
            'fecha' => '2026-04-10', 'concepto' => 'Pago de marzo', 'tercero' => '900',
            'forma' => 'transferencia', 'cuenta' => '111006', 'documento' => 'TR-9',
            'desde' => '2026-03-01', 'hasta' => '2026-03-31', 'ajuste' => '', 'recalcular' => '', 'total' => '',
            'conceptos' => [['R', '13']],
        ], ...$changes];
        if (is_array($input['conceptos'])) {
            $input['conceptos'] = json_encode(array_map(static fn (array $row): array => ['tipo' => $row[0], 'movimiento' => $row[1], 'destino' => $row[2] ?? ''], $input['conceptos']));
        }

        return array_map(strval(...), $input);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function payment(mysqli $con, array $changes = []): PagoTerceros
    {
        return PagoTerceros::fromInput($this->paymentInput($changes), new PagoTercerosCatalog($con));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function pay(mysqli $con, array $changes = []): int
    {
        return $this->payments($con)->create($this->payment($con, $changes), $this->guard($con), $this->context());
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function settle(mysqli $con, array $changes = [], ?int $number = null): LiquidacionPago
    {
        $catalog = new PagoTercerosCatalog($con);

        return (new PagoTercerosLiquidacion($con, $catalog))->of(PagoTerceros::fromInput($this->paymentInput($changes), $catalog), $number);
    }

    /**
     * documento, centro de costo, cuenta y valor de cada línea.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: float}>
     */
    private function owed(LiquidacionPago $settlement): array
    {
        return array_map(static fn (PagoLinea $line): array => [$line->sourceLabel(), $line->costCenter, $line->account, $line->value], $settlement->lines);
    }

    private function payments(mysqli $con): PagoTercerosRecorder
    {
        return new PagoTercerosRecorder($con, new PagoTercerosCatalog($con), new SaldoContable($this->throwawayConnection()));
    }

    private function savedPayments(mysqli $con): PagoTercerosRepository
    {
        $catalog = new PagoTercerosCatalog($con);

        return new PagoTercerosRepository($this->throwawayConnection(), new LegacyNames($con), $catalog, new PagoTercerosLiquidacion($con, $catalog));
    }
}
