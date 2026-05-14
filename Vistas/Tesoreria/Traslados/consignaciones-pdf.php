<?php
    $arrData = $data['data'];
    if(!empty($arrData)){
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
                $this->Image(URL.'/imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
                $this->Cell(35,6," NUMERO: ". $this->intConsecutivo,"L",0,'L');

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
        
        $strTitulo = $data['titulo_pagina'];
        $strFileName = $data['nombre_archivo'];
        $strFecha = HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$arrData['fecha']]);
        $colores = getColores();

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        $pdf->intConsecutivo = $arrData['id_consignacion'];
        $pdf->strFecha = $strFecha;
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
        $pdf->SetFont('Helvetica','',8);

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Fecha","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strFecha,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Concepto de consignación","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$arrData['concepto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(38,4,"CC","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,4,"Consignación","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,4,"Cuenta bancaria","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,4,"Banco","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $detalle = $arrData['detalle'];
        $total = 0;
        foreach ($detalle as $det) {
            $centroCosto = $det['cc']."-".$det['nombre'];
            $transaccion = $det['ntransaccion'];
            $razonsocial = $det['razonsocial'];
            $cuenta = $det['ncuentaban'];
            $valor = $det['valor'];
            $total+=$valor;

            $h = max($pdf->getNumLines($centroCosto,38),$pdf->getNumLines($transaccion,38),$pdf->getNumLines($razonsocial,38))*3;

            $pdf->MultiCell(38,$h,$centroCosto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,$transaccion,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,$cuenta,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,$razonsocial,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,formatNum($valor),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            if($pdf->GetY() > 230){
                $pdf->addPage();
            }
        }

        $pdf->ln();
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(152,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(38,4,formatNum($total),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->setY(230);
        $pdf->MultiCell(190,4,$strFirma,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln(); 
        $pdf->ln();
        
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
        $pdf->cell(90,4,"Nombre: ",'LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(90,4,"Cargo: ",'LRTB',0,'L',1);

        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


