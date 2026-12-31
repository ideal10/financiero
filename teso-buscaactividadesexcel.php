<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	require"comun.inc";
	require"funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$objPHPExcel = new Spreadsheet();

	//----Propiedades----
	$objPHPExcel->getProperties()
			->setCreator("SPID")
			->setLastModifiedBy("SPID")
			->setTitle("Exportar Excel con PHP")
			->setSubject("Documento de prueba")
			->setDescription("Documento generado con PHPExcel")
			->setKeywords("usuarios phpexcel")
			->setCategory("reportes");

	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:C1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Archivos Maestros - Codigos CIIU');

	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New'); 
	$objFont->setSize(15); 
	$objFont->setBold(true); 
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_BLACK);

	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER); 
	$objAlign->setVertical(Alignment::VERTICAL_CENTER); 

	$objPHPExcel->setActiveSheetIndex(0)
		->setCellValue('A2', 'Codigo')
		->setCellValue('B2', 'Nombre')
		->setCellValue('C2', 'Porcentaje');

	$i=3;
	$estado="";
	$sqlr="select *from codigosciiu where codigosciiu.porcentaje<>'' order by codigosciiu.codigo";
	$resp = mysqli_query($linkbd,$sqlr);
	while ($row =($resp ? mysqli_fetch_row($resp) : null)) {
		$objPHPExcel->getActiveSheet()->setCellValue([1, $i], $row[0]);
		$objPHPExcel->getActiveSheet()->setCellValue([2, $i], mb_convert_encoding($row[1], 'UTF-8', 'ISO-8859-1'));
		$objPHPExcel->getActiveSheet()->setCellValue([3, $i], $row[2]);
		$i+=1;
	}

	//----Propiedades de la hoja
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);  
	$objPHPExcel->getActiveSheet()->setTitle('Codigos CIIU');
	$objPHPExcel->setActiveSheetIndex(0);

	//----Guardar documento----
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="Teso-Arch-M-Codigos-CIIU.xls"');
	header('Cache-Control: max-age=0');
	
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
	$objWriter->save('php://output');
	exit;

?>