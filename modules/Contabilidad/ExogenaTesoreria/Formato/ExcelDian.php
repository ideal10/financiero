<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use Illuminate\Database\Connection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The workbooks of teso-exogena{1001,10012276,1009,2276}excel.php: the DIAN
 * template filled from the saved document, from row 4.
 *
 * Kept legacy quirks:
 * - 1001, 1001-2276 and 1009 leave out the lines whose concept is one of the
 *   internal codes (contcodigosinternos);
 * - 1001 writes the withholding in "asumida renta" (R) and the VAT one in the
 *   "no domiciliados" column (T); 1001-2276 writes them in Q and S.
 */
final readonly class ExcelDian
{
    private const int FIRST_ROW = 4;

    public function __construct(private Connection $db)
    {
    }

    public static function fileName(FormatoExogena $format, string $vigencia): string
    {
        // As in the legacy pages, both 1001 workbooks have the same name.
        return 'fmt'.($format === FormatoExogena::F1001Y2276 ? '1001' : $format->number()).'_'.$vigencia.'.xlsx';
    }

    public function build(FormatoExogena $format, DocumentoExogena $document, string $templatePath): Spreadsheet
    {
        $spreadsheet = IOFactory::createReader('Xlsx')->load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();
        if ($format === FormatoExogena::F2276) {
            $this->fill2276($sheet, $document);
        } else {
            $this->fillGrouped($sheet, $format, $document);
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /** One row per concept and third party. */
    private function fillGrouped(Worksheet $sheet, FormatoExogena $format, DocumentoExogena $document): void
    {
        $lines = $this->db->select(
            "SELECT DISTINCT concepto, tercero, SUM(valor) AS valor, SUM(retefte) AS retefte, SUM(reteiva) AS reteiva FROM {$format->detailTable()} WHERE id_exo = ? GROUP BY concepto, tercero ORDER BY concepto, tercero",
            [$document->id],
        );
        $internal = [];
        $y = self::FIRST_ROW;
        foreach ($lines as $line) {
            $concept = (string) $line->concepto;
            $internal[$concept] ??= (string) ($this->db->selectOne('SELECT codigo FROM contcodigosinternos WHERE codigo = ?', [$concept])->codigo ?? '');
            if ($internal[$concept] !== '') {
                continue;
            }
            $party = TerceroDian::find($this->db, (string) $line->tercero);
            $amount = static fn (mixed $value): float => (float) round((float) $value);

            if ($format === FormatoExogena::F1009) {
                $texts = [TerceroDian::legacy($concept), ...array_map($party->cell(...), ['tipodoc', 'cedulanit', 'codver', 'apellido1', 'apellido2', 'nombre1', 'nombre2', 'razonsocial', 'direccion', 'depto', 'mnpio']), '169'];
                $numbers = [$amount($line->valor)];
            } else {
                $texts = [TerceroDian::legacy($concept), ...array_map($party->cell(...), ['tipodoc', 'cedulanit', 'apellido1', 'apellido2', 'nombre1', 'nombre2', 'razonsocial', 'direccion', 'depto', 'mnpio']), '169'];
                [$retefte, $reteiva] = [$amount($line->retefte), $amount($line->reteiva)];
                $numbers = $format === FormatoExogena::F1001
                    ? [0.0, $amount($line->valor), 0.0, 0.0, 0.0, $retefte, 0.0, $reteiva]
                    : [0.0, $amount($line->valor), 0.0, 0.0, $retefte, 0.0, $reteiva, 0.0];
            }
            $this->row($sheet, $y++, $texts, $numbers);
        }
    }

    /** One row per third party (see Calculo2276). */
    private function fill2276(Worksheet $sheet, DocumentoExogena $document): void
    {
        $payroll = $this->db->select(
            "SELECT DISTINCT concepto, tercero, SUM(valor) AS valor FROM exogena_det_2276 WHERE id_exo = ? AND tipo != 'SE' AND tipo != 'PE' GROUP BY concepto, tercero ORDER BY concepto, tercero",
            [$document->id],
        );
        $payments = $this->db->select(
            "SELECT DISTINCT ED.concepto, ED.tercero, SUM(ED.valor) AS valor, SUM(ED.retefte) AS retefte FROM exogena_det AS ED, exogena_cab AS E WHERE E.vigencia = ? AND E.id_exo = ED.id_exo AND E.estado = 'S' GROUP BY ED.concepto, ED.tercero ORDER BY ED.tercero",
            [$document->vigencia],
        );

        $y = self::FIRST_ROW;
        foreach (Calculo2276::totals($payroll, $payments) as $totals) {
            $document2276 = (string) $totals['tercero'];
            foreach ($this->db->select("SELECT det.salud, det.pension, det.fondosolid FROM humnomina AS nom, humnomina_det AS det WHERE nom.id_nom = det.id_nom AND nom.vigencia = ? AND det.cedulanit = ? AND nom.estado = 'P'", [$document->vigencia, $document2276]) as $pay) {
                $totals['aportesSalud'] += (float) $pay->salud;
                $totals['aportesPensiones'] += (float) $pay->pension + (float) $pay->fondosolid;
            }
            foreach ($this->db->select("SELECT valorretencion FROM hum_retencionesfun WHERE docfuncionario = ? AND vigencia = ? AND estado != 'N'", [$document2276, $document->vigencia]) as $withheld) {
                $totals['retencionesFuenteRentas'] += (float) $withheld->valorretencion;
            }

            $party = TerceroDian::find($this->db, $document2276);
            $texts = ['1', ...array_map($party->cell(...), ['tipodoc', 'cedulanit', 'apellido1', 'apellido2', 'nombre1', 'nombre2', 'direccion', 'depto', 'mnpio']), '169'];
            $numbers = array_map(static fn (string $column): float => (float) round($totals[$column]), Calculo2276::COLUMNS);
            // AO to AS: the dependent and the joint contract, always zero.
            $this->row($sheet, $y++, $texts, [...$numbers, 0.0, 0.0, 0.0, 0.0, 0.0]);
        }
    }

    /**
     * @param  list<string>  $texts  from column A
     * @param  list<float>  $numbers  after them
     */
    private function row(Worksheet $sheet, int $y, array $texts, array $numbers): void
    {
        $column = 0;
        foreach ([...$texts, ...$numbers] as $value) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex(++$column).$y, $value, is_string($value) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
        }
        $last = Coordinate::stringFromColumnIndex($column);
        $style = $sheet->getStyle("A{$y}:{$last}{$y}");
        $style->getFont()->setBold(false)->setName('Arial')->setSize(10)->getColor()->setRGB('000000');
        $style->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]]]);
    }
}
