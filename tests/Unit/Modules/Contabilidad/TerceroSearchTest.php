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
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), estado VARCHAR(1))');
        $con->query("INSERT INTO terceros VALUES ('1001', 'ANA', '', 'ZAPATA', '', '', 'S'), ('1002', 'LUIS', '', 'ARIAS', '', '', 'S'),
            ('2001', '', '', '', '', 'EMPRESA SAS', 'S'), ('1003', 'ANA', '', 'VIEJA', '', '', 'N')");

        $search = new TerceroSearch($this->throwawayConnection());

        $this->assertSame([['document' => '1002', 'name' => 'LUIS ARIAS'], ['document' => '1001', 'name' => 'ANA ZAPATA']], $search->search('100'));
        $this->assertSame(['2001'], array_column($search->search('empresa'), 'document'));
        $this->assertCount(3, $search->search(''));
    }
}
