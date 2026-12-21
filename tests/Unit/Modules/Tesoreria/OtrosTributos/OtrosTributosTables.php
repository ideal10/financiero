<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\OtrosTributos\IngresoCatalog;
use Modules\Tesoreria\OtrosTributos\IngresoRepository;
use mysqli;
use Tests\Unit\Modules\Tesoreria\RetencionPago\WithholdingTables;

/**
 * The withholding screens' catalogs (WithholdingTables: section 16, income
 * accounts 1.1.01 with CUIN, 1.1.02 with goods, 1.9 old; source 1.2.1; CUIN
 * C-1; goods 1234567) plus the income tables with the columns and charset
 * of the production ones (cubarral_alcal) and the treasury C concepts 13
 * (DONACIONES) and 14 (CONVENIOS). No income rows: each test stores the
 * codes and lines it needs.
 */
trait OtrosTributosTables
{
    use WithholdingTables;

    private function incomeDatabase(): mysqli
    {
        $con = $this->withholdingDatabase();
        foreach ([
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL, is_tercero INT(11) DEFAULT NULL, is_cuenta INT(11) DEFAULT NULL, PRIMARY KEY (codigo)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_det (id_det INT(11) NOT NULL AUTO_INCREMENT, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL, PRIMARY KEY (id_det)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_precios (ingreso VARCHAR(4) NOT NULL, precio DOUBLE NOT NULL, fecha DATETIME NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (ingreso, precio, fecha, estado)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_fuentes (id INT(11) NOT NULL AUTO_INCREMENT, codigo VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            "CREATE TABLE conceptoscontables_det (id_det INT(11) NOT NULL AUTO_INCREMENT, codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, tipocuenta VARCHAR(3) NOT NULL, cuenta VARCHAR(10) NOT NULL, cc VARCHAR(2) NOT NULL, debito VARCHAR(1) NOT NULL, credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(2) NOT NULL, fechainicial DATE NOT NULL, asociado_a VARCHAR(10) NOT NULL DEFAULT '', destino_compra VARCHAR(5) NOT NULL DEFAULT '', PRIMARY KEY (id_det)) ENGINE=InnoDB DEFAULT CHARSET=latin1",
            "INSERT INTO conceptoscontables (codigo, nombre, modulo, tipo) VALUES ('13', 'DONACIONES', '4', 'C'), ('14', 'CONVENIOS', '4', 'C'), ('15', 'OTRO MODULO', '3', 'C')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function storeIncome(mysqli $con, string $code, string $name, string $type = 'C', ?int $thirdParty = 2, ?int $affectsBudget = 2, string $status = 'S', string $destination = 'M'): void
    {
        Query::execute(
            $con,
            "INSERT INTO tesoingresos (codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado, is_tercero, is_cuenta) VALUES (?, ?, ?, ?, ?, 'normal', 'S', ?, ?)",
            [$code, $name, $type, $status, $destination, $thirdParty, $affectsBudget],
        );
    }

    private function storeLine(mysqli $con, string $code, string $concept, string $account, string $year = '', string $percentage = '100', string $module = '4', string $type = 'C', string $source = '', string $section = '16'): void
    {
        Query::execute(
            $con,
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES (?, ?, ?, ?, ?, ?, '', 'S', ?, ?, ?)",
            [$code, $concept, $module, $type, $percentage, $account, $year, $source, $section],
        );
    }

    /**
     * An active account of a concept of treasury (module 4, type C), posted
     * on the debit mark S (receipts, transfers) or N (unclassified collections).
     */
    private function storeConceptAccount(mysqli $con, string $concept, string $account = '410505', string $debit = 'S', string $startsOn = '2020-01-01'): void
    {
        Query::execute(
            $con,
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES (?, 'C', 'N', ?, '01', ?, ?, 'S', '4', ?)",
            [$concept, $account, $debit, $debit === 'S' ? 'N' : 'S', $startsOn],
        );
    }

    private function incomeAudit(int $moduleId = 4): AuditContext
    {
        return new AuditContext($moduleId, 86, 7, '10.0.0.1', '2026-12-21 15:30:00');
    }

    private function incomeCatalog(): IngresoCatalog
    {
        return new IngresoCatalog($this->throwawayConnection());
    }

    private function incomeRepository(): IngresoRepository
    {
        return new IngresoRepository($this->throwawayConnection(), $this->incomeCatalog());
    }
}
