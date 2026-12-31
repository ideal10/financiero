<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * How the agreement stands once the payment AMS sends is booked: each payment
 * enters the bridge account, and each fiscal year it settles leaves it. The
 * last payment must leave the account as it was before the agreement.
 */
final class SaldoAcuerdo
{
    private const array AMOUNTS = ['total', 'paid_to_date', 'settled_to_date'];

    /**
     * @throws AmountMismatch when the last payment leaves a balance in the bridge account
     * @throws InvalidPayloadException when an AMS that speaks the contract does not say how the agreement stands
     */
    public static function assertSettled(AmsRequest $request): void
    {
        if ($request->contract === 0) {
            return;
        }

        $agreement = $request->input['agreement'] ?? null;
        if (! is_array($agreement) || ! is_bool($agreement['is_final'] ?? null)) {
            throw new InvalidPayloadException('Falta el campo agreement, con is_final.');
        }

        $amounts = [];
        foreach (self::AMOUNTS as $field) {
            $amounts[$field] = $request->cents($agreement[$field] ?? null, "agreement.{$field}");
        }

        if ($agreement['is_final'] && count(array_unique($amounts)) > 1) {
            throw new AmountMismatch(sprintf(
                'Es el último abono del acuerdo y sus valores no son iguales: total %s, abonado %s, vigencias pagadas %s.',
                ...array_map(Cents::toString(...), array_values($amounts)),
            ));
        }
    }
}
