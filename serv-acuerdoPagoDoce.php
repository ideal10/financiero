<?php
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
			$this->Image(App\Storage\Branding::path('imagenes/eng.jpg'),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
            $this->Cell(164,12,"ACUERDO DE PAGO DE SERVICIOS PÚBLICOS",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
			$this->Cell(35,6," N. ACUERDO: ".CONSECUTIVO,"L",0,'L');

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
    /* Conexión base de datos */
    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
    // dep($_POST);
    /* Recibir variables */
    $consecutivoRecaudo = $_POST['codban'];
    $arrFecha = explode("-",$_POST['fecha']);
    $fechaRecaudo = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
    $numeroFactura = $_POST['numeroFactura'];
    $numeroDocumento = $_POST['cedulanit'];
    $nombreTercero = $_POST['nCliente'];
    $valorFactura = $_POST['valor'];
    $valorPago = $_POST['abono'];
    $valorAcuerdo = $_POST['valorAcuerdo'];
    $cuotas = $_POST['cuotas'];
    $valorCuota = $_POST['valorCuota'];
    $clienteId = $_POST['cliente'];

    $sqlAcuerdo = "SELECT medio_pago FROM srvacuerdos_pago WHERE id = $consecutivoRecaudo";
    $rowAcuerdo = ($legacyQueryResult = mysqli_query($linkbd, $sqlAcuerdo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $medioPago = $rowAcuerdo['medio_pago'];

    $sqlCliente = "SELECT cod_usuario FROM srvclientes WHERE id = $clienteId";
    $rowCliente = ($legacyQueryResult = mysqli_query($linkbd, $sqlCliente)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $codigoUsuario = $rowCliente['cod_usuario'];

    $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = $clienteId";
    $rowDireccion = ($legacyQueryResult = mysqli_query($linkbd, $sqlDireccion)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $direccion = $rowDireccion['direccion'];
    
    define("CONSECUTIVO", $consecutivoRecaudo);
    define("FECHA", $fechaRecaudo);

    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('RECAUDO POR VENTANILLA SERVICIOS PUBLICOS');
    $pdf->SetSubject('RECAUDO POR VENTANILLA SERVICIOS PUBLICOS');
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
    
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Consecutivo Acuerdo","LRT",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$consecutivoRecaudo,"RT",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Fecha:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$fechaRecaudo,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Codigo Usuario:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$codigoUsuario,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Documento / Nit:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$numeroDocumento,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Nombre / Razón social:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$nombreTercero,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Dirección:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$direccion,"R",'L',true,0,'','',true,0,false,true,0,'M',true);
    
    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Número Factura","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$numeroFactura,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Valor Factura:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,"$ " . number_format((float) ($valorFactura ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Valor de Abono:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,"$ " . number_format((float) ($valorPago ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Valor Acuerdo:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,"$ " . number_format((float) ($valorAcuerdo ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Número de cuotas:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,$cuotas,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Valor Cuota:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,"$ " . number_format((float) ($valorCuota ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->SetFont('Helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(40,6,"Medio de Pago:","LRB",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFont('Helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(150,6,strtoupper($medioPago),"RB",'L',true,0,'','',true,0,false,true,0,'M',true);
    
    if ($medioPago == 'banco') {

        $sqlPago = "SELECT banco.ncuentaban, banco.tipo 
        FROM srvacuerdos_pago AS acuerdo
        JOIN tesobancosctas AS banco
        ON acuerdo.cuenta = banco.cuenta
        WHERE acuerdo.id = $consecutivoRecaudo";
        $rowPago = ($legacyQueryResult = mysqli_query($linkbd, $sqlPago)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $cuentaBanco = $rowPago['ncuentaban'] . " - " . $rowPago['tipo'];
        $pdf->ln();
        $pdf->SetFont('Helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(40,6,"Banco:","LRB",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(150,6,$cuentaBanco,"RB",'L',true,0,'','',true,0,false,true,0,'M',true);   
    }
    
    $pdf->ln(15);
    
    //Campo para recibido y sello
    $getY = $pdf->getY();
    $pdf->setX(60);
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->cell(95,6,'Recibido y sello','LRTB',0,'C',1);
    $pdf->ln();
    $pdf->setX(60);
    $pdf->SetFont('helvetica','',7);
    $pdf->SetFillColor(255,255,255);
    $pdf->cell(95,30,'','LRTB',0,'L',1);
    $pdf->ln();
    $pdf->Output('acuerdo_pago_'.CONSECUTIVO.'.pdf', 'I');
?>
