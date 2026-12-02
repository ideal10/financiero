<?php

namespace App\Treasury;

use mysqli;

/**
 * The treasury accounts property-tax accounting reads from financiero's
 * one-row `tesoparametros` table, under English names.
 */
final class TreasuryParameters
{
    /** @var string bridge account (`cuentapuente`) agreement payments settle against */
    public $bridgeAccount;

    /** @var string cash account (`cuentacaja`) for payments collected in cash */
    public $cashAccount;

    public function __construct(string $bridgeAccount, string $cashAccount)
    {
        $this->bridgeAccount = $bridgeAccount;
        $this->cashAccount = $cashAccount;
    }

    public static function load(mysqli $con): self
    {
        $result = $con->query('SELECT cuentapuente, cuentacaja FROM tesoparametros LIMIT 1');
        $row = ($result ? $result->fetch_assoc() : null) ?: [];

        return new self(
            (string) ($row['cuentapuente'] ?? ''),
            (string) ($row['cuentacaja'] ?? '')
        );
    }
}
