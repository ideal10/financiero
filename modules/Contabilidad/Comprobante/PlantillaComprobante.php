<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Pdf\Palette;
use Closure;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel template the Crear screen loads voucher lines from: the module
 * and the title on rows 1 and 2, the column titles on row 3 and one line per
 * row from row 4, in the columns the legacy template had, so templates
 * already filled in still load.
 *
 *     $spreadsheet = PlantillaComprobante::build();
 *     $lines = PlantillaComprobante::read($sheet, new ComprobanteNames($connection), $cleanText);
 */
final class PlantillaComprobante
{
    public const int FIRST_ROW = 4;

    public const string FILE_NAME = 'formato_comprobante_contable';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Número cuenta', 18],
        'B' => ['Documento tercero', 20],
        'C' => ['Centro costo', 14],
        'D' => ['Detalle', 50],
        'E' => ['Valor debito', 18],
        'F' => ['Valor credito', 18],
    ];

    public static function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Formato cargue de comprobante contable')->setCategory('Comprobante contable');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Comprobante');

        foreach ([1 => ['CONTABILIDAD', Palette::HEADER_TEXT], 2 => ['FORMATO CARGUE DE COMPROBANTE CONTABLE', Palette::PRIMARY]] as $row => [$text, $color]) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", $text);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB(self::hex($color));
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (self::COLUMNS as $column => [$title, $width]) {
            $sheet->setCellValue("{$column}3", $title);
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $header = $sheet->getStyle('A3:F3');
        $header->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $header->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $header->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $sheet->getStyle('C:C')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('E:F')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->freezePane('A'.self::FIRST_ROW);

        return $spreadsheet;
    }

    /**
     * The lines of a filled template, the blank rows skipped: the account
     * and third party codes as whole numbers, the cost center padded to two
     * digits, the detail through $cleanText and the amounts rounded to
     * cents. Each line's account must be auxiliary, and its third party and
     * cost center must exist; the first that does not gives the message the
     * screen shows instead of the lines.
     *
     * @param  Closure(string): string  $cleanText
     * @return list<ComprobanteLine>|string
     */
    public static function read(Worksheet $sheet, ComprobanteNames $names, Closure $cleanText): array|string
    {
        $lines = [];
        $lastRow = $sheet->getHighestDataRow();
        for ($row = self::FIRST_ROW; $row <= $lastRow; $row++) {
            $cells = array_map(
                fn (string $column): mixed => $sheet->getCell("{$column}{$row}")->getCalculatedValue(),
                array_keys(self::COLUMNS),
            );
            if (array_filter($cells, fn (mixed $value): bool => trim((string) $value) !== '') === []) {
                continue;
            }

            [$account, $thirdParty, $costCenter, $detail, $debit, $credit] = $cells;
            $account = self::code($account);
            $thirdParty = self::code($thirdParty);
            $costCenter = str_pad(trim((string) $costCenter), 2, '0', STR_PAD_LEFT);

            $accountName = $names->auxiliaryAccount($account);
            if ($accountName === null) {
                return "La cuenta {$account} en la fila {$row} no existe en el catálogo de cuentas o no corresponde a una cuenta auxiliar. Por favor, verifique la información e intente nuevamente.";
            }
            $thirdPartyName = $names->thirdParty($thirdParty);
            if ($thirdPartyName === null) {
                return "El tercero {$thirdParty} en la fila {$row} no existe en la base de datos de terceros del sistema. Por favor, verifique la información e intente nuevamente.";
            }
            $costCenterName = $names->costCenter($costCenter);
            if ($costCenterName === null) {
                return "El centro de costo {$costCenter} en la fila {$row} no esta creado en el sistema. Por favor, verifique la información e intente nuevamente.";
            }

            $lines[] = new ComprobanteLine(
                $account,
                $thirdParty,
                $costCenter,
                $cleanText((string) $detail),
                self::amount($debit),
                self::amount($credit),
                $accountName,
                $thirdPartyName,
                $costCenterName,
            );
        }

        return $lines;
    }

    /**
     * A code typed as a number loses its decimals, as the legacy loader's
     * integer cast did; one typed as text is kept, trimmed.
     */
    private static function code(mixed $value): string
    {
        return is_int($value) || is_float($value) ? (string) (int) $value : trim((string) $value);
    }

    private static function amount(mixed $value): string
    {
        return (string) round(is_numeric($value) ? (float) $value : 0.0, 2);
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
