<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use Illuminate\Database\Connection;

/**
 * Reads the saved formats: what teso-{buscaexogena,verexogena}*.php read.
 */
final readonly class DocumentoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Newest number first.
     *
     * @return list<DocumentoExogena>
     */
    public function all(FormatoExogena $format): array
    {
        return $this->db->table($format->headerTable())->orderByDesc('id_exo')->get()->map(DocumentoExogena::fromRow(...))->all();
    }

    public function find(FormatoExogena $format, int $id): ?DocumentoExogena
    {
        $row = $this->db->table($format->headerTable())->where('id_exo', $id)->first();

        return $row === null ? null : DocumentoExogena::fromRow($row);
    }

    /**
     * The document's lines in the order the legacy Ver listed them.
     *
     * @return list<FilaExogena>
     */
    public function rows(FormatoExogena $format, int $id): array
    {
        return array_map(
            static fn (object $row): FilaExogena => FilaExogena::fromRow($format, $row),
            $this->db->select("SELECT * FROM {$format->detailTable()} WHERE id_exo = ? ORDER BY tercero", [$id]),
        );
    }

    /**
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(FormatoExogena $format, int $id): array
    {
        $previous = $this->db->table($format->headerTable())->where('id_exo', '<', $id)->max('id_exo');
        $next = $this->db->table($format->headerTable())->where('id_exo', '>', $id)->min('id_exo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * The years a new format can be generated for.
     *
     * @return list<string>
     */
    public function openYears(): array
    {
        return $this->db->table('admbloqueoanio')->where('bloqueado', 'N')->pluck('anio')->map(static fn (mixed $year): string => (string) $year)->all();
    }

    /**
     * The internal codes a line can take.
     *
     * @return list<array{code: string, name: string}>
     */
    public function conceptCodes(): array
    {
        return $this->db->table('contcodigosinternos')->where('estado', 'S')->orderBy('codigo')->get(['codigo', 'nombre'])
            ->map(static fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre])->all();
    }

    /**
     * The names as the legacy buscatercero() wrote them: every filled name
     * column, first names first, without trimming. Documents are matched as the
     * database compares them: no case, no trailing spaces.
     *
     * @param  list<FilaExogena>  $rows
     * @return array<string, string> document as the lines have it => name
     */
    public function names(array $rows): array
    {
        $key = static fn (string $document): string => strtoupper(rtrim($document));
        $documents = array_values(array_unique(array_map(static fn (FilaExogena $row): string => $row->tercero, $rows)));
        $found = [];
        foreach (array_chunk($documents, 500) as $chunk) {
            foreach ($this->db->table('terceros')->whereIn('cedulanit', $chunk)->orderBy('id_tercero')->get(['cedulanit', 'nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial']) as $party) {
                $found[$key((string) $party->cedulanit)] ??= implode(' ', array_filter([$party->nombre1, $party->nombre2, $party->apellido1, $party->apellido2, $party->razonsocial]));
            }
        }

        $names = [];
        foreach ($documents as $document) {
            if (isset($found[$key($document)])) {
                $names[$document] = $found[$key($document)];
            }
        }

        return $names;
    }
}
