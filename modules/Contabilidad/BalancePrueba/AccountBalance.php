<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

/**
 * The amounts of one account while the trial balance is computed.
 */
final class AccountBalance
{
    public Amount $opening;

    public Amount $debits;

    public Amount $credits;

    public function __construct(public readonly string $code)
    {
        $this->opening = Amount::missing();
        $this->debits = Amount::missing();
        $this->credits = Amount::missing();
    }

    /**
     * An account of the chart, or a parent, which starts at zero.
     */
    public static function zero(string $code): self
    {
        $balance = new self($code);
        $balance->opening = Amount::read(0.0);
        $balance->debits = Amount::read(0.0);
        $balance->credits = Amount::read(0.0);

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
