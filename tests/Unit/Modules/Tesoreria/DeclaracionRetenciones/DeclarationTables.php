<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DeclaracionRetenciones;

use Modules\Tesoreria\DeclaracionRetenciones\ConsultaDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\InformeDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\Movimiento;
use Modules\Tesoreria\DeclaracionRetenciones\TipoInforme;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con lo que leen los informes. En marzo de 2026:
 *
 * - retención 08 (id 22, nacional): 40 sobre 1.000 en la obligación 10, girada por el
 *   egreso 50 desde la cuenta 123-45; 20 sobre 500 en la 11, sin pagar;
 * - retención 09 (id 8), compuesta: 60 % departamental y 40 % municipal; 100 en la 10.
 *   Su id es el código de la 08 al revés de como los confundía la pantalla anterior;
 * - egreso no presupuestal 7: 8 de la 08 sobre 200, desde 678-90;
 * - ingreso 90 (departamental): recibo 30 por 500 en el banco, 31 anulado de la misma
 *   liquidación, interno 40 por 300 en la caja y transferencias 60 y 61 por 70 y 80,
 *   cada una en su cuenta; el 92 no tiene cuenta contable;
 * - descuentos de la nómina 5: libranza (07) de dos personas, 10 y 15, pagada al
 *   beneficiario desde 678-90 con otros tres egresos desde 123-45.
 */
trait DeclarationTables
{
    use ThrowawayDatabase;

    private function declarationDatabase(string $accountedOn = '1'): mysqli
    {
        $con = $this->throwawayDatabase();
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        foreach ([
            'CREATE TABLE tesoparametros (conta_pago VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoretenciones (id INT NOT NULL PRIMARY KEY, codigo VARCHAR(10) NOT NULL, nombre VARCHAR(150) NOT NULL, tipo VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(1) NOT NULL, retencion DOUBLE NOT NULL, iva VARCHAR(1) NOT NULL, destino VARCHAR(1) NOT NULL)',
            "CREATE TABLE tesoretenciones_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10) NOT NULL, cod_presu VARCHAR(20) NOT NULL DEFAULT '', conceptocausa VARCHAR(5) NOT NULL DEFAULT '-1', conceptoingreso VARCHAR(5) NOT NULL, conceptosgr VARCHAR(5) NOT NULL DEFAULT '-1', porcentaje DOUBLE NOT NULL, destino VARCHAR(1) NOT NULL)",
            'CREATE TABLE tesoretenciones_det_presu (codigo VARCHAR(10), cod_presu VARCHAR(20), id_retencion INT, cuentapres VARCHAR(20), cuenta_clasificadora VARCHAR(20), fuente VARCHAR(20), seccion VARCHAR(5))',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(4) NOT NULL, is_tercero TINYINT(1) NOT NULL)',
            'CREATE TABLE tesoingresos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, vigencia VARCHAR(4) NOT NULL, porcentaje VARCHAR(5) NOT NULL)',
            'CREATE TABLE conceptoscontables_det (codigo VARCHAR(20) NOT NULL, tipo VARCHAR(2) NOT NULL, modulo VARCHAR(2) NOT NULL, cuenta VARCHAR(20) NOT NULL, fechainicial DATE NOT NULL)',
            'CREATE TABLE humparametrosliquida (retencion DOUBLE NOT NULL)',
            'CREATE TABLE humvariablesretenciones (codigo VARCHAR(4) NOT NULL, nombre VARCHAR(100) NOT NULL, beneficiario VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesomediodepagossf (id INT NOT NULL, nombre VARCHAR(100) NOT NULL, tercero VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, persona INT NOT NULL DEFAULT 1, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '')",
            'CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, conceptorden VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, base DOUBLE NOT NULL, iva DOUBLE NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoordenpago_retenciones (id_retencion VARCHAR(4) NOT NULL, id_orden INT NOT NULL, valor DOUBLE NOT NULL, base DOUBLE NULL)',
            'CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(40) NOT NULL, cuentabanco VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoegresos_det (id_egreso INT NOT NULL, id_orden INT NOT NULL)',
            'CREATE TABLE tesopagotercerosvigant (id_pago FLOAT NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, fecha DATE NOT NULL, valor DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, banco VARCHAR(30) NOT NULL)',
            'CREATE TABLE tesopagotercerosvigant_retenciones (id_retencion VARCHAR(10) NOT NULL, id_egreso INT NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesopagotercerosvigant_det (id_pago FLOAT NOT NULL, movimiento VARCHAR(4) NOT NULL, tipo VARCHAR(1) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesopagoterceros (id_pago FLOAT NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, fecha DATE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, banco VARCHAR(30) NOT NULL)',
            'CREATE TABLE tesopagoterceros_det (id_pago FLOAT NOT NULL, movimiento VARCHAR(4) NOT NULL, tipo VARCHAR(1) NOT NULL, destino VARCHAR(2) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesorecaudos (id_recaudo FLOAT NOT NULL, tercero VARCHAR(40) NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesorecaudos_det (id_recaudo INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL)',
            "CREATE TABLE tesoreciboscaja_cuentas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibo INT NOT NULL, orden TINYINT NOT NULL, cuenta VARCHAR(30) NOT NULL, numero VARCHAR(50) NOT NULL, valor DOUBLE NOT NULL)",
            "CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL, id_recaudo INT NOT NULL, fecha DATE NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, contribuyente VARCHAR(40) NOT NULL DEFAULT '')",
            'CREATE TABLE tesosinrecaudos (id_recaudo FLOAT NOT NULL, tercero VARCHAR(40) NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesosinreciboscaja (id_recibos FLOAT NOT NULL, id_recaudo INT NOT NULL, fecha DATE NOT NULL, tipo_mov VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentabanco VARCHAR(30) NOT NULL)',
            'CREATE TABLE tesosinreciboscaja_det (id_recibos INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(40) NOT NULL, concepto VARCHAR(250) NOT NULL, ncuentaban VARCHAR(40) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesorecaudotransferencia_det (id_recaudo INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE humnomina (id_nom INT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, descripcion TEXT NOT NULL, estado VARCHAR(1) NOT NULL, tipo TINYINT NOT NULL)',
            'CREATE TABLE humnomina_aprobado (id_aprob INT NOT NULL, id_nom INT NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE humnomina_det_desc (id_nom INT NOT NULL, tercero VARCHAR(20) NOT NULL, valor INT NOT NULL, tipo_retencion VARCHAR(10) NOT NULL, tipo_descuento VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoegresosnomina (id_egreso INT NOT NULL, id_orden INT NOT NULL, tercero VARCHAR(40) NOT NULL, cuentabanco VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',

            "INSERT INTO tesoparametros VALUES ('{$accountedOn}')",
            "INSERT INTO humparametrosliquida VALUES (32)",
            "INSERT INTO tesoretenciones VALUES (22, '08', 'SERVICIOS 4%', 'C', 'S', '1', 4, '0', 'N'), (8, '09', 'TURISMO', 'C', 'S', '1', 2, '0', 'D'), (32, '18', 'EMPLEADOS', 'S', 'S', '1', 0, '0', 'N'), (36, '22', 'ANTICIPO', 'S', 'S', '1', 0, '0', ''), (40, '30', 'SIN CONCEPTO', 'C', 'S', '1', 0, '0', 'M')",
            "INSERT INTO tesoretenciones_det (codigo, conceptoingreso, porcentaje, destino) VALUES ('08', 'R1', 100, 'N'), ('09', 'R2', 60, 'D'), ('09', 'R3', 40, 'M'), ('30', '-1', 100, 'M')",
            "INSERT INTO tesoingresos VALUES ('90', 'ESTAMPILLA', 'S', 'D', 1), ('92', 'SIN CUENTA', 'S', '', 0)",
            "INSERT INTO tesoingresos_det (codigo, concepto, vigencia, porcentaje) VALUES ('90', 'C9', '2020', '100'), ('90', 'C1', '2026', '100'), ('92', 'C5', '2026', '100')",
            "INSERT INTO conceptoscontables_det VALUES ('C1', 'C', '4', '290580', '2020-01-01'), ('C5', 'C', '4', '580490', '2020-01-01')",
            "INSERT INTO humvariablesretenciones VALUES ('07', 'LIBRANZA', '700', 'S')",
            "INSERT INTO tesomediodepagossf VALUES (7, 'SSF SIETE', '', 'S')",
            "INSERT INTO tesobancosctas VALUES ('11100501', '800', '123-45'), ('11100502', '801', '678-90')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO UNO'), ('801', 'BANCO DOS'), ('900', 'ASEO <b>SAS</b>'), ('901', 'OTRO'), ('700', 'COOPERATIVA')",

            "INSERT INTO tesoordenpago VALUES (10, '2026-03-10', '900', 'ASEO', 'P', 1000, 190, '201'), (11, '2026-03-31', '901', 'PAPELERIA', 'S', 500, 95, '201'), (12, '2026-03-12', '900', 'ANULADA', 'N', 1, 0, '201'), (13, '2026-03-12', '900', 'REVERSADA', 'R', 1, 0, '201'), (14, '2026-04-01', '900', 'ABRIL', 'P', 1, 0, '201')",
            "INSERT INTO tesoordenpago_retenciones VALUES ('22', 10, 40, 1000), ('8', 10, 100, 1000), ('22', 11, 20, NULL), ('22', 12, 7, 1), ('22', 13, 7, 1), ('22', 14, 7, 1)",
            "INSERT INTO tesoegresos VALUES (49, 10, '2026-04-01', '900', '678-90', 'N', '201'), (50, 10, '2026-04-05', '900', '123-45', 'S', '201')",
            "INSERT INTO tesopagotercerosvigant VALUES (7, '900', '2026-03-15', 200, 'DEVOLUCION', 'S', '11100502'), (8, '900', '2026-03-15', 200, 'ANULADO', 'N', '11100502')",
            "INSERT INTO tesopagotercerosvigant_retenciones VALUES ('22', 7, 8), ('22', 8, 8)",
            "INSERT INTO tesorecaudos VALUES (20, '900', 'LICENCIA', 'P'), (21, '900', 'SIN CUENTA', 'P')",
            "INSERT INTO tesorecaudos_det VALUES (20, '90', 200), (20, '90', 300), (21, '92', 45)",
            "INSERT INTO tesoreciboscaja VALUES (30, 20, '2026-03-20', '3', 'S', 'banco', '11100501', '901'), (31, 20, '2026-03-19', '3', 'N', 'banco', '11100501', ''), (32, 21, '2026-03-20', '3', 'S', 'banco', '11100501', '')",
            "INSERT INTO tesosinrecaudos VALUES (45, '900', 'INTERNO', 'P', '101'), (46, '900', 'SIN RECAUDAR', 'S', '101')",
            "INSERT INTO tesosinreciboscaja VALUES (40, 45, '2026-03-21', '101', 'S', 'caja', '')",
            "INSERT INTO tesosinreciboscaja_det VALUES (40, '90', 300)",
            "INSERT INTO tesorecaudotransferencia VALUES (60, '2026-03-22', '900', 'UNA', '123-45', '101', 'S'), (61, '2026-03-23', '901', 'OTRA', '678-90', '101', 'S'), (62, '2026-03-23', '901', 'ANULADA', '678-90', '101', 'N')",
            "INSERT INTO tesorecaudotransferencia_det VALUES (60, '90', 70), (61, '90', 80), (62, '90', 9)",
            "INSERT INTO humnomina VALUES (5, '2026-03-25', 'NOMINA MARZO', 'P', 1)",
            "INSERT INTO humnomina_aprobado VALUES (1, 5, '2026-03-26', '901', 'S', '201'), (2, 5, '2026-03-26', '902', 'S', '201'), (3, 5, '2026-03-26', '903', 'N', '201')",
            "INSERT INTO humnomina_det_desc VALUES (5, '901', 10, '07', 'DE', 'P'), (5, '902', 15, '07', 'DE', 'P'), (5, '903', 99, '07', 'DE', 'P'), (5, '901', 33, '18', 'RE', 'S')",
            "INSERT INTO tesoegresosnomina VALUES (1, 5, '901', '123-45', 'S', '201'), (2, 5, '902', '123-45', 'S', '201'), (3, 5, '904', '123-45', 'S', '201'), (4, 5, '700', '678-90', 'S', '201')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function report(mysqli $con, TipoInforme $type, array $filters = []): InformeDeclaracion
    {
        return InformeDeclaracion::read($con, $type, ConsultaDeclaracion::fromInput($filters + ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31']));
    }

    /**
     * Cada movimiento en una línea: "R-08 Obligacion 10 40/1000 123-45".
     *
     * @return list<string>
     */
    private function lines(InformeDeclaracion $report): array
    {
        return array_map(static fn (Movimiento $row): string => "{$row->concept->key()} {$row->source->name} {$row->number} {$row->value}/{$row->base} ".($row->account->account ?: $row->account->name), $report->found->movements);
    }
}
