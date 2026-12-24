<?php

declare(strict_types=1);

namespace Modules\Mipg\DocumentosCalidad;

use App\Storage\Disk;
use Illuminate\Database\Connection;

/**
 * The quality documents (`calgestiondoc`, `callistadoc`) as AMS copies them
 * (api/quality-documents.php). It only reads: the old screens keep working.
 *
 * `callistadoc` holds the version, the responsible and the file of a
 * document. Its id is a text whose MAX() stops at 9, so many documents were
 * saved without their row and point to the one of another document. A row is
 * only taken when it carries the code of the document; the file was always
 * stored under that code, so without a row it is looked for there.
 */
final readonly class DocumentoCalidadRepository
{
    public const string FOLDER = 'informacion/calidad_documental/documentos/'; // @storage-path

    private const string CHANGES_FOLDER = 'informacion/calidad_documental/cambios/'; // @storage-path

    public function __construct(private Connection $db, private Disk $files)
    {
    }

    /**
     * The code DANE of the municipality, the second part of every code.
     */
    public function entityCode(): string
    {
        $row = $this->db->table('configbasica')->first(['depto', 'mnpio']);

        return $row === null ? '' : $row->depto.$row->mnpio;
    }

    /**
     * @return list<array{number: int, name: string, prefix: string, is_active: bool}>
     */
    public function types(): array
    {
        return $this->db->table('caldocumentos')->orderBy('id')->get(['id', 'nombre', 'prefijo', 'estado'])
            ->map(static fn (object $row): array => ['number' => (int) $row->id, 'name' => trim((string) $row->nombre), 'prefix' => (string) $row->prefijo, 'is_active' => (string) $row->estado === 'S'])
            ->all();
    }

    /**
     * @return list<array{number: int, name: string, is_active: bool}>
     */
    public function policies(): array
    {
        return $this->db->table('dominios')->where('nombre_dominio', 'TIPOS_DE_POLITICAS')->orderByRaw('LENGTH(valor_inicial), valor_inicial')->get(['valor_inicial', 'descripcion_valor', 'tipo'])
            ->map(static fn (object $row): array => ['number' => (int) $row->valor_inicial, 'name' => trim((string) $row->descripcion_valor), 'is_active' => (string) $row->tipo === 'S'])
            ->all();
    }

    /**
     * Every document, the repealed ones too. `version` is empty when its row
     * was not saved, and `file` is null when no file has its code.
     *
     * @return list<array{code: string, sequence: int, process: int, type: int, policy: int|null, alternate_code: string, title: string, is_repealed: bool, is_in_improvement: bool, improvement_on: string|null, version: string, approved_on: string|null, responsible_identification: string, responsible_name: string, is_change: bool, changes: string, file: string|null}>
     */
    public function documents(): array
    {
        $stored = $this->stored(self::FOLDER);
        $changes = $this->stored(self::CHANGES_FOLDER);

        return $this->db->table('calgestiondoc as g')
            ->leftJoin('callistadoc as l', 'l.codigospid', '=', 'g.codigospid')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'l.idresponsable')
            ->select('g.id', 'g.proceso', 'g.documento', 'g.politicas', 'g.codigospid', 'g.codigoalt', 'g.titulo', 'g.estado', 'l.version', 'l.idresponsable', 'l.nomarchivo', 'l.estado as estado_archivo', 'l.mejocam')
            // As text: an empty date of the legacy is 0000-00-00.
            ->selectRaw('CAST(l.fechaprov AS CHAR) AS aprobado, CAST(l.fechamejora AS CHAR) AS mejora')
            ->selectRaw("CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, '')) AS responsable")
            ->orderByRaw('CAST(g.proceso AS UNSIGNED), g.documento, g.id, g.codigospid')
            ->get()
            ->unique('codigospid')
            ->values()
            ->map(function (object $row) use ($stored, $changes): array {
                $code = (string) $row->codigospid;
                $name = basename((string) $row->nomarchivo);

                return [
                    'code' => $code,
                    'sequence' => (int) $row->id,
                    'process' => (int) $row->proceso,
                    'type' => (int) $row->documento,
                    'policy' => (int) $row->politicas ?: null,
                    'alternate_code' => trim((string) $row->codigoalt),
                    'title' => trim((string) $row->titulo),
                    'is_repealed' => (string) $row->estado === 'N',
                    'is_in_improvement' => (string) $row->estado_archivo === 'N',
                    'improvement_on' => self::day($row->mejora),
                    'version' => (string) $row->version,
                    'approved_on' => self::day($row->aprobado),
                    'responsible_identification' => (string) $row->idresponsable,
                    'responsible_name' => trim((string) $row->responsable),
                    'is_change' => (int) $row->mejocam === 1,
                    'changes' => isset($changes[$code]) ? trim(mb_scrub($this->files->get(self::CHANGES_FOLDER.$changes[$code]))) : '',
                    'file' => $name !== '' && in_array($name, $stored, true) ? $name : ($stored[$code] ?? null),
                ];
            })
            ->all();
    }

    /**
     * The files of a folder by their name without the extension, which is
     * the code of their document.
     *
     * @return array<string, string>
     */
    private function stored(string $folder): array
    {
        $names = array_map(basename(...), $this->files->files($folder));

        return array_combine(array_map(static fn (string $name): string => pathinfo($name, PATHINFO_FILENAME), $names), $names);
    }

    private static function day(?string $day): ?string
    {
        return $day === null || $day === '' || str_starts_with($day, '0000') ? null : $day;
    }
}
