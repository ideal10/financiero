<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ClasificadorCpc;

use Modules\Presupuesto\ClasificadorCpc\CatalogoCpc;
use Modules\Presupuesto\ClasificadorCpc\ClasificadorCpcQuery;
use Modules\Presupuesto\ClasificadorCpc\RenglonCpc;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ClasificadorCpcQueryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_without_a_code_it_lists_the_sections_of_the_latest_version(): void
    {
        $result = $this->catalog()->search('', '', 1, 25);

        $this->assertSame(['0', '2'], array_column($result['rows'], 'code'));
        $this->assertSame(['AGRICULTURA', 'ALIMENTOS'], array_column($result['rows'], 'name'));
        $this->assertSame([true, false], array_column($result['rows'], 'has_children'));
        $this->assertSame([2, 1], [$result['total'], $result['pages']]);
    }

    public function test_an_open_code_lists_only_what_it_contains_directly_with_all_its_data(): void
    {
        $catalog = $this->catalog();

        $this->assertSame(['01111', '01112'], array_column($catalog->search('0111', '', 1, 25)['rows'], 'code'));
        $this->assertSame([[
            'code' => '0111201', 'parent' => '01112', 'name' => 'Trigo en grano', 'level' => 'Producto', 'unit' => 'kg',
            'ciiu' => '0111', 'harmonized_system' => '1001.19, .99', 'cpc' => '0111201', 'parent_name' => 'Trigo, otros', 'has_children' => false,
        ]], $catalog->search('01112', '', 1, 25)['rows']);
        $this->assertSame([], $catalog->search('0111201', '', 1, 25)['rows']);
    }

    public function test_the_text_searches_code_and_name_in_every_level_below_the_open_code(): void
    {
        $catalog = $this->catalog();
        $codes = fn (string $code, string $text): array => array_column($catalog->search($code, $text, 1, 25)['rows'], 'code');

        $this->assertSame(['0111', '01111', '01112', '0111201'], $codes('', 'trigo'));
        $this->assertSame(['01111', '01112', '0111201'], $codes('0111', 'trigo'));
        $this->assertSame(['0111201'], $codes('', '0111201 Trigo'));
        $this->assertSame([], $codes('2', 'trigo'));
        // El comodín del usuario es texto.
        $this->assertSame([], $codes('', '%'));
    }

    public function test_it_pages_the_results_or_returns_them_all(): void
    {
        $catalog = $this->catalog();
        $second = $catalog->search('', 'trigo', 2, 3);

        $this->assertSame(['0111201'], array_column($second['rows'], 'code'));
        $this->assertSame([4, 2], [$second['total'], $second['pages']]);
        $this->assertCount(4, $catalog->search('', 'trigo', 1, null)['rows']);
    }

    public function test_the_path_goes_from_the_section_to_the_code_and_skips_missing_levels(): void
    {
        $catalog = $this->catalog();
        $path = fn (string $code): array => array_map(fn (RenglonCpc $item): string => $item->level().' '.$item->code, $catalog->path($code));

        $this->assertSame(['Sección 0', 'División 01', 'Grupo 011', 'Clase 0111', 'Subclase 01112'], $path('01112'));
        $this->assertSame([], $path(''));
        // Como en el catálogo real, 26420 no está pero sí su producto.
        $this->assertSame(['Sección 2'], $path('26420'));
        $this->assertSame([['26420', '']], array_map(fn (array $row): array => [$row['parent'], $row['parent_name']], $catalog->search('', 'Hilados', 1, 25)['rows']));
        $this->assertSame(['2642001'], array_column($catalog->search('26420', '', 1, 25)['rows'], 'code'));
    }

    public function test_the_services_have_no_goods_data_and_their_products_hang_from_the_class(): void
    {
        $this->throwawayDatabase();
        $db = $this->throwawayConnection();
        $db->statement('CREATE TABLE ccpetservicios (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30) NOT NULL, padre VARCHAR(10) NOT NULL, titulo VARCHAR(200) NOT NULL,
            ciiu VARCHAR(20) NOT NULL, cpc VARCHAR(15) NOT NULL, version INT NOT NULL, concuipocpc VARCHAR(10) NOT NULL
        ) DEFAULT CHARSET=latin1');
        foreach ([['5', '', 'CONSTRUCCION'], ['5311', '531', 'Edificios'], ['53112', '5311', 'Edificios multiples'], ['5311101', '5311', 'Edificios de una planta']] as [$code, $parent, $name]) {
            $db->table('ccpetservicios')->insert(['grupo' => $code, 'padre' => $parent, 'titulo' => $name, 'ciiu' => '4111', 'cpc' => $code, 'version' => 1, 'concuipocpc' => '']);
        }
        $catalog = new ClasificadorCpcQuery($db, CatalogoCpc::Servicios);

        $this->assertSame(['5'], array_column($catalog->search('', '', 1, 25)['rows'], 'code'));
        $this->assertSame([
            ['code' => '5311101', 'parent' => '5311', 'name' => 'Edificios de una planta', 'level' => 'Producto', 'unit' => '', 'ciiu' => '4111', 'harmonized_system' => '', 'cpc' => '5311101', 'parent_name' => 'Edificios', 'has_children' => false],
            ['code' => '53112', 'parent' => '5311', 'name' => 'Edificios multiples', 'level' => 'Subclase', 'unit' => '', 'ciiu' => '4111', 'harmonized_system' => '', 'cpc' => '53112', 'parent_name' => 'Edificios', 'has_children' => false],
        ], $catalog->search('5311', '', 1, 25)['rows']);
        $this->assertSame(['5311', '5311101', '53112'], array_column($catalog->search('', 'edificios', 1, 25)['rows'], 'code'));
    }

    private function catalog(): ClasificadorCpcQuery
    {
        $this->throwawayDatabase();
        $db = $this->throwawayConnection();
        $db->statement('CREATE TABLE ccpetbienestransportables (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30) NOT NULL, padre VARCHAR(10) NOT NULL, titulo VARCHAR(200) NOT NULL, ud VARCHAR(10) NOT NULL,
            ciiu VARCHAR(20) NOT NULL, sistema_armonizado VARCHAR(50) NOT NULL, cpc VARCHAR(15) NOT NULL, version INT NOT NULL, concuipocpc VARCHAR(10) NOT NULL
        ) DEFAULT CHARSET=latin1');
        foreach ([
            ['0111201', '01112', 'Trigo en grano', 'kg', '0111', '1001.19, .99', '0111201', 2],
            ['2', '', 'ALIMENTOS', '', '', '', '', 2],
            ['0', '', 'AGRICULTURA', '', '', '', '', 2],
            ['0', '', 'VERSION VIEJA', '', '', '', '', 1],
            ['01', '0', 'PRODUCTOS DE LA AGRICULTURA', '', '', '', '', 2],
            ['011', '01', 'Cereales', '', '', '', '', 2],
            ['0111', '011', 'Trigo', '', '', '', '', 2],
            ['01112', '0111', 'Trigo, otros', '', '0111', '1001.19, .99', '01112', 2],
            ['01111', '0111', 'Trigo, semilla', '', '0111', '1001.11, .91', '01111', 2],
            ['2642001', '26420', 'Hilados', 'kg', '', '', '', 2],
        ] as [$code, $parent, $name, $unit, $ciiu, $harmonized, $cpc, $version]) {
            $db->table('ccpetbienestransportables')->insert([
                'grupo' => $code, 'padre' => $parent, 'titulo' => $name, 'ud' => $unit, 'ciiu' => $ciiu,
                'sistema_armonizado' => $harmonized, 'cpc' => $cpc, 'version' => $version, 'concuipocpc' => '',
            ]);
        }

        return new ClasificadorCpcQuery($db, CatalogoCpc::BienesTransportables);
    }
}
