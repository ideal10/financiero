<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The empty templates of the bulk load, which CarguePaaReader reads back:
 * the system's (the acquisitions table alone) and one laid out as the
 * official format of Colombia Compra Eficiente (the entity's data, the
 * table and the additional needs). Both have the official columns, in the
 * official order, with lists from the catalogs. Replaces plan-formatoPaa.php.
 */
final readonly class PlantillaPaaSpreadsheet
{
    public const string SYSTEM_FILE = 'plantilla_paa_sistema.xlsx';

    public const string OFFICIAL_FILE = 'plantilla_paa_formato_oficial.xlsx';

    /** Rows ready to fill in. */
    private const int ROWS = 300;

    private const string LISTS = 'Listas';

    /** Heading => column width. */
    private const array COLUMNS = [
        'Códigos UNSPSC (separados por un espacio)' => 24,
        'Descripción' => 60,
        'Fecha estimada de inicio de proceso de selección (mes)' => 18,
        'Duración estimada del contrato (número de mes(es))' => 18,
        'Modalidad de selección' => 34,
        'Fuente de los recursos' => 38,
        'Valor total estimado' => 20,
        'Valor estimado en la vigencia actual' => 20,
        '¿Se requieren vigencias futuras?' => 14,
        'Estado de solicitud de vigencias futuras' => 18,
        'Datos de contacto del responsable' => 40,
    ];

    private const array ENTITY_FIELDS = [
        'Nombre', 'Dirección', 'Teléfono', 'Página web', 'Misión y visión', 'Perspectiva estratégica', 'Información de contacto', 'Valor total del PAA',
        'Límite de contratación menor cuantía', 'Límite de contratación mínima cuantía', 'Fecha de última actualización del PAA',
    ];

    private const string OBJECTIVE = 'El principal objetivo del Plan Anual de Adquisiciones es permitir que la entidad estatal aumente la probabilidad de lograr mejores condiciones de competencia a través de la participación de un mayor número de operadores económicos interesados en los procesos de selección que se van a adelantar durante el año fiscal, y que el Estado cuente con información suficiente para realizar compras coordinadas.';

    private const string NOTICE = 'El Plan Anual de Adquisiciones es un documento de naturaleza informativa y las adquisiciones incluidas en el mismo pueden ser canceladas, revisadas o modificadas. Esta información no representa compromiso u obligación alguna por parte de la entidad estatal ni la compromete a adquirir los bienes, obras y servicios en él señalados.';

    private const array MONTHS = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    /**
     * @param  list<array{code: string, name: string}>  $methods
     * @param  list<array{code: string, name: string}>  $sources
     */
    public function __construct(private array $methods, private array $sources)
    {
    }

    public function system(): Spreadsheet
    {
        $spreadsheet = $this->workbook();
        $sheet = $spreadsheet->getSheet(0);
        $sheet->mergeCells('A1:K1')->setCellValue('A1', 'PLAN ANUAL DE ADQUISICIONES');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->mergeCells('A2:K2')->setCellValue('A2', 'Una adquisición por fila. La duración puede escribirse en meses o en días («3 meses», «20 días»); un número solo se toma como meses.');
        $sheet->getStyle('A2')->getFont()->setItalic(true);
        $this->table($sheet, 1, 4);
        $sheet->freezePane('A5');

        return $spreadsheet;
    }

    public function official(): Spreadsheet
    {
        $spreadsheet = $this->workbook();
        $sheet = $spreadsheet->getSheet(0);
        $sheet->getColumnDimension('A')->setWidth(3);
        $sheet->setCellValue('B2', 'PLAN ANUAL DE ADQUISICIONES');
        $sheet->setCellValue('B4', 'A. INFORMACIÓN GENERAL DE LA ENTIDAD');
        foreach (self::ENTITY_FIELDS as $index => $field) {
            $sheet->setCellValue('B'.(5 + $index), $field);
        }
        $sheet->getStyle('B5:C15')->applyFromArray(self::cell());
        $first = 22;
        $last = $first + self::ROWS - 1;
        $sheet->setCellValue('C12', "=SUM(H{$first}:H{$last})");
        $sheet->getStyle('C12')->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (['F5:I9' => self::OBJECTIVE, 'F11:I15' => self::NOTICE] as $range => $text) {
            $sheet->mergeCells($range)->setCellValue(explode(':', $range)[0], $text);
            $sheet->getStyle($range)->applyFromArray(self::cell());
        }
        $sheet->setCellValue('B20', 'B. ADQUISICIONES PLANEADAS');
        $this->table($sheet, 2, $first - 1);

        $needs = $last + 2;
        $sheet->setCellValue('B'.$needs, 'C. NECESIDADES ADICIONALES');
        foreach (['B' => 'Descripción', 'C' => 'Posibles códigos UNSPSC', 'D' => 'Datos de contacto del responsable'] as $column => $heading) {
            $sheet->setCellValue($column.($needs + 1), $heading);
        }
        $sheet->getStyle('B'.($needs + 1).':D'.($needs + 1))->applyFromArray(self::heading());
        $sheet->getStyle('B'.($needs + 2).':D'.($needs + 21))->applyFromArray(self::cell());
        foreach (['B2', 'B4', 'B20', 'B'.$needs] as $title) {
            $sheet->getStyle($title)->getFont()->setBold(true)->setSize(12);
        }

        return $spreadsheet;
    }

    /**
     * A workbook with the sheet to fill in and the lists it picks from.
     */
    private function workbook(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Plan anual de adquisiciones');
        $spreadsheet->getSheet(0)->setTitle('PAA');

        $lists = $spreadsheet->createSheet();
        $lists->setTitle(self::LISTS);
        foreach ($this->lists() as $column => [$heading, $values]) {
            $lists->setCellValue($column.'1', $heading);
            foreach ($values as $index => $value) {
                $lists->setCellValueExplicit($column.($index + 2), $value, DataType::TYPE_STRING);
            }
            $lists->getStyle($column.'1')->applyFromArray(self::heading());
            $lists->getColumnDimension($column)->setAutoSize(true);
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * The column of the lists sheet => its heading and values.
     *
     * @return array<string, array{string, list<string>}>
     */
    private function lists(): array
    {
        return [
            'A' => ['Mes', self::MONTHS],
            'B' => ['Modalidad de selección', array_column($this->methods, 'name')],
            'C' => ['Fuente de los recursos', array_column($this->sources, 'name')],
            'D' => ['¿Se requieren vigencias futuras?', LineaPaa::FUTURE_YEARS],
            'E' => ['Estado de solicitud de vigencias futuras', LineaPaa::FUTURE_STATUSES],
        ];
    }

    private function table(Worksheet $sheet, int $firstColumn, int $headingRow): void
    {
        $column = static fn (int $index): string => chr(ord('A') + $firstColumn - 1 + $index);
        $first = $headingRow + 1;
        $last = $headingRow + self::ROWS;

        foreach (array_keys(self::COLUMNS) as $index => $heading) {
            $sheet->setCellValue($column($index).$headingRow, $heading);
            $sheet->getColumnDimension($column($index))->setWidth(self::COLUMNS[$heading]);
        }
        $sheet->getStyle($column(0).$headingRow.':'.$column(10).$headingRow)->applyFromArray(self::heading());
        $sheet->getRowDimension($headingRow)->setRowHeight(48);
        $sheet->getStyle($column(0).$first.':'.$column(10).$last)->applyFromArray(self::cell());
        $sheet->getStyle($column(0).$first.':'.$column(0).$last)->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle($column(6).$first.':'.$column(7).$last)->getNumberFormat()->setFormatCode('#,##0.00');

        $lists = $this->lists();
        foreach ([2 => 'A', 4 => 'B', 5 => 'C', 8 => 'D', 9 => 'E'] as $index => $list) {
            $validation = (new DataValidation())
                ->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(true)
                ->setShowDropDown(true)
                ->setShowErrorMessage(true)
                ->setErrorTitle('Valor no válido')
                ->setError('Elija un valor de la lista.')
                ->setFormula1('='.self::LISTS.'!$'.$list.'$2:$'.$list.'$'.(count($lists[$list][1]) + 1));
            $sheet->setDataValidation($column($index).$first.':'.$column($index).$last, $validation);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function heading(): array
    {
        return [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '99DDFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function cell(): array
    {
        return [
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
    }
}
