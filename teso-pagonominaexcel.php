<?php  
require_once 'PHPExcel/Classes/PHPExcel.php';
require "comun.inc";
require "funciones.inc";
session_start(); 
$objPHPExcel = new PHPExcel();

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
$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'Pago - Pago nomina');

$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
$objFont->setName('Courier New'); 
$objFont->setSize(15); 
$objFont->setBold(true); 
$objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);

$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER); 
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER); 

$objPHPExcel-> getActiveSheet ()
-> getStyle ("A1")
-> getFill ()
-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('C8C8C8');

$objPHPExcel-> getActiveSheet ()
-> getStyle ("A2:I2")
-> getFill ()
-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('99CCFF');

$borders = array(
    'borders' => array(
        'allborders' => array(
            'style' => PHPExcel_Style_Border::BORDER_THIN,
        'color' => array('argb' => 'FF000000'),
        )
    ),
);
$objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);

$objPHPExcel->setActiveSheetIndex(0)
->setCellValue('A2', 'Egreso')
->setCellValue('B2', 'Nomina')
->setCellValue('C2', 'Nombre')
->setCellValue('D2', 'Fecha')
->setCellValue('E2', 'Banco')
->setCellValue('F2', 'Cuenta')
->setCellValue('G2', 'Valor')
->setCellValue('H2', 'Concepto')
->setCellValue('I2', 'Estado')
;

$i = 3;

for($x = 0; $x < count($_POST['egresoE']); $x++ )
{
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValueExplicit ("A$i", $_POST['egresoE'][$x], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
	->setCellValueExplicit ("B$i", $_POST['nominaE'][$x], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
	->setCellValueExplicit ("C$i", $_POST['numeroE'][$x] ." - ". $_POST['nombreE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING)
	->setCellValueExplicit ("D$i", $_POST['fechaE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING)
	->setCellValueExplicit ("E$i", $_POST['bancoE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING)
	->setCellValueExplicit ("F$i", $_POST['cuentaE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING)
    ->setCellValueExplicit ("G$i", $_POST['valorE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING)
	->setCellValueExplicit ("H$i", $_POST['conceptoE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING)
    ->setCellValueExplicit ("I$i", $_POST['estadoE'][$x], PHPExcel_Cell_DataType :: TYPE_STRING);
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
 
$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>