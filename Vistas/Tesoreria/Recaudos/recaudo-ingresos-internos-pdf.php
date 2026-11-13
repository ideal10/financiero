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
                $this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
        $strFecha = $arrData['fecha_formato'];
        $colores = getColores();
        
        $arrBanco = $arrData['banco'];
        $recaudado = $arrData['mediopago'];

        $arrFecha = explode("-",$arrData['fecha']);
        $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
        $strConcepto = $arrData['concepto'];
        $strTipoRecaudo = $recaudado == 1 ? "Banco" : "SSF";
        $strRecaudado = $strTipoRecaudo == "Banco" ? $arrBanco['nombre']." - ".$arrBanco['cuenta_banco'] : $strTipoRecaudo;

        $arrDet = $arrData['detalle'];
        $arrPres = $arrData["presupuesto"];
        $arrCont = $arrData["contabilidad"];
        $total = formatNum($arrData['valor'], 2);

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);

        $pdf->intConsecutivo = $arrData['id_recibos'];
        $pdf->strFecha = $strFecha;
        $pdf->strTitulo = $strTitulo;
        $pdf->strModulo = $data['modulo'];
        $pdf->strEstado = $arrData['estado'];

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
        if (@file_exists(__DIR__.'/lang/spa.php'))
        {
            require_once(__DIR__.'/lang/spa.php');
            $pdf->setLanguageArray($l);
        }
        $pdf->AddPage();
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',11);
        $pdf->MultiCell(40,4,"Liquidacion","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',11);
        $pdf->MultiCell(150,4,$arrData['id_recaudo'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',11);
        $pdf->MultiCell(40,4,"Recibido de","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',11);
        $pdf->MultiCell(150,4,$arrData['nombre'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',11);
        $pdf->MultiCell(40,4,"CC o NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',11);
        $pdf->MultiCell(150,4,$arrData['tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',11);
        $pdf->MultiCell(40,4,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',11);
        $pdf->MultiCell(150,4,$total,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',11);
        $pdf->MultiCell(40,4,"Forma de pago","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','',11);
        $pdf->MultiCell(150,4,$strRecaudado,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->ln();
        $pdf->ln();
        $pdf->SetFont('helvetica','B',9);
        $pdf->MultiCell(40,10,"OBJETO:","LRBT",'LRBT',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->MultiCell(150,10,$strConcepto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->SetFont('Helvetica','b',11);
        $pdf->MultiCell(190,4,"DETALLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        if(!empty($arrDet)){
            $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
            $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);

            $pdf->SetFont('helvetica','B',10);
            $pdf->MultiCell(150,4,"Descripcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $fill = true;
            foreach ($arrDet as $data) {
                $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
                $pdf->SetFont('helvetica','',9);
                $height = 5;
                $pdf->MultiCell(150,$height,$data['codigo_ingreso']." ".$data['nombre_ingreso'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(40,$height,formatNum($data['valor'], 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = !$fill;
                if($pdf->GetY()>230){
                    $pdf->AddPage();
                }
            }

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
            $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
            $pdf->SetFont('helvetica','B',9);
            $pdf->MultiCell(150,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
            $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
            $pdf->MultiCell(40,4,$total,"",'R',0,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();
            $pdf->ln();
            if (!empty($arrPres)) {
                $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
                $pdf->SetFont('Helvetica','b',11);
                $pdf->MultiCell(190,4,"DISCRIMINACIÒN PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
                $pdf->SetFont('helvetica','B',10);
                $pdf->SetTextColor(0,0,0);
                $pdf->MultiCell(150,4,"Descripcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(40,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = true;

                foreach ($arrPres as $data) {
                    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
                    $pdf->SetFont('helvetica','',9);
                    $height = 5;
                    $pdf->MultiCell(150,$height,$data['cuenta']." ".$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(40,$height,formatNum($data['valor'], 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $fill = !$fill;
                    if($pdf->GetY()>230){
                        $pdf->AddPage();
                    }
                }

                $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(150,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

                $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
                $pdf->MultiCell(40,4,$total,"",'R',0,0,'','',true,0,false,true,0,'M',true);
            }

            $pdf->ln();
            $pdf->ln();
            if (!empty($arrCont)) {
                $pdf->SetFont('helvetica','B',8);
                $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
                $pdf->SetTextColor(0,0,0);
                $pdf->MultiCell(190,5,"DISCRIMINACIÓN CONTABLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->MultiCell(30,10,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(40,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(60,10,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,10,"Debito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,10,"Credito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFont('helvetica','',8);
                $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
                $totalDebito = $totalCredito = 0;
                foreach ($arrCont as $comprobante) {
                    $saldoCuenta = round($comprobante["valdebito"],2) - round($comprobante["valcredito"], 2);
                    if($saldoCuenta < 0){
                        $ValDebito = 0;
                        $ValCredito = $saldoCuenta*(-1);
                    }else{
                        $ValDebito = $saldoCuenta;
                        $ValCredito = 0;
                    }

                    $cuentaLines = $pdf->getNumLines($comprobante['nombre_cuenta'],40);
                    $detalleLines = $pdf->getNumLines($comprobante['detalle'],60);

                    $height = max($cuentaLines,$detalleLines)*7;
                    $pdf->MultiCell(30,$height,"$comprobante[cuenta]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(40,$height,"$comprobante[nombre]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(60,$height,"$comprobante[detalle]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(30,$height,"$".number_format((float) ($ValDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(30,$height,"$".number_format((float) ($ValCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

                    $totalDebito += $ValDebito;
                    $totalCredito += $ValCredito;
                    $pdf->ln();
                    $getY = $pdf->getY();
                    if ($getY > 220) {
                        $pdf->AddPage();
                    }
                }

                $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
                $pdf->SetFont('helvetica','B',8);
                $pdf->MultiCell(130,5,"TOTALES:","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,"$".number_format((float) ($totalDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,"$".number_format((float) ($totalCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            }
        }

        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        //Campo para recibido y sello
        $getY = $pdf->getY();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->cell(95,4,'Recibido y sello','LRTB',0,'C',1);
        $pdf->ln();

        $pdf->setX(60);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
        $pdf->cell(95,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->Output("$strFileName.pdf", 'I');
    }
?>
