<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use Closure;

/**
 * The audit entry of a save of Parametrización > Parámetros Tesorería: the
 * settings as they were saved, with the cash boxes as its table.
 */
final class ParametrosTesoreriaAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Parámetros de tesorería';

    /**
     * @param  Closure(string): string  $accountName  the name of an account of the chart
     * @param  string  $incomeName  el nombre del ingreso del mayor valor pagado
     */
    public static function edited(AuditContext $context, ParametrosTesoreria $settings, Closure $accountName, string $incomeName = ''): AuditEntry
    {
        $account = fn (string $code): string => trim($code.' - '.$accountName($code), ' -');

        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            '1',
            new AuditDetail(
                [
                    'Tesorero' => trim($settings->treasurer.' - '.$settings->treasurerName, ' -'),
                    'Contabiliza retenciones' => match ($settings->withholdingsPostedIn) {
                        ParametrosTesoreria::WITHHOLDINGS_IN_PAYABLES => 'Cuentas por pagar',
                        ParametrosTesoreria::WITHHOLDINGS_IN_DISBURSEMENTS => 'Egresos',
                        default => '',
                    },
                    'Cuenta traslados bancarios' => $account($settings->transferAccount),
                    'Cuenta a miles' => $account($settings->thousandsAccount),
                    'Cuenta puente' => $account($settings->bridgeAccount),
                    'Cuenta menor valor pagado' => $account($settings->receiptAdjustments->shortAccount),
                    'Tope menor valor pagado' => $settings->receiptAdjustments->shortLimit > 0 ? AuditDetail::amount($settings->receiptAdjustments->shortLimit) : '',
                    'Ingreso mayor valor pagado' => trim($settings->receiptAdjustments->excessIncome.' - '.$incomeName, ' -'),
                    'Cuenta saldos a favor' => $account($settings->receiptAdjustments->creditAccount),
                ],
                ['Caja', 'Cuenta', 'Principal', 'Estado'],
                array_map(fn (Caja $cashBox): array => [
                    $cashBox->name,
                    $account($cashBox->account),
                    $cashBox->isPrimary ? 'Sí' : 'No',
                    $cashBox->isActive ? 'Activa' : 'Inactiva',
                ], $settings->cashBoxes),
            ),
        );
    }
}
