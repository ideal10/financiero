<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * The voucher and budget lines of an industry and commerce receipt, as
 * teso-recibocaja.php wrote them after the receipt's header: for each line
 * of the receipt, the declaration's amounts (`tesoindustria_det`) split into
 * fines, the tax, signs, the fire surcharge, the advance and the interest,
 * each credited to its concept's account and collected, then its budget
 * lines and a rounding adjustment.
 *
 * Kept from the legacy screen, on purpose:
 * - every line of the receipt is posted with the whole declaration, so the
 *   charge per receipt, when there is one, posts it again;
 * - the discounts read the treasury parameters' discount flags from a query
 *   that does not return them, so only the declaration's own discounts
 *   (formulario_id36a..c) are taken off;
 * - the amounts are divided by the installments, but the advance is not;
 * - fines are credited even when negative, the other concepts by their
 *   absolute value;
 * - the descriptions name no year (the screen read a field it did not have)
 *   and the cash or bank lines say how it was collected (caja or banco);
 * - the budget lines take the fines and the fire surcharge before the
 *   cascade of negative balances, and, without a budget parametrization,
 *   unrounded amounts and section 16;
 * - the rounding adjustment compares the installment with every cash or bank
 *   line posted so far, also those of the previous lines, and goes to the
 *   bank account of the number on the screen, empty for cash.
 */
final class ContabilizacionIndustriaComercio
{
    /** Every line of the voucher carries this cost center: the legacy screen set it and never changed it. */
    private const string COST_CENTER = '01';

    public function __construct(private readonly ReciboCajaQueries $ledger)
    {
    }

    /**
     * @param  list<CashReceiptLine>  $lines
     * @param  string  $settlementValue  the settlement's value (Valor), the whole tax
     */
    public function post(ContabilizacionContext $context, string $settlement, array $lines, string $settlementValue, string $bankAccountNumber): void
    {
        $collected = 0;
        foreach ($lines as $line) {
            $installments = $this->ledger->select('SELECT ncuotas FROM tesoindustria WHERE id_industria = ?', [$settlement])[0]['ncuotas'] ?? null;
            $amounts = $this->amounts($settlement, $installments);

            $bankAccount = (string) ($this->ledger->select("SELECT cuenta FROM tesobancosctas WHERE ncuentaban = ? AND estado = 'S'", [$bankAccountNumber])[0]['cuenta'] ?? '');
            $concepts = $this->ledger->select(
                "SELECT concepto, cuentapres, fuente FROM tesoingresos_ica_det
                  WHERE (codigo = ? OR codigo = '04') AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = ? OR codigo = '04')
                  ORDER BY concepto",
                [$line->code, $line->code],
            );
            foreach ($concepts as $concept) {
                $collected += $this->concept($context, (string) $concept['concepto'], $amounts, $settlementValue);
            }

            $this->budget($context, $line->code, $amounts);
            $collected = $this->roundingAdjustment($context, $settlementValue, $installments, $collected, $bankAccount);
        }
    }

    /**
     * The declaration's amounts for one installment, cascading a negative
     * balance from the advance into the tax, the fines, the signs and the
     * fire surcharge.
     *
     * @return array<string, int|float|string|null>
     */
    private function amounts(string $settlement, int|string|null $installments): array
    {
        $row = $this->ledger->select(
            'SELECT CAST(industria AS CHAR) AS industria, CAST(avisos AS CHAR) AS avisos, CAST(bomberil AS CHAR) AS bomberil, CAST(retenciones AS CHAR) AS retenciones,
                    CAST(sanciones AS CHAR) AS sanciones, CAST(antivigant AS CHAR) AS antivigant, CAST(antivigact AS CHAR) AS antivigact, CAST(vadescuento AS CHAR) AS vadescuento,
                    CAST(formulario_id26 AS CHAR) AS exoneracion, CAST(formulario_id28 AS CHAR) AS autoretencion, CAST(formulario_id32 AS CHAR) AS saldofavor,
                    CAST(formulario_id36 AS CHAR) AS descuento, CAST(formulario_id36a AS CHAR) AS descuentoindustria, CAST(formulario_id36b AS CHAR) AS descuentoavisos,
                    CAST(formulario_id36c AS CHAR) AS descuentobomberil, CAST(formulario_id37 AS CHAR) AS intereses, CAST(formulario_id37a AS CHAR) AS interesesindustria,
                    CAST(formulario_id37b AS CHAR) AS interesesavisos, CAST(formulario_id37c AS CHAR) AS interesesbomberil, CAST(formulario_id39 AS CHAR) AS industria39
               FROM tesoindustria_det WHERE id_industria = ?',
            [$settlement],
        )[0] ?? [];
        $value = fn (string $key): ?string => $row[$key] ?? null;

        $industryTax = (float) $value('industria') + (float) $value('industria39');
        $signsInterest = $value('interesesavisos');
        $fireInterest = $value('interesesbomberil');

        $taxInterest = null;
        if ((float) $value('intereses') > 0) {
            $allInterest = (float) $value('interesesindustria') + (float) $signsInterest + (float) $fireInterest;
            $taxInterest = $allInterest > 0 ? (float) $value('interesesindustria') : (float) $value('intereses');
        }

        $taxDiscount = $signsDiscount = $fireDiscount = 0;
        if ($value('descuento') > 0 || $value('vadescuento') > 0) {
            if (($value('descuentoindustria') + $value('descuentoavisos') + $value('descuentobomberil')) > 0) {
                $taxDiscount = $value('descuentoindustria');
                $signsDiscount = $value('descuentoavisos');
                $fireDiscount = $value('descuentobomberil');
            }
        }

        $advance = $value('antivigact') - $value('retenciones') - $value('antivigant') - $value('saldofavor') - $value('exoneracion') - $value('autoretencion');
        $tax = $advance < 0 ? $industryTax - $taxDiscount + $advance : $industryTax - $taxDiscount;
        $fines = $tax < 0 ? $value('sanciones') + $tax : $value('sanciones');
        $signs = $fines < 0 ? $value('avisos') + $signsInterest - $signsDiscount + $fines : $value('avisos') + $signsInterest - $signsDiscount;
        $fire = $signs < 0 ? $value('bomberil') + $fireInterest - $fireDiscount + $signs : $value('bomberil') + $fireInterest - $fireDiscount;

        if ($installments > 1) {
            $tax = $tax / $installments;
            $fines = $fines / $installments;
            $fire = $fire / $installments;
            $signs = $signs / $installments;
        }

        return [
            'fines' => $fines,
            'tax' => $tax,
            'signs' => $signs,
            'fire' => $fire,
            'advance' => $advance,
            'tax_interest' => $taxInterest,
            'signs_interest' => $signsInterest,
            'fire_interest' => $fireInterest,
            'raw_fines' => $value('sanciones'),
            'raw_fire' => $value('bomberil'),
        ];
    }

    /**
     * One concept of the income: its credit and its cash or bank debit.
     *
     * @param  array<string, int|float|string|null>  $amounts  by reference: a settlement of value 0 zeroes the tax
     * @return int|float what was debited to the cash or bank account
     */
    private function concept(ContabilizacionContext $context, string $concept, array &$amounts, string $settlementValue): int|float
    {
        $collected = 0;
        $accounts = fn (string $extra = ''): array => $this->ledger->select(
            "SELECT cuenta, tipocuenta, debito FROM conceptoscontables_det
              WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C'{$extra}
                AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C'{$extra} AND fechainicial <= ?)",
            [$concept, $concept, $context->date],
        );

        switch ($concept) {
            case '00':
                if ($amounts['fines'] > 0 || $settlementValue > 0) {
                    foreach ($accounts(" AND tipocuenta = 'N' AND debito = 'S'") as $account) {
                        $this->ledger->voucherLine($context, (string) $account['cuenta'], self::COST_CENTER, 'Sanciones ICA ', '0', $amounts['fines']);
                        $this->ledger->voucherLine($context, $context->debitAccount, self::COST_CENTER, 'Sanciones ICA '.$context->mode, $amounts['fines'], '0');
                        $collected += $amounts['fines'] - 0;
                    }
                }
                break;
            case '04':
                if ($amounts['tax'] > 0 || $settlementValue >= 0) {
                    if ($settlementValue == 0) {
                        $amounts['tax'] = 0;
                    }
                    foreach ($accounts() as $account) {
                        if ($account['tipocuenta'] === 'N' && $account['debito'] === 'S') {
                            $this->ledger->voucherLine($context, (string) $account['cuenta'], self::COST_CENTER, 'Industria y Comercio ', 0, $amounts['tax']);
                            $this->ledger->voucherLine($context, $context->debitAccount, self::COST_CENTER, 'Industria y Comercio '.$context->mode, $amounts['tax'], '0');
                            $collected += $amounts['tax'] - 0;
                        }
                    }
                }
                break;
            case '05':
                $collected += $this->absoluteConcept($context, $accounts(), $amounts['signs'], $settlementValue, 'S', 'Avisos y Tableros ', 'Avisos y Tableros '.$context->mode);
                break;
            case '06':
                $collected += $this->absoluteConcept($context, $accounts(), $amounts['fire'], $settlementValue, 'S', 'Bomberil ', 'Bomberil '.$context->mode);
                break;
            case 'P12':
                $collected += $this->absoluteConcept($context, $accounts(), $amounts['advance'], $settlementValue, 'N', 'Anticipo vigencia Actual ', 'Anticipo vigencia Actual '.$context->mode);
                break;
            case 'P16':
                if ($amounts['tax_interest'] > 0 && $settlementValue > 0) {
                    foreach ($accounts(" AND debito = 'S'") as $account) {
                        if ($account['tipocuenta'] === 'N') {
                            $value = ReciboCajaQueries::abs($amounts['tax_interest']);
                            $this->ledger->voucherLine($context, (string) $account['cuenta'], self::COST_CENTER, 'Intereses Industria y Comercio ', '0', $value);
                            $this->ledger->voucherLine($context, $context->debitAccount, self::COST_CENTER, 'Intereses Industria y Comercio ', $value, '0');
                            $collected += $amounts['tax_interest'] - 0;
                        }
                    }
                }
                break;
        }

        return $collected;
    }

    /**
     * Signs (05), the fire surcharge (06) and the advance (P12): posted when
     * positive and the settlement has a value, by their absolute value, to
     * the accounts whose debit flag is $debitFlag.
     *
     * @param  list<array<string, mixed>>  $accounts
     */
    private function absoluteConcept(ContabilizacionContext $context, array $accounts, int|float|string|null $amount, string $settlementValue, string $debitFlag, string $creditLabel, string $debitLabel): int|float
    {
        $collected = 0;
        if (! ($amount > 0 && $settlementValue > 0)) {
            return $collected;
        }
        foreach ($accounts as $account) {
            if ($account['tipocuenta'] === 'N' && $account['debito'] === $debitFlag) {
                $value = ReciboCajaQueries::abs($amount);
                $this->ledger->voucherLine($context, (string) $account['cuenta'], self::COST_CENTER, $creditLabel, '0', $value);
                $this->ledger->voucherLine($context, $context->debitAccount, self::COST_CENTER, $debitLabel, $value, '0');
                $collected += $amount - 0;
            }
        }

        return $collected;
    }

    /**
     * The budget lines of the income: by its budget parametrization
     * (`tesoingresos_ica_presupuesto`, a percentage of each amount, rounded)
     * or, without one, by its concepts, with the source of the initial
     * budget and section 16.
     *
     * @param  array<string, int|float|string|null>  $amounts
     */
    private function budget(ContabilizacionContext $context, string $income, array $amounts): void
    {
        $byConcept = [
            '00' => $amounts['raw_fines'],
            '04' => $amounts['tax'],
            '05' => $amounts['signs'],
            '06' => $amounts['raw_fire'],
            'P04' => $amounts['fire_interest'],
            'P16' => $amounts['tax_interest'],
            'P17' => $amounts['signs_interest'],
        ];

        $rows = $this->ledger->select(
            'SELECT * FROM tesoingresos_ica_presupuesto WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_presupuesto WHERE codigo = ?) ORDER BY concepto ASC',
            [$income, $income],
        );
        foreach ($rows as $row) {
            $concept = (string) $row['concepto'];
            if (! array_key_exists($concept, $byConcept)) {
                continue;
            }
            $value = ReciboCajaQueries::round($byConcept[$concept] * $row['porcentaje'] / 100, 0);
            if ($value > 0) {
                $this->ledger->budgetLine($context, (string) $row['cuentapres'], $value, '', $concept, (string) $row['fuente'], (string) $row['seccion_presupuestal']);
            }
        }
        if ($rows !== []) {
            return;
        }

        $concepts = $this->ledger->select(
            'SELECT concepto, cuentapres FROM tesoingresos_ica_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = ?) ORDER BY concepto',
            [$income, $income],
        );
        foreach ($concepts as $row) {
            $concept = (string) $row['concepto'];
            if (! array_key_exists($concept, $byConcept) || ! ($byConcept[$concept] > 0)) {
                continue;
            }
            $source = (string) ($this->ledger->select('SELECT fuente FROM ccpetinicialing WHERE cuenta = ? AND vigencia = ?', [(string) $row['cuentapres'], $context->fiscalYear])[0]['fuente'] ?? '');
            $this->ledger->budgetLine($context, (string) $row['cuentapres'], $byConcept[$concept], '', $concept, $source, '16');
        }
    }

    /**
     * The difference between the installment and what was debited to the
     * cash or bank account, between the bank account of the number on the
     * screen and the rounding account (`dominios` CUENTA_MILES).
     *
     * @return int|float what was debited so far, which the next line carries on
     */
    private function roundingAdjustment(ContabilizacionContext $context, string $settlementValue, int|string|null $installments, int|float $collected, string $bankAccount): int|float
    {
        $difference = ($settlementValue / $installments) - $collected;
        if ($difference == 0) {
            return $collected;
        }

        $roundingRows = $this->ledger->select("SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_MILES'");
        $roundingAccount = $roundingRows === [] ? '' : (string) $roundingRows[array_key_last($roundingRows)]['valor_inicial'];
        $absolute = abs($difference);
        if ($difference > 0) {
            $this->ledger->voucherLine($context, $bankAccount, self::COST_CENTER, 'AJUSTE DE REDONDEO', $absolute, '0', '0');
            $this->ledger->voucherLine($context, $roundingAccount, self::COST_CENTER, 'AJUSTE DE REDONDEO', '0', $absolute, '0');
        } else {
            $this->ledger->voucherLine($context, $bankAccount, self::COST_CENTER, 'AJUSTE DE REDONDEO', '0', $absolute, '0');
            $this->ledger->voucherLine($context, $roundingAccount, self::COST_CENTER, 'AJUSTE DE REDONDEO', $absolute, '0', '0');
        }

        return $collected;
    }
}
