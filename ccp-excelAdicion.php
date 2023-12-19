<?php
	require __DIR__ . '/vendor/autoload.php';
    include '/PHPExcel/Classes/PHPExcel/IOFactory.php';
	require "comun.inc";
	require "funciones.inc";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	session_start();
	$linkbd=conectar_v7();

	$objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
	
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("ADICIÓN PRESUPUESTAL")
		->setSubject("CCP")
		->setDescription("CCP")
		->setKeywords("CCP")
		->setCategory("PRESUPUESTO CCP");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:M1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'CERTIFICADO DE ADICIÓN PRESUPUESTAL ACTO ADMINISTRATIVO ' . $_POST['actoAdmId']);
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(PhpOffice\PhpSpreadsheet\Style\Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:M2")
		-> getFill ()
		-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
		-> getFill ()
		-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$borders = array(
		'borders' => array(
			'allborders' => array(
				'style' => PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
				'color' => array('argb' => 'FF000000'),
			)
		),
	);
	$objPHPExcel->getActiveSheet()->getStyle('A2:M2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Unidad Ejecutora')
        ->setCellValue('B2', 'Tipo de gasto')
        ->setCellValue('C2', 'Sec. presupuestal')
        ->setCellValue('D2', 'Medio de pago')
        ->setCellValue('E2', 'Vig. del gasto')
        ->setCellValue('F2', 'Proyecto')
        ->setCellValue('G2', 'Programatico')
        ->setCellValue('H2', 'Cuenta')
        ->setCellValue('I2', 'Fuente')
        ->setCellValue('J2', 'Valor ingresos')
        ->setCellValue('K2', 'Valor gastos')
		->setCellValue('L2', 'Codigo Presupuestal')
		->setCellValue('M2', 'Nombre Presupuestal');     

	$i=3;
    
	for($ii=0;$_POST['tipoCuenta'] != null && $ii<count ($_POST['tipoCuenta']);$ii++)
	{
		$codigoProyecto = "";
		$nombreProyecto = "";

		if ($_POST['codigoProyecto'][$ii] != "") {
			
			$codigoProyecto = $_POST['codigoProgramatico'][$ii] . "-" . $_POST['codigoProyecto'][$ii] . "-" . $_POST['codigoFuente'][$ii] . "-" . $_POST['codigoSec'][$ii] . "-" . $_POST['codigoVig'][$ii] . "-" . $_POST['medioPago'][$ii];
			$nombreProyecto = $_POST['nombreProyecto'][$ii];
		}
		else {
			$codigoProyecto = $_POST['codigoCuenta'][$ii];
			$nombreProyecto = $_POST['nombreCuenta'][$ii];
		}

		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['unidadEjecutora'][$ii].' - '.$_POST['nombreUnidadEjecutora'][$ii] , PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['tipoGasto'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['secPresupuestal'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['medioPago'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['vigGasto'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", $_POST['proyecto'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['programatico'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['cuenta'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", $_POST['fuente'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['valorIngreso'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$i", $_POST['valorGasto'][$ii], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("L$i", $codigoProyecto, PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("M$i", $nombreProyecto, PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING);
		
		
        $objPHPExcel->getActiveSheet()->getStyle("A$i:M$i")->applyFromArray($borders);

        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth('20');

	$objPHPExcel->getActiveSheet()->setTitle('CCP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="adicionPresupuestal.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>