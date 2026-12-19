<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The search of teso-buscaterceros.php (get_data_search() of
 * vue/terceros/model/terceros.php, filtered in the browser).
 *
 * Kept, each with a test: every third party, active or not, newest id
 * first; the company name and the four names in capitals, the names joined
 * by single spaces; the text matches part of the document, the company name
 * or the names.
 *
 * Deliberate difference, with a test: the server filters and pages the list
 * (the legacy screen loaded every third party into the browser).
 */
final readonly class BusquedaTerceroQuery
{
    private const string NAMES = "CONCAT_WS(' ', NULLIF(TRIM(nombre1), ''), NULLIF(TRIM(nombre2), ''), NULLIF(TRIM(apellido1), ''), NULLIF(TRIM(apellido2), ''))";

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int|null  $perPage  null lists every third party
     * @return array{rows: list<TerceroEncontrado>, total: int}
     */
    public function search(string $text = '', ?int $perPage = 25, int $page = 1): array
    {
        $total = $this->filtered($text)->count();
        $query = $this->filtered($text)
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

    private function filtered(string $text): Builder
    {
        $query = $this->db->table('terceros');
        $text = trim($text);
        if ($text !== '') {
            $like = '%'.$text.'%';
            $query->where(fn (Builder $where) => $where
                ->where('cedulanit', 'like', $like)
                ->orWhere('razonsocial', 'like', $like)
                ->orWhereRaw(self::NAMES.' LIKE ?', [$like]));
        }

        return $query;
    }
}
