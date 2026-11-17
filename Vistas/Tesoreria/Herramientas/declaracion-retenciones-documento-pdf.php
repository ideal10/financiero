<?php
	$arrData = $data["data"];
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
			$this->Cell(30,7," FECHA: ".date("d/m/Y"),"L",0,'L');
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
			$modulo = getEntidadModulo(9);
			$strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
			$strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
			$strEmail = $modulo['correo'] !="" ? $modulo['correo'] :  "Email: ".strtoupper($request['email']);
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

			$this->Cell(50, 10, 'Hecho por: '.$this->strFirma, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
			//$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');//quitar
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	$colores = getColores();

	$arrFechaInicial = explode("-",$_POST['fecha_inicial']);
	$arrFechaFinal = explode("-",$_POST['fecha_final']);
	$strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
	$strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
	$strDestino = $_POST["nombre_destino"];
	$strModulo = $data['modulo'];
	$strTitulo = $data['titulo_pagina'];
	$arrDet = $arrData['data'];
	$strFileName = $data['nombre_archivo'];

	$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
	$pdf->strTitulo = $strTitulo;
	$pdf->strModulo = $strModulo;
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
	$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
	$pdf->SetFont('Helvetica','b',9);
	$pdf->MultiCell(40,4,"Fecha","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
	$pdf->SetFont('Helvetica','',9);
	$pdf->MultiCell(150,4,"Desde ".$strFechaInicial." Hasta ".$strFechaFinal,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();

	$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
	$pdf->SetFont('Helvetica','b',9);
	$pdf->MultiCell(40,4,"Destino economico","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
	$pdf->SetFont('Helvetica','',9);
	$pdf->MultiCell(150,4,$strDestino,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();

	$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
	$pdf->SetFont('Helvetica','b',9);
	$pdf->MultiCell(40,4,"Neto a pagar","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
	$pdf->SetFont('Helvetica','',9);
	$pdf->MultiCell(150,4,"$".number_format((float) ($arrData['total_valor'] ?? 0),0),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();

	$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
	$pdf->SetFont('Helvetica','b',9);
	$pdf->MultiCell(40,4,"Valor en letras","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
	$pdf->SetFont('Helvetica','',9);
	$pdf->MultiCell(150,4,$arrData['total_valor_letras'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();

	$pdf->ln();
	$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
	$pdf->SetFont('Helvetica','b',9);
	$pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();

	if(!empty($arrDet)){
		$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
		$pdf->SetFont('helvetica','B',6);
		$pdf->MultiCell(40,4,"Retenciones/Ingresos","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(15,4,"Tercero","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(40,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(15,4,"No. documento","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(15,4,"Tipo documento","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(25,4,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(20,4,"Base","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(20,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->ln();

		$fill = true;
		$retencion = !empty($arrDet) ? $arrDet[0]['nombre_descuentos'] : "";
		$acumulador = 0;
		$baseTotalRete = 0;
		$cont = 0;
		$totalData = count(is_countable($arrDet) ? $arrDet : (array) $arrDet);
		foreach ($arrDet as $data) {
			if($retencion != $data['nombre_descuentos']){
				$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
				$pdf->SetFont('helvetica','B',6);
				$pdf->MultiCell(150,4,"Total de retencion/ingreso ".$retencion,"",'L',true,0,'','',true,0,false,true,0,'M',true);

				$pdf->MultiCell(20,4,"$".number_format(round($baseTotalRete,0)),"",'R',true,0,'','',true,0,false,true,0,'M',true);
				$pdf->MultiCell(20,4,"$".number_format(round($acumulador,0),0),"",'R',true,0,'','',true,0,false,true,0,'M',true);
				$acumulador = 0;
				$baseTotalRete = 0;
				$pdf->ln();
			}

			$pdf->SetFillColor(245,245,245);
			$pdf->SetFont('helvetica','',6);
			$nombre = $pdf->getNumLines($data['nombre'],40);
			$concepto = $pdf->getNumLines($data['concepto'],25);
			$nombreTercero = $pdf->getNumLines($data['nombre_tercero'],40);
			$max = max($nombre,$nombreTercero,$concepto);
			$height = 3*$max;
			$pdf->MultiCell(40,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(15,$height,$data['tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(40,$height,$data['nombre_tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(15,$height,$data['bancos'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(15,$height,$data['cuenta_bancos'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(25,$height,$data['concepto'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(20,$height,"$".number_format((float) ($data['cuentas'] ?? 0)),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->MultiCell(20,$height,"$".number_format((float) ($data['valor'] ?? 0)),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
			$pdf->ln();

			$retencion = $data['nombre_descuentos'];
			$acumulador += round($data['valor'],0);
			$baseTotalRete += round($data['cuentas'],0);
			$cont++;
			if($cont == $totalData){
				$pdf->SetFont('helvetica','B',6);
				$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
				$pdf->MultiCell(150,4,"Total de retencion/ingreso ".$retencion,"",'L',true,0,'','',true,0,false,true,0,'M',true);

				$pdf->MultiCell(20,4,"$".number_format(round($baseTotalRete,0)),"",'R',true,0,'','',true,0,false,true,0,'M',true);
				$pdf->MultiCell(20,4,"$".number_format(round($acumulador,0),0),"",'R',true,0,'','',true,0,false,true,0,'M',true);
				$acumulador = 0;
				$baseTotalRete = 0;
				$pdf->ln();
			}
			$fill = !$fill;
			if($pdf->GetY()>230){
				$pdf->AddPage();
			}
		}

		$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
		$pdf->SetFont('helvetica','B',6);
		$pdf->MultiCell(150,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

		$pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
		$pdf->MultiCell(20,4,"$".number_format((float) ($arrData['total_cuentas'] ?? 0)),"",'R',0,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(20,4,"$".number_format((float) ($arrData['total_valor'] ?? 0)),"",'R',0,0,'','',true,0,false,true,0,'M',true);
	}

	$pdf->ln();
	$pdf->ln();
	//Campo para recibido y sello
	$getY = $pdf->getY();
	$pdf->setX(60);
	$pdf->SetFont('helvetica','B',9);
	$pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
	$pdf->cell(95,4,'Elaboró','LRTB',0,'C',1);
	$pdf->ln();
	$pdf->setX(60);
	$pdf->SetFont('helvetica','',7);
	$pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
	$pdf->cell(95,20,'','LRTB',0,'L',1);
	$pdf->ln();
	$pdf->setX(60);
	$pdf->cell(95,4,"Nombre: ".strtoupper( iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"],$_SESSION['usuario'])),'LRTB',0,'L',1);
	$pdf->ln();
	$pdf->Output("$strFileName.pdf", 'I');
?>