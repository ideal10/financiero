<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\OptionBadges;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OptionBadgesTest extends TestCase
{
    public function test_the_number_goes_on_the_option_and_on_the_menu_that_folds_it(): void
    {
        $badges = OptionBadges::count(self::module(), ['tareas/buscar' => fn (): int => 3]);

        $this->assertSame('<span class="menu-contador" title="3 pendientes">3</span>', $badges->option(['ruta' => 'tareas/buscar']));
        $this->assertSame($badges->option(['ruta' => 'tareas/buscar']), $badges->level(self::module()['niveles']['data'][0]));
        $this->assertSame('', $badges->option(['ruta' => 'otra']));
        $this->assertSame('', $badges->level(self::module()['niveles']['data'][1]));
    }

    public function test_an_option_inside_a_section_counts_too(): void
    {
        $badges = OptionBadges::count(self::module(), ['seccion/buscar' => fn (): int => 1]);

        $this->assertStringContainsString('title="1 pendiente">1<', $badges->level(self::module()['niveles']['data'][1]));
    }

    public function test_nothing_is_counted_without_the_option_or_its_permission(): void
    {
        $counter = function (): int {
            $this->fail('It was counted.');
        };

        $this->assertSame('', OptionBadges::count([], ['tareas/buscar' => $counter])->option(['ruta' => 'tareas/buscar']));
        $this->assertSame('', OptionBadges::count(self::module(readable: false), ['tareas/buscar' => $counter])->option(['ruta' => 'tareas/buscar']));
        $this->assertSame('', OptionBadges::forModule(self::module(), '100')->option(['ruta' => 'tareas/buscar']));
    }

    public function test_zero_shows_nothing_and_a_large_number_is_shortened(): void
    {
        $badge = fn (int $count): string => OptionBadges::count(self::module(), ['tareas/buscar' => fn (): int => $count])->option(['ruta' => 'tareas/buscar']);

        $this->assertSame('', $badge(0));
        $this->assertStringContainsString('title="120 pendientes">99+<', $badge(120));
    }

    public function test_the_number_alone_is_for_a_screen_that_draws_its_own_badge(): void
    {
        $badges = OptionBadges::count(self::module(), ['tareas/buscar' => fn (): int => 120]);
        [$tasks, $sections] = self::module()['niveles']['data'];

        $this->assertSame(['99+', ''], [$badges->optionLabel(['ruta' => 'tareas/buscar']), $badges->optionLabel(['ruta' => 'otra'])]);
        $this->assertSame(['99+', ''], [$badges->levelLabel($tasks), $badges->levelLabel($sections)]);
    }

    public function test_a_count_that_fails_leaves_the_menu_without_a_number(): void
    {
        $log = ini_set('error_log', '/dev/null');
        try {
            $badges = OptionBadges::count(self::module(), ['tareas/buscar' => fn (): int => throw new RuntimeException('no table')]);
        } finally {
            ini_set('error_log', (string) $log);
        }

        $this->assertSame('', $badges->option(['ruta' => 'tareas/buscar']));
    }

    /**
     * @return array<string, mixed>
     */
    private static function module(bool $readable = true): array
    {
        return ['niveles' => ['data' => [
            ['r' => true, 'opciones' => ['data' => [['r' => $readable, 'ruta' => 'tareas/buscar'], ['r' => true, 'ruta' => 'otra']]], 'secciones' => ['data' => []]],
            ['r' => true, 'opciones' => ['data' => []], 'secciones' => ['data' => [['r' => true, 'opciones' => ['data' => [['r' => true, 'ruta' => 'seccion/buscar']]]]]]],
        ]]];
    }
}
