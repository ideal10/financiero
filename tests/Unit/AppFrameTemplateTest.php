<?php

declare(strict_types=1);

namespace Tests\Unit;

use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Renders the templates that put the menu and the top bar of the library on
 * the pages of the old style: legacySidebar.php and legacyHeader.php for the
 * root pages and headerAdmin.php for the Vue ones, turning every PHP warning
 * into a failure. There is no database here, so the entity comes out empty
 * (App\Stylebook\FrameFactoryTest has it).
 */
final class AppFrameTemplateTest extends TestCase
{
    private const string ROOT = __DIR__.'/../..';

    private const array OPEN_SESSION = ['usuario' => 'PERSONA DE EJEMPLO', 'perfil' => 'ADMINISTRADOR', 'cedulausu' => '900'];

    private string|false $log;

    protected function setUp(): void
    {
        $this->log = ini_set('error_log', '/dev/null');
        $_SERVER['HTTP_HOST'] = 'demo.test';
        $this->open('teso-egreso-ccpet.php');
        $_SESSION = [...self::OPEN_SESSION, 'navegacion' => [$this->module(7, 'Tesorería', 'teso'), $this->module(9, 'Contabilidad', 'cont')]];
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        ini_set('error_log', (string) $this->log);
        $_SESSION = [];
    }

    #[RunInSeparateProcess]
    public function test_a_legacy_page_has_the_menu_of_the_module_it_says_with_its_option_marked(): void
    {
        $frame = $this->frame($this->render('legacySidebar', ['modulo' => 'teso']));

        $this->assertSame(['id' => 7, 'name' => 'Tesorería'], $frame['module']);
        $this->assertSame(['Inicio', 'Procesos', 'Ayuda'], array_column($frame['menu'], 'label'));
        $this->assertSame(['Procesos', 'Orden de pago'], $frame['trail']);
        $this->assertSame('http://demo.test/financiero/teso-egreso-ccpet', $frame['menu'][1]['children'][0]['href']);
        $this->assertSame('Persona De Ejemplo', $frame['user']['name']);
    }

    #[RunInSeparateProcess]
    public function test_a_legacy_page_outside_the_menu_still_has_the_menu_of_its_module(): void
    {
        $this->open('cont-otra-pagina.php');

        $frame = $this->frame($this->render('legacySidebar', ['modulo' => 'cont']));

        $this->assertSame('Contabilidad', $frame['module']['name']);
        $this->assertSame([], $frame['trail']);
    }

    #[RunInSeparateProcess]
    public function test_a_closed_session_has_a_frame_that_offers_to_log_in(): void
    {
        $_SESSION = ['codigo_dominio' => '01'];

        $frame = $this->frame($this->render('legacySidebar', ['modulo' => 'teso']));

        $this->assertNull($frame['user']);
        $this->assertSame(['href' => 'http://demo.test/financiero/auth/login'], $frame['login']);
        $this->assertSame(['Inicio', 'Ayuda'], array_column($frame['menu'], 'label'));
        $this->assertStringNotContainsString('avisos_agenda.js', $this->render('legacyHeader'));
    }

    #[RunInSeparateProcess]
    public function test_the_frame_is_drawn_while_the_page_is_parsed(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertInOrder($html, [
            'document.documentElement.dataset', 'fonts/noto-sans-condensed.woff2"', 'dist/stylebook.frame.js?v=', 'assets/js/stylebook/frame_state.js?v=',
            '<ui-frame class="menu-sidebar"><a href="http://demo.test/financiero/principal/inicio">Inicio</a></ui-frame>', '<script type="application/json">',
            'FrameState.prepare(', 'StylebookFrame.mount(', 'onCloseNotice: FrameState.closeNotice', 'FrameState.attach(',
        ]);
        $this->assertDoesNotMatchRegularExpression('~<script[^>]*(defer|async|type="module")~', $html);
    }

    /** 58 pages say they are iso-8859-1, and a name with markup must not close the script. */
    #[RunInSeparateProcess]
    public function test_the_frame_reads_the_same_in_any_charset_and_cannot_close_its_script(): void
    {
        $_SESSION['usuario'] = '</script><b>José</b>';

        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertSame(1, preg_match('~^[\x00-\x7F]+$~', $html));
        $this->assertStringNotContainsString('</script><b>', $html);
        $this->assertSame('</Script><B>José</B>', $this->frame($html)['user']['name']);
    }

    #[RunInSeparateProcess]
    public function test_the_content_of_a_legacy_page_opens_with_the_mark_the_first_paint_waits_for(): void
    {
        $html = $this->render('legacyHeader', ['modulo' => 'teso']);

        $this->assertInOrder($html, ['window.storageUrl', 'avisos_agenda.js?v=', '<div id="app-top-bar" hidden></div>']);
        $this->assertStringContainsString('data-url="http://demo.test/financiero/mipg/procesos/agenda/avisos"', $html);
        $this->assertStringContainsString('data-user="'.substr(hash('sha256', '900'), 0, 12).'"', $html);
        $this->assertStringNotContainsString('<header', $html);
    }

    #[RunInSeparateProcess]
    public function test_a_vue_page_has_the_frame_first_in_the_row_and_out_of_what_vue_draws(): void
    {
        $html = $this->renderHeaderAdmin(['menu_option' => 'teso-egreso-ccpet'], 'tesoreria/otra/ver/12');

        $this->assertSame(1, preg_match('~<div class="d-flex" style="height:100vh">\s*<script>try~', $html));
        $this->assertInOrder($html, ['<link rel="expect" href="#app-top-bar" blocking="render">', '<ui-frame class="menu-sidebar">', 'id="myapp"', '<div id="app-top-bar" hidden></div>', '[navButtons]']);
        $this->assertSame(1, substr_count($html, 'id="app-top-bar"'));
        $this->assertSame(1, substr_count($html, 'avisos_agenda.js'));
        $this->assertSame(['Procesos', 'Orden de pago'], $this->frame($html)['trail']);
    }

    #[RunInSeparateProcess]
    public function test_a_page_without_menu_has_only_the_bar_and_its_own_title(): void
    {
        $html = $this->renderHeaderAdmin(['menu' => false, 'titulo' => 'Ayuda'], 'principal/ayuda');

        $this->assertStringContainsString('<ui-frame><a ', $html);
        $this->assertStringNotContainsString('menu-sidebar', $html);
        $this->assertNull($this->frame($html)['menu']);
        $this->assertSame('Ayuda', $this->frame($html)['module']['name']);
        $this->assertStringContainsString('<div id="app-top-bar" hidden></div>', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_login_has_neither(): void
    {
        $_SESSION = [];

        $html = $this->renderHeaderAdmin(['menu' => false, 'nav' => false, 'header' => false], '');

        $this->assertStringNotContainsString('ui-frame', $html);
        $this->assertStringNotContainsString('app-top-bar', $html);
        $this->assertStringNotContainsString('stylebook.frame.js', $html);
        $this->assertStringContainsString('id="myapp"', $html);
    }

    /**
     * A page outside the menu, which opens in windows of its own, such as the
     * Conciliación bancaria from the Informe conciliación or the ledgers from the
     * trial balance, declares the option it hangs from.
     *
     * @param  list<string>  $screens
     */
    #[DataProvider('declaredOptions')]
    public function test_these_pages_declare_the_option_they_hang_from(string $option, string $folder, array $screens): void
    {
        foreach ($screens as $screen) {
            $controller = (string) file_get_contents(self::ROOT."/app/Http/Controllers/Contabilidad/{$folder}/{$screen}Controller.php");
            $this->assertStringContainsString("private const string OPTION = '{$option}';", $controller, $screen);
            $this->assertMatchesRegularExpression("~'menu_option'(\] =| =>) self::OPTION~", $controller, $screen);
        }
    }

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function declaredOptions(): array
    {
        return [
            'conciliación bancaria' => ['contabilidad/reportes/informe-conciliacion', 'Procesos', ['ConciliacionBancaria']],
            'auxiliares' => ['contabilidad/reportes/auxiliares/menu', 'Reportes', ['AuxiliarCuenta', 'AuxiliarCuentas', 'AuxiliarCuentaTercero', 'AuxiliarTercero', 'AuxiliarTerceroCuenta', 'BalancePruebaTerceros', 'MovimientosPeriodo']],
            'libros oficiales' => ['contabilidad/reportes/libros-oficiales/menu', 'Reportes', ['LibroDiario', 'LibroMayor']],
        ];
    }

    private function open(string $page): void
    {
        $_SERVER['SCRIPT_NAME'] = '/financiero/'.(str_ends_with($page, '.php') ? $page : 'index.php');
        $_SERVER['REQUEST_URI'] = '/financiero/'.$page;
    }

    /**
     * @return array<string, mixed>
     */
    private function module(int $id, string $name, string $code): array
    {
        return ['id' => $id, 'nombre' => $name, 'ruta_temp' => $code.'-principal', 'niveles' => ['data' => [[
            'r' => 1, 'nombre' => 'Procesos',
            'opciones' => ['data' => [['r' => 1, 'ruta' => $code.'-egreso-ccpet', 'nombre' => 'Orden de pago', 'comando' => '']]],
            'secciones' => ['data' => []],
        ]]]];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderHeaderAdmin(array $data, string $page): string
    {
        require_once self::ROOT.'/tests/fixtures/header_admin_functions.php';
        $this->open($page);
        $_SESSION !== [] && $_SESSION['permisos'] = ['modulo' => 7];
        chdir(self::ROOT);

        return $this->render('headerAdmin', ['tipo_pagina' => 1, 'titulo_pagina' => 'Prueba', ...$data]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $template, array $data = []): string
    {
        ob_start();
        try {
            require self::ROOT.'/Vistas/Templates/'.$template.'.php';
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }

    /**
     * @return array<string, mixed>
     */
    private function frame(string $html): array
    {
        preg_match('~<script type="application/json">(.*?)</script>~s', $html, $json);

        return json_decode($json[1] ?? '', true, 32, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<string>  $pieces
     */
    private function assertInOrder(string $html, array $pieces): void
    {
        $from = 0;
        foreach ($pieces as $piece) {
            $at = strpos($html, $piece, $from);
            $this->assertNotFalse($at, $piece.' is missing or out of order');
            $from = $at;
        }
    }
}
