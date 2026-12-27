<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\PermissionMenu;
use PHPUnit\Framework\TestCase;

final class PermissionMenuTest extends TestCase
{
    private const string APP = 'http://demo.test/financiero';

    public function test_it_nests_levels_sections_and_options_under_their_module(): void
    {
        $menu = PermissionMenu::forMvcScreens()->build($this->rows(), '7', false, self::APP);

        $module = $menu['navigation'][0];
        $this->assertSame(['id', 'nombre', 'img', 'descripcion', 'ruta_temp', 'etiqueta', 'ruta', 'full_ruta', 'r', 'w', 'u', 'd', 'niveles', 'url', 'url_temp'], array_keys($module));
        $this->assertSame('GestiónPública', $module['etiqueta']);
        $this->assertSame('gestion-publica', $module['ruta']);
        $this->assertSame(self::APP.'/principal/modulo/gestion-publica', $module['full_ruta']);
        $this->assertSame('teso-principal', $module['ruta_temp']);
        $this->assertSame(self::APP.'/modulo/gestion-publica', $module['url']);
        $this->assertSame(self::APP.'/teso-principal', $module['url_temp']);

        $level = $module['niveles']['data'][0];
        $this->assertSame(['id', 'id_modulo', 'nombre', 'orden', 'etiqueta', 'r', 'w', 'u', 'd', 'secciones', 'opciones'], array_keys($level));
        $this->assertSame(['10'], array_column($level['secciones']['data'], 'id'));
        $this->assertSame(['id', 'nombre', 'orden', 'etiqueta', 'r', 'w', 'u', 'd', 'opciones'], array_keys($level['secciones']['data'][0]));
        $this->assertSame(['101', '102'], array_column($level['secciones']['data'][0]['opciones']['data'], 'id'));
        $this->assertSame(['103'], array_column($level['opciones']['data'], 'id'));
    }

    public function test_an_option_gets_its_links_module_and_permissions(): void
    {
        $menu = PermissionMenu::forMvcScreens()->build($this->rows(), '7', false, self::APP);

        $option = $menu['optionPermissions']['teso-egreso'];
        $this->assertSame('teso-egreso', $option['ruta']);
        $this->assertSame('Ordendepago', $option['etiqueta']);
        $this->assertSame('1', $option['modulo']);
        $this->assertSame(self::APP.'/teso-egreso.php', $option['url']);
        $this->assertSame(self::APP.'/principal/modulo/gestion-publica', $option['ruta_modulo']);
        $this->assertSame([true, false, true, false], [$option['r'], $option['w'], $option['u'], $option['d']]);
        $this->assertSame($option, $menu['urlPermissions'][self::APP.'/teso-egreso.php']);
        $this->assertSame(['101', '102', '103'], array_column($menu['options'], 'id'));
        $this->assertSame(
            [self::APP.'/teso-egreso.php', self::APP.'/teso-ingreso.php', self::APP.'/teso-reporte.php', self::APP.'/modulo/gestion-publica', self::APP.'/teso-principal', self::APP.'/principal/modulo/gestion-publica'],
            array_keys($menu['urlPermissions'])
        );
    }

    public function test_the_users_own_permission_wins_over_the_roles(): void
    {
        $rows = $this->rows();

        $own = PermissionMenu::forMvcScreens()->build($rows, '7', false, self::APP);
        $other = PermissionMenu::forMvcScreens()->build($rows, '8', false, self::APP);

        $this->assertTrue($own['optionPermissions']['teso-egreso']['r']);
        $this->assertFalse($own['optionPermissions']['teso-egreso']['w']);
        $this->assertTrue($other['optionPermissions']['teso-egreso']['w']);
        $this->assertFalse($other['optionPermissions']['teso-ingreso']['r']);
    }

    public function test_the_super_user_may_do_everything(): void
    {
        $menu = PermissionMenu::forMvcScreens()->build($this->rows(), '1', true, self::APP);

        foreach ($menu['options'] as $option) {
            $this->assertSame([true, true, true, true], [$option['r'], $option['w'], $option['u'], $option['d']]);
        }
        $this->assertTrue($menu['navigation'][0]['d']);
    }

    public function test_mvc_sections_take_the_permissions_of_their_options(): void
    {
        $level = PermissionMenu::forMvcScreens()->build($this->rows(), '7', false, self::APP)['navigation'][0]['niveles']['data'][0];

        $section = $level['secciones']['data'][0];
        $this->assertSame([true, false, true, false], [$section['r'], $section['w'], $section['u'], $section['d']]);
        $this->assertSame([true, false, true, false], [$level['secciones']['r'], $level['secciones']['w'], $level['secciones']['u'], $level['secciones']['d']]);
        $this->assertSame([true, false, true, false], [$level['r'], $level['w'], $level['u'], $level['d']]);
    }

    public function test_legacy_sections_keep_their_own_permissions(): void
    {
        $level = PermissionMenu::forLegacyPages()->build($this->rows(), '7', false, self::APP)['navigation'][0]['niveles']['data'][0];

        $section = $level['secciones']['data'][0];
        $this->assertSame([false, false, false, true], [$section['r'], $section['w'], $section['u'], $section['d']]);
        $this->assertSame([false, false, false, false], [$level['secciones']['r'], $level['secciones']['w'], $level['secciones']['u'], $level['secciones']['d']]);
        $this->assertSame([false, false, false, true], [$level['r'], $level['w'], $level['u'], $level['d']]);
    }

    public function test_a_legacy_section_nobody_has_set_takes_the_permissions_of_its_options(): void
    {
        $rows = $this->rows();
        $rows['sectionPermissions'] = [];

        $section = PermissionMenu::forLegacyPages()->build($rows, '9', false, 'http://localhost')['navigation'][0]['niveles']['data'][0]['secciones']['data'][0];

        $this->assertTrue($section['r']);
    }

    public function test_a_level_shows_for_a_direct_option_when_its_sections_are_closed(): void
    {
        $rows = $this->rows();
        $rows['optionPermissions'] = [['id_opcion' => '103', 'usuario_id' => null, 'r' => '1', 'w' => '0', 'u' => '0', 'd' => '0']];

        foreach ([PermissionMenu::forMvcScreens(), PermissionMenu::forLegacyPages()] as $menu) {
            $level = $menu->build($rows, '9', false, 'http://localhost')['navigation'][0]['niveles']['data'][0];
            $this->assertSame([true, false], [$level['r'], $level['secciones']['data'][0]['r']]);
        }
    }

    public function test_a_level_without_sections_takes_its_options_permissions(): void
    {
        $rows = $this->rows();
        $rows['sections'] = [];

        $level = PermissionMenu::forMvcScreens()->build($rows, '7', false, self::APP)['navigation'][0]['niveles']['data'][0];

        $this->assertSame([], $level['secciones']['data']);
        $this->assertSame([false, false, false, false], [$level['r'], $level['w'], $level['u'], $level['d']]);
        $this->assertSame(['103'], array_column($level['opciones']['data'], 'id'));
    }

    public function test_a_module_without_a_role_row_gets_its_flags_after_the_levels(): void
    {
        $rows = $this->rows();
        $rows['modulesWithRole'] = [];

        $module = PermissionMenu::forMvcScreens()->build($rows, '7', false, self::APP)['navigation'][0];

        $this->assertSame(['id', 'nombre', 'img', 'descripcion', 'ruta_temp', 'etiqueta', 'ruta', 'full_ruta', 'niveles', 'r', 'w', 'u', 'd', 'url', 'url_temp'], array_keys($module));
        $this->assertTrue($module['r']);
        $this->assertFalse($module['w']);
    }

    public function test_an_empty_menu_builds_empty_arrays(): void
    {
        $empty = ['modules' => [], 'modulesWithRole' => [], 'levels' => [], 'levelPermissions' => [], 'sections' => [], 'sectionPermissions' => [], 'options' => [], 'optionPermissions' => []];

        $this->assertSame(
            ['navigation' => [], 'options' => [], 'optionPermissions' => [], 'urlPermissions' => []],
            PermissionMenu::forLegacyPages()->build($empty, '7', false, self::APP)
        );
    }

    public function test_accents_and_separators_are_dropped_like_the_legacy_helpers(): void
    {
        $this->assertSame('Gestion Publica Nomina', PermissionMenu::withoutAccents('Gestión Pública, Nómina;'));
        $this->assertSame('AEIOUNCaeiounc', PermissionMenu::withoutAccents('ÁÉÍÓÚÑÇáéíóúñç'));
    }

    /**
     * One module (1) with one level (5): a section (10) holding two options
     * and one option straight under the level. Role rows for user 7 and for
     * the role.
     *
     * @return array{
     *     modules: list<array<string, ?string>>,
     *     modulesWithRole: list<string>,
     *     levels: list<array<string, ?string>>,
     *     levelPermissions: list<array<string, ?string>>,
     *     sections: list<array<string, ?string>>,
     *     sectionPermissions: list<array<string, ?string>>,
     *     options: list<array<string, ?string>>,
     *     optionPermissions: list<array<string, ?string>>
     * }
     */
    private function rows(): array
    {
        $option = static fn (string $id, string $name, string $path, string $section, string $level): array => [
            'id_opcion' => $id, 'nom_opcion' => $name, 'ruta_opcion' => $path, 'niv_opcion' => $level,
            'modulo' => '1', 'orden_sub_menu' => $section, 'estado' => '1', 'tipo' => '1',
            'nombre' => $name, 'ruta' => $path, 'id' => $id,
        ];
        $permission = static fn (string $key, string $item, ?string $user, string $r, string $w, string $u, string $d): array => [
            $key => $item, 'usuario_id' => $user, 'r' => $r, 'w' => $w, 'u' => $u, 'd' => $d,
        ];

        return [
            'modules' => [['id' => '1', 'nombre' => 'Gestión Pública', 'img' => 'modulo_teso.webp', 'descripcion' => null, 'ruta_temp' => 'teso-principal.php']],
            'modulesWithRole' => ['1'],
            'levels' => [['id' => '5', 'id_modulo' => '1', 'nombre' => 'Procesos', 'orden' => '1']],
            'levelPermissions' => [$permission('nivel_id', '5', null, '1', '1', '1', '1')],
            'sections' => [['id' => '10', 'nombre' => 'Pagos', 'menu_principal' => '5', 'modulo' => '1', 'orden' => '1']],
            'sectionPermissions' => [$permission('seccion_id', '10', null, '0', '0', '0', '1')],
            'options' => [
                $option('101', 'Orden de pago', 'teso-egreso.php', '10', '5'),
                $option('102', 'Ingreso', 'teso-ingreso.php', '10', '5'),
                $option('103', 'Reporte', 'teso-reporte.php', '0', '5'),
            ],
            'optionPermissions' => [
                $permission('id_opcion', '101', null, '1', '1', '1', '0'),
                $permission('id_opcion', '101', '7', '1', '0', '1', '0'),
                $permission('id_opcion', '101', '7', '0', '0', '0', '0'),
                $permission('id_opcion', '102', '7', '0', '0', '0', '0'),
            ],
        ];
    }
}
