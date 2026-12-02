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
            $this->Cell(164,12,"FORMATO SOLICITUD CERTIFICADO DISPONIBILIDAD PRESUPUESTAL",'T',0,'C');


            $this->SetFont('helvetica','B',9);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". (($legacyDate = date_create(FECHA)) instanceof \DateTimeInterface ? date_format($legacyDate,'d/m/Y') : false),"L",0,'L');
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

            $sqlr = "SELECT orden FROM configbasica";
            $resr = mysqli_query($linkbd, $sqlr);
            $rowr = $resr instanceof \mysqli_result ? mysqli_fetch_array($resr) : null;
            
            $tipoEntidad = $rowr['orden'];

            if ($this->last_page_flag) {
                /* if($tipoEntidad == 'Mnpal'){ */
                    $this->setY(240);
                    $this->setX(70);
                    $this->SetFont('helvetica','B',6);
                    $this->SetFillColor(208,250,229);
                    $this->cell(70,4,'ORDENADOR DEL GASTO','LRTB',0,'C',1);
                    $this->ln();
                    $this->setX(70);
                    $this->SetFont('helvetica','B',6);
                    $this->SetFillColor(255,255,255);
                    $this->MultiCell(70,4,"NOMBRE: ".NOMBRE,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $this->ln();
                    $this->setX(70);
                    $this->SetFont('helvetica','B',6);
                    $this->SetFillColor(255,255,255);
                    $this->MultiCell(70,5,"CARGO: ".CARGO,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $this->ln();
                    $this->setX(70);
                    $this->SetFont('helvetica','',6);
                    $this->SetFillColor(255,255,255);
                    $this->cell(70,15,'','LRTB',0,'C',1);
                    $this->Image(App\Storage\Branding::path('imagenes/Firma_Fabian.png'), 70, 255, 70, 10, 'PNG');

                /* }else{
                    $this->setY(240);
                    $this->setX(30);
                    $this->SetFont('helvetica','B',6);
                    $this->SetFillColor(208,250,229);
                    $this->cell(70,4,'DATOS SOLICITANTE','LRTB',0,'C',1);
                    $this->setX(110);
                    $this->cell(70,4,'DATOS QUIEN RECIBE','LRTB',0,'C',1);
                    $this->ln();
                    $this->setX(30);
                    $this->SetFont('helvetica','B',6);
                    $this->SetFillColor(255,255,255);
                    $this->MultiCell(70,4,"NOMBRE: ".NOMBRE,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $this->setX(110);
                    $this->cell(70,4,'NOMBRE:','LRTB',0,'L',1);
                    $this->ln();
                    $this->setX(30);
                    $this->SetFont('helvetica','B',6);
                    $this->SetFillColor(255,255,255);
                    $this->MultiCell(70,8,"CARGO: ".CARGO,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $this->setX(110);
                    $this->cell(70,4,'CARGO: ','LRTB',0,'L',1);
                    $this->ln();
                    $this->setX(110);
                    $this->cell(70,4,'FECHA RECEPCIÓN: ','LRTB',0,'L',1);
                    $this->ln();
                    $this->setX(30);
                    $this->SetFont('helvetica','',6);
                    $this->SetFillColor(255,255,255);
                    $this->cell(70,15,'Firma','LRTB',0,'C',1);
                    $this->setX(110);
                    $this->cell(70,15,'Firma','LRTB',0,'C',1);
                } */
                
            } else {
            // ... footer for the normal page ...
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


            $sql_funcion = "SELECT id FROM ccpet_funciones WHERE nombre = 'Solicitud Cdp'";
            $row_funcion = ($legacyQueryResult = mysqli_query($linkbd, $sql_funcion)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $sql_auditoria = "SELECT usuario FROM ccpet_auditoria WHERE ccpet_funciones_id = $row_funcion[id] AND consecutivo = '$_POST[consecutivo]'";
            $row_auditoria = ($legacyQueryResult = mysqli_query($linkbd, $sql_auditoria)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            if ($row_auditoria["usuario"] != "") {
                $strUsuario = $row_auditoria["usuario"];
            } else {
                $sqlrcc="SELECT * FROM `usuarios` WHERE `cc_usu` = '$cedula'";
                $respcc=mysqli_query($linkbd, $sqlrcc);
                $rowcc=$respcc instanceof \mysqli_result ? mysqli_fetch_row($respcc) : null;
                $strUsuario = $rowcc[1];
            }

			$this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			//$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');//quitar
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');

            if($_POST["estado"]=="N"){
                $img_file = "assets/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
		}
	}


    $data = json_decode($_POST['data'],true);
    $vigenciasFuturas = json_decode($_POST['vigencias_futuras'],true);



    define("CONSECUTIVO", $_POST["consecutivo"]);
    define("FECHA", $_POST["fechaSolicitud"]);
    define("VENCIMIENTO", $_POST["fechaVencimiento"]);
    define("MOV","101");
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('SOLICITUD CDP');
    $pdf->SetSubject('SOLICITUD CDP');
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
    //version cuentas
    $solicitudCdpId = $_POST["id"];
    $sql_cuentas_fun = "SELECT cuenta, cpc, fuente, valor FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId AND indicador = ''";
    $row_cuentas_fun = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuentas_fun)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    $cuentasFun = $row_cuentas_fun;

    $sql_cuentas_inv = "SELECT s.indicador AS codIndicador,s.meta as codMeta, b.codigo AS bpin, s.fuente AS codFuente, s.cuenta, s.valor FROM plan_solicitud_cdp_det AS s LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id WHERE s.id_solicitud_cdp = $solicitudCdpId AND s.indicador != ''";
    $row_cuentas_inv = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuentas_inv)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    $cuentasInv = $row_cuentas_inv;

    $nombreArea = strtoupper($_POST["areaSolicitante"]);
    $codArea = $_POST["codArea"];
    $sql_cargo = "SELECT codcargo, nombrecargo FROM planaccargos WHERE codpadre = 1 AND dependencia = $codArea AND estado = 'S'";
    $row_cargo = ($legacyQueryResult = mysqli_query($linkbd, $sql_cargo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $cargo = $row_cargo["nombrecargo"] != "" ? $row_cargo["nombrecargo"] : "";
    $cargo = strtoupper($cargo);
    $codCargo = $row_cargo["codcargo"] != "" ? $row_cargo["codcargo"] : "";

    $sql_documento = "SELECT cedulanit FROM planestructura_terceros WHERE codcargo = '$codCargo' AND estado = 'S'";
    $row_documento = ($legacyQueryResult = mysqli_query($linkbd, $sql_documento)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $documento = $row_documento["cedulanit"] != "" ? $row_documento["cedulanit"] : "";

    $sql_nombre = "SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = '$documento'";
    $row_nombre = ($legacyQueryResult = mysqli_query($linkbd, $sql_nombre)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $nombre = preg_replace("/\s+/", " ", trim($row_nombre["nombre"]));
    $nombre = strtoupper($nombre);

    $sqlr = "SELECT tipo_entidad, orden FROM configbasica";
    $resr = mysqli_query($linkbd, $sqlr);
    $rowr = $resr instanceof \mysqli_result ? mysqli_fetch_array($resr) : null;
    $orden = $rowr['tipo_entidad'];
    if ($orden == 'RG') {
        $nombre = '';
        $cargo = 'SECRETARIO DE DESPACHO';
    }
    $tipoEntidad = $rowr['orden'];
    if($rowr['orden'] == 'Mnpal'){
        $sqlr = "SELECT * FROM planaccargos WHERE nombrecargo LIKE '%ALCALDE%' AND estado = 'S'";
        $resr = mysqli_query($linkbd, $sqlr);
        $rowr = $resr instanceof \mysqli_result ? mysqli_fetch_array($resr) : null;
        $codCargo = $rowr['codcargo'];
        $sql_documento = "SELECT cedulanit FROM planestructura_terceros WHERE codcargo = '$codCargo' AND estado = 'S'";
        $row_documento = ($legacyQueryResult = mysqli_query($linkbd, $sql_documento)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $documento = $row_documento["cedulanit"] != "" ? $row_documento["cedulanit"] : "";
        $sql_nombre = "SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = '$documento'";
        $row_nombre = ($legacyQueryResult = mysqli_query($linkbd, $sql_nombre)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nombre = preg_replace("/\s+/", " ", trim($row_nombre["nombre"]));
        $nombre = strtoupper($nombre);
        $cargo = $rowr['nombrecargo'] != "" ? $rowr['nombrecargo'] : "ALCALDE";
        $cargo = strtoupper($cargo);
        //$cargo = 'ALCALDE';
    }

    if($_POST["tipoPresupuesto"] == 1 && $tipoEntidad !=  'Mnpal'){
        define("NOMBRE",'');
        define("CARGO",'');
    }else{
        define("NOMBRE",$nombre);
        define("CARGO",$cargo);
    }


    $vigencia = DateTime::createFromFormat('Y-m-d', $_POST["fechaSolicitud"])->format('Y');
    $fechaSolicitud = DateTime::createFromFormat('Y-m-d', $_POST["fechaSolicitud"])->format('d-m-Y');
    $fechaVencimiento = DateTime::createFromFormat('Y-m-d', $_POST["fechaVencimiento"])->format('d-m-Y');
    $tipoPresupuesto = $_POST["tipoPresupuesto"];

    $areaSolicita = $tipoPresupuesto == 1 ? 'EL SECRETARIO DE DESPACHO' : $nombreArea;

    $fun = $inv = $fun_inv = $nombreGasto = $contrato = $acta = "";
    if ($tipoPresupuesto == 1) {
        $fun = "X";
        $sql_version = "SELECT MAX(version) AS version FROM cuentasccpet";
        $row_version = ($legacyQueryResult = mysqli_query($linkbd, $sql_version)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $version = $row_version["version"];

        $tipoGasto = $_POST["tipoGasto"];
        $sql_tipo_gasto = "SELECT nombre FROM cuentasccpet WHERE codigo = '$tipoGasto' AND nivel = 3 AND version = $version";
        $row_tipo_gasto = ($legacyQueryResult = mysqli_query($linkbd, $sql_tipo_gasto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nombreGasto = strtoupper($row_tipo_gasto["nombre"]);
    } else if ($tipoPresupuesto == 2) {
        $inv = "X";
        $codSector = $_POST["codSector"];
        $nomSector = strtoupper($_POST["nombreSector"]);
    } else {
        $fun_inv = "X";
    }

    $tipoDocumento = $_POST["tipoDocumento"];

    if ($tipoDocumento == 1) {
        $contrato = "X";
    } else {
        $acta = "X";
    }

    $sql_dependencia = "SELECT d.nombre AS nombre_dependencia FROM plan_solicitud_cdp_det AS s INNER JOIN pptoseccion_presupuestal AS d ON s.dependencia = d.id_seccion_presupuestal WHERE s.id_solicitud_cdp = '$_POST[id]' LIMIT 1";
    $row_dependencia = ($legacyQueryResult = mysqli_query($linkbd, $sql_dependencia)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $nomDependencia = $row_dependencia["nombre_dependencia"];

    $arrCodigoSectorial = [];
    $arrCodigoSectorialGasto = [];
    $sql = "SELECT co.codigo as codigo_sectorial, co.concepto as nombre_sectorial,
    ga.codigo as codigo_gasto, ga.concepto as nombre_gasto,
    det.id_detalle_sectorial as sectorial_detalle,det.id_sectorial_gasto as sectorial_gasto
    FROM plan_solicitud_cdp_det det
    LEFT JOIN ppto_codigos_sectoriales co ON det.id_detalle_sectorial = co.codigo
    LEFT JOIN cuipo_sec_prog_gastos ga ON det.id_sectorial_gasto = ga.codigo
    WHERE det.id_solicitud_cdp = '$_POST[id]'";
    if($codSector == 19){
        $arrRequest = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
        $arrCodigoSectorial = array_values(array_filter($arrRequest,fn($e) => $e['sectorial_detalle'] != 0));
        $arrCodigoSectorialGasto = array_values(array_filter($arrRequest,fn($e) => $e['sectorial_gasto'] != 0));
    }else if($codSector == 22){
        $arrCodigoSectorial = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    }

    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,10,"$areaSolicita \n SOLICITA","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(20,5,"CONSECUTIVO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,$_POST["consecutivo"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FECHA SOLICITUD:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$fechaSolicitud,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FECHA VENCIMIENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$fechaVencimiento,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,"VALOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(35,5,"$".number_format((float) ($_POST["valorTotal"] + $vigenciasFuturas["total"]), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,5,"INFORMACIÓN GENERAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->SetFont('Helvetica','',8);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(35,5,"PLAN DE COMPRAS:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$_POST["codPaa"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(50,5,"MODALIDAD DE CONTRATACIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(80,5,$_POST["modalidad"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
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
        $pdf->MultiCell(40,5,"CODIGO SECTOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,$codSector,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,5,"NOMBRE SECTOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(90,5,$nomSector,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    } else {

    }
    $pdf->ln();

    $pdf->MultiCell(50,5,"TIPO DE DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(45,5,"TIPO DE CONTRATO","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$contrato,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(45,5,"ACTO ADMINISTRATIVO","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,$acta,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    if ($tipoDocumento == 1) {
        $pdf->MultiCell(50,5,"TIPO DE CONTRATO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $tipoContrato = $_POST["tipoContrato"];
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
        $numeroActo = $_POST["numeroActo"];
        $fechaActo = $_POST["fechaActo"];
        $pdf->MultiCell(47.5,5,"NÚMERO DE ACTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(47.5,5,$numeroActo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(47.5,5,"FECHA DE ACTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(47.5,5,$fechaActo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    }
    $pdf->ln();
    $objeto = $_POST["objeto"];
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
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,5,"IMPUTACIÓN PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFont('Helvetica','',8);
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
    if (!empty($cuentasFun)) {
        $sql_version_cuentas = "SELECT MAX(version) AS version FROM cuentasccpet";
        $row_version_cuentas = ($legacyQueryResult = mysqli_query($linkbd, $sql_version_cuentas)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $versionCuentas = $row_version_cuentas["version"];

        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(208,250,229);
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
        $pdf->SetFillColor(245,245,245);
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
            $nombres [$fun["cuenta"]] = $nameCuenta;
            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$fun[fuente]'";
            $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomFuente = $row_fuentes["nombre"];
            $nombres[$fun["fuente"]] = $nomFuente;

            $pdf->SetFont('helvetica','',8);
            $pdf->SetFillColor(255,255,255);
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
            if ($getY > 190) {
                $pdf->AddPage();
            }
        }
    }

    if (!empty($cuentasInv)) {
        $pdf->SetFont('helvetica','B',8);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,5,"DISCRIMINACIÓN PRESUPUESTAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(20,10,"Sector","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Programa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"SubPrograma","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Producto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Indicador","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(10,10,"Meta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"BPIN","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"CCPET","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,10,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(245,245,245);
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

            $nombres[$bpin] = $nomBpin;
            $meta = $inv['codMeta'];
            $nombreMeta="";

            $sqlMeta = "SELECT det.nombre
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
            INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
            INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
            WHERE cab.vigencia = $vigencia AND pro.bpin = '$bpin' AND det.indicador = '$codIndicador'
            AND det.codigo = '$meta'";

            $requestMeta = ($legacyQueryResult = mysqli_query($linkbd, $sqlMeta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            if(!empty($requestMeta)){
                $nombreMeta = $requestMeta['nombre'];
                $nombres[$meta] = $nombreMeta;
            }

            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$inv[codFuente]'";
            $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomFuente = $row_fuentes["nombre"];
            $nombres[$inv["codFuente"]] = $nomFuente;

            $pdf->SetFont('helvetica','',8);
            $pdf->SetFillColor(255,255,255);
            $pdf->MultiCell(20,18,"$codSector - $nomSector","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$codPrograma - $nomPrograma","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$codSubPrograma - $nomSubPrograma","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$codProducto - $nomProducto","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$inv[codIndicador] - $nomIndicador","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(10,18,"$meta - $nombreMeta","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$inv[bpin] - $nomBpin","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$inv[codFuente] - $nomFuente","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFont('helvetica','',6);
            $pdf->MultiCell(20,18,$inv["cuenta"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,18,"$".number_format((float) ($inv["valor"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();
            $fill = !$fill;

            $getY = $pdf->getY();
            if ($getY > 190) {
                $pdf->AddPage();
            }
        }
    }
    $pdf->ln(5);
    $pdf->SetFont('helvetica','',7);
    $sqlr="SELECT formato_rubro FROM configbasica WHERE estado='S'";
    $resultr=mysqli_query($linkbd,$sqlr);
    $rowr=$resultr instanceof \mysqli_result ? mysqli_fetch_assoc($resultr) : null;
    $formato_rubro=$rowr["formato_rubro"];

    $rubroAcumulado = [];
    foreach ($data as $d) {
        $rubroActual = [];
        $nombreRubro = '';
        if ($d["codIndicador"] == "") {
            $armadoNumero = "$d[cuenta]-$d[codFuente]";
            $nombreRubro = $nombres[$d['cuenta']]." - ". $d['codFuente']. " " .$nombres[$d['codFuente']];
        } else  if ($d["codIndicador"] != ""){
            $codMeta = $d['codMeta'];
            $codIndicador = $d["codIndicador"];
            if($formato_rubro == 2){
                $armadoNumero = "$codIndicador-$d[bpin]-$d[codFuente]-".$d['codDependencia']."-".$d['vigenciaGasto']."-".$d['medioPago'];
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
                
                if($codMeta!=""){
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$codMeta-$d[codFuente]";
                    $nombreRubro = "Proyecto: ".$nombres[$d['bpin']]."- Meta: ".$nombres[$codMeta]."-".$d['codFuente']." ".$nombres[$d['codFuente']];
                }else{
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[codFuente]";
                    $nombreRubro = $nombres[$d['bpin']]." - ".$d['codFuente']." ".$nombres[$d['codFuente']];
                }
            }
        }
        array_push($rubroActual, $armadoNumero);
        array_push($rubroActual, $nombreRubro);
        array_push($rubroActual, $d["valor"]);

        array_push($rubroAcumulado, $rubroActual);     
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
        $valorTotal = $valor['total'];

        $pdf->MultiCell(65,10,$armadoNumero,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(100,10,$nombreRubro,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,10,"$".number_format((float) ($valorTotal ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $getY = $pdf->getY();
        if ($getY > 190) {
            $pdf->AddPage();
        }
    }

    $pdf->MultiCell(165,5,"VALOR TOTAL:","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"$".number_format((float) ($_POST["valorTotal"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();
    $pdf->ln();

    foreach ($arrCodigoSectorial as $d) {

        $pdf->MultiCell(50,5,"CÓDIGO DETALLE SECTORIAL:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,$d['codigo_sectorial'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,"NOMBRE:","LBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(90,5,$d['nombre_sectorial'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $getY = $pdf->getY();
        if ($getY > 190) {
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
        if ($getY > 190) {
            $pdf->AddPage();
        }
    }

    if($vigenciasFuturas["total"] > 0){
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,5,"Vigencias futuras","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->MultiCell(30,5,"Numero de acuerdo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(160,5,$vigenciasFuturas["numero"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(30,5,"Objeto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(160,5,$vigenciasFuturas["objeto"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(30,5,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFont('helvetica','',9);
        $pdf->SetFillColor(255,255,255);
        $pdf->MultiCell(160,5,"$".number_format((float) ($vigenciasFuturas["total"] ?? 0),2),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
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
            $pdf->MultiCell(38,$h,"$".number_format((float) ($det["valor"] ?? 0),2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $getY = $pdf->getY();
            if ($getY > 190) {
                $pdf->AddPage();
            }
        }
    }

    $pdf->ln();
    $pdf->ln();


    $pdf->Output('solicitud_cdp'.'.pdf', 'I');
?>
