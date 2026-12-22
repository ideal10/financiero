<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

/**
 * Brings the tables of the filings and the tasks of every database to the
 * same shape, for migration 2026_12_22_000097.
 *
 * Some databases kept `tipot` as a number: 'RA' and 'TR' were both stored
 * as 0, so a task and a filing with the same number were taken for each
 * other. It becomes the enum of the rest, with the value the type of the
 * filing gives (`plantiporadicacion.radotar`: TA is a task). A responsible
 * or a file only follows a task when no filing has its number.
 *
 * It works on the connection a migration receives (the legacy Mysql:
 * select, select_all, update). Running it again changes nothing.
 */
final readonly class EsquemaRadicacion
{
    /** The longest answer, consult or activity a responsible's row keeps. */
    public const int TEXT_LENGTH = 1000;

    /** table => the column with the number of its filing. */
    private const array KEYS = ['planacradicacion' => 'numeror', 'planacresponsables' => 'codradicacion', 'planacarchivosad' => 'idradicacion'];

    /**
     * @param  object  $con  the legacy Mysql connection, or one with its select/select_all/update
     */
    public function __construct(private object $con)
    {
    }

    public function upgrade(): void
    {
        foreach (self::KEYS as $table => $key) {
            if ($this->needsKind($table)) {
                $this->con->update("ALTER TABLE {$table} MODIFY tipot VARCHAR(2) NOT NULL", []);
                $this->con->update($table === 'planacradicacion' ? $this->kindOfFilings() : $this->kindByNumber($table, $key), []);
                $this->con->update("ALTER TABLE {$table} MODIFY tipot ENUM('RA','TR') NOT NULL", []);
            }
        }

        foreach (['respuesta', 'consulta'] as $column) {
            $type = $this->type('planacresponsables', $column);
            if (preg_match('/^varchar\((\d+)\)/i', $type, $match) === 1 && (int) $match[1] < self::TEXT_LENGTH) {
                $this->con->update("ALTER TABLE planacresponsables MODIFY {$column} VARCHAR(".self::TEXT_LENGTH.') NOT NULL', []);
            }
        }

        $this->con->update('CREATE TABLE IF NOT EXISTS planarchresponsables (codigo DOUBLE NOT NULL, codresponsable DOUBLE NOT NULL, nomarchivo VARCHAR(100) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1', []);
    }

    private function needsKind(string $table): bool
    {
        $type = $this->type($table, 'tipot');

        return $type !== '' && ! str_starts_with(strtolower($type), 'enum');
    }

    private function kindOfFilings(): string
    {
        return "UPDATE planacradicacion r LEFT JOIN plantiporadicacion t ON t.codigo = r.tipor SET r.tipot = IF(t.radotar = 'TA', 'TR', 'RA')";
    }

    private function kindByNumber(string $table, string $key): string
    {
        return "UPDATE {$table} x LEFT JOIN (SELECT numeror, MIN(IF(tipot = 'TR', 1, 0)) AS tarea FROM planacradicacion GROUP BY numeror) r ON r.numeror = x.{$key}
            SET x.tipot = IF(r.tarea = 1, 'TR', 'RA')";
    }

    /** The column's type, empty when the table or the column is missing. */
    private function type(string $table, string $column): string
    {
        $row = $this->con->select('SELECT COLUMN_TYPE AS tipo FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column]);

        return is_array($row) ? (string) ($row['tipo'] ?? '') : '';
    }
}
