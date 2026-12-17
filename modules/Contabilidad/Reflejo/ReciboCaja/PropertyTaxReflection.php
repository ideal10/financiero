<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Comprobante\VoucherLine;
use App\Treasury\CashReceipt\CashReceiptLedger;

/**
 * The voucher lines of a property tax receipt, as
 * cont-recibocaja-reflejar.php booked them: the charge per receipt, then,
 * for each active year of the settlement, every concept of the year's
 * income (01/03 for the user's year, 02/04 for the others) at its latest
 * version. It writes no budget.
 *
 * Kept from the legacy page, on purpose:
 * - the reflect page booked its own copy of the receipt's accounting, which
 *   differs from the Recibo de Caja screen's (App\Treasury\CashReceipt\
 *   PropertyTaxPosting): the charge per receipt takes its accounts from
 *   `tesoingresos_det`, the year is compared with the user's year, and the
 *   descriptions are its own ("Sobtretasa", "Alumbrado Público");
 * - the property tax of the user's year is credited with its discount and
 *   collected without it; the other years' is credited with the discount
 *   (`descuentos`) added and collected without it;
 * - the interest of the property tax of the user's year is collected with
 *   two decimals, every other amount with none;
 * - some concepts of the other years book a debit account that is not a
 *   normal one (`tipocuenta`), as the legacy page did not check it there;
 * - the accounts are those of the latest parametrization dated strictly
 *   before the receipt, and a concept with none keeps the previous concept's
 *   date (CashReceiptLedger::causationDate);
 * - each of the other years sets the receipts of the settlement to point at
 *   the receipt's number (`tesoreciboscaja.id_comp`), which the caller
 *   writes with the voucher;
 * - each line of the user's year adds to the detail the income of the
 *   settlement's last year with that year's total, which only the audit
 *   entry shows.
 */
final class PropertyTaxReflection
{
    /** @var list<VoucherLine> */
    private array $lines = [];

    private string $thirdParty = '';

    private string $debitAccount = '';

    public function __construct(private readonly CashReceiptLedger $ledger)
    {
    }

    public function post(ReflectedReceipt $receipt, string $userFiscalYear): ReflectionResult
    {
        $this->lines = [];
        $this->thirdParty = $receipt->thirdParty;
        $this->debitAccount = $receipt->debitAccount();
        $date = $receipt->date;

        foreach ($receipt->lines as $line) {
            if ($line->code == $receipt->feeCode) { // loose, as the legacy page compared the codes
                $this->feeLine($line, $date);
            }
        }

        $cadastralCode = (string) ($this->ledger->select('SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = ?', [$receipt->settlement])[0]['codigocatastral'] ?? '');
        $isRural = str_starts_with($cadastralCode, '00');
        $years = $this->ledger->select(
            "SELECT vigliquidada, CAST(predial AS CHAR) AS predial, CAST(intpredial AS CHAR) AS intpredial, CAST(bomberil AS CHAR) AS bomberil,
                    CAST(intbomb AS CHAR) AS intbomb, CAST(medioambiente AS CHAR) AS medioambiente, CAST(intmedioambiente AS CHAR) AS intmedioambiente,
                    CAST(descuentos AS CHAR) AS descuentos, CAST(totaliquidavig AS CHAR) AS totaliquidavig
               FROM tesoliquidapredial_det WHERE idpredial = ? AND estado = 'S'",
            [$receipt->settlement],
        );

        $otherYears = 0;
        $appended = [];
        foreach ($years as $year) {
            $vig = (string) $year['vigliquidada'];
            if ($vig == $userFiscalYear) {
                $this->concepts($isRural ? '03' : '01', fn (string $concept) => $this->userYearConcept($concept, $year, $receipt, $isRural, $date));
                $appended[] = new ReflectedReceiptLine($receipt->lastIncome['code'] ?? '', ($receipt->lastIncome['name'] ?? '').' '.$vig, (float) $year['totaliquidavig']);

                continue;
            }

            $otherYears++;
            $this->concepts($isRural ? '04' : '02', fn (string $concept) => $this->otherYearConcept($concept, $year, $receipt, $isRural, $date));
        }

        return new ReflectionResult($this->lines, $otherYears > 0, $appended);
    }

    /**
     * The charge per receipt: credited to its income's accounts (type C) and
     * collected.
     */
    private function feeLine(ReflectedReceiptLine $line, string $date): void
    {
        $incomes = $this->ledger->select(
            'SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?)',
            [$line->code, $line->code],
        );
        foreach ($incomes as $income) {
            $this->ledger->causationDate((string) $income['concepto'], 'C', $date);
            foreach ($this->ledger->conceptAccounts((string) $income['concepto'], 'C') as $account) {
                if ($account['credito'] !== 'S') {
                    continue;
                }
                $credit = $line->value * (CashReceiptLedger::number((string) $income['porcentaje']) / 100);
                if ($account['tipocuenta'] !== 'N') {
                    continue;
                }
                $detail = 'Ingreso '.strtoupper($line->name);
                $this->add($account['cuenta'], $account['cc'], $detail, 0, CashReceiptLedger::round($credit, 0));
                $this->add($this->debitAccount, $account['cc'], $detail, CashReceiptLedger::round($credit, 0), 0);
            }
        }
    }

    /**
     * Runs $book for every concept of the income at its latest version.
     *
     * @param  callable(string): void  $book
     */
    private function concepts(string $income, callable $book): void
    {
        $concepts = $this->ledger->select(
            'SELECT concepto FROM tesoingresos_predial_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?) GROUP BY concepto ORDER BY concepto ASC',
            [$income, $income],
        );
        foreach ($concepts as $concept) {
            $book((string) $concept['concepto']);
        }
    }

    /**
     * @param  array<string, mixed>  $year  the `tesoliquidapredial_det` row
     */
    private function userYearConcept(string $concept, array $year, ReflectedReceipt $receipt, bool $isRural, string $date): void
    {
        $vig = (string) $year['vigliquidada'];
        match ($concept) {
            '20', '21' => $this->userYearPropertyTax($concept, $year, $date),
            '24', '25' => $this->userYearSurcharge($concept, $this->number($year['medioambiente']), 'Ingreso Sobretasa Ambiental', 'Reconocimiento Sobretasa Ambiental', $vig, $date),
            '26', '27' => $this->userYearRecognized($concept, $this->number($year['bomberil']), 'Reconocimiento Sobretasa Bomberil', 'Ingreso Sobretasa Bomberil', $vig, $date),
            '31' => $this->earlyPaymentDiscount($concept, $year, 'Descuento Pronto Pago Predial', true, $date),
            '28' => $this->interest($concept, $this->number($year['intpredial']) - $this->discount($receipt, $vig, 'descuentointpredial'), 'Reconocimiento de Intereses Predial', 'Intereses Predial', $vig, $date, checksAccountType: true, collectedPrecision: 2),
            '29' => $this->surchargeInterest($concept, $this->number($year['intmedioambiente']) - $this->discount($receipt, $vig, 'descuentointambiental'), $vig, $date, checksAccountType: true),
            '30' => $this->interest($concept, $this->number($year['intbomb']) - $this->discount($receipt, $vig, 'descuentointbomberil'), 'Reconocimiento de Intereses Sobretasa Bomberil', 'Intereses Sobretasa Bomberil', $vig, $date, checksAccountType: false, collectedPrecision: 0),
            '34' => $this->streetLighting($concept, $receipt, $isRural, $vig, $date, 'Reconocimiento Impuesto sobre el Servicio de Alumbrado Público', 'Ingreso Impuesto sobre el Servicio de Alumbrado Público', userYear: true),
            '35' => $this->printing($concept, $receipt, $vig, $date, 'Reconocimiento Impuesto sobre el Servicio de impresion de documentos', 'Ingreso Impuesto sobre el Servicio de impresion de documentos', userYear: true),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $year  the `tesoliquidapredial_det` row
     */
    private function otherYearConcept(string $concept, array $year, ReflectedReceipt $receipt, bool $isRural, string $date): void
    {
        $vig = (string) $year['vigliquidada'];
        match ($concept) {
            '22', '23' => $this->otherYearPropertyTax($concept, $year, $date),
            '24', '25' => $this->otherYearSurcharge($concept, $this->number($year['medioambiente']), $vig, $date),
            '26', '27' => $this->otherYearRecognized($concept, $this->number($year['bomberil']), 'Reconocimiento de Ingreso Sobretasa Bomberil', 'Ingreso Sobretasa Bomberil', $vig, $date),
            '31' => $this->earlyPaymentDiscount($concept, $year, 'Descuento Pronto Pago', false, $date),
            '28' => $this->otherYearRecognized($concept, $this->number($year['intpredial']) - $this->discount($receipt, $vig, 'descuentointpredial'), 'Reconocimiento de Intereses Predial', 'Intereses Predial', $vig, $date, orderByAccount: true),
            '29' => $this->surchargeInterest($concept, $this->number($year['intmedioambiente']) - $this->discount($receipt, $vig, 'descuentointambiental'), $vig, $date, checksAccountType: false),
            '30' => $this->otherYearRecognized($concept, $this->number($year['intbomb']) - $this->discount($receipt, $vig, 'descuentointbomberil'), 'Reconocimiento de Intereses Sobretasa Bomberil', 'Intereses Sobretasa Bomberil', $vig, $date, orderByAccount: true),
            '34' => $this->streetLighting($concept, $receipt, $isRural, $vig, $date, 'Reconocimiento de Ingreso Impuesto sobre el Servicio de Alumbrado Público', 'Ingreso Impuesto sobre el Servicio de Alumbrado Público', userYear: false),
            '35' => $this->printing($concept, $receipt, $vig, $date, 'Reconocimiento de Ingreso Impuesto sobre el Servicio de impresion de documentos', 'Ingreso Impuesto sobre el Servicio de impresion de documentos', userYear: false),
            default => null,
        };
    }

    /**
     * Concepts 20/21 of the user's year: credited with the discount (rounded)
     * and collected without it.
     *
     * @param  array<string, mixed>  $year
     */
    private function userYearPropertyTax(string $concept, array $year, string $date): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = self::costCenter($account['cc']);
            if ($account['debito'] !== 'S') {
                continue;
            }
            $credit = $this->number($year['predial']) + CashReceiptLedger::round($year['descuentos'], 0);
            if ($account['tipocuenta'] === 'N' && $credit > 0) {
                $detail = 'Ingreso Impuesto Predial Vigente '.$year['vigliquidada'];
                $this->add($account['cuenta'], $costCenter, $detail, 0, CashReceiptLedger::round($credit, 0));
                $this->add($this->debitAccount, $costCenter, $detail, CashReceiptLedger::round(CashReceiptLedger::round($year['predial'], 0), 0), 0);
            }
        }
    }

    /**
     * Concepts 22/23 of the other years: credited with the discount added
     * and collected without it.
     *
     * @param  array<string, mixed>  $year
     */
    private function otherYearPropertyTax(string $concept, array $year, string $date): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            $costCenter = self::costCenter($account['cc']);
            if ($account['debito'] !== 'S') {
                continue;
            }
            $credit = $this->number($year['predial']) + $this->number($year['descuentos']);
            if ($account['tipocuenta'] === 'N' && $credit > 0) {
                $detail = 'Ingreso Impuesto Predial Otras Vigencias '.$year['vigliquidada'];
                $this->add($account['cuenta'], $costCenter, $detail, 0, CashReceiptLedger::round($credit, 0));
                $this->add($this->debitAccount, $costCenter, $detail, CashReceiptLedger::round($year['predial'], 0), 0);
            }
        }
    }

    /**
     * Concepts 24/25 of the user's year: a liability account (starting with
     * 2) is credited and collected; any other credit account recognizes
     * the surcharge, and a debit one recognizes, credits and collects it.
     */
    private function userYearSurcharge(string $concept, int|float $credit, string $label, string $recognitionLabel, string $vig, string $date): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = self::costCenter($account['cc']);
            $isNormal = $account['tipocuenta'] === 'N';
            if (str_starts_with($account['cuenta'], '2')) {
                if ($account['credito'] === 'S' && $isNormal && $credit > 0) {
                    $this->add($account['cuenta'], $costCenter, "{$label} {$vig}", 0, CashReceiptLedger::round($credit, 0));
                    $this->add($this->debitAccount, $costCenter, "{$label} {$vig}", CashReceiptLedger::round($credit, 0), 0);
                }

                continue;
            }
            if ($account['credito'] === 'S' && $isNormal && $credit > 0) {
                $this->add($account['cuenta'], $costCenter, "{$recognitionLabel} {$vig}", 0, CashReceiptLedger::round($credit, 0));
            }
            if ($account['debito'] === 'S' && $isNormal && $credit > 0) {
                $this->recognizeAndCollect($account['cuenta'], $costCenter, $credit, "{$recognitionLabel} {$vig}", "{$label} {$vig}");
            }
        }
    }

    /**
     * Concepts 26/27 of the user's year: a credit account recognizes the
     * surcharge and a debit one recognizes, credits and collects it, both
     * only when normal.
     */
    private function userYearRecognized(string $concept, int|float $credit, string $recognitionLabel, string $label, string $vig, string $date): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = self::costCenter($account['cc']);
            $isNormal = $account['tipocuenta'] === 'N';
            if ($account['credito'] === 'S' && $isNormal && $credit > 0) {
                $this->add($account['cuenta'], $costCenter, "{$recognitionLabel} {$vig}", 0, CashReceiptLedger::round($credit, 0));
            }
            if ($account['debito'] === 'S' && $isNormal && $credit > 0) {
                $this->recognizeAndCollect($account['cuenta'], $costCenter, $credit, "{$recognitionLabel} {$vig}", "{$label} {$vig}");
            }
        }
    }

    /**
     * Concepts 24/25 of the other years: a liability account is credited and
     * collected; any other credit account recognizes the surcharge, and any
     * other account, normal or not, recognizes, credits and collects it.
     */
    private function otherYearSurcharge(string $concept, int|float $credit, string $vig, string $date): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = self::costCenter($account['cc']);
            if (str_starts_with($account['cuenta'], '2')) {
                if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $credit > 0) {
                    $this->add($account['cuenta'], $costCenter, "Ingreso Sobretasa Ambiental {$vig}", 0, CashReceiptLedger::round($credit, 0));
                    $this->add($this->debitAccount, $costCenter, "Ingreso Sobretasa Ambiental {$vig}", CashReceiptLedger::round($credit, 0), 0);
                }

                continue;
            }
            $this->creditOrRecognize($account, $costCenter, $credit, "Reconocimiento de Ingreso Sobretasa Ambiental {$vig}", "Ingreso Sobretasa Ambiental {$vig}", checksAccountType: false);
        }
    }

    /**
     * Concepts 26/27 (fire surcharge) of the other years, and 28 and 30
     * (interest): a credit account recognizes the value; any other, normal
     * or not, recognizes, credits and collects it.
     */
    private function otherYearRecognized(string $concept, int|float $credit, string $recognitionLabel, string $label, string $vig, string $date, bool $orderByAccount = true): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', $orderByAccount) as $account) {
            $this->creditOrRecognize($account, self::costCenter($account['cc']), $credit, "{$recognitionLabel} {$vig}", "{$label} {$vig}", checksAccountType: false);
        }
    }

    /**
     * Concepts 28 and 30 of the user's year: a credit account recognizes the
     * interest; any other recognizes, credits and collects it (28 only from
     * a normal account, and its collection with two decimals).
     */
    private function interest(string $concept, int|float $credit, string $recognitionLabel, string $label, string $vig, string $date, bool $checksAccountType, int $collectedPrecision): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $this->creditOrRecognize($account, self::costCenter($account['cc']), $credit, "{$recognitionLabel} {$vig}", "{$label} {$vig}", $checksAccountType, $collectedPrecision);
        }
    }

    /**
     * Concept 29 (interest of the environmental surcharge): a liability
     * account is credited and collected; any other credit account
     * recognizes it, and any other recognizes, credits and collects it.
     */
    private function surchargeInterest(string $concept, int|float $credit, string $vig, string $date, bool $checksAccountType): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = self::costCenter($account['cc']);
            if (str_starts_with($account['cuenta'], '2')) {
                if ($account['credito'] === 'S' && $account['tipocuenta'] === 'N' && $credit > 0) {
                    $this->add($account['cuenta'], $costCenter, "Intereses Sobtretasa Ambiental {$vig}", 0, CashReceiptLedger::round($credit, 0));
                    $this->add($this->debitAccount, $costCenter, "Intereses Sobtretasa Ambiental {$vig}", CashReceiptLedger::round($credit, 0), 0);
                }

                continue;
            }
            $this->creditOrRecognize($account, $costCenter, $credit, "Reconocimiento de Intereses Sobtretasa Ambiental {$vig}", "Intereses Sobtretasa Ambiental {$vig}", $checksAccountType);
        }
    }

    /**
     * Concept 31: the early payment discount, debited to a normal credit
     * account (rounded first for the user's year).
     *
     * @param  array<string, mixed>  $year
     */
    private function earlyPaymentDiscount(string $concept, array $year, string $label, bool $userYear, string $date): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR') as $account) {
            if ($account['credito'] !== 'S') {
                continue;
            }
            $debit = $userYear ? CashReceiptLedger::round($year['descuentos'], 0) : $this->number($year['descuentos']);
            if ($account['tipocuenta'] === 'N' && $debit > 0) {
                $this->add($account['cuenta'], self::costCenter($account['cc']), "{$label} {$year['vigliquidada']}", CashReceiptLedger::round($debit, 0), 0);
            }
        }
    }

    /**
     * Concept 34: the street lighting of a rural property, when the charge
     * is on (`dominios` COBRO_ALUMBRADO), at what the settlement's discounts
     * row charged for the year.
     */
    private function streetLighting(string $concept, ReflectedReceipt $receipt, bool $isRural, string $vig, string $date, string $recognitionLabel, string $label, bool $userYear): void
    {
        $charge = $this->ledger->select("SELECT tipo FROM dominios WHERE nombre_dominio = 'COBRO_ALUMBRADO' AND tipo = 'S'");
        if (($charge === [] ? '' : (string) $charge[array_key_last($charge)]['tipo']) !== 'S' || ! $isRural) {
            return;
        }
        $row = $this->ledger->select('SELECT CAST(val_alumbrado AS CHAR) AS valor FROM tesoliquidapredial_desc WHERE id_predial = ? AND vigencia = ?', [$receipt->settlement, $vig])[0] ?? null;
        $this->charged($concept, $this->number($row['valor'] ?? null), $recognitionLabel, $label, $vig, $date, $userYear);
    }

    /**
     * Concept 35: the printing charge of the settlement's discounts row for
     * the year, when there is one.
     */
    private function printing(string $concept, ReflectedReceipt $receipt, string $vig, string $date, string $recognitionLabel, string $label, bool $userYear): void
    {
        $charged = 0;
        foreach ($this->ledger->select('SELECT CAST(cobro_papeleria AS CHAR) AS valor FROM tesoliquidapredial_desc WHERE id_predial = ? AND vigencia = ? ORDER BY vigencia ASC', [$receipt->settlement, $vig]) as $row) {
            $charged = $this->number($row['valor']);
        }
        if ($charged > 0) {
            $this->charged($concept, $charged, $recognitionLabel, $label, $vig, $date, $userYear);
        }
    }

    /**
     * Concepts 34 and 35: for the user's year, a normal credit account
     * recognizes the charge and a normal debit one recognizes, credits and
     * collects it; for the other years, any account that is not a credit one
     * does.
     */
    private function charged(string $concept, int|float $credit, string $recognitionLabel, string $label, string $vig, string $date, bool $userYear): void
    {
        $this->ledger->causationDate($concept, 'PR', $date);
        foreach ($this->ledger->conceptAccounts($concept, 'PR', true) as $account) {
            $costCenter = self::costCenter($account['cc']);
            if (! $userYear) {
                $this->creditOrRecognize($account, $costCenter, $credit, "{$recognitionLabel} {$vig}", "{$label} {$vig}", checksAccountType: false);

                continue;
            }
            $isNormal = $account['tipocuenta'] === 'N';
            if ($account['credito'] === 'S' && $isNormal && $credit > 0) {
                $this->add($account['cuenta'], $costCenter, "{$recognitionLabel} {$vig}", 0, CashReceiptLedger::round($credit, 0));
            }
            if ($account['debito'] === 'S' && $isNormal && $credit > 0) {
                $this->recognizeAndCollect($account['cuenta'], $costCenter, $credit, "{$recognitionLabel} {$vig}", "{$label} {$vig}");
            }
        }
    }

    /**
     * A credit account (`credito = 'S'`) recognizes the value; any other
     * recognizes, credits and collects it, when it is normal or the legacy
     * page did not check it.
     *
     * @param  array{cuenta: string, cc: string, tipocuenta: string, debito: string, credito: string}  $account
     */
    private function creditOrRecognize(array $account, string $costCenter, int|float $credit, string $recognition, string $label, bool $checksAccountType, int $collectedPrecision = 0): void
    {
        if ($account['credito'] === 'S') {
            if ($credit > 0) {
                $this->add($account['cuenta'], $costCenter, $recognition, 0, CashReceiptLedger::round($credit, 0));
            }

            return;
        }
        if ($checksAccountType && $account['tipocuenta'] !== 'N') {
            return;
        }
        if ($credit > 0) {
            $this->recognizeAndCollect($account['cuenta'], $costCenter, $credit, $recognition, $label, $collectedPrecision);
        }
    }

    /**
     * The three lines of a recognized value: the account debited as
     * recognized, then credited, and the cash or bank account debited.
     */
    private function recognizeAndCollect(string $account, string $costCenter, int|float $credit, string $recognition, string $label, int $collectedPrecision = 0): void
    {
        $this->add($account, $costCenter, $recognition, CashReceiptLedger::round($credit, 0), 0);
        $this->add($account, $costCenter, $label, 0, CashReceiptLedger::round($credit, 0));
        $this->add($this->debitAccount, $costCenter, $label, CashReceiptLedger::round($credit, $collectedPrecision), 0);
    }

    /**
     * An interest discount of the settlement's discounts row for the year,
     * none when there is no row.
     */
    private function discount(ReflectedReceipt $receipt, string $vig, string $column): int|float
    {
        $row = $this->ledger->select("SELECT CAST({$column} AS CHAR) AS valor FROM tesoliquidapredial_desc WHERE id_predial = ? AND vigencia = ?", [$receipt->settlement, $vig])[0] ?? null;

        return $this->number($row['valor'] ?? null);
    }

    private function add(string $account, string $costCenter, string $detail, int|float $debit, int|float $credit): void
    {
        $this->lines[] = VoucherLine::of($account, $this->thirdParty, $costCenter, $detail, (float) $debit, (float) $credit);
    }

    private function number(mixed $value): int|float
    {
        return CashReceiptLedger::number($value === null ? null : (string) $value);
    }

    private static function costCenter(string $costCenter): string
    {
        return str_pad($costCenter, 2, '0', STR_PAD_LEFT);
    }
}
