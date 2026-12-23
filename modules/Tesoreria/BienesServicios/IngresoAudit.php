<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * La auditoría de guardar un recaudo de bienes y servicios: su cabecera, con la
 * cuenta en que entró y sus totales, y en la tabla sus ingresos, retenciones,
 * IVA y presupuesto como se guardaron. Las de editar y anular las arma IngresoRecorder.
 */
final class IngresoAudit
{
    /** La función con que salen en el reporte de auditoría. */
    public const string FUNCTION_NAME = 'Ingreso bienes y servicios';

    /**
     * @param  list<array{code: string, name: string, percentage: string, value: float}>  $vat  las filas de IVA como se guardaron
     * @param  list<array<string, mixed>>  $budget  ver AfectacionIngreso::rows()
     */
    public static function created(AuditContext $context, int $number, Ingreso $receipt, array $vat, float $vatTotal, array $budget = []): AuditEntry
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
        foreach ($budget as $row) {
            if ($row['account'] !== '') {
                $rows[] = ['Presupuesto', "{$row['account']} · {$row['section']} · {$row['medium']}", '', $row['source'], '', self::money((float) $row['value'])];
            }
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
                    'Recaudado en' => $receipt->mode === Ingreso::BANK ? 'Banco' : 'Caja',
                    'Cuenta' => $receipt->account,
                    'Liquidación' => (string) $receipt->settlement,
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
     * "código - nombre", una sola vez: el nombre de las retenciones agregadas
     * ya empieza con su código.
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
     * Y-m-d → d/m/Y, como las fechas del reporte de auditoría.
     */
    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
