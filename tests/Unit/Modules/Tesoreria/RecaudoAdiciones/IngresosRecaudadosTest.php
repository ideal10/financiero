<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoAdiciones;

use Modules\Tesoreria\RecaudoAdiciones\IngresosRecaudados;
use Modules\Tesoreria\Superavit\SuperavitCatalog;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\Reservas\ReserveTables;

final class IngresosRecaudadosTest extends TestCase
{
    use ReserveTables;

    private const string INCOME = '1.1.01|1.2.1|16|CSF|1';

    public function test_what_one_screen_collected_is_not_pending_in_the_other(): void
    {
        $con = $this->database();
        $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 100.0]]);
        $this->savedSurplus($con, 'S', 250.5);
        $this->savedSurplus($con, 'N', 200.0);

        $surpluses = new SuperavitCatalog($this->throwawayConnection());
        $this->assertSame([649.5, 649.5], [$this->catalog()->pendingAgreements()[0]->pending(), $surpluses->pendingAgreements()[0]->pending()]);
        $this->assertSame(249.5, $this->catalog()->incomeLines($this->catalog()->agreement(5) ?? $this->fail())[0]->pending());
        $this->assertSame(249.5, $surpluses->incomeLines($surpluses->agreement(5) ?? $this->fail())[0]->pending());
    }

    public function test_the_edited_document_is_left_out_but_not_the_other_with_its_number(): void
    {
        $con = $this->database();
        $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 100.0]]);
        $this->savedSurplus($con, 'S', 250.5);
        $collected = new IngresosRecaudados($this->throwawayConnection());

        $this->assertSame([self::INCOME => 350.5], $collected->of(5));
        $this->assertSame([self::INCOME => 250.5], $collected->of(5, IngresosRecaudados::RESERVES, 1));
        $this->assertSame([self::INCOME => 100.0], $collected->of(5, IngresosRecaudados::SURPLUS, 1));
    }

    public function test_a_database_without_the_other_tables_still_works(): void
    {
        $con = $this->reserveDatabase();
        $this->savedReserve($con);

        $this->assertSame([self::INCOME => 600.0], (new IngresosRecaudados($this->throwawayConnection()))->of(5));
    }

    private function database(): mysqli
    {
        $con = $this->reserveDatabase();
        $con->query("CREATE TABLE tesosuperavit (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, estado ENUM('S','N') NOT NULL)");
        $con->query('CREATE TABLE tesosuperavit_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_tesosuperavit INT NOT NULL, rubro VARCHAR(100) NOT NULL, fuente VARCHAR(20) NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL)');

        return $con;
    }

    private function savedSurplus(mysqli $con, string $status, float $value): void
    {
        $con->query("INSERT INTO tesosuperavit (id_acuerdo, estado) VALUES (5, '{$status}')");
        $con->query("INSERT INTO tesosuperavit_det (id_tesosuperavit, rubro, fuente, seccion_presupuestal, medio_pago, vigencia_gasto, valor) VALUES ({$con->insert_id}, '1.1.01', '1.2.1', '16', 'CSF', '1', {$value})");
    }
}
