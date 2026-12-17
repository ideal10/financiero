<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entry of a goods and services receipt: its header, with the
 * account it was collected into and its totals, and its incomes,
 * withholdings and VAT as the table, as they were saved.
 */
final class ReceiptAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Ingreso bienes y servicios';

    /**
     * @param  string  $account  the cash or bank account it was collected into
     * @param  list<array{code: string, name: string, percentage: string, value: float}>  $vat  the VAT rows as saved
     */
    public static function created(AuditContext $context, int $number, Receipt $receipt, string $account, array $vat, float $vatTotal): AuditEntry
    {
        $rows = [];
        foreach ($receipt->lines as $line) {
            $rows[] = ['Ingreso', self::name($line->incomeCode, $line->incomeName), $line->costCenter, $line->source, '', self::money($line->total)];
        }
        foreach ($receipt->withholdings as $withholding) {
            $type = $withholding->isFromSettlement() ? 'Retención liquidación' : 'Retención agregada';
            $rows[] = [$type, self::name($withholding->code, $withholding->name), '', '', $withholding->percentage.'%', self::money($withholding->value)];
        }
        foreach ($vat as $row) {
            $rows[] = ['IVA', self::name($row['code'], $row['name']), '', '', $row['percentage'].'%', self::money($row['value'])];
        }

        return new AuditEntry(
            $context,
            AuditAction::Create,
            self::FUNCTION_NAME,
            (string) $number,
            new AuditDetail(
                [
                    'Recibo' => (string) $number,
                    'Fecha' => self::displayDate($receipt->date),
                    'Vigencia' => $receipt->fiscalYear(),
                    'Recaudado en' => $receipt->mode === Receipt::BANK ? 'Banco' : 'Caja',
                    'Cuenta' => $account,
                    'Liquidación' => $receipt->settlement,
                    'Contribuyente' => $receipt->thirdParty,
                    'Concepto' => $receipt->concept,
                    'Valor' => self::money($receipt->value),
                    'Retenciones' => self::money($receipt->withheldTotal()),
                    'IVA' => self::money($vatTotal),
                    'Neto a pagar' => self::money($receipt->netValue($vatTotal)),
                ],
                ['Tipo', 'Nombre', 'Centro de costo', 'Fuente', '%', 'Valor'],
                $rows,
            ),
        );
    }

    /**
     * "code - name", once: the names of added withholdings already start
     * with their code.
     */
    private static function name(string $code, string $name): string
    {
        return str_starts_with($name, $code.' - ') ? $name : trim($code.' - '.$name, ' -');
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
