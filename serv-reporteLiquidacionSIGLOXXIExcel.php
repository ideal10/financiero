<?php
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require "comun.inc";
	require "funciones.inc";
    ini_set('max_execution_time',99999999);
	session_start();
	$linkbd=conectar_v7();
	$objPHPExcel = new PHPExcel();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("REPORTE LIQUIDACION")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:CF1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE LIQUIDACION PERIODO DE FACTURACION: '.$_POST['corte']);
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
		-> getStyle ("A2:CF2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:M2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A2', 'Numero Factura')
			->setCellValue('B2', 'Código Usuario')
			->setCellValue('C2', 'Nombre Suscriptor')
			->setCellValue('D2', 'Estrato')
			->setCellValue('E2', 'Barrio')
			->setCellValue('F2', 'Dirección')
			->setCellValue('G2', 'Ruta')
			->setCellValue('H2', 'Código Ruta')
            ->setCellValue('I2', 'Servicio')
			->setCellValue('J2', 'Cargo Fijo')
			->setCellValue('K2', 'Consumo')
			->setCellValue('L2', 'Medidor')
			->setCellValue('M2', 'Lectura Anterior')
			->setCellValue('N2', 'Lectura Actual')
            ->setCellValue('O2', 'Consumo')
            ->setCellValue('P2', 'Cargo Fijo')
            ->setCellValue('Q2', 'Consumo Basico')
            ->setCellValue('R2', 'Consumo Complementario')
            ->setCellValue('S2', 'Consumo Suntuario')
            ->setCellValue('T2', 'Alumbrado')
            ->setCellValue('U2', 'Subsidio CF')
            ->setCellValue('V2', 'Subsidio CB')
            ->setCellValue('W2', 'Subsidio CC')
            ->setCellValue('X2', 'Subsidio CS')
            ->setCellValue('Y2', 'Contribucion CF')
            ->setCellValue('Z2', 'Contribucion CB')
            ->setCellValue('AA2', 'Contribucion CC')
            ->setCellValue('AB2', 'Contribucion CS')
            ->setCellValue('AC2', 'Deuda Anterior')
            ->setCellValue('AD2', 'Abonos')
            ->setCellValue('AE2', 'Acuerdos de Pago')
            ->setCellValue('AF2', 'Venta de Medidores')
            ->setCellValue('AG2', 'Interes Moratorio')
            
            ->setCellValue('AH2', 'Servicio')
			->setCellValue('AI2', 'Cargo Fijo')
			->setCellValue('AJ2', 'Consumo')
			->setCellValue('AK2', 'Medidor')
			->setCellValue('AL2', 'Lectura Anterior')
			->setCellValue('AM2', 'Lectura Actual')
            ->setCellValue('AN2', 'Consumo')
            ->setCellValue('AO2', 'Cargo Fijo')
            ->setCellValue('AP2', 'Consumo Basico')
            ->setCellValue('AQ2', 'Consumo Complementario')
            ->setCellValue('AR2', 'Consumo Suntuario')
            ->setCellValue('AS2', 'Alumbrado')
            ->setCellValue('AT2', 'Subsidio CF')
            ->setCellValue('AU2', 'Subsidio CB')
            ->setCellValue('AV2', 'Subsidio CC')
            ->setCellValue('AW2', 'Subsidio CS')
            ->setCellValue('AX2', 'Contribucion CF')
            ->setCellValue('AY2', 'Contribucion CB')
            ->setCellValue('AZ2', 'Contribucion CC')
            ->setCellValue('BA2', 'Contribucion CS')
            ->setCellValue('BB2', 'Deuda Anterior')
            ->setCellValue('BC2', 'Abonos')
            ->setCellValue('BE2', 'Acuerdos de Pago')
            ->setCellValue('BD2', 'Venta de Medidores')
            ->setCellValue('BF2', 'Interes Moratorio')
            
            ->setCellValue('BG2', 'Servicio')
			->setCellValue('BH2', 'Cargo Fijo')
			->setCellValue('BI2', 'Consumo')
			->setCellValue('BJ2', 'Medidor')
			->setCellValue('BK2', 'Lectura Anterior')
			->setCellValue('BL2', 'Lectura Actual')
            ->setCellValue('BM2', 'Consumo')
            ->setCellValue('BN2', 'Cargo Fijo')
            ->setCellValue('BO2', 'Consumo Basico')
            ->setCellValue('BP2', 'Consumo Complementario')
            ->setCellValue('BQ2', 'Consumo Suntuario')
            ->setCellValue('BR2', 'Alumbrado')
            ->setCellValue('BS2', 'Subsidio CF')
            ->setCellValue('BT2', 'Subsidio CB')
            ->setCellValue('BU2', 'Subsidio CC')
            ->setCellValue('BV2', 'Subsidio CS')
            ->setCellValue('BW2', 'Contribucion CF')
            ->setCellValue('BX2', 'Contribucion CB')
            ->setCellValue('BY2', 'Contribucion CC')
            ->setCellValue('BZ2', 'Contribucion CS')
            ->setCellValue('CA2', 'Deuda Anterior')
            ->setCellValue('CB2', 'Abonos')
            ->setCellValue('CC2', 'Acuerdos de Pago')
            ->setCellValue('CD2', 'Venta de Medidores')
            ->setCellValue('CE2', 'Interes Moratorio')
            ->setCellValue('CF2', 'Total Factura');

            
           
	$i=3;
	for($ii=0;$ii<count ($_POST['numFactura']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['numFactura'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['codUsuario'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['nombreSus'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['estrato'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['barrio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['direccion'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['ruta'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['codigoRuta'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:AG$i")->applyFromArray($borders);
		

        for($jj=0;$jj<count ($_POST['servicio'][$ii]);$jj++)
        {
            if($jj == 0)
            {
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValueExplicit ("I$i", $_POST['servicio'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("J$i", $_POST['estadoCF'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("K$i", $_POST['estadoCS'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("L$i", $_POST['medidor'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("M$i", $_POST['lecturaAnt'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("N$i", $_POST['lecturaAct'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("O$i", $_POST['consumo'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("P$i", $_POST['cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("Q$i", $_POST['cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("R$i", $_POST['cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("S$i", $_POST['cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("T$i", $_POST['alumbrado'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("U$i", $_POST['sb_cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("V$i", $_POST['sb_cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("W$i", $_POST['sb_cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("X$i", $_POST['sb_cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("Y$i", $_POST['cb_cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("Z$i", $_POST['cb_cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AA$i", $_POST['cb_cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AB$i", $_POST['cb_cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AC$i", $_POST['deuda_anterior'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AD$i", $_POST['abonos'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AE$i", $_POST['acuero_p'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AF$i", $_POST['venta_m'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AG$i", $_POST['interes_m'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            }

            if($jj == 1)
            {
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValueExplicit ("AH$i", $_POST['servicio'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AI$i", $_POST['estadoCF'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AJ$i", $_POST['estadoCS'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AK$i", $_POST['medidor'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AL$i", $_POST['lecturaAnt'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AM$i", $_POST['lecturaAct'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AN$i", $_POST['consumo'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("AO$i", $_POST['cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AP$i", $_POST['cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AQ$i", $_POST['cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AR$i", $_POST['cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AS$i", $_POST['alumbrado'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AT$i", $_POST['sb_cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AU$i", $_POST['sb_cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AV$i", $_POST['sb_cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AW$i", $_POST['sb_cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AX$i", $_POST['cb_cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AY$i", $_POST['cb_cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("AZ$i", $_POST['cb_cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BA$i", $_POST['cb_cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BB$i", $_POST['deuda_anterior'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BC$i", $_POST['abonos'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BD$i", $_POST['acuero_p'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BE$i", $_POST['venta_m'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BF$i", $_POST['interes_m'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            }
            

            if($jj == 2)
            {
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValueExplicit ("BG$i", $_POST['servicio'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BH$i", $_POST['estadoCF'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BI$i", $_POST['estadoCS'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BJ$i", $_POST['medidor'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BK$i", $_POST['lecturaAnt'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BL$i", $_POST['lecturaAct'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BM$i", $_POST['consumo'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("BN$i", $_POST['cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BO$i", $_POST['cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BP$i", $_POST['cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BQ$i", $_POST['cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BR$i", $_POST['alumbrado'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BS$i", $_POST['sb_cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BT$i", $_POST['sb_cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BU$i", $_POST['sb_cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BV$i", $_POST['sb_cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BW$i", $_POST['cb_cf'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BX$i", $_POST['cb_cb'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BY$i", $_POST['cb_cc'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("BZ$i", $_POST['cb_cs'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("CA$i", $_POST['deuda_anterior'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("CB$i", $_POST['abonos'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("CC$i", $_POST['acuero_p'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("CD$i", $_POST['venta_m'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("CE$i", $_POST['interes_m'][$ii][$jj], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            }
        }

        
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("CF$i", $_POST['total'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING);
        
        $i++;
	}
    
        

    



	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Y')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Z')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AA')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AB')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AC')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AD')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AE')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AF')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AG')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AH')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AI')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AJ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AK')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AL')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AM')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AN')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AO')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AP')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AQ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AR')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AS')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AT')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AU')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AV')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AW')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AX')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AY')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AZ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BA')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BB')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BC')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BD')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BE')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BF')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BG')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BH')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BI')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BJ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BK')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BL')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BM')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BN')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BO')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BP')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BQ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BR')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BS')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BT')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BU')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BV')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BW')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BX')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BY')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('BZ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('CA')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('CB')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('CC')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('CD')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('CE')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('CF')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="Reporte LIQUIDACION.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
	$objWriter->save('php://output');
	exit;
?>