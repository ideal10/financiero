<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Audit\AuditContext;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\BienesServicios\IngresoCatalog;
use Modules\Tesoreria\BienesServicios\IngresoRecorder;
use Modules\Tesoreria\BienesServicios\NuevoIngreso;
use mysqli;

/**
 * Las tablas de ReceiptTables con lo necesario para recaudar:
 * - los ingresos 01 SOFTWARE (gravado, 19 %) y 02 ASESORIA (sin IVA), con el
 *   concepto 03, que debita la 130; la caja 110505; los bancos 111005 (123-45,
 *   BANCO AGRARIO) y 111006 (222), y el 111007, inactivo;
 * - la retención 07 ICA (id 3), que debita la 290;
 * - la liquidación 8, del 1 de marzo, con el ingreso 01 por 1000 sin IVA;
 * - el centro de costo 01, de la sección 16, y el 02, de la 16 y la 21;
 * - el recaudo 4, activo, de otra liquidación que ya no existe.
 */
trait IngresoTables
{
    use ReceiptTables;

    private function collectionDatabase(): mysqli
    {
        $con = $this->receiptDatabase();
        foreach ([
            'CREATE TABLE pptobienesyservicios (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40), idrecibo DOUBLE, valor DOUBLE, vigencia VARCHAR(4), fuente VARCHAR(50), productoservicio VARCHAR(30), medio_pago VARCHAR(3), seccion_presupuestal VARCHAR(2), vigencia_gasto VARCHAR(2))',
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '01'), (16, '02'), (21, '02')",
            'CREATE TABLE ccpetinicialing (cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), vigencia VARCHAR(4), valor DOUBLE)',
            'CREATE TABLE ccpet_adiciones (cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), vigencia VARCHAR(4), valor DOUBLE, tipo_cuenta VARCHAR(1), estado VARCHAR(1))',
            'CREATE TABLE configbasica (restriccion_fechas CHAR(1), meta INT NOT NULL DEFAULT 0)',
            "INSERT INTO configbasica VALUES ('N', 0)",
            "INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01', '')",
            "INSERT INTO tesoparametros (cuentacaja) VALUES ('110505')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('900', 'ACME'), ('800', 'BANCO AGRARIO')",
            "INSERT INTO cuentasnicsp VALUES ('110505', 'CAJA PRINCIPAL', 'Auxiliar'), ('111005', 'AGRARIO CORRIENTE', 'Auxiliar'), ('111006', 'AGRARIO AHORROS', 'Auxiliar'), ('111007', 'CUENTA VIEJA', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', ''), ('111006', '800', '222', 'Ahorros', 'S', ''), ('111007', '800', '333', 'Corriente', 'N', '')",
            "INSERT INTO tesoingresos_ventas VALUES ('01', 'Software', 'S', 'S', '', '', 'S', '01'), ('02', 'Asesoria', 'S', 'S', '', '', 'N', '')",
            "INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, cuenta_clasificadora, vigencia) VALUES ('01', '03', '1.1.02.01', '53122', '2026'), ('02', '03', '', '', '2026')",
            "INSERT INTO conceptoscontables VALUES ('01', 'Iva generado', '4', 'IG', '19')",
            "INSERT INTO teso_ingreso_bienes_servicios VALUES (4, '2026-03-02', 2026, 1, '110505', '', 'Viejo', '900', 10, 0, 0, 10, 'S', '201')",
            "INSERT INTO teso_ingreso_bienes_servicios_det VALUES (12, 4, '01', 'Software', 'D', '0', 10, '01', '1.2.1', 'S')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->conceptAccount($con, 'C', '03', '410', false);
        $this->conceptAccount($con, 'C', '03', '130', true);
        $this->defineWithholding($con, 3, '07', 'ICA', [['income' => '14']]);
        $this->conceptAccount($con, 'RI', '14', '290', true);
        $this->settlement($con, 8, [['01', 1000, 0]]);

        return $con;
    }

    /**
     * Una liquidación activa del 1 de marzo de 2026.
     *
     * @param  list<array{string, float|int, float|int}>  $lines  ingreso, valor e IVA
     */
    private function settlement(mysqli $con, int $number, array $lines): void
    {
        $total = array_sum(array_column($lines, 1));
        $con->query("INSERT INTO tesobienesservicios VALUES ({$number}, {$number}, '2026-03-01', '2026', '900', {$total}, 'Venta', 'S', '01', '1')");
        foreach ($lines as [$income, $value, $vat]) {
            $con->query("INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES ({$number}, '{$income}', {$value}, 'S', '01', '1.2.1', {$vat}, '')");
        }
    }

    /**
     * Lo que envía Crear, con lo que se cambie: recauda la liquidación 8 en el banco 111005.
     *
     * @param  array<string, string>  $input
     */
    private function input(array $input = []): NuevoIngreso
    {
        return NuevoIngreso::fromInput($input + ['fecha' => '2026-03-10', 'liquidacion' => '8', 'forma' => 'banco', 'cuenta' => '111005', 'concepto' => 'Venta', 'retenciones' => '[]']);
    }

    /** La retención 07 ICA, por el valor dado. */
    private function ica(string $value): string
    {
        return (string) json_encode([['id' => '3', 'percentage' => '1', 'value' => $value]]);
    }

    private function recorder(mysqli $con): IngresoRecorder
    {
        return new IngresoRecorder($con, new IngresoCatalog($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 1930, 1, '10.0.0.1', '2026-03-10 09:30:00');
    }
}
