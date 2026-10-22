<?php
    $combinado = json_decode($_POST["combinado"],true);
    $totales = json_decode($_POST["totales"],true);
    $tipoReporte = $_POST['tipo_reporte'];
    $vigenciaActual = $_POST['vigencia_actual'];
    $vigenciaAnterior = $_POST['vigencia_anterior'];
    $centroCosto = isset($_POST['nombre_centro']) ? $_POST['nombre_centro'] : "";

    $strFechaInicial = HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$_POST["fecha_inicial"]]);
    $strFechaFinal = HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$_POST["fecha_final"]]);
    
    class MYPDF extends TCPDF {
        public $intConsecutivo;
        public $strFecha;
        public $strTitulo;
        public $strModulo;
        public $strEstado;

        public function Header(){
            $request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

            //Parte Izquierda
             $codigo_dominio = $_SESSION['codigo_dominio'];
	
            if ($codigo_dominio) {
                $logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
                
            } else {
                $logo1 = 'imagenes/escudo.jpg';
            }

            $this->Image($logo1,  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
            $this->SetFont('helvetica','B',8);
            $this->SetY(10);
            $this->RoundedRect(10, 10, 190, 25, 1,'');
            $this->Cell(0.1);
            $this->Cell(26,25,'','R',0,'L');
            $this->SetY(8);
            $this->SetX(40);
            $this->SetFont('helvetica','B',9);
            $this->Cell(140,15,strtoupper("$strRazon"),0,0,'C');
            $this->SetFont('helvetica','B',7);
            $this->SetY(12);
            $this->SetX(40);
            $this->Cell(140,15,'NIT: '.$strNit,0,0,'C');
            //*****************************************************************************************************************************
            $this->SetFont('helvetica','B',9);
            $this->SetY(23);
            $this->SetX(36);
            $this->Cell(164,12,$this->strTitulo,'T',0,'C');


            $this->SetFont('helvetica','B',7);
            $this->SetY(10);
            $this->SetX(167);
            $this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');
            $this->SetY(17);
            $this->SetX(167);
            $this->Cell(35,6,"". $this->intConsecutivo,"L",0,'L');

            //**********************************************************
            $this->SetFont('times','B',10);
            $this->ln(12);
            //**********************************************************
            if($this->strEstado=="R"){
                $img_file = media()."/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }else if($this->strEstado == "N"){
                $img_file = media()."/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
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
            $this->Cell(195,10,'','T',0,'T');
            $this->ln(2);
            $this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

            $this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
            //$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
        }
    }

    //dep($combinado);exit;

    $strFechafirma = date_format(date_create("now"),"Y-m-d");
    $intConsecutivo = 0;

    setFirmaPdf(["firma"=>19,"consecutivo"=>$intConsecutivo,"fecha"=>$strFechafirma]);
    $firma = getFirmaPdf(["firma"=>19,"consecutivo"=>$intConsecutivo,"fecha"=>$strFechafirma]);
    foreach($firma as $key => $value){
        $nombreFirma[$key] =  $value['nombre'];
        $cargoFirma[$key] =  $value['cargo'];
    }
    /* $nombreFirma = !empty($firma) ? ucwords(strtolower($firma[0]['nombre'])) : "";
    $cargoFirma = !empty($firma) ? ucfirst(strtolower($firma[0]['cargo'])) : ""; */
    
    //$strTitulo = $data['titulo_pagina'];
    $strTitulo = $centroCosto == "" ? "ESTADO DE SITUACIÓN FINANCIERA" : "ESTADO DE SITUACIÓN FINANCIERA - $centroCosto";
    $strFileName = $data['nombre_archivo'];
    $colores = getColores();
    
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    $pdf->intConsecutivo = "";
    $pdf->strFecha = HelperVarios::setFecha(["formato"=>"d/m/Y"]);
    $pdf->strTitulo = $strTitulo;
    $pdf->strModulo = $data['modulo'];

    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle($strTitulo);
    $pdf->SetSubject($strTitulo);
    $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
    $pdf->SetMargins(10, 38, 10);// set margins
    $pdf->SetHeaderMargin(38);// set margins
    $pdf->SetFooterMargin(17);// set margins
    $pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
    // set some language-dependent strings (optional)
    if (@file_exists(dirname(__FILE__).'/lang/spa.php'))
    {
        require_once(dirname(__FILE__).'/lang/spa.php');
        $pdf->setLanguageArray($l);
    }
    $pdf->AddPage();
    
    $pdf->ln();
    $pdf->ln();

    $alturaLetra = 7;
    $pdf->SetFont('Helvetica','B',$alturaLetra);

    $anchoCodigo = 10;
    $anchoNombre = 35;
    $anchoActual = 25;
    $anchoAnterior = 25;

    $pdf->ln();
    $pdf->MultiCell(190,4,"Desde $strFechaInicial Hasta $strFechaFinal","",'C',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->ln();

    $pdf->MultiCell($anchoCodigo,4,"Código","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Activos","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,"Periodo $vigenciaActual","B",'C',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,"Periodo $vigenciaAnterior","B",'C',false,0,'','',true,0,false,true,0,'M',true);

    $pdf->MultiCell($anchoCodigo,4,"Código","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Pasivos","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,"Periodo $vigenciaActual","B",'C',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,"Periodo $vigenciaAnterior","B",'C',false,0,'','',true,0,false,true,0,'M',true);
    
    $pdf->ln();
    $derecha = $pdf->GetY();

    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Corriente","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['activo_corriente_actual_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['activo_corriente_actual_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    

    $pdf->SetFont('Helvetica','',$alturaLetra);

    foreach ($combinado['activo_corriente'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
    }
    
    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"No corriente","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['activo_no_corriente_actual_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['activo_no_corriente_actual_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFont('Helvetica','',$alturaLetra);
    foreach ($combinado['activo_no_corriente'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
    }

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Total activos","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['total_activo_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['total_activo_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->ln();
    $pdf->ln();
    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Cuentas de orden deudoras","",'L',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['total_deudoras_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['total_deudoras_formato'],"BT",'R',false,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFont('Helvetica','',$alturaLetra);
    foreach ($combinado['deudoras'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
    }

    $pdf->SetY($derecha);
    //$pdf->SetX(105);

    $posicionCodigo=110;
    $posicionNombre = 115;
    $posicionActual = 150;
    $posicionAnterior = 175;

    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Corriente","",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['pasivo_corriente_actual_formato'],"BT",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['pasivo_corriente_actual_formato'],"BT",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFont('Helvetica','',$alturaLetra);

    foreach ($combinado['pasivo_corriente'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);
        $pdf->ln();
    }
    
    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"No corriente","",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['pasivo_no_corriente_actual_formato'],"BT",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['pasivo_no_corriente_actual_formato'],"BT",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFont('Helvetica','',$alturaLetra);
    foreach ($combinado['pasivo_no_corriente'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);
        $pdf->ln();
    }

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Total pasivos","",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['total_pasivo_formato'],"BT",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['total_pasivo_formato'],"BT",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Patrimonio","",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['patrimonio_formato'],"BT",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['patrimonio_formato'],"BT",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFont('Helvetica','',$alturaLetra);
    foreach ($combinado['patrimonio'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);
        $pdf->ln();
    }

    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Total pasivo y patrimonio","",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['pasivo_patrimonio_formato'],"BT",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['pasivo_patrimonio_formato'],"BT",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);


    $pdf->ln();
    $pdf->ln();
    $pdf->ln();
    $pdf->ln();
    $pdf->SetFont('Helvetica','B',$alturaLetra);
    $pdf->MultiCell($anchoCodigo,4,"","",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoNombre,4,"Cuentas de orden acreedoras","",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoActual,4,$totales['actual']['total_acreedoras_formato'],"BT",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
    $pdf->MultiCell($anchoAnterior,4,$totales['anterior']['total_acreedoras_formato'],"BT",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFont('Helvetica','',$alturaLetra);
    foreach ($combinado['acreedoras'] as $data) {
        $altura = $pdf->getNumLines($data['nombre'],$anchoNombre)*4;
        $pdf->MultiCell($anchoCodigo,$altura,$data['cuenta'],"",'L',false,0,$posicionCodigo,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoNombre,$altura,$data['nombre'],"",'L',false,0,$posicionNombre,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoActual,$altura,$data['saldo_final_formato'],"",'R',false,0,$posicionActual,'',true,0,false,true,0,'M',true);
        $pdf->MultiCell($anchoAnterior,$altura,$data['saldo_anterior_formato'],"",'R',false,0,$posicionAnterior,'',true,0,false,true,0,'M',true);
        $pdf->ln();
    }

    $pdf->ln();
    $pdf->ln();
    $pdf->ln();

    $totalFirmas = count(is_array($nombreFirma ?? null) ? $nombreFirma : []);

    $anchoFirma = 80;
    $altoFirma  = 20;
    $separacion = 10;

    $xInicial = 25;
    $yInicial = $pdf->GetY();

    foreach ($nombreFirma as $key => $value) {

        $x = $xInicial + (($anchoFirma + $separacion) * $key);

        $pdf->SetXY($x, $yInicial);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(
            $colores['blue_light']['rgb']['r'],
            $colores['blue_light']['rgb']['g'],
            $colores['blue_light']['rgb']['b']
        );

        $pdf->Cell($anchoFirma, 4, 'Firma', 1, 0, 'C', 1);

        $pdf->SetXY($x, $yInicial + 4);
        $pdf->SetFont('helvetica', '', 7);

        $pdf->SetFillColor(
            $colores['white']['rgb']['r'],
            $colores['white']['rgb']['g'],
            $colores['white']['rgb']['b']
        );

        $pdf->Cell($anchoFirma, $altoFirma, '', 1, 0, 'L', 1);

        $pdf->SetXY($x, $yInicial + 24);
        $pdf->Cell($anchoFirma, 4, "Nombre: $value", 1, 0, 'L', 1);

        $pdf->SetXY($x, $yInicial + 28);
        $pdf->Cell($anchoFirma, 4, "Cargo: " . $cargoFirma[$key], 1, 0, 'L', 1);
    }

    $pdf->SetY($yInicial + 40);

    $pdf->Output($strFileName.'.pdf', 'I');
?>


