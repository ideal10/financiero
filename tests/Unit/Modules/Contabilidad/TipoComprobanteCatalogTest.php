<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Illuminate\Database\Connection;
use Modules\Contabilidad\TipoComprobanteCatalog;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class TipoComprobanteCatalogTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_active_types_by_name_or_by_code(): void
    {
        $catalog = new TipoComprobanteCatalog($this->connection());

        $this->assertSame([
            ['code' => '6', 'name' => 'Egreso'],
            ['code' => '05', 'name' => 'Recibo'],
            ['code' => '7', 'name' => 'Sin categoria'],
        ], $catalog->activeTypes());
        $this->assertSame(['05', '6', '7'], array_column($catalog->activeTypes(byCode: true), 'code'));
    }

    public function test_the_numeric_lookup_reads_the_code_as_a_number_and_any_status(): void
    {
        $catalog = new TipoComprobanteCatalog($this->connection());

        $this->assertSame(['name' => 'Recibo', 'code' => '5', 'category' => '2'], $catalog->byNumericCode('5'));
        $this->assertSame(['name' => 'Traslado', 'code' => '1', 'category' => '1'], $catalog->byNumericCode('1'));
    }

    public function test_the_numeric_lookup_can_take_the_first_type_by_code(): void
    {
        $this->database()->query("INSERT INTO tipo_comprobante VALUES (5, 'Egreso viejo', 'N', '006', 'S', '9', 0)");
        $catalog = new TipoComprobanteCatalog($this->throwawayConnection());

        $this->assertSame('Egreso', $catalog->byNumericCode('6')['name']);
        $this->assertSame(['name' => 'Egreso viejo', 'code' => '6', 'category' => '9'], $catalog->byNumericCode('6', orderedByCode: true));
    }

    public function test_the_text_lookup_takes_only_active_types_with_the_same_text_code(): void
    {
        $catalog = new TipoComprobanteCatalog($this->connection());

        $this->assertSame(['name' => 'Recibo', 'code' => '5', 'category' => '2'], $catalog->activeByCode('05'));
        $this->assertSame(['name' => '', 'code' => '', 'category' => ''], $catalog->activeByCode('5'));
        $this->assertSame(['name' => '', 'code' => '', 'category' => ''], $catalog->activeByCode('1'));
    }

    public function test_a_type_with_no_row_or_a_category_that_is_not_a_number_does_not_open(): void
    {
        $catalog = new TipoComprobanteCatalog($this->connection());

        $this->assertSame(['name' => '', 'code' => '', 'category' => ''], $catalog->byNumericCode('99'));
        $this->assertSame(['name' => 'Sin categoria', 'code' => '', 'category' => ''], $catalog->byNumericCode('7'));
    }

    public function test_the_reflect_pages_include_the_previous_year_third_party_payments(): void
    {
        $this->assertCount(15, TipoComprobanteCatalog::REFLECT_PAGES);
        $this->assertSame('cont-pagotercerosvigant-reflejar.php', TipoComprobanteCatalog::REFLECT_PAGES['15']);
    }

    public function test_the_transfer_liquidation_reflects_in_its_new_screen(): void
    {
        $this->assertSame('contabilidad/herramientas/liquidacion-transferencia/ver', TipoComprobanteCatalog::REFLECT_PAGES['28']);
        $this->assertSame('contabilidad/herramientas/liquidacion-ingresos-internos/ver', TipoComprobanteCatalog::REFLECT_PAGES['26']);
    }

    private function connection(): Connection
    {
        $this->database();

        return $this->throwawayConnection();
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '05', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0), (3, 'Traslado', 'N', '1', 'S', '1', 0), (4, 'Sin categoria', 'S', '7', 'S', '', 0)");

        return $con;
    }
}
