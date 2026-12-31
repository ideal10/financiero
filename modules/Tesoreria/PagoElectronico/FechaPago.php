<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoElectronico;

use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use mysqli;

/**
 * The date of an electronic payment's voucher and who must have it open: the
 * day it was paid (`paid_on`), for the user AMS names (staff retrying it) or
 * for at least one user when AMS sends it by itself.
 *
 * An AMS older than the bridge contract does not say when it was paid: its
 * voucher is of today, and no closed period stops it, as it always was.
 */
final readonly class FechaPago
{
    private function __construct(public string $date, public WriteGuard $guard)
    {
    }

    /**
     * @throws InvalidPayloadException when an AMS that speaks the contract sends no valid `paid_on`
     */
    public static function of(mysqli $connection, AmsRequest $request): self
    {
        return $request->contract === 0
            ? new self(date('Y-m-d'), WriteGuard::amsElectronicPayment())
            : new self($request->date('paid_on'), UsuarioAms::guardOrAnyUser($connection, $request->input));
    }
}
