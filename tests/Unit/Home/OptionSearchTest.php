<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\OptionSearch;
use PHPUnit\Framework\TestCase;

final class OptionSearchTest extends TestCase
{
    public function test_it_keeps_the_options_the_user_may_open_in_menu_order_with_their_module(): void
    {
        $navigation = [['id' => '1', 'nombre' => 'Tesorería'], ['id' => '2', 'nombre' => 'Contabilidad']];
        $options = [
            ['id_opcion' => '30', 'nom_opcion' => ' Recibo de caja ', 'url' => 'http://app/teso-recibocaja.php', 'modulo' => '1', 'r' => true],
            ['id_opcion' => '31', 'nom_opcion' => 'Egresos', 'url' => 'http://app/teso-egreso.php', 'modulo' => '1', 'r' => false],
            ['id_opcion' => '10', 'nom_opcion' => 'Comprobantes', 'url' => 'http://app/cont-comprobantes.php', 'modulo' => '2', 'r' => true],
            ['id_opcion' => '30', 'nom_opcion' => 'Recibo de caja', 'url' => 'http://app/teso-recibocaja.php', 'modulo' => '1', 'r' => true],
            ['id_opcion' => '40', 'nom_opcion' => 'Huérfana', 'url' => 'http://app/x.php', 'modulo' => '9', 'r' => true],
        ];

        $this->assertSame([
            ['id' => 30, 'name' => 'Recibo de caja', 'url' => 'http://app/teso-recibocaja.php', 'module' => 'Tesorería'],
            ['id' => 10, 'name' => 'Comprobantes', 'url' => 'http://app/cont-comprobantes.php', 'module' => 'Contabilidad'],
            ['id' => 40, 'name' => 'Huérfana', 'url' => 'http://app/x.php', 'module' => ''],
        ], OptionSearch::visible($options, $navigation));
    }

    public function test_missing_session_arrays_give_no_options(): void
    {
        $this->assertSame([], OptionSearch::visible(null, null));
        $this->assertSame([], OptionSearch::visible([['nom_opcion' => 'Sin id', 'r' => true]], []));
    }
}
