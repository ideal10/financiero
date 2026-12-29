<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\EntidadesReciprocas;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\ArchivoLeido;
use Modules\Contabilidad\Chip\ArchivoPlano;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\ReemplazoChip;

/**
 * The CGN's unique codes of the reciprocal entities (`codigoscun`) and their
 * load from a CSV. Replaces cont-codigoscun.php. A line separated by ";" is
 * an entity when its first field is numeric: code, "NIT-check digit", name,
 * department, municipality and consecutive. The NIT is the second field
 * without its last two characters and the check digit its last one, both cut
 * by position. Values that do not fit their column are stored as the database
 * coerces them, as before. The file replaces the whole catalog.
 *
 * Deliberate differences: a file without entities is refused (the legacy
 * screen emptied the catalog), a name with an apostrophe is stored, and see
 * ArchivoPlano.
 */
final readonly class CodigosUnicos
{
    public const string AUDIT_FUNCTION = 'Código único de entidades recíprocas';

    private const array COLUMNS = ['id_entidad' => 'Entidad', 'nit' => 'NIT', 'cv' => 'CV', 'nombre' => 'Nombre', 'depto' => 'Departamento', 'municipio' => 'Municipio', 'consecutivo' => 'Consecutivo'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{code: string, nit: string, check: string, name: string, department: string, town: string, number: string}>
     */
    public function all(): array
    {
        return $this->db->table('codigoscun')->orderBy('id_entidad')->orderBy('nit')->get()
            ->map(static fn (object $row): array => [
                'code' => (string) $row->id_entidad,
                'nit' => (string) $row->nit,
                'check' => (string) $row->cv,
                'name' => (string) $row->nombre,
                'department' => (string) $row->depto,
                'town' => (string) $row->municipio,
                'number' => (string) $row->consecutivo,
            ])
            ->all();
    }

    public function count(): int
    {
        return $this->db->table('codigoscun')->count();
    }

    /**
     * @throws InvalidChip when it has no entity
     */
    public static function read(string $contents): ArchivoLeido
    {
        $rows = [];
        $skipped = 0;
        foreach (ArchivoPlano::lines($contents) as $line) {
            $fields = explode(';', $line);
            if ($fields[0] === '' || ! is_numeric($fields[0])) {
                $skipped += trim($line) === '' ? 0 : 1;

                continue;
            }
            $nit = $fields[1] ?? '';
            $rows[] = [
                'id_entidad' => trim($fields[0]),
                'nit' => trim(substr($nit, 0, -2)),
                'cv' => trim(substr($nit, -1)),
                'nombre' => trim(ucfirst(strtolower($fields[2] ?? ''))),
                'depto' => trim($fields[3] ?? ''),
                'municipio' => trim($fields[4] ?? ''),
                'consecutivo' => trim($fields[5] ?? ''),
            ];
        }
        if ($rows === []) {
            throw new InvalidChip('El archivo no tiene ninguna entidad. Cada línea empieza con el código de la entidad y separa los datos con punto y coma.');
        }

        return new ArchivoLeido($rows, $skipped);
    }

    /**
     * @return array{previous: int, inserted: int, rejected: list<array<string, string|int|float>>}
     */
    public function replace(ArchivoLeido $file, string $fileName, AuditContext $audit): array
    {
        return (new ReemplazoChip($this->db))->replace('codigoscun', [], static fn (): array => $file->rows, self::COLUMNS, ['Archivo' => $fileName], self::AUDIT_FUNCTION, '1', $audit);
    }
}
