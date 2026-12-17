<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entries of Catálogo de cuentas NICSP: an account created, its
 * name or nature changed, deactivated (Anular) or deleted (Eliminar). The
 * reference is the account code, and the detail carries the whole account
 * so a deleted one can be rebuilt from it.
 */
final class ChartOfAccountsAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Catálogo de cuentas NICSP';

    /**
     * @param  array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}  $account  as stored
     */
    public static function created(AuditContext $context, array $account): AuditEntry
    {
        return new AuditEntry($context, AuditAction::Create, self::FUNCTION_NAME, $account['code'], new AuditDetail(self::fields($account)));
    }

    /**
     * @param  array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}  $before  as stored before the change
     */
    public static function edited(AuditContext $context, array $before, string $name, string $nature): AuditEntry
    {
        $fields = self::fields($before);
        $fields['Descripción'] = self::change($before['name'], $name);
        $fields['Naturaleza'] = self::change($before['nature'], $nature);

        return new AuditEntry($context, AuditAction::Edit, self::FUNCTION_NAME, $before['code'], new AuditDetail($fields));
    }

    /**
     * @param  array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}  $before  as stored before the change
     */
    public static function deactivated(AuditContext $context, array $before): AuditEntry
    {
        $fields = self::fields($before);
        $fields['Estado'] = self::change(ChartOfAccountsFilters::statusLabel($before['status']), ChartOfAccountsFilters::statusLabel('N'));

        return new AuditEntry($context, AuditAction::Annul, self::FUNCTION_NAME, $before['code'], new AuditDetail($fields));
    }

    /**
     * @param  array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}  $account  as stored before it was deleted
     */
    public static function deleted(AuditContext $context, array $account): AuditEntry
    {
        return new AuditEntry($context, AuditAction::Delete, self::FUNCTION_NAME, $account['code'], new AuditDetail(self::fields($account)));
    }

    /**
     * @param  array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}  $account
     * @return array<string, string>
     */
    private static function fields(array $account): array
    {
        return [
            'Cuenta' => $account['code'],
            'Descripción' => $account['name'],
            'Naturaleza' => $account['nature'],
            'Tipo' => $account['type'],
            'Centro de costo' => self::yesNo($account['cost_center']),
            'Tercero' => self::yesNo($account['third_party']),
            'Estado' => ChartOfAccountsFilters::statusLabel($account['status']),
        ];
    }

    private static function yesNo(string $flag): string
    {
        return $flag === 'S' ? 'Sí' : 'No';
    }

    /**
     * The value, or "before → after" when it changed.
     */
    private static function change(string $before, string $after): string
    {
        return $before === $after ? $after : "{$before} → {$after}";
    }
}
