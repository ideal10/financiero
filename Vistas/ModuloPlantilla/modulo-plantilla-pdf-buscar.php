<?php

use App\Identity\Identity;

$arrData = json_decode($_POST['data'],true);
if(!empty($arrData)){
    class MYPDF extends TCPDF {
        private $intConsecutivo;
        private $strFecha;
        private $strTitulo;
        private $strModulo;
        private $strEstado;
		public function Header()
		{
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
            $strUsuario = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
			$strNick = $_SESSION['nickusu'];
			$strFecha = date("d/m/Y H:i:s");
			$strIp = $_SERVER['REMOTE_ADDR'];

            $this->setY(270);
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

    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $strFecha = date_format(date_create("now"),"d/m/Y");
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->setHeaderData("",0,"",",$strFecha,$arrData[estado],$strTitulo,$strModulo");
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
    $pdf->SetFillColor(208,250,229);
    $pdf->SetFont('helvetica','B',8);
    $pdf->SetTextColor(0,0,0);
    $pdf->MultiCell(15,4,"Código","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,4,"Placa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(18,4,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(50,4,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(17,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,4,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,4,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $fill = true;
    foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $data['nombre'] = getNombreTercero($data['tercero']);
        $nombre = $pdf->getNumLines($data['nombre'],40);
        $concepto = $pdf->getNumLines($data['concepto'],50);
        $max = max($nombre,$concepto);
        $height = 5*$max;
        $pdf->MultiCell(15,$height,$data['id_recaudo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$data['placa'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(18,$height,$data['tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,$height,$data['concepto'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$height,formatNum($data['valortotal']),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,getEstado($data['estado'])['nombre'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = !$fill;
        if($pdf->GetY()>260){
            $pdf->AddPage();
            $pdf->SetFillColor(208,250,229);
            $pdf->SetFont('helvetica','B',8);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(15,4,"Código","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,4,"Placa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,4,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(50,4,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,4,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,4,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
        }
    }
    $pdf->Output($strFileName.'.pdf', 'I');
}
?>
