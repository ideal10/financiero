<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;

	require"comun.inc";
	require"funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$objPHPExcel = new Spreadsheet();// Crea un nuevo objeto PHPExcel
	$objPHPExcel->getProperties()->setCreator("G&C Tecnoinversiones SAS")
	   ->setLastModifiedBy("Usuario")
	   ->setTitle("Cuentas Bancarias")
	   ->setSubject("Cuentas Bancarias")
	   ->setDescription("Cuentas Bancarias")
	   ->setKeywords("Cuentas Bancarias")
	   ->setCategory("Catalogo");
	$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells('A1:G1')
		->mergeCells('A2:G2')
  		->setCellValue('A1', 'TERCEROS')
     	->setCellValue('A2', 'BUSCAR TERCEROS ');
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
		-> getStyle ('A3:G3')
		-> getAlignment ()
		-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A3:G3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:G1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:G3')->applyFromArray($borders);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('A')->setWidth(6); 
	$objPHPExcel-> getActiveSheet()->getColumnDimension('B')->setWidth(70);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('C')->setWidth(18);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('D')->setWidth(20);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('E')->setWidth(17);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('F')->setWidth(17);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('G')->setWidth(15);

	

	$objWorksheet = $objPHPExcel->getActiveSheet();
	$objWorksheet->fromArray([mb_convert_encoding('Item', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Razon Social', 'UTF-8', 'ISO-8859-1'),'Primer apellido',mb_convert_encoding('Segundo apellido', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Primer nombre', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Segundo nombre', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Documento', 'UTF-8', 'ISO-8859-1')],NULL,'A3');


	if (count((array) $_POST['item'])>0) {
		for ($i=0; $i < count((array) $_POST['item']); $i++) { 
			$x=$i+4;
			
			$objWorksheet->fromArray([$_POST['item'][$i],$_POST['ra'][$i],$_POST['nom'][$i],$_POST['ap'][$i],$_POST['nom1'][$i],$_POST['ap1'][$i],$_POST['doc'][$i]],NULL,'A'.$x);
			$objPHPExcel->getActiveSheet()->getStyle("A$x:G$x")->applyFromArray($borders);			
			$objPHPExcel->getActiveSheet()->getStyle('A')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('B')->getAlignment()->applyFromArray(['vertical' => Alignment::VERTICAL_JUSTIFY,]);
		}

	}
	$objPHPExcel-> getActiveSheet()-> getStyle ("A3:G3")-> getFont ()-> setBold ( true );


	$objPHPExcel->getActiveSheet()->setTitle('Listado 1');// Renombrar Hoja
	$objPHPExcel->setActiveSheetIndex(0);// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	// --------Cerrar--------
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Terceros.xlsx"');
	header('Cache-Control: max-age=0');
	header ('Expires: Mon, 15 Dic 2015 09:31:00 GMT'); // Date in the past
	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
	header ('Pragma: public'); // HTTP/1.0
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>