<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria;

use App\Query;
use mysqli;

/** The names of accounts of the NICSP chart, whatever their state. */
final readonly class NombresCuentas
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @param  list<string>  $codes
     * @return array<array-key, string> by code
     */
    public function of(array $codes): array
    {
        $names = [];
        foreach (array_chunk($codes, 500) as $chunk) {
            $rows = Query::select(
                $this->connection,
                'SELECT cuenta, nombre FROM cuentasnicsp WHERE cuenta IN ('.implode(', ', array_fill(0, count($chunk), '?')).')',
                $chunk,
            );
            foreach ($rows as $row) {
                $names[(string) $row['cuenta']] = (string) $row['nombre'];
            }
        }

        return $names;
    }
}
