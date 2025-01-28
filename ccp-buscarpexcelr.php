<?php
require_once 'PHPExcel/Classes/PHPExcel.php';
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
ini_set('max_execution_time',99999999);
header("Content-type: application/json");
session_start();
$linkbd=conectar_v7();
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
$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'Registros Presupuestales');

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
            ->setCellValue('B2', 'No RP')
			->setCellValue('C2', 'No CDP')
            ->setCellValue('D2', 'Objeto')
            ->setCellValue('E2', 'Tercero')
            ->setCellValue('F2', 'Valor')
            ->setCellValue('G2', 'Fecha')
            ->setCellValue('H2', 'Estado')
            ->setCellValue('I2', 'Saldo');
$crit1=" ";
$crit2=" ";
$crit3=" ";
$vig=vigencia_usuarios($_SESSION['cedulausu']);
if ($_POST['vigencia']!=""){$crit1=" AND TB1.vigencia ='$_POST[vigencia]' ";}
else {$crit1=" AND TB1.vigencia ='$vig' ";}
if ($_POST['numero']!=""){$crit2=" AND TB1.consvigencia like '%$_POST[numero]%' ";}
if ($_POST['fechaini']!="" and $_POST['fechafin']!="" )
{
  preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'],$fecha);
	$fechai=$fecha[3]."-".$fecha[2]."-".$fecha[1];
  preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fecha);
	$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	$crit3=" AND TB1.fecha between '$fechai' and '$fechaf'  ";
}
$sqlr="SELECT TB1.* FROM ccpetrp TB1 WHERE TB1.estado<>'' $crit1 $crit2 $crit3 ORDER BY TB1.consvigencia";
$resp = mysqli_query($linkbd,$sqlr);
$i=3;
$j=3;
while ($row =mysqli_fetch_row($resp))
{
	switch ($row[3])
	{
		case "S":	$estado="Activo";break;
		case "N":	$estado="Activo";break;
		case "C":	$estado="Completo";break;
		case "R":	$estado="Reversado";break;
		case "PR":	$estado="Reversado Parcial";break;
    }
    if ($estado == "Reversado"){
        $saldo = generaSaldoRPccpet($row[1],$row[0]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(0,$j,$row[0]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(1,$j,$row[1]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(2,$j,$row[2]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(3,$j,$row[11]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(4,$j,$row[5]." - ".buscatercero($row[5]));
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(5,$j,(float)$row[6]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(6,$j,date('d-m-Y',strtotime($row[4])));
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(7,$j,$estado);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(8,$j,$saldo);
        $objPHPExcel->getActiveSheet()->getStyle("A$j:I$j")->applyFromArray($borders);
        $j+=1;
    }

    $i=$i+1;
}


//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(35);
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->setTitle('RP');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="presu-rp.xls"');
header('Cache-Control: max-age=0');

$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>
