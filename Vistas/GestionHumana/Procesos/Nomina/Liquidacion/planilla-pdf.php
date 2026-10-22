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

        $alturaEncabezado = 5;
        $anchoDocumento = 15;
        $anchoNombre = 15;
        $anchoCargo = 15;
        $anchoSector = 18;
        $anchoBasico = 15;
        $anchoDias = 7;
        $anchoDevengado = 15;
        $anchoAlimentacion = 15;
        $anchoTransporte = 15;
        $anchoOtrosPagos = 14;
        $anchoTotalDevengado = 14;
        $anchoSalud = 14;
        $anchoPension = 14;
        $anchoFsp = 14;
        $anchoRteFuente = 14;
        $anchoOtrosDescuentos = 14;
        $anchoTotalDeducidos = 14;
        $anchoNeto = 13;

        $pdf->MultiCell($anchoDocumento,$alturaEncabezado,"Documento","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$alturaEncabezado,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoBasico,$alturaEncabezado,"Básico","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoDias,$alturaEncabezado,"Días","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAlimentacion,$alturaEncabezado,"ARP","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTransporte,$alturaEncabezado,"Salud empleado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoOtrosPagos,$alturaEncabezado,"Salud empresa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDevengado,$alturaEncabezado,"Total salud","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoSalud,$alturaEncabezado,"Pensión empleado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoPension,$alturaEncabezado,"FSP","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoFsp,$alturaEncabezado,"Pensión empresa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoRteFuente,$alturaEncabezado,"Total pensión","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoOtrosDescuentos,$alturaEncabezado,"CCF","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"SENA","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"ICBF","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"Ins.técnico","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"ESAP","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"Neto empresa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoTotalDeducidos,$alturaEncabezado,"Neto empleado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNeto,$alturaEncabezado,"Neto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('Helvetica','',$alturaLetra);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);

        $totalDevengado = 0;
        $totalAlimentacion = 0;
        $totalTransporte = 0;
        $totalOtrosPagos = 0;
        $totalDevengadoResultado = 0;
        $totalSalud = 0;
        $totalPension = 0;
        $totalFsp = 0;
        $totalRteFuente = 0;
        $totalOtrosDescuentos = 0;
        $totalDescuentosResultado = 0;
        $totalNeto = 0;

        $arrColumnas = [];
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
            $pdf->MultiCell($anchoBasico,$h,formatNum($det['salario']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoDias,$h,$det['dias'],"LRTB",'C',true,0,'','',true,0,false,true,0,'M',true);
            

            $pdf->MultiCell($anchoAlimentacion,$h,formatNum($det['arl']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTransporte,$h,formatNum($det['salud_empleado']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoOtrosPagos,$h,formatNum($det['salud_empresa']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDevengado,$h,formatNum($det['total_salud']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoSalud,$h,formatNum($det['pension_empleado']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoPension,$h,formatNum($det['fondo']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoFsp,$h,formatNum($det['pension_empresa']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoRteFuente,$h,formatNum($det['total_pension']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoOtrosDescuentos,$h,formatNum($det['ccf']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['sena']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['icbf']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['inst']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['esap']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['neto_empresa']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoTotalDeducidos,$h,formatNum($det['neto_empleado']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell($anchoNeto,$h,formatNum($det['neto']),"LRTB",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $arrColumnas = validarColumna($anchoAlimentacion."-arl",$det,$arrColumnas,$det['arl']);
            $arrColumnas = validarColumna($anchoTransporte."-salud_empleado",$det,$arrColumnas,$det['salud_empleado']);
            $arrColumnas = validarColumna($anchoOtrosPagos."-salud_empresa",$det,$arrColumnas,$det['salud_empresa']);
            $arrColumnas = validarColumna($anchoTotalDevengado."-total_salud",$det,$arrColumnas,$det['total_salud']);
            $arrColumnas = validarColumna($anchoSalud."-pension_empleado",$det,$arrColumnas,$det['pension_empleado']);
            $arrColumnas = validarColumna($anchoPension."-fondo",$det,$arrColumnas,$det['fondo']);
            $arrColumnas = validarColumna($anchoFsp."-pension_empresa",$det,$arrColumnas,$det['pension_empresa']);
            $arrColumnas = validarColumna($anchoRteFuente."-total_pension",$det,$arrColumnas,$det['total_pension']);
            $arrColumnas = validarColumna($anchoOtrosDescuentos."-ccf",$det,$arrColumnas,$det['ccf']);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-sena",$det,$arrColumnas,$det['sena']);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-icbf",$det,$arrColumnas,$det['icbf']);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-inst",$det,$arrColumnas,$det['inst']);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-esap",$det,$arrColumnas,$det['esap']);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-neto_empresa",$det,$arrColumnas,$det['neto_empresa']);
            $arrColumnas = validarColumna($anchoTotalDeducidos."-neto_empleado",$det,$arrColumnas,$det['neto_empleado']);
            $arrColumnas = validarColumna($anchoNeto."-neto",$det,$arrColumnas,$det['neto']);

            if($pdf->GetY() > 150){
                $pdf->addPage();
            }
        }

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',$alturaLetra);

        $anchoTotales = $anchoDocumento+$anchoNombre+$anchoBasico+$anchoDias;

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

        $totalFilas = count(is_array($arrFilasNomina ?? null) ? $arrFilasNomina : []);
        $totalColumnas = count(is_array($arrColumnasNomina ?? null) ? $arrColumnasNomina : []);
        $totalColumnasDescuentos = count(is_array($arrColumnasNominaDesc ?? null) ? $arrColumnasNominaDesc : []);
        $arrData = [];
        for ($i=0; $i < $totalFilas ; $i++) {
            $fila = $arrFilasNomina[$i];
            $arrFilaEmpleado = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($fila){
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
            $intTotalSaludEmpresa = 0;
            $intTotalPensionEmpresa =0;
            $intTotalSaludEmpleado = 0;
            $intTotalPensionEmpleado =0;
            $intTotalSalud = 0;
            $intTotalPension = 0;
            $intTotalFsp = 0;
            $intTotalRetencion = 0;
            $intTotalDescuentos = 0;
            $intTotalDevengado = 0;
            $intTotalArl = 0;
            $intTotalEmpleado = 0;
            $intTotalResultado = 0;
            $intTotalCcf =0;
            $intTotalSena =0;
            $intTotalIcbf =0;
            $intTotalInst =0;
            $intTotalEsap =0;
            //Pagos
            for ($j=0; $j < $totalColumnas; $j++) {
                $columna = $arrColumnasNomina[$j];
                $arrColumnaEmpleado = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($columna){
                    return $e['tipo_pago'] == $columna && $e['valor_neto'] != 0;
                }))[0];
                $arrColumnaValor = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($columna,$fila){
                    return $e['tipo_pago'] == $columna && $fila == $e['documento'] && $e['valor_neto'] != 0;
                }));
                foreach($arrColumnaValor as $det){
                    $intTotalSaludEmpresa +=$det['valor_salud_empresa'];
                    $intTotalPensionEmpresa +=$det['valor_pension_empresa'];
                    $intTotalSaludEmpleado +=$det['salud_empleado'];
                    $intTotalPensionEmpleado +=$det['pension_empleado'];
                    $intTotalFsp +=$det['fondo_empleado'];
                    $intTotalCcf +=$det['valor_aporte_ccf'];
                    $intTotalSena +=$det['valor_aporte_sena'];
                    $intTotalIcbf +=$det['valor_aporte_icbf'];
                    $intTotalInst +=$det['valor_aporte_inst'];
                    $intTotalEsap +=$det['valor_aporte_esap'];
                    $intTotalArl +=$det['valor_arl'];
                    $intTotalDevengado +=$det['total'];
                    $intTotalEmpleado +=$det['valor_empleado'];
                    $intTotalResultado +=$det['resultado'];
                }
            }
            $intTotalPension = $intTotalPensionEmpresa+$intTotalPensionEmpleado+$intTotalFsp;
            $intTotalSalud = $intTotalSaludEmpresa+$intTotalSaludEmpleado;
            $intTotalDescuentos = $intTotalSaludEmpresa+$intTotalPensionEmpresa+$intTotalCcf+$intTotalSena+$intTotalIcbf+$intTotalInst+$intTotalEsap+$intTotalArl;
            $arrFilaEmpleado['devengado'] = $intTotalDevengado;
            $arrFilaEmpleado['arl'] = $intTotalArl;
            $arrFilaEmpleado['salud_empresa'] = $intTotalSaludEmpresa;
            $arrFilaEmpleado['salud_empleado'] = $intTotalSaludEmpleado;
            $arrFilaEmpleado['pension_empresa']= $intTotalPensionEmpresa;
            $arrFilaEmpleado['pension_empleado'] = $intTotalPensionEmpleado;
            $arrFilaEmpleado['total_salud'] = $intTotalSalud;
            $arrFilaEmpleado['total_pension'] = $intTotalPension;
            $arrFilaEmpleado['fondo'] = $intTotalFsp;
            $arrFilaEmpleado['ccf'] = $intTotalCcf;
            $arrFilaEmpleado['sena'] = $intTotalSena;
            $arrFilaEmpleado['icbf'] = $intTotalIcbf;
            $arrFilaEmpleado['inst'] = $intTotalInst;
            $arrFilaEmpleado['esap'] = $intTotalEsap;
            $arrFilaEmpleado['neto_empresa'] = $intTotalDescuentos;
            $arrFilaEmpleado['neto_empleado'] = $intTotalEmpleado;
            $arrFilaEmpleado['neto'] = $intTotalResultado;
            array_push($arrData,$arrFilaEmpleado);
        }
        return $arrData;
    }
?>