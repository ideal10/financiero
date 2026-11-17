<?php use PhpOffice\PhpSpreadsheet\IOFactory; use PhpOffice\PhpSpreadsheet\Spreadsheet; use PhpOffice\PhpSpreadsheet\Style\Alignment; use PhpOffice\PhpSpreadsheet\Style\Border; use PhpOffice\PhpSpreadsheet\Style\Color; use PhpOffice\PhpSpreadsheet\Style\Fill; use PhpOffice\PhpSpreadsheet\Style\Font; //V 1000 12/12/16 ?>
<?php
require"comun.inc";
require"funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$objPHPExcel = new Spreadsheet();

//----Propiedades----
$objPHPExcel->getProperties()
        ->setCreator("IDEAL")
        ->setLastModifiedBy("IDEAL")
        ->setTitle("Exportar Excel con PHP")
        ->setSubject("Documento de prueba")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("usuarios phpexcel")
        ->setCategory("reportes");

//----Cuerpo de Documento----
$objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'Certificados Disponibilidad Presupuestal Reversados');

$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
$objFont->setName('Courier New');
$objFont->setSize(15);
$objFont->setBold(true);
$objFont->setUnderline(Font::UNDERLINE_SINGLE);
$objFont->getColor()->setARGB( Color::COLOR_BLACK);

$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment();
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
$objAlign->setVertical(Alignment::VERTICAL_CENTER);
$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:G2")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
$borders = [
      'borders' => [
        'allBorders' => [
          'borderStyle' => Border::BORDER_THIN,
          'color' => ['argb' => 'FF000000'],
        ]
      ],
    ];
$objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A2', 'Vigencia')
            ->setCellValue('B2', 'Numero')
            ->setCellValue('C2', 'Valor Reversión')
			->setCellValue('D2', 'Solicita')
            ->setCellValue('E2', 'Objeto')
            ->setCellValue('F2', 'Fecha')
            ->setCellValue('G2', 'Estado');
$i = 3;
for ($x = 0; $x < count((array) $_POST['vigencia']); $x++) {
    $objPHPExcel->getActiveSheet()->setCellValue([1, $i], $_POST['vigenciaD'][$x]);
    $objPHPExcel->getActiveSheet()->setCellValue([2, $i], $_POST['num'][$x]);
    $objPHPExcel->getActiveSheet()->setCellValue([3, $i], $_POST['valor'][$x]);
    $objPHPExcel->getActiveSheet()->setCellValue([4, $i], $_POST['solicita'][$x]);
    $objPHPExcel->getActiveSheet()->setCellValue([5, $i], $_POST['objeto'][$x]);
    $objPHPExcel->getActiveSheet()->setCellValue([6, $i], $_POST['fecha'][$x]);
    $objPHPExcel->getActiveSheet()->setCellValue([7, $i], $_POST['estado'][$x]);

$objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);
    $i+=1;
}
//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(80);
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->setTitle('CDP REVERSADOS');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="ccp-cdpr.xls"');
header('Cache-Control: max-age=0');

$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>
