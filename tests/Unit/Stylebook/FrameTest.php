<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Navigation\OptionBadges;
use App\Stylebook\Frame;
use App\Stylebook\ModuleMenu;
use PHPUnit\Framework\TestCase;

final class FrameTest extends TestCase
{
    public function test_it_has_what_the_top_bar_and_the_shortcuts_show(): void
    {
        $frame = $this->frame('10:30')->toArray();

        $this->assertSame('NIT 900000000-0', $frame['entity']['detail']);
        $this->assertSame('Sesión iniciada: 10:30', $frame['user']['note']);
        $this->assertSame([true, false], array_column($frame['options'], 'favorite'));
        $this->assertSame(['id' => 7, 'label' => 'Solicitud', 'module' => 'Presupuesto', 'href' => 'https://app.test/a', 'favorite' => true], $frame['options'][0]);
    }

    public function test_what_is_not_known_is_left_empty(): void
    {
        $frame = $this->frame(null)->toArray();

        $this->assertSame('', $frame['user']['note']);
        $this->assertSame('', $frame['version']);
    }

    private function frame(?string $since): Frame
    {
        return new Frame(
            url: 'https://app.test',
            module: ['id' => 3, 'name' => 'Presupuesto'],
            menu: new ModuleMenu([], 'https://app.test', OptionBadges::count([], []), ''),
            entity: ['name' => 'MUNICIPIO DE EJEMPLO', 'nit' => '900000000-0', 'logo' => ''],
            user: ['name' => 'PERSONA DE EJEMPLO', 'role' => 'ADMINISTRADOR', 'photo' => '', 'since' => $since],
            options: [
                ['id' => 7, 'name' => 'Solicitud', 'url' => 'https://app.test/a', 'module' => 'Presupuesto'],
                ['id' => 8, 'name' => 'CDP', 'url' => 'https://app.test/b', 'module' => 'Presupuesto'],
            ],
            pinnedIds: [7],
            version: null,
        );
    }
}
