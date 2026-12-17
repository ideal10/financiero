<?php
/**
 * RETIRED: the Excel of the retired cont-balancepruebanicsp.php. The trial
 * balance screen now builds it with
 * Modules\Contabilidad\BalancePrueba\BalancePruebaSpreadsheet; nothing posts here
 * anymore.
 */
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

require "comun.inc";
require "funciones.inc";
ini_set('max_execution_time',99999999);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$objPHPExcel = new Spreadsheet();
$linkbd=conectar_v7();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res=mysqli_query($linkbd, $sqlr);
while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
{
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
$objPHPExcel->getActiveSheet()->mergeCells('A1:F1');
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

$objPHPExcel->getActiveSheet()->mergeCells('A2:F2');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A2', $nit);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A2')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A3:F3');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A3', 'Balance de prueba');
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A3')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A3')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A4:F4');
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
-> getStyle ("A5:F5")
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


$objPHPExcel->getActiveSheet()->getStyle('A5:F5')->applyFromArray($bordersTitle);

$objPHPExcel->setActiveSheetIndex(0)
->setCellValue('A5', 'CUENTA')
->setCellValue('B5', 'NOMBRE CUENTA')
->setCellValue('C5', 'SALDO INICIAL')
->setCellValue('D5', 'DEBITOS')
->setCellValue('E5', 'CREDITOS')
->setCellValue('F5', 'SALDO FINAL')
;

$i = 6;


for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {

    $saldoant = floatval(str_replace(',', '.', str_replace('.', '', $_POST['dsaldoant'][$x] ?? '0')));
    $debitos = floatval(str_replace(',', '.', str_replace('.', '', $_POST['ddebitos'][$x] ?? '0')));
    $creditos = floatval(str_replace(',', '.', str_replace('.', '', $_POST['dcreditos'][$x] ?? '0')));
    $saldo = floatval(str_replace(',', '.', str_replace('.', '', $_POST['dsaldo'][$x] ?? '0')));

    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit("A$i", (float) $_POST['dcuentas'][$x], DataType::TYPE_NUMERIC)
        ->setCellValueExplicit("B$i", $_POST['dncuentas'][$x], DataType::TYPE_STRING)
        ->setCellValueExplicit("C$i", (float) $saldoant, DataType::TYPE_NUMERIC)
        ->setCellValueExplicit("D$i", (float) $debitos, DataType::TYPE_NUMERIC)
        ->setCellValueExplicit("E$i", (float) $creditos, DataType::TYPE_NUMERIC)
        ->setCellValueExplicit("F$i", (float) $saldo, DataType::TYPE_NUMERIC);

    // Aplica bordes a las celdas
    $objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray($borders);

    // Verificar si la longitud de dcuentas es menor a 9
    if (strlen($_POST['dcuentas'][$x]) < 9) {
        // Aplica negrita a toda la fila de la columna A a F
        $objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
    }
    $objPHPExcel->getActiveSheet()->getStyle('A5:F' . $i)->getFont()->setSize(10);
    $objPHPExcel->getActiveSheet()->getStyle('C5:F' . $i)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $objPHPExcel->getActiveSheet()->getStyle('A1:F' . $i )->applyFromArray([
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
    $objPHPExcel->getActiveSheet()->getStyle('A5:F' . $i)->applyFromArray([
        'font' => [
            'name' => 'Arial',
            'size' => 9,
        ],
    ]);

    $objPHPExcel->getActiveSheet()->getStyle("C$i:F$i")->getNumberFormat()
    ->setFormatCode('#,##0.00');


    $i++;
}


//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->setTitle('BALANCE DE PRUEBA');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Teso-balanceprueba.xls"');
header('Cache-Control: max-age=0');

$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>
