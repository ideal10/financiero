<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\InvalidReceipt;
use Modules\Tesoreria\BienesServicios\Receipt;
use Modules\Tesoreria\BienesServicios\ReceiptWithholding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReceiptTest extends TestCase
{
    public function test_it_reads_the_receipt_the_screen_posts(): void
    {
        $receipt = Receipt::fromInput($this->input([
            'modo' => 'banco',
            'cuenta' => '123-45',
            'banco' => 'BANCO AGRARIO',
            'retenciones' => json_encode([
                ['code' => '06', 'name' => 'ESTAMPILLAS', 'percentage' => '2.00', 'value' => 20, 'type' => 'L'],
                ['code' => '07', 'name' => '07 - ICA', 'percentage' => '1', 'value' => '5.5', 'type' => 'N'],
            ]),
        ]));

        $this->assertSame('2026-03-10', $receipt->date);
        $this->assertSame('2026', $receipt->fiscalYear());
        $this->assertSame('banco', $receipt->mode);
        $this->assertSame('123-45', $receipt->bankAccountNumber);
        $this->assertSame('8', $receipt->settlement);
        $this->assertSame(1190.0, $receipt->value);
        $this->assertCount(1, $receipt->lines);
        $this->assertSame(190.0, $receipt->lines[0]->vat);
        $this->assertTrue($receipt->withholdings[0]->isFromSettlement());
        $this->assertSame(ReceiptWithholding::ADDED, $receipt->withholdings[1]->type);
        $this->assertSame(10.0, $receipt->vatWithheld);
        $this->assertSame(20.0, $receipt->generalWithheld);
    }

    public function test_cash_ignores_the_bank_account(): void
    {
        $receipt = Receipt::fromInput($this->input(['modo' => 'caja', 'cuenta' => '123-45']));

        $this->assertSame('', $receipt->bankAccountNumber);
    }

    public function test_a_receipt_may_be_saved_without_a_settlement(): void
    {
        $receipt = Receipt::fromInput($this->input(['liquidacion' => '', 'lineas' => '[]', 'valor' => '']));

        $this->assertSame('', $receipt->settlement);
        $this->assertSame([], $receipt->lines);
        $this->assertSame(0.0, $receipt->value);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('incompleteReceipts')]
    public function test_it_refuses_what_the_screen_refused(array $input, string $message): void
    {
        $this->expectException(InvalidReceipt::class);
        $this->expectExceptionMessage($message);

        Receipt::fromInput($this->input($input));
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function incompleteReceipts(): iterable
    {
        yield 'no date' => [['fecha' => ''], 'Faltan datos para completar el registro'];
        yield 'no collection mode' => [['modo' => ''], 'Faltan datos para completar el registro'];
        yield 'bank without account' => [['modo' => 'banco', 'cuenta' => '123', 'banco' => ''], 'Faltan cuenta bancaria'];
    }

    public function test_the_totals_follow_the_legacy_screen(): void
    {
        $receipt = Receipt::fromInput($this->input([
            'retenciones' => json_encode([
                ['code' => '06', 'name' => 'ESTAMPILLAS', 'percentage' => '2', 'value' => 20, 'type' => 'L'],
                ['code' => '07', 'name' => '07 - ICA', 'percentage' => '1', 'value' => 5, 'type' => 'N'],
                ['code' => '08', 'name' => '08 - OTRA', 'percentage' => '1', 'value' => 3, 'type' => 'N'],
            ]),
        ]));

        $this->assertSame(28.0, $receipt->withheldTotal());
        $this->assertSame(8.0, $receipt->addedWithheld());
        $this->assertSame(1352.0, $receipt->netValue(190.0));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function input(array $overrides = []): array
    {
        return [
            'fecha' => '2026-03-10',
            'modo' => 'caja',
            'cuenta' => '',
            'banco' => '',
            'liquidacion' => '8',
            'concepto' => 'Venta',
            'tercero' => '900',
            'valor' => '1190',
            'lineas' => (string) json_encode([['income_code' => '01', 'income_name' => 'SOFTWARE', 'cost_center' => '01', 'source' => '1.2.1', 'value' => 1000, 'total' => 1190, 'vat' => 190]]),
            'retenciones' => '[]',
            'reteiva' => '10',
            'retegeneral' => '20',
            ...$overrides,
        ];
    }
}
