<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionesController;
use PHPUnit\Framework\TestCase;

/**
 * The internal income settlements are all that LiquidacionesController and
 * its model serve: the transfer ones run on LiquidacionTransferenciaController
 * over Modules\Tesoreria\LiquidacionTransferencia.
 */
final class LiquidacionesControllerTest extends TestCase
{
    public function test_the_transfer_pages_are_gone_from_the_controller(): void
    {
        foreach (['buscarTransferencia', 'crearTransferencia', 'verTransferencia', 'buscarTransferenciaReflejar', 'verTransferenciaReflejar'] as $method) {
            $this->assertFalse(method_exists(LiquidacionesController::class, $method), $method);
        }
    }

    public function test_the_controller_has_no_transfer_type_left(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4).'/app/Http/Controllers/Tesoreria/Recaudos/LiquidacionesController.php');

        $this->assertStringNotContainsString('tesorecaudotransferencialiquidar', $source);
        $this->assertStringNotContainsString('tesoreria/liquidaciones/transferencia', $source);
        $this->assertStringContainsString('refuseOtherSettlements', $source);
    }

    public function test_every_json_endpoint_refuses_a_settlement_type_that_is_not_the_internal_incomes(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4).'/app/Http/Controllers/Tesoreria/Recaudos/LiquidacionesController.php');

        foreach (['guardar', 'reflejar', 'getBuscar', 'getDatos', 'delDatos'] as $method) {
            $this->assertMatchesRegularExpression('/function '.$method.'\(\)\s*\{[^}]*?\$this->refuseOtherSettlements\(\);/s', $source, $method);
        }
    }

    public function test_the_model_keeps_only_the_internal_income_type(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4).'/Modelos/Tesoreria/Recaudos/LiquidacionesModel.php');

        $this->assertStringContainsString('"liquidacion_ingresos"', $source);
        $this->assertStringNotContainsString('liquidacion_transferencia', $source);
        $this->assertStringNotContainsString('tesorecaudotransferencia', $source);
    }
}
