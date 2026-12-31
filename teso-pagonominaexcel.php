<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$objPHPExcel = new Spreadsheet();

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
$objPHPExcel->setActiveSheetIndex(0)
	->mergeCells('A1:I1')
	->mergeCells('A2:I2')
	->setCellValue('A1', 'TESORERÍA - PAGO')
	->setCellValue('A2', 'PAGO NOMINA');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A1")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('C8C8C8');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A1:A2")
	-> getFont ()
	-> setBold ( true ) 
	-> setName ( 'Verdana' ) 
	-> setSize ( 10 ) 
	-> getColor ()
	-> setRGB ('000000');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ('A1:A2')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ('A3:I3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:I3")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('22C6CB');
	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
			'color' => ['argb' => 'FF000000'],
			]
		],
	];
	$objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

$objPHPExcel->setActiveSheetIndex(0)
->setCellValue('A3', 'Egreso')
->setCellValue('B3', 'Nomina')
->setCellValue('C3', 'Nombre')
->setCellValue('D3', 'Fecha')
->setCellValue('E3', 'Banco')
->setCellValue('F3', 'Cuenta')
->setCellValue('G3', 'Valor')
->setCellValue('H3', 'Concepto')
->setCellValue('I3', 'Estado')
;

$i = 4;

for($x = 0; $x < count((array) $_POST['egresoE']); $x++ )
{
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValueExplicit ("A$i", (float) $_POST['egresoE'][$x], DataType :: TYPE_NUMERIC)
	->setCellValueExplicit ("B$i", (float) $_POST['nominaE'][$x], DataType :: TYPE_NUMERIC)
	->setCellValueExplicit ("C$i", $_POST['numeroE'][$x] ." - ". $_POST['nombreE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("D$i", $_POST['fechaE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("E$i", $_POST['bancoE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("F$i", $_POST['cuentaE'][$x], DataType :: TYPE_STRING)
    ->setCellValueExplicit ("G$i", $_POST['valorE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("H$i", $_POST['conceptoE'][$x], DataType :: TYPE_STRING)
    ->setCellValueExplicit ("I$i", $_POST['estadoE'][$x], DataType :: TYPE_STRING);
	$objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);
    $i++;
}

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
$objPHPExcel->getActiveSheet()->setTitle('Pago nomina');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Teso-Pago-nomina.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>