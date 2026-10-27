<?php
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;

	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$objPHPExcel = new Spreadsheet();// Crea un nuevo objeto PHPExcel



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
	->mergeCells('A1:E1')
	->mergeCells('A2:E2')
	->setCellValue('A1', 'TESORERÍA - PAGO')
	->setCellValue('A2', 'OTROS EGRESOS');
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
	-> getStyle ('A3:E3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:E3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:E1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:E2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:E3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

	$objPHPExcel-> setActiveSheetIndex(0);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('A')->setWidth(9);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('B')->setWidth(136);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('C')->setWidth(10);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('D')->setWidth(54);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('E')->setWidth(27);

	$objWorksheet = $objPHPExcel->getActiveSheet();
	$objWorksheet->fromArray([mb_convert_encoding('Codigo', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Concepto', 'UTF-8', 'ISO-8859-1'),'Fecha',mb_convert_encoding('Beneficiario', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Valor', 'UTF-8', 'ISO-8859-1')],NULL,'A3');

	$x = 4;

	if (count((array) $_POST['code'])>0) {
		for ($i=0; $i < count((array) $_POST['code']); $i++) {

			$objWorksheet->fromArray([$_POST['code'][$i],$_POST['cont'][$i],$_POST['fecha'][$i],$_POST['ben'][$i],$_POST['num'][$i]],NULL,'A'.$x);
			$objPHPExcel->getActiveSheet()->getStyle("A$x:E$x")->applyFromArray($borders);
			$objPHPExcel->getActiveSheet()->getStyle('A')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('B')->getAlignment()->applyFromArray(['vertical' => Alignment::VERTICAL_JUSTIFY,]);
			$x++;
		}

	}
	$objPHPExcel-> getActiveSheet()-> getStyle ("A3:E3")-> getFont ()-> setBold ( true );


	$objPHPExcel->getActiveSheet()->setTitle('Listado 1');// Renombrar Hoja
	$objPHPExcel->setActiveSheetIndex(0);// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	// --------Cerrar--------
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Otros Egresos.xlsx"');
	header('Cache-Control: max-age=0');
	header ('Expires: Mon, 15 Dic 2015 09:31:00 GMT'); // Date in the past
	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
	header ('Pragma: public'); // HTTP/1.0
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
