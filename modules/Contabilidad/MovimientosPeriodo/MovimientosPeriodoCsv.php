<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

/**
 * The Movimientos por Periodo report as the CSV the legacy screen wrote on
 * every query: semicolons, CRLF line ends, no quoting and the amounts as the
 * database gave them. As there, NOM CUENTA repeats the account code, and a
 * semicolon or line break inside a field is written as is.
 */
final readonly class MovimientosPeriodoCsv
{
    public const string FILE_NAME = 'movimientos-periodo.csv';

    private const string HEADINGS = 'FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO';

    public function __construct(private MovimientosPeriodoResult $movements)
    {
    }

    public function build(): string
    {
        $lines = [self::HEADINGS];
        foreach ($this->movements->entries as $entry) {
            $lines[] = implode(';', [
                $entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->account, $entry->account,
                $entry->costCenter, $entry->thirdParty, $entry->thirdPartyName, $entry->detail,
                $entry->storedDebit, $entry->storedCredit,
            ]);
        }

        return implode("\r\n", $lines)."\r\n";
    }

}
