<?php

use PhpOffice\PhpSpreadsheet\Writer\Pdf;

    require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	class MYPDF extends TCPDF {
        protected $last_page_flag = false;

        public function Close() {
            $this->last_page_flag = true;
            parent::Close();
        }
        
		public function Header() {
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT * FROM configbasica WHERE estado='S'";
			$res=mysqli_query($linkbd, $sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$nit = $row[0];
				$rs  = $row[1];
			}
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
			$this->Cell(140,15,strtoupper("$rs"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"ACTA DE RETIRO DE ACTIVOS",'T',0,'C');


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
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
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


            if ($this->last_page_flag) {
                $sql_firma = "SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas = 6 AND estado = 'S' ORDER BY fecha DESC";
                $row_firma = ($legacyQueryResult = mysqli_query($linkbd, $sql_firma)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                $nombre = strtoupper($row_firma["funcionario"]);
                $cargo = strtoupper($row_firma["nomcargo"]);

                $this->setY(240);
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(208,250,229);
                $this->cell(70,4,'DATOS DE AUTORIZANTE','LRTB',0,'C',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4,"NOMBRE: $nombre","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,5,"CARGO: $cargo","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','',6);
                $this->SetFillColor(255,255,255);
                $this->cell(70,20,'','LRTB',0,'C',1);
            } else {
                
            }


			$this->setY(280);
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
            $rowcc=$respcc instanceof \mysqli_result ? mysqli_fetch_row($respcc) : null;
            //echo $rowcc[1];

			$this->Cell(50, 10, 'Hecho por: '.$rowcc[1], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	if($_POST['dataCab']){
        $dataCab = json_decode($_POST['dataCab'],true);
        $dataDet = json_decode($_POST['dataDet'],true);
        define("CONSECUTIVO", $dataCab["consecutivo"]);
        define("FECHA", date("d-m-Y", strtotime($dataCab["fecha"])));
        define("MOV","101");
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('Activos Fijos');
        $pdf->SetSubject('Activs Fijos');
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
        $pdf->SetFillColor(255,255,255);
        $pdf->AddPage();
        /*if($arrCabecera['tipomovimiento']=="401"){
            $pdf->SetTextColor(255,0,0);
            $pdf->SetFont('Helvetica','B',30);
            $pdf->Cell(190, 10, 'REVERSADO', 00, false, 'C', 0, '', 0, false, 'T', 'M');
            $pdf->ln();
        }*/
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFont('Helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,4,"Descripción","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(190,4,$dataCab["descripcion"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        
        $pdf->MultiCell(190,4,"Activos retirados","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(208,250,229);
        $pdf->SetFont('helvetica','B',6);
        $pdf->MultiCell(20,10,"Placa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"Fecha compra","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,10,"Responsable","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"Motivo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"Destino","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"Valor activo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',6);
        $fill = true;

        foreach ($dataDet as $activo) {
            $height = $pdf->getNumLines($activo['nombre'])*8;

            $fecha_compra = date("d-m-Y", strtotime($activo["fecha_compra"]));
            $fecha_ingreso = date("d-m-Y", strtotime($activo["fecha_ingreso"]));

            $getY = $pdf->getY();
            if ($getY > 240) {
                $pdf->AddPage();
            }

            $pdf->MultiCell(20,$height,$activo["placa"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(50,$height,$activo["nombre"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,$height,$fecha_compra,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(35,$height,$activo["name"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,$height,$activo["estado_activo"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,$height,$activo["motivo"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,$height,$activo["destino"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,$height,"$".number_format((float) ($activo["valor_activo"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $fill = !$fill;
        }

        $pdf->Output('acta_de_retiro_activos_'.CONSECUTIVO.'.pdf', 'I');
    }
?>
