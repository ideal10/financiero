<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteScreenRequest;
use PHPUnit\Framework\TestCase;

final class ComprobanteScreenRequestTest extends TestCase
{
    public function test_posted_lines_keep_their_amounts_as_text_with_every_digit(): void
    {
        $items = json_encode([
            ['numero_cuenta' => '110505001', 'cuenta' => '110505001 - CAJA', 'documento' => '1001', 'centro_costo' => '01', 'detalle' => 'CAJA', 'valor_debito' => '123456789012.345678', 'valor_credito' => '0'],
            ['numero_cuenta' => '2405', 'documento' => 1001, 'centro_costo' => '02', 'detalle' => 'PAGO', 'valor_debito' => 0, 'valor_credito' => 1234567890123.45],
            ['numero_cuenta' => '2405'],
        ]);

        $this->assertEquals([
            new ComprobanteLine('110505001', '1001', '01', 'CAJA', '123456789012.345678', '0'),
            new ComprobanteLine('2405', '1001', '02', 'PAGO', '0', '1234567890123.45'),
            new ComprobanteLine('2405', '', '', '', '', ''),
        ], ComprobanteScreenRequest::lines((string) $items));
    }

    public function test_anything_but_a_json_list_gives_no_lines(): void
    {
        $this->assertSame([], ComprobanteScreenRequest::lines('not json'));
        $this->assertSame([], ComprobanteScreenRequest::lines(''));
        $this->assertSame([], ComprobanteScreenRequest::lines('"text"'));
    }

    public function test_the_picker_page_is_read_as_numbers(): void
    {
        $this->assertSame(['per_page' => 25, 'page' => 3], ComprobanteScreenRequest::pickerPage(['limite_pagina' => '25', 'pagina_actual' => '3']));
    }

    public function test_all_shows_every_match_and_a_missing_page_is_the_first(): void
    {
        $this->assertSame(['per_page' => null, 'page' => 1], ComprobanteScreenRequest::pickerPage(['limite_pagina' => '', 'pagina_actual' => '1']));
        $this->assertSame(['per_page' => null, 'page' => 1], ComprobanteScreenRequest::pickerPage(['limite_pagina' => '0']));
    }
}
