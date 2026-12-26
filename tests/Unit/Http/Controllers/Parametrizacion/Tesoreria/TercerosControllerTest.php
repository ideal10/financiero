<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers\Parametrizacion\Tesoreria;

use App\Http\Controllers\Parametrizacion\Tesoreria\TercerosController;
use PHPUnit\Framework\TestCase;

/**
 * Whose permissions the third-party endpoints check: the module copies of
 * the screen post their own search option.
 */
final class TercerosControllerTest extends TestCase
{
    private const array MENU = [
        'parametrizacion/tesoreria/terceros/buscar' => ['w' => false],
        'cont-buscaterceros' => ['w' => true],
        'serv-tercerosBuscar' => ['w' => true],
        'teso-buscaliquidaciones' => ['w' => true],
    ];

    public function test_a_module_copy_runs_under_its_own_search_option(): void
    {
        $this->assertSame('cont-buscaterceros', TercerosController::optionFor('cont-buscaterceros', self::MENU));
        $this->assertSame('serv-tercerosBuscar', TercerosController::optionFor('serv-tercerosBuscar', self::MENU));
    }

    public function test_without_a_module_copy_it_runs_under_the_parametrizacion_option(): void
    {
        $this->assertSame('parametrizacion/tesoreria/terceros/buscar', TercerosController::optionFor('', self::MENU));
        $this->assertSame('teso-buscaterceros', TercerosController::optionFor('', []), 'the former path, while the menu is not synced');
    }

    /**
     * Any other option, or one the user's menu does not have, would lend
     * its permissions to the endpoint: it falls back to this screen's.
     */
    public function test_another_option_or_one_the_menu_lacks_does_not_lend_its_permissions(): void
    {
        $this->assertSame('parametrizacion/tesoreria/terceros/buscar', TercerosController::optionFor('teso-buscaliquidaciones', self::MENU));
        $this->assertSame('parametrizacion/tesoreria/terceros/buscar', TercerosController::optionFor('ccp-buscaterceros', self::MENU));
    }
}
