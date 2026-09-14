<?php

    $arrData = $data['data']['data'];
    $strFechaInicial = $data['fecha_inicial'];
    $strFechaFinal = $data['fecha_final'];
    $arrTercero = $data['data']['tercero'];

    $codigo_dominio = $_SESSION['codigo_dominio'];
	if ($codigo_dominio) {
		$logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
	} else {
		$logo1 = 'imagenes/escudo.jpg';
	}
    $GLOBALS['logo1'] = $logo1;
    
    if(!empty($arrData)){
        class MYPDF extends TCPDF {
            private $intConsecutivo;
            private $strFecha;
            private $strTitulo;
            private $strModulo;
            private $strEstado;
            public function Header(){
                $arrData = explode(",",$this->getHeaderData()['string']);
                $this->intConsecutivo = "";
                $this->strFecha = $arrData[1];
                $this->strEstado = $arrData[2];
                $this->strTitulo = $arrData[3];
                $this->strModulo = $arrData[4];
                $request = configBasica();
                $strNit = $request['nit'];
                $strRazon = $request['razonsocial'];
                $logo1 = $GLOBALS['logo1'];

                //Parte Izquierda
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
                $this->Cell(164,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


                $this->SetFont('helvetica','B',7);
                $this->SetY(10);
                $this->SetX(167);
                $this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');
                $this->SetY(17);
                $this->SetX(167);
                $this->Cell(35,6,"","L",0,'L');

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

        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFechafirma = date_format(date_create("now"),"Y-m-d");
        $colores = getColores();
        $intConsecutivo = 0;

        setFirmaPdf(["firma"=>13,"consecutivo"=>$intConsecutivo,"fecha"=>$strFechafirma]);
        $firma = getFirmaPdf(["firma"=>13,"consecutivo"=>$intConsecutivo,"fecha"=>$strFechafirma]);
        $nombreFirma = !empty($firma) ? ucwords(strtolower($firma[0]['nombre'])) : "";
        $cargoFirma = !empty($firma) ? ucfirst(strtolower($firma[0]['cargo'])) : "";

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","'',$strFecha,'',$strTitulo,$strModulo");
        $pdf->SetDocInfoUnicode (true);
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
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Periodos laborados","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,"Desde $strFechaInicial hasta $strFechaFinal","RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Empleado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,$arrTercero['tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"CC o NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,$arrTercero['nombre'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Cargo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,$arrTercero['cargo'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Dias laborados","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,$arrTercero['dias'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();
        $pdf->ln();

        if(!empty($arrData)){
            foreach ($arrData as $cab) {
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,$cab['titulo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,$cab['descripcion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();

                $pdf->SetFillColor(153,221,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->SetTextColor(0,0,0);
                $pdf->MultiCell(100,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,"Ingresos","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,"Descuentos","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                if($pdf->GetY()>200){
                    $pdf->AddPage();
                }
                $fill = false;
                foreach ($cab['ingresos'] as $det) {
                    $pdf->SetFillColor(245,245,245);
                    $pdf->SetFont('helvetica','',9);
                    $fill = !$fill;
                    $pdf->MultiCell(100,4,$det['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(45,4,formatNum($det['total']),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(45,4,formatNum(0),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if($pdf->GetY()>200){
                        $pdf->AddPage();
                    }
                }
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(100,4,"TOTAL INGRESOS","",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum($cab['total_ingresos']),"",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum(0),"",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                foreach ($cab['descuentos'] as $det) {
                    $pdf->SetFillColor(245,245,245);
                    $pdf->SetFont('helvetica','',9);
                    $fill = !$fill;
                    $pdf->MultiCell(100,4,$det['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(45,4,formatNum(0),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(45,4,"-".formatNum($det['total']),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if($pdf->GetY()>200){
                        $pdf->AddPage();
                    }
                }
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(100,4,"TOTAL DESCUENTOS","",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum(0),"",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,"-".formatNum($cab['total_descuentos']),"",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();

                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(100,4,"TOTAL A PAGAR","",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum(0),"",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum($cab['total_neto']),"",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
            }

            $pdf->SetFillColor(51, 153, 204);
            $pdf->SetTextColor(255,255,255);
            $pdf->SetFont('helvetica','B',9);
            $pdf->MultiCell(190,4,"TOTAL GENERAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetTextColor(0,0,0);
            $pdf->SetFillColor(245,245,245);
            $pdf->SetFont('helvetica','B',9);

            $pdf->MultiCell(100,4,"INGRESOS","",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(90,4,formatNum($arrTercero['total_ingresos']),"",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->MultiCell(100,4,"DESCUENTOS","",'L',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(90,4,"-".formatNum($arrTercero['total_descuentos']),"",'R',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->MultiCell(100,4,"NETO","",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(90,4,formatNum($arrTercero['neto']),"",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
        }

        $pdf->setX(60);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->cell(90,4,"Firma",'LRTB',0,'C',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->cell(90,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(90,4,"Nombre: $nombreFirma",'LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(90,4,"Cargo: $cargoFirma",'LRTB',0,'L',1);

        $pdf->ln();
        $pdf->ln();
        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


