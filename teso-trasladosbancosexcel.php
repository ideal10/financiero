<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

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
$objPHPExcel->getActiveSheet()->mergeCells('A1:F1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'Traslados - Traslados bancos');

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
-> getStyle ("A1")
-> getFill ()
-> setFillType (Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('C8C8C8');

$objPHPExcel-> getActiveSheet ()
-> getStyle ("A2:F2")
-> getFill ()
-> setFillType (Fill :: FILL_SOLID)
-> getStartColor ()
-> setRGB ('99CCFF');

$borders = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
        'color' => ['argb' => 'FF000000'],
        ]
    ],
];
$objPHPExcel->getActiveSheet()->getStyle('A1:F1')->applyFromArray($borders);
$objPHPExcel->getActiveSheet()->getStyle('A2:F2')->applyFromArray($borders);

$objPHPExcel->setActiveSheetIndex(0)
->setCellValue('A2', 'No Traslad.')
->setCellValue('B2', 'Fecha')
->setCellValue('C2', 'Concepto traslado')
->setCellValue('D2', 'Valor')
->setCellValue('E2', 'Estado')
->setCellValue('F2', 'Destino')
;

$i = 3;

for($x = 0; $x < count((array) $_POST['nTrasladE']); $x++ )
{
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValueExplicit ("A$i", (float) $_POST['nTrasladE'][$x], DataType :: TYPE_NUMERIC)
	->setCellValueExplicit ("B$i", $_POST['fechaE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("C$i", $_POST['conceptoTrasladoE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("D$i", $_POST['valorE'][$x], DataType :: TYPE_STRING)
	->setCellValueExplicit ("E$i", $_POST['estadoE'][$x], DataType :: TYPE_STRING)
    ->setCellValueExplicit ("F$i", $_POST['destino'][$x], DataType :: TYPE_STRING)
    ;
	$i++;
}

//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->setTitle('Traslados bancos');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Teso-Traslados-Bancos.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>