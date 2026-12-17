<?php

namespace Modules\Tesoreria;

use mysqli;

/**
 * The treasury accounts property-tax accounting reads from financiero's
 * one-row `tesoparametros` table, under English names.
 */
final class ParametrosContables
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

    /**
     * Whether treasury payments are accounted through accounts payable
     * (`tesoparametros.conta_pago` = 1), as the legacy Estado comprobantes
     * menu read it to pick its withholdings comparison.
     */
    public static function paysThroughPayables(mysqli $con): bool
    {
        $result = $con->query('SELECT conta_pago FROM tesoparametros');
        $value = ($result ? $result->fetch_row() : null)[0] ?? null;

        return is_numeric($value) && $value == 1;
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
