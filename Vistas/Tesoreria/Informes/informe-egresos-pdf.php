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
    $strTercero = strClean($data['tercero']);
    $strEgreso = strClean($data['egreso']);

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

    $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(53,4,"Fecha","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(224,4,"Desde ".$strFechaInicial." Hasta ".$strFechaFinal,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(53,4,"Nro Egreso","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(224,4,$strEgreso,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(53,4,"Tercero","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(224,4,$strTercero,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->ln();

    foreach ($arrData as $cab) {
        if($pdf->GetY()>130){
            $pdf->AddPage();
        }

        $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
        $pdf->SetFont('helvetica','B',6);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);

        $pdf->MultiCell(15,$intAltoHead,"Egreso","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$intAltoHead,"Fecha Egreso","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$intAltoHead,"Obligación","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$intAltoHead,"Fecha obligación","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,$intAltoHead,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,$intAltoHead,"Tercero","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(70,$intAltoHead,"Objeto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$intAltoHead,"Compromiso","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$intAltoHead,"Fecha del Rp","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$intAltoHead,"Contrato","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(42,$intAltoHead,"Valor del Rp","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $strTercero = $cab['tercero']."-".$cab['nombre_tercero'];
        $strCuenta = $cab['cuenta_contable']."-".$cab['nombre_cuenta_contable'];

        $cuentaContable = $pdf->getNumLines($strCuenta,25);
        $tercero = $pdf->getNumLines($strTercero,25);
        $concepto = $pdf->getNumLines($data['concepto'],33);

        $max = max($cuentaContable,$tercero,$concepto);
        $height = $intAltoHead*$max;

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
        $pdf->SetFont('helvetica','',6);

        $pdf->MultiCell(15,$height,$cab['id_egreso'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$cab['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$cab['id_orden'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$cab['fecha_obligacion'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,$height,$strCuenta,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,$height,$strTercero,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(70,$height,$cab['concepto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$cab['rp'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$cab['fecha_rp'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$cab['contrato_rp'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(42,$height,formatNum($cab['valor_rp']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['pastel']['rgb']['r'],$colores['pastel']['rgb']['g'],$colores['pastel']['rgb']['b']);
        $pdf->SetFont('helvetica','B',6);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);

        $pdf->MultiCell(277,$intAltoHead,"Detalle","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetTextColor($colores['black']['rgb']['r'],$colores['black']['rgb']['g'],$colores['black']['rgb']['b']);
        $pdf->SetFont('helvetica','',6);

        $detalle = $cab['detalle'];
        foreach ($detalle as $det) {
            $heightDet = $pdf->getNumLines($det['nombre'],145)*$intAltoHead;

            $pdf->MultiCell(90,$heightDet,$det['codigo'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(145,$heightDet,$det['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(42,$heightDet,formatNum($det['valor']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
        }

        $pdf->SetFont('helvetica','B',6);
        $pdf->MultiCell(235,$intAltoHead,"Total bruto","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(42,$intAltoHead,formatNum($cab['valor_bruto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(235,$intAltoHead,"Total retención","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(42,$intAltoHead,formatNum($cab['valor_retencion']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(235,$intAltoHead,"Total neto","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(42,$intAltoHead,formatNum($cab['valor_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

    }


    /* foreach ($arrData as $data) {
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',5.5);
        $pdf->SetTextColor(0,0,0);
        $vigencia = $pdf->getNumLines($data['vigencia'],16);
        $fuente = $pdf->getNumLines($data['nombre'],17.5);
        $tercero = $pdf->getNumLines($data['tercero'],25);
        $cuentaContable = $pdf->getNumLines($data['nombre_cuenta_contable'],25);
        $concepto = $pdf->getNumLines($data['concepto'],33);
        $rubro = $pdf->getNumLines($data['rubro'],25);
        $max = max($vigencia,$fuente,$tercero,$cuentaContable,$concepto,$rubro);
        $height = $intAltoHead*$max;
        $pdf->MultiCell(8,$height,$data['id_egreso'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$data['fecha'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(8,$height,$data['id_orden'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$data['fecha'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(12,$height,$data['cuenta_contable'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['nombre_cuenta_contable'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(33,$height,$data['concepto'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17.5,$height,formatNum($data['valor_bruto'],0,",",".",true),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17.5,$height,formatNum($data['valor_retencion'],0,",",".",true),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17.5,$height,formatNum($data['valor_neto'],0,",",".",true),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17.5,$height,$data['fuente'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,$height,$data['rubro'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(16,$height,$data['vigencia'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(8,$height,$data['medio_pago'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17,$height,formatNum($data['valor'],0,",",".",true),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        $fill = !$fill;
        $pdf->ln();
        if($pdf->GetY()>130){
            $pdf->AddPage();
        }
    } */
    $pdf->Output("$strNombreArchivo.pdf", 'I');
    
?>