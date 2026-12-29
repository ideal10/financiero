<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

use App\Query;
use Modules\Contabilidad\Contraloria\NombresCuentas;
use mysqli;

/** The balance saved by "Clasificar cuentas" (chipcarga_det), one row per account. */
final readonly class ClasificacionRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<FilaClasificacion> with each account's full name
     */
    public function rows(string $year, string $period): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT cuenta, SUM(saldoinicial) AS inicial, SUM(debitos) AS debitos, SUM(creditos) AS creditos, SUM(saldofinal) AS final
             FROM chipcarga_det WHERE vigencia = ? AND periodo = ? GROUP BY cuenta',
            [$year, $period],
        );
        $names = (new NombresCuentas($this->connection))->of(array_map(static fn (array $row): string => (string) $row['cuenta'], $rows));
        $amount = static fn (mixed $value): string => is_float($value) ? (string) json_encode($value) : (string) $value;

        return array_map(static fn (array $row): FilaClasificacion => new FilaClasificacion(
            (string) $row['cuenta'],
            $names[(string) $row['cuenta']] ?? '',
            $amount($row['inicial']),
            $amount($row['debitos']),
            $amount($row['creditos']),
            $amount($row['final']),
        ), $rows);
    }
}
