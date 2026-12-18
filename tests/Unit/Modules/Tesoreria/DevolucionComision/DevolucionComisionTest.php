<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComision;
use Modules\Tesoreria\DevolucionComision\InvalidDevolucionComision;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionTest extends TestCase
{
    public function test_it_reads_the_form_and_rounds_the_value_to_cents(): void
    {
        $refund = DevolucionComision::fromInput(['fecha' => '2026-03-10', 'obligacion' => ' 10 ', 'cuenta_bancaria' => '123-45', 'valor' => '250.456', 'detalle' => ' Reintegro ']);

        $this->assertSame(['2026-03-10', '10', '123-45', 250.46, 'Reintegro'], [$refund->date, $refund->obligation, $refund->bankAccountNumber, $refund->value, $refund->detail]);
    }

    /**
     * @param  array<string, string>  $change
     */
    #[DataProvider('missing')]
    public function test_a_missing_field_is_refused_with_the_legacy_message(array $change): void
    {
        $this->expectException(InvalidDevolucionComision::class);
        $this->expectExceptionMessage(DevolucionComision::MISSING_DATA);

        DevolucionComision::fromInput([...['fecha' => '2026-03-10', 'obligacion' => '10', 'cuenta_bancaria' => '123-45', 'valor' => '1', 'detalle' => 'X'], ...$change]);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function missing(): array
    {
        return [
            'date' => [['fecha' => '']],
            'obligation' => [['obligacion' => '']],
            'bank' => [['cuenta_bancaria' => '']],
            'detail' => [['detalle' => '  ']],
            'zero, which the legacy "" check also refused' => [['valor' => '0']],
            'not a number' => [['valor' => 'abc']],
        ];
    }
}
