<?php
    
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['liquidacion']['data'];

    if(!empty($arrData)){
        class MYPDF extends TCPDF{
            public $strFecha;
            public $strTitulo;
            public $strModulo;

            public function Header(){
                $request = configBasica();
                $strNit = $request['nit'];
                $strRazon = $request['razonsocial'];
                //Parte Izquierda
                $this->Image(URL.'/imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
                $this->SetFont('helvetica','B',8);
                $this->SetY(10);
                $this->RoundedRect(10, 10, 277, 25, 1,'');
                $this->Cell(0.1);
                $this->Cell(26,25,'','R',0,'L');
                $this->SetY(8);
                $this->SetX(40);
                $this->SetFont('helvetica','B',9);
                $this->Cell(242,15,strtoupper("$strRazon"),0,0,'C');
                $this->SetFont('helvetica','B',7);
                $this->SetY(12);
                $this->SetX(40);
                $this->Cell(242,15,'NIT: '.$strNit,0,0,'C');
                //*****************************************************************************************************************************
                $this->SetFont('helvetica','B',9);
                $this->SetY(23);
                $this->SetX(36);
                $this->Cell(251,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


                $this->SetFont('helvetica','B',7);
                $this->SetY(10);
                $this->SetX(257);
                $this->Cell(30,7," FECHA: ". $this->strFecha,"L",0,'L');
                $this->SetY(17);
                $this->SetX(257);
                $this->Cell(35,6,"","L",0,'L');

                //**********************************************************
                $this->SetFont('times','B',10);
                $this->ln(12);
                //**********************************************************
            }
            public function Footer(){
                $request = configBasica();
                $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
                $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
                $strEmail = $request['email'] !="" ? "Email: ".strtoupper($request['email']) :"";
                $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
                $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'];
                $strNick = $_SESSION['nickusu'];
                $strFecha = date("d/m/Y H:i:s");
                $strIp = $_SERVER['REMOTE_ADDR'];

                $this->SetFont('helvetica', 'I', 8);
                $txt = <<<EOD
                $strDireccion $strTelefono
                $strEmail $strWeb
                EOD;
                $this->SetFont('helvetica', 'I', 6);
                $this->Cell(277,10,'','T',0,'T');
                $this->ln(2);
                $this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

                $this->Cell(46, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(46, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(46, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
                $this->Cell(46, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(46, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(46, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }

        //dep($arrData);exit;

        $pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);
        
        $pdf->strTitulo = $strTitulo;
        $pdf->strModulo = $strModulo;
        $pdf->strFecha = $arrData['fecha']; 
        $colores = getColores();

        setFirmaPdf(["firma"=>21,"consecutivo"=>0,"fecha"=>$arrData['fecha']]);
        $firma = getFirmaPdf(["firma"=>21,"consecutivo"=>0,"fecha"=>$arrData['fecha']]);

        $nombreFirma = !empty($firma) ? ucwords(strtolower($firma[0]['nombre'])) : "";
        $cargoFirma = !empty($firma) ? ucfirst(strtolower($firma[0]['cargo'])) : "";

        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle($strTitulo);
        $pdf->SetSubject($strTitulo);
        $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
        $pdf->SetMargins(10, 38, 10);// set margins
        $pdf->SetHeaderMargin(38);// set margins
        $pdf->SetFooterMargin(17);// set margins
        $pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
        $pdf->AddPage();

        $alturaLetra = 6;

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',$alturaLetra);
        $pdf->MultiCell(53,5,"Código","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',$alturaLetra);
        $pdf->MultiCell(224,5,$arrData['id'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',$alturaLetra);
        $pdf->MultiCell(53,4,"Vigencia","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',$alturaLetra);
        $pdf->MultiCell(224,4,$arrData['vigencia'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',$alturaLetra);
        $pdf->MultiCell(53,4,"Mes","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',$alturaLetra);
        $pdf->MultiCell(224,4,$arrData['mes'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',$alturaLetra);

        $arrDataNomina = orderNomina($arrData['detalle']['liquidacion']);

        /* $arrCabecera = $arrDataNomina[0];
        $arrPagos = $arrCabecera['columnas'];
        $arrDescuentos = $arrCabecera['columnas_descuentos']; */

        $alturaEncabezado = 6;
        $anchoDocumento = 14;
        $anchoNombre = 16;
        $anchoCargo = 14;
        $anchoSector = 18;
        $anchoBasico = 16;
        $anchoDias = 7;
        $anchoDevengado = 16;
        $anchoAlimentacion = 16;
        $anchoTransporte = 16;
        $anchoOtrosPagos = 16;
        $anchoTotalDevengado = 16;
        $anchoSalud = 16;
        $anchoPension = 16;
        $anchoFsp = 16;
        $anchoRteFuente = 16;
        $anchoOtrosDescuentos = 16;
        $anchoTotalDeducidos = 16;
        $anchoNeto = 16;

        $pdf->MultiCell($anchoDocumento,$alturaEncabezado,"Documento","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$alturaEncabezado,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoCargo,$alturaEncabezado,"Cargo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoSector,$alturaEncabezado,"Sector","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoBasico,$alturaEncabezado,"Básico","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoDias,$alturaEncabezado,"Días","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoDevengado,$alturaEncabezado,"Devengado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAlimentacion,$alturaEncabezado,"Alimentación","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTransporte,$alturaEncabezado,"Transporte","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoOtrosPagos,$alturaEncabezado,"Otros pagos","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDevengado,$alturaEncabezado,"Total devengado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoSalud,$alturaEncabezado,"Salud","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoPension,$alturaEncabezado,"Pensión","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoFsp,$alturaEncabezado,"FSP","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoRteFuente,$alturaEncabezado,"Rte fuente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoOtrosDescuentos,$alturaEncabezado,"Otros descuentos","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"Total descuentos","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNeto,$alturaEncabezado,"Neto a pagar","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('Helvetica','',$alturaLetra);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);

        foreach ($arrDataNomina as $det) {
            
            $det['nombre'] = ucfirst(strtolower($det['nombre']));
            $det['cargo'] = ucfirst(strtolower($det['cargo']));
            $det['sector'] = ucfirst(strtolower($det['sector']));

            $lineasNombre = $pdf->getNumLines($det['nombre'],$anchoNombre);
            $lineasCargo = $pdf->getNumLines($det['cargo'],$anchoCargo);
            $lineasSector = $pdf->getNumLines($det['sector'],$anchoSector);

            $h = max($lineasCargo,$lineasNombre,$lineasSector)*4;

            $pdf->MultiCell($anchoDocumento,$h,$det['documento'],"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoNombre,$h,$det['nombre'],"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoCargo,$h,$det['cargo'],"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoSector,$h,$det['sector'],"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoBasico,$h,formatNum($det['salario']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoDias,$h,$det['dias'],"LRTB",'C',true,0,'','',true,0,false,true,0,'M',true);
            
            

            $otrosPagos = 0;
            $descuentos = 0;
            $alimentacion = 0;
            $transporte = 0;
            $devengado = 0;

            $excluirPagos = ["01","04","05"];
            $arrColumnas = [];
            foreach ($det['columnas'] as $col) {
                $tipo = $col['tipo'];
                if($tipo != "01" && $tipo != "04" && $tipo != "05"){
                    $otrosPagos+=$col['valor'];
                }

                if($tipo == "01"){
                    $devengado = $col['valor'];
                }

                if($tipo == "04"){
                    $alimentacion = $col['valor'];
                }

                if($tipo == "05"){
                    $transporte = $col['valor'];
                }
            }

            foreach ($det['columnas_descuentos'] as $col) {
                $descuentos+=$col['valor'];
            }
        

            $pdf->MultiCell($anchoDevengado,$h,formatNum($devengado),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoAlimentacion,$h,formatNum($alimentacion),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTransporte,$h,formatNum($transporte),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoOtrosPagos,$h,formatNum($otrosPagos),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDevengado,$h,formatNum($det['devengado']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoSalud,$h,formatNum($det['salud']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoPension,$h,formatNum($det['pension']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoFsp,$h,formatNum($det['fsp']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoRteFuente,$h,formatNum($det['retencion']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoOtrosDescuentos,$h,formatNum($descuentos),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['descuentos']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoNeto,$h,formatNum($det['neto']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $arrColumnas = validarColumna($anchoDevengado."-devengado",$det,$arrColumnas,$devengado);
            $arrColumnas = validarColumna($anchoAlimentacion."-alimentacion",$det,$arrColumnas,$alimentacion);
            $arrColumnas = validarColumna($anchoTransporte."-transporte",$det,$arrColumnas,$transporte);
            $arrColumnas = validarColumna($anchoOtrosPagos."-otros_pagos",$det,$arrColumnas,$otrosPagos);
            $arrColumnas = validarColumna($anchoTotalDevengado."-total_devengado",$det,$arrColumnas,$det['devengado']);
            $arrColumnas = validarColumna($anchoSalud."-salud",$det,$arrColumnas,$det['salud']);
            $arrColumnas = validarColumna($anchoPension."-pension",$det,$arrColumnas,$det['pension']);
            $arrColumnas = validarColumna($anchoFsp."-fsp",$det,$arrColumnas,$det['fsp']);
            $arrColumnas = validarColumna($anchoRteFuente."-retencion",$det,$arrColumnas,$det['retencion']);
            $arrColumnas = validarColumna($anchoOtrosDescuentos."-otros_descuentos",$det,$arrColumnas,$descuentos);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-descuentos",$det,$arrColumnas,$det['descuentos']);
            $arrColumnas = validarColumna($anchoNeto."-neto",$det,$arrColumnas,$det['neto']);

            if($pdf->GetY() > 150){
                $pdf->addPage();
            }
        }

        $arrNeto = $arrData['neto'];

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',$alturaLetra);

        $anchoTotales = $anchoDocumento+$anchoNombre+$anchoCargo+$anchoSector+$anchoBasico+$anchoDias;

        $pdf->MultiCell($anchoTotales,$alturaEncabezado,"Totales","LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);

        foreach ($arrColumnas as $det) {
            $ancho = explode("-",$det['columna'])[0];
            $pdf->MultiCell($ancho,$alturaEncabezado,formatNum($det['total']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
        }

        $pdf->setY(140);
        $pdf->MultiCell(190,4,$strFirma,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln(); 
        $pdf->ln();
        
        $pdf->setX(100);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->cell(90,4,"Firma",'LRTB',0,'C',1);
        $pdf->ln();
        $pdf->setX(100);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->cell(90,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(100);
        $pdf->cell(90,4,"Nombre: $nombreFirma",'LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(100);
        $pdf->cell(90,4,"Cargo: $cargoFirma",'LRTB',0,'L',1);

        /* $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total devengado");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Salud");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Pensión");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "FSP");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Retención en la fuente");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        foreach ($arrDescuentos as $det) {
            $objPHPExcel->getSheet(1)->setCellValue($col."7", "$det[nombre]");
            $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
            $col++;
        }
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total deducidos");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Neto a pagar");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true); */
        
        //Nómina

        $pdf->Output($strNombreArchivo.'.pdf', 'I');

    }

    function validarColumna($col,$det,$arrColumnas,$valor=0){
        if(!empty($arrColumnas)){
            $flag = false;
            foreach ($arrColumnas as &$data) {
                if($col == $data['columna']){
                    $flag = true;
                    if($valor > 0){
                        $data['total']+=$valor;
                    }else{
                        $data['total']+=$det['valor'];
                    }
                    break;
                }
            }
            if(!$flag){
                array_push($arrColumnas,["columna"=>$col,"total"=>$valor > 0 ? $valor : $det['valor']]);
            }
        }else{
            array_push($arrColumnas,["columna"=>$col,"total"=>$valor > 0 ? $valor : $det['valor']]);
        }
        return $arrColumnas;
    }

    function orderNomina($data){
        $arrDescuentos = [];

        foreach ($data as $det) {
            $descuentos = $det['descuentos'];
            foreach ($descuentos as $desc) {
                array_push($arrDescuentos,$desc);
            }
        }

        $arrFilasNomina = array_values(array_unique(array_column($data,"documento")));
        $arrColumnasNomina = array_values(array_unique(array_column($data,"tipo_pago")));
        $arrColumnasNominaDesc = array_values(array_unique(array_column($arrDescuentos,"tipo_retencion")));

        sort($arrColumnasNomina,SORT_NUMERIC);
        sort($arrColumnasNominaDesc,SORT_NUMERIC);

        $totalFilas = count($arrFilasNomina);
        $totalColumnas = count($arrColumnasNomina);
        $totalColumnasDescuentos = count($arrColumnasNominaDesc);
        $arrData = [];
        for ($i=0; $i < $totalFilas ; $i++) {

            $fila = $arrFilasNomina[$i];
            $arrFilaEmpleado = array_values(array_filter($data,function($e)use($fila){
                return $e['documento'] == $fila && $e['valor_neto'] > 0 && strpos($e['nombre'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false;
            }))[0];

            $arrFilaEmpleado = [
                "id"=>$arrFilaEmpleado['id'],
                "documento"=>$arrFilaEmpleado['documento'],
                "nombre"=>$arrFilaEmpleado['nombre_tercero'],
                "cargo"=>$arrFilaEmpleado['cargo'],
                "sector"=>$arrFilaEmpleado['sector'],
                "salario"=>$arrFilaEmpleado['salario'],
                "dias"=>$arrFilaEmpleado['dias'],
                "sueldo"=>$arrFilaEmpleado['total'],
            ];

            $arrFilaEmpleado['columnas'] = [];
            $arrFilaEmpleado['columnas_descuentos'] = [];
            $intTotalSalud = 0;
            $intTotalPension =0;
            $intTotalFsp = 0;
            $intTotalRetencion = 0;
            $intTotalDescuentos = 0;
            $intTotalDevengado = 0;
            //Pagos
            for ($j=0; $j < $totalColumnas; $j++) {

                $columna = $arrColumnasNomina[$j];
                $arrColumnaEmpleado = array_values(array_filter($data,function($e)use($columna){return $e['tipo_pago'] == $columna && $e['valor_neto'] != 0;}))[0];
                $arrColumnaValor = array_values(array_filter($data,function($e)use($columna,$fila){return $e['tipo_pago'] == $columna && $fila == $e['documento'] && $e['valor_neto'] != 0;}));
                
                array_push($arrFilaEmpleado['columnas'],array(
                    "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                    "valor"=>!empty($arrColumnaValor) ? $arrColumnaValor[0]['total'] : 0,
                    "tipo"=>$arrColumnaValor[0]['tipo_pago']
                ));

                if(!empty($arrColumnaValor)){
                    $intTotalSalud +=$arrColumnaValor[0]['valor_salud_empleado'];
                    $intTotalPension +=$arrColumnaValor[0]['valor_pension_empleado'];
                    $intTotalFsp +=$arrColumnaValor[0]['valor_fondo'];
                    $intTotalRetencion +=$arrColumnaValor[0]['valor_retencion'];
                    $intTotalDevengado +=$arrColumnaValor[0]['total'];
                }
            }
            //Descuentos
            for ($j=0; $j < $totalColumnasDescuentos; $j++) {

                $columna = $arrColumnasNominaDesc[$j];
                $arrColumnaEmpleado = array_values(array_filter($arrDescuentos,function($e)use($columna){return $e['tipo_retencion'] == $columna;}))[0];
                $arrColumnaValor = array_values(array_filter($arrDescuentos,function($e)use($columna,$fila){return $e['tipo_retencion'] == $columna && $fila == $e['tercero'];}));
                
                //Se valida cuando hay varios valores del mismo descuento
                if(count($arrColumnaValor) > 0){
                    $valorDescuento = 0;

                    foreach($arrColumnaValor as $descuento){ $valorDescuento+=$descuento['valor']; }

                    array_push($arrFilaEmpleado['columnas_descuentos'],array(
                        "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                        "valor"=>$valorDescuento,
                    ));
                    $intTotalDescuentos +=$valorDescuento;
                }else{
                    array_push($arrFilaEmpleado['columnas_descuentos'],array(
                        "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                        "valor"=>!empty($arrColumnaValor) ? $arrColumnaValor[0]['valor'] : 0,
                    ));
                    $intTotalDescuentos +=$arrColumnaValor[0]['valor'];
                }

            }
            $intTotalDescuentos = $intTotalSalud+$intTotalPension+$intTotalDescuentos+$intTotalFsp+$intTotalRetencion;
            $arrFilaEmpleado['salud'] = $intTotalSalud;
            $arrFilaEmpleado['pension'] = $intTotalPension;
            $arrFilaEmpleado['fsp'] = $intTotalFsp;
            $arrFilaEmpleado['retencion'] = $intTotalRetencion;
            $arrFilaEmpleado['descuentos'] =$intTotalDescuentos;
            $arrFilaEmpleado['devengado'] = $intTotalDevengado;
            $arrFilaEmpleado['neto'] = $intTotalDevengado-$intTotalDescuentos;
            array_push($arrData,$arrFilaEmpleado);
        }
        return $arrData;
    }
?>