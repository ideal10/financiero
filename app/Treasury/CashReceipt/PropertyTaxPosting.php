<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

/**
 * The voucher and budget lines of a property tax receipt, as
 * teso-recibocaja.php wrote them after the receipt's header: the charge per
 * receipt, then, for each active year of the settlement, every concept of
 * the year's income (01/03 for the year on the screen, 02/04 for the others)
 * at its latest version.
 *
 * Kept from the legacy screen, on purpose:
 * - before each year other than the one on the screen it sets the voucher id
 *   (`id_comp`) of every property tax receipt of the settlement to the id of
 *   the last insert, which is 0 when the last query was a SELECT;
 * - after each year on the screen it appends a detail line with the income
 *   of the settlement's last year and the year's total, so the receipt's
 *   detail repeats that year;
 * - the property tax of the year on the screen is credited with its discount
 *   and its budget line takes the environmental surcharge off only when it is
 *   collected with the tax; the other years' budget lines take the discount
 *   off;
 * - the accounts are those of the latest parametrization dated strictly
 *   before the receipt, and a concept with none keeps the previous concept's
 *   date;
 * - descriptions are written as the legacy screen wrote them, typos
 *   included ("Sobtretasa", "Reconocimiento deIntereses").
 */
final class PropertyTaxPosting
{
    private bool $isCurrentYear = true;

    public function __construct(
        private readonly CashReceiptLedger $ledger,
        private readonly CashReceiptCatalog $catalog,
        private readonly bool $chargesEnvironmentalSurcharge,
    ) {
    }

    /**
     * @param  list<CashReceiptLine>  $lines  the receipt's lines as the screen listed them
     * @return list<CashReceiptLine> the lines appended to the receipt's detail
     */
    public function post(PostingContext $context, string $settlement, ReceiptFee $fee, array $lines): array
    {
        if ($fee->applies) {
            foreach ($lines as $line) {
                if ($line->code === $fee->incomeCode) {
                    $this->feeLine($context, $line);
                }
            }
        }

        $cadastralCode = (string) ($this->ledger->select("SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = ? AND estado != 'N'", [$settlement])[0]['codigocatastral'] ?? '');
        $years = $this->ledger->select(
            "SELECT CAST(idpredial AS CHAR) AS idpredial, vigliquidada, CAST(predial AS CHAR) AS predial, CAST(intpredial AS CHAR) AS intpredial,
                    CAST(bomberil AS CHAR) AS bomberil, CAST(intbomb AS CHAR) AS intbomb, CAST(medioambiente AS CHAR) AS medioambiente,
                    CAST(intmedioambiente AS CHAR) AS intmedioambiente, CAST(descuentos AS CHAR) AS descuentos, CAST(totaliquidavig AS CHAR) AS totaliquidavig
               FROM tesoliquidapredial_det WHERE idpredial = ? AND estado = 'S'",
            [$settlement],
        );
        $lastIncome = $this->lastIncome($settlement, $context->fiscalYear);

        $appended = [];
        foreach ($years as $year) {
            $this->isCurrentYear = CashReceiptCatalog::isSameYear((string) $year['vigliquidada'], $context->fiscalYear);
            if (! $this->isCurrentYear) {
                $this->ledger->update("UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recaudo = ? AND tipo = '1'", [$this->ledger->lastInsertId(), $settlement]);
            }

            $income = CashReceiptCatalog::propertyTaxIncome($cadastralCode, $this->isCurrentYear);
            $concepts = $this->ledger->select(
                'SELECT * FROM tesoingresos_predial_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?) GROUP BY concepto ORDER BY concepto ASC',
                [$income, $income],
            );
            foreach ($concepts as $concept) {
                $this->concept($context, $year, $income, (string) $concept['concepto'], (string) $concept['cuentapres'], (string) $concept['fuente']);
            }

            if ($this->isCurrentYear) {
                $appended[] = new CashReceiptLine($lastIncome['code'], $lastIncome['name'].' '.$year['vigliquidada'], (string) $year['totaliquidavig']);
            }
        }

        return $appended;
    }

    /**
     * The charge per receipt: credited to its income's accounts (type C)
     * and added to the income's initial budget, as the legacy screen did.
     */
    private function feeLine(PostingContext $context, CashReceiptLine $line): void
    {
        $incomes = $this->ledger->select(
            'SELECT * FROM tesoingresos_predial_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?)',
            [$line->code, $line->code],
        );
        foreach ($incomes as $income) {
            $this->ledger->causationDate((string) $income['concepto'], 'C', $context->date);
            foreach ($this->ledger->conceptAccounts((string) $income['concepto'], 'C') as $account) {
                if ($account['credito'] !== 'S') {
                    continue;
                }
                $credit = $line->value * ($income['porcentaje'] / 100);
                if ($account['tipocuenta'] !== 'N') {
                    continue;
                }
                $this->ledger->update(
                    'UPDATE pptocuentaspptoinicial SET ingresos = ingresos + ? WHERE cuenta = ? AND vigencia = ?',
                    [CashReceiptLedger::text($credit), (string) $income['cuentapres'], $context->fiscalYear],
                );
                $detail = 'Ingreso '.strtoupper($line->name);
                $this->ledger->voucherLine($context, $account['cuenta'], $account['cc'], $detail, CashReceiptLedger::round(0, 0), CashReceiptLedger::round($credit, 0));
                $this->ledger->voucherLine($context, $context->debitAccount, $account['cc'], $detail, CashReceiptLedger::round($credit, 0), '0');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $year  the `tesoliquidapredial_det` row
     */
    private function concept(PostingContext $context, array $year, string $income, string $concept, string $budgetAccount, string $source): void
    {
        $budget = fn (int|float|string|null $value) => $this->ledger->budgetLine($context, $budgetAccount, CashReceiptLedger::round($value, 0), 'N', $income, $source, $context->budgetSection);
        $vig = (string) $year['vigliquidada'];

        match (true) {
            $this->isCurrentYear && in_array($concept, ['20', '21'], true) => $this->currentPropertyTax($context, $year, $concept, $budget),
            ! $this->isCurrentYear && in_array($concept, ['22', '23'], true) => $this->previousPropertyTax($context, $year, $concept, $budget),
            in_array($concept, ['24', '25'], true) => $this->surcharge($context, $concept, $year['medioambiente'], $budget, 'Ingreso Sobretasa Ambiental', $vig),
            in_array($concept, ['26', '27'], true) => $this->recognized($context, $concept, $year['bomberil'], $budget, 'Reconocimiento de Ingreso Sobretasa Bomberil', 'Reconocimiento de Ingreso Sobretasa Bomberil', 'Ingreso Sobretasa Bomberil', $vig),
            $concept === '31' => $this->earlyPaymentDiscount($context, $year, $concept),
            $concept === '28' => $this->recognized($context, $concept, $year['intpredial'] - $this->interestDiscount($year, 'descuentointpredial'), $budget, 'Reconocimiento de Intereses Predial', 'Reconocimiento de Intereses Predial', 'Intereses Predial', $vig),
            $concept === '30' => $this->recognized(
                $context,
                $concept,
                $year['intbomb'] - $this->interestDiscount($year, 'descuentointbomberil'),
                $budget,
                $this->isCurrentYear ? 'Reconocimiento de Intereses Sobretasa Bomberil' : 'Reconocimiento deIntereses Sobretasa Bomberil',
                'Reconocimiento de Intereses Sobretasa Bomberil',
                'Intereses Sobretasa Bomberil',
                $vig,
            ),
            $concept === '29' => $this->surcharge($context, $concept, $year['intmedioambiente'] - $this->interestDiscount($year, 'descuentointambiental'), $budget, 'Intereses Sobtretasa Ambiental', $vig, 'Reconocimiento de Intereses Sobtretasa Ambiental'),
            $concept === '34' => $this->charge($context, $year, $concept, 'val_alumbrado', $budget, 'Ingreso Impuesto sobre el Servicio de Alumbrado Publico'),
            $concept === '35' => $this->charge($context, $year, $concept, 'cobro_papeleria', $budget, $this->isCurrentYear ? 'Ingreso Impuesto sobre el Servicio de impresion de documentos' : 'Ingreso Impuesto sobre el Servicio de Impresion de documentos'),
            default => null,
        };
    }

    /**
     * Concepts 20/21: the property tax of the year on the screen, credited
     * with its discount and collected without it.
     *
     * @param  array<string, mixed>  $year
     */
    private function currentPropertyTax(PostingContext $context, array $year, string $concept, callable $budget): void
    {
        $credit = $year['predial'] + $year['descuentos'];
        if ($credit > 0) {
            $budget($this->chargesEnvironmentalSurcharge ? CashReceiptLedger::round($year['predial'], 0) - $year['medioambiente'] : CashReceiptLedger::round($year['predial'], 0));
        }

        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            if ($account['debito'] === 'S' && $account['tipocuenta'] === 'N' && $credit > 0) {
                $detail = 'Ingreso Impuesto Predial Vigente '.$year['vigliquidada'];
                $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, $detail, '0', CashReceiptLedger::round($credit, 0));
                $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, $detail, CashReceiptLedger::round(CashReceiptLedger::round($year['predial'], 0), 0), '0');
            }
        }
    }

    /**
     * Concepts 22/23: the property tax of the other years, collected without
     * its discount.
     *
     * @param  array<string, mixed>  $year
     */
    private function previousPropertyTax(PostingContext $context, array $year, string $concept, callable $budget): void
    {
        $credit = $year['predial'];
        if ($credit > 0) {
            $budget($this->chargesEnvironmentalSurcharge ? $year['predial'] - $year['descuentos'] - $year['medioambiente'] : $year['predial'] - $year['descuentos']);
        }

        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            if ($account['debito'] === 'S' && $account['tipocuenta'] === 'N' && $credit > 0) {
                $detail = 'Ingreso Impuesto Predial Otras Vigencias '.$year['vigliquidada'];
                $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, $detail, CashReceiptLedger::round(0, 0), CashReceiptLedger::round($credit, 0));
                $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, $detail, CashReceiptLedger::round($credit - $year['descuentos'], 0), 0);
            }
        }
    }

    /**
     * Concepts 24/25 (environmental surcharge) and 29 (its interest): an
     * account starting with 2 (a liability) is credited and collected; the
     * others are recognized.
     */
    private function surcharge(PostingContext $context, string $concept, int|float|string|null $value, callable $budget, string $label, string $vig, ?string $recognitionLabel = null): void
    {
        $credit = $value;
        if ($credit > 0) {
            $budget($credit);
        }

        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            $debit = 0;
            if (str_starts_with($account['cuenta'], '2')) {
                if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $credit > 0) {
                    $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$label} {$vig}", '0', CashReceiptLedger::round($credit, 0));
                    $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, "{$label} {$vig}", CashReceiptLedger::round($credit, 0), '0');
                }

                continue;
            }
            $recognition = $recognitionLabel ?? 'Reconocimiento de '.$label;
            $this->recognize($context, $account, $costCenter, $credit, $debit, $recognition, $recognition, $label, $vig);
        }
    }

    /**
     * Concepts 26/27 (fire surcharge), 28 (property tax interest) and 30
     * (fire surcharge interest): recognized, then collected.
     */
    private function recognized(PostingContext $context, string $concept, int|float|string|null $value, callable $budget, string $creditLabel, string $recognitionLabel, string $label, string $vig): void
    {
        $credit = $value;
        if ($credit > 0) {
            $budget($credit);
        }

        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            $debit = 0;
            $this->recognize($context, $account, $costCenter, $credit, $debit, $creditLabel, $recognitionLabel, $label, $vig);
        }
    }

    /**
     * Concepts 34 (street lighting) and 35 (printing): what the settlement's
     * discounts row charged for the year, recognized and collected. The debit
     * of the middle line is carried from one account to the next.
     *
     * @param  array<string, mixed>  $year
     */
    private function charge(PostingContext $context, array $year, string $concept, string $column, callable $budget, string $label): void
    {
        $charged = 0;
        foreach ($this->ledger->select("SELECT CAST({$column} AS CHAR) AS valor FROM tesoliquidapredial_desc WHERE id_predial = ? AND vigencia = ? ORDER BY vigencia ASC", [$year['idpredial'], $year['vigliquidada']]) as $row) {
            $charged = $row['valor'];
        }
        if (! ($charged > 0)) {
            return;
        }

        $credit = CashReceiptLedger::round($charged, 0);
        if ($credit > 0) {
            $budget($credit);
        }
        $this->ledger->causationDate($concept, 'PR', $context->date);
        $debit = 0;
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            $recognition = 'Reconocimiento de '.$label;
            $this->recognize($context, $account, $costCenter, $credit, $debit, $recognition, $recognition, $label, (string) $year['vigliquidada']);
        }
    }

    /**
     * Concept 31: the early payment discount, debited.
     *
     * @param  array<string, mixed>  $year
     */
    private function earlyPaymentDiscount(PostingContext $context, array $year, string $concept): void
    {
        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            if ($this->isCurrentYear) {
                $debit = CashReceiptLedger::round($year['descuentos'], 0);
                if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $debit > 0) {
                    $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, 'Descuento Pronto Pago Predial '.$year['vigliquidada'], CashReceiptLedger::round($debit, 0), 0);
                }

                continue;
            }
            if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $year['descuentos'] > 0) {
                $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, 'Descuento Pronto Pago '.$year['vigliquidada'], CashReceiptLedger::round($year['descuentos'], 0), CashReceiptLedger::round(0, 2));
            }
        }
    }

    /**
     * One account of a recognized concept: credited when the account is a
     * credit one; otherwise debited as recognized, credited and collected.
     *
     * @param  array{cuenta: string, cc: string, tipocuenta: string, debito: string, credito: string}  $account
     */
    private function recognize(PostingContext $context, array $account, string $costCenter, int|float|string|null $credit, int|float|string|null &$debit, string $creditLabel, string $recognitionLabel, string $label, string $vig): void
    {
        if ($account['tipocuenta'] !== 'N' || ! ($credit > 0)) {
            return;
        }
        if ($account['credito'] === 'S') {
            $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$creditLabel} {$vig}", '0', CashReceiptLedger::round($credit, 0));

            return;
        }

        $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$recognitionLabel} {$vig}", CashReceiptLedger::round($credit, 0), '0');
        $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$label} {$vig}", CashReceiptLedger::round($debit, 0), CashReceiptLedger::round($credit, 0));
        $debit = $credit;
        $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, "{$label} {$vig}", CashReceiptLedger::round($debit, 0), '0');
    }

    /**
     * An interest discount of the settlement's discounts row for the year,
     * null when there is none.
     *
     * @param  array<string, mixed>  $year
     */
    private function interestDiscount(array $year, string $column): ?string
    {
        $row = $this->ledger->select("SELECT CAST({$column} AS CHAR) AS valor FROM tesoliquidapredial_desc WHERE id_predial = ? AND vigencia = ?", [$year['idpredial'], $year['vigliquidada']])[0] ?? null;

        return $row === null ? null : $row['valor'];
    }

    /**
     * The income the screen showed for the settlement's last year: the
     * appended detail lines take its code and name.
     *
     * @return array{code: string, name: string}
     */
    private function lastIncome(string $settlement, string $fiscalYear): array
    {
        $years = $this->catalog->propertyTaxYears($settlement);
        if ($years === []) {
            return ['code' => '', 'name' => ''];
        }
        $last = $years[array_key_last($years)];

        return $this->catalog->propertyTaxIncomeRow(CashReceiptCatalog::propertyTaxIncome($last['cadastral_code'], CashReceiptCatalog::isSameYear($last['year'], $fiscalYear)));
    }
}
