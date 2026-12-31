<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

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
		->setCellValue('A2', 'LIQUIDACION INGRESOS INTERNOS');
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
	
		$objPHPExcel-> getActiveSheet()->getColumnDimension('A')->setWidth(8); 
		$objPHPExcel-> getActiveSheet()->getColumnDimension('B')->setWidth(100);
		$objPHPExcel-> getActiveSheet()->getColumnDimension('C')->setWidth(12);
		$objPHPExcel-> getActiveSheet()->getColumnDimension('D')->setWidth(70);
		$objPHPExcel-> getActiveSheet()->getColumnDimension('E')->setWidth(15);
		$objPHPExcel-> getActiveSheet()->getColumnDimension('F')->setWidth(11);
	
		$objWorksheet->fromArray([mb_convert_encoding('Codigo', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Nombre', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Fecha', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Nombre Tercero', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Contribuyente', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Estado', 'UTF-8', 'ISO-8859-1')],NULL,'A3');

		if (count((array) $_POST['codigo'])>0) {
			for ($i=0; $i < count((array) $_POST['codigo']); $i++) 
			{ 
				$x=$i+4;
				
				$objWorksheet->fromArray([$_POST['codigo'][$i],$_POST['nom'][$i],$_POST['fecha'][$i],iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['nombreterce'][$i]),$_POST['contri'][$i],$_POST['est'][$i]],NULL,'A'.$x);
				$objPHPExcel->getActiveSheet()->getStyle("A$x:F$x")->applyFromArray($borders);			
				$objPHPExcel->getActiveSheet()->getStyle('B')->getAlignment()->applyFromArray(['vertical' => Alignment::VERTICAL_JUSTIFY,]);
			}
		}	

	$objPHPExcel-> getActiveSheet()-> getStyle ("A3:F3")-> getFont ()-> setBold ( true );

	$objPHPExcel->getActiveSheet()->setTitle('Listado 1');// Renombrar Hoja
	$objPHPExcel->setActiveSheetIndex(0);// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	// --------Cerrar--------
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Recaudos-Liquidacion-Ingresos-Internos.xlsx"');
	header('Cache-Control: max-age=0');
	header ('Expires: Mon, 15 Dic 2015 09:31:00 GMT'); // Date in the past
	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
	header ('Pragma: public'); // HTTP/1.0
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>