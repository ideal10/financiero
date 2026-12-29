<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ImportarCuentas;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\ArchivoLeido;
use Modules\Contabilidad\Chip\ArchivoPlano;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\ReemplazoChip;

/**
 * The CGN's chart of accounts (`chipcuentas`) and its load from a CSV.
 * Replaces cont-importacuentas.php. A line is an account when it has exactly
 * two fields (separated by ";" or, when there is no second one, by ","), a
 * numeric code once its dots and commas are removed, and at most six digits;
 * the name keeps only its first letter upper case (ASCII letters only, so an
 * accented capital stays). The file replaces the whole catalog.
 *
 * Deliberate differences: a file without accounts is refused (the legacy
 * screen emptied the catalog), a name with an apostrophe is stored, and see
 * ArchivoPlano.
 */
final readonly class CuentasCgn
{
    public const string AUDIT_FUNCTION = 'Catálogo de cuentas CGN';

    private const array COLUMNS = ['cuenta' => 'Código', 'nombre' => 'Nombre'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function all(): array
    {
        return $this->db->table('chipcuentas')->orderBy('cuenta')->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => (string) $row->nombre])
            ->all();
    }

    public function count(): int
    {
        return $this->db->table('chipcuentas')->count();
    }

    /**
     * @throws InvalidChip when it has no account
     */
    public static function read(string $contents): ArchivoLeido
    {
        $rows = [];
        $skipped = 0;
        foreach (ArchivoPlano::lines($contents) as $line) {
            $fields = explode(';', $line);
            if (($fields[1] ?? '') === '') {
                $fields = explode(',', $line);
            }
            $code = str_replace(['.', ','], '', $fields[0]);
            if ($fields[0] !== '' && is_numeric($code) && count($fields) === 2 && strlen($code) <= 6) {
                $rows[] = ['cuenta' => trim($code), 'nombre' => trim(ucfirst(strtolower($fields[1])))];
            } elseif (trim($line) !== '') {
                $skipped++;
            }
        }
        if ($rows === []) {
            throw new InvalidChip('El archivo no tiene ninguna cuenta. Cada línea lleva el código (hasta seis dígitos) y el nombre, separados por punto y coma.');
        }

        return new ArchivoLeido($rows, $skipped);
    }

    /**
     * @return array{previous: int, inserted: int, rejected: list<array<string, string|int|float>>}
     */
    public function replace(ArchivoLeido $file, string $fileName, AuditContext $audit): array
    {
        return (new ReemplazoChip($this->db))->replace('chipcuentas', [], static fn (): array => $file->rows, self::COLUMNS, ['Archivo' => $fileName], self::AUDIT_FUNCTION, '1', $audit);
    }
}
