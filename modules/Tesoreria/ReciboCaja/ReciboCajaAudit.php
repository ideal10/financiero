<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use Modules\Tesoreria\CambioBanco\TipoRecibo;

/**
 * The audit entry of a cash receipt: its header, with the settlement it
 * collects and the account the money went into, and its detail lines as
 * they were saved.
 */
final class ReciboCajaAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Recibo de caja';

    /**
     * @param  list<ReciboCajaLine>  $lines  the detail lines as saved
     * @param  string  $cashBoxName  the cash box a cash receipt went into, '' for a bank one
     * @param  string  $dateNotice  ver ReciboCajaAvisoFecha::answer()
     * @param  string  $taxpayer  "documento - nombre" del contribuyente que se le puso, '' si es el de la liquidación
     * @param  PagoRecibo|null  $payment  la diferencia y las cuentas, si las hay
     */
    public static function created(AuditContext $context, int $number, ReciboCaja $receipt, LiquidacionReciboCaja $settlement, string $concept, string $account, array $lines, string $cashBoxName = '', string $dateNotice = '', string $taxpayer = '', ?PagoRecibo $payment = null): AuditEntry
    {
        $settled = trim($settlement->thirdParty.' - '.$settlement->thirdPartyName, ' -');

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
                    'Recaudado en' => $receipt->mode === ReciboCaja::BANK ? 'Banco' : trim('Caja '.$cashBoxName),
                    'Cuenta' => $account,
                    'Contribuyente' => $taxpayer !== '' ? $taxpayer : $settled,
                    'Concepto' => $concept,
                    'Total' => self::money((float) $settlement->total()),
                ] + ($payment?->auditFields() ?? []) + ($taxpayer !== '' ? ['Contribuyente de la liquidación' => $settled] : []) + self::notice($dateNotice),
                ['Código', 'Ingreso', 'Valor'],
                array_map(fn (ReciboCajaLine $line): array => [$line->code, $line->name, self::money((float) $line->value)], $lines),
            ),
        );
    }

    /**
     * @param  array<string, mixed>  $row  la fila de `tesoreciboscaja` antes de anularla
     * @param  bool  $hasVoucher  si tenía comprobante activo
     */
    public static function annulled(AuditContext $context, int $number, array $row, string $thirdParty, bool $hasVoucher): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Annul,
            self::FUNCTION_NAME,
            (string) $number,
            new AuditDetail([
                'Recibo' => (string) $number,
                'Fecha' => self::displayDate((string) $row['fecha']),
                'Recaudo' => TipoRecibo::labelOf((string) $row['tipo']),
                'Liquidación' => (string) (int) $row['id_recaudo'],
                'Contribuyente' => $thirdParty,
                'Concepto' => (string) $row['descripcion'],
                'Valor' => self::money((float) $row['valor']),
                'Estado' => 'Activo → Anulado',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tiene',
            ]),
        );
    }

    /**
     * @param  array<string, mixed>  $row  la fila de `tesoreciboscaja` antes del cambio
     * @param  string|null  $voucherDate  la que tenía su comprobante; null si no tiene uno activo
     * @param  string  $dateNotice  ver ReciboCajaAvisoFecha::answer()
     */
    public static function dateChanged(AuditContext $context, int $number, array $row, string $date, ?string $voucherDate, string $dateNotice = ''): AuditEntry
    {
        $before = ['Fecha' => self::displayDate((string) $row['fecha'])];
        $after = ['Fecha' => self::displayDate($date)];
        if ($voucherDate !== null) {
            $before['Fecha del comprobante contable'] = self::displayDate($voucherDate);
            $after['Fecha del comprobante contable'] = self::displayDate($date);
        }

        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            (string) $number,
            AuditDetail::changes([
                'Recibo' => (string) $number,
                'Recaudo' => TipoRecibo::labelOf((string) $row['tipo']),
                'Liquidación' => (string) (int) $row['id_recaudo'],
                'Concepto' => (string) $row['descripcion'],
                'Valor' => self::money((float) $row['valor']),
            ] + self::notice($dateNotice), $before, $after),
        );
    }

    /**
     * El cambio del contribuyente o del concepto.
     *
     * @param  array<string, mixed>  $row  la fila de `tesoreciboscaja` antes del cambio
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     */
    public static function dataChanged(AuditContext $context, int $number, array $row, array $before, array $after): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            (string) $number,
            AuditDetail::changes([
                'Recibo' => (string) $number,
                'Fecha' => self::displayDate((string) $row['fecha']),
                'Recaudo' => TipoRecibo::labelOf((string) $row['tipo']),
                'Liquidación' => (string) (int) $row['id_recaudo'],
                'Valor' => self::money((float) $row['valor']),
            ], $before, $after),
        );
    }

    /**
     * @return array<string, string>
     */
    private static function notice(string $dateNotice): array
    {
        return $dateNotice === '' ? [] : ['Aviso de la fecha' => $dateNotice];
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
