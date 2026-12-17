<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

/**
 * The Libro diario as the CSV the legacy screen wrote on every query:
 * semicolons, CRLF line ends, no quoting and the amounts as the database
 * gave them. As there, the semicolons are taken out of the names and the
 * detail, and a CRLF in the detail becomes a point.
 */
final readonly class GeneralJournalCsv
{
    public const string FILE_NAME = 'libro_diario.csv';

    private const string HEADINGS = 'FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO';

    public function __construct(private GeneralJournalResult $journal)
    {
    }

    public function build(): string
    {
        $lines = [self::HEADINGS];
        foreach ($this->journal->entries as $entry) {
            $lines[] = implode(';', [
                $entry->date,
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->account,
                str_replace(';', '', $entry->accountName),
                $entry->costCenter,
                $entry->thirdParty,
                str_replace(';', '', $entry->thirdPartyName),
                str_replace(';', '', str_replace("\r\n", '.', $entry->detail)),
                $entry->storedDebit,
                $entry->storedCredit,
            ]);
        }

        return implode("\r\n", $lines)."\r\n";
    }
}
