<?php
/**
 * RETIRED: the Excel of Auxiliar por tercero y cuenta is built by
 * Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaSpreadsheet from the new
 * screen (contabilidad/reportes/auxiliar-tercero-cuenta); nothing posts here
 * any more.
 */
?>
<?php
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

require "comun.inc";
require "funciones.inc";
ini_set('max_execution_time', 3600);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$objPHPExcel = new Spreadsheet();
$linkbd=conectar_v7();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res = mysqli_query($linkbd, $sqlr);
while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
    $nit=$row[0];
    $rs=$row[1];
}

//----Propiedades----
$objPHPExcel->getProperties()
        ->setCreator("IDEAL 10")
        ->setLastModifiedBy("IDEAL 10")
        ->setTitle("Exportar Excel con PHP")
        ->setSubject("Documento de prueba")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("usuarios phpexcel")
        ->setCategory("reportes");

//----Cuerpo de Documento----
$objPHPExcel->getActiveSheet()->mergeCells('A1:L1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', $rs);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
$objFont->setName('Arial');
$objFont->setSize(16);
$objFont->setBold(true);
$objFont->getColor()->setARGB( Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A2:L2');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A2', $nit);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A2')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A3:L3');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A3', 'Movimientos contables');
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A3')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A3')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A4:L4');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A4', $_POST['fecha'].' - '.$_POST['fecha2']);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A4')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A4')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);


$objPHPExcel-> getActiveSheet ()
-> getStyle ("A1:F4")
-> getFill ()
-> setFillType (Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('61CBF3');

$objPHPExcel-> getActiveSheet ()
-> getStyle ("A5:L5")
-> getFill ()
-> setFillType (Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('4D93D9');

$borders = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
        'color' => ['argb' => 'FF000000'],
        ]
    ],
];
$bordersTitle = [
    'borders' => [
        'top' => [
            'borderStyle' => Border::BORDER_THICK,
            'color' => ['argb' => 'FF000000'],
        ],
        'bottom' => [
            'borderStyle' => Border::BORDER_THICK,
            'color' => ['argb' => 'FF000000'],
        ],
        'left' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
        ],
        'right' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
        ],
    ],
    'font' => [
        'bold' => true,
        'size' => 12,
        'color' => ['argb' => 'ffffffff'],
    ],
];


$objPHPExcel->getActiveSheet()->getStyle('A5:L5')->applyFromArray($bordersTitle);

$objPHPExcel->setActiveSheetIndex(0)
->setCellValue('A5', 'FECHA')
->setCellValue('B5', 'TIPO COMP')
->setCellValue('C5', 'NO COMP')
->setCellValue('D5', 'CC')
->setCellValue('E5', 'CUENTA')
->setCellValue('F5', 'CONCEPTO')
->setCellValue('G5', 'TERCERO')
->setCellValue('H5', 'NOMBRE TERCERO')
->setCellValue('I5', 'SALDO ANT.')
->setCellValue('J5', 'DEBITO')
->setCellValue('K5', 'CREDITO')
->setCellValue('L5', 'NUEVO SALDO')
;

$i = 5;

$count = count((array) $_POST['fechas']);
for ($x = 0; $x <= $count; $x++) {
    $i++;
    if ($x < $count) {
        $saldoant = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['saldanteriores'][$x])));
        $debitos = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['debitos'][$x])));
        $creditos = floatval(str_replace(',', '.', str_replace('.', '.', $_POST['creditos'][$x])));
        $saldo = floatval(str_replace(',', '.', str_replace('.', '.', $_POST['nuevosaldos'][$x])));

        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit("A$i", $_POST['fechas'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("B$i", $_POST['tipocomps'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("C$i", $_POST['ncomps'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("D$i", $_POST['ccs'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("E$i", $_POST['cuentas'][$x] . ' - ' . $_POST['ncuentas'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("F$i", $_POST['detalles'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("G$i", $_POST['terceros'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("H$i", $_POST['nterceros'][$x], DataType::TYPE_STRING)
            ->setCellValueExplicit("I$i", (float) $saldoant, DataType::TYPE_NUMERIC)
            ->setCellValueExplicit("J$i", (float) $debitos, DataType::TYPE_NUMERIC)
            ->setCellValueExplicit("K$i", (float) $creditos, DataType::TYPE_NUMERIC)
            ->setCellValueExplicit("L$i", (float) $saldo, DataType::TYPE_NUMERIC);

        // Aplica bordes a las celdas
        $objPHPExcel->getActiveSheet()->getStyle("A$i:L$i")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:L' . $i)->getFont()->setSize(10);
        $objPHPExcel->getActiveSheet()->getStyle('G6:L' . $i)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $objPHPExcel->getActiveSheet()->getStyle('A1:L' . $i )->applyFromArray([
            'borders' => [
                'left' => [
                    'borderStyle' => Border::BORDER_THICK,
                    'color' => ['argb' => 'FF000000'],
                ],
                'right' => [
                    'borderStyle' => Border::BORDER_THICK,
                    'color' => ['argb' => 'FF000000'],
                ],
            ],
        ]);
    }

    $objPHPExcel->getActiveSheet()->getStyle('A5:L' . $i)->applyFromArray([
        'font' => [
            'name' => 'Arial',
            'size' => 9,
        ],
    ]);

    $objPHPExcel->getActiveSheet()->getStyle("C$i:L$i")->getNumberFormat()
        ->setFormatCode('#,##0.00');
}

$totalini = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['totiniciales'])));
$sumadeb = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['sumadebitos'])));
$sumacred = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['sumacreditos'])));
$totaln = floatval(str_replace(',', '.', str_replace('.', '.', $_POST['totnuevosaldos'])));

$objPHPExcel->setActiveSheetIndex(0)
    ->setCellValueExplicit("H$i", 'Totales:', DataType::TYPE_STRING)
    ->setCellValueExplicit("I$i", (float) $totalini, DataType::TYPE_NUMERIC)
    ->setCellValueExplicit("J$i", (float) $sumadeb, DataType::TYPE_NUMERIC)
    ->setCellValueExplicit("K$i", (float) $sumacred, DataType::TYPE_NUMERIC)
    ->setCellValueExplicit("L$i", (float) $totaln, DataType::TYPE_NUMERIC);

$objPHPExcel->getActiveSheet()->getStyle("F$i:L$i")->applyFromArray($borders);

//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->setTitle('AUXILIAR TERCERO CUENTA');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Cont-auxiliar_tercero_cuenta.xls"');
header('Cache-Control: max-age=0');

$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>
