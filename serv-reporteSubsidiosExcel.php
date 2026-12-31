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
    ini_set('max_execution_time',99999999);
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("REPORTE SUBSIDIOS")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	
	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'FF000000'],
			]
		],
	];

    $styleArray = [
		"font"  => [
		"bold" => false,
		"color" => ["rgb" => "FF0000"],
		"size"  => 12,
		"name" => "Verdana"
		]];

    $tablaPorServicio = 1;
    $tot = 0;
    $cont = 0;
    $i=1;
    $encontrados = count((array) $_POST['servicio']);

    for($ij = 0; $ij < $encontrados; $ij++){

        $cont+=1;
        
        if($serv != $_POST['servicio'][$ij]){

            if($tablaPorServicio == 0){
                $tot = 1;
            }
            $tablaPorServicio = 1;
            //$tot = 0;
        }

        

        if($tot == 1){

           
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$i", 'TOTAL', DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$i", (float) $_POST['totUsuarios'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['totConsumoM3'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$i", (float) $_POST['totConsumo'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("E$i", (float) $_POST['totCargofijo'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("F$i", (float) $_POST['totSubsidio'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("G$i", (float) $_POST['totContribucion'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("H$i", (float) $_POST['total'][$cont], DataType :: TYPE_NUMERIC);
            $objPHPExcel->getActiveSheet()->getStyle("A$i:H$i")->applyFromArray($styleArray);
            $tot = 0;
            $i++;

        }

        if($tablaPorServicio == 1){

            $objPHPExcel->getActiveSheet()->mergeCells("A$i:H$i");
            $objPHPExcel->setActiveSheetIndex(0)->setCellValue("A$i", 'REPORTE SUBSIDIO PERIODO DE FACTURACION: '.$_POST['corte'].' - '.$_POST['nombreServ'][$ij]);
            $objFont=$objPHPExcel->getActiveSheet()->getStyle("A$i")->getFont();
            $objFont->setName('Courier New');
            $objFont->setSize(15);
            $objFont->setBold(true);
            $objFont->setUnderline(Font::UNDERLINE_SINGLE);
            $objFont->getColor()->setARGB( Color::COLOR_BLACK);
            $objAlign=$objPHPExcel->getActiveSheet()->getStyle("A$i")->getAlignment(); 
            $objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $objAlign->setVertical(Alignment::VERTICAL_CENTER);
            $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$i")	
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('A6E5F3');
            $i+=1;
            $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$i:H$i")
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('A6E5F3');

            $objPHPExcel->getActiveSheet()->getStyle("A$i:H$i")->applyFromArray($borders);
            $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$i", 'Clase de uso')
                ->setCellValue("B$i", 'Usuarios')
                ->setCellValue("C$i", 'Consumo M3')
                ->setCellValue("D$i", 'Facturacion de consumo')
                ->setCellValue("E$i", 'Cargo fijo')
                ->setCellValue("F$i", 'Valor subsidio')
                ->setCellValue("G$i", 'Valor contribucion')
                ->setCellValue("H$i", 'Valor a pagar (Diferencia Sub. menos Cont.)');

            $serv = $_POST['servicio'][$ij];
            
			$tablaPorServicio = 0;
            $i+=1;
            
        }


        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$i", $_POST['claseDeUso'][$ij], DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$i", (float) $_POST['usuarios'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['consumoM3'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$i", (float) $_POST['consumo'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("E$i", (float) $_POST['cargoFijo'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("F$i", (float) $_POST['valorSubsidio'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("G$i", (float) $_POST['valorContribucion'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("H$i", '', DataType :: TYPE_STRING);

        $i++;

        if($encontrados == $cont){
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$i", 'TOTAL', DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$i", (float) $_POST['totUsuarios'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['totConsumoM3'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$i", (float) $_POST['totConsumo'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("E$i", (float) $_POST['totCargofijo'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("F$i", (float) $_POST['totSubsidio'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("G$i", (float) $_POST['totContribucion'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("H$i", (float) $_POST['total'][$cont], DataType :: TYPE_NUMERIC);
            $objPHPExcel->getActiveSheet()->getStyle("A$i:H$i")->applyFromArray($styleArray);
            $tot = 0;
            $i++;
        }
    }

    $objPHPExcel->getActiveSheet()->getStyle("A$i:H$i")->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(40);

    $tablaPorServicio = 1;
    $tot = 0;
    $cont = 0;

    $encontrados = count((array) $_POST['servicio1']);

    for($ij = 0; $ij < $encontrados; $ij++){
        
        $cont+=1;
        if($serv != $_POST['servicio1'][$ij]){
            if($tablaPorServicio == 0){
                $tot = 1;
            }
            $tablaPorServicio = 1;
            //$tot = 0;
        }

        if($tot == 1){

            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$i", 'TOTAL', DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$i", (float) $_POST['totUsuarios1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['totalTarifaCobrada1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$i", (float) $_POST['totSubsidio1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("E$i", (float) $_POST['totContribucion1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("F$i", (float) $_POST['total1'][$cont], DataType :: TYPE_NUMERIC);
            $objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray($styleArray);
            $i++;
        }

        if($tablaPorServicio == 1){

            $objPHPExcel->getActiveSheet()->mergeCells("A$i:F$i");
            $objPHPExcel->setActiveSheetIndex(0)->setCellValue("A$i", 'REPORTE SUBSIDIO PERIODO DE FACTURACION: '.$_POST['corte'].' - '.$_POST['nombreServ1'][$ij]);
            $objFont=$objPHPExcel->getActiveSheet()->getStyle("A$i")->getFont();
            $objFont->setName('Courier New');
            $objFont->setSize(15);
            $objFont->setBold(true);
            $objFont->setUnderline(Font::UNDERLINE_SINGLE);
            $objFont->getColor()->setARGB( Color::COLOR_BLACK);
            $objAlign=$objPHPExcel->getActiveSheet()->getStyle("A$i")->getAlignment(); 
            $objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $objAlign->setVertical(Alignment::VERTICAL_CENTER);
            $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$i")	
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('A6E5F3');
            $i+=1;
            $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$i:F$i")
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('A6E5F3');

            $objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray($borders);
            $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$i", 'Clase de uso')
                ->setCellValue("B$i", 'Usuarios')
                ->setCellValue("C$i", 'Valor Total Tarifa Cobrada')
                ->setCellValue("D$i", 'Valor Subsidio')
                ->setCellValue("E$i", 'Contribución Facturaci&oacute;n de consumo')
                ->setCellValue("F$i", 'Valor a pagar (Diferencia Sub. menos Cont.)');

            $serv = $_POST['servicio1'][$ij];
			$tablaPorServicio = 0;
            $i+=1;
            
        }


        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$i", $_POST['claseDeUso1'][$ij], DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$i", (float) $_POST['rowCargoFijo1'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['totalTarifaCobradaD1'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$i", (float) $_POST['subsidio1'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("E$i", (float) $_POST['contribucion1'][$ij], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("F$i", (float) '', DataType :: TYPE_NUMERIC);

        $i++;
        
        if($encontrados == $cont){
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$i", 'TOTAL', DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$i", (float) $_POST['totUsuarios1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['totalTarifaCobrada1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$i", (float) $_POST['totSubsidio1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("E$i", (float) $_POST['totContribucion1'][$cont], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("F$i", (float) $_POST['total1'][$cont], DataType :: TYPE_NUMERIC);
            $objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray($styleArray);
            $i++;
        }
    }

    
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(30);

	$objPHPExcel->getActiveSheet()->setTitle('Subsidios');
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="Reporte Subsidios.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>