<?php  
    require __DIR__ . '/vendor/autoload.php';
    require "comun.inc";
    require "funciones.inc";
    session_start();
    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");  
    $objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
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
    $objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A1', 'BANCOS SALDOS');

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
            -> getStyle ("A2:G2")	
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
    $objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A2', 'Nit Tercero')
                ->setCellValue('B2', 'Razon Social')
                ->setCellValue('C2', 'Cuenta')
                ->setCellValue('D2', 'Cuenta Contable')
                ->setCellValue('E2', 'Cuenta Bancaria')
                ->setCellValue('F2', 'Tipo Cuenta')
                ->setCellValue('G2', 'Saldo');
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
        preg_match( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechafin'],$fecha);
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'],$fecha);
        $fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
        $crit3=" AND TB1.fecha between '$fechai' and '$fechaf'  ";
    }
    $i=3;
    for($ii=0;$_POST['nitercero'] != null && $ii<=count ($_POST['nitercero']);$ii++)
    {
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(0,$i,$_POST['nitercero'][$ii]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(1,$i,$_POST['razonsocial'][$ii]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(2,$i,$_POST['cuenta'][$ii]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(3,$i,$_POST['cuentacont'][$ii]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(4,$i,$_POST['cuentaban'][$ii]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(5,$i,$_POST['tipocuenta'][$ii]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(6,$i,utf8_encode($_POST['saldo'][$ii]));
        $objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);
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
    $objPHPExcel->getActiveSheet()->setTitle('BANCOS');
    $objPHPExcel->setActiveSheetIndex(0);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="SALDO-BANCOS.xlsx"');
    header('Cache-Control: max-age=0');
    
    $objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    exit;

?>