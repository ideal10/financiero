<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\BalancePrueba\Amount;

/**
 * The amounts of one account while the Libro mayor is computed. The opening
 * balance keeps its debits and credits apart, as the legacy screen did.
 */
final class GeneralLedgerBalance
{
    public Amount $openingDebits;

    public Amount $openingCredits;

    public Amount $debits;

    public Amount $credits;

    public function __construct(public readonly string $code)
    {
        $this->openingDebits = Amount::missing();
        $this->openingCredits = Amount::missing();
        $this->debits = Amount::missing();
        $this->credits = Amount::missing();
    }

    /**
     * An account of the chart, or a parent, which starts at zero.
     */
    public static function zero(string $code): self
    {
        $balance = new self($code);
        $balance->openingDebits = Amount::read(0.0);
        $balance->openingCredits = Amount::read(0.0);
        $balance->debits = Amount::read(0.0);
        $balance->credits = Amount::read(0.0);

        return $balance;
    }

    /**
     * Whether the legacy screen could write the account to its temporary
     * table: none of its amounts is missing (an empty value broke the
     * INSERT) and some is not zero.
     */
    public function isShown(): bool
    {
        foreach ($this->amounts() as $amount) {
            if ($amount->isMissing()) {
                return false;
            }
        }
        foreach ($this->amounts() as $amount) {
            if ($amount->value() != 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<Amount>
     */
    private function amounts(): array
    {
        return [$this->openingDebits, $this->openingCredits, $this->debits, $this->credits];
    }
}
