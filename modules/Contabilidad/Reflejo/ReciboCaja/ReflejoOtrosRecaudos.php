<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\ReciboCaja\CashReceiptLedger;

/**
 * The voucher lines of an other collections receipt, as
 * cont-recibocaja-reflejar.php booked them: each income of the detail
 * credited to its concepts' accounts (type C) by its percentage, and
 * collected, unrounded.
 *
 * Kept from the legacy page, on purpose: an income is booked through the
 * concept's debit accounts, and the charge per receipt through its credit
 * accounts; the accounts are those of the latest parametrization dated
 * strictly before the receipt, and a concept with none keeps the previous
 * concept's date (CashReceiptLedger::causationDate).
 */
final class ReflejoOtrosRecaudos
{
    public function __construct(private readonly CashReceiptLedger $ledger)
    {
    }

    public function post(ReciboReflejado $receipt): ReflejoResult
    {
        $lines = [];
        $debitAccount = $receipt->debitAccount();
        foreach ($receipt->lines as $line) {
            $isFee = $line->code == $receipt->feeCode; // loose, as the legacy page compared the codes
            $incomes = $this->ledger->select(
                'SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?)',
                [$line->code, $line->code],
            );
            foreach ($incomes as $income) {
                $concept = (string) $income['concepto'];
                $this->ledger->causationDate($concept, 'C', $receipt->date);
                foreach ($this->ledger->conceptAccounts($concept, 'C') as $account) {
                    $books = $isFee ? $account['credito'] === 'S' : $account['debito'] === 'S';
                    if (! $books || $account['tipocuenta'] !== 'N') {
                        continue;
                    }
                    $credit = $line->value * (CashReceiptLedger::number((string) $income['porcentaje']) / 100);
                    $detail = 'Ingreso '.strtoupper($line->name);
                    $lines[] = ComprobanteLine::of($account['cuenta'], $receipt->thirdParty, $account['cc'], $detail, 0.0, (float) $credit);
                    $lines[] = ComprobanteLine::of($debitAccount, $receipt->thirdParty, $account['cc'], $detail, (float) $credit, 0.0);
                }
            }
        }

        return new ReflejoResult($lines);
    }
}
