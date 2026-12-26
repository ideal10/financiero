<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use Modules\Tesoreria\CierreCaja\CierreCajaRecorder;
use Modules\Tesoreria\CierreCaja\InvalidCierreCaja;
use mysqli;
use PHPUnit\Framework\TestCase;

final class CierreCajaRecorderTest extends TestCase
{
    use ClosingTables;

    public function test_it_saves_what_the_server_calculates(): void
    {
        $con = $this->closingDatabase();
        $number = $this->recorder($con)->create($this->closing(['totrecaudo' => '1', 'observacion' => 'Cerró Peña']), '123', $this->context());

        $this->assertSame([[
            '2026-12-26', self::DAY, '2026', '1200', '50', '50', '1100', '2400', '2400', '1300', '1100', '1000', '1000', '0', '500', '0', '500', '900', '300', '600', 'S', '123', 'Cerró Peña',
        ]], $this->rows($con, 'SELECT fecha, fechacierre, vigencia, billetes, monedas, cheques, consignaciones, totalconteo, totrecaudo, totefectivo, totbancos, totpredial, totpredialefe, totpredialban, totindustria, totindustriaefe, totindustriaban, tototros, tototrosefe, tototrosban, estado, usuario, observacion FROM tesocierrecaja'));
        $this->assertSame([['11', '2400']], $this->rows($con, "SELECT COUNT(*), SUM(valor) FROM tesocierrecajadetalle WHERE id_cierre = {$number}"));
    }

    public function test_the_audit_says_what_was_saved(): void
    {
        $con = $this->closingDatabase();
        $number = $this->recorder($con)->create($this->closing(), '123', $this->context());
        [[$action, $document, $detail]] = $this->rows($con, 'SELECT accion, consecutivo, detalle FROM auditoria');

        $this->assertSame(['crear', (string) $number], [$action, $document]);
        foreach (['Día cerrado', self::DAY, 'Total recaudado', '2,400.00', 'IMPUESTO PREDIAL'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    public function test_a_day_is_closed_only_once(): void
    {
        $con = $this->closingDatabase();
        $number = $this->recorder($con)->create($this->closing(), '123', $this->context());

        $this->assertRejected($con, [], "ya está cerrado con el cierre {$number}", 1);
    }

    public function test_the_database_itself_refuses_two_active_closings_of_a_day(): void
    {
        $con = $this->closingDatabase();
        $this->recorder($con)->create($this->closing(), '123', $this->context());

        $this->expectException(\mysqli_sql_exception::class);
        $con->query("INSERT INTO tesocierrecaja (fechacierre, estado) VALUES ('2026-03-10', 'S')");
    }

    public function test_a_day_without_collections_is_not_closed(): void
    {
        $this->assertRejected($this->closingDatabase(), ['fecha' => '2026-01-01', 'recaudo_visto' => '0'], CierreCajaRecorder::NOTHING_COLLECTED);
    }

    public function test_it_is_rejected_if_the_day_changed_since_it_was_shown(): void
    {
        $this->assertRejected($this->closingDatabase(), ['recaudo_visto' => '2300'], '2,400.00');
    }

    public function test_a_difference_needs_an_observation(): void
    {
        $con = $this->closingDatabase();
        $this->assertRejected($con, ['billetes' => '1000'], CierreCajaRecorder::NEEDS_OBSERVATION);
        // El total cuadra, pero la caja y el banco no.
        $this->assertRejected($con, ['billetes' => '2300', 'consignaciones' => '0'], CierreCajaRecorder::NEEDS_OBSERVATION);

        $this->recorder($con)->create($this->closing(['billetes' => '1000', 'observacion' => 'Faltante']), '123', $this->context());
        $this->assertSame([['2200']], $this->rows($con, 'SELECT totalconteo FROM tesocierrecaja'));
    }

    public function test_annulling_frees_the_day_every_time(): void
    {
        $con = $this->closingDatabase();
        for ($i = 0; $i < 2; $i++) {
            $number = $this->recorder($con)->create($this->closing(), '123', $this->context());
            $this->recorder($con)->annul($number, $this->context());
            $this->assertNull($this->recorder($con)->activeOn(self::DAY));
        }

        $this->assertSame([['N'], ['N']], $this->rows($con, 'SELECT estado FROM tesocierrecaja'));
        $this->assertStringContainsString('Cerrado → Anulado', $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0]);
        $this->assertSame([['4']], $this->rows($con, "SELECT COUNT(*) FROM tesoreciboscaja WHERE fecha = '2026-03-10' AND estado = 'S'"));
    }

    public function test_only_an_active_one_is_annulled(): void
    {
        $con = $this->closingDatabase();
        $number = $this->recorder($con)->create($this->closing(), '123', $this->context());
        $this->recorder($con)->annul($number, $this->context());

        foreach ([$number => CierreCajaRecorder::NOT_ACTIVE, 99 => 'no existe'] as $document => $message) {
            try {
                $this->recorder($con)->annul($document, $this->context());
                $this->fail('No se rechazó.');
            } catch (InvalidCierreCaja $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertRejected(mysqli $con, array $input, string $message, int $saved = 0): void
    {
        try {
            $this->recorder($con)->create($this->closing($input), '123', $this->context());
            $this->fail('No se rechazó.');
        } catch (InvalidCierreCaja $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame([[(string) $saved, (string) $saved]], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesocierrecaja), (SELECT COUNT(*) FROM auditoria)'));
    }
}
