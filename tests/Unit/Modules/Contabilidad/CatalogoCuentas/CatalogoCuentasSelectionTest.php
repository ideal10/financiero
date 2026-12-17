<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasSelection;
use PHPUnit\Framework\TestCase;

final class CatalogoCuentasSelectionTest extends TestCase
{
    public function test_it_keeps_the_auxiliary_accounts_and_the_mayor_accounts_above_one(): void
    {
        $rows = [
            self::row('1', 'Mayor'),
            self::row('11', 'Mayor'),
            self::row('1105', 'Mayor'),
            self::row('110501001', 'Auxiliar'),
            self::row('1120', 'Mayor'),
            self::row('2', 'Mayor'),
            self::row('9', 'Auxiliar'),
        ];

        $selected = CatalogoCuentasSelection::withAuxiliaries($rows, ['110501001', '9']);

        $this->assertSame(['1', '11', '1105', '110501001', '9'], array_column($selected, 'code'));
    }

    public function test_an_auxiliary_account_outside_the_rows_still_brings_its_mayor_accounts(): void
    {
        $rows = [self::row('1105', 'Mayor'), self::row('1110', 'Mayor')];

        $selected = CatalogoCuentasSelection::withAuxiliaries($rows, ['110505', '3']);

        $this->assertSame(['1105'], array_column($selected, 'code'));
    }

    public function test_a_mayor_account_with_the_same_code_as_an_auxiliary_one_shows(): void
    {
        $rows = [self::row('1105', 'Mayor'), self::row('1105', 'AUXILIAR', auxiliary: true)];

        $selected = CatalogoCuentasSelection::withAuxiliaries($rows, ['1105']);

        $this->assertSame([['1105', 'Mayor'], ['1105', 'AUXILIAR']], array_map(fn (array $account): array => [$account['code'], $account['type']], $selected));
    }

    public function test_identical_mayor_rows_show_once_and_the_auxiliary_ones_every_time(): void
    {
        $rows = [
            self::row('11', 'Mayor'),
            self::row('11', 'MAYOR '),
            self::row('11', 'Mayor', name: 'OTRO NOMBRE'),
            self::row('1101', 'Auxiliar'),
            self::row('1101', 'Auxiliar'),
        ];

        $selected = CatalogoCuentasSelection::withAuxiliaries($rows, ['1101']);

        $this->assertSame(['11', '11', '1101', '1101'], array_column($selected, 'code'));
        $this->assertSame('OTRO NOMBRE', $selected[1]['name']);
    }

    public function test_without_auxiliary_accounts_only_the_auxiliary_rows_remain(): void
    {
        $this->assertSame([], CatalogoCuentasSelection::withAuxiliaries([self::row('1', 'Mayor')], []));
    }

    /**
     * @return array{account: array{code: string, name: string, nature: string, type: string, status: string}, auxiliary: bool}
     */
    private static function row(string $code, string $type, string $name = 'CUENTA', ?bool $auxiliary = null): array
    {
        return [
            'account' => ['code' => $code, 'name' => $name, 'nature' => 'DEBITO', 'type' => $type, 'status' => 'S'],
            'auxiliary' => $auxiliary ?? strcasecmp($type, 'Auxiliar') === 0,
        ];
    }
}
