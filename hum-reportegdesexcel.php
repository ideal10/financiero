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
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8"); 
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Reporte General de Descuentos")
		->setSubject("Nomina")
		->setDescription("Nomina")
		->setKeywords("Nomina")
		->setCategory("Gestion Humana");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'DESCUENTOS');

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
			->setCellValue('A2', 'N° NOMINA')
			->setCellValue('B2', 'FECHA')
			->setCellValue('C2', 'DESCRIPCIÓN')
			->setCellValue('D2', 'CÓDIGO')
			->setCellValue('E2', 'FUNCIONARIO')
			->setCellValue('F2', 'VALOR')
			->setCellValue('G2', 'N° CUOTA');
	if($_POST['nomifill']!=""){$crit1 = "AND id_nom='".$_POST['nomifill']."'";}
	else{$crit1="";}
	if($_POST['descfill']!=""){$crit2 = "AND descripcion LIKE '%".$_POST['descfill']."%'";}
	else{$crit2="";}
	if($_POST['funcfill']!=""){$crit3 = "AND nombrefun LIKE '%".$_POST['funcfill']."%'";}
	else{$crit3="";}
	if($_POST['fechai']!=""){
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechai'],$fechatt);
		$fechaini = $fechatt[3]."-".$fechatt[2]."-".$fechatt[1];
		$crit4 = "AND fecha >= '$fechaini'";
	}
	else{$crit4="";}
	if($_POST['cel01']==0){$ord01="";}
	else 
	{
		if($_POST['cel01']==1){$ord01="ORDER BY id_nom ASC";}
		else {$ord01="ORDER BY id_nom DESC";}
	}
	if($_POST['cel02']==0){$ord02="";}
	else 
	{
		if($_POST['cel02']==1){$ord02="ORDER BY fecha ASC";}
		else {$ord02="ORDER BY fecha DESC";}
	}
	if($_POST['cel03']==0){$ord03="";}
	else 
	{
		if($_POST['cel03']==1){$ord03="ORDER BY descripcion ASC";}
		else {$ord03="ORDER BY descripcion DESC";}
	}
	if($_POST['cel04']==0){$ord04="";}
	else 
	{
		if($_POST['cel04']==1){$ord04="ORDER BY id ASC";}
		else {$ord04="ORDER BY id DESC";}
	}
	if($_POST['cel05']==0){$ord05="";}
	else 
	{
		if($_POST['cel05']==1){$ord05=" ORDER BY nombrefun ASC";}
		else {$ord05=" ORDER BY nombrefun DESC";}
	}
	//if($_POST['cel05']!=0 || $crit3!="")
	$sqlr = "SELECT * FROM vistadescuentosempleados WHERE tipo_des='DS' $crit1 $crit2 $crit3 $crit4 $ord01 $ord02 $ord03 $ord04 $ord05";
	$resp = mysqli_query($linkbd,$sqlr);
	$i=3;
	while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
		$nomdescr=$row[4];
		$nomfunci=$row[23];
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", (float) $row[0], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $row[3], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $nomdescr, DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", (float) $row[1], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("E$i", $nomfunci, DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", (float) $row[5], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) $row[6], DataType :: TYPE_NUMERIC);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);
		$i++;
	}
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('DESCUENTOS');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE GENERAL DESCUENTOS.xls"');
header('Cache-Control: max-age=0');
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>