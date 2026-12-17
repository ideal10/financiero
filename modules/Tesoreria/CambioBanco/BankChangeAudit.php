<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entry of a bank change: an edit of the disbursement, with the
 * disbursement and the reason as its header and the payment before and
 * after as its table.
 */
final class BankChangeAudit
{
    /**
     * @param  list<BankAccount>  $accounts  the active bank accounts, to name the banks
     */
    public static function entry(
        AuditContext $context,
        DisbursementBook $book,
        DisbursementBankDetails $current,
        BankChangeRequest $request,
        array $accounts,
    ): AuditEntry {
        $previousBank = '';
        foreach ($accounts as $account) {
            if ($account->account === $current->account) {
                $previousBank = $account->bank;
                break;
            }
        }

        return new AuditEntry(
            $context,
            AuditAction::Edit,
            $book->auditName(),
            (string) $current->number,
            new AuditDetail(
                [
                    'Egreso' => (string) $current->number,
                    'Fecha egreso' => self::displayDate($current->date),
                    $book->orderLabel() => (string) $current->paymentOrder,
                    'Tercero' => trim($current->thirdParty.' - '.$current->thirdPartyName, ' -'),
                    'Causa' => $request->reason,
                ],
                ['Dato', 'Anterior', 'Nuevo'],
                [
                    ['Forma de pago', PaymentMethod::labelOf($current->method), $request->method->label()],
                    ['Banco', $previousBank, $request->account->bank],
                    ['Cuenta contable', $current->account, $request->account->account],
                    ['No. cuenta bancaria', $current->bankAccountNumber, $request->account->number],
                    ['No. cheque / transferencia', $current->reference, $request->reference],
                ],
            ),
        );
    }

    /**
     * Y-m-d → d/m/Y, as the audit report prints its own dates.
     */
    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
