<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use Modules\Tesoreria\Obligacion\InvalidObligacion;
use Modules\Tesoreria\Obligacion\NuevaObligacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevaObligacionTest extends TestCase
{
    use ObligationTables;

    public function test_lee_el_formulario(): void
    {
        $order = NuevaObligacion::fromInput($this->input([
            'concepto' => " PAGO \r\n UNO ",
            'anticipo' => '1',
            'rubros' => '[{"linea":1,"valor":400.5,"debito":"5101","credito":"2401"},{"linea":2,"valor":0}]',
            'retenciones' => '[{"id":"5","base":"","valor":0}]',
            'pagos' => '[{"orden":7,"valor":20},{"orden":8,"valor":0}]',
        ]));

        $this->assertSame(['2026', 'PAGO UNO', 400.5, true, false], [$order->year(), $order->concept, $order->total(), $order->isAdvance, $order->isCommission]);
        $this->assertSame([['line' => 1, 'value' => 400.5, 'debit' => '5101', 'credit' => '2401']], $order->lines);
        $this->assertSame([['id' => '5', 'base' => null, 'value' => 0.0]], $order->withholdings, 'un cero escrito no es lo mismo que calcular');
        $this->assertSame([['order' => 7, 'value' => 20.0]], $order->amortizations);
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('invalid')]
    public function test_rechaza_lo_que_falta_o_no_sirve(array $changes, string $message): void
    {
        $this->expectExceptionObject(new InvalidObligacion($message));

        NuevaObligacion::fromInput($this->input($changes));
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalid(): iterable
    {
        yield 'fecha' => [['fecha' => '2026-02-30'], NuevaObligacion::INVALID_DATE];
        yield 'RP' => [['rp' => ''], NuevaObligacion::NO_RP];
        yield 'tercero' => [['tercero' => ' '], NuevaObligacion::NO_THIRD_PARTY];
        yield 'concepto' => [['concepto' => ''], NuevaObligacion::NO_CONCEPT];
        yield 'concepto largo' => [['concepto' => str_repeat('á', 301)], 'El concepto no puede pasar de 300 caracteres.'];
        yield 'sin rubros' => [['rubros' => '[{"linea":1,"valor":0}]'], NuevaObligacion::NO_LINES];
        yield 'rubro negativo' => [['rubros' => '[{"linea":1,"valor":-5}]'], NuevaObligacion::INVALID_AMOUNT];
        yield 'retención negativa' => [['retenciones' => '[{"id":"5","valor":-5}]'], NuevaObligacion::INVALID_AMOUNT];
        yield 'IVA sin escribir' => [['iva' => ''], NuevaObligacion::NO_VAT];
        yield 'IVA que no es número' => [['iva' => 'x'], NuevaObligacion::INVALID_AMOUNT];
        yield 'retención repetida' => [['retenciones' => '[{"id":"5"},{"id":"5"}]'], NuevaObligacion::REPEATED];
        yield 'rubro repetido' => [['rubros' => '[{"linea":1,"valor":5},{"linea":1,"valor":5}]'], NuevaObligacion::REPEATED];
    }

    public function test_un_iva_en_cero_escrito_sirve(): void
    {
        $this->assertSame(0.0, NuevaObligacion::fromInput($this->input(['iva' => '0']))->vat);
    }

    public function test_el_borrador_solo_exige_la_fecha(): void
    {
        $order = NuevaObligacion::draft(['fecha' => '2026-03-10']);

        $this->assertSame([0, '', 0.0, []], [$order->rp, $order->thirdParty, $order->total(), $order->withholdings]);
    }
}
