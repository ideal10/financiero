<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Navigation\OptionBadges;
use App\Stylebook\Frame;
use App\Stylebook\ModuleMenu;
use PHPUnit\Framework\TestCase;

final class FrameTest extends TestCase
{
    private const array ENTITY = ['name' => 'MUNICIPIO DE EJEMPLO', 'nit' => '900000000-0', 'acronym' => 'MUNEJ', 'logo' => 'https://app.test/escudo.jpg'];

    private const array USER = ['name' => 'PERSONA DE EJEMPLO', 'role' => 'ADMINISTRADOR', 'photo' => '', 'since' => '10:30'];

    public function test_it_has_what_the_library_draws(): void
    {
        $this->assertSame([
            'logo' => 'https://app.test/assets/img/logo_ideal.jpeg',
            'home' => 'https://app.test/principal/inicio',
            'module' => ['id' => 3, 'name' => 'Presupuesto'],
            'menu' => [
                ['label' => 'Inicio', 'href' => 'https://app.test/principal/inicio'],
                ['label' => 'Ayuda', 'href' => 'https://app.test/principal/ayuda', 'target' => '_blank'],
            ],
            'trail' => [],
            'entity' => ['name' => 'Municipio de Ejemplo', 'detail' => 'NIT 900000000-0', 'logo' => 'https://app.test/escudo.jpg', 'title' => 'Municipio de Ejemplo · NIT 900000000-0'],
            'user' => ['name' => 'Persona De Ejemplo', 'detail' => 'Administrador', 'photo' => '', 'note' => 'Sesión iniciada: 10:30'],
            'login' => null,
            'links' => [
                'profile' => 'https://app.test/administracion/sistema/usuarios/perfil',
                'logout' => 'https://app.test/auth/logout',
                'help' => 'https://app.test/principal/ayuda',
                'helpData' => 'https://app.test/principal/ayuda-rapida?modulo=3',
            ],
            'version' => 'v1',
            'notice' => null,
        ], $this->frame()->toArray());
    }

    public function test_what_is_not_known_is_left_empty(): void
    {
        $frame = $this->frame(module: ['id' => null, 'name' => ''], entity: ['name' => '', 'nit' => '', 'acronym' => '', 'logo' => ''], user: [...self::USER, 'since' => null], version: null)->toArray();

        $this->assertSame(['name' => '', 'detail' => '', 'logo' => '', 'title' => ''], $frame['entity']);
        $this->assertSame('', $frame['user']['note']);
        $this->assertSame('', $frame['version']);
        $this->assertSame('https://app.test/principal/ayuda-rapida', $frame['links']['helpData']);
    }

    public function test_a_page_with_only_the_bar_has_no_menu_and_no_trail(): void
    {
        $frame = $this->frame(hasMenu: false)->toArray();

        $this->assertNull($frame['menu']);
        $this->assertSame([], $frame['trail']);
    }

    public function test_a_closed_session_has_no_user_and_says_where_to_log_in(): void
    {
        $frame = $this->frame(user: null)->toArray();

        $this->assertNull($frame['user']);
        $this->assertSame(['href' => 'https://app.test/auth/login'], $frame['login']);
    }

    public function test_a_long_name_gives_way_to_the_acronym_and_stays_in_the_title(): void
    {
        $entity = $this->frame(entity: [...self::ENTITY, 'name' => 'INSTITUTO MUNICIPAL DE DEPORTE, RECREACIÓN, CULTURA Y TURISMO DE EJEMPLO'])->toArray()['entity'];

        $this->assertSame('MUNEJ', $entity['name']);
        $this->assertSame('Instituto Municipal de Deporte, Recreación, Cultura y Turismo de Ejemplo · NIT 900000000-0', $entity['title']);
    }

    public function test_the_json_goes_in_a_script_of_any_charset(): void
    {
        $json = $this->frame(module: ['id' => 3, 'name' => "</script>Nómina & \xE9"])->toJson();

        $this->assertSame(1, preg_match('~^[\x20-\x7E]+$~', $json));
        $this->assertStringNotContainsString('<', $json);
        $this->assertSame("</script>Nómina & \u{FFFD}", json_decode($json, true)['module']['name']);
    }

    /**
     * @param  array{id: int|null, name: string}  $module
     * @param  array{name: string, nit: string, acronym: string, logo: string}  $entity
     * @param  array{name: string, role: string, photo: string, since: string|null}|null  $user
     */
    private function frame(array $module = ['id' => 3, 'name' => 'Presupuesto'], array $entity = self::ENTITY, ?array $user = self::USER, bool $hasMenu = true, ?string $version = 'v1'): Frame
    {
        return new Frame(
            url: 'https://app.test',
            module: $module,
            menu: $hasMenu ? new ModuleMenu([], 'https://app.test', OptionBadges::count([], []), '') : null,
            entity: $entity,
            user: $user,
            version: $version,
        );
    }
}
