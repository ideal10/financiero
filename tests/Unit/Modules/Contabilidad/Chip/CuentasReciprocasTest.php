<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use Modules\Contabilidad\Chip\CuentasReciprocas\CuentasReciprocas;
use Modules\Contabilidad\Chip\InvalidChip;
use PHPUnit\Framework\TestCase;

final class CuentasReciprocasTest extends TestCase
{
    use TablasCatalogosChip;

    public function test_the_list_is_newest_first_and_each_save_turns_it_around(): void
    {
        $con = $this->marked();
        $accounts = new CuentasReciprocas($this->throwawayConnection());

        $this->assertSame([
            ['account' => '240722', 'accountName' => 'Estampillas', 'entity' => '115050000', 'entityName' => 'Departamento del meta', 'value' => 41189600.0],
            ['account' => '110501', 'accountName' => 'Caja', 'entity' => '', 'entityName' => '', 'value' => 0.0],
        ], $accounts->lines());

        $accounts->save([
            ['account' => '240722', 'entity' => '115050000', 'value' => '41189600'],
            ['account' => '110501', 'entity' => '', 'value' => ''],
            ['account' => '110501', 'entity' => '', 'value' => '-1.5'],
        ], $this->auditContext());

        $this->assertSame(['110501', '110501', '240722'], array_column($accounts->lines(), 'account'));
        $this->assertSame(['7|1|5|N'], $this->dump($con, "SELECT cuenta, tercero, valor, estado FROM cuentasreciprocas WHERE estado = 'N'"));
        $this->assertStringContainsString('Agregada|110501||-1.50', $this->lastAudit($con));
        $this->assertStringContainsString('Registros después|3', $this->lastAudit($con));
    }

    public function test_an_empty_list_unmarks_them_all(): void
    {
        $this->marked();
        $accounts = new CuentasReciprocas($this->throwawayConnection());

        $accounts->save([], $this->auditContext());

        $this->assertSame(0, $accounts->count());
    }

    public function test_an_account_or_value_that_is_not_a_number_saves_nothing(): void
    {
        $this->marked();
        $accounts = new CuentasReciprocas($this->throwawayConnection());

        foreach ([['account' => 'abc', 'entity' => '', 'value' => ''], ['account' => '1', 'entity' => '', 'value' => '1,5']] as $line) {
            try {
                $accounts->save([$line], $this->auditContext());
                $this->fail('It was saved.');
            } catch (InvalidChip) {
                $this->assertSame(2, $accounts->count());
            }
        }
    }

    public function test_a_typed_code_shows_the_first_one_that_contains_it(): void
    {
        $this->marked();
        $accounts = new CuentasReciprocas($this->throwawayConnection());

        $this->assertSame('Caja', $accounts->typedAccountName('05'));
        $this->assertSame('Departamento del meta', $accounts->typedEntityName('1505'));
        $this->assertSame('', $accounts->typedAccountName(''));
        $this->assertSame(['110501', '240722'], array_column($accounts->accounts(), 'code'));
        $this->assertSame(['115050000'], array_column($accounts->entities(), 'code'));
    }

    private function marked(): \mysqli
    {
        $con = $this->chipDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES ('110501', 'Caja', 'Auxiliar', 'S'), ('240722', 'Estampillas', 'Auxiliar', 'S'), ('2407220100', 'Larga', 'Auxiliar', 'S')");
        $con->query("INSERT INTO codigoscun VALUES (115050000, 892000148, 8, 'Departamento del meta', '50', '000', '1')");
        $con->query("INSERT INTO cuentasreciprocas (cuenta, tercero, valor, estado) VALUES (110501, '', 0, 'S'), (240722, '115050000', 41189600, 'S'), (7, '1', 5, 'N')");

        return $con;
    }
}
