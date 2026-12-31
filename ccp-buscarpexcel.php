<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
ini_set('max_execution_time',99999999);
header("Content-type: application/json");


$objPHPExcel = new Spreadsheet();

//----Propiedades----
$objPHPExcel->getProperties()
        ->setCreator("IDEAl")
        ->setLastModifiedBy("IDEAL")
        ->setTitle("Exportar Excel con PHP")
        ->setSubject("Documento de prueba")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("usuarios phpexcel")
        ->setCategory("reportes");

//----Cuerpo de Documento----
$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'Registros Presupuestales');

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
		-> getStyle ("A2:I2")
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
$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A2', 'Vigencia')
            ->setCellValue('B2', 'No RP')
			->setCellValue('C2', 'No CDP')
            ->setCellValue('D2', 'Objeto')
            ->setCellValue('E2', 'Tercero')
            ->setCellValue('F2', 'Valor')
            ->setCellValue('G2', 'Fecha')
            ->setCellValue('H2', 'Estado')
            ->setCellValue('I2', 'Saldo');



$j=3;
for ($x = 0; $x < count((array) $_POST['numRp']); $x++) {

        $saldo = generaSaldoRPccpet($_POST['numRp'][$x],$_POST['vigenciaD'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([1, $j], $_POST['vigenciaD'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([2, $j], $_POST['numRp'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([3, $j], $_POST['cdp'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([4, $j], $_POST['objeto'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([5, $j], $_POST['tercero'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([6, $j], $_POST['valor'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([7, $j], $_POST['fecha'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([8, $j], $_POST['estado'][$x]);
        $objPHPExcel->getActiveSheet()->setCellValue([9, $j], $saldo);
        $objPHPExcel->getActiveSheet()->getStyle("A$j:I$j")->applyFromArray($borders);
        $j+=1;

}


//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(35);
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->setTitle('RP');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="presu-rp.xls"');
header('Cache-Control: max-age=0');

$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>
