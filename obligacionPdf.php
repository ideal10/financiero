<?php
    require_once("tcpdf/tcpdf.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	session_start();
    $codigo_dominio = $_SESSION['codigo_dominio'];
	if ($codigo_dominio) {
		$logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
        $firma_digital = "/assets/img/firmas/".$codigo_dominio."/";
	} else {
		$logo1 = 'imagenes/escudo.jpg';
        $firma_digital = "/imagenes/";
	}
    $GLOBALS['logo1'] = $logo1;
    $GLOBALS['firmas'] = $firma_digital;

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
            $logo1 = $GLOBALS['logo1'];
			//Parte Izquierda
			$this->Image($logo1,  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
            $this->Cell(164,12,"OBLIGACIÓN",'T',0,'C');


            $this->SetFont('helvetica','B',9);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

            $this->SetFont('helvetica','B',9);
			$this->SetY(15);
			$this->SetX(167);
			$this->Cell(30,7," NRO: ". CONSECUTIVO,"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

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

            //Firmas
            if ($this->last_page_flag)  {
                $firmas = [];
                $sql_firmas = "SELECT id_cargo, id_comprobante FROM pptofirmas WHERE id_comprobante = '8' AND vigencia = '$_POST[vigencia]'";
                $row_firmas = ($legacyQueryResult = mysqli_query($linkbd, $sql_firmas)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : null;

                foreach ($row_firmas as $firma) {
                    if ($firma["id_cargo"] == 0) {
                        $data = [
                            "nombre" => buscatercero($_POST['tercero']),
                            "cargo" => "Beneficiario"
                        ];

                        array_push($firmas, $data);
                    } else {
                        $sql_funcionario ="SELECT cedulanit,(SELECT nombrecargo FROM planaccargos WHERE codcargo = '$firma[id_cargo]') AS cargo FROM planestructura_terceros where codcargo = '$firma[id_cargo]' AND estado = 'S'";
                        $row_funcionario = ($legacyQueryResult = mysqli_query($linkbd, $sql_funcionario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                        $data = [
                            "nombre" => buscar_empleado($row_funcionario["cedulanit"]),
                            "cargo" => $row_funcionario["cargo"]
                        ];
                        array_push($firmas, $data);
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
                    $anchoFirma = $anchoMaximo / $cantidadFirmas; // Distribuir el ancho equitativamente si hay más de dos firmas
                }

                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(153,221,255);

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
                $long_x = 25;
                foreach ($firmas as $firma) {
                    if (str_contains(strtolower($firma["cargo"]), 'alcalde')) {
                        $firma_digital = $GLOBALS['firmas'];
                        $ruta = __DIR__ . $firma_digital . 'firma_alcalde.png';
                        //echo $ruta;
                        if (file_exists($ruta)) {
                            $this->Image(
                                $ruta,
                                $long_x,
                                $this->GetY() - 2,
                                50,
                                20,
                                'PNG'
                            );
                        }
                    }
                    $long_x += 75;
                }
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


            $sqlrcc="SELECT nom_usu FROM usuarios WHERE usu_usu = '$_POST[user]'";
            $respcc=mysqli_query($linkbd, $sqlrcc);
            $rowcc=$respcc instanceof \mysqli_result ? mysqli_fetch_assoc($respcc) : null;
            //echo $rowcc[1];

			$this->Cell(50, 10, 'Hecho por: '.$rowcc["nom_usu"], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			/* $this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M'); */
            $this->Cell(30, 10, ' ', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');

            if($_POST["estado"]=="N"){
                $img_file = "assets/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }

            if($_POST["estado"]=="R"){
                $img_file = "assets/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
		}
	}

	define("CONSECUTIVO",$_POST["idcomp"]);
    define("FECHA",$_POST["fecha"]);
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('OBLIGACION');
    $pdf->SetSubject('OBLIGACION');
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

    $fun = $inv = $fun_inv = $nombreGasto = $contrato = $acta = "";
    $tipoComprobante = 11;
    $numeroContrato = $_POST["contrato"];
    $consecutivo = $_POST["idcomp"];
    $vigencia = $_POST["vigencia"];
    $fecha = $_POST["fecha"];
    $codRp = $_POST["rp"];
    $detalle = $_POST["detallegreso"];
    $valorTotal = $_POST["valor"];
    $valorAPagar = $_POST["valorcheque"];
    $valorRetencion = $_POST["valorretencion"];
    $valorBase = $_POST["base"];
    $valorIva = $_POST["iva"];
    $docBeneficiario = $_POST["tercero"];
    $nomBeneficiario = $_POST["ntercero"];
    $estado = $_POST["estado1"];

    $arrNombreDescuentos = $_POST["dndescuentos"];
    $arrCantidadDescuentos = $_POST["ddescuentos"];
    $arrBaseDescuentos = $_POST["dbase"];
    $arrPorcentajesDescuentos = $_POST["dporcentajes"];
    $arrValoresDescuentos = $_POST["ddesvalores"];

    $sql_rp_cab = "SELECT idcdp AS cdp FROM ccpetrp WHERE consvigencia = '$codRp' AND vigencia = '$vigencia'";
    $row_rp_cab = ($legacyQueryResult = mysqli_query($linkbd, $sql_rp_cab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $codCdp = $row_rp_cab["cdp"];

    $sql_relacion_solicitud = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = '$codCdp' AND vigencia = '$vigencia'";
    $row_relacion_solicitud = ($legacyQueryResult = mysqli_query($linkbd, $sql_relacion_solicitud)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $sql_solicitud_cdp = "SELECT consecutivo, id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto FROM plan_solicitud_cdp WHERE id = $row_relacion_solicitud[id_solicitud_cdp]";
    $row_solicitud_cdp = ($legacyQueryResult = mysqli_query($linkbd, $sql_solicitud_cdp)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $paaId = $row_solicitud_cdp["id_paa"];
    $tipoPresupuesto = $row_solicitud_cdp["tipo_presupuesto"];
    $tipoDocumento = $row_solicitud_cdp["tipo_contrato_o_acto"];

    $sql_plan_compras = "SELECT p.codplan AS codigo, m.nombre AS nombre_modalidad FROM contraplancompras AS p INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo WHERE p.id = $paaId AND p.estado = 'S'";
    $row_plan_compras = ($legacyQueryResult = mysqli_query($linkbd, $sql_plan_compras)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $paaCod = $row_plan_compras["codigo"];
    $modalidad = strtoupper($row_plan_compras["nombre_modalidad"]);

    $sql_cuentas_fun = "SELECT cuentap AS cuenta, productoservicio AS cpc, fuente, valor FROM tesoordenpago_det WHERE id_orden = $consecutivo AND bpim = ''";
    $row_cuentas_fun = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuentas_fun)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : null;
    $cuentasFun = $row_cuentas_fun;

    $sql_cuentas_inv = "SELECT indicador_producto AS codIndicador, bpim AS bpin, fuente AS codFuente, cuentap AS cuenta, valor, meta FROM tesoordenpago_det WHERE id_orden = $consecutivo AND bpim != ''";
    $row_cuentas_inv = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuentas_inv)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : null;
    $cuentasInv = $row_cuentas_inv;

    $sql_det = "SELECT cuentap AS cuenta, fuente AS codFuente, indicador_producto AS codIndicador, bpim AS bpin, meta, valor FROM tesoordenpago_det WHERE id_orden = $consecutivo";
    $row_det = ($legacyQueryResult = mysqli_query($linkbd, $sql_det)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : null;
    $data = $row_det;
    $nombres = [];

    if ($tipoPresupuesto == 1) {
        $fun = "X";
        $sql_version = "SELECT MAX(version) AS version FROM cuentasccpet";
        $row_version = ($legacyQueryResult = mysqli_query($linkbd, $sql_version)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $version = $row_version["version"];

        $tipoGasto = $row_solicitud_cdp["tipo_gasto"];
        $sql_tipo_gasto = "SELECT nombre FROM cuentasccpet WHERE codigo = '$tipoGasto' AND nivel = 3 AND version = $version";
        $row_tipo_gasto = ($legacyQueryResult = mysqli_query($linkbd, $sql_tipo_gasto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nombreGasto = strtoupper($row_tipo_gasto["nombre"]);
    } else if ($tipoPresupuesto == 2) {
        $inv = "X";
        $codSector = $row_solicitud_cdp["sector"];
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
        $row_sector = ($legacyQueryResult = mysqli_query($linkbd, $sql_sector)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomSector = strtoupper($row_sector["nombre"]);
    } else {
        $fun_inv = "X";
    }

    if ($tipoDocumento == 1) {
        $contrato = "X";
    } else {
        $acta = "X";
    }

    $sql_comprobantes = "SELECT cuenta, detalle,
    SUM(valdebito) AS valdebito,
    SUM(valcredito) AS valcredito
    FROM comprobante_det
    WHERE tipo_comp = '$tipoComprobante'
    AND numerotipo = '$consecutivo'
    AND cuenta
    IN (
        SELECT cuenta_deb
        FROM tesoordenpago_cuenta
        WHERE id_orden = $consecutivo
        UNION SELECT cuenta_cred
        FROM tesoordenpago_cuenta
        WHERE id_orden = $consecutivo
        UNION
        SELECT '1906040001'
    )
    GROUP BY cuenta, detalle
    ORDER BY id_det ASC";

    $row_comprobantes = ($legacyQueryResult = mysqli_query($linkbd, $sql_comprobantes)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : null;

    foreach ($row_comprobantes as $key => $comprobante) {
        $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
        $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $row_comprobantes[$key]["nombre_cuenta"] = $row_cuenta["nombre"] != "" ? $row_cuenta["nombre"] : "Cuenta no creada";
    }
    $intSaltoPagina = 220;
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(153,221,255);
    $pdf->MultiCell(190,10,"ORDEN DE PAGO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(20,5,"CONSECUTIVO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,$consecutivo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FECHA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$fecha,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"REGISTRO PRESUPUESTAL:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$codRp,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,"VALOR A PAGAR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,5,"$".number_format((float) ($valorAPagar ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(153,221,255);
    $pdf->MultiCell(190,5,"INFORMACIÓN GENERAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('Helvetica','',8);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(35,5,"PLAN DE COMPRAS:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$paaCod,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(50,5,"MODALIDAD DE CONTRATACIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(80,5,$modalidad,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->MultiCell(50,5,"TIPO DE PRESUPUESTO ASIGNADO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FUNCIONAMIENTO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(21,5,$fun,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"INVERSION","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(22,5,$inv,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FUN/INV","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(22,5,$fun_inv,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    if ($tipoPresupuesto == 1) {
        $pdf->MultiCell(50,5,"TIPO DE GASTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$nombreGasto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    } else if ($tipoPresupuesto == 2) {
        $pdf->MultiCell(40,5,"CODIGO SECTOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,$codSector,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,5,"NOMBRE SECTOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(90,5,$nomSector,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    } else {

    }
    $pdf->ln();

    $pdf->MultiCell(50,5,"TIPO DE DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"TIPO DE CONTRATO","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,$contrato,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"ACTO ADMINISTRATIVO","LBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,$acta,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,5,"NÚMERO CONTRATO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$numeroContrato,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    if ($tipoDocumento == 1) {
        $pdf->MultiCell(50,5,"TIPO DE CONTRATO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $tipoContrato = $row_solicitud_cdp["tipo_contrato"];
        if ($tipoContrato == 1) {
            $nombreTipoContrato = "OBRA";
        } else if ($tipoContrato == 2){
            $nombreTipoContrato = "CONSULTORA DE SERVICIO";
        } else if ($tipoContrato == 3){
            $nombreTipoContrato = "SUMINISTRO Y/O COMPRAVENTA";
        } else if ($tipoContrato == 4){
            $nombreTipoContrato = "PRESTACIÓN DE SERVICIOS";
        } else {
            $nombreTipoContrato = "OTRO";
        }
        $pdf->MultiCell(140,5,$nombreTipoContrato,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    } else {
        $numeroActo = $row_solicitud_cdp["numero_acto"];
        $fechaOriginal = $row_solicitud_cdp["fecha_acto"] ?? '';

        if ($fechaOriginal) {
            $partes = explode('-', $fechaOriginal); // [Año, Mes, Día]
            $fechaActo = $partes[2] . '/' . $partes[1] . '/' . $partes[0];
        } else {
            $fechaActo = '';
        }
        //$fechaActo = DateTime::createFromFormat('Y-m-d', $row_solicitud_cdp["fecha_acto"])->format('d/m/Y');
        $pdf->MultiCell(50,5,"NÚMERO DE ACTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40.5,5,$numeroActo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(50,5,"FECHA DE ACTO:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(49.5,5,$fechaActo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    }

    $pdf->ln();
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(153,221,255);
    $pdf->MultiCell(190,5,"INFORMACIÓN BENEFICIARIO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(30,5,"BENEFICIARIO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(90,5,$nomBeneficiario,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,5,"DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,$docBeneficiario,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->MultiCell(30,16,"DETALLE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(160,16,$detalle,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->MultiCell(20,5,"VALOR PAGO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(28,5,"$".number_format((float) ($valorTotal ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,"RETENCIONES:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(28,5,"$".number_format((float) ($valorRetencion ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,"BASE RET:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(28,5,"$".number_format((float) ($valorBase ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(18,5,"IVA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(28,5,"$".number_format((float) ($valorIva ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    if (!empty($arrNombreDescuentos)) {
        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"RETENCIONES APLICADAS","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(80,10,"Nombre retención","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,10,"Base","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,10,"Porcentaje","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,10,"Valor retención","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('helvetica','',8);
        $pdf->SetFillColor(255,255,255);
        for ($i=0; $i < count($arrNombreDescuentos); $i++) {
            $height = $pdf->getNumLines($arrNombreDescuentos[$i])*5;
            $pdf->MultiCell(80,$height,"$arrCantidadDescuentos[$i] - $arrNombreDescuentos[$i]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,"$".number_format((float) ($arrBaseDescuentos[$i] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,$height,"$arrPorcentajesDescuentos[$i]%","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,$height,"$".number_format((float) ($arrValoresDescuentos[$i] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();

            $getY = $pdf->getY();
            if ($getY > $intSaltoPagina) {
                $pdf->AddPage();
            }
        }
    }

    if (!empty($cuentasFun)) {
        $sql_version_cuentas = "SELECT MAX(version) AS version FROM cuentasccpet";
        $row_version_cuentas = ($legacyQueryResult = mysqli_query($linkbd, $sql_version_cuentas)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $versionCuentas = $row_version_cuentas["version"];

        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"DISCRIMINACIÓN PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(25,10,"Tipo presupuesto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"Tipo gasto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"División gasto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"Subdivision gasto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"CCPET","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"CPC","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(255,255,255);
        $pdf->SetFont('helvetica','',8);
        $fill = true;

        function search_name_cuenta($version, $cuenta){
            $linkbd = conectar_v7();
            $linkbd -> set_charset("utf8");

            $partsCuenta = explode("-", $cuenta);
            $cuenta = $partsCuenta[0];

            $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuenta' AND version = $version";
            $row = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            if($partsCuenta[1] != ''){
                $sqlAux = "SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = '$cuenta' AND codigo_auxiliar = '$partsCuenta[1]' AND version = $version";
                $row_aux = ($legacyQueryResult = mysqli_query($linkbd, $sqlAux)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                return $row["nombre"]." - ".$row_aux["nombre_auxiliar"];
            }

            return $row["nombre"];
        }

        foreach ($cuentasFun as $fun) {
            $codTipoPresu = substr($fun["cuenta"], 0, 3);
            $nomTipoPresu = search_name_cuenta($versionCuentas, $codTipoPresu);
            $codTipoGasto = substr($fun["cuenta"], 0, 5);
            $nomTipoGasto = search_name_cuenta($versionCuentas, $codTipoGasto);
            $codDivisionGasto = substr($fun["cuenta"], 0, 8);
            $nameDivisionGasto = search_name_cuenta($versionCuentas, $codDivisionGasto);
            $codSubdivisionGasto = substr($fun["cuenta"], 0, 11);
            $nameSubdivisionGasto = search_name_cuenta($versionCuentas, $codSubdivisionGasto);
            $nameCuenta = search_name_cuenta($versionCuentas, $fun["cuenta"]);
            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$fun[fuente]'";
            $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomFuente = $row_fuentes["nombre"];

            /* $temp = [
                'nombre_ccpet' => $nameCuenta,
                'nombre_fuente' => $nomFuente
            ]; */

            $nombres[$fun["cuenta"]] = $nameCuenta;
            $nombres[$fun['fuente']] = $nomFuente;

            //array_push($nombres, $temp);

            $pdf->SetFont('helvetica','',8);
            $pdf->MultiCell(25,18,"$codTipoPresu - $nomTipoPresu","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$codTipoGasto - $nomTipoGasto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$codDivisionGasto - $nameDivisionGasto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$codSubdivisionGasto - $nameSubdivisionGasto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$fun[cuenta] - $nameCuenta","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,18,"$fun[cpc]","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$fun[fuente] - $nomFuente","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$".number_format((float) ($fun["valor"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $fill = !$fill;

            $getY = $pdf->getY();
            if ($getY > $intSaltoPagina) {
                $pdf->AddPage();
            }
        }
    }

    if (!empty($cuentasInv)) {
        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"DISCRIMINACIÓN PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(18,10,"Sector","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(18,10,"Programa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(18,10,"SubPrograma","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Producto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Indicador","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(23,10,"BPIN","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(19,10,"Meta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(19,10,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,10,"CCPET","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(255,255,255);
        $pdf->SetFont('helvetica','',8);
        $fill = true;

        foreach ($cuentasInv as $inv) {
            $codSector = $nombreSector = "";
            $codIndicador = $inv["codIndicador"];
            $bpin = $inv["bpin"];
            $codSector = substr($codIndicador, 0, 2);
            $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
            $row_sector = ($legacyQueryResult = mysqli_query($linkbd, $sql_sector)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomSector = $row_sector["nombre"];
            $codPrograma = substr($codIndicador, 0, 4);
            $sql_programa = "SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
            $row_programa = ($legacyQueryResult = mysqli_query($linkbd, $sql_programa)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomPrograma = $row_programa["nombre"];
            $codSubPrograma = $codPrograma.$row_programa["codigo_subprograma"];
            $nomSubPrograma = $row_programa["nombre_subprograma"];
            $codProducto = substr($codIndicador, 0, 7);
            $sql_producto = "SELECT DISTINCT producto AS nombre FROM ccpetproductos WHERE cod_producto LIKE '$codProducto'";
            $row_producto = ($legacyQueryResult = mysqli_query($linkbd, $sql_producto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomProducto = $row_producto["nombre"];
            $sql_indicador = "SELECT indicador_producto AS nombre FROM ccpetproductos WHERE codigo_indicador LIKE '$codIndicador'";
            $row_indicador = ($legacyQueryResult = mysqli_query($linkbd, $sql_indicador)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomIndicador = $row_indicador["nombre"];
            $sql_bpin = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$bpin' AND vigencia = '$vigencia'";
            $row_bpin = ($legacyQueryResult = mysqli_query($linkbd, $sql_bpin)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomBpin = $row_bpin["nombre"];

            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$inv[codFuente]'";
            $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomFuente = $row_fuentes["nombre"];
            $pdf->SetFont('helvetica','',8);

            if ($inv['meta'] != "") {
                $sqlMeta = "
                    SELECT 
                        det.nombre
                    FROM 
                        plan_inscripcion_proyectos cab
                    INNER JOIN 
                        plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                    INNER JOIN 
                        plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                    INNER JOIN 
                        plan_indicativo_det_metas det ON ind.id = det.plan_id
                    WHERE 
                        cab.vigencia = $vigencia 
                        AND pro.bpin = '$inv[bpin]' 
                        AND det.indicador = '$inv[codIndicador]'
                        AND det.codigo = '$inv[meta]'
                ";
                $requestMeta = ($legacyQueryResult = mysqli_query($linkbd, $sqlMeta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $nombreMeta = $requestMeta['nombre'];
            }

            /* $temp = [
                'nombre_bpin' => $nomBpin,
                'nombre_meta' => $nombreMeta,
                'nombre_fuente' => $nomFuente
            ];
            array_push($nombres, $temp); */

            $nombres[$bpin] = $nomBpin;
            $nombres[$inv['meta']] = $nombreMeta;
            $nombres[$inv['codFuente']] = $nomFuente;

            $pdf->MultiCell(18,18,"$codSector - $nomSector","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(18,18,"$codPrograma - $nomPrograma","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(18,18,"$codSubPrograma - $nomSubPrograma","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$codProducto - $nomProducto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$inv[codIndicador] - $nomIndicador","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(23,18,"$inv[bpin] - $nomBpin","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(19,18,"$inv[meta] - $nombreMeta","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(19,18,"$inv[codFuente] - $nomFuente","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFont('helvetica','',7);
            $pdf->MultiCell(15,18,$inv["cuenta"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$".number_format((float) ($inv["valor"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();
            $fill = !$fill;

            $getY = $pdf->getY();
            if ($getY > $intSaltoPagina) {
                $pdf->AddPage();
            }
        }
    }

    $pdf->ln(5);


    $sqlr="SELECT formato_rubro FROM configbasica WHERE estado='S'";
    $resultr=mysqli_query($linkbd,$sqlr);
    $rowr=$resultr instanceof \mysqli_result ? mysqli_fetch_assoc($resultr) : null;
    $formato_rubro=$rowr["formato_rubro"];

    $rubroAcumulado = [];
    foreach ($data as $key => $d) {
        $rubroActual = [];
        if ($d["codIndicador"] == "") {
            $armadoNumero = "$d[cuenta]-$d[codFuente]";
            $nombreCcpet = $nombres[$d['cuenta']];
            $nombreFuente = $nombres[$d['codFuente']];
            $nombreRubro = "$nombreCcpet - $d[codFuente] $nombreFuente";
        } else  if ($d["codIndicador"] != ""){
            $codIndicador = $d["codIndicador"];
            if($formato_rubro == 2){
                $armadoNumero = "$codIndicador-$d[bpin]-$d[codFuente]-".substr($_POST['dseccion'][$key], 0, 2)."-".substr($_POST['dvigasto'][$key], 0, 1)."-".$_POST['dmediopago'][$key];
                //$nombreRubro = $nombres[$key]['bpim'];
                $nombreRubro = $nombres[$d['bpin']];
            }else{

                $sector = substr($codIndicador, 0, 2);
                $codPrograma = substr($codIndicador, 0, 4);
                $programa = substr($codIndicador, 2, 2);
                $sql_programa = "SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
                $row_programa = ($legacyQueryResult = mysqli_query($linkbd, $sql_programa)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $subPrograma = $row_programa["codigo_subprograma"];
                $producto = substr($codIndicador, 4, 3);
                $indicador = substr($codIndicador, 7, 2);

                $nombreBpin = $nombres[$d['bpin']];
                $nombreMeta = $nombres[$d['meta']];
                $nombreFuente = $nombres[$d['codFuente']];

                $nombreRubro = "Proyecto: $nombreBpin - Meta: $nombreMeta - $d[codFuente] $nombreFuente";

                if ($d['meta'] == "") {
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[codFuente]";
                } else {
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[meta]-$d[codFuente]";
                }
            }
        }

        array_push($rubroActual, $armadoNumero);
        array_push($rubroActual, $nombreRubro);
        array_push($rubroActual, $d["valor"]);

        array_push($rubroAcumulado, $rubroActual);   

        /* $pdf->MultiCell(65,12,$armadoNumero,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(100,12,$nombreRubro,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,12,"$".number_format($d["valor"], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $getY = $pdf->getY();
        if ($getY > 190) {
            $pdf->AddPage();
        } */
    }

    $resultado = [];

    foreach ($rubroAcumulado as $item) {
        $codigo      = $item[0];
        $descripcion = $item[1];
        $valor       = (float) $item[2];

        $resultado[$codigo] ??= [
            'descripcion' => $descripcion,
            'total'       => 0
        ];

        $resultado[$codigo]['total'] += $valor;
    }

    foreach ($resultado as $codigo => $valor) {
        $armadoNumero = $codigo;
        $nombreRubro = $valor['descripcion'];
        $valorTotalRubro = $valor['total'];

        $pdf->MultiCell(65,10,$armadoNumero,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(100,10,$nombreRubro,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"$".number_format((float) ($valorTotalRubro ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $getY = $pdf->getY();
        if ($getY > 240) {
            $pdf->AddPage();
        }
    }

    $pdf->MultiCell(165,5,"VALOR TOTAL:","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"$".number_format((float) ($valorTotal ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->ln();

    if (!empty($row_comprobantes)) {
        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(153,221,255);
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
                $ValCredito = $comprobante["valcredito"];
            }else{
                $ValDebito = $comprobante["valdebito"];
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
            if ($getY > $intSaltoPagina) {
                $pdf->AddPage();
            }
        }

        $pdf->SetFont('helvetica','B',8);
        $pdf->MultiCell(130,5,"TOTALES:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$".number_format((float) ($totalDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$".number_format((float) ($totalCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    }


    $pdf->Output('obligacion'.'.pdf', 'I');
?>
