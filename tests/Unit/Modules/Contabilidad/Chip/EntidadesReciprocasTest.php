<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use Modules\Contabilidad\Chip\EntidadesReciprocas\CodigosUnicos;
use Modules\Contabilidad\Chip\InvalidChip;
use PHPUnit\Framework\TestCase;

final class EntidadesReciprocasTest extends TestCase
{
    use TablasCatalogosChip;

    public function test_the_nit_and_check_digit_are_cut_by_position(): void
    {
        $file = CodigosUnicos::read("ID;NIT;NOMBRE\r\n10200000;899999067-2;CONTRALORÍA;00;000;00046\r\n99999995;12\r\n");

        $this->assertSame(['id_entidad' => '10200000', 'nit' => '899999067', 'cv' => '2', 'nombre' => 'ContralorÍa', 'depto' => '00', 'municipio' => '000', 'consecutivo' => '00046'], $file->rows[0]);
        // As the last column, the line ending is what gets cut.
        $this->assertSame(['nit' => '12', 'cv' => ''], array_intersect_key($file->rows[1], ['nit' => 1, 'cv' => 1]));
        $this->assertSame(1, $file->skipped);
    }

    public function test_a_file_without_entities_is_refused(): void
    {
        $this->expectException(InvalidChip::class);

        CodigosUnicos::read("hola;mundo\n");
    }

    public function test_it_replaces_the_list_coercing_as_the_database_did(): void
    {
        $con = $this->chipDatabase();
        $con->query("INSERT INTO codigoscun VALUES (5, 5, 5, 'Vieja', '', '', '')");
        $codes = new CodigosUnicos($this->throwawayConnection());

        $result = $codes->replace(CodigosUnicos::read("3000000000;abc;X;1;2;3\n7;800100203-1;Y\n7;800100203-9;Z\n"), 'cuin.csv', $this->auditContext());

        $this->assertSame(2, $result['inserted']);
        $this->assertCount(1, $result['rejected']);
        $this->assertSame(['7|800100203|1|Y', '2147483647|0|0|X'], $this->dump($con, 'SELECT id_entidad, nit, cv, nombre FROM codigoscun ORDER BY id_entidad'));
        $this->assertSame(['7', '2147483647'], array_column($codes->all(), 'code'));
    }
}
