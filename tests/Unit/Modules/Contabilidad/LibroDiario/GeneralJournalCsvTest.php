<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroDiario;

use Modules\Contabilidad\LibroDiario\GeneralJournalCsv;
use Modules\Contabilidad\LibroDiario\GeneralJournalEntry;
use Modules\Contabilidad\LibroDiario\GeneralJournalResult;
use PHPUnit\Framework\TestCase;

final class GeneralJournalCsvTest extends TestCase
{
    public function test_it_writes_the_legacy_csv_with_the_stored_amounts_and_cleaned_texts(): void
    {
        $journal = new GeneralJournalResult([
            new GeneralJournalEntry(true, '2026-03-10', '2026-03-10', '5', 'Recibo', '2', '12', '111005001', 'BANCO; UNO', '01', '1001', 'ANA;PEREZ', "Abono;\r\nmarzo", 250.5, 0.0, storedDebit: '250.5', storedCredit: '0'),
        ], 250.5, 0.0);

        $this->assertSame(
            "FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO\r\n"
            ."2026-03-10;Recibo;12;111005001;BANCO UNO;01;1001;ANAPEREZ;Abono.marzo;250.5;0\r\n",
            (new GeneralJournalCsv($journal))->build(),
        );
    }
}
