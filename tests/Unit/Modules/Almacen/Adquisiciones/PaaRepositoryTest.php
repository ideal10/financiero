<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaRepository;
use Modules\Almacen\Adquisiciones\PaaSearch;
use PHPUnit\Framework\TestCase;

final class PaaRepositoryTest extends TestCase
{
    use TablasPaa;

    public function test_it_searches_a_year_by_status_with_totals_of_every_page(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO contraplancompras (codplan, vigencia, descripcion, valortotalest, valorestvigactual, estado, contacto_respon) VALUES ('11', '2026', '100% ASEO', 7, 5, 'S', 'ANA-JEFE'), ('12', '2026', 'ANULADA', 9, 9, 'N', '')");
        $con->query("INSERT INTO inve_certificado_paa (codigo, codigo_paa, vigencia, estado) VALUES (1, 10, '2026', 'S')");
        $repository = new PaaRepository($this->throwawayConnection());
        $numbers = static fn (PaaSearch $search): array => array_column($repository->search($search)['rows'], 'number');

        $page = $repository->search(new PaaSearch('2026', perPage: 2));
        $this->assertSame([['9', '10'], [false, true], 3, 10.0, 5.0], [array_column($page['rows'], 'number'), array_column($page['rows'], 'in_use'), $page['total'], $page['estimated'], $page['current_year']]);
        $this->assertSame(['11'], $numbers(new PaaSearch('2026', page: 2, perPage: 2)));
        $this->assertSame(['12'], $numbers(new PaaSearch('2026', 'N')));
        $this->assertEquals(['S' => ['count' => 3], 'N' => ['count' => 1]], $repository->statusTotals(new PaaSearch('2026')));
        $this->assertSame(['S' => ['count' => 1]], $repository->statusTotals(new PaaSearch('2026', 'N', 'DOS')));
        $this->assertSame(['11'], $numbers(new PaaSearch('2026', text: '%')));
        $this->assertSame(['10'], $numbers(new PaaSearch('2026', text: 'DOS')));
        $this->assertSame(['9', '10'], $numbers(new PaaSearch('2026', method: '12', source: '1')));
        $this->assertSame(['11'], $numbers(new PaaSearch('2026', responsible: 'jefe')));
        $this->assertSame(['9', '10', '11'], array_column($repository->listing((new PaaSearch('2026', perPage: 1))->all())->rows, 'code'));
    }

    public function test_it_finds_an_entry_and_moves_within_its_year(): void
    {
        $this->database();
        $repository = new PaaRepository($this->throwawayConnection());

        $entry = $repository->find(2);
        $this->assertNotNull($entry);
        $this->assertSame(['10', '2026', 'Contratación directa', 'Recursos propios'], [$entry->number, $entry->fiscalYear, $entry->methodName, $entry->sourceName]);
        $this->assertSame(['previous' => 9, 'next' => null], $repository->neighbors($entry));
        $this->assertSame([2, null], [$repository->idOf('2026', '10'), $repository->idOf('2025', '10')]);
        $this->assertSame(['2026', '2025'], $repository->fiscalYears());
        $this->assertNull($repository->find(99));
    }

    public function test_the_signatories_are_the_certificates_on_that_date(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO adm_firma VALUES (6, 'Almacén', 1), (7, 'Otra', 1)");
        $con->query("INSERT INTO usuarios VALUES (1, 'Ana Ruiz'), (2, 'Luis Paz')");
        $con->query("INSERT INTO adm_firma_det VALUES (6, 1, 'Almacenista', '2026-01-01', '2026-12-31', 0), (6, 2, 'Anterior', '2025-01-01', '2025-12-31', 0), (7, 2, 'Otro', '2026-01-01', '2026-12-31', 0)");
        $signatories = (new PaaRepository($this->throwawayConnection()))->signatories('2026-12-31');

        $this->assertCount(1, $signatories);
        $this->assertSame(['ANA RUIZ', 'ALMACENISTA'], [$signatories[0]->name, $signatories[0]->position]);
    }

    public function test_the_class_comes_with_its_products_but_not_the_family(): void
    {
        $connection = $this->database();
        $connection->query("INSERT INTO productospaa VALUES ('80110000', 'Familia', '3', '', 'S'), ('80111700', 'Reclutamiento', '4', '80110000', 'S')");
        $catalog = new PaaCatalog($connection);

        $this->assertSame(['80111700', '80111701'], array_column($catalog->searchProducts('8011170', 50), 'code'));
        $this->assertSame(['80111700', '80111701'], array_column($catalog->searchProducts('8011', 50), 'code'));
        $this->assertSame(['80111700'], array_column($catalog->searchProducts('recluta', 50), 'code'));
    }

    public function test_products_are_searched_by_code_or_name(): void
    {
        $catalog = new PaaCatalog($this->database());

        $this->assertSame([['code' => '80111701', 'name' => 'Personal']], $catalog->searchProducts('person', 50));
        $this->assertSame(['80111701'], array_column($catalog->searchProducts('8011170', 50), 'code'));
        $this->assertSame(['72154000'], array_column($catalog->searchProducts('72154000', 50), 'code'));
        $this->assertSame([['code' => '99', 'name' => ''], ['code' => '72154000', 'name' => 'Clase']], $catalog->products(['99', '72154000']));
    }
}
