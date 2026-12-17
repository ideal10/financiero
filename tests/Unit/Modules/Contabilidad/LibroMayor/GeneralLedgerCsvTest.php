<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\LibroMayor\GeneralLedgerCsv;
use Modules\Contabilidad\LibroMayor\GeneralLedgerLine;
use Modules\Contabilidad\LibroMayor\GeneralLedgerResult;
use PHPUnit\Framework\TestCase;

final class GeneralLedgerCsvTest extends TestCase
{
    public function test_the_csv_keeps_the_legacy_layout_with_each_closing_balance_under_its_heading(): void
    {
        $this->assertSame(
            "CODIGO;CUENTA;SALDO ANTERIOR DEB;SALDO ANTERIOR CRED;DEBITO;CREDITO;SALDO FINAL DEB;SALDO FINAL CRED\r\n"
            ."11;EFECTIVO;1300.00;0.00;400.00;0.00;1700.00;0.00\r\n"
            ."111005001;BANCO UNO;1300.00;0.00;400.00;0.00;1700.00;0.00\r\n"
            ."410507001;PREDIAL;0.00;1300.50;0.00;400.00;0.00;1700.50\r\n",
            (new GeneralLedgerCsv($this->ledger()))->build(),
        );
        $this->assertSame('libromayorybalance-nivel5.csv', GeneralLedgerCsv::fileName(5));
    }

    private function ledger(): GeneralLedgerResult
    {
        return GeneralLedgerResult::fromLines([
            new GeneralLedgerLine('11', 'EFECTIVO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0, false),
            new GeneralLedgerLine('111005001', 'BANCO UNO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0, true),
            new GeneralLedgerLine('410507001', 'PREDIAL', 0.0, 1300.5, 0.0, 400.0, 0.0, 1700.5, true),
        ]);
    }
}
