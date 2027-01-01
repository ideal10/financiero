<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Money\Cents;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;

/** The audit entries of an agreement payment and of its reversal. */
final class AbonoPredialAudit
{
    private const string FUNCTION_NAME = 'Abono a acuerdo de predial';

    private const array COLUMNS = ['Vigencia', 'Valor'];

    public static function created(AuditContext $context, int $number, AbonoPredial $payment, AcuerdoPredial $agreement, string $account, ?DocumentoPredial $invoice, int $receipt): AuditEntry
    {
        return new AuditEntry($context, AuditAction::Create, self::FUNCTION_NAME, (string) $number, new AuditDetail(
            [
                'Abono' => (string) $number,
                'Acuerdo' => (string) $agreement->id,
                'Fecha' => $payment->date,
                'Código catastral' => $agreement->cadastralCode,
                'Contribuyente' => $agreement->payer,
                'Concepto' => $payment->concept,
                'Valor' => self::money($payment->amount),
                'Recaudado en' => $payment->bankAccount === null ? 'Caja' : 'Banco',
                'Cuenta' => $account,
            ] + ($invoice === null ? [] : ['Liquidación de AMS' => (string) $invoice->consecutive, 'Recibo de caja' => (string) $receipt]),
            $invoice === null ? [] : self::COLUMNS,
            array_map(static fn (array $year): array => [(string) $year['fiscal_year'], self::money((int) $year['total'])], $invoice->years ?? []),
        ));
    }

    /**
     * @param  array{agreement: int, third_party: string, amount: string, invoice: int, receipt: int, cadastral_code: string, years: array<int, string>}  $payment
     */
    public static function reversed(AuditContext $context, int $number, int $reversal, string $date, string $description, array $payment): AuditEntry
    {
        $years = $payment['years'];

        return new AuditEntry($context, AuditAction::Reverse, self::FUNCTION_NAME, (string) $reversal, new AuditDetail(
            [
                'Abono' => (string) $number,
                'Estado' => 'Activo → Reversado',
                'Reversión' => (string) $reversal,
                'Fecha de la reversión' => $date,
                'Descripción' => $description,
                'Acuerdo' => (string) $payment['agreement'],
                'Código catastral' => $payment['cadastral_code'],
                'Contribuyente' => $payment['third_party'],
                'Valor' => self::money(Cents::nearest($payment['amount'])),
            ] + ($years === [] ? [] : ['Liquidación de AMS' => "{$payment['invoice']}: se anula", 'Recibo de caja' => "{$payment['receipt']}: Activo → Anulado"]),
            $years === [] ? [] : self::COLUMNS,
            array_map(static fn (int $year, string $amount): array => [(string) $year, self::money(Cents::nearest($amount))], array_keys($years), $years),
        ));
    }

    private static function money(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
