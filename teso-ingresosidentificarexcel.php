<?php
/**
 * RETIRED: the identified income list Excel is now built on the server from
 * the last search at tesoreria/recaudos/identificar/buscar
 * (Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificationSpreadsheet).
 * Nothing posts to this page any more, so it answers 410 Gone; the code below
 * is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php  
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
	->mergeCells('A1:F1')
	->mergeCells('A2:F2')
	->setCellValue('A1', 'TESORERÍA - RECAUDO')
	->setCellValue('A2', 'IDENTIFICAR RECAUDO SIN CLASIFICAR');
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
	-> getStyle ('A3:F3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:F3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:F1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:F2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:F3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A3', 'Codigo')
                ->setCellValue('B3', 'Nombre')
                ->setCellValue('C3', 'Fecha')
                ->setCellValue('D3', 'Contribuyente')
                ->setCellValue('E3', 'Valor')
                ->setCellValue('F3', 'Estado');

    $i=4;

    for($x = 0; $x < count((array) $_POST['codigoE']); $x++ )
    {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("A$i", (float) $_POST['codigoE'][$x], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("B$i", $_POST['nombreE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", $_POST['fechaE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$i", $_POST['nomContribuyenteE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['valorE'][$x], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", $_POST['estadoE'][$x], DataType :: TYPE_STRING)
        ;
        $objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray($borders);
        $i++;
    }

    //----Propiedades de la hoja
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->setTitle('Recaudo por clasificar');
    $objPHPExcel->setActiveSheetIndex(0);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Teso-Recaudo-Clasificar.xls"');
    header('Cache-Control: max-age=0');
    
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
    $objWriter->save('php://output');
    exit;

?>