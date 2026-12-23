<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionLine;
use PHPUnit\Framework\TestCase;

final class LiquidacionCatalogTest extends TestCase
{
    use LiquidacionTables;

    public function test_every_active_income_is_listed_with_its_price_and_what_it_lacks(): void
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO tesoingresos (codigo, nombre, tipo, estado, gravado, is_tercero, is_cuenta) VALUES ('P1', 'Con letra', 'S', 'S', 'S', 2, 2), ('18', 'Inactivo', 'S', 'N', 'S', 2, 2)");

        $incomes = array_column($this->catalog()->incomes(), null, 'code');

        // Primero los códigos con letras; el inactivo no sale.
        $this->assertSame(['P1', '13', '14', '16', '17', '19'], array_map(strval(...), array_keys($incomes)));
        $this->assertSame([0.0, 2500.0], [$incomes['13']['price'], $incomes['14']['price']]);
        $this->assertSame([true, true, true, false, false], array_map(static fn (string $code): bool => $incomes[$code]['usable'], ['13', '14', '16', '17', '19']));
        $this->assertSame(['', 'No tiene un precio activo.'], [$incomes['13']['missing'], $incomes['17']['missing']]);
        $this->assertNotSame('', $incomes['19']['missing']);
        $this->assertNull($this->catalog()->income('99'));
    }

    public function test_the_fingerprint_changes_with_the_price_and_the_accounts_only(): void
    {
        $con = $this->settlementDatabase();
        $prints = fn (): array => array_column($this->catalog()->incomes(), 'fingerprint', 'code');
        $before = $prints();

        $this->assertSame($before, $prints());

        $con->query("UPDATE tesoingresos_precios SET precio = 2600 WHERE ingreso = '14' AND estado = 'S'");
        $con->query("UPDATE conceptoscontables_det SET cuenta = '4999' WHERE codigo = '104' AND credito = 'S'");

        $this->assertSame(['14', '16'], array_map(strval(...), array_keys(array_diff_assoc($prints(), $before))));
    }

    public function test_the_budget_is_split_like_the_cash_receipt_does(): void
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)");

        $budget = $this->catalog()->budget([new LiquidacionLine('16', 'Compuesto', '200'), new LiquidacionLine('19', 'Sin cuenta', '50')]);

        // La sección, el medio de pago y la vigencia ya vienen puestos; lo que no tiene cuenta no afecta.
        $this->assertSame([['16', '1.1.02.03-1.2.3-16-1-CSF', '1.2.3', 120.0], ['16', '1.1.02.04-9.9.9-21-1-CSF', '9.9.9', 80.0]], array_map(static fn (array $row): array => [$row['income'], $row['rubro'], $row['source'], (float) $row['value']], $budget));
        $this->assertSame('1.1.02.04-9.9.9-21-1-CSF', array_column($this->catalog()->incomes(), 'lines', 'code')['16'][1]['rubro']);
    }
}
