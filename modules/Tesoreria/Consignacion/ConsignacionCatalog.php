<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use mysqli;

/**
 * Lo que la pantalla de consignaciones consulta: las cuentas bancarias y los
 * centros de costo activos, y la cuenta de caja de los parámetros de Tesorería.
 */
final class ConsignacionCatalog
{
    private readonly RecaudoCatalog $catalog;

    public function __construct(private readonly mysqli $connection)
    {
        $this->catalog = new RecaudoCatalog($connection);
    }

    /**
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(): array
    {
        return $this->catalog->bankAccounts();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return $this->catalog->costCenters();
    }

    /**
     * La cuenta contable de la que sale el dinero (`tesoparametros.cuentacaja`);
     * vacía si la entidad no la ha configurado.
     */
    public function cashAccount(): string
    {
        return trim(ParametrosContables::load($this->connection)->cashAccount);
    }
}
