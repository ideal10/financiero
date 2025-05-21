<?php
    $arrData = $data['data'];
    if(!empty($arrData)){
        class MYPDF extends TCPDF {
            private $intConsecutivo;
            private $strFecha;
            private $strTitulo;
            private $strModulo;
            private $strEstado;
            public function Header(){
                $arrData = explode(",",$this->getHeaderData()['string']);
                $this->intConsecutivo = $arrData[0];
                $this->strFecha = $arrData[1];
                $this->strEstado = $arrData[2];
                $this->strTitulo = $arrData[3];
                $this->strModulo = $arrData[4];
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
                $arrFirmas = firmasPdf(8,FECHA);
                $arrAlcalde = $arrFirmas[0];
                $arrSecretaria = $arrFirmas[1];

                $this->setY(190);
                $this->setX(60);
                $this->SetFont('helvetica','B',9);
                $this->SetFillColor(51, 153, 204);
                $this->SetTextColor(255,255,255);
                $this->cell(85,4,'Firma','LRTB',0,'C',1);
                $this->ln();
                $this->setX(60);
                $this->SetFont('helvetica','',7);
                $this->SetTextColor(0,0,0);
                $this->SetFillColor(255,255,255);
                $this->cell(85,20,'','LRTB',0,'L',1);
                $this->ln();
                $this->setX(60);
                $this->cell(85,4," Nombre: ".NOMBRE_TERCERO,'LRTB',0,'L',1);
                $this->ln();
                $this->setX(60);
                $this->cell(85,4," CC/NIT: ".TERCERO,'LRTB',0,'L',1);
                $this->ln();
                $this->setX(60);
                $this->cell(85,4," Cargo: BENEFICIARIO",'LRTB',0,'L',1);

                $this->setY(240);
                $this->setX(10);
                $this->SetFont('helvetica','B',9);
                $this->SetFillColor(51, 153, 204);
                $this->SetTextColor(255,255,255);
                $this->cell(85,4,'Firma','LRTB',0,'C',1);
                $this->ln();
                $this->setX(10);
                $this->SetFont('helvetica','',7);
                $this->SetTextColor(0,0,0);
                $this->SetFillColor(255,255,255);
                $this->cell(85,20,'','LRTB',0,'L',1);
                $this->ln();
                $this->setX(10);
                $this->cell(85,4," Nombre: ".strtoupper( $arrSecretaria['nombre']),'LRTB',0,'L',1);
                $this->ln();
                $this->setX(10);
                $this->cell(85,4," Cargo: ".strtoupper( $arrSecretaria['cargo']),'LRTB',0,'L',1);

                $this->setY(240);
                $this->setX(115);
                $this->SetFont('helvetica','B',9);
                $this->SetFillColor(51, 153, 204);
                $this->SetTextColor(255,255,255);
                $this->cell(85,4,'Firma','LRTB',0,'C',1);
                $this->ln();
                $this->setX(115);
                $this->SetFont('helvetica','',7);
                $this->SetTextColor(0,0,0);
                $this->SetFillColor(255,255,255);
                $this->cell(85,20,'','LRTB',0,'L',1);
                $this->ln();
                $this->setX(115);
                $this->cell(85,4," Nombre: ".strtoupper( $arrAlcalde['nombre']),'LRTB',0,'L',1);
                $this->ln();
                $this->setX(115);
                $this->cell(85,4," Cargo: ".strtoupper( $arrAlcalde['cargo']),'LRTB',0,'L',1);

                $this->ln();
                $this->ln();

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
                $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }
        define("FECHA",$arrData['fecha']);
        define("TERCERO",$arrData['tercero']);
        define("NOMBRE_TERCERO",$arrData['nombre_tercero']);
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $arrFecha = explode("-",$arrData['fecha']);
        $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
        $arrDet = $arrData['detalle'];
        $strConcepto = $arrData['concepto'];

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","$arrData[id_egreso],$strFecha,$arrData[estado],$strTitulo,$strModulo");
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
        $pdf->MultiCell(40,4,"Beneficiario","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(70,4,$arrData['nombre_tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(30,4,"CC o NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(50,4,$arrData['tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,6,"Detalle","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,6,$strConcepto,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"No. CxP","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(40,4,$arrData['id_orden'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(30,4,"Medio de pago","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,4,$arrData['medio_pago'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(30,4,"Forma de pago","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(20,4,$arrData['pago'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Banco","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(40,4,$arrData['nombre_banco'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(30,4,"No. cuenta","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,4,$arrData['cuentabanco'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(30,4,"Cheque/transferencia","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(20,4,$arrData['cheque'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,formatNum($arrData['valortotal']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(40,4,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(150,4,getValorLetras($arrData['valortotal']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        if(!empty($arrDet)){
            $pdf->SetFillColor(153,221,255);
            $pdf->SetFont('helvetica','B',9);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(30,4,"Tipo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,4,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,4,"Centro costo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,4,"Cuenta presupuestal","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,4,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $fill = true;
            foreach ($arrDet as $data) {
                $pdf->SetFillColor(245,245,245);
                $pdf->SetFont('helvetica','',8);
                $intLinesTipo = $pdf->getNumLines($data['nombre_tipo'],30);
                $intLinesTercero = $pdf->getNumLines($data['nombre_tercero'],30);
                $height = 5 * max($intLinesTercero,$intLinesTipo);
                $pdf->MultiCell(30,$height,$data['nombre_tipo'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,$height,$data['tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,$height,$data['nombre_tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,$height,$data['cc'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,$height,$data['cuentap'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,$height,$data['fuente'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,$height,formatNum($data['valor']),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = !$fill;
                if($pdf->GetY()>190){
                    $pdf->AddPage();
                }
            }
            $pdf->SetFillColor(153,221,255);
            $pdf->SetFont('helvetica','B',9);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(150,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->SetFillColor(255,255,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(40,4,formatNum($arrData['valortotal']),"",'R',0,0,'','',true,0,false,true,0,'M',true);

            if($pdf->GetY()>190){
                $pdf->AddPage();
            }
        }
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFont('helvetica', 'B', 10);

        $pdf->ln();
        $pdf->ln();
        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


