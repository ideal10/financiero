<?php
    require_once("tcpdf/tcpdf.php");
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
            $this->Cell(164,12,"EGRESO NO PRESUPUESTAL",'T',0,'C');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if($_POST["estadoC"]!="ACTIVO"){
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
			$sqlr="SELECT direccion,telefono,web,email,orden FROM configbasica WHERE estado='S'";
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
                $tipoEntidad = $row[4];
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}

			$sql_teso_funciones = "SELECT id FROM teso_funciones WHERE nombre = 'Otros Egresos'";
			$row_teso_funciones = ($legacyQueryResult = mysqli_query($linkbd, $sql_teso_funciones)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
			$idFunAuditoria = $row_teso_funciones["id"];
		
			$sql_auditoria = "SELECT cedula FROM teso_auditoria WHERE teso_funciones_id = $idFunAuditoria AND consecutivo = '$_POST[idcomp]'";
			$row_auditoria = ($legacyQueryResult = mysqli_query($linkbd, $sql_auditoria)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
		
			$documento = $row_auditoria["cedula"];
			$sql_nombre = "SELECT nom_usu FROM usuarios WHERE cc_usu = '$documento' LIMIT 1";
			$row_nombre = ($legacyQueryResult = mysqli_query($linkbd, $sql_nombre)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
			$nombre = strtoupper($row_nombre["nom_usu"]);

            if ($this->last_page_flag) {
                $firmas = [];
                $sql_firmas = "SELECT id_cargo, id_comprobante FROM pptofirmas WHERE id_comprobante = '24' AND vigencia = '$_POST[vigencia]'";
                $row_firmas = ($legacyQueryResult = mysqli_query($linkbd, $sql_firmas)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

                if($tipoEntidad == 'Mnpal'){
                    $data = [];
                }else{
                    $data = [
                            "nombre" => $nombre,
                            "cargo" => "Profesional"
                        ];
                }

                if($data["nombre"] != "" && $data["cargo"] != ""){
                    array_push($firmas, $data);
                }

                foreach ($row_firmas as $firma) {
                    if ($firma["id_cargo"] == 0) {
                        $data = [
                            "nombre" => buscatercero($_POST['tercero']),
                            "cargo" => "Beneficiario"
                        ];

                        array_push($firmas, $data);
                    } /* else if ($firma["id_cargo"] == 40) {
                        $sql_usuario = "SELECT nom_usu FROM usuarios WHERE usu_usu = '$_POST[user]'";
                        $row_usuario = mysqli_fetch_assoc(mysqli_query($linkbd, $sql_usuario));

                        $data = [
                            "nombre" => $row_usuario["nom_usu"],
                            "cargo" => "Profesional"
                        ];
                        array_push($firmas, $data);
                    } */ else {
                        $sql_funcionario ="SELECT cedulanit,(SELECT nombrecargo FROM planaccargos WHERE codcargo = '$firma[id_cargo]') AS cargo FROM planestructura_terceros where codcargo = '$firma[id_cargo]' AND estado = 'S'";
                        $row_funcionario = ($legacyQueryResult = mysqli_query($linkbd, $sql_funcionario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                        $data = [
                            "nombre" => buscar_empleado($row_funcionario["cedulanit"]),
                            "cargo" => $row_funcionario["cargo"]
                        ];
                        if($data["nombre"] != "" && $data["cargo"] != ""){
                            array_push($firmas, $data);
                        }
                        //array_push($firmas, $data);
                    }
                }

                $cantidadFirmas = count($firmas);
                $anchoMaximo = 190;

                $this->setY(240);

                if ($cantidadFirmas == 1) {
                    $anchoFirma = min($anchoMaximo, 80); // Ancho máximo de 95 si hay una firma
                } elseif ($cantidadFirmas == 2) {
                    $anchoFirma = min($anchoMaximo / 2, 80); // Ancho máximo de 95 para cada firma si hay dos firmas
                } else {
                    $anchoFirma = fdiv($anchoMaximo, $cantidadFirmas); // Distribuir el ancho equitativamente si hay más de dos firmas
                }

                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(208,250,229);

                if ($cantidadFirmas == 1) {
                    $this->setX(60);
                } else if ($cantidadFirmas == 2) {
                    $this->setX(20);
                }

                foreach ($firmas as $firma) {
                    $this->Cell($anchoFirma, 5, "Datos personales", 1, 0, 'C', true);
                }

                $this->Ln();
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);

                if ($cantidadFirmas == 1) {
                    $this->setX(60);
                } else if ($cantidadFirmas == 2) {
                    $this->setX(20);
                }

                foreach ($firmas as $firma) {
                    $this->Cell($anchoFirma, 5, " Nombre: $firma[nombre]", 1, 0, 'L', true);
                }

                $this->Ln();

                if ($cantidadFirmas == 1) {
                    $this->setX(60);
                } else if ($cantidadFirmas == 2) {
                    $this->setX(20);
                }

                foreach ($firmas as $firma) {
                    $this->Cell($anchoFirma, 5, " Cargo: $firma[cargo]", 1, 0, 'L', true);
                }

                $this->Ln();

                if ($cantidadFirmas == 1) {
                    $this->setX(60);
                } else if ($cantidadFirmas == 2) {
                    $this->setX(20);
                }

                foreach ($firmas as $firma) {
                    $this->cell($anchoFirma,15,'','LRTB',0,'C',1);
                }

                /* $this->setY(240);
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(208,250,229);
                $this->cell(70,4,'DATOS PERSONALES','LRTB',0,'C',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," NOMBRE: $nombre","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," DOCUMENTO: $documento","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','',6);
                $this->SetFillColor(255,255,255);
                $this->cell(70,15,'Firma','LRTB',0,'C',1); */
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

			$this->Cell(50, 10, 'Hecho por: '.$nombre, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('EGRESO NO PRESUPUESTAL');
    $pdf->SetSubject('EGRESO NO PRESUPUESTAL');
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

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");
    
	$consecutivo = $_POST["idcomp"];
	$fecha = $_POST["fecha"];
	$estado = $_POST["estadoC"];
	$numeroCuenta = $_POST["cb"];
	$nombreBanco = $_POST["nbanco"];
	$formaPago = strtoupper($_POST["tipop"]);
	$documentoBeneficiario = $_POST["tercero"];
	$nombreBeneficiario = $_POST["ntercero"];
	$detalle = $_POST["concepto"];
	$valorPago = $_POST["valorpagar"];
	$retenciones = (float) $_POST["retencion"];
	$valorAPagar = \App\LegacyNumber::of($valorPago) - $retenciones;
	$arrNombreDescuentos = $_POST["dndescuentos"];
	$arrValorDescuentos = $_POST["dfvalores"];

    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,10,"EGRESO NO PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(25,5,"CONSECUTIVO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$consecutivo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FECHA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,5,$fecha,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,5,"VALOR A PAGAR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(45,5,"$".number_format((float) ($valorAPagar ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,5,"INFORMACIÓN PAGO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
	$pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(40,5,"CUENTA BANCARIA ENTIDAD:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(80,5,"$nombreBanco - $numeroCuenta","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,5,"FORMA PAGO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,$formaPago,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,5,"INFORMACIÓN BENEFICIARIO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(30,5,"BENEFICIARIO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(90,5,$nombreBeneficiario,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,5,"DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,$documentoBeneficiario,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->MultiCell(30,16,"DETALLE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(160,16,$detalle,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->MultiCell(23,5,"VALOR PAGO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,"$".number_format((float) ($valorPago ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(24,5,"RETENCIONES:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,"$".number_format((float) ($retenciones ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(23,5,"VALOR A PAGAR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,"$".number_format(0, 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->ln();
    if (!empty($arrNombreDescuentos)) {
        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,5,"RETENCIONES E INGRESOS","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(130,10,"Nombre retención","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,10,"Valor retención","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
    
        for ($i=0; $i < count(is_countable($arrNombreDescuentos) ? $arrNombreDescuentos : (array) $arrNombreDescuentos); $i++) { 
            $height = $pdf->getNumLines($arrNombreDescuentos[$i])*5;
            $pdf->SetFont('helvetica','',8);
            $pdf->SetFillColor(255,255,255);
            $pdf->MultiCell(130,$height,"$arrNombreDescuentos[$i]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(60,$height,"$".$arrValorDescuentos[$i],"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);      
    
            $pdf->ln();
    
            $getY = $pdf->getY();
            if ($getY > 220) {
                $pdf->AddPage();
            }
        }
    }

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");

    $sql_comprobantes = "SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito FROM comprobante_det WHERE tipo_comp = '15' AND numerotipo = '".$consecutivo."' GROUP BY cuenta ORDER BY cuenta ASC";
    $row_comprobantes = ($legacyQueryResult = mysqli_query($linkbd, $sql_comprobantes)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    foreach ($row_comprobantes as $key => $comprobante) {
        $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
        $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $row_comprobantes[$key]["nombre_cuenta"] = $row_cuenta["nombre"] != "" ? $row_cuenta["nombre"] : "Cuenta no creada";
    }
    $pdf->ln();
    $pdf->ln();
    if (!empty($row_comprobantes)) {
        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(208,250,229);
        $pdf->SetTextColor(0,0,0);
        $pdf->MultiCell(190,5,"DISCRIMINACIÓN CONTABLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(30,10,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,10,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,10,"Debito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,10,"Credito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('helvetica','',8);
        $pdf->SetFillColor(255,255,255);
        $totalDebito = $totalCredito = 0;
        foreach ($row_comprobantes as $comprobante) {
            $saldoCuenta = round($comprobante["valdebito"],2) - round($comprobante["valcredito"], 2);
            if($saldoCuenta < 0){
                $ValDebito = 0;
                $ValCredito = $saldoCuenta*(-1);
            }else{
                $ValDebito = $saldoCuenta;
                $ValCredito = 0;
            }
            $height = $pdf->getNumLines($comprobante['detalle'])*7;
            $pdf->MultiCell(30,$height,"$comprobante[cuenta]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,$height,"$comprobante[nombre_cuenta]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(60,$height,"$comprobante[detalle]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,"$".number_format((float) ($ValDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,"$".number_format((float) ($ValCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            $totalDebito += $ValDebito;
            $totalCredito += $ValCredito;
            $pdf->ln();
            $getY = $pdf->getY();
            if ($getY > 220) {
                $pdf->AddPage();
            }
        }

        $pdf->SetFont('helvetica','B',8);
        $pdf->MultiCell(130,5,"TOTALES:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$".number_format((float) ($totalDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$".number_format((float) ($totalCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    }
    
    $pdf->Output('otro_egreso'.'.pdf', 'I');
?>
