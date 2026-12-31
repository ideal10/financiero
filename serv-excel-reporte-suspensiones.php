<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Border;

	require "comun.inc";
	require "funciones.inc";
	ini_set('max_execution_time',99999999);
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();
	$objPHPExcel = new Spreadsheet();// Crea un nuevo objeto PHPExcel
	$objReader = IOFactory::createReader('Xlsx');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load(App\Storage::assets()->firstLocalPath(['formatos/Reporte de suspensiones.xlsx']) ?? App\Storage::repoPath('formatos/Reporte de suspensiones.xlsx'));
	$borders = [
      'borders' => [
        'allBorders' => [
          'borderStyle' => Border::BORDER_THIN,
          'color' => ['argb' => 'FF000000'],
        ]
      ],
    ];
	// Agregar Informacion
	$i=2;
	
	for($ii=0;$ii<count ((array) $_POST['codUsuario']);$ii++)
	{
		$filbor="A".$i.":G".$i;
		$objPHPExcel-> getActiveSheet ()
        -> getStyle ($filbor)
		-> getFont ()
		-> setBold ( false ) 
      	-> setName ('Arial') 
      	-> setSize ( 10 ) 
		-> getColor ()
		-> setRGB ('000000');
		$objPHPExcel->getActiveSheet()->getStyle($filbor)->applyFromArray($borders);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['codUsuario'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['nombre'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['barrio'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['direccion'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", (float) $_POST['numFacturas'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("F$i", (float) $_POST['ultimaFactura'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) $_POST['valorDeuda'][$ii], DataType :: TYPE_NUMERIC);
		$i++;
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Reporte Suspensiones.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
