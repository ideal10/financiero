<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entry of a save of Contabilidad > Herramientas > Nivel de
 * cuentas: the levels as they were saved.
 */
final class AccountLevelsAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Nivel de cuentas';

    public static function edited(AuditContext $context, AccountLevels $levels): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            '1',
            new AuditDetail(
                ['Niveles' => (string) count($levels->levels)],
                ['Nivel', 'Dígitos', 'Posiciones'],
                array_map(
                    fn (AccountLevel $level): array => [(string) $level->level, (string) $level->digits, (string) $level->positions],
                    $levels->levels,
                ),
            ),
        );
    }
}
