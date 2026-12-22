<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\SidebarLevel;
use PHPUnit\Framework\TestCase;

final class SidebarLevelTest extends TestCase
{
    /**
     * @param  list<array<string, mixed>>  $options
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    private static function level(string $name, array $options, array $sections = []): array
    {
        return ['r' => true, 'nombre' => $name, 'opciones' => ['data' => $options], 'secciones' => ['data' => $sections]];
    }

    public function test_a_menu_whose_only_option_has_its_name_links_to_it(): void
    {
        $option = ['r' => true, 'nombre' => 'Predial', 'ruta' => 'ams-treasury'];

        $this->assertSame($option, SidebarLevel::directOption(self::level('Predial', [
            $option,
            ['r' => false, 'nombre' => 'Facturas Liquidación Predial', 'ruta' => 'teso-ams-facturapredials'],
        ])));
    }

    public function test_the_names_match_ignoring_case_accents_and_spaces(): void
    {
        $this->assertNotNull(SidebarLevel::directOption(self::level('Gestión ', [['r' => true, 'nombre' => 'gestion', 'ruta' => 'x']])));
    }

    public function test_a_menu_with_one_option_of_another_name_stays_a_dropdown(): void
    {
        $this->assertNull(SidebarLevel::directOption(self::level('Procesos', [
            ['r' => true, 'nombre' => 'Gestion de los activos', 'ruta' => 'acti-gestiondelosactivos'],
        ])));
    }

    public function test_a_menu_with_several_options_or_a_readable_section_stays_a_dropdown(): void
    {
        $predial = ['r' => true, 'nombre' => 'Predial', 'ruta' => 'ams-treasury'];

        $this->assertNull(SidebarLevel::directOption(self::level('Predial', [$predial, ['r' => true, 'nombre' => 'Otra', 'ruta' => 'y']])));
        $this->assertNull(SidebarLevel::directOption(self::level('Predial', [$predial], [['r' => true, 'nombre' => 'Seccion', 'opciones' => ['data' => []]]])));
        $this->assertSame($predial, SidebarLevel::directOption(self::level('Predial', [$predial], [['r' => false, 'nombre' => 'Seccion', 'opciones' => ['data' => []]]])));
    }

    public function test_options_and_sections_are_listed_together_in_alphabetical_order(): void
    {
        $entries = SidebarLevel::entries(self::level('MIPG', [
            ['r' => true, 'nombre' => 'Áreas'],
            ['r' => true, 'nombre' => 'Entidad'],
            ['r' => false, 'nombre' => 'Eventos Agenda'],
            ['r' => true, 'nombre' => 'Procesos'],
        ], [
            ['r' => true, 'nombre' => 'gestión Documental', 'opciones' => ['data' => []]],
            ['r' => false, 'nombre' => 'Cerrada', 'opciones' => ['data' => []]],
        ]));

        $this->assertSame(
            [['Áreas', false], ['Entidad', false], ['gestión Documental', true], ['Procesos', false]],
            array_map(static fn (array $entry): array => [$entry['item']['nombre'], $entry['isSection']], $entries),
        );
    }

    public function test_a_menu_without_readable_options_stays_a_dropdown(): void
    {
        $this->assertNull(SidebarLevel::directOption(self::level('Predial', [['r' => false, 'nombre' => 'Predial', 'ruta' => 'ams-treasury']])));
        $this->assertNull(SidebarLevel::directOption(['nombre' => '']));
    }
}
