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
            $strFechactual= date('d/m/Y');

            $this->Image(URL.'/imagenes/escudo.jpg',  20, 12, 22, 22, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
            $this->SetFont('helvetica','B',8);
            $this->SetY(10);
            $this->RoundedRect(10, 10, 275, 25, 1,'');
            $this->Cell(0.1);
            $this->Cell(40,25,'','R',0,'L');

            $this->SetY(8);
            $this->SetX(72);
            $this->SetFont('helvetica','B',9);
            $this->Cell(140,15,strtoupper("$strRazon"),0,0,'C');

            $this->SetFont('helvetica','B',7);
            $this->SetY(12);
            $this->SetX(72);
            $this->Cell(140,15,'NIT: '.$strNit,0,0,'C');
            
            $this->SetFont('helvetica','B',9);
            $this->SetY(23);
            $this->SetX(50);
            $this->Cell(185,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


            $this->SetFont('helvetica','B',9);
            $this->SetY(10);
            $this->SetX(235);
            $this->Cell(40,25," FECHA: ".$strFechactual,"L",0,'C');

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
            $this->Cell(275,10,'','T',0,'T');
            $this->ln(2);
            $this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

            $this->Cell(60, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(40, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(40, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
            $this->Cell(60, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(40, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(35, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}


        
    }
    $pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);
    $pdf->setHeaderData("",0,"","$strFecha,$strTitulo,$strModulo");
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
    $pdf->MultiCell(40,4,"Funcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,4,"Usuario","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,4,"Rol","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,4,"Accion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,4,"Consecutivo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(50,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,4,"Ip","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $fill = true;
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $intLinesIp = $pdf->getNumLines($data['ip'],25);
        $intLinesFuncion = $pdf->getNumLines($data['nombre_funcion'],40);
        $intLinesUsuario = $pdf->getNumLines($data['nom_usu'],40);
        $intLinesRol= $pdf->getNumLines($data['nom_rol'],35);
        $height = 6 * max($intLinesIp,$intLinesFuncion,$intLinesUsuario,$intLinesRol);
        $pdf->MultiCell(30,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nombre_funcion'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nom_usu'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['nom_rol'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['accion'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$height,$data['consecutivo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['ip'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>180){
            $pdf->AddPage();
        }
    }
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $intLinesIp = $pdf->getNumLines($data['ip'],25);
        $intLinesFuncion = $pdf->getNumLines($data['nombre_funcion'],40);
        $intLinesUsuario = $pdf->getNumLines($data['nom_usu'],40);
        $intLinesRol= $pdf->getNumLines($data['nom_rol'],35);
        $height = 6 * max($intLinesIp,$intLinesFuncion,$intLinesUsuario,$intLinesRol);
        $pdf->MultiCell(30,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nombre_funcion'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nom_usu'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['nom_rol'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['accion'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$height,$data['consecutivo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['ip'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>180){
            $pdf->AddPage();
        }
    }
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $intLinesIp = $pdf->getNumLines($data['ip'],25);
        $intLinesFuncion = $pdf->getNumLines($data['nombre_funcion'],40);
        $intLinesUsuario = $pdf->getNumLines($data['nom_usu'],40);
        $intLinesRol= $pdf->getNumLines($data['nom_rol'],35);
        $height = 6 * max($intLinesIp,$intLinesFuncion,$intLinesUsuario,$intLinesRol);
        $pdf->MultiCell(30,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nombre_funcion'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nom_usu'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['nom_rol'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['accion'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$height,$data['consecutivo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['ip'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>180){
            $pdf->AddPage();
        }
    }
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $intLinesIp = $pdf->getNumLines($data['ip'],25);
        $intLinesFuncion = $pdf->getNumLines($data['nombre_funcion'],40);
        $intLinesUsuario = $pdf->getNumLines($data['nom_usu'],40);
        $intLinesRol= $pdf->getNumLines($data['nom_rol'],35);
        $height = 6 * max($intLinesIp,$intLinesFuncion,$intLinesUsuario,$intLinesRol);
        $pdf->MultiCell(30,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nombre_funcion'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nom_usu'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['nom_rol'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['accion'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$height,$data['consecutivo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['ip'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>180){
            $pdf->AddPage();
        }
    }
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $intLinesIp = $pdf->getNumLines($data['ip'],25);
        $intLinesFuncion = $pdf->getNumLines($data['nombre_funcion'],40);
        $intLinesUsuario = $pdf->getNumLines($data['nom_usu'],40);
        $intLinesRol= $pdf->getNumLines($data['nom_rol'],35);
        $height = 6 * max($intLinesIp,$intLinesFuncion,$intLinesUsuario,$intLinesRol);
        $pdf->MultiCell(30,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nombre_funcion'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nom_usu'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['nom_rol'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,$height,$data['accion'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$height,$data['consecutivo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['ip'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>180){
            $pdf->AddPage();
        }
    }
    
    
    $pdf->Output($strFileName.'.pdf', 'I');
}    

?>
