<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

use App\Query;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\NombresCuentas;
use mysqli;

/** The accounts of the F01 with their full names, saved (chipcarga_det) or not. */
final readonly class ClasificacionRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * A balance as it would be saved, without saving it.
     *
     * @return list<FilaClasificacion> by account, as rows() gives them
     */
    public function ofBalance(BalancePruebaResult $balance): array
    {
        $names = (new NombresCuentas($this->connection))->of(array_map(static fn (BalancePruebaLine $line): string => $line->accountCode, $balance->lines));
        $rows = array_map(static fn (BalancePruebaLine $line): FilaClasificacion => new FilaClasificacion(
            $line->accountCode,
            $names[$line->accountCode] ?? '',
            FilaClasificacion::amount($line->openingBalance),
            FilaClasificacion::amount($line->debits),
            FilaClasificacion::amount($line->credits),
            FilaClasificacion::amount($line->closingBalance),
        ), $balance->lines);
        usort($rows, static fn (FilaClasificacion $a, FilaClasificacion $b): int => strcmp($a->code, $b->code));

        return $rows;
    }

    /**
     * What "Clasificar cuentas" saved.
     *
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
