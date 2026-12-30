<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use PHPUnit\Framework\TestCase;

/**
 * Contabilidad > Herramientas > Estado de comprobantes: the cards of its menus
 * are links written in the script, so a screen that changes its address would
 * leave one that opens nothing.
 */
final class EstadoComprobantesMenuTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../..';

    private const string CONTROLLERS = self::ROOT.'/app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes';

    private const string SCRIPTS = self::ROOT.'/assets/js/Contabilidad/Herramientas/EstadoComprobantes/';

    /** Both ways: every card has a route, and every screen of the option has a card. */
    public function test_the_menus_open_every_screen_and_each_one_has_a_route(): void
    {
        preg_match_all('~tarjeta\("([a-z0-9/-]+)"~', (string) file_get_contents(self::SCRIPTS.'menu.js'), $cards);
        preg_match_all("~'contabilidad/herramientas/estado-comprobantes/([a-z0-9/-]+)'~", (string) file_get_contents(self::ROOT.'/routes/contabilidad.php'), $routes);

        $this->assertEqualsCanonicalizing(array_values(array_diff(array_unique($routes[1]), ['menu'])), $cards[1]);
    }

    /** One left on the old page would lose its script or bring back css/style.css. */
    public function test_every_screen_is_of_the_stylebook_and_has_its_script(): void
    {
        $controllers = array_diff((array) glob(self::CONTROLLERS.'/*Controller.php'), [self::CONTROLLERS.'/EstadoComprobantesMenuController.php']);
        $this->assertNotEmpty($controllers);

        foreach ($controllers as $file) {
            $controller = (string) file_get_contents((string) $file);

            $this->assertStringContainsString('use EstadoComprobantesScreen;', $controller, (string) $file);
            $this->assertSame(1, preg_match("~\\\$this->screen\\(.*'([a-z0-9_]+\\.js)'~", $controller, $script), (string) $file);
            $this->assertFileExists(self::SCRIPTS.$script[1]);
        }
    }
}
