<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use App\Audit\AuditContext;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the property tax income tables, with the columns
 * and charset of the production ones (cubarral_alcal), and `auditoria`.
 * No rows: each test stores the codes and lines it needs.
 */
trait IngresoPredialTables
{
    use ThrowawayDatabase;

    private function incomeDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        foreach ([
            'CREATE TABLE tesoingresos_predial (codigo VARCHAR(4) NOT NULL, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL, PRIMARY KEY (codigo)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_predial_det (id_det INT(11) NOT NULL AUTO_INCREMENT, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, PRIMARY KEY (id_det)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            "CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
                fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $statement) {
            $con->query($statement);
        }

        return $con;
    }

    private function storeIncome(mysqli $con, string $code, string $name, string $status = 'S', string $incomeType = 'normal'): void
    {
        $statement = $con->prepare("INSERT INTO tesoingresos_predial (codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado) VALUES (?, ?, 'C', ?, '', ?, '')");
        $statement->bind_param('ssss', $code, $name, $status, $incomeType);
        $statement->execute();
    }

    private function storeLine(mysqli $con, string $code, string $concept, string $budgetAccount, string $year, string $status = 'S', string $module = '4', string $source = '1.2.1'): void
    {
        $statement = $con->prepare("INSERT INTO tesoingresos_predial_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente) VALUES (?, ?, ?, 'C', '100', ?, '', ?, ?, ?)");
        $statement->bind_param('sssssss', $code, $concept, $module, $budgetAccount, $status, $year, $source);
        $statement->execute();
    }

    private function audit(int $moduleId = 4): AuditContext
    {
        return new AuditContext($moduleId, 86, 7, '10.0.0.1', '2026-12-21 10:00:00');
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return $con->query($sql)->fetch_all(MYSQLI_NUM);
    }
}
