<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

/** Una obligación de un RP que no se ha pagado del todo: una orden de pago o la aprobación de una nómina. */
final readonly class ObligacionPendiente
{
    /**
     * @param  string  $numero  el de `tesoordenpago.id_orden` o el de `humnomina_aprobado.id_aprob`
     * @param  float|null  $saldo  null en la nómina: su obligación es la del RP completo
     */
    public function __construct(public string $numero, public ?float $saldo, public bool $nomina = false)
    {
    }

    /**
     * @return array{numero: string, saldo: float|null, nomina: bool}
     */
    public function toArray(): array
    {
        return ['numero' => $this->numero, 'saldo' => $this->saldo, 'nomina' => $this->nomina];
    }
}
