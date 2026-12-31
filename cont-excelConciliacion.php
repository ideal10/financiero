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
    ini_set('max_execution_time',99999999);
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("REPORTE CONCILIACION")
		->setSubject("CT")
		->setDescription("CT")
		->setKeywords("CT")
		->setCategory("CONTABILIDAD");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE CONCILIACION BANCARIA');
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
    ->setCellValue('A2', 'id')
    ->setCellValue('B2', 'fecha')
    ->setCellValue('C2', 'documento')
    ->setCellValue('D2', 'tercero')
    ->setCellValue('E2', 'cheque')
    ->setCellValue('F2', 'debito')
    ->setCellValue('G2', 'credito');

                    
	$i=3;
	for($ii=0;$ii<count ((array) $_POST['detalles']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['detalles'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['dfechas'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['ncompro'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['dterceros'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['dcheques'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", (float) number_format((float) ($_POST['debitos'][$ii] ?? 0),2, ',', ''), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) number_format((float) ($_POST['creditos'][$ii] ?? 0),2, ',', ''), DataType :: TYPE_NUMERIC);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);
		
        $i++;
	}
    
        

    



	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('CT');
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="conciliacion.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>