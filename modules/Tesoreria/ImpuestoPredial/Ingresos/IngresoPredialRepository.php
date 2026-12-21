<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Illuminate\Database\ConnectionInterface;

/**
 * Reads the property tax income codes for Buscar, with the queries of
 * teso-buscaingresosPredial.php (deleted):
 *
 *   - rows whose `estado` is not empty, ordered by `codigo` as a string;
 *   - the text filter is LIKE '%text%' over CONCAT_WS(' ', codigo, nombre);
 *   - "Presupuesto" and "Concepto" come from the code's FIRST active line of
 *     module 4 in `tesoingresos_predial_det` (no ORDER BY, so InnoDB's primary
 *     key order: the lowest `id_det`), whatever its `vigencia`. Kept: it is
 *     usually an old year's line, not the latest one the accounting
 *     (ContabilizacionReciboCaja, ReflejoPredial) uses;
 *   - `modulo = 4` compares the varchar column with a number, so "04" matches.
 *
 * find() loads a code as teso-editaingresosPredial.php did: the lines of
 * module 4 whose `vigencia` is the latest of ANY line of the code, whatever
 * their state, ordered by budget account.
 */
final readonly class IngresoPredialRepository
{
    public function __construct(private ConnectionInterface $db, private ?IngresoPredialCatalog $catalog = null)
    {
    }

    public function find(string $code): ?IngresoPredialDetalle
    {
        if ($code === '') {
            return null;
        }
        $row = $this->db->table('tesoingresos_predial')->select('codigo', 'nombre', 'estado')->where('codigo', $code)->first();
        if ($row === null) {
            return null;
        }
        $code = (string) $row->codigo;
        $year = (string) ($this->db->table('tesoingresos_predial_det')->where('codigo', $code)->max('vigencia') ?? '');
        $stored = $this->db->table('tesoingresos_predial_det')
            ->select('concepto', 'cuentapres', 'cuenta_clasificadora', 'fuente', 'porcentaje')
            ->where('codigo', $code)
            ->whereRaw('modulo = 4')
            ->where('vigencia', $year)
            ->orderBy('cuentapres')
            ->orderBy('id_det')
            ->get()->all();

        return new IngresoPredialDetalle(
            $code,
            (string) $row->nombre,
            (string) $row->estado,
            $year,
            array_map(fn (object $line): array => [
                'line' => IngresoPredialLinea::fromRow($line),
                'concept_name' => (string) $this->catalog?->conceptName((string) $line->concepto),
                'account_name' => (string) $this->catalog?->accountName((string) $line->cuentapres),
            ], $stored),
        );
    }

    /**
     * The code Crear will most likely save (IngresoPredialRecorder numbers it
     * again when saving).
     */
    public function nextCode(): string
    {
        $largest = $this->db->table('tesoingresos_predial')->whereRaw("codigo NOT REGEXP '^[a-z]'")->selectRaw('MAX(CAST(codigo AS INT)) AS ultimo')->value('ultimo');

        return IngresoPredialRecorder::nextCode($largest);
    }

    /**
     * The codes before and after $code in string order, as the legacy arrows went.
     *
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $code): array
    {
        $previous = $this->db->table('tesoingresos_predial')->where('codigo', '<', $code)->orderByDesc('codigo')->value('codigo');
        $next = $this->db->table('tesoingresos_predial')->where('codigo', '>', $code)->orderBy('codigo')->value('codigo');

        return ['previous' => $previous === null ? null : (string) $previous, 'next' => $next === null ? null : (string) $next];
    }

    /**
     * @return list<IngresoPredial>
     */
    public function search(IngresoPredialSearch $search): array
    {
        $query = $this->db->table('tesoingresos_predial')
            ->select('codigo', 'nombre', 'estado', 'tipoIngreso')
            ->where('estado', '<>', '')
            ->orderBy('codigo');
        if ($search->text !== '') {
            $query->whereRaw("CONCAT_WS(' ', codigo, nombre) LIKE ?", ['%'.$search->text.'%']);
        }
        $rows = $query->get()->all();
        if ($rows === []) {
            return [];
        }

        $firstLines = [];
        $lines = $this->db->table('tesoingresos_predial_det')
            ->select('codigo', 'concepto', 'cuentapres')
            ->where('estado', 'S')
            ->whereRaw('modulo = 4')
            ->whereIn('codigo', array_map(static fn (object $row): string => (string) $row->codigo, $rows))
            ->orderBy('id_det')
            ->get()->all();
        foreach ($lines as $line) {
            $firstLines[self::key((string) $line->codigo)] ??= $line;
        }

        return array_map(
            static fn (object $row): IngresoPredial => IngresoPredial::fromRow($row, $firstLines[self::key((string) $row->codigo)] ?? null),
            $rows,
        );
    }

    /**
     * A code as the collation compares it (case and trailing spaces ignored),
     * so a line matches its code as the legacy `codigo = '…'` did.
     */
    private static function key(string $code): string
    {
        return mb_strtolower(rtrim($code));
    }
}
