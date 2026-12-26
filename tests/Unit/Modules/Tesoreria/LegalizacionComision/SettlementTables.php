<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionCatalog;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRecorder;
use mysqli;
use Tests\Unit\Modules\Tesoreria\DevolucionComision\RefundTables;

/**
 * Las tablas de la devolución de comisión (RefundTables: la obligación 10, de 900
 * netos para ANA PEREZ, la reversada 11 y la anulada 12) más las de la
 * legalización y los conceptos 01 VIATICOS
 * (511101 en el centro 02) y 02 TRANSPORTE (511102, solo en el centro 09).
 */
trait SettlementTables
{
    use RefundTables;

    private function settlementDatabase(): mysqli
    {
        $con = $this->refundDatabase();
        foreach ([
            'CREATE TABLE teso_legalizacion_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consec_legalizacion INT NOT NULL, tercero VARCHAR(50) NOT NULL, concepto VARCHAR(5) NOT NULL, cuenta_contable VARCHAR(20) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE teso_legalizacion_anexos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consec_legalizacion INT NOT NULL, descripcion TEXT NOT NULL, anexo TEXT NOT NULL)',
            'CREATE TABLE conceptoscontables (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, modulo VARCHAR(2) NOT NULL, tipo VARCHAR(2) NOT NULL)',
            "CREATE TABLE conceptoscontables_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, cuenta VARCHAR(10) NOT NULL, cc VARCHAR(2) NOT NULL, debito VARCHAR(1) NOT NULL, credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', modulo VARCHAR(2) NOT NULL DEFAULT '4', fechainicial DATE NOT NULL)",
            "INSERT INTO conceptoscontables VALUES ('01', 'VIATICOS', '4', 'LE'), ('02', 'TRANSPORTE', '4', 'LE'), ('01', 'OTRA COSA', '4', 'IG')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, cuenta, cc, debito, credito, estado, fechainicial) VALUES
                ('01', 'LE', '999901', '02', 'S', 'N', 'N', '2025-01-01'),
                ('01', 'LE', '511101', '02', 'S', 'N', 'S', '2025-01-01'),
                ('01', 'LE', '511199', '09', 'S', 'N', 'S', '2025-06-01'),
                ('01', 'LE', '511105', '02', 'S', 'N', 'S', '2026-06-01'),
                ('02', 'LE', '511102', '09', 'S', 'N', 'S', '2025-01-01')",
            // Mayor que 2.147.483.647: antes se guardaba cambiado.
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('9001234567', 'HOTEL CENTRAL')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function settlement(mysqli $con, array $changes = []): LegalizacionComision
    {
        return LegalizacionComision::fromInput($changes + $this->input(), new LegalizacionComisionCatalog($con));
    }

    /**
     * @return array<string, string>
     */
    private function input(): array
    {
        return [
            'fecha' => '2026-03-10',
            'obligacion' => '10',
            'detalle' => "Comisión a\nBogotá",
            'gastos' => '[{"tercero":"900","concepto":"01","valor":500.5},{"tercero":"9001234567","concepto":"02","valor":"100"}]',
        ];
    }

    private function recorder(mysqli $con): LegalizacionComisionRecorder
    {
        return new LegalizacionComisionRecorder($con, new LegalizacionComisionCatalog($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }
}
