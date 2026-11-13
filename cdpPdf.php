<?php
    require_once("tcpdf/tcpdf.php");
	require_once('comun.inc');
	require_once "funciones.inc";
    require_once 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
    $codigo_dominio = $_SESSION['codigo_dominio'] ?? null;
	if ($codigo_dominio) {
		$logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
        $firma_digital = "assets/img/firmas/".$codigo_dominio."/";
	} else {
		$logo1 = 'imagenes/escudo.jpg';
        $firma_digital = "imagenes/";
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
			$nit = '';
			$rs  = '';
			if ($res) {
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$nit = $row[0];
					$rs  = $row[1];
				}
			}
			//Parte Izquierda
            $logo1 = $GLOBALS['logo1'];
			$this->Image($logo1,  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L');
			$this->SetY(8);
			$this->SetX(40);
			$this->SetFont('helvetica','B',8);
			$this->Cell(140,15,strtoupper("$rs"),0,0,'C');
			$this->SetFont('helvetica','B',6);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',8);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"CERTIFICADO DE DISPONIBILIDAD PRESUPUESTAL",'T',0,'C');


            $this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

            $this->SetFont('helvetica','B',8);
			$this->SetY(15);
			$this->SetX(167);
			$this->Cell(30,7," NRO: ". CONSECUTIVO,"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

			//**********************************************************
			/* $this->SetFont('times','B',10);
			$this->ln(12); */
			//**********************************************************
            
		}
		public function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'] ?? '';
            $cedula = $_SESSION['cedulausu'] ?? '';
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'] ?? '';
			$direcc = $telefonos = $dirweb = $coemail = '';
			if ($resp) {
				while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
				{
					$direcc=strtoupper($row[0] ?? '');
					$telefonos=$row[1] ?? '';
					$dirweb=strtoupper($row[3] ?? '');
					$coemail=strtoupper($row[2] ?? '');
				}
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}

            //firmas
            if ($this->last_page_flag) {
                $this->setY(246);
                $this->setX(70);
                $this->SetFont('helvetica','B',5);
                $this->SetFillColor(153,221,255);
                $this->cell(70,4,'CERTIFICA','LRTB',0,'C',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',5);
                $this->SetFillColor(255,255,255);
                $this->cell(70,4,"NOMBRE: ".(defined('NOMBRE') ? NOMBRE : ''),'LRTB',0,'L',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',5);
                $this->SetFillColor(255,255,255);
                $this->cell(70,4,"CARGO: ".(defined('CARGO') ? CARGO : ''),'LRTB',0,'L',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','',5);
                $this->SetFillColor(255,255,255);
                $this->cell(70,20,'Firma','LRTB',0,'C',1);
                $this->ln();
            }

            $this->setY(280);
			$this->SetFont('helvetica', 'I', 7);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 5);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

            $usuario = $_POST["user"] ?? '';
            $sql_usuario = "SELECT nom_usu FROM usuarios WHERE usu_usu = '$usuario'";
            $res_usuario = mysqli_query($linkbd, $sql_usuario);
            $row_usuario = $res_usuario ? mysqli_fetch_assoc($res_usuario) : null;

			$this->Cell(50, 10, 'Hecho por: '.($row_usuario["nom_usu"] ?? ''), 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			//$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');

            if(($_POST["tipomov"] ?? '')!="201"){
                $img_file = "assets/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }

            if(($_POST["estado"] ?? '')=="N"){
                $img_file = "assets/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
		}
	}
    define("CONSECUTIVO", $_POST["idcomp"] ?? '');
    define("FECHA", $_POST["fecha"] ?? '');
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('CERTIFICADO CDP');
    $pdf->SetSubject('CERTIFICADO CDP');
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
    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");

    $codigoCdp = $_POST["idcomp"] ?? 0;
    $vigencia = $_POST["vigencia"] ?? '';
    $fechaCdp = $_POST["fecha"] ?? date('Y-m-d');
    $tipoMov = mysqli_real_escape_string($linkbd, $_POST["tipomov"] ?? '201');
    $esReversion = ($tipoMov === "401" || $tipoMov === "402");
    
    $fechaCdp = date("d/m/Y", strtotime($fechaCdp));
    $date = DateTime::createFromFormat('d/m/Y', $fechaCdp);
    
    $fecha_formateada = $date ? $date->format('Y-m-d') : date('Y-m-d');
    $nombreArea = $_POST["solicita"] ?? '';
    $fechaVencimiento = new DateTime($fecha_formateada);

    $fecha = new DateTime($fecha_formateada);
    $fecha->modify('+120 days');
    $fechaVencimiento = $fecha->format('d/m/Y');

    $sql_relacion = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = $codigoCdp AND vigencia = '$vigencia'";
    $res_relacion = mysqli_query($linkbd, $sql_relacion);
    $row_relacion = $res_relacion ? mysqli_fetch_assoc($res_relacion) : null;
    $solicitudCdpId = (int)($row_relacion["id_solicitud_cdp"] ?? 0);

    $sql_det_vig = "SELECT id_vig_gasto FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId LIMIT 1";
    $res_det_vig = mysqli_query($linkbd, $sql_det_vig);
    $row_det_vig = $res_det_vig ? mysqli_fetch_assoc($res_det_vig) : null;
    if (!$row_det_vig) {
        $sql_det_vig = "SELECT codigo_vigenciag FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$_POST[tipomov]' LIMIT 1";
        $res_det_vig = mysqli_query($linkbd, $sql_det_vig);
        $row_det_vig = $res_det_vig ? mysqli_fetch_assoc($res_det_vig) : null;
    }
    $idVigGasto = $row_det_vig['id_vig_gasto'] ?? $row_det_vig['codigo_vigenciag'] ?? 0;
    $sql_vig = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE id = '$idVigGasto'";
    $res_vig = mysqli_query($linkbd, $sql_vig);
    $row_vig = $res_vig ? mysqli_fetch_assoc($res_vig) : null;
    $tipoVigencia = $row_vig["nombre"] ?? '';

    $sql_solicitud_cdp = "SELECT id, consecutivo, id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto FROM plan_solicitud_cdp WHERE id = $solicitudCdpId";
    $res = mysqli_query($linkbd, $sql_solicitud_cdp);
    $row_solicitud_cdp = $res ? mysqli_fetch_assoc($res) : null;
    $codigoSolicitud = $row_solicitud_cdp["consecutivo"] ?? '';
    $paaId = $row_solicitud_cdp["id_paa"] ?? 0;
    $tipoPresupuesto = $row_solicitud_cdp["tipo_presupuesto"] ?? 0;
    $tipoDocumento = $row_solicitud_cdp["tipo_contrato_o_acto"] ?? 0;
    if ($esReversion) {
        $sql_sum_det = "SELECT SUM(valor) AS valor_total FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov'";
        $res = mysqli_query($linkbd, $sql_sum_det);
        $row_sum_det = $res ? mysqli_fetch_assoc($res) : null;
    } else {
        $sql_sum_det = "SELECT SUM(valor) AS valor_total FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId";
        $res = mysqli_query($linkbd, $sql_sum_det);
        $row_sum_det = $res ? mysqli_fetch_assoc($res) : null;
        if (!$row_sum_det || $row_sum_det["valor_total"] === null) {
            $sql_sum_det = "SELECT SUM(valor) AS valor_total FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov'";
            $res = mysqli_query($linkbd, $sql_sum_det);
            $row_sum_det = $res ? mysqli_fetch_assoc($res) : null;
        }
    }

    $sql_vigencias_futuras = "SELECT id, num_acuerdo, objeto FROM ccpetcdp_vigencias_futuras WHERE vigencia = '$vigencia' AND consvigencia = $codigoCdp";
    $res_vigencias_futuras = mysqli_query($linkbd, $sql_vigencias_futuras);
    $row_vigencias_futuras = $res_vigencias_futuras ? mysqli_fetch_all($res_vigencias_futuras, MYSQLI_ASSOC) : [];

    $idAuxvigencias_futuras = $row_vigencias_futuras[0]['id'] ?? null;
    $vigenciasFuturasDet = [];
    if ($idAuxvigencias_futuras) {
        $sql_vigencias_fututas_det = "SELECT sector, fuente, proyecto, valor, vigencia FROM ccpetcdp_vigencias_futuras_det WHERE idccpetcdp_vigencia_futura = $idAuxvigencias_futuras";
        $res_vigencias_futuras_det = mysqli_query($linkbd, $sql_vigencias_fututas_det);
        $vigenciasFuturasDet = $res_vigencias_futuras_det ? mysqli_fetch_all($res_vigencias_futuras_det, MYSQLI_ASSOC) : [];
    }
    $valorVigenciasFuturas = 0;

    if(!empty($vigenciasFuturasDet)){
        foreach($vigenciasFuturasDet as $vigFut){
            $valorVigenciasFuturas += (float)($vigFut['valor'] ?? 0);
        }
    }

    $res_vf_cab = mysqli_query($linkbd, "SELECT * FROM plan_solicitud_cdp WHERE id = $solicitudCdpId");
    $vigenciasFuturas = ($res_vf_cab ? mysqli_fetch_assoc($res_vf_cab) : null) ?: [];
    $res_vf_det = mysqli_query($linkbd, "SELECT * FROM plan_solicitud_cdp_vigencias_futuras WHERE solicitud_id = $solicitudCdpId");
    $vigenciasFuturas["detalle"] = $res_vf_det ? mysqli_fetch_all($res_vf_det, MYSQLI_ASSOC) : [];
    
    $valorTotal = $esReversion
        ? (float) ($row_sum_det["valor_total"] ?? 0)
        : ((float) ($row_sum_det["valor_total"] ?? 0) + (float) ($vigenciasFuturas["total_vigencia_futura"] ?? 0));
    $fun = $inv = $fun_inv = $nombreGasto = $contrato = $acta = $codSector = $nomSector = "";
    if ($tipoPresupuesto == 1) {
        $fun = "X";
        $sql_version = "SELECT MAX(version) AS version FROM cuentasccpet";
        $res_version = mysqli_query($linkbd, $sql_version);
        $row_version = $res_version ? mysqli_fetch_assoc($res_version) : null;
        $version = $row_version["version"] ?? 1;

        $tipoGasto = $row_solicitud_cdp["tipo_gasto"] ?? '';
        $sql_tipo_gasto = "SELECT nombre FROM cuentasccpet WHERE codigo = '$tipoGasto' AND nivel = 3 AND version = $version";
        $res_tipo_gasto = mysqli_query($linkbd, $sql_tipo_gasto);
        $row_tipo_gasto = $res_tipo_gasto ? mysqli_fetch_assoc($res_tipo_gasto) : null;
        $nombreGasto = strtoupper($row_tipo_gasto["nombre"] ?? '');
    } else if ($tipoPresupuesto == 2) {
        $inv = "X";
        $codSector = $row_solicitud_cdp["sector"] ?? '';
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
        $res_sector = mysqli_query($linkbd, $sql_sector);
        $row_sector = $res_sector ? mysqli_fetch_assoc($res_sector) : null;
        $nomSector = strtoupper($row_sector["nombre"] ?? '');
    } else {
        $fun_inv = "X";
    }

    if ($tipoDocumento == 1) {
        $contrato = "X";
    } else {
        $acta = "X";
    }

    //informacion general
    if ($paaId != 0) {
        $sql_plan_compras = "SELECT p.codplan AS codigo, m.nombre AS nombre_modalidad FROM contraplancompras AS p INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo WHERE p.id = $paaId AND p.estado = 'S'";
        $res_plan_compras = mysqli_query($linkbd, $sql_plan_compras);
        $row_plan_compras = $res_plan_compras ? mysqli_fetch_assoc($res_plan_compras) : null;
        $paaCod = $row_plan_compras["codigo"] ?? "NO APLICA";
        $modalidad = isset($row_plan_compras["nombre_modalidad"]) ? strtoupper(replaceChar($row_plan_compras["nombre_modalidad"])) : "NO APLICA";
    } else {
        $paaCod = "NO APLICA";
        $modalidad = "NO APLICA";
    }


    //imputacion presupuestal
    if ($esReversion) {
        $sql_det = "SELECT cuenta, fuente AS codFuente, indicador_producto AS codIndicador, bpim AS bpin, valor, meta, seccion_presupuestal, codigo_vigenciag, medio_pago FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov' ORDER BY cuenta";
        $res = mysqli_query($linkbd, $sql_det);
        $row_det = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    } else {
        $sql_det = "SELECT s.cuenta, s.fuente AS codFuente, s.indicador AS codIndicador, b.codigo AS bpin, s.valor, s.meta FROM plan_solicitud_cdp_det AS s LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id WHERE s.id_solicitud_cdp = $solicitudCdpId ORDER BY s.cuenta";
        $res = mysqli_query($linkbd, $sql_det);
        $row_det = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    }
    $data = $row_det;

    //version cuentas
    $sql_cargo = "SELECT id_cargo FROM pptofirmas WHERE id_comprobante='6' AND vigencia='$vigencia' ORDER BY id_cargo DESC";
    $res_cargo = mysqli_query($linkbd, $sql_cargo);
    $row_cargo = $res_cargo ? mysqli_fetch_assoc($res_cargo) : null;
    $idCargo = $row_cargo['id_cargo'] ?? 0;

    $sql_nom_cargo = "SELECT nombrecargo FROM planaccargos WHERE codpadre = 1 AND codcargo = '$idCargo'";
    $res_nom_cargo = mysqli_query($linkbd, $sql_nom_cargo);
    $row_nom_cargo = $res_nom_cargo ? mysqli_fetch_assoc($res_nom_cargo) : null;
    $cargo = $row_nom_cargo["nombrecargo"] ?? '';

    $sql_documento = "SELECT cedulanit FROM planestructura_terceros WHERE codcargo = '$idCargo' AND estado = 'S'";
    $res_documento = mysqli_query($linkbd, $sql_documento);
    $row_documento = $res_documento ? mysqli_fetch_assoc($res_documento) : null;
    $documento = !empty($row_documento["cedulanit"]) ? $row_documento["cedulanit"] : "";

    $sql_nombre = "SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = '$documento'";
    $res_nombre = mysqli_query($linkbd, $sql_nombre);
    $row_nombre = $res_nombre ? mysqli_fetch_assoc($res_nombre) : null;
    $nombre = preg_replace("/\s+/", " ", trim($row_nombre["nombre"] ?? ''));
    $nombre = strtoupper($nombre);

    define("NOMBRE", $nombre);
    define("CARGO", $cargo);

    $sql_dependencia = "SELECT d.nombre AS nombre_dependencia FROM plan_solicitud_cdp_det AS s INNER JOIN pptoseccion_presupuestal AS d ON s.dependencia = d.id_seccion_presupuestal WHERE s.id_solicitud_cdp = '$solicitudCdpId' LIMIT 1";
    $res_dependencia = mysqli_query($linkbd, $sql_dependencia);
    $row_dependencia = $res_dependencia ? mysqli_fetch_assoc($res_dependencia) : null;
    $nomDependencia = $row_dependencia["nombre_dependencia"] ?? '';

    if ($esReversion) {
        $sql_cuentas_fun = "SELECT cuenta, productoservicio AS cpc, fuente, valor FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov' AND COALESCE(indicador_producto, '') = '' ORDER BY cuenta";
        $res = mysqli_query($linkbd, $sql_cuentas_fun);
        $row_cuentas_fun = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];

        $sql_cuentas_inv = "SELECT indicador_producto AS codIndicador, bpim AS bpin, fuente AS codFuente, cuenta, valor, meta FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov' AND COALESCE(indicador_producto, '') != '' ORDER BY cuenta";
        $res = mysqli_query($linkbd, $sql_cuentas_inv);
        $row_cuentas_inv = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    } else {
        $sql_cuentas_fun = "SELECT cuenta, cpc, fuente, valor FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId AND indicador = ''";
        $res = mysqli_query($linkbd, $sql_cuentas_fun);
        $row_cuentas_fun = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        if (empty($row_cuentas_fun)) {
            $sql_cuentas_fun = "SELECT cuenta, productoservicio AS cpc, fuente, valor FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov' AND COALESCE(indicador_producto, '') = '' ORDER BY cuenta";
            $res = mysqli_query($linkbd, $sql_cuentas_fun);
            $row_cuentas_fun = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        }

        $sql_cuentas_inv = "SELECT s.indicador AS codIndicador, b.codigo AS bpin, s.fuente AS codFuente, s.cuenta, s.valor, s.meta FROM plan_solicitud_cdp_det AS s LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id WHERE s.id_solicitud_cdp = $solicitudCdpId AND s.indicador != ''";
        $res = mysqli_query($linkbd, $sql_cuentas_inv);
        $row_cuentas_inv = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        if (empty($row_cuentas_inv)) {
            $sql_cuentas_inv = "SELECT indicador_producto AS codIndicador, bpim AS bpin, fuente AS codFuente, cuenta, valor, meta FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov' AND COALESCE(indicador_producto, '') != '' ORDER BY cuenta";
            $res = mysqli_query($linkbd, $sql_cuentas_inv);
            $row_cuentas_inv = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        }
    }
    $cuentasFun = $row_cuentas_fun;
    $cuentasInv = $row_cuentas_inv;

    if (count($data) == 0) {
        $sqlrCpdDet = "SELECT cuenta, fuente AS codFuente, indicador_producto AS codIndicador, bpim AS bpin, valor, meta, seccion_presupuestal, codigo_vigenciag, medio_pago FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$tipoMov' ORDER BY cuenta";
        $res = mysqli_query($linkbd, $sqlrCpdDet);
        $rowCdepDet = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        $data = $rowCdepDet;
    }

    $arrCodigoSectorial = [];
    $arrCodigoSectorialGasto = [];
    $sql = "SELECT co.codigo as codigo_sectorial, co.concepto as nombre_sectorial,
    ga.codigo as codigo_gasto, ga.concepto as nombre_gasto,
    det.id_detalle_sectorial as sectorial_detalle,det.id_sectorial_gasto as sectorial_gasto
    FROM plan_solicitud_cdp_det det
    LEFT JOIN ppto_codigos_sectoriales co ON det.id_detalle_sectorial = co.codigo
    LEFT JOIN cuipo_sec_prog_gastos ga ON det.id_sectorial_gasto = ga.codigo
    WHERE det.id_solicitud_cdp = '$solicitudCdpId'";
    if($codSector == 19){
        $resSectorial = mysqli_query($linkbd, $sql);
        $arrRequest = $resSectorial ? mysqli_fetch_all($resSectorial, MYSQLI_ASSOC) : [];
        $arrCodigoSectorial = array_values(array_filter($arrRequest,fn($e) => $e['sectorial_detalle'] != 0));
        $arrCodigoSectorialGasto = array_values(array_filter($arrRequest,fn($e) => $e['sectorial_gasto'] != 0));
    }else if($codSector == 22){
        $resSectorial = mysqli_query($linkbd, $sql);
        $arrCodigoSectorial = $resSectorial ? mysqli_fetch_all($resSectorial, MYSQLI_ASSOC) : [];
    }

    $pdf->SetFont('helvetica','B',8);
    $pdf->SetFillColor(153,221,255);
    $suscrito = CARGO == '' ? 'JEFE DE PRESUPUESTO' : CARGO;
    $pdf->MultiCell(190,10,"EL SUSCRITO $suscrito \n CERTIFICA","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',7);
    $pdf->MultiCell(26,5,"CONSECUTIVO CDP:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(13,5,$codigoCdp,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,"FECHA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$fechaCdp,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(34,5,"FECHA VENCIMIENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(17,5,$fechaVencimiento  ,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,"VALOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,5,"$".number_format((float)$valorTotal, 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(190,10,"Que de acuerdo con el Presupuesto General de Ingresos y Gastos, para la vigencia fiscal de ".$_POST['vigencia'].", existe saldo disponible y no comprometido, para amparar el compromiso que se pretende adquirir a continuación:","T",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('helvetica','B',8);
    $pdf->SetFillColor(153,221,255);
    $pdf->MultiCell(190,5,"INFORMACIÓN GENERAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('Helvetica','',7);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(20,5,"TIPO VIGENCIA:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$tipoVigencia,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"PLAN COMPRAS:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,$paaCod,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,5,"MODALIDAD DE CONTRATACIÓN:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(65,5,$modalidad,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->MultiCell(50,5,"TIPO DE PRESUPUESTO ASIGNADO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FUNCIONAMIENTO","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(21,5,$fun,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"INVERSION","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(22,5,$inv,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FUN/INV","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(22,5,$fun_inv,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    if ($tipoPresupuesto == 1) {
        $pdf->MultiCell(50,5,"TIPO DE GASTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$nombreGasto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    } else if ($tipoPresupuesto == 2) {
        $pdf->MultiCell(50,5,"CODIGO SECTOR:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,$codSector,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,5,"NOMBRE SECTOR:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(80,5,$nomSector,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    } else {

    }
    $pdf->ln();

    $pdf->MultiCell(50,5,"TIPO DE DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(45,5,"TIPO DE CONTRATO","LBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$contrato,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(45,5,"ACTO ADMINISTRATIVO","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$acta,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    if ($tipoDocumento == 1) {
        $pdf->MultiCell(50,5,"TIPO DE CONTRATO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $tipoContrato = $row_solicitud_cdp["tipo_contrato"] ?? 0;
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
        $numeroActo = $row_solicitud_cdp["numero_acto"] ?? '';

        $fechaOriginal = $row_solicitud_cdp["fecha_acto"] ?? '';

        if ($fechaOriginal) {
            $partes = explode('-', $fechaOriginal); // [Año, Mes, Día]
            $fechaActo = ($partes[2] ?? '') . '/' . ($partes[1] ?? '') . '/' . ($partes[0] ?? '');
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
    $objeto = $_POST["objeto"] ?? '';
    $ancho_celda = 160; // Ancho definido para el texto
    $tamanio_fuente = 10; // Tamaño de fuente

    // Calcular la altura necesaria para el texto
    $altura_texto = $pdf->getStringHeight($ancho_celda, $objeto, false, true, $tamanio_fuente);

    // Definir una altura mínima para evitar que se vea muy pequeño
    $altura_minima = 10;
    $altura = max($altura_texto, $altura_minima);

    $pdf->MultiCell(30, $altura, "OBJETO:", "LRBT", 'LRBT', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->MultiCell($ancho_celda, $altura, $objeto, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();
    $pdf->SetFont('helvetica','B',8);
    $pdf->SetFillColor(153,221,255);
    $pdf->MultiCell(190,5,"IMPUTACIÓN PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFont('Helvetica','',7);
    $pdf->SetFillColor(255,255,255);
    $pdf->ln();
    $pdf->MultiCell(30,5,"SECCION:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(33,5,"ADMINISTRACIÓN CENTRAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(30,5,"COMPONENTE SECCIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(33,5,$nomDependencia,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(31,5,"DEPENDENCIA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(33,5,$nombreArea,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $nombres = [];

    $sql_version_cuentas = "SELECT MAX(version) AS version FROM cuentasccpet";
    $res = mysqli_query($linkbd, $sql_version_cuentas);
    $row_version_cuentas = $res ? mysqli_fetch_assoc($res) : null;
    $versionCuentas = $row_version_cuentas["version"] ?? 1;

    if (!function_exists('search_name_cuenta')) {
        function search_name_cuenta($version, $cuenta){
            $linkbd = conectar_v7();
            $linkbd -> set_charset("utf8");

            $partsCuenta = explode("-", $cuenta);
            $cuenta = $partsCuenta[0];

            $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuenta' AND version = $version";
            $res = mysqli_query($linkbd, $sql);
            $row = $res ? mysqli_fetch_assoc($res) : null;

            if(!empty($partsCuenta[1])){
                $sqlAux = "SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = '$cuenta' AND codigo_auxiliar = '$partsCuenta[1]' AND version = $version";
                $resAux = mysqli_query($linkbd, $sqlAux);
                $rowAux = $resAux ? mysqli_fetch_assoc($resAux) : null;
                return ($row["nombre"] ?? '') . " " . ($rowAux["nombre_auxiliar"] ?? '');
            }

            return $row["nombre"] ?? '';
        }
    }

    if (!function_exists('search_name_cpc')) {
        function search_name_cpc($cpc){
            $linkbd = conectar_v7();
            $linkbd -> set_charset("utf8");
            $primerDigito = substr($cpc, 0, 1);
            if($primerDigito < 5){
                $sql = "SELECT titulo AS nombre FROM ccpetbienestransportables WHERE grupo LIKE '$cpc%' LIMIT 1";
            }else{
                $sql = "SELECT titulo AS nombre FROM ccpetservicios WHERE grupo LIKE '$cpc%' LIMIT 1";
            }

            $res = mysqli_query($linkbd, $sql);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            return $row["nombre"] ?? '';
            
        }
    }

    if (!empty($cuentasFun)) {
        $pdf->SetFont('helvetica','B',7);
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
        $pdf->SetFont('helvetica','',7);
        $fill = true;

        foreach ($cuentasFun as $key => $fun) {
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
            $res_fuentes = mysqli_query($linkbd, $sql_fuentes);
            $row_fuentes = $res_fuentes ? mysqli_fetch_assoc($res_fuentes) : null;
            $nomFuente = $row_fuentes["nombre"] ?? '';
            if (!empty($fun["cpc"])) {
                $nameCuentaCpc = search_name_cpc($fun["cpc"]);
            } else {
                $nameCuentaCpc = "";
            }
            
            if ($codTipoPresu != '2.3') {
                /* $temp = [
                    'nombre_ccpet' => $nameCuenta,
                    'nombre_fuente' => $nomFuente
                ];

                array_push($nombres, $temp); */

                $nombres[$fun["cuenta"]] = $nameCuenta;
                $nombres[$fun['fuente']] = $nomFuente;
            }

            $pdf->SetFont('helvetica','',7);
            $pdf->MultiCell(25,18,"$codTipoPresu - $nomTipoPresu","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$codTipoGasto - $nomTipoGasto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$codDivisionGasto - $nameDivisionGasto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$codSubdivisionGasto - $nameSubdivisionGasto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$fun[cuenta] - $nameCuenta","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,18,"$fun[cpc] - $nameCuentaCpc","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$fun[fuente] - $nomFuente","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,18,"$".number_format((float)($fun["valor"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $fill = !$fill;

            $getY = $pdf->getY();
            if ($getY > 240) {
                $pdf->AddPage();
            }
        }
    }
    //dep($cuentasInv); exit;
    if (!empty($cuentasInv)) {
        $pdf->SetFont('helvetica','B',7);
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
        $pdf->SetFont('helvetica','',7);
        $fill = true;
        
        foreach ($cuentasInv as $key => $inv) {
            $codSector = $nombreSector = "";
            $codIndicador = $inv["codIndicador"] ?? '';
            $bpin = $inv["bpin"] ?? '';
            $codSector = substr($codIndicador, 0, 2);
            $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
            $res_sector = mysqli_query($linkbd, $sql_sector);
            $row_sector = $res_sector ? mysqli_fetch_assoc($res_sector) : null;
            $nomSector = $row_sector["nombre"] ?? '';
            $codPrograma = substr($codIndicador, 0, 4);
            $sql_programa = "SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
            $res_programa = mysqli_query($linkbd, $sql_programa);
            $row_programa = $res_programa ? mysqli_fetch_assoc($res_programa) : null;
            $nomPrograma = $row_programa["nombre"] ?? '';
            $codSubPrograma = $codPrograma.($row_programa["codigo_subprograma"] ?? '');
            $nomSubPrograma = $row_programa["nombre_subprograma"] ?? '';
            $codProducto = substr($codIndicador, 0, 7);
            $sql_producto = "SELECT DISTINCT producto AS nombre FROM ccpetproductos WHERE cod_producto LIKE '$codProducto'";
            $res_producto = mysqli_query($linkbd, $sql_producto);
            $row_producto = $res_producto ? mysqli_fetch_assoc($res_producto) : null;
            $nomProducto = $row_producto["nombre"] ?? '';
            $sql_indicador = "SELECT indicador_producto AS nombre FROM ccpetproductos WHERE codigo_indicador LIKE '$codIndicador'";
            $res_indicador = mysqli_query($linkbd, $sql_indicador);
            $row_indicador = $res_indicador ? mysqli_fetch_assoc($res_indicador) : null;
            $nomIndicador = $row_indicador["nombre"] ?? '';
            $sql_bpin = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$bpin' AND vigencia = '$vigencia'";
            $res_bpin = mysqli_query($linkbd, $sql_bpin);
            $row_bpin = $res_bpin ? mysqli_fetch_assoc($res_bpin) : null;
            $nomBpin = $row_bpin["nombre"] ?? '';

            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$inv[codFuente]'";
            $res_fuentes = mysqli_query($linkbd, $sql_fuentes);
            $row_fuentes = $res_fuentes ? mysqli_fetch_assoc($res_fuentes) : null;
            $nomFuente = $row_fuentes["nombre"] ?? '';
            $pdf->SetFont('helvetica','',7);

            $nombreMeta = "";
            if (!empty($inv['meta'])) {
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
                        AND pro.bpin = '$bpin' 
                        AND det.indicador = '$codIndicador'
                        AND det.codigo = '$inv[meta]'";

                $resMeta = mysqli_query($linkbd, $sqlMeta);
                $requestMeta = $resMeta ? mysqli_fetch_assoc($resMeta) : null;
                $nombreMeta = $requestMeta['nombre'] ?? '';
            }

            $nameCuenta = search_name_cuenta($versionCuentas, $inv["cuenta"]);

            /* $temp = [
                'nombre_ccpet' => $nameCuenta,
                'nombre_bpin' => $nomBpin,
                'nombre_meta' => $nombreMeta,
                'nombre_fuente' => $nomFuente
            ];

            array_push($nombres, $temp); */

            $nombres[$inv["cuenta"]] = $nameCuenta;
            $nombres[$bpin] = $nomBpin;
            $nombres[$inv['meta']] = $nombreMeta;
            $nombres[$inv['codFuente']] = $nomFuente;

            $pdf->MultiCell(18,20,"$codSector - $nomSector","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(18,20,"$codPrograma - $nomPrograma","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(18,20,"$codSubPrograma - $nomSubPrograma","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,20,"$codProducto - $nomProducto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,20,"$inv[codIndicador] - $nomIndicador","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(23,20,"$inv[bpin] - $nomBpin","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(19,20,"$inv[meta] - $nombreMeta","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(19,20,"$inv[codFuente] - $nomFuente","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFont('helvetica','',6);
            $pdf->MultiCell(15,20,$inv["cuenta"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,20,"$".number_format((float)($inv["valor"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();
            $fill = !$fill;

            $getY = $pdf->getY();
            if ($getY > 240) {
                $pdf->AddPage();
            }
        }
    }


    if(($vigenciasFuturas["total_vigencia_futura"] ?? 0) > 0){
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(190,5,"Vigencias futuras","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(30,5,"Numero de acuerdo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(160,5,$vigenciasFuturas["numero_vigencia_futura"] ?? '',"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(30,5,"Objeto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(160,5,$vigenciasFuturas["objeto_vigencia_futura"] ?? '',"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(30,5,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(160,5,"$".number_format((float)($vigenciasFuturas["total"] ?? 0),2),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->MultiCell(38,5,"Vigencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,5,"Sector","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,5,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,5,"Proyecto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(38,5,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);

        foreach($vigenciasFuturas["detalle"] as $det){
            $sectorLines = $pdf->getNumLines($det["sector"],38);
            $fuenteLines = $pdf->getNumLines($det["fuente"],38);
            $proyectoLines = $pdf->getNumLines($det["proyecto"],38);

            $h = max($sectorLines,$fuenteLines,$proyectoLines) * 4;

            $pdf->MultiCell(38,$h,$det["vigencia"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,$det["sector"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,$det["fuente"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,$det["proyecto"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,$h,"$".number_format((float)($det["valor"] ?? 0),2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $getY = $pdf->getY();
            if ($getY > 190) {
                $pdf->AddPage();
            }
        }
    }

    $pdf->ln(5);
    $sqlr="SELECT formato_rubro FROM configbasica WHERE estado='S'";
    $resultr=mysqli_query($linkbd,$sqlr);
    $rowr=$resultr ? mysqli_fetch_assoc($resultr) : null;
    $formato_rubro=$rowr["formato_rubro"] ?? '';
    /* var_dump($data);
    var_dump($nombres); */
    $rubroAcumulado = [];
    foreach ($data as $key => $d) {
        $rubroActual = [];
        $armadoNumero = '';
        $nombreRubro = '';
        if (empty($d["codIndicador"])) {
            $armadoNumero = "$d[cuenta]-$d[codFuente]";
            $nombreCcpet = $nombres[$d['cuenta']] ?? '';
            $nombreFuente = $nombres[$d['codFuente']] ?? '';
            $nombreRubro = "$nombreCcpet - $d[codFuente] $nombreFuente";
        } else  if ($d["codIndicador"] != ""){
            $codIndicador = $d["codIndicador"];
            if($formato_rubro == 2){
                $secPresup = isset($d['seccion_presupuestal'])
                    ? trim(substr((string)$d['seccion_presupuestal'], 0, 2))
                    : substr((string)($_POST['dsecPresupuestal'][$key] ?? ''), 0, 2);
                $vigGasto = isset($d['codigo_vigenciag'])
                    ? trim(substr((string)$d['codigo_vigenciag'], 0, 1))
                    : substr((string)($_POST['dvigGasto'][$key] ?? ''), 0, 1);
                $medioPago = $d['medio_pago'] ?? ($_POST['dmedioPago'][$key] ?? '');
                $armadoNumero = "$codIndicador-$d[bpin]-$d[codFuente]-{$secPresup}-{$vigGasto}-{$medioPago}";
                $nombreRubro = $nombres[$d['bpin']] ?? '';
            }else{
                $sector = substr($codIndicador, 0, 2);
                $codPrograma = substr($codIndicador, 0, 4);
                $programa = substr($codIndicador, 2, 2);
                $sql_programa = "SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
                $res_programa = mysqli_query($linkbd, $sql_programa);
                $row_programa = $res_programa ? mysqli_fetch_assoc($res_programa) : null;
                $subPrograma = $row_programa["codigo_subprograma"] ?? '';
                $producto = substr($codIndicador, 4, 3);
                $indicador = substr($codIndicador, 7, 2);

                $nombreBpin = $nombres[$d['bpin']] ?? '';
                $nombreMeta = $nombres[$d['meta']] ?? '';
                $nombreFuente = $nombres[$d['codFuente']] ?? '';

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
        if ($getY > 220) {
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

    $valorTotal = 0;
    foreach ($resultado as $codigo => $valor) {
        $armadoNumero = $codigo;
        $nombreRubro = $valor['descripcion'];
        $valorTotalRubro = $valor['total'];

        $pdf->MultiCell(65,10,$armadoNumero,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(100,10,$nombreRubro,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"$".number_format((float)$valorTotalRubro, 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $valorTotal += (float)$valorTotalRubro;
        $pdf->ln();

        $getY = $pdf->getY();
        if ($getY > 240) {
            $pdf->AddPage();
        }
    }

    $pdf->MultiCell(165,5,"VALOR TOTAL:","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"$".number_format((float)$valorTotal, 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->ln();

    foreach ($arrCodigoSectorial as $d) {

        $pdf->MultiCell(50,5,"CÓDIGO DETALLE SECTORIAL:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,$d['codigo_sectorial'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,"NOMBRE:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(90,5,$d['nombre_sectorial'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $getY = $pdf->getY();
        if ($getY > 240) {
            $pdf->AddPage();
        }
    }

    $pdf->ln();

    foreach ($arrCodigoSectorialGasto as $d) {

        $pdf->MultiCell(50,5,"CÓDIGO SECTORIAL DE GASTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,$d['codigo_gasto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,"NOMBRE:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(90,5,$d['nombre_gasto'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $getY = $pdf->getY();
        if ($getY > 240) {
            $pdf->AddPage();
        }
    }

    $pdf->ln();
    $pdf->ln();
    $pdf->Output('cdp'.'.pdf', 'I');
?>
