<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\PeriodoCerrado;

/**
 * Who writes a voucher, for the closed-period check every write passes
 * (`bloqueos()` in funciones.inc, Modules\Contabilidad\PeriodoCerrado): the user
 * must be allowed to change documents of every date the write touches.
 *
 * The only writes without the check are the electronic payments AMS posts
 * (api/electronic-payment-voucher.php, api/ica-electronic-payment-voucher.php):
 * the bank has already collected the money, whatever the period. Their reversal
 * (api/electronic-payment-voucher-reversal.php) skips it too, unless AMS names
 * the user who made it.
 */
final readonly class WriteGuard
{
    public const string CLOSED_PERIOD = 'Fecha de comprobante se encuentra bloqueada!';

    public const string USER_REQUIRED = 'No se identificó el usuario que registra el comprobante.';

    private function __construct(
        private ?PeriodoCerrado $closedPeriod,
        public string $userDocument,
    ) {
    }

    /**
     * The user's document (`usuarios.cc_usu`, the session's `cedulausu`).
     */
    public static function forUser(PeriodoCerrado $closedPeriod, string $userDocument): self
    {
        return new self($closedPeriod, trim($userDocument));
    }

    /**
     * An electronic payment AMS posts or reverses, which no closed period stops.
     */
    public static function amsElectronicPayment(): self
    {
        return new self(null, '');
    }

    /**
     * @param  list<string>  $dates  Y-m-d
     *
     * @throws InvalidComprobanteWrite when the user is missing or may not change one of the dates
     */
    public function assertOpen(array $dates): void
    {
        if ($this->closedPeriod === null) {
            return;
        }
        if ($this->userDocument === '') {
            throw new InvalidComprobanteWrite(self::USER_REQUIRED);
        }
        foreach (array_unique($dates) as $date) {
            if (! $this->closedPeriod->isOpenFor($this->userDocument, $date)) {
                throw new InvalidComprobanteWrite(self::CLOSED_PERIOD);
            }
        }
    }
}
