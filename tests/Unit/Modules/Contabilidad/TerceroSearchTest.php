<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\TerceroSearch;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class TerceroSearchTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_finds_active_third_parties_by_document_or_name_ordered_by_surname(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), estado VARCHAR(1), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial, estado) VALUES ('1001', 'ANA', '', 'ZAPATA', '', '', 'S'), ('1002', 'LUIS', '', 'ARIAS', '', '', 'S'),
            ('2001', '', '', '', '', 'EMPRESA SAS', 'S'), ('1003', 'ANA', '', 'VIEJA', '', '', 'N')");

        $search = new TerceroSearch($this->throwawayConnection());

        $this->assertSame([['document' => '1002', 'name' => 'LUIS ARIAS'], ['document' => '1001', 'name' => 'ANA ZAPATA']], $search->search('100'));
        $this->assertSame(['2001'], array_column($search->search('empresa'), 'document'));
        $this->assertCount(3, $search->search(''));
        $this->assertSame(['1003', '1001'], array_column($search->search('ana', onlyActive: false), 'document'), 'También los inactivos, si se piden.');
    }

    public function test_find_matches_every_word_and_filters_by_person(): void
    {
        $search = $this->pickerDatabase();

        $this->assertSame([
            'data' => [['document' => '1001', 'name' => 'ANA ZAPATA', 'document_type' => 'Cedula Ciudadania', 'person' => 'Natural', 'contact' => 'CALLE 1 · 300']],
            'total' => 1,
        ], $search->find('zapata ana'));
        $this->assertSame(['2001'], array_column($search->find('', '1')['data'], 'document'));
        $this->assertSame(['1002', '1001', '100'], array_column($search->find('', '2')['data'], 'document'));
        $this->assertSame(0, $search->find('%')['total']);
    }

    public function test_find_puts_the_exact_document_first(): void
    {
        $this->assertSame(['100', '1002', '1001'], array_column($this->pickerDatabase()->find('100')['data'], 'document'));
    }

    public function test_find_counts_the_ones_past_the_limit(): void
    {
        $search = $this->pickerDatabase();
        for ($i = 0; $i < TerceroSearch::LIMIT; $i++) {
            $this->throwawayConnection()->table('terceros')->insert(['cedulanit' => "9{$i}", 'razonsocial' => 'MASIVA', 'estado' => 'S', 'persona' => 1, 'tipodoc' => 99]);
        }

        $found = $search->find('');

        $this->assertSame([TerceroSearch::LIMIT, TerceroSearch::LIMIT + 4], [count($found['data']), $found['total']]);
    }

    private function pickerDatabase(): TerceroSearch
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE docindentidad (id_tipodocid INT, nombre VARCHAR(50))');
        $con->query("INSERT INTO docindentidad VALUES (13, 'Cedula Ciudadania'), (31, 'Nit')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), estado VARCHAR(1), persona INT, tipodoc INT, direccion VARCHAR(100), telefono VARCHAR(50), celular VARCHAR(50))');
        $con->query("INSERT INTO terceros VALUES ('1001', 'ANA', '', 'ZAPATA', '', '', 'S', 2, 13, 'CALLE 1', '601', '300'), ('1002', 'LUIS', '', 'ARIAS', '', '', 'S', 2, 13, '', '', ''),
            ('2001', '', '', '', '', 'EMPRESA SAS', 'S', 1, 31, '', '', ''), ('100', 'ZOE', '', 'ZULETA', '', '', 'S', 2, 13, '', '', ''), ('1003', 'ANA', '', 'VIEJA', '', '', 'N', 2, 13, '', '', '')");

        return new TerceroSearch($this->throwawayConnection());
    }
}
