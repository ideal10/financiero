<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../conversor.php';

/**
 * El valor en letras de los documentos: convertir() (conversor.php).
 */
final class ConversorTest extends TestCase
{
    /**
     * @return iterable<string, array{int|float|string, string}>
     */
    public static function amounts(): iterable
    {
        yield 'un decimal son decenas de centavo' => [1000.5, 'mil con cincuenta centavos'];
        yield 'como texto de la base' => ['1000.5', 'mil con cincuenta centavos'];
        yield 'dos decimales' => ['1000.50', 'mil con cincuenta centavos'];
        yield 'menos de diez centavos' => [1000.05, 'mil con cinco centavos'];
        yield 'residuo de una suma' => [0.1 + 0.2 + 999.7, 'mil'];
        yield 'residuo por debajo' => [999.99999999, 'mil'];
        yield 'menos de un peso' => [0.5, 'cero con cincuenta centavos'];
        yield 'sin centavos' => [124320.0, 'ciento veinticuatro mil trescientos veinte'];
        yield 'millones con centavos' => [164597508.4, 'ciento sesenta y cuatro millones quinientos noventa y siete mil quinientos ocho con cuarenta centavos'];
        yield 'un dia' => ['05', 'cinco'];
        yield 'un millon' => [1000000, 'un millón'];
        yield 'un millon mil' => [1001000, 'un millón mil'];
        yield 'veintiun millones' => [21000000, 'veintiún millones'];
        yield 'treinta y un mil' => [31500, 'treinta y un mil quinientos'];
        yield 'ciento un mil' => [101000, 'ciento un mil'];
        yield 'mil millones' => [1500000000, 'mil quinientos millones'];
        yield 'mil un millones' => [1001000000, 'mil un millones'];
        yield 'un centavo' => [2.01, 'dos con un centavo'];
        yield 'veintiun centavos' => [2.21, 'dos con veintiún centavos'];
        yield 'solo, no se acorta: tambien dice los dias' => ['21', 'veintiuno'];
        yield 'cero' => [0, 'cero'];
        yield 'no es un numero' => ['', 'No es un número válido'];
    }

    #[DataProvider('amounts')]
    public function test_the_amount_in_words(int|float|string $amount, string $words): void
    {
        $this->assertSame($words, convertir($amount));
    }
}
