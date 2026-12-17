<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Reflejo\ReciboCaja\ReflectedReceipt;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReflectedReceiptLine;
use PHPUnit\Framework\TestCase;

final class ReflectedReceiptTest extends TestCase
{
    public function test_the_money_is_debited_where_it_was_collected(): void
    {
        $this->assertSame('110505', self::receipt(mode: 'caja')->debitAccount());
        $this->assertSame('111005', self::receipt(mode: 'banco')->debitAccount());
        $this->assertSame('', self::receipt(mode: '')->debitAccount());
        $this->assertSame('130599', self::receipt(mode: 'banco', hasSettlementPayments: true)->debitAccount());
    }

    public function test_it_needs_a_date_and_where_the_money_went(): void
    {
        $this->assertFalse(self::receipt()->missingData());
        $this->assertTrue(self::receipt(date: '')->missingData());
        $this->assertTrue(self::receipt(mode: 'banco', isBankListed: false)->missingData());
        $this->assertFalse(self::receipt(mode: 'banco', isBankListed: true)->missingData());
        $this->assertTrue(self::receipt(hasSettlementPayments: true, bridgeAccount: '')->missingData());
        $this->assertFalse(self::receipt(hasSettlementPayments: true)->missingData());
    }

    public function test_the_labels_follow_the_legacy_page(): void
    {
        $receipt = self::receipt(collectionType: '1', propertyTaxKind: '1');

        $this->assertSame('Predial', $receipt->collectionTypeLabel());
        $this->assertSame('Por Acuerdo', $receipt->propertyTaxKindLabel());
        $this->assertSame('No. Acuerdo', $receipt->settlementLabel());
        $this->assertSame('No Liquidación', self::receipt(propertyTaxKind: '2')->settlementLabel());
        $this->assertSame('Sin Especificar', self::receipt(propertyTaxKind: '')->propertyTaxKindLabel());
        $this->assertSame('Otros Recaudos', self::receipt()->collectionTypeLabel());
    }

    public function test_the_total_adds_the_detail(): void
    {
        $receipt = self::receipt(lines: [new ReflectedReceiptLine('01', 'Arriendo', 1000.5), new ReflectedReceiptLine('02', 'Papel', 200.0)]);

        $this->assertSame(1200.5, $receipt->total());
        $this->assertSame(1200.5, $receipt->toArray()['total']);
        $this->assertCount(2, $receipt->toArray()['lines']);
    }

    /**
     * @param  list<ReflectedReceiptLine>  $lines
     */
    public static function receipt(
        string $collectionType = '3',
        string $propertyTaxKind = '2',
        string $settlement = '40',
        string $date = '2026-03-10',
        bool $isVoucherActive = true,
        string $mode = 'caja',
        bool $hasSettlementPayments = false,
        string $bridgeAccount = '130599',
        array $lines = [],
        string $feeCode = '',
        bool $isBankListed = true,
        string $collectedValue = '1000',
        ?array $lastIncome = null,
    ): ReflectedReceipt {
        return new ReflectedReceipt(
            number: 8,
            collectionType: $collectionType,
            propertyTaxKind: $propertyTaxKind,
            settlement: $settlement,
            date: $date,
            fiscalYear: '2026',
            statusLabel: $isVoucherActive ? 'ACTIVO' : 'ANULADO',
            isVoucherActive: $isVoucherActive,
            mode: $mode,
            bankAccount: '111005',
            roundingAccount: $mode === 'caja' ? '110505' : '111005',
            hasSettlementPayments: $hasSettlementPayments,
            bridgeAccount: $bridgeAccount,
            concept: 'Recaudo',
            thirdParty: '900',
            thirdPartyName: 'ANA',
            collectedValue: $collectedValue,
            isFound: true,
            lines: $lines,
            cashAccount: '110505',
            chargesEnvironmentalSurcharge: 'N',
            feeCode: $feeCode,
            bankNumber: '123',
            bankType: 'Ahorros',
            bankName: 'Banco',
            isBankListed: $isBankListed,
            lastIncome: $lastIncome,
            note: '',
        );
    }
}
