<?php  
require_once 'PHPExcel/Classes/PHPExcel.php';
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");
$objPHPExcel = new PHPExcel();
$vig=vigencia_usuarios($_SESSION['cedulausu']);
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
$objPHPExcel->getActiveSheet()->mergeCells('A1:H1');
$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A1', 'Certificados Disponibilidad Presupuestal');

$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
$objFont->setName('Courier New'); 
$objFont->setSize(15); 
$objFont->setBold(true); 
$objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);

$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER); 
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER); 
$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:H2")	
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
$borders = array(
		'borders' => array(
		'allborders' => array(
			'style' => PHPExcel_Style_Border::BORDER_THIN,
			'color' => array('argb' => 'FF000000'),
		)
		),
	);
$objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A2', 'Vigencia')
			->setCellValue('B2', 'Numero')
			->setCellValue('C2', 'Valor')
			->setCellValue('D2', 'Saldo')
			->setCellValue('E2', 'Solicita')
			->setCellValue('F2', 'Objeto')
			->setCellValue('G2', 'Fecha')
			->setCellValue('H2', 'Estado');
$crit1=" ";
$crit2=" ";
$crit3=" ";
$vig = vigencia_usuarios($_SESSION['cedulausu']);
if ($_POST['vigencia']!=""){$crit1=" AND TB1.vigencia ='$_POST[vigencia]' ";}
else {$crit1=" AND TB1.vigencia ='$vig' ";}
if ($_POST['numero']!=""){$crit2=" AND TB1.consvigencia like '%$_POST[numero]%' ";}
if ($_POST['fechaini']!="" and $_POST['fechafin']!="" )
{	
	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'],$fecha);;
	$fechai=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fecha);
	$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	$crit3=" AND TB1.fecha between '$fechai' and '$fechaf'  ";
}
$sqlr="SELECT TB1.* FROM ccpetcdp TB1 WHERE TB1.estado!='A' $crit1 $crit2 $crit3  ORDER BY TB1.consvigencia";
$resp = mysqli_query($linkbd,$sqlr);
$i=3;
while ($row =($resp ? mysqli_fetch_row($resp) : null)){
	if($row[5]=="S"){
		$estado="Activo";
	}else if($row[5]=="N"){
		$estado="Anulado";
	}else if($row[5]=="C"){
		$estado="Con Registro";
	}

    $saldoCdp = saldoCdp($row[2], $row[1]);

	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(0,$i,$row[1]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(1,$i,$row[2]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(2,$i,(float)$saldoCdp[0]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(3,$i,(float)$saldoCdp[1]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(4,$i,$row[6]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(5,$i,$row[7]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(6,$i,$row[3]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(7,$i,$estado);
	$objPHPExcel->getActiveSheet()->getStyle("A$i:H$i")->applyFromArray($borders);
	$i=$i+1;
}


//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->setTitle('CDP');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="ccp-cdp.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>