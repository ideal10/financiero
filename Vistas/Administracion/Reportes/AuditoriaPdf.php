<?php
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
$arrData = $data['data'];

if(!empty($arrData)){
    class MYPDF extends TCPDF {

        public function Header(){
                $arrData = explode(",",$this->getHeaderData()['string']);
				$this->strFecha = $arrData[0];
				$this->strTitulo = $arrData[1];
				$this->strModulo = $arrData[2];
                $request = configBasica();
				$strNit = $request['nit'];
				$strRazon = $request['razonsocial'];

                $this->Image(URL.'/imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
                
				$this->SetFont('helvetica','B',9);
				$this->SetY(23);
				$this->SetX(36);
				$this->Cell(164,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


				$this->SetFont('helvetica','B',7);
				$this->SetY(10);
				$this->SetX(167);
				$this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');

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
				$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
				$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
				$this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}


        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","$strTitulo,$strModulo,$strFecha");
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle($strTitulo);
        $pdf->SetMargins(10, 38, 10);// set margins
        $pdf->SetHeaderMargin(38);// set margins
        $pdf->SetFooterMargin(17);// set margins
        $pdf->SetAutoPageBreak(TRUE, 20);// set auto page break
        $pdf->AddPage();

        // TITULOS
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('helvetica','B',8);

        $pdf->Cell(30,7,'Modulo',1,0,'C');
        $pdf->Cell(35,7,'Opcion',1,0,'C');
        $pdf->Cell(35,7,'Funcion',1,0,'C');
        $pdf->Cell(35,7,'Usuario',1,0,'C');
        $pdf->Cell(30,7,'Rol',1,0,'C');
        $pdf->Cell(20,7,'Accion',1,0,'C');
        $pdf->Cell(20,7, 'Consecutivo', 1,0,C);
        $pdf->Cell(30,7,'Fecha',1,1,'C');
        $pdf->Cell(35,7,'Ip',1,1,'C');

        // DETALLE
        $pdf->SetFont('helvetica','',7);
        foreach($arrData as $row){
            $pdf->Cell(30,6,$row['modulo'],1,0);
            $pdf->Cell(35,6,$row['nom_opcion'],1,0);
            $pdf->Cell(35,6,$row['nombre_funcion'],1,0);
            $pdf->Cell(35,6,$row['nom_usu'],1,0);
            $pdf->Cell(30,6,$row['nom_rol'],1,0);
            $pdf->Cell(20,6,$row['accion'],1,0);
            $pdf->Cell(20,6,$row['consecutivo'],1,0);
            $pdf->Cell(30,6,$row['fecha'],1,1);
            $pdf->Cell(35,6,$row['ip'],1,1);
            $fill = !$fill;

        if($pdf->GetY()>230){
                $pdf->AddPage();
            }

        }
        $pdf->Output($strFileName.'.pdf', 'I');
    }
}    

?>
