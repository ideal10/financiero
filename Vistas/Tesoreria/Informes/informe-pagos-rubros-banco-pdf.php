<?php 

use App\Identity\Identity;


    class MYPDF extends TCPDF{
        public $strFecha;
        public $strTitulo;
        public $strModulo;

        public function Header(){
			$request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];
			//Parte Izquierda
			$this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
			$this->Cell(30,7," FECHA: ". date("d/m/Y"),"L",0,'L');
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
            $strUsuario = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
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

    $colores = getColores();
    $arrData = $data['data'];
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrFechaInicial = explode("-",$data['fecha_inicial']);
    $arrFechaFinal = explode("-",$data['fecha_final']);
    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];

    $pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);

    $pdf->strTitulo = $strTitulo;
    $pdf->strModulo = $strModulo;

    $pdf->SetDocInfoUnicode (true);
    $intAltoHead = 5;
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
    $pdf->AddPage();

    $fontSize = 8;

    $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',$fontSize);
    $pdf->MultiCell(30,4,"Fecha","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',$fontSize);
    $pdf->MultiCell(247,4,"Desde ".$strFechaInicial." Hasta ".$strFechaFinal,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->ln();

    foreach ($arrData as $cab) {
        if($pdf->GetY()>130){
            $pdf->AddPage();
        }

        $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
        $pdf->SetFont('helvetica','B',$fontSize);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);

        $pdf->MultiCell(30,$intAltoHead,"Rubro","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(247,$intAltoHead,$cab["codigo"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
        $pdf->SetFont('helvetica','B',$fontSize);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);

        $altoCabecera = $pdf->getNumLines($cab["nombre"],247)*$intAltoHead;
        $pdf->MultiCell(30,$altoCabecera,"Descripcion","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(247,$altoCabecera,$cab["nombre"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(30,$intAltoHead,"Tipo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(55,$intAltoHead,"Banco","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(42,$intAltoHead,"Cuenta contable","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,$intAltoHead,"Tercero","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$intAltoHead,"Orden","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$intAltoHead,"Fecha orden","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$intAltoHead,"Egreso","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,$intAltoHead,"Fecha egreso","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,$intAltoHead,"Valor","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
        $pdf->SetFont('helvetica','',$fontSize);

        $detalle = $cab['detalle'];
        foreach ($detalle as $det) {
            if($pdf->GetY()>170){
                $pdf->AddPage();
            }

            $banco = $pdf->getNumLines($det['banco_cuenta']."-".$det['banco_nombre'],55);
            $cuenta = $pdf->getNumLines($det['cuenta_contable']."-".$det['cuenta_contable_nombre'],52);
            $tercero = $pdf->getNumLines($det['tercero_documento']."-".$det['tercero_nombre'],50);

            $heightDet = max($banco,$cuenta,$tercero)*$intAltoHead;

            $pdf->MultiCell(30,$heightDet,$det['tipo'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(55,$heightDet,$det['banco_cuenta']."-".$det['banco_nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(42,$heightDet,$det['cuenta_contable']."-".$det['cuenta_contable_nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,$heightDet,$det['tercero_documento']."-".$det['tercero_nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$heightDet,$det['id_orden'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$heightDet,$det['fecha_orden'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$heightDet,$det['id_egreso'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$heightDet,$det['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$heightDet,formatNum($det['valor']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
        }

        $pdf->SetFont('helvetica','B',$fontSize);
        $pdf->MultiCell(247,$intAltoHead,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,$intAltoHead,formatNum($cab['total']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

    }

    $pdf->Output("$strNombreArchivo.pdf", 'I');
    
?>