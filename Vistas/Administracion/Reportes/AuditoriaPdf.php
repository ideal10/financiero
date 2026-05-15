<?php
$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
$arrData = json_decode($_POST['data'],true);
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

            $this->Image(URL.'/imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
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
            $this->Cell(164,12,$this->strTitulo." - " .$this->strModulo,'T',0,'C');

            $this->SetFont('helvetica','B',7);
            $this->SetY(10);
            $this->SetX(167);
            $this->Cell(40,7," FECHA: ".$this->strFecha,"L",0,'L');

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


        
    }
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->setHeaderData("",0,"","$strTitulo,$strModulo,$strFecha");
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle($strTitulo);
    $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
    $pdf->SetMargins(10, 38, 10);
    $pdf->SetHeaderMargin(38);
    $pdf->SetFooterMargin(17);
    $pdf->SetAutoPageBreak(TRUE, 20);
    $pdf->AddPage();

    
    $pdf->SetFillColor(51, 153, 204);
    $pdf->SetTextColor(255,255,255);
    $pdf->SetFont('helvetica','B',8);

   
    $pdf->SetFillColor(153,221,255);
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetTextColor(0,0,0);
    $pdf->MultiCell(30,4,"Modulo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,4,"Funcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,4,"Usuario","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,4,"Rol","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,4,"Accion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,4,"Consecutivo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(10,4,"Ip","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $fill = true;
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $pdf->MultiCell(30,6,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,6,$data['nombre_funcion'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,6,$data['nom_usu'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,6,$data['nom_rol'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,6,$data['accion'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,6,$data['consecutivo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,6,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(10,6,$data['ip'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>230){
            $pdf->AddPage();
        }
    }
    
    
    $pdf->Output($strFileName.'.pdf', 'I');
}    

?>
