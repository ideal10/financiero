<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * The voucher and budget lines of an other collections receipt, as
 * teso-recibocaja.php wrote them: for each line, each row of its income
 * (`tesoingresos_det`, latest version) gives a budget line by its percentage
 * and a credit to its concept's account (type C) with its cash or bank
 * debit.
 *
 * Kept from the legacy screen, on purpose:
 * - the budget type (R or N) is read comparing the income code as a number;
 * - a budget section, once a row has one, stays for the following rows that
 *   have none;
 * - the accounts are those of the latest parametrization dated strictly
 *   before the receipt, and a concept with none keeps the previous concept's
 *   date; the charge per receipt is credited to the accounts marked as
 *   credit, the other incomes to those marked as debit;
 * - the amounts are not rounded.
 */
final class ContabilizacionOtrosRecaudos
{
    public function __construct(private readonly ReciboCajaQueries $ledger)
    {
    }

    /**
     * @param  list<CashReceiptLine>  $lines
     */
    public function post(ContabilizacionContext $context, array $lines, CobroRecibo $fee): void
    {
        $section = $context->budgetSection;
        foreach ($lines as $line) {
            $incomes = $this->ledger->select(
                'SELECT * FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?)',
                [$line->code, $line->code],
            );
            foreach ($incomes as $income) {
                $percentage = $income['porcentaje'];
                if ((string) $income['cuentapres'] !== '') {
                    $value = $line->value * ($percentage / 100);
                    $thirdPartyType = $this->ledger->select('SELECT terceros FROM tesoingresos WHERE codigo = ? + 0', [$line->code])[0]['terceros'] ?? null;
                    $source = (string) $income['fuente'];
                    if ($source === '') {
                        $source = (string) ($this->ledger->select("SELECT fuente FROM tesoingresos_fuentes WHERE codigo = ? AND estado = 'S'", [$line->code])[0]['fuente'] ?? '');
                    }
                    $section = (string) $income['seccion'] !== '' ? (string) $income['seccion'] : $section;
                    $this->ledger->budgetLine($context, (string) $income['cuentapres'], $value, $thirdPartyType === 'R' ? 'R' : 'N', $line->code, $source, $section, (string) $income['cuenta_clasificadora']);
                }

                $concept = (string) $income['concepto'];
                $this->ledger->causationDate($concept, 'C', $context->date);
                foreach ($this->ledger->conceptAccounts($concept, 'C') as $account) {
                    $column = $fee->applies && $line->code === $fee->incomeCode
                        ? ($account['credito'] === 'S' ? 'S' : 'N')
                        : $account['debito'];
                    if ($column !== 'S' || $account['tipocuenta'] !== 'N') {
                        continue;
                    }
                    $credit = $line->value * ($percentage / 100);
                    $detail = 'Ingreso '.strtoupper($line->name);
                    $this->ledger->voucherLine($context, $account['cuenta'], $account['cc'], $detail, 0, $credit);
                    $this->ledger->voucherLine($context, $context->debitAccount, $account['cc'], $detail, $credit, 0);
                }
            }
        }
    }
}
