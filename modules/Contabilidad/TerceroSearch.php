<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;

/**
 * Finds active third parties (`terceros`) by a part of their document or
 * name, in the order of the legacy picker (terceros-ventana1.php): by
 * surnames, then names.
 */
final class TerceroSearch
{
    /** The most third parties one search returns. */
    public const int LIMIT = 100;

    /** `terceros.persona`. */
    public const array PERSONS = ['1' => 'Jurídica', '2' => 'Natural'];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param  bool  $onlyActive  false for what is asked of a third party of the past, such as a certificate
     * @return list<array{document: string, name: string}>
     */
    public function search(string $term, bool $onlyActive = true): array
    {
        return $this->db->table('terceros')
            ->select(['cedulanit', ...TerceroRecord::NAME_COLUMNS])
            ->when($onlyActive, static fn ($query) => $query->where('estado', 'S'))
            ->whereRaw("CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) LIKE ?", ['%'.trim($term).'%'])
            ->orderBy('apellido1')
            ->orderBy('apellido2')
            ->orderBy('nombre1')
            ->orderBy('nombre2')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (object $row): array => [
                'document' => (string) $row->cedulanit,
                'name' => TerceroRecord::name($row),
            ])
            ->all();
    }

    /**
     * For the pickers that tell third parties apart: every word of $term must
     * be in the document or the name, in any order, and $person ('1' or '2',
     * '' for both) narrows it. The one with exactly that document goes first,
     * then the order of search(). `total` counts the ones past LIMIT too.
     *
     * @return array{data: list<array{document: string, name: string, document_type: string, person: string, contact: string}>, total: int}
     */
    public function find(string $term, string $person = ''): array
    {
        $query = $this->db->table('terceros as t')->where('t.estado', 'S');
        foreach (preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $query->whereRaw("CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial, t.cedulanit) LIKE ?", ['%'.addcslashes($word, '%_\\').'%']);
        }
        if (isset(self::PERSONS[$person])) {
            $query->where('t.persona', $person);
        }
        $total = $query->count();
        $rows = $query->leftJoin('docindentidad as d', 'd.id_tipodocid', '=', 't.tipodoc')
            ->orderByRaw('t.cedulanit = ? DESC', [trim($term)])
            ->orderBy('t.apellido1')->orderBy('t.apellido2')->orderBy('t.nombre1')->orderBy('t.nombre2')
            ->limit(self::LIMIT)
            ->get(['t.cedulanit', 't.nombre1', 't.nombre2', 't.apellido1', 't.apellido2', 't.razonsocial', 't.persona', 't.direccion', 't.telefono', 't.celular', 'd.nombre as documento']);

        return [
            'data' => $rows->map(static fn (object $row): array => [
                'document' => (string) $row->cedulanit,
                'name' => TerceroRecord::name($row),
                'document_type' => (string) $row->documento,
                'person' => self::PERSONS[(string) $row->persona] ?? '',
                'contact' => implode(' · ', array_filter([trim((string) $row->direccion), trim((string) $row->celular) ?: trim((string) $row->telefono)])),
            ])->all(),
            'total' => $total,
        ];
    }
}
