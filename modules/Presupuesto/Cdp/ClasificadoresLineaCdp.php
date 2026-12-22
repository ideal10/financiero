<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * The classifier rules every new CDP line meets, as the CDP básico screen
 * checked them: a known expense type, and a CPC when its account takes one,
 * of the account's family (its first digit is the account's last one).
 * Además, el CPC tiene que ser del último nivel: de 7 dígitos, o de 5 en
 * servicios cuando no tiene códigos de 7 debajo
 * (CdpBasicoCatalog::isSelectableCpcCode()).
 */
final readonly class ClasificadoresLineaCdp
{
    public function __construct(private CdpBasicoCatalog $catalog)
    {
    }

    /**
     * @param  array<string, string>  $expenseTypes  name by id
     *
     * @throws InvalidCdpBasico
     */
    public function check(CdpBasicoLine $line, array $expenseTypes): void
    {
        if (! isset($expenseTypes[$line->expenseType])) {
            throw new InvalidCdpBasico('Falta escoger el tipo de gasto.');
        }
        $classifier = $this->catalog->cpcClassifier($line->account);
        if ($classifier !== '' && $line->cpc === '') {
            throw new InvalidCdpBasico('Falta escoger el código CPC.');
        }
        if ($line->cpc !== '' && ($line->cpc[0] !== substr($line->account, -1) || $this->catalog->cpcName($line->cpc) === null)) {
            throw new InvalidCdpBasico('Código CPC equivocado. Este código no pertenece a esta cuenta ccpet.');
        }
        if ($line->cpc !== '' && $classifier !== '' && ! $this->catalog->isSelectableCpcCode($classifier, $line->cpc)) {
            throw new InvalidCdpBasico('Código CPC equivocado. Escoja el código CPC del último nivel ('.$line->cpc.' tiene códigos más largos).');
        }
    }
}
