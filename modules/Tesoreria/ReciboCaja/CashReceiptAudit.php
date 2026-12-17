<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entry of a cash receipt: its header, with the settlement it
 * collects and the account the money went into, and its detail lines as
 * they were saved.
 */
final class CashReceiptAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Recibo de caja';

    /**
     * @param  list<CashReceiptLine>  $lines  the detail lines as saved
     * @param  string  $cashBoxName  the cash box a cash receipt went into, '' for a bank one
     */
    public static function created(AuditContext $context, int $number, CashReceipt $receipt, CashReceiptSettlement $settlement, string $concept, string $account, array $lines, string $cashBoxName = ''): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Create,
            self::FUNCTION_NAME,
            (string) $number,
            new AuditDetail(
                [
                    'Recibo' => (string) $number,
                    'Fecha' => self::displayDate($receipt->date),
                    'Vigencia' => $receipt->fiscalYear,
                    'Recaudo' => $receipt->type->label(),
                    'Liquidación' => $settlement->number,
                    'Recaudado en' => $receipt->mode === CashReceipt::BANK ? 'Banco' : trim('Caja '.$cashBoxName),
                    'Cuenta' => $account,
                    'Contribuyente' => trim($settlement->thirdParty.' - '.$settlement->thirdPartyName, ' -'),
                    'Concepto' => $concept,
                    'Total' => self::money((float) $settlement->total()),
                ],
                ['Código', 'Ingreso', 'Valor'],
                array_map(fn (CashReceiptLine $line): array => [$line->code, $line->name, self::money((float) $line->value)], $lines),
            ),
        );
    }

    private static function money(float $value): string
    {
        return '$'.number_format($value, 2);
    }

    /**
     * Y-m-d → d/m/Y, as the audit report prints its own dates.
     */
    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
