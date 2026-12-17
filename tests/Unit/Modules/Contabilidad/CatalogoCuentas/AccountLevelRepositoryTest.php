<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\AccountLevelRepository;
use Modules\Contabilidad\CatalogoCuentas\AccountLevels;
use Modules\Contabilidad\CatalogoCuentas\AccountLevelsAudit;
use App\Audit\AuditContext;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class AccountLevelRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_the_levels_in_order(): void
    {
        $levels = (new AccountLevelRepository($this->levelsDatabase()))->all();

        $this->assertSame([1, 2, 3], array_map(fn ($level): int => $level->level, $levels));
        $this->assertSame([1, 2, 4], array_map(fn ($level): int => $level->positions, $levels));
        $this->assertFalse($levels[2]->isActive);
    }

    public function test_saving_replaces_every_level_with_active_ones_and_leaves_the_expense_levels(): void
    {
        $con = $this->levelsDatabase();

        (new AccountLevelRepository($con))->save(AccountLevels::fromDigits([1, 1, 2, 2]));

        $this->assertSame(
            [['1', '1', 'S', '1'], ['2', '1', 'S', '2'], ['3', '2', 'S', '4'], ['4', '2', 'S', '6']],
            $con->query('SELECT id_nivel, digitos, estado, posiciones FROM nivelesctasing ORDER BY id_nivel')->fetch_all(MYSQLI_NUM),
        );
        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM nivelesctasgas')->fetch_row()[0]);
    }

    public function test_saving_records_the_levels_in_the_audit_log(): void
    {
        $con = $this->levelsDatabase();

        (new AccountLevelRepository($con))->save(AccountLevels::fromDigits([1, 2]), new AuditContext(3, 52, 42, '10.0.0.1', '2026-12-12 10:30:00'));

        $row = $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo, detalle FROM auditoria')->fetch_all(MYSQLI_ASSOC);
        $this->assertCount(1, $row);
        $this->assertSame(['3', '52', '42', 'editar', AccountLevelsAudit::FUNCTION_NAME, '1'], array_slice(array_values($row[0]), 0, 6));
        $this->assertSame(
            ['cabecera' => ['Niveles|2'], 'detalle' => ['columnas' => ['Nivel', 'Dígitos', 'Posiciones'], 'contenido' => ['1|1|1', '2|2|3']]],
            json_decode($row[0]['detalle'], true),
        );
    }

    public function test_a_failed_save_keeps_the_stored_levels(): void
    {
        $con = $this->levelsDatabase();
        $con->query('DROP TABLE auditoria');

        try {
            (new AccountLevelRepository($con))->save(AccountLevels::fromDigits([2, 2]), new AuditContext(3, 52, 42, '10.0.0.1', '2026-12-12 10:30:00'));
            $this->fail('The save should have failed without the audit table.');
        } catch (\Throwable) {
        }

        $this->assertSame('3', $con->query('SELECT COUNT(*) FROM nivelesctasing')->fetch_row()[0]);
    }

    private function levelsDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE nivelesctasing (id_nivel INT NOT NULL, digitos INT NOT NULL, estado VARCHAR(1) NOT NULL, posiciones INT NOT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO nivelesctasing VALUES (2, 1, 'S', 2), (1, 1, 'S', 1), (3, 2, 'N', 4)");
        $con->query('CREATE TABLE nivelesctasgas (id_nivel INT NOT NULL, digitos INT NOT NULL, estado VARCHAR(1) NOT NULL, posiciones INT NOT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO nivelesctasgas VALUES (1, 1, 'S', 1), (2, 1, 'S', 2)");
        $con->query("CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL,
            fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        return $con;
    }
}
