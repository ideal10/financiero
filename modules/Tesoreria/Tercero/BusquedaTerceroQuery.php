<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The search of teso-buscaterceros.php (get_data_search() of the deleted
 * vue/terceros/model/terceros.php, filtered in the browser), also for the
 * module copies of the screen.
 *
 * Kept, each with a test: every third party, active or not, newest id
 * first; the company name and the four names in capitals, the names joined
 * by single spaces; the text matches part of the document, the company name
 * or the names.
 *
 * Deliberate differences, each with a test: the server filters and pages the
 * list (the legacy screen loaded every third party into the browser), and it
 * can be narrowed to a type of third party and to active or inactive ones.
 */
final readonly class BusquedaTerceroQuery
{
    private const string NAMES = "CONCAT_WS(' ', NULLIF(TRIM(nombre1), ''), NULLIF(TRIM(nombre2), ''), NULLIF(TRIM(apellido1), ''), NULLIF(TRIM(apellido2), ''))";

    /** The types a search can ask for, which are also their columns, with their names. */
    public const array TYPES = ['contribuyente' => 'Contribuyentes', 'proveedor' => 'Proveedores', 'empleado' => 'Empleados'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int|null  $perPage  null lists every third party
     * @param  string  $type  a key of TYPES; anything else does not filter
     * @param  string  $status  'S' for active, 'N' for inactive; anything else does not filter
     * @return array{rows: list<TerceroEncontrado>, total: int}
     */
    public function search(string $text = '', ?int $perPage = 25, int $page = 1, string $type = '', string $status = ''): array
    {
        $total = $this->filtered($text, $type, $status)->count();
        $query = $this->filtered($text, $type, $status)
            ->select('id_tercero', 'cedulanit', 'estado')
            ->selectRaw('UPPER(razonsocial) AS razon, UPPER('.self::NAMES.') AS nombre')
            ->orderByDesc('id_tercero');
        if ($perPage !== null) {
            $query->forPage(max(1, $page), $perPage);
        }

        $rows = array_map(static fn (object $row): TerceroEncontrado => new TerceroEncontrado(
            (int) $row->id_tercero,
            (string) $row->cedulanit,
            (string) ($row->razon ?? ''),
            (string) preg_replace('/\s+/', ' ', trim((string) ($row->nombre ?? ''))),
            (string) $row->estado,
        ), $query->get()->all());

        return ['rows' => $rows, 'total' => $total];
    }

    private function filtered(string $text, string $type, string $status): Builder
    {
        $query = $this->db->table('terceros');
        $text = trim($text);
        if ($text !== '') {
            $like = '%'.addcslashes($text, '\\%_').'%';
            $query->where(fn (Builder $where) => $where
                ->where('cedulanit', 'like', $like)
                ->orWhere('razonsocial', 'like', $like)
                ->orWhereRaw(self::NAMES.' LIKE ?', [$like]));
        }
        if (isset(self::TYPES[$type])) {
            $query->where($type, '1');
        }
        if ($status === 'S' || $status === 'N') {
            $query->where('estado', $status === 'S' ? '=' : '<>', 'S');
        }

        return $query;
    }
}
