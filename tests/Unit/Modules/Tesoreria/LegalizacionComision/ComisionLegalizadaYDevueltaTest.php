<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComision;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionRecorder;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionRepository;
use Modules\Tesoreria\DevolucionComision\InvalidDevolucionComision;
use Modules\Tesoreria\LegalizacionComision\InvalidLegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComision;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Una comisión de 5 millones que se legaliza y se devuelve por partes: la
 * legalización se amplía editándola y cada reintegro es otra devolución.
 */
final class ComisionLegalizadaYDevueltaTest extends TestCase
{
    use SettlementTables;

    public function test_a_commission_is_settled_and_refunded_in_parts(): void
    {
        $con = $this->settlementDatabase();
        $con->query('UPDATE tesoordenpago SET valorpagar = 5000000, valorretenciones = 0 WHERE id_orden = 10');
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());

        $settlement = $this->recorder($con)->create($this->settledFor($con, 2_000_000), $this->guard($con), $this->audit());
        $this->refund($con, 1_000_000);
        $this->assertSame(2_000_000.0, $catalog->obligation('10')?->balance());

        // La legalización no puede tomar lo que ya se devolvió.
        try {
            $this->recorder($con)->update($settlement, $this->settledFor($con, 4_000_001), $this->guard($con), $this->audit());
            $this->fail('Legalizó lo que ya se había devuelto.');
        } catch (InvalidLegalizacionComision) {
        }
        $this->recorder($con)->update($settlement, $this->settledFor($con, 3_000_000), $this->guard($con), $this->audit());
        $this->assertSame(1_000_000.0, $catalog->obligation('10')?->balance());

        try {
            $this->refund($con, 1_000_001);
            $this->fail('Devolvió lo que ya se había legalizado.');
        } catch (InvalidDevolucionComision $e) {
            $this->assertSame(DevolucionComision::TOO_HIGH, $e->getMessage());
        }
        $second = $this->refund($con, 1_000_000);

        $this->assertNull($catalog->obligation('10'));
        $detail = (new DevolucionComisionRepository($this->throwawayConnection()))->find($second);
        $this->assertSame([3_000_000.0, 2_000_000.0, 0.0], [$detail?->settled, $detail?->refunded, $detail?->pending()]);
        // La cuenta por cobrar de la comisión queda en cero: se acredita lo pagado.
        $this->assertSame([['5000000']], $this->rows($con, "SELECT SUM(valcredito) FROM comprobante_det WHERE cuenta = '5101'"));
    }

    private function settledFor(mysqli $con, int $value): LegalizacionComision
    {
        return $this->settlement($con, ['gastos' => (string) json_encode([['tercero' => '900', 'concepto' => '01', 'valor' => $value]])]);
    }

    private function refund(mysqli $con, int $value): int
    {
        return (new DevolucionComisionRecorder($con, new DevolucionComisionCatalog($this->throwawayConnection())))->record(
            DevolucionComision::fromInput(['fecha' => '2026-03-10', 'obligacion' => '10', 'cuenta_bancaria' => '123-45', 'valor' => (string) $value, 'detalle' => 'Reintegro']),
            $this->guard($con),
            $this->audit(),
        );
    }
}
