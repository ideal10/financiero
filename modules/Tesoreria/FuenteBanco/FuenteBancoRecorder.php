<?php

declare(strict_types=1);

namespace Modules\Tesoreria\FuenteBanco;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Guarda las cuentas de una fuente, o las fuentes de una cuenta, en
 * `teso_banco_fuente`: agrega las que faltan y quita las que sobran.
 */
final class FuenteBancoRecorder
{
    public const string AUDIT_FUNCTION = 'Relación fuente - banco';

    public const string STALE = 'Alguien más cambió esta relación mientras usted la editaba. Vuelva a abrirla para ver cómo quedó.';

    public const string UNCHANGED = 'No hay cambios para guardar.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  bool  $canAdd  si quien guarda puede agregar
     * @param  bool  $canRemove  si puede quitar
     * @return array{added: int, removed: int}
     *
     * @throws InvalidFuenteBanco
     */
    public function save(CambioRelacion $change, bool $canAdd, bool $canRemove, AuditContext $audit): array
    {
        $this->connection->begin_transaction();
        try {
            $current = $this->related($change);
            if ($current !== $change->seen) {
                throw new InvalidFuenteBanco(self::STALE);
            }
            $added = array_values(array_diff($change->chosen, $current));
            $removed = array_values(array_diff($current, $change->chosen));
            if ($added === [] && $removed === []) {
                throw new InvalidFuenteBanco(self::UNCHANGED);
            }
            if (($added !== [] && ! $canAdd) || ($removed !== [] && ! $canRemove)) {
                throw new InvalidFuenteBanco('No tiene permiso para '.($added !== [] && ! $canAdd ? 'agregar' : 'quitar').' relaciones.');
            }
            // Lo que ya estaba se conserva aunque hoy no se pudiera agregar.
            if ($added !== []) {
                $this->validate($change->side, [$change->code]);
                $this->validate($change->side->other(), $added);
            }

            $names = $this->names($change->side->other(), [...$added, ...$removed]);
            $own = $change->side->value;
            $other = $change->side->other()->value;
            foreach ($added as $code) {
                Query::execute($this->connection, "INSERT INTO teso_banco_fuente ({$own}, {$other}) VALUES (?, ?)", [$change->code, $code]);
            }
            foreach ($removed as $code) {
                Query::execute($this->connection, "DELETE FROM teso_banco_fuente WHERE {$own} = ? AND {$other} = ?", [$change->code, $code]);
            }

            $line = static fn (string $code): array => [$code, $names["_{$code}"] ?? ''];
            (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $change->code, AuditDetail::changes(
                [$change->side->label() => trim($change->code.' - '.($this->names($change->side, [$change->code])["_{$change->code}"] ?? ''), ' -')],
                [],
                [],
                [$change->side->other()->label(), 'Nombre'],
                array_map($line, $removed),
                array_map($line, $added),
            )));
            $this->connection->commit();

            return ['added' => count($added), 'removed' => count($removed)];
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * Lo que hay guardado, bloqueado hasta terminar.
     *
     * @return list<string>
     */
    private function related(CambioRelacion $change): array
    {
        $codes = array_unique(array_map(strval(...), array_column(
            Query::select($this->connection, "SELECT {$change->side->other()->value} AS codigo FROM teso_banco_fuente WHERE {$change->side->value} = ? FOR UPDATE", [$change->code]),
            'codigo',
        )));
        sort($codes, SORT_STRING);

        return $codes;
    }

    /**
     * @param  non-empty-list<string>  $codes
     *
     * @throws InvalidFuenteBanco si alguno no existe o no se puede usar
     */
    private function validate(LadoRelacion $side, array $codes): void
    {
        $names = $this->names($side, $codes, usableOnly: true);
        $missing = array_filter($codes, static fn (string $code): bool => ! isset($names["_{$code}"]));
        if ($missing !== []) {
            throw new InvalidFuenteBanco($side === LadoRelacion::Fuente
                ? 'No están en el catálogo de fuentes vigente: '.implode(', ', $missing).'.'
                : 'Son cuentas inactivas o sin tercero o cuenta contable: '.implode(', ', $missing).'.');
        }
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, string>  "_código" => nombre
     */
    private function names(LadoRelacion $side, array $codes, bool $usableOnly = false): array
    {
        $marks = implode(', ', array_fill(0, count($codes), '?'));
        // Las mismas condiciones de EgresoCatalog::bankAccounts().
        $sql = $side === LadoRelacion::Fuente
            ? "SELECT codigo_fuente AS codigo, nombre FROM ccpet_fuentes_cuipo WHERE version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo) AND codigo_fuente IN ({$marks})"
            : "SELECT b.cuenta AS codigo, CONCAT(b.ncuentaban, ' ', IFNULL(c.nombre, '')) AS nombre FROM tesobancosctas b LEFT JOIN cuentasnicsp c ON c.cuenta = b.cuenta LEFT JOIN terceros t ON t.cedulanit = b.tercero WHERE b.cuenta IN ({$marks})"
                .($usableOnly ? " AND b.estado = 'S' AND c.cuenta IS NOT NULL AND t.cedulanit IS NOT NULL" : '');
        $names = [];
        foreach (Query::select($this->connection, $sql, $codes) as $row) {
            $names["_{$row['codigo']}"] = trim((string) $row['nombre']);
        }

        return $names;
    }
}
