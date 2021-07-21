<?php  
require_once 'PHPExcel/Classes/PHPExcel.php';
require"comun.inc";
require"funciones.inc";
session_start();
$linkbd=conectar_bd();  
$objPHPExcel = new PHPExcel();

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
$objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'Recaudo - Otros Recaudos');

$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
$objFont->setName('Courier New'); 
$objFont->setSize(15); 
$objFont->setBold(true); 
$objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);

$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER); 
$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER); 

$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A2', 'Codigo')
            ->setCellValue('B2', 'Nombre')
            ->setCellValue('C2', 'Fecha')
			->setCellValue('D2', 'Contribuyente')
			->setCellValue('E2', 'Valor')
			->setCellValue('F2', 'Estado')
			->setCellValue('G2', 'Factura');

$i=3;
$estado="";
$sqlr="select *from tesorecaudos where tesorecaudos.id_recaudo>-1 order by tesorecaudos.id_recaudo DESC";
$resp = mysql_query($sqlr,$linkbd);
while ($row =mysql_fetch_row($resp)) 
{
    if ($row[7]=='S')
    {
        $estado = "ACTIVO";
    }
    if ($row[7]=='N')
    {
        $estado = "ANULADO";
    }
    if ($row[7]=='P')
    {
        $estado="PAGO";
    }
    
    $sqlrf = "select factura_electronica from tesorecaudo_factura_elec where tesorecaudo_factura_elec.id_tesorecaudo = $row[0]";
    $respf = mysql_query($sqlrf, $linkbd);
    $rowf = mysql_fetch_row($respf);

	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(0,$i,$row[0]);
    $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(1,$i,utf8_encode($row[6]));
    $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(2,$i,$row[2]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(3,$i,$row[4]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(4,$i,$row[5]);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(5,$i,$estado);
	$objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(6,$i,$rowf[0]);
    $i++;
}

//----Propiedades de la hoja
$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);   
$objPHPExcel->getActiveSheet()->setTitle('Otros Recaudos');
$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Teso-Recaudo-Otros-Recaudos.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>