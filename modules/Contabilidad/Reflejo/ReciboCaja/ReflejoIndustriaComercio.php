<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\ReciboCaja\CashReceiptLedger;

/**
 * The voucher lines of an industry and commerce receipt, as
 * cont-recibocaja-reflejar.php booked them from the declaration
 * (`tesoindustria_det`): sanctions, the tax, signs and boards, the fire
 * surcharge, the advance for the current year and the interest, each
 * credited and collected, then a rounding adjustment up to the installment
 * collected.
 *
 * Kept from the legacy page, on purpose:
 * - the whole declaration is booked once per line of the receipt's detail,
 *   the charge per receipt included, each time with the concepts of that
 *   line's income or of income 04
 *   (`codigo = <line> OR codigo = '04' AND vigencia = ...`);
 * - the descriptions of the credited lines end with a blank (the legacy
 *   page appended a field it never filled) and those of the collected ones
 *   name how it was collected (caja or banco);
 * - the tax of a receipt with no value is booked at zero;
 * - the amounts are written unsigned, and only the cash or bank account of
 *   the receipt counts toward the rounding adjustment, which goes against
 *   the thousands account (`dominios` CUENTA_MILES) with the cost center of
 *   the last line's first account.
 */
final class ReflejoIndustriaComercio
{
    public const string NO_INSTALLMENTS = 'La liquidación de industria y comercio no tiene cuotas: no se puede reflejar el recibo.';

    /** @var list<ComprobanteLine> */
    private array $lines = [];

    private float|int $bankBalance = 0;

    public function __construct(private readonly CashReceiptLedger $ledger)
    {
    }

    /**
     * @throws InvalidComprobanteWrite when the settlement has no installments
     *                             or no value, which stopped the legacy page
     */
    public function post(ReciboReflejado $receipt): ReflejoResult
    {
        $this->lines = [];
        $this->bankBalance = 0;
        $value = $receipt->collectedValue;
        $installments = $this->installments($receipt->settlement);
        if ($receipt->lines === [] || $installments == 0 || ! is_numeric($value)) {
            throw new InvalidComprobanteWrite(self::NO_INSTALLMENTS);
        }

        $flags = $this->ledger->select('SELECT desindustria, desavisos, desbomberil FROM tesoparametros');
        $discountFlags = $flags === [] ? '' : implode('', array_map('strval', $flags[array_key_last($flags)]));
        $debitAccount = $receipt->debitAccount();
        $costCenter = '';

        foreach ($receipt->lines as $line) {
            $amounts = $this->amounts($receipt->settlement, $installments, $discountFlags);
            $costCenter = '';
            $concepts = $this->ledger->select(
                "SELECT concepto FROM tesoingresos_ica_det WHERE codigo = ? OR codigo = '04' AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = ? OR codigo = '04') ORDER BY concepto ASC",
                [$line->code, $line->code],
            );
            foreach ($concepts as $concept) {
                switch ((string) $concept['concepto']) {
                    case '00':
                        if ($amounts['sanctions'] > 0 && $value > 0) {
                            foreach ($this->accounts('00', $receipt->date, normalDebitOnly: true) as $account) {
                                $costCenter = $costCenter == '' ? $account['cc'] : $costCenter;
                                if ($account['tipocuenta'] === 'N' && $account['debito'] === 'S') {
                                    $this->creditAndCollect($receipt, $account, $debitAccount, $amounts['sanctions'], 'Sanciones ICA ');
                                }
                            }
                        }
                        break;
                    case '04':
                        if ($amounts['tax'] > 0 || $value >= 0) {
                            foreach ($this->accounts('04', $receipt->date, normalDebitOnly: true) as $account) {
                                if ($value == 0) {
                                    $amounts['tax'] = 0;
                                }
                                $costCenter = $costCenter == '' ? $account['cc'] : $costCenter;
                                $this->creditAndCollect($receipt, $account, $debitAccount, $amounts['tax'], 'Industria y Comercio ');
                            }
                        }
                        break;
                    case '05':
                        if ($amounts['signs'] > 0 && $value > 0) {
                            foreach ($this->accounts('05', $receipt->date) as $account) {
                                $costCenter = $costCenter == '' ? $account['cc'] : $costCenter;
                                if ($account['tipocuenta'] === 'N' && $account['debito'] === 'S') {
                                    $this->creditAndCollect($receipt, $account, $debitAccount, $amounts['signs'], 'Avisos y Tableros ');
                                }
                            }
                        }
                        break;
                    case '06':
                        if ($amounts['fire'] > 0 && $value > 0) {
                            foreach ($this->accounts('06', $receipt->date) as $account) {
                                $costCenter = $costCenter == '' ? $account['cc'] : $costCenter;
                                if ($account['tipocuenta'] === 'N' && $account['debito'] === 'S') {
                                    $this->creditAndCollect($receipt, $account, $debitAccount, $amounts['fire'], 'Bomberil ');
                                }
                            }
                        }
                        break;
                    case 'P12':
                        if ($amounts['advance'] > 0 && $value > 0) {
                            foreach ($this->accounts('P12', $receipt->date) as $account) {
                                if ($account['tipocuenta'] === 'N' && $account['debito'] === 'S') {
                                    $this->creditAndCollect($receipt, $account, $debitAccount, $amounts['advance'], 'Anticipo vigencia Actual ');
                                }
                            }
                        }
                        break;
                    case 'P16':
                        if ($amounts['tax_interest'] > 0 && $value > 0) {
                            foreach ($this->accounts('P16', $receipt->date, debitOnly: true) as $account) {
                                if ($account['tipocuenta'] === 'N') {
                                    $interest = $amounts['tax_interest'];
                                    $this->add($receipt, $account['cuenta'], $account['cc'], 'Intereses Industria y Comercio ', 0, abs($interest));
                                    $this->add($receipt, $debitAccount, $account['cc'], 'Intereses Industria y Comercio ', abs($interest), 0);
                                    if ($receipt->roundingAccount == $debitAccount) {
                                        $this->bankBalance = $this->bankBalance + ($interest - 0);
                                    }
                                }
                            }
                        }
                        break;
                }
            }
        }

        $difference = ($value / $installments) - $this->bankBalance;
        if ($difference != 0) {
            $rows = $this->ledger->select("SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_MILES'");
            $thousandsAccount = $rows === [] ? '' : (string) $rows[array_key_last($rows)]['valor_inicial'];
            $adjustment = abs($difference);
            [$bankDebit, $bankCredit] = $difference > 0 ? [$adjustment, 0] : [0, $adjustment];
            $this->add($receipt, $receipt->roundingAccount, $costCenter, 'AJUSTE DE REDONDEO', $bankDebit, $bankCredit, '0');
            $this->add($receipt, $thousandsAccount, $costCenter, 'AJUSTE DE REDONDEO', $bankCredit, $bankDebit, '0');
        }

        return new ReflejoResult($this->lines);
    }

    /**
     * The installments of the settlement (its first row's), as a number;
     * zero when there is none.
     */
    private function installments(string $settlement): int|float
    {
        $row = $this->ledger->select('SELECT CAST(ncuotas AS CHAR) AS ncuotas FROM tesoindustria WHERE id_industria = ?', [$settlement])[0] ?? null;

        return $this->number($row['ncuotas'] ?? null);
    }

    /**
     * What the declaration leaves to collect per concept, one installment
     * of it, worked out as the legacy page did: the advances and
     * withholdings off the tax, then what is left over off the sanctions,
     * the signs and boards and the fire surcharge, in that order.
     *
     * @return array{tax: int|float, sanctions: int|float, signs: int|float, fire: int|float, advance: int|float, tax_interest: int|float}
     */
    private function amounts(string $settlement, int|float $installments, string $discountFlags): array
    {
        $row = $this->ledger->select(
            'SELECT CAST(industria AS CHAR) AS industria, CAST(avisos AS CHAR) AS avisos, CAST(bomberil AS CHAR) AS bomberil, CAST(retenciones AS CHAR) AS retenciones,
                    CAST(sanciones AS CHAR) AS sanciones, CAST(antivigant AS CHAR) AS antivigant, CAST(antivigact AS CHAR) AS antivigact, CAST(vadescuento AS CHAR) AS vadescuento,
                    CAST(formulario_id22 AS CHAR) AS industria22, CAST(formulario_id26 AS CHAR) AS exoneracion, CAST(formulario_id28 AS CHAR) AS autoretencion,
                    CAST(formulario_id32 AS CHAR) AS saldofavor, CAST(formulario_id36 AS CHAR) AS descuento, CAST(formulario_id36a AS CHAR) AS descuentoindustria,
                    CAST(formulario_id36b AS CHAR) AS descuentoavisos, CAST(formulario_id36c AS CHAR) AS descuentobomberil, CAST(formulario_id37 AS CHAR) AS intereses,
                    CAST(formulario_id37a AS CHAR) AS interesesindustria, CAST(formulario_id37b AS CHAR) AS interesesavisos, CAST(formulario_id37c AS CHAR) AS interesesbomberil,
                    CAST(formulario_id39 AS CHAR) AS industria39
               FROM tesoindustria_det WHERE id_industria = ?',
            [$settlement],
        )[0] ?? [];
        $value = fn (string $column): int|float => $this->number($row[$column] ?? null);

        $industry = $value('industria') + $value('industria22') + $value('industria39');
        $signs = $value('avisos');
        $fire = $value('bomberil');
        $balanceInFavor = $value('saldofavor');
        $signsInterest = $value('interesesavisos');
        $fireInterest = $value('interesesbomberil');

        $taxInterest = 0;
        if ((float) $value('intereses') > 0) {
            $taxInterest = ((float) $value('interesesindustria') + (float) $signsInterest + (float) $fireInterest) > 0
                ? (float) $value('interesesindustria') / $installments
                : (float) $value('intereses') / $installments;
        }

        $industryDiscount = $signsDiscount = $fireDiscount = 0;
        if ($value('descuento') > 0 || $value('vadescuento') > 0) {
            if (($value('descuentoindustria') + $value('descuentoavisos') + $value('descuentobomberil')) > 0) {
                $industryDiscount = $value('descuentoindustria');
                $signsDiscount = $value('descuentoavisos');
                $fireDiscount = $value('descuentobomberil');
            } else {
                $industryDiscount = substr($discountFlags, -3, 1) === 'S' ? ($value('industria') + $value('industria39')) * ($value('vadescuento') / 100) : 0;
                $signsDiscount = substr($discountFlags, -2, 1) === 'S' ? $signs * ($value('vadescuento') / 100) : 0;
                $fireDiscount = str_ends_with($discountFlags, 'S') ? $fire * ($value('vadescuento') / 100) : 0;
            }
        }

        $advance = $value('antivigact') - $value('retenciones') - $value('antivigant') - $balanceInFavor - $value('exoneracion') - $value('autoretencion');
        $tax = $advance < 0 ? $industry - $industryDiscount + $advance : $industry - $industryDiscount;
        if ($tax < 0) {
            $sanctions = $value('sanciones') + $tax;
            $tax = 0;
        } else {
            $sanctions = $value('sanciones');
        }
        if ($sanctions < 0) {
            $signsTotal = $signs + $signsInterest - $signsDiscount + $sanctions;
            $sanctions = 0;
        } else {
            $signsTotal = $signs + $signsInterest - $signsDiscount;
        }
        if ($signsTotal < 0) {
            $fireTotal = $fire + $fireInterest - $fireDiscount + $signsTotal;
            $signsTotal = 0;
        } else {
            $fireTotal = $fire + $fireInterest - $fireDiscount;
        }

        if ($installments > 1) {
            $tax = $tax / $installments;
            $sanctions = $sanctions / $installments;
            $fireTotal = $fireTotal / $installments;
            $signsTotal = $signsTotal / $installments;
        }

        return ['tax' => $tax, 'sanctions' => $sanctions, 'signs' => $signsTotal, 'fire' => $fireTotal, 'advance' => $advance, 'tax_interest' => $taxInterest];
    }

    /**
     * The concept's accounts at its latest parametrization on or before
     * the receipt's date (type C), with the filters the legacy page used
     * for each concept.
     *
     * @return list<array{cuenta: string, cc: string, tipocuenta: string, debito: string}>
     */
    private function accounts(string $concept, string $date, bool $normalDebitOnly = false, bool $debitOnly = false): array
    {
        $filters = "estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C'";
        if ($normalDebitOnly) {
            $filters .= " AND tipocuenta = 'N' AND debito = 'S'";
        } elseif ($debitOnly) {
            $filters .= " AND debito = 'S'";
        }

        return array_map(fn (array $row): array => [
            'cuenta' => (string) $row['cuenta'],
            'cc' => (string) $row['cc'],
            'tipocuenta' => (string) $row['tipocuenta'],
            'debito' => (string) $row['debito'],
        ], $this->ledger->select(
            "SELECT cuenta, cc, tipocuenta, debito FROM conceptoscontables_det
              WHERE {$filters} AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE {$filters} AND fechainicial <= ?)",
            [$concept, $concept, $date],
        ));
    }

    /**
     * The concept's account credited and the cash or bank account debited
     * with the amount, unsigned; the receipt's own account counts toward
     * the rounding adjustment with its sign.
     *
     * @param  array{cuenta: string, cc: string, tipocuenta: string, debito: string}  $account
     */
    private function creditAndCollect(ReciboReflejado $receipt, array $account, string $debitAccount, int|float $amount, string $label): void
    {
        $this->add($receipt, $account['cuenta'], $account['cc'], $label, 0, abs($amount));
        if ($receipt->roundingAccount == $account['cuenta']) {
            $this->bankBalance = $this->bankBalance + (0 - $amount);
        }
        $this->add($receipt, $debitAccount, $account['cc'], rtrim($label).' '.$receipt->mode, abs($amount), 0);
        if ($receipt->roundingAccount == $debitAccount) {
            $this->bankBalance = $this->bankBalance + ($amount - 0);
        }
    }

    private function add(ReciboReflejado $receipt, string $account, string $costCenter, string $detail, int|float $debit, int|float $credit, string $cheque = ''): void
    {
        $this->lines[] = ComprobanteLine::of($account, $receipt->thirdParty, $costCenter, $detail, (float) $debit, (float) $credit, $cheque === '' ? [] : ['cheque' => $cheque]);
    }

    private function number(mixed $value): int|float
    {
        return CashReceiptLedger::number($value === null ? null : (string) $value);
    }
}
