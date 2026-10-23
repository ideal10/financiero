<?php
    require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	class MYPDF extends TCPDF
	{
		public function Header()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S' ";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=($res ? mysqli_fetch_row($res) : null))
			{
				$nit=$row[0];
				$rs=$row[1];

			}
			//Parte Izquierda
			$this->Image('imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L');
			$this->SetY(8);
			$this->SetX(40);
			$this->SetFont('helvetica','B',9);
			$this->Cell(140,15,strtoupper("$rs"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"ACUERDO DE PAGO PREDIAL",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
			$this->Cell(35,6," NO. ACUERDO: ".CONSECUTIVO,"L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
		}
		public function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];
            $cedula = $_SESSION['cedulausu'];
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
			while($row=($resp ? mysqli_fetch_row($resp) : null))
			{
				$direcc=strtoupper($row[0]);
				$telefonos=$row[1];
				$dirweb=strtoupper($row[3]);
				$coemail=strtoupper($row[2]);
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
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);


            $sqlrcc="SELECT * FROM `usuarios` WHERE `cc_usu` = '$cedula'";
            $respcc=mysqli_query($linkbd, $sqlrcc);
            $rowcc=($respcc ? mysqli_fetch_row($respcc) : null);
            //echo $rowcc[1];

			$this->Cell(50, 10, 'Hecho por: '.$rowcc[1], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	if($_POST['data']){
        $arrData = json_decode($_POST['data'],true);
        $arrCabecera = $arrData['cabecera'];
        $arrDetalle = $arrData['detalle'];
        $arrPredio = $arrData['predio'];
        $arrCuotas = $arrData['cuotas'];
        define("CONSECUTIVO",$arrCabecera['idacuerdo']);
        define("FECHA",$arrCabecera['fecha']);

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('ACUERDO DE PAGO PREDIAL');
        $pdf->SetSubject('ACUERDO DE PAGO PREDIAL');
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
        $pdf->SetFont('Helvetica','B',9);
        $pdf->MultiCell(190,4,'EL SUSCRITO SECRETARIO DE HACIENDA','','C');
        $pdf->Cell(190,4,'ACUERDA:',0,1,'C');
        $pdf->SetFont('Helvetica','',9);
        $pdf ->ln();

        $descripcion = "Realizar el pago del predio con código catastral No. ".$arrCabecera['codcatastral']." de las vigencias desde ";
        $descripcion.=$arrDetalle[count(is_array($arrDetalle ?? null) ? $arrDetalle : [])-1]['vigencia']." hasta ".$arrDetalle[0]['vigencia']." por la suma total de $".number_format((float)($arrCabecera['valor_pago'] ?? 0));
        $descripcion.=" dividido de la siguiente manera:";
        $pdf->MultiCell(190,8,$descripcion,0,'L');
        $pdf ->ln();
        $pdf->SetFillColor(153,221,255);
        $pdf->SetFont('helvetica','B',8);
        $pdf->cell(20,4,"Cuota",'LTRB',0,'C',1);
        $pdf->cell(85,4,"Fecha",'LTRB',0,'C',1);
        $pdf->cell(85,4,"Valor",'LTRB',0,'R',1);
        $pdf->ln();
        $pdf->SetFillColor(245,245,245);
        $fill = true;
        $pdf->SetFont('Helvetica','',7);
        foreach ($arrCuotas as $data) {
            $pdf->cell(20,4,$data['cuota'],'',0,'C',$fill);
            $pdf->cell(85,4,$data['fecha'],'',0,'C',$fill);
            $pdf->cell(85,4,"$".number_format((float)($data['valor_pago'] ?? 0)),'',0,'R',$fill);
            $pdf->ln();
            $fill = !$fill;
        }
        $pdf->ln();
        $pdf->SetFont('helvetica','',8);
        $pdf->cell(190,4,"Si el contribuyente no paga en el tiempo estipulado perderá el beneficio y se iniciará el proceso coactivo.",'',0,'L',0);
        $pdf->ln();
        $pdf->ln();
        $pdf->SetFillColor(153,221,255);
        $pdf->SetFont('helvetica','B',6);
        $pdf->MultiCell(11,10,"Vigencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(13,10,"Avaluo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(8,10,"Tasa x mil","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(12,10,"Predial","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"Descuento incentivo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(13,10,"Recaudo predial","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(13,10,"Intereses predial","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"Descuento intereses predial","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(12,10,"Bomberil","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(13,10,"Intereses bomberil","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(13,10,"Ambiental","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(13,10,"Intereses ambiental","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(14,10,"Alumbrado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(14,10,"Liquidación","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(11,10,"Dias de mora","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',6);
        $fill = true;
        foreach ($arrDetalle as $data) {
            $pdf->cell(11,4,$data['vigencia'],'',0,'C',$fill);
            $pdf->cell(13,4,"$".number_format((float)($data['valor_avaluo'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(8,4,$data['tasa_por_mil'],'',0,'C',$fill);
            $pdf->cell(12,4,"$".number_format((float)($data['predial'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(15,4,"$".number_format((float)($data['predial_descuento'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(13,4,"$".number_format($data['predial']-$data['predial_descuento']),'',0,'R',$fill);
            $pdf->cell(13,4,"$".number_format((float)($data['predial_intereses'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(15,4,"$".number_format((float)($data['predial_descuento_intereses'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(12,4,"$".number_format((float)($data['bomberil'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(13,4,"$".number_format((float)($data['bomberil_intereses'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(13,4,"$".number_format((float)($data['ambiental'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(13,4,"$".number_format((float)($data['ambiental_intereses'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(14,4,"$".number_format((float)($data['alumbrado'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(14,4,"$".number_format((float)($data['total_liquidacion'] ?? 0)),'',0,'R',$fill);
            $pdf->cell(11,4,$data['dias_mora'],'',0,'R',$fill);
            $pdf->ln();
            $fill = !$fill;
        }
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sql="SELECT nombreteso FROM tesoparametros WHERE estado='S'";
        $tesorero = ((($__q = mysqli_query($linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['nombreteso'] ?? null) : null);
        //Firma funcionario
        $getY = $pdf->getY();
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->cell(95,4,'Firma del funcionario','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor(255,255,255);
        $pdf->cell(95,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->cell(95,4,'Nombre: '.$tesorero,'LRT',0,'L',1);
        $pdf->ln();
        $pdf->cell(95,4,'SECRETARIA DE HACIENDA','LRB',0,'L',1);

        //Firma contribuyente
        $pdf->setY($getY);
        $pdf->setX(105);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->cell(95,4,'Firma del propietario','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor(255,255,255);
        $pdf->setX(105);
        $pdf->cell(95,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(105);
        $pdf->cell(95,4,'Nombre: '.$arrPredio['nombre_propietario'],'LRT',0,'L',1);
        $pdf->ln();
        $pdf->setX(105);
        $pdf->cell(95,4,'No. Documento: '.$arrPredio['documento'],'LRB',0,'L',1);
        $pdf->ln();
        $pdf->Output('acuerdo_predial_'.CONSECUTIVO.'.pdf', 'I');
    }
?>
