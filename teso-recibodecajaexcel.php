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
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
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
	->mergeCells('A1:J1')
	->mergeCells('A2:J2')
	->setCellValue('A1', 'TESORERÍA - RECAUDO')
	->setCellValue('A2', 'RECIBO DE CAJA');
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
	-> getStyle ('A3:J3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:J3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:J1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:J2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:J3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

    $objPHPExcel->setActiveSheetIndex(0)
    ->setCellValue('A3', 'No Recibo')
    ->setCellValue('B3', 'Concepto')
    ->setCellValue('C3', 'Fecha')
    ->setCellValue('D3', 'Doc Contribuyente')
    ->setCellValue('E3', 'Contribuyente')
    ->setCellValue('F3', 'Dirección')
    ->setCellValue('G3', 'Valor')
    ->setCellValue('H3', 'No Liquid')
    ->setCellValue('I3', 'Tipo')
    ->setCellValue('J3', 'Estado');

    $i=4;

    for($x = 0; $x < count((array) $_POST['nreciboE']); $x++ )
    {
        $sqlr = "SELECT direccion FROM terceros WHERE cedulanit = '{$_POST['numContribuyenteE'][$x]}'";
		$resp = mysqli_query($linkbd, $sqlr);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
        $varDireccion = $row[0];
        $valorEditado = trim($_POST['valorE'][$x]);
        $valorEditado = str_replace(',', '', $valorEditado);
        $valorEditado = str_replace('.', ',', $valorEditado);
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("A$i", (float) $_POST['nreciboE'][$x], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("B$i", $_POST['conceptoE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", $_POST['fechaE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$i", $_POST['numContribuyenteE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['nomContribuyenteE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", $varDireccion, DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", (float) $valorEditado,  DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $_POST['nliquiE'][$x], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", $_POST['tipoE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['estadoE'][$x], DataType :: TYPE_STRING)
        ;
        $objPHPExcel->getActiveSheet()->getStyle("F$i")->getNumberFormat()->setFormatCode('#,##0.00');
        $objPHPExcel->getActiveSheet()->getStyle("A$i:J$i")->applyFromArray($borders);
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
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->setTitle('Recibo de caja');
    $objPHPExcel->setActiveSheetIndex(0);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Teso-Recaudo-Recibo-de-caja.xls"');
    header('Cache-Control: max-age=0');
    
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
    $objWriter->save('php://output');
    exit;

?>