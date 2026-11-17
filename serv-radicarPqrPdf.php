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
            $this->Cell(164,12,"RADICADO DE PQR",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
			$this->Cell(35,6," CONSECUTIVO: ".CONSECUTIVO,"L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if((defined('ESTADO') ? constant('ESTADO') : '') == "N"){
                $img_file = "assets/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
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

	if($_POST['data']){
        $data = json_decode($_POST['data'],true);
        define("CONSECUTIVO", $data["consecutivo"]);
        define("FECHA", date("d-m-Y", strtotime($data["fecha"])));
        define("ESTADO",$data["estado"]);
        $ac = $data["acueducto"] == 1 ? "X" : "";
        $alc = $data["alcantarillado"] == 1 ? "X" : "";
        $aseo = $data["aseo"] == 1 ? "X" : "";
        
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('Servicios públicos');
        $pdf->SetSubject('Servicios públicos');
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
        // if($data['estado']=="N"){
        //     $pdf->SetTextColor(255,0,0);
        //     $pdf->SetFont('Helvetica','B',30);
        //     $pdf->Cell(190, 10, 'REVERSADO', 00, false, 'C', 0, '', 0, false, 'T', 'M');
        //     $pdf->ln();
        // }

        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',12);
        $pdf->SetFont('Helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"DATOS DEL CLIENTE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(24,8,"Documento:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,8,$data["documento"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,8,"Nombre:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(70,8,$data["nombre"],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(24,8,"Código usuario:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(32,8,$data["cod_usuario"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(24,8,"Celular:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,8,$data["celular"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,8,"Dirección:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(44,8,$data["direccion"],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(16,8,"Email:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(66,8,$data["email"],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',12);
        $pdf->SetFont('Helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"INFORMACIÓN PQR","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(25,8,"Tipo tramite:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,8,$data["tipoTramite"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,"Tipo causal:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,8,$data["grupo_causal"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,"Número factura:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,$data["numero_factura"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(25,8,"Código causal:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,$data["codigo_causal_det"],"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,"Detalle causal:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(115,8,$data["detalle"],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(25,8,"Acueducto:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(39,8,$ac,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,"Alcantarillado:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,8,$alc,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,8,"Aseo:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,8,$aseo,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',12);
        $pdf->SetFont('Helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"DESCRIPCIÓN","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(190,40,$data["descripcion"],"1",'L',true,0,'','',true,0,false,true,0,'M',false);
      
        $pdf->ln();
        $pdf->ln();
      
        $getY = $pdf->getY();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->cell(95,4,'Firma del cliente','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor(255,255,255);
        $pdf->cell(95,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(95,4,'Nombre: '  ,'LRT',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(95,4,'C.C.','LRB',0,'L',1);

        $pdf->Output('radicado_pqr_'.CONSECUTIVO.'.pdf', 'I');
    }
?>
