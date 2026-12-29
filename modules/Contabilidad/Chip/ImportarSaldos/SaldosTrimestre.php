<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ImportarSaldos;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\ArchivoLeido;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\ReemplazoChip;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The closing balances of a quarter (`cuentasaldos`) and their load from the
 * Excel the CHIP gives. Replaces cont-importarchip.php. The records start
 * under the first cell of column A, from the second row on, that says
 * "CODIGO": column A is the account (without its dots), B the name and F the
 * closing balance (commas turned into dots). Every row down to the last one
 * of the sheet is stored, empty ones too, and one empty row more, as the
 * legacy loop did. The file replaces the quarter.
 *
 * Deliberate differences: a file without that heading, without accounts under
 * it or with formulas is refused before anything is deleted, and the names
 * are stored as they are (the legacy screen stored every accented letter as
 * "?").
 */
final readonly class SaldosTrimestre
{
    public const string AUDIT_FUNCTION = 'Saldos del trimestre anterior';

    public const array QUARTERS = [1 => 'Enero - Marzo', 2 => 'Abril - Junio', 3 => 'Julio - Septiembre', 4 => 'Octubre - Diciembre'];

    private const string HEADING = 'CODIGO';

    private const array COLUMNS = ['cuenta' => 'Código', 'nommbre' => 'Nombre', 'saldofinal' => 'Saldo final'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * The quarter's rows by account, with the balance as the legacy list
     * showed it (dot thousands, comma decimals).
     *
     * @return list<array{code: string, name: string, balance: string}>
     */
    public function of(int $year, int $quarter): array
    {
        return $this->db->table('cuentasaldos')->where('vigencia', $year)->where('trimestre', $quarter)->orderBy('cuenta')->orderBy('id')->get()
            ->map(static fn (object $row): array => [
                'code' => (string) $row->cuenta,
                'name' => (string) $row->nommbre,
                'balance' => number_format((float) $row->saldofinal, 2, ',', '.'),
            ])
            ->all();
    }

    public function count(int $year, int $quarter): int
    {
        return $this->db->table('cuentasaldos')->where('vigencia', $year)->where('trimestre', $quarter)->count();
    }

    /**
     * @throws InvalidChip
     */
    public static function read(Spreadsheet $spreadsheet): ArchivoLeido
    {
        $sheet = $spreadsheet->getSheet(0);
        $last = $sheet->getHighestRow();
        $heading = 0;
        for ($row = 2; $row <= $last; $row++) {
            if ((string) $sheet->getCell('A'.$row)->getValue() === self::HEADING) {
                $heading = $row;
                break;
            }
        }
        if ($heading === 0) {
            throw new InvalidChip('El archivo no tiene la fila de títulos: en la columna A, desde la segunda fila, debe decir CODIGO.');
        }

        $rows = [];
        $accounts = 0;
        for ($row = $heading + 1; $row <= $last + 1; $row++) {
            $values = [];
            foreach (['A', 'B', 'F'] as $column) {
                $value = (string) $sheet->getCell($column.$row)->getValue();
                if (str_starts_with($value, '=')) {
                    throw new InvalidChip("La celda {$column}{$row} tiene una fórmula. Copie las columnas y péguelas como valores.");
                }
                $values[] = $value;
            }
            [$code, $name, $balance] = $values;
            $accounts += trim($code) === '' ? 0 : 1;
            $rows[] = ['cuenta' => str_replace('.', '', $code), 'nommbre' => $name, 'saldofinal' => str_replace(',', '.', $balance)];
        }
        if ($accounts === 0) {
            throw new InvalidChip('El archivo no tiene cuentas debajo de la fila de títulos.');
        }

        return new ArchivoLeido($rows);
    }

    /**
     * @return array{previous: int, inserted: int, rejected: list<array<string, string|int|float>>}
     */
    public function replace(int $year, int $quarter, ArchivoLeido $file, string $fileName, AuditContext $audit): array
    {
        $rows = function () use ($year, $quarter, $file): array {
            $id = (int) $this->db->table('cuentasaldos')->lockForUpdate()->max('id');

            return array_map(static function (array $row) use (&$id, $year, $quarter): array {
                return $row + ['vigencia' => $year, 'trimestre' => $quarter, 'id' => ++$id];
            }, $file->rows);
        };

        return (new ReemplazoChip($this->db))->replace('cuentasaldos', ['vigencia' => $year, 'trimestre' => $quarter], $rows, self::COLUMNS, [
            'Vigencia' => (string) $year,
            'Trimestre' => self::QUARTERS[$quarter] ?? (string) $quarter,
            'Archivo' => $fileName,
        ], self::AUDIT_FUNCTION, "{$year}-{$quarter}", $audit);
    }
}
