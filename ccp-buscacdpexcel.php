<?php  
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
$objFont->setUnderline(Font::UNDERLINE_SINGLE);
$objFont->getColor()->setARGB( Color::COLOR_BLACK);

$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER); 
$objAlign->setVertical(Alignment::VERTICAL_CENTER); 
$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:H2")	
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
while ($row =$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){
	if($row[5]=="S"){
		$estado="Activo";
	}else if($row[5]=="N"){
		$estado="Anulado";
	}else if($row[5]=="C"){
		$estado="Con Registro";
	}

    $saldoCdp = saldoCdp($row[2], $row[1]);

	$objPHPExcel->getActiveSheet()->setCellValue([1, $i], $row[1]);
	$objPHPExcel->getActiveSheet()->setCellValue([2, $i], $row[2]);
	$objPHPExcel->getActiveSheet()->setCellValue([3, $i], (float)$saldoCdp[0]);
	$objPHPExcel->getActiveSheet()->setCellValue([4, $i], (float)$saldoCdp[1]);
	$objPHPExcel->getActiveSheet()->setCellValue([5, $i], $row[6]);
	$objPHPExcel->getActiveSheet()->setCellValue([6, $i], $row[7]);
	$objPHPExcel->getActiveSheet()->setCellValue([7, $i], $row[3]);
	$objPHPExcel->getActiveSheet()->setCellValue([8, $i], $estado);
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
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>