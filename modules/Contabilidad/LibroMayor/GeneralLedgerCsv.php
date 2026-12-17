<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

/**
 * The Libro mayor y balances as the CSV the legacy screen wrote on every
 * query: semicolons, CRLF line ends, no quoting and the amounts rounded to
 * two decimals with a point and no thousands separator. Each closing
 * balance goes under its own heading (the legacy file swapped them).
 */
final readonly class GeneralLedgerCsv
{
    private const string HEADINGS = 'CODIGO;CUENTA;SALDO ANTERIOR DEB;SALDO ANTERIOR CRED;DEBITO;CREDITO;SALDO FINAL DEB;SALDO FINAL CRED';

    public function __construct(private GeneralLedgerResult $ledger)
    {
    }

    /**
     * The download name, as the legacy file was named but for the user.
     */
    public static function fileName(int $level): string
    {
        return "libromayorybalance-nivel{$level}.csv";
    }

    public function build(): string
    {
        $amount = fn (float $value): string => number_format(round($value, 2), 2, '.', '');
        $lines = [self::HEADINGS];
        foreach ($this->ledger->lines as $line) {
            $lines[] = implode(';', [
                $line->accountCode,
                $line->accountName,
                $amount($line->openingDebits),
                $amount($line->openingCredits),
                $amount($line->debits),
                $amount($line->credits),
                $amount($line->closingDebit),
                $amount($line->closingCredit),
            ]);
        }

        return implode("\r\n", $lines)."\r\n";
    }
}
