<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;

/**
 * The voucher and budget lines of a property tax receipt, as
 * teso-recibocaja.php wrote them after the receipt's header: the charge per
 * receipt, then, for each active year of the settlement, every concept of
 * the year's income (01/03 for the year on the screen, 02/04 for the others)
 * at its latest version.
 *
 * Kept from the legacy screen, on purpose:
 * - after each year on the screen it appends a detail line with the income
 *   of the settlement's last year and the year's total, so the receipt's
 *   detail repeats that year;
 * - the property tax's budget line takes the environmental surcharge off
 *   only when it is collected with the tax;
 * - the accounts are those of the latest parametrization dated strictly
 *   before the receipt, and a concept with none keeps the previous concept's
 *   date;
 * - descriptions are written as the legacy screen wrote them, typos
 *   included ("Sobtretasa", "Reconocimiento deIntereses").
 *
 * What changed: the property tax of every year is credited with its discount
 * and collected without it (`predial` is already net; the legacy screen took
 * the discount off again in the other years), and a receipt whose voucher
 * would leave part of the settlement out is refused.
 */
final class ContabilizacionPredial
{
    private bool $isCurrentYear = true;

    public function __construct(
        private readonly ReciboCajaQueries $ledger,
        private readonly ReciboCajaCatalog $catalog,
        private readonly bool $chargesEnvironmentalSurcharge,
    ) {
    }

    /**
     * @param  list<ReciboCajaLine>  $lines  the receipt's lines as the screen listed them
     * @return list<ReciboCajaLine> the lines appended to the receipt's detail
     *
     * @throws InvalidReciboCaja when a component has no accounting account, or the cash or bank account is not debited the settlement's total
     */
    public function post(ContabilizacionContext $context, string $settlement, CobroRecibo $fee, array $lines): array
    {
        $missing = [];
        if ($fee->applies) {
            foreach ($lines as $line) {
                if ($line->code === $fee->incomeCode) {
                    $isBooked = $this->books(fn () => $this->feeLine($context, $line));
                    if (! $isBooked && $line->value > 0) {
                        $missing[] = "cobro por recibo (ingreso {$line->code})";
                    }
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
            $this->isCurrentYear = ReciboCajaCatalog::isSameYear((string) $year['vigliquidada'], $context->fiscalYear);

            $income = ReciboCajaCatalog::propertyTaxIncome($cadastralCode, $this->isCurrentYear);
            $concepts = $this->ledger->select(
                'SELECT * FROM tesoingresos_predial_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?) GROUP BY concepto ORDER BY concepto ASC',
                [$income, $income],
            );
            $booked = [];
            foreach ($concepts as $concept) {
                $code = (string) $concept['concepto'];
                if ($this->books(fn () => $this->concept($context, $year, $income, $code, (string) $concept['cuentapres'], (string) $concept['fuente']))) {
                    $booked[ContabilizacionReciboCaja::AMOUNT_BY_CONCEPT[$code]] = true;
                }
            }
            foreach (array_diff_key(array_filter($this->components($year), static fn (int|float $value): bool => $value > 0), $booked) as $component => $value) {
                $missing[] = "{$year['vigliquidada']}: ".ContabilizacionReciboCaja::AMOUNT_LABELS[$component]." (ingreso predial {$income})";
            }

            if ($this->isCurrentYear) {
                $appended[] = new ReciboCajaLine($lastIncome['code'], $lastIncome['name'].' '.$year['vigliquidada'], (string) $year['totaliquidavig']);
            }
        }

        if ($missing !== []) {
            throw new InvalidReciboCaja('Faltan cuentas contables para recaudar esta liquidación: '.implode('; ', $missing).'. Revise la programación contable de esos conceptos.');
        }
        $this->assertCollected($context->debitAccount, $lines);

        return $appended;
    }

    /** Whether posting a concept added lines to the voucher. */
    private function books(callable $post): bool
    {
        $before = count($this->ledger->voucherLines());
        $post();

        return count($this->ledger->voucherLines()) > $before;
    }

    /**
     * What each concept of the year has to post, with the names of
     * ContabilizacionReciboCaja::AMOUNT_BY_CONCEPT.
     *
     * @param  array<string, mixed>  $year
     * @return array<string, int|float>
     */
    private function components(array $year): array
    {
        $amount = static fn (?string $value): int|float => ReciboCajaQueries::number($value);

        return [
            'property' => $amount($year['predial']) + $amount($year['descuentos']),
            'property_incentive_discount' => $amount($year['descuentos']),
            'property_interest' => $amount($year['intpredial']) - $amount($this->yearCharge($year, 'descuentointpredial')),
            'fire_department' => $amount($year['bomberil']),
            'fire_department_interest' => $amount($year['intbomb']) - $amount($this->yearCharge($year, 'descuentointbomberil')),
            'environmental' => $amount($year['medioambiente']),
            'environmental_interest' => $amount($year['intmedioambiente']) - $amount($this->yearCharge($year, 'descuentointambiental')),
            'street_lighting' => $amount($this->yearCharge($year, 'val_alumbrado')),
            'administrative_charge' => $amount($this->yearCharge($year, 'cobro_papeleria')),
        ];
    }

    /**
     * What enters the cash or bank account is what the settlement collects:
     * a concept with two accounts, or a year whose parts are not its total,
     * balances and still collects something else.
     *
     * @param  list<ReciboCajaLine>  $lines
     *
     * @throws InvalidReciboCaja
     */
    private function assertCollected(string $debitAccount, array $lines): void
    {
        $collected = $total = 0;
        foreach ($this->ledger->voucherLines() as $line) {
            if ($line->account === $debitAccount) {
                $collected += Cents::nearest($line->debit) - Cents::nearest($line->credit);
            }
        }
        foreach ($lines as $line) {
            $total += Cents::nearest($line->value);
        }
        if ($collected !== $total) {
            throw new InvalidReciboCaja(
                'El comprobante lleva a la caja o al banco $'.number_format($collected / 100, 2).' y el recibo es de $'.number_format($total / 100, 2)
                .'. Revise que los valores de la liquidación sumen su total y que ningún concepto tenga más de una cuenta por cobrar.',
            );
        }
    }

    /**
     * The charge per receipt: credited to its income's accounts (type C)
     * and added to the income's initial budget, as the legacy screen did.
     */
    private function feeLine(ContabilizacionContext $context, ReciboCajaLine $line): void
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
                    [ReciboCajaQueries::text($credit), (string) $income['cuentapres'], $context->fiscalYear],
                );
                $detail = 'Ingreso '.strtoupper($line->name);
                $this->ledger->voucherLine($context, $account['cuenta'], $account['cc'], $detail, ReciboCajaQueries::round(0, 0), ReciboCajaQueries::round($credit, 0));
                $this->ledger->voucherLine($context, $context->debitAccount, $account['cc'], $detail, ReciboCajaQueries::round($credit, 0), '0');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $year  the `tesoliquidapredial_det` row
     */
    private function concept(ContabilizacionContext $context, array $year, string $income, string $concept, string $budgetAccount, string $source): void
    {
        $budget = fn (int|float|string|null $value) => $this->ledger->budgetLine($context, $budgetAccount, ReciboCajaQueries::round($value, 0), 'N', $income, $source, $context->budgetSection);
        $vig = (string) $year['vigliquidada'];

        match (true) {
            $this->isCurrentYear && in_array($concept, ['20', '21'], true) => $this->propertyTax($context, $year, $concept, $budget, 'Ingreso Impuesto Predial Vigente'),
            ! $this->isCurrentYear && in_array($concept, ['22', '23'], true) => $this->propertyTax($context, $year, $concept, $budget, 'Ingreso Impuesto Predial Otras Vigencias'),
            in_array($concept, ['24', '25'], true) => $this->surcharge($context, $concept, $year['medioambiente'], $budget, 'Ingreso Sobretasa Ambiental', $vig),
            in_array($concept, ['26', '27'], true) => $this->recognized($context, $concept, $year['bomberil'], $budget, 'Reconocimiento de Ingreso Sobretasa Bomberil', 'Reconocimiento de Ingreso Sobretasa Bomberil', 'Ingreso Sobretasa Bomberil', $vig),
            $concept === '31' => $this->earlyPaymentDiscount($context, $year, $concept),
            $concept === '28' => $this->recognized($context, $concept, $year['intpredial'] - $this->yearCharge($year, 'descuentointpredial'), $budget, 'Reconocimiento de Intereses Predial', 'Reconocimiento de Intereses Predial', 'Intereses Predial', $vig),
            $concept === '30' => $this->recognized(
                $context,
                $concept,
                $year['intbomb'] - $this->yearCharge($year, 'descuentointbomberil'),
                $budget,
                $this->isCurrentYear ? 'Reconocimiento de Intereses Sobretasa Bomberil' : 'Reconocimiento deIntereses Sobretasa Bomberil',
                'Reconocimiento de Intereses Sobretasa Bomberil',
                'Intereses Sobretasa Bomberil',
                $vig,
            ),
            $concept === '29' => $this->surcharge($context, $concept, $year['intmedioambiente'] - $this->yearCharge($year, 'descuentointambiental'), $budget, 'Intereses Sobtretasa Ambiental', $vig, 'Reconocimiento de Intereses Sobtretasa Ambiental'),
            $concept === '34' => $this->charge($context, $year, $concept, 'val_alumbrado', $budget, 'Ingreso Impuesto sobre el Servicio de Alumbrado Publico'),
            $concept === '35' => $this->charge($context, $year, $concept, 'cobro_papeleria', $budget, $this->isCurrentYear ? 'Ingreso Impuesto sobre el Servicio de impresion de documentos' : 'Ingreso Impuesto sobre el Servicio de Impresion de documentos'),
            default => null,
        };
    }

    /**
     * Concepts 20/21 (the year on the screen) and 22/23 (the others): the
     * property tax, credited with its discount and collected without it.
     *
     * @param  array<string, mixed>  $year
     */
    private function propertyTax(ContabilizacionContext $context, array $year, string $concept, callable $budget, string $label): void
    {
        $collected = ReciboCajaQueries::round($year['predial'], 0);
        $credit = $year['predial'] + $year['descuentos'];
        if ($credit > 0) {
            $budget($this->chargesEnvironmentalSurcharge ? $collected - $year['medioambiente'] : $collected);
        }

        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            if ($account['debito'] === 'S' && $account['tipocuenta'] === 'N' && $credit > 0) {
                $detail = "{$label} {$year['vigliquidada']}";
                $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, $detail, '0', ReciboCajaQueries::round($credit, 0));
                $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, $detail, $collected, '0');
            }
        }
    }

    /**
     * Concepts 24/25 (environmental surcharge) and 29 (its interest): an
     * account starting with 2 (a liability) is credited and collected; the
     * others are recognized.
     */
    private function surcharge(ContabilizacionContext $context, string $concept, int|float|string|null $value, callable $budget, string $label, string $vig, ?string $recognitionLabel = null): void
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
                    $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$label} {$vig}", '0', ReciboCajaQueries::round($credit, 0));
                    $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, "{$label} {$vig}", ReciboCajaQueries::round($credit, 0), '0');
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
    private function recognized(ContabilizacionContext $context, string $concept, int|float|string|null $value, callable $budget, string $creditLabel, string $recognitionLabel, string $label, string $vig): void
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
    private function charge(ContabilizacionContext $context, array $year, string $concept, string $column, callable $budget, string $label): void
    {
        $charged = $this->yearCharge($year, $column) ?? 0;
        if (! ($charged > 0)) {
            return;
        }

        $credit = ReciboCajaQueries::round($charged, 0);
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
    private function earlyPaymentDiscount(ContabilizacionContext $context, array $year, string $concept): void
    {
        $this->ledger->causationDate($concept, 'PR', $context->date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = str_pad($account['cc'], 2, '0', STR_PAD_LEFT);
            if ($this->isCurrentYear) {
                $debit = ReciboCajaQueries::round($year['descuentos'], 0);
                if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $debit > 0) {
                    $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, 'Descuento Pronto Pago Predial '.$year['vigliquidada'], ReciboCajaQueries::round($debit, 0), 0);
                }

                continue;
            }
            if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $year['descuentos'] > 0) {
                $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, 'Descuento Pronto Pago '.$year['vigliquidada'], ReciboCajaQueries::round($year['descuentos'], 0), ReciboCajaQueries::round(0, 2));
            }
        }
    }

    /**
     * One account of a recognized concept: credited when the account is a
     * credit one; otherwise debited as recognized, credited and collected.
     *
     * @param  array{cuenta: string, cc: string, tipocuenta: string, debito: string, credito: string}  $account
     */
    private function recognize(ContabilizacionContext $context, array $account, string $costCenter, int|float|string|null $credit, int|float|string|null &$debit, string $creditLabel, string $recognitionLabel, string $label, string $vig): void
    {
        if ($account['tipocuenta'] !== 'N' || ! ($credit > 0)) {
            return;
        }
        if ($account['credito'] === 'S') {
            $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$creditLabel} {$vig}", '0', ReciboCajaQueries::round($credit, 0));

            return;
        }

        $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$recognitionLabel} {$vig}", ReciboCajaQueries::round($credit, 0), '0');
        $this->ledger->voucherLine($context, $account['cuenta'], $costCenter, "{$label} {$vig}", ReciboCajaQueries::round($debit, 0), ReciboCajaQueries::round($credit, 0));
        $debit = $credit;
        $this->ledger->voucherLine($context, $context->debitAccount, $costCenter, "{$label} {$vig}", ReciboCajaQueries::round($debit, 0), '0');
    }

    /**
     * An interest discount or a charge of the settlement's discounts row for
     * the year, null when there is none.
     *
     * @param  array<string, mixed>  $year
     */
    private function yearCharge(array $year, string $column): ?string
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

        return $this->catalog->propertyTaxIncomeRow(ReciboCajaCatalog::propertyTaxIncome($last['cadastral_code'], ReciboCajaCatalog::isSameYear($last['year'], $fiscalYear)));
    }
}
