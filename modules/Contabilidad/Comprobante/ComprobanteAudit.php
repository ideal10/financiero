<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entries of the voucher screens: a creation, with the voucher
 * and its lines, an edit, with the header before and after and the lines it
 * had and has, and an annulment or a deletion, with the voucher it was. The
 * reference is "type-number".
 */
final class ComprobanteAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Comprobante contable';

    /**
     * @param  ComprobanteExport  $voucher  the voucher as it was saved
     */
    public static function created(AuditContext $context, ComprobanteExport $voucher): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Create,
            self::FUNCTION_NAME,
            self::reference($voucher->header),
            new AuditDetail(
                [...self::summary($voucher), 'Líneas' => (string) count($voucher->lines)],
                ['Cuenta', 'Tercero', 'Centro de costo', 'Detalle', 'Débito', 'Crédito'],
                array_map(fn (array $row): array => array_slice($row, 1), self::rows('', $voucher->lines)),
            ),
        );
    }

    /**
     * @param  ComprobanteExport  $before  the stored voucher before the change
     * @param  list<ComprobanteLine>  $lines  the lines it was saved with
     */
    public static function edited(AuditContext $context, ComprobanteExport $before, string $date, string $concept, array $lines): AuditEntry
    {
        $header = $before->header;
        $after = new ComprobanteExport(new CabeceraComprobante($header->number, $header->type, $date, $concept, $header->status), $before->typeName, $lines);

        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            self::reference($header),
            new AuditDetail(
                [
                    'Comprobante' => self::typeLabel($before),
                    'Número' => $header->number,
                    'Fecha' => self::change($before->displayDate(), $after->displayDate()),
                    'Concepto' => self::change($header->concept, $concept),
                    'Total débito' => self::change(self::money($before->totalDebit()), self::money($after->totalDebit())),
                    'Total crédito' => self::change(self::money($before->totalCredit()), self::money($after->totalCredit())),
                    'Líneas' => self::change((string) count($before->lines), (string) count($lines)),
                ],
                ['Versión', 'Cuenta', 'Tercero', 'Centro de costo', 'Detalle', 'Débito', 'Crédito'],
                [...self::rows('Anterior', $before->lines), ...self::rows('Nueva', $lines)],
            ),
        );
    }

    /**
     * @param  ComprobanteExport  $voucher  the stored voucher before the annulment
     */
    public static function annulled(AuditContext $context, ComprobanteExport $voucher): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Annul,
            self::FUNCTION_NAME,
            self::reference($voucher->header),
            new AuditDetail([...self::summary($voucher), 'Estado' => 'Activo → Anulado']),
        );
    }

    /**
     * The lines are only counted: a closing has thousands, more than the
     * column of the detail holds.
     *
     * @param  ComprobanteExport  $voucher  the stored voucher before it was deleted
     */
    public static function deleted(AuditContext $context, ComprobanteExport $voucher): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Delete,
            self::FUNCTION_NAME,
            self::reference($voucher->header),
            new AuditDetail([...self::summary($voucher), 'Líneas' => (string) count($voucher->lines), 'Estado' => 'Eliminado']),
        );
    }

    /**
     * @return array<string, string>
     */
    private static function summary(ComprobanteExport $voucher): array
    {
        return [
            'Comprobante' => self::typeLabel($voucher),
            'Número' => $voucher->header->number,
            'Fecha' => $voucher->displayDate(),
            'Concepto' => $voucher->header->concept,
            'Total débito' => self::money($voucher->totalDebit()),
            'Total crédito' => self::money($voucher->totalCredit()),
        ];
    }

    private static function reference(CabeceraComprobante $header): string
    {
        return "{$header->type}-{$header->number}";
    }

    private static function typeLabel(ComprobanteExport $voucher): string
    {
        return $voucher->typeName === '' ? $voucher->header->type : "{$voucher->header->type} - {$voucher->typeName}";
    }

    /**
     * The value, or "before → after" when it changed.
     */
    private static function change(string $before, string $after): string
    {
        return $before === $after ? $after : "{$before} → {$after}";
    }

    /**
     * @param  list<ComprobanteLine>  $lines
     * @return list<list<string>>
     */
    private static function rows(string $version, array $lines): array
    {
        return array_map(fn (ComprobanteLine $line): array => [
            $version,
            $line->account,
            $line->thirdParty,
            $line->costCenter,
            $line->detail,
            self::money((float) $line->debit),
            self::money((float) $line->credit),
        ], $lines);
    }

    private static function money(float $value): string
    {
        return '$'.number_format($value, 2);
    }
}
