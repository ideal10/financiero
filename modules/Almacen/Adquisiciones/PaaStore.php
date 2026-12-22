<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Query;
use mysqli;

/**
 * Writes `contraplancompras` for the bulk load and the screens, inside the
 * transaction its caller opened.
 */
final readonly class PaaStore
{
    public const string ACTIVE = 'S';

    public const string ANNULLED = 'N';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * The year's greatest number plus one, annulled entries included. Locks
     * the year's entries, so two users never get the same number.
     */
    public function nextNumber(string $fiscalYear): int
    {
        return 1 + (int) (Query::select(
            $this->connection,
            'SELECT MAX(CONVERT(codplan, SIGNED)) AS ultimo FROM contraplancompras WHERE vigencia = ? FOR UPDATE',
            [$fiscalYear],
        )[0]['ultimo'] ?? 0);
    }

    /**
     * @return int the new row's id
     */
    public function insert(int $number, string $fiscalYear, DatosPaa $entry, string $userDocument): int
    {
        $line = $entry->line;
        Query::execute(
            $this->connection,
            'INSERT INTO contraplancompras (codplan, vigencia, fecharegistro, codelaboradopor, codigosunspsc, descripcion, fechaestinicio, duracionest, dias,
                modalidad, fuente, valortotalest, valorestvigactual, requierevigfut, estadovigfut, estado, contacto_respon, clasificador)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'\')',
            [
                $number, $fiscalYear, $entry->registeredOn, $userDocument, implode('-', $line->codes), $line->description, $entry->startDate, $line->months, $line->days,
                $line->method, $line->source, $line->total, $line->currentYear, $line->futureYears, $line->futureStatus, self::ACTIVE, $line->responsible,
            ],
        );

        return (int) $this->connection->insert_id;
    }

    public function update(int $id, DatosPaa $entry): void
    {
        $line = $entry->line;
        Query::execute(
            $this->connection,
            'UPDATE contraplancompras SET fecharegistro = ?, codigosunspsc = ?, descripcion = ?, fechaestinicio = ?, duracionest = ?, dias = ?, modalidad = ?, fuente = ?,
                valortotalest = ?, valorestvigactual = ?, requierevigfut = ?, estadovigfut = ?, contacto_respon = ? WHERE id = ?',
            [
                $entry->registeredOn, implode('-', $line->codes), $line->description, $entry->startDate, $line->months, $line->days, $line->method, $line->source,
                $line->total, $line->currentYear, $line->futureYears, $line->futureStatus, $line->responsible, $id,
            ],
        );
    }

    public function annul(int $id): void
    {
        Query::execute($this->connection, 'UPDATE contraplancompras SET estado = ? WHERE id = ?', [self::ANNULLED, $id]);
    }

    /**
     * The entry's row, locked until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        return Query::select($this->connection, 'SELECT * FROM contraplancompras WHERE id = ? FOR UPDATE', [$id])[0] ?? null;
    }
}
