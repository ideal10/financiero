<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

/**
 * The amounts of one account while the trial balance is computed.
 */
final class SaldoCuenta
{
    public Valor $opening;

    public Valor $debits;

    public Valor $credits;

    public function __construct(public readonly string $code)
    {
        $this->opening = Valor::missing();
        $this->debits = Valor::missing();
        $this->credits = Valor::missing();
    }

    /**
     * An account of the chart, or a parent, which starts at zero.
     */
    public static function zero(string $code): self
    {
        $balance = new self($code);
        $balance->opening = Valor::read(0.0);
        $balance->debits = Valor::read(0.0);
        $balance->credits = Valor::read(0.0);

        return $balance;
    }

    /**
     * Whether the legacy screen listed it: some amount is not zero, and
     * none is missing (its temporary table refused such a row).
     */
    public function isShown(): bool
    {
        if ($this->opening->isMissing() || $this->debits->isMissing() || $this->credits->isMissing()) {
            return false;
        }

        return $this->opening->value() != 0 || $this->debits->value() != 0 || $this->credits->value() != 0;
    }
}
