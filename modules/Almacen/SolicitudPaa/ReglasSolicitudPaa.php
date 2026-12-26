<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaStore;
use mysqli;

/**
 * What a request must follow, checked when it is saved and again when it is
 * approved, with the entry locked both times.
 */
final readonly class ReglasSolicitudPaa
{
    private SaldoPaaQuery $balances;

    private SolicitudPaaStore $store;

    private PaaStore $plan;

    public function __construct(mysqli $connection, private PaaCatalog $catalog)
    {
        $this->balances = new SaldoPaaQuery($connection);
        $this->store = new SolicitudPaaStore($connection);
        $this->plan = new PaaStore($connection);
    }

    /**
     * The entry, locked, when requests about it can still be made.
     *
     * @throws InvalidPaa
     */
    public function lockEntry(int $planId): Paa
    {
        $row = $this->plan->lock($planId);
        $entry = $row === null ? throw new InvalidPaa('El PAA no existe.') : Paa::fromRow($row);
        if ($entry->isAnnulled()) {
            throw new InvalidPaa("El PAA {$entry->number} está anulado.");
        }
        if (! in_array($entry->fiscalYear, $this->catalog->fiscalYears(), true)) {
            throw new InvalidPaa("La vigencia {$entry->fiscalYear} está bloqueada.");
        }

        return $entry;
    }

    /**
     * @param  int  $requestId  the request being edited or approved, 0 when new
     *
     * @throws InvalidPaa
     */
    public function assertValid(Paa $entry, DatosSolicitudCertificado|DatosModificacionPaa $data, int $requestId): void
    {
        $balance = $this->balances->of($entry, $requestId);
        if ($data instanceof DatosSolicitudCertificado) {
            $data->assertValid($entry, $balance);

            return;
        }

        // One at a time: each proposes the whole entry, so the second would undo the first.
        $other = $this->store->openModification($entry->id, $requestId);
        if ($other !== null) {
            throw new InvalidPaa("El PAA {$entry->number} ya tiene la modificación {$other} en trámite.");
        }
        $data->assertValid($entry, $balance, $this->balances->codesInUse($entry), $this->catalog);
    }
}
