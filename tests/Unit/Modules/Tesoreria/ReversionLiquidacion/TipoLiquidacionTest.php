<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use PHPUnit\Framework\TestCase;

/**
 * The tables, vouchers and menu options the legacy Reversion*Model and
 * controllers used.
 */
final class TipoLiquidacionTest extends TestCase
{
    public function test_each_type_keeps_its_legacy_tables_vouchers_and_option(): void
    {
        $this->assertSame(
            [
                ['tesosinrecaudos', 'tesosinrecaudos_det', 26, 2026, true, 'tesosinreciboscaja', 'tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/crear'],
                ['tesorecaudos', 'tesorecaudos_det', 2, 2002, false, 'tesoreciboscaja', 'tesoreria/recaudos/reversion-otros-tributos/crear'],
                ['tesorecaudotransferencialiquidar', 'tesorecaudotransferencialiquidar_det', 28, 2028, true, 'tesorecaudotransferencia', 'tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear'],
            ],
            array_map(fn (TipoLiquidacion $type): array => [
                $type->table(),
                $type->linesTable(),
                $type->voucherType(),
                $type->reversalVoucherType(),
                $type->hasMovementType(),
                $type->collections()['table'],
                $type->menuOption(),
            ], TipoLiquidacion::cases()),
        );
    }

    public function test_the_liquidation_it_opens_has_a_route(): void
    {
        $routes = (string) file_get_contents(dirname(__DIR__, 5).'/routes/tesoreria.php');

        foreach (TipoLiquidacion::cases() as $type) {
            $this->assertStringContainsString("'".$type->liquidationUrl().'{', $routes);
        }
    }

    public function test_the_menu_points_at_each_option(): void
    {
        $menu = (string) file_get_contents(dirname(__DIR__, 5).'/Librerias/services/Navegacion/Utiles/Variables.php');

        foreach (TipoLiquidacion::cases() as $type) {
            $this->assertStringContainsString('"ruta"=>"'.$type->menuOption().'"', $menu);
        }
    }
}
