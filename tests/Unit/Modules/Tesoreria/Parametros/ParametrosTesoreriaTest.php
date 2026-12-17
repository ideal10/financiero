<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Parametros;

use Modules\Tesoreria\Parametros\Caja;
use Modules\Tesoreria\Parametros\InvalidParametrosTesoreria;
use Modules\Tesoreria\Parametros\ParametrosTesoreria;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParametrosTesoreriaTest extends TestCase
{
    public function test_it_reads_the_screen_fields(): void
    {
        $settings = ParametrosTesoreria::fromInput($this->input());

        $this->assertSame('40341725', $settings->treasurer);
        $this->assertSame('', $settings->treasurerName, 'The name is read from terceros when saving.');
        $this->assertSame(ParametrosTesoreria::WITHHOLDINGS_IN_PAYABLES, $settings->withholdingsPostedIn);
        $this->assertSame('570508001', $settings->transferAccount);
        $this->assertSame('539595002', $settings->thousandsAccount);
        $this->assertSame('240720003', $settings->bridgeAccount);
        $this->assertEquals([
            new Caja(4, 'Caja principal', '110505001', true, true),
            new Caja(null, 'Caja sede norte', '110505002', false, false),
        ], $settings->cashBoxes);
        $this->assertSame('110505001', $settings->primaryCashBox()?->account);
    }

    public function test_there_may_be_no_cash_boxes(): void
    {
        $settings = ParametrosTesoreria::fromInput($this->input(['cash_boxes' => '']));

        $this->assertSame([], $settings->cashBoxes);
        $this->assertNull($settings->primaryCashBox());
    }

    public function test_the_treasurer_name_is_set_apart(): void
    {
        $settings = ParametrosTesoreria::fromInput($this->input())->withTreasurerName('ROJAS CANTOR BLEIDY');

        $this->assertSame('ROJAS CANTOR BLEIDY', $settings->treasurerName);
        $this->assertSame('40341725', $settings->treasurer);
        $this->assertCount(2, $settings->cashBoxes);
    }

    /**
     * @param  array<string, string>  $change
     */
    #[DataProvider('invalidInput')]
    public function test_it_refuses(array $change, string $message): void
    {
        $this->expectException(InvalidParametrosTesoreria::class);
        $this->expectExceptionMessage($message);

        ParametrosTesoreria::fromInput($this->input($change));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        $boxes = fn (array ...$boxes): array => ['cash_boxes' => json_encode($boxes)];
        $box = fn (array $change = []): array => ['id' => null, 'name' => 'Caja', 'account' => '110505', 'is_primary' => true, 'is_active' => true, ...$change];

        return [
            'unknown withholdings option' => [['withholdings_posted_in' => '3'], 'Seleccione dónde se contabilizan las retenciones.'],
            'boxes that are not JSON' => [['cash_boxes' => '{'], 'La lista de cajas no es válida; recargue la pantalla.'],
            'boxes that are not a list' => [['cash_boxes' => '{"a": 1}'], 'La lista de cajas no es válida; recargue la pantalla.'],
            'a box that is not an object' => [['cash_boxes' => '[1]'], 'La lista de cajas no es válida; recargue la pantalla.'],
            'an id that is not an id' => [$boxes($box(['id' => '0'])), 'La lista de cajas no es válida; recargue la pantalla.'],
            'a box without name' => [$boxes($box(['name' => '  '])), 'Escriba el nombre de cada caja.'],
            'a name too long' => [$boxes($box(['name' => str_repeat('a', 101)])), 'tiene más de 100 caracteres.'],
            'a box without account' => [$boxes($box(['account' => ''])), 'Elija la cuenta contable de la caja Caja.'],
            'two boxes with one name' => [$boxes($box(), $box(['name' => 'CAJA', 'account' => '110510', 'is_primary' => false])), 'Hay dos cajas con el nombre CAJA.'],
            'two boxes with one account' => [$boxes($box(), $box(['name' => 'Otra', 'is_primary' => false])), 'La cuenta 110505 está en más de una caja.'],
            'no primary box' => [$boxes($box(['is_primary' => false])), 'Marque cuál es la caja principal.'],
            'two primary boxes' => [$boxes($box(), $box(['name' => 'Otra', 'account' => '110510'])), 'Solo una caja puede ser la principal.'],
            'an inactive primary box' => [$boxes($box(['is_active' => false])), 'La caja principal (Caja) no puede estar inactiva.'],
            'a primary flag that is not true' => [$boxes($box(['is_primary' => 'true'])), 'Marque cuál es la caja principal.'],
        ];
    }

    /**
     * @param  array<string, string>  $change
     * @return array<string, string>
     */
    private function input(array $change = []): array
    {
        return [
            'treasurer' => ' 40341725 ',
            'withholdings_posted_in' => '1',
            'transfer_account' => '570508001',
            'thousands_account' => '539595002',
            'bridge_account' => '240720003',
            'cash_boxes' => json_encode([
                ['id' => 4, 'name' => ' Caja principal ', 'account' => '110505001', 'is_primary' => true, 'is_active' => true],
                ['id' => null, 'name' => 'Caja sede norte', 'account' => '110505002', 'is_primary' => false, 'is_active' => false],
            ]),
            ...$change,
        ];
    }
}
