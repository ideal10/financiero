<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entries of a goods and services settlement: its creation, with
 * its header and its lines and withholdings as the table, and its
 * annulment, with the settlement it annulled.
 */
final class LiquidacionAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Liquidación bienes y servicios';

    public static function created(AuditContext $context, int $number, Liquidacion $settlement): AuditEntry
    {
        $rows = [];
        foreach ($settlement->lines as $line) {
            $rows[] = [
                'Ingreso',
                trim($line->incomeCode.' - '.$line->incomeName, ' -'),
                $line->costCenter,
                $line->source,
                self::money($line->netValue),
                self::money($line->vatValue),
                self::money($line->totalValue),
            ];
        }
        foreach ($settlement->withholdings as $withholding) {
            $rows[] = ['Retención', $withholding->name, '', '', $withholding->percentage.'%', '', self::money($withholding->value)];
        }

        return new AuditEntry(
            $context,
            AuditAction::Create,
            self::FUNCTION_NAME,
            (string) $number,
            new AuditDetail(
                [
                    'Liquidación' => (string) $number,
                    'Fecha' => self::displayDate($settlement->date),
                    'Vigencia' => $settlement->fiscalYear,
                    'Causación contable' => $settlement->hasCausation() ? 'Si' : 'No',
                    'Centro de costo' => $settlement->costCenter,
                    'Contribuyente' => $settlement->thirdParty,
                    'Concepto' => $settlement->savedConcept(),
                    'Total' => self::money(array_sum(array_map(fn (LiquidacionLine $line): float => $line->totalValue, $settlement->lines))),
                ],
                ['Tipo', 'Nombre', 'Centro de costo', 'Fuente', 'Valor / %', 'IVA', 'Total'],
                $rows,
            ),
        );
    }

    /**
     * @param  array{date: string, third_party: string, concept: string, total: string}  $settlement  the settlement as it was before the annulment
     * @param  bool  $hasVoucher  whether its voucher was annulled with it
     */
    public static function annulled(AuditContext $context, string $number, array $settlement, bool $hasVoucher): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Annul,
            self::FUNCTION_NAME,
            $number,
            new AuditDetail([
                'Liquidación' => $number,
                'Fecha' => self::displayDate($settlement['date']),
                'Contribuyente' => $settlement['third_party'],
                'Concepto' => $settlement['concept'],
                'Valor' => self::money((float) $settlement['total']),
                'Estado' => 'Activa → Anulada',
                'Comprobante contable' => $hasVoucher ? LiquidacionRecorder::VOUCHER_TYPE.' - '.$number.': Activo → Anulado' : 'No tenía',
            ]),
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
