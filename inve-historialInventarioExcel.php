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
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();

	$objPHPExcel = new Spreadsheet();
	
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("Disponibilidad inventario")
		->setSubject("INVE")
		->setDescription("INVE")
		->setKeywords("INVE")
		->setCategory("Disponiblidad inventario");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
    $titulo = "Historial articulo " . $_POST['codArticulo'] . " " . $_POST['nombre'] ." bodega " . $_POST['bodega'] . " cc " . $_POST['cc'];
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', $titulo);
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
        ->setCellValue('A2', 'Codigo articulo')
        ->setCellValue('B2', 'Tipo comprobante')
        ->setCellValue('C2', 'Número')
        ->setCellValue('D2', 'Fecha')
		->setCellValue('E2', 'Valor')
        ->setCellValue('F2', 'Entrada')
        ->setCellValue('G2', 'Salida')
        ->setCellValue('H2', 'Saldo')
        ->setCellValue('I2', 'Cuenta contable');     
	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['articulo']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['articulo'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['comprobante'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['numero'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['fecha'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", (float) $_POST['valor'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("F$i", (float) $_POST['entrada'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("G$i", (float) $_POST['salida'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $_POST['saldo'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", $_POST['cuentaContable'][$ii], DataType :: TYPE_STRING);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth('20');
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth('20');
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);

	$fecha = date('d-m-Y');
	$nombre = "historialArticulo".$_POST['codArticulo']."_".$fecha.".xlsx";
	$objPHPExcel->getActiveSheet()->setTitle('INVE');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename='.$nombre);
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>