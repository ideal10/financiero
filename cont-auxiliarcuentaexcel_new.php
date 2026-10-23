<?php
require_once 'PHPExcel/Classes/PHPExcel.php';
require "comun.inc";
require "funciones.inc";
ini_set('max_execution_time',99999999);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$objPHPExcel = new PHPExcel();
$linkbd=conectar_v7();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res = mysqli_query($linkbd, $sqlr);
while($row = ($res ? mysqli_fetch_row($res) : null)) {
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
$objPHPExcel->getActiveSheet()->mergeCells('A1:J1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', $rs);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
$objFont->setName('Arial');
$objFont->setSize(16);
$objFont->setBold(true);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment();
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A2:J2');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A2', $nit);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A2')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment();
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A3:J3');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A3', 'Movimientos contables');
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A3')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A3')->getAlignment();
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A4:J4');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A4', $_POST['fecha'].' - '.$_POST['fecha2']);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A4')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A4')->getAlignment();
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A5:J5');
$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A5', $_POST['cuenta'].' - '.$_POST['ncuenta']);
$objFont=$objPHPExcel->getActiveSheet()->getStyle('A5')->getFont();
$objFont->setName('Arial');
$objFont->setSize(12);
$objFont->setBold(true);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_WHITE);
$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A5')->getAlignment();
/* $objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER); */
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);


$objPHPExcel-> getActiveSheet ()
-> getStyle ("A1:F5")
-> getFill ()
-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('61CBF3');

$objPHPExcel-> getActiveSheet ()
-> getStyle ("A5:J5")
-> getFill ()
-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('4D93D9');

$objPHPExcel-> getActiveSheet ()
-> getStyle ("A6:J6")
-> getFill ()
-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('53A1CA');

$borders = array(
    'borders' => array(
        'allborders' => array(
            'style' => PHPExcel_Style_Border::BORDER_THIN,
        'color' => array('argb' => 'FF000000'),
        )
    ),
);
$bordersTitle = array(
    'borders' => [
        'top' => [
            'style' => PHPExcel_Style_Border::BORDER_THICK,
            'color' => ['argb' => 'FF000000'],
        ],
        'bottom' => [
            'style' => PHPExcel_Style_Border::BORDER_THICK,
            'color' => ['argb' => 'FF000000'],
        ],
        'left' => [
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
        ],
        'right' => [
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
        ],
    ],
    'font' => array(
        'bold' => true,
        'size' => 12,
        'color' => array('argb' => 'ffffffff'),
    ),
);


$objPHPExcel->getActiveSheet()->getStyle('A6:J6')->applyFromArray($bordersTitle);

$objPHPExcel->setActiveSheetIndex(0)
->setCellValue('A6', 'FECHA')
->setCellValue('B6', 'TIPO COMP')
->setCellValue('C6', 'NO COMP')
->setCellValue('D6', 'CC')
->setCellValue('E6', 'TERCERO')
->setCellValue('F6', 'DETALLE')
->setCellValue('G6', 'SALDO ANT.')
->setCellValue('H6', 'DEBITO')
->setCellValue('I6', 'CREDITO')
->setCellValue('J6', 'NUEVO SALDO')
;

$i = 6;

$count = count(is_array($_POST['fechas'] ?? null) ? $_POST['fechas'] : []);
for ($x = 0; $x <= $count; $x++) {
    $i++;
    if ($x < $count) {
        $saldoant = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['saldanteriores'][$x])));
        $debitos = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['debitos'][$x])));
        $creditos = floatval(str_replace(',', '.', str_replace('.', '.', $_POST['creditos'][$x])));
        $saldo = floatval(str_replace(',', '.', str_replace('.', '.', $_POST['nuevosaldos'][$x])));

        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit("A$i", $_POST['fechas'][$x], PHPExcel_Cell_DataType::TYPE_STRING)
            ->setCellValueExplicit("B$i", $_POST['tipocomps'][$x], PHPExcel_Cell_DataType::TYPE_STRING)
            ->setCellValueExplicit("C$i", $_POST['ncomps'][$x], PHPExcel_Cell_DataType::TYPE_STRING)
            ->setCellValueExplicit("D$i", $_POST['ccs'][$x], PHPExcel_Cell_DataType::TYPE_STRING)
            ->setCellValueExplicit("E$i", $_POST['terceros'][$x]. ' - '. $_POST['nterceros'][$x], PHPExcel_Cell_DataType::TYPE_STRING)
            ->setCellValueExplicit("F$i", $_POST['detalles'][$x], PHPExcel_Cell_DataType::TYPE_STRING)
            ->setCellValueExplicit("G$i", $saldoant, PHPExcel_Cell_DataType::TYPE_NUMERIC)
            ->setCellValueExplicit("H$i", $debitos, PHPExcel_Cell_DataType::TYPE_NUMERIC)
            ->setCellValueExplicit("I$i", $creditos, PHPExcel_Cell_DataType::TYPE_NUMERIC)
            ->setCellValueExplicit("J$i", $saldo, PHPExcel_Cell_DataType::TYPE_NUMERIC);

        // Aplica bordes a las celdas
        $objPHPExcel->getActiveSheet()->getStyle("A$i:J$i")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:J' . $i)->getFont()->setSize(10);
        $objPHPExcel->getActiveSheet()->getStyle('G7:J' . $i)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
        $objPHPExcel->getActiveSheet()->getStyle('A1:J' . $i )->applyFromArray([
            'borders' => [
                'left' => [
                    'style' => PHPExcel_Style_Border::BORDER_THICK,
                    'color' => ['argb' => 'FF000000'],
                ],
                'right' => [
                    'style' => PHPExcel_Style_Border::BORDER_THICK,
                    'color' => ['argb' => 'FF000000'],
                ],
            ],
        ]);
    }

    $objPHPExcel->getActiveSheet()->getStyle('A6:J' . $i)->applyFromArray([
        'font' => [
            'name' => 'Arial',
            'size' => 9,
        ],
    ]);

    $objPHPExcel->getActiveSheet()->getStyle("C$i:J$i")->getNumberFormat()
        ->setFormatCode('#,##0.00');
}

$totalini = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['totiniciales'])));
$sumadeb = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['sumadebitos'])));
$sumacred = floatval(str_replace(',', '.', str_replace('.', '.',$_POST['sumacreditos'])));
$totaln = floatval(str_replace(',', '.', str_replace('.', '.', $_POST['totnuevosaldos'])));

$objPHPExcel->setActiveSheetIndex(0)
    ->setCellValueExplicit("F$i", 'Totales:', PHPExcel_Cell_DataType::TYPE_STRING)
    ->setCellValueExplicit("G$i", $totalini, PHPExcel_Cell_DataType::TYPE_NUMERIC)
    ->setCellValueExplicit("H$i", $sumadeb, PHPExcel_Cell_DataType::TYPE_NUMERIC)
    ->setCellValueExplicit("I$i", $sumacred, PHPExcel_Cell_DataType::TYPE_NUMERIC)
    ->setCellValueExplicit("J$i", $totaln, PHPExcel_Cell_DataType::TYPE_NUMERIC);

$objPHPExcel->getActiveSheet()->getStyle("F$i:J$i")->applyFromArray($borders);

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
$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->setTitle('AUXILIAR CUENTA');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Cont-auxiliar_cuenta.xls"');
header('Cache-Control: max-age=0');

$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>
