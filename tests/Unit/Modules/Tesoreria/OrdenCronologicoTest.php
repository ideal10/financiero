<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria;

use Modules\Tesoreria\OrdenCronologico;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class OrdenCronologicoTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_a_new_document_cannot_be_dated_before_the_latest_of_its_year(): void
    {
        $order = OrdenCronologico::liquidacionesIngresosInternos($this->database());

        $this->assertSame('La fecha no puede ser anterior a la de la liquidación 3 (10/03/2026).', $order->refusal('2026-03-09'));
        $this->assertSame('', $order->refusal('2026-03-10'));
        $this->assertSame('', $order->refusal('2026-04-01'));
    }

    public function test_annulled_reversed_and_other_years_do_not_count(): void
    {
        $order = OrdenCronologico::liquidacionesIngresosInternos($this->database());

        // La 5 está anulada, la 6 reversada y la 7 es del 2027.
        $this->assertSame('', $order->refusal('2026-03-11'));
        $this->assertSame('', $order->refusal('2025-01-01'));
    }

    public function test_without_the_setting_any_date_is_allowed(): void
    {
        $con = $this->database();
        $con->query("UPDATE configbasica SET restriccion_fechas = 'N'");

        $this->assertSame('', OrdenCronologico::liquidacionesIngresosInternos($con)->refusal('2026-01-01'));
    }

    public function test_an_edited_document_stays_between_its_neighbors(): void
    {
        $order = OrdenCronologico::liquidacionesIngresosInternos($this->database());

        $this->assertSame('', $order->refusal('2026-03-05', 2, '2026-03-04'));
        $this->assertSame('La fecha no puede ser anterior a la de la liquidación 1 (01/03/2026).', $order->refusal('2026-02-28', 2, '2026-03-04'));
        $this->assertSame('La fecha no puede ser posterior a la de la liquidación 3 (10/03/2026).', $order->refusal('2026-03-11', 2, '2026-03-04'));
    }

    public function test_an_old_document_out_of_order_keeps_its_date_and_can_come_closer(): void
    {
        $con = $this->database();
        $order = OrdenCronologico::liquidacionesIngresosInternos($con);
        $this->assertSame('', $order->refusal('2026-02-01', 2, '2026-02-01'));

        // Con los vecinos en desorden solo se exige el anterior.
        $con->query("UPDATE tesosinrecaudos SET fecha = '2026-03-20' WHERE id_recaudo = 1");
        $this->assertSame('', $order->refusal('2026-03-21', 2, '2026-02-01'));
        $this->assertStringContainsString('anterior a la de la liquidación 1', $order->refusal('2026-03-19', 2, '2026-02-01'));
    }

    public function test_la_reversion_de_una_obligacion_no_cuenta(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)');
        $con->query("INSERT INTO tesoordenpago VALUES (1, '2026-03-01', 'P', '201'), (2, '2026-03-05', 'R', '201'), (2, '2026-06-01', 'R', '401')");

        $this->assertSame('La fecha no puede ser anterior a la de la obligación 1 (01/03/2026).', OrdenCronologico::obligaciones($con)->refusal('2026-02-28'));
        $this->assertSame('', OrdenCronologico::obligaciones($con)->refusal('2026-03-02'));
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE configbasica (restriccion_fechas CHAR(1))',
            "INSERT INTO configbasica VALUES ('S')",
            'CREATE TABLE tesosinrecaudos (id_recaudo FLOAT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            "INSERT INTO tesosinrecaudos VALUES (1, '2026-03-01', 'S', '101'), (2, '2026-03-04', 'P', '101'), (3, '2026-03-10', 'P', '101'), (4, '2026-03-10', 'R', '301'),
                (5, '2026-05-01', 'N', '101'), (6, '2026-05-02', 'R', '101'), (7, '2027-01-01', 'S', '101')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
