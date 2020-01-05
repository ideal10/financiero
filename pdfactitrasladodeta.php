<?php
	/** IDEAL10 07/01/2020 DD
 	 * PDF - Soporte de traslado
	 */
	require_once 'tcpdf/tcpdf_include.php';
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	date_default_timezone_set("America/Bogota");

	class PDF extends TCPDF{
		/**
		 * Función para crear la cabecera del documento pdf con información del cliente
		 */
		public function Header(){
			$linkbd=conectar_v7();
			$sqlr="SELECT * FROM configbasica WHERE estado='S'";
			$row=mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			$nit=$row[0];$rs=$row[1];
			$this->Image('imagenes/escudo.jpg', 20, 12, 25, 25, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
			$this->SetFont('helvetica','B',10);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 31, 1,'' );
			$this->Cell(0.1);
			$this->Cell(45,31,'','R',0,'L');
			$this->SetY(31);
			$this->SetFont('helvetica','B',8);
			$this->SetY(35);
			$this->Cell(0.1);
			$this->SetFont('helvetica','B',14);
			$this->SetY(14);
			$this->Cell(65.1);
			$this->cell(85,6,$rs,0,1,'C',0);
			$this->Cell(65.1);
			$this->SetFont('helvetica','B',10);
			$this->Cell(85,5,$nit,0,1,'C',0);
			$this->SetFont('helvetica','B',12);
			$this->Cell(65.1);
			$this->cell(85,10,'TRASLADO DE ACTIVO','T',1,'C',0);
		}

		/**
		 * Función para crear el pie de pagina del documento pdf con información del cliente
		 */
		public function Footer(){
			$linkbd=conectar_v7();
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=mysqli_fetch_row($resp)){
				$direcc=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[0]));
				$telefonos=$row[1];
				$dirweb=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[3]));
				$coemail=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[2]));
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
$vardirec $vartelef
$varemail $varpagiw
EOD;
			$this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
			$this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	// Información de metadatos del archivo y parametros estandares
	$linkbd=conectar_v7();
	$pdf = new PDF('P','mm','Letter', true, 'iso-8859-1', false);
	$pdf->SetMargins(10, 45, 10, true);
	$pdf->SetHeaderMargin(45);
	$pdf->SetFooterMargin(20);
	$pdf->SetAutoPageBreak(TRUE, 20);
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')){
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	$pdf->AddPage();
	$pdf->SetFont('Times','',14);

	//Cuerpo del documento
	$txt = "Fecha, ";
	$txt1 = "ACTA DE SOPORTE DE MODIFICACIÓN DE ACTIVO N° ".$_POST['idtras'];
	$txt2 = "Se realiza entre con constancia fisica, lo cual hace responsable del a quien recibe el activo de su estado, cuidado y entrega, en constancia firman.";
	$headerSizes = array(20,100,25,20,25);
	$headerNames = array('Placa', 'Nombre', 'Referencia', 'Modelo', 'Serial');
	$pdf->Output();
?>
