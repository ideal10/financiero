<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>

<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function buscaop(e) {
			if (document.form2.orden.value != "") {
				document.form2.bop.value = '1';
				document.form2.submit();
			}
		}

		function guardar() {
			if (document.form2.fecha.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function calcularpago() {
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;
		}

		function pdf() {
			document.form2.action = "pdfegresonomina.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.egreso.value = parseFloat(document.form2.egreso.value) + 1;
				document.form2.action = "cont-pagonominaver-reflejar.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.egreso.value = document.form2.egreso.value - 1;
				document.form2.action = "cont-pagonominaver-reflejar.php";
				document.form2.submit();
			}
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.egreso.value;
			document.form2.action = "cont-pagonominaver-reflejar.php";
			document.form2.submit();
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}
	</script>
	<?php
	function buscapptovarnom_bleidy($codigo, $tipo, $vigencia, $cc)
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$co = 0;
		if ($tipo == 'N') {
			$sqlr = "SELECT DISTINCT T1.concepto FROM humvariables_det T1,humvariables T2 WHERE T1.codigo='$codigo' AND T1.codigo=T2.codigo AND T2.estado='S' AND T1.vigencia='$vigencia'";
		}
		if ($tipo == 'F' || $tipo == 'SR' || $tipo == 'SE' || $tipo == 'PR' || $tipo == 'PE') {
			$sqlr = "SELECT DISTINCT T1.concepto FROM humparafiscales_det T1 ,humparafiscales T2 WHERE T1.codigo='$codigo' AND T1.codigo=T2.codigo AND T1.estado='S' AND T1.vigencia='$vigencia' AND T1.cc = $cc";
		}
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$valor = $r[0];
		}
		return $valor;
	}

	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-buscapagonomina-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<?php
	$sqlr = "SELECT * FROM admbloqueoanio";
	$res = mysqli_query($linkbd, $sqlr);
	$_POST['anio'] = [];
	$_POST['bloqueo'] = [];
	while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$_POST['anio'][] = $row[0];
		$_POST['bloqueo'][] = $row[1];
	}
	$vigencia = date('Y');
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;
	$sqlr = "SELECT * FROM cuentapagar WHERE estado='S'";
	$res = mysqli_query($linkbd, $sqlr);
	while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$_POST['cuentapagar'] = $row[1];
	}
	$sqlr = "SELECT sueldo, cajacompensacion,icbf,sena,iti,esap,arp,salud_empleador,salud_empleado,pension_empleador,pension_empleado, sub_alimentacion,aux_transporte FROM humparametrosliquida";
	$resp = mysqli_query($linkbd, $sqlr);
	while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
		/*$_POST[salmin]='01';
				$_POST[cajacomp]=$row[1];
				$_POST[icbf]=$row[2];
				$_POST[sena]=$row[3];
				$_POST[iti]=$row[4];
				$_POST[esap]=$row[5];
				$_POST[arp]=$row[6];
				$_POST[salud_empleador]=$row[7];
				$_POST[salud_empleado]=$row[8];
				$_POST[pension_empleador]=$row[9];
				$_POST[pension_empleado]=$row[10];
				$_POST[auxtran]=$row[12];
				$_POST[auxalim]=$row[11];*/
		$_POST['salmin'] = '01';
		$_POST['cajacomp'] = '01';
		$_POST['icbf'] = '02';
		$_POST['sena'] = '03';
		$_POST['iti'] = '04';
		$_POST['esap'] = '05';
		$_POST['arp'] = '06';
		$_POST['salud_empleador'] = '07';
		$_POST['salud_empleado'] = '08';
		$_POST['pension_empleador'] = '09';
		$_POST['pension_empleado'] = '10';
		$_POST['auxtran'] = $row[12];
		$_POST['auxalim'] = $row[11];
	}
	if ($_POST['oculto'] == '2') {
		$anioact = explode("/", $_POST['fecha']);
		$_POST['anioact'] = $anioact[2];
		for ($x = 0; $x < count((array) $_POST['anio']); $x++) {
			if ($_POST['anioact'] == $_POST['anio'][$x]) {
				if ($_POST['bloqueo'][$x] == 'S') {
					$bloquear = "S";
				} else {
					$bloquear = "N";
				}
			}
		}
		if ($bloquear == "N") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$sqlr = "select count(*) from tesoegresosnomina where id_egreso='$_POST[egreso]' and estado ='S'";
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			//***********crear el contabilidad
			$ideg = $_POST['egreso'];
			$sqlr = "delete from comprobante_cab where numerotipo=$ideg and tipo_comp=17";
			mysqli_query($linkbd, $sqlr);
			$sqlr = "delete from comprobante_det where id_comp='17 $ideg' ";
			mysqli_query($linkbd, $sqlr);
			//************CREACION DEL COMPROBANTE CONTABLE ************************
			$sqlr = "select count(*) from tesoegresosnomina where id_egreso=$_POST[egreso] and estado ='S'";

			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$nreg = $row[0];
			if ($nreg >= 0) {
				$sqlr = "insert into tesoegresosnomina_cheque (id_cheque,id_egreso,estado,motivo) values ('$_POST[ncheque]',$ideg,'S','')";
				mysqli_query($linkbd, $sqlr);
				//$sqlr="delete from pptorecibopagoegresoppto where idrecibo=$ideg and vigencia='$vigusu'";	 
				//***********crear el contabilidad
				$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values 		($ideg,17,'$fechaf','$_POST[concepto]','0','$_POST[valpalgar]','$_POST[valpalgar]','0','$_POST[estadoc]')";
				mysqli_query($linkbd, $sqlr);
				$idcomp = mysqli_insert_id($linkbd);
				for ($y = 0; $y < count((array) $_POST['tedet']); $y++) {
					switch ($_POST['tedet'][$y]) {
						case '':
							break;
						case 'SR':	//**** Tipo SR: Pago Salud Empresa ****
							{
								$concepto = buscapptovarnom_bleidy($_POST['salud_empleador'], $_POST['tedet'][$y], '2020', $_POST['deccs'][$y]);
								$cuentas = concepto_cuentasn($concepto, 'H', 2, $_POST['deccs'][$y], $_POST['fechafl']);
								$tam = count($cuentas);
								for ($zt = 0; $zt < $tam; $zt++) {
									$ctacont = $cuentas[$zt][0];
									$ncppto = buscacuentapres($_POST['decuentas'][$y], 2);
									if ('S' == $cuentas[$zt][3]) {
										$debito = $valorlibranza;
										$credito = 0;
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) values ('17 $ideg','$ctacont','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Salud Empleador $ncppto',''," . $_POST['devalores'][$y] . ",'0','1','$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
									if ('S' == $cuentas[$zt][2]) {
										$valorp = $_POST['devalores'][$y];
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Banco Salud Empleador','$_POST[cheque]  $_POST[ntransfe]','0','$valorp','1', '$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
								}
								$sqlr = "update `humnomina_saludpension` set estado='P' WHERE id='" . $_POST['idedescuento'][$y] . "' and id_nom='$_POST[orden]'";
							}
							break;
						case 'SE':	//**** Tipo SE: Pago Salud Empleado ****
							{
								$concepto = buscapptovarnom_bleidy($_POST['salud_empleado'], $_POST['tedet'][$y], '2020', $_POST['deccs'][$y]);
								$ccosto = $_POST['deccs'][$y];
								$sqlr = "SELECT * FROM conceptoscontables_det WHERE codigo='$concepto' AND modulo='2' AND cc='$ccosto' and tipo='H' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE fechainicial <= '$_POST[fechafl]' AND modulo='2' AND tipo='H' AND CC='$ccosto' AND codigo='$concepto')";
								$respc = mysqli_query($linkbd, $sqlr);
								while ($rowr = $respc instanceof \mysqli_result ? mysqli_fetch_row($respc) : null) {
									$ctacont = $rowr[4];
									$ncppto = buscacuentapres($_POST['decuentas'][$y], 2);
									if ('S' == $rowr[7]) {
										$debito = $valorlibranza;
										$credito = 0;
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) values ('17 $ideg','$rowr[4]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Salud Empleado','','" . $_POST['devalores'][$y] . "','0','1','$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
									if ('S' == $rowr[6]) {
										$valorp = $_POST['devalores'][$y];
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Banco Salud Empleado','$_POST[cheque] $_POST[ntransfe]','0','$valorp','1','$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
								}
								$sqlr = "update humnomina_saludpension set estado='P' WHERE id='" . $_POST['idedescuento'][$y] . "' and id_nom='$_POST[orden]'";
							}
							break;
						case 'PE':	//**** Tipo PE: Pago Pension Empleado ****
							{
								$concepto = buscapptovarnom_bleidy($_POST['pension_empleado'], $_POST['tedet'][$y], '2020', $_POST['deccs'][$y]);
								$ccosto = $_POST['deccs'][$y];
								$sqlr = "SELECT * FROM conceptoscontables_det WHERE codigo='$concepto' AND modulo='2' AND cc='$ccosto' AND tipo='H' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE fechainicial <= '$_POST[fechafl]' AND modulo='2' AND tipo='H' AND CC='$ccosto' AND codigo='$concepto')";
								$respc = mysqli_query($linkbd, $sqlr);
								while ($rowr = $respc instanceof \mysqli_result ? mysqli_fetch_row($respc) : null) {
									$ctacont = $rowr[4];
									//$ncppto=buscacuentapres($_POST[decuentas][$y],2);
									if ('S' == $rowr[7]) {
										$debito = $valorlibranza;
										$credito = 0;
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('17 $ideg','$rowr[4]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Pension Empleado',''," . $_POST['devalores'][$y] . ",'0','1' ,'$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
									if ('S' == $rowr[6]) {
										$valorp = $_POST['devalores'][$y];
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Banco Pension Empleado','$_POST[cheque]  $_POST[ntransfe]','0','$valorp','1','$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
								}
								$sqlr = "update `humnomina_saludpension` set estado='P' WHERE id='" . $_POST['idedescuento'][$y] . "' and id_nom='$_POST[orden]'";
							}
							break;
						case 'PR':	//**** Tipo PR: Pago Pension Empresa ****
							{
								$concepto = buscapptovarnom_bleidy($_POST['pension_empleador'], $_POST['tedet'][$y], '2020', $_POST['deccs'][$y]);
								$cuentas = concepto_cuentasn($concepto, 'H', 2, $_POST['deccs'][$y], $_POST['fechafl']);
								$tam = count($cuentas);
								for ($zt = 0; $zt < $tam; $zt++) {
									$ctacont = $cuentas[$zt][0];
									$ncppto = buscacuentapres($_POST['decuentas'][$y], 2);
									if ('S' == $cuentas[$zt][3]) {
										$debito = $valorlibranza;
										$credito = 0;
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('17 $ideg','$ctacont','$_POST[tercero]' ,'" . $_POST['deccs'][$y] . "' , 'Pago Pension Empleador" . $ncppto . "',''," . $_POST['devalores'][$y] . ",0,'1' ,'$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
									if ('S' == $cuentas[$zt][2]) {
										$valorp = $_POST['devalores'][$y];
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]' ,'" . $_POST['deccs'][$y] . "' , 'Pago Banco Pension Empleador','$_POST[cheque]  $_POST[ntransfe]',0,'$valorp','1' ,'$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
								}
								$sqlr = "update `humnomina_saludpension` set estado='P' WHERE id='" . $_POST['idedescuento'][$y] . "' and id_nom='$_POST[orden]'";
							}
							break;
						case 'F':	//**** Tipo F: Pago Parafiscales ****
							{
								$concepto = $_POST['ttipo'][$y];
								$cuentas = concepto_cuentasn($concepto, 'H', 2, $_POST['deccs'][$y], $_POST['fechafl']);
								$tam = count($cuentas);
								for ($zt = 0; $zt < $tam; $zt++) {
									$ctacont = $cuentas[$zt][0];
									$ncppto = buscacuentapres($_POST['derecursos'][$y], 2);
									if ('S' == $cuentas[$zt][3]) {
										$debito = $valorlibranza;
										$credito = 0;
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) values ('17 $ideg','$ctacont','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago parafiscales $ncppto','','" . $_POST['devalores'][$y] . "',0,'1','$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
									if ('S' == $cuentas[$zt][2]) {
										$valorp = $_POST['devalores'][$y];
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Banco $ncppto','$_POST[cheque]  $_POST[ntransfe]',0,'$valorp','1','$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
								}
								$sqlr = "update `humnomina_saludpension` set estado='P' WHERE id='" . $_POST['idedescuento'][$y] . "' and id_nom='$_POST[orden]'";
							}
							break;
						case 'DS':	//***+ Tipo D: Pago Descuentos Empleado ****
							{
								$sqlr = "SELECT id_retencion FROM humretenempleados WHERE id='" . $_POST['idedescuento'][$y] . "'";
								$respr = mysqli_query($linkbd, $sqlr);
								$rret = $respr instanceof \mysqli_result ? mysqli_fetch_row($respr) : null;
								$sq = "select fechainicial from humvariablesretenciones_det where codigo='$rret[0]' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr = "SELECT DISTINCT * FROM humvariablesretenciones T1,humvariablesretenciones_det T2 WHERE T1.codigo='$rret[0]' AND T1.codigo=T2.codigo AND T2.fechainicial='$_POST[fechacausa]'";
								$respr = mysqli_query($linkbd, $sqlr);
								while ($rowr = $respr instanceof \mysqli_result ? mysqli_fetch_row($respr) : null) {
									$ctacont = $rowr[8];
									$ncppto = buscacuentapres($_POST['derecursos'][$y], 2);
									if ('S' == $rowr[10]) {
										$debito = $valorlibranza;
										$credito = 0;
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('17 $ideg','$rowr[8]','$_POST[tercero]' ,'" . $_POST['deccs'][$y] . "' , 'Pago $ncppto',''," . $_POST['devalores'][$y] . ",0,'1' ,'$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
									if ('S' == $rowr[9]) {
										$valorp = $_POST['devalores'][$y];
										$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]' ,'" . $_POST['deccs'][$y] . "' , 'Pago Banco $ncppto','$_POST[cheque]  $_POST[ntransfe]',0,'$valorp','1' ,'$vigusu')";
										mysqli_query($linkbd, $sqlr);
									}
								}
								$sqlr = "update humnominaretenemp set estado='P' WHERE id='" . $_POST['decuentas'][$y] . "' and id_nom='$_POST[orden]'";
								$respr = mysqli_query($linkbd, $sqlr);
							}
							break;
						default:	//**** Tipo : Pago Salarios y otros pagos ****
							{
								//*** BUSCAR NOMINA
								$vnom = 0;
								$vauxali = 0;
								$vauxtra = 0;
								$sqlrnom = "SELECT auxalim, auxtran FROM humnomina_det WHERE id_nom='$_POST[orden]' AND cedulanit='" . $_POST['decuentas'][$y] . "' AND tipopago='" . $_POST['tedet'][$y] . "'";
								$resn = mysqli_query($linkbd, $sqlrnom);
								while ($rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null) {
									$vauxali = $rown[0];
									$vauxtra = $rown[1];
								}
								$vnom = $_POST['devalores'][$y];
								if (\App\LegacyNumber::of($vnom) > 0) {
									$concepto = buscapptovarnom($_POST['tedet'][$y], 'N', $vigusu);
									$ccosto = $_POST['deccs'][$y];
									$sqlrdes = "SELECT nombre FROM humvariables WHERE estado='S' AND codigo='" . $_POST['tedet'][$y] . "'";
									$resdes = mysqli_query($linkbd, $sqlrdes);
									$rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_row($resdes) : null;
									$sqlr = "SELECT * FROM conceptoscontables_det WHERE codigo='$concepto' AND modulo='2' AND cc='$ccosto' AND tipo='H' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE fechainicial <= '$_POST[fechafl]' AND modulo='2' AND tipo='H' AND CC='$ccosto' AND codigo='$concepto')";
									$resc = mysqli_query($linkbd, $sqlr);
									while ($rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null) {
										if ($rowc[3] == 'N') {
											if ($rowc[7] == 'S') {
												$ncppto = buscacuentapres($_POST['decuentas'][$y], 2);
												$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito, estado, vigencia) values ('17 $ideg','$rowc[4]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago $rowdes[0] $ncppto','','$vnom','0','1' ,'$vigusu')";
												mysqli_query($linkbd, $sqlr);
												//***************************
												if ($rowc[3] == 'N') {
													$valorp = $_POST['devalores'][$y];
													//***buscar retenciones
													//INCLUYE EL CHEQUE
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) values ('17 $ideg','$_POST[banco]','$_POST[tercero]','" . $_POST['deccs'][$y] . "','Pago Banco $rowdes[0] $ncppto', '$_POST[cheque]  $_POST[ntransfe]','0','$vnom','1' ,'$vigusu')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
								}
							}
					}
				}
				echo "<script>despliegamodalm('visible','2','Se ha almacenado el Egreso con Exito ');</script>";
			} else {
				echo "<script>despliegamodalm('visible','2','No se puede almacenar, ya existe un egreso para esta orden');</script>";
			}
		} else {
			echo "<script>despliegamodalm('visible','2','No se puede reflejar por Cierre de A�o');</script>";
		}
	} //************ FIN DE IF OCULTO************
	//*********** cuenta origen va al credito y la destino al debito
	if ($_GET['idegre'] != "") {
		echo "<script>document.getElementById('codrec').value=$_GET[idegre];</script>";
	}
	if (!$_POST['oculto']) {
		$sqlr = "select *from cuentapagar where estado='S' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentapagar'] = $row[1];
		}
		$sqlr = "select * from tesoegresosnomina ORDER BY id_EGRESO DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['maximo'] = $r[0];
		if ($_POST['codrec'] != "" || $_GET['idegre'] != "") {
			if ($_POST['codrec'] != "") {
				$sqlr = "select * from tesoegresosnomina where id_EGRESO='$_POST[codrec]'";
			} else {
				$sqlr = "select * from tesoegresosnomina where id_EGRESO='$_GET[idegre]'";
			}
		} else {
			$sqlr = "select * from tesoegresosnomina ORDER BY id_EGRESO DESC";
		}
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['ncomp'] = $r[0];
		$_POST['egreso'] = $r[0];
		$check1 = "checked";
	}
	$_POST['vigencia'] = $vigusu;
	if ($_POST['oculto'] == '1' || !$_POST['oculto']) {
		$sqlr = "select * from tesoegresosnomina where id_egreso=$_POST[egreso]";
		$res = mysqli_query($linkbd, $sqlr);
		$consec = 0;
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$consec = $r[0];
			$_POST['orden'] = $r[2];
			$_POST['estado'] = $r[13];
			if ($r[13] == 'S') {
				$_POST['estadoc'] = 1;
			}
			if ($r[13] == 'N') {
				$_POST['estadoc'] = 0;
			}
			$_POST['tipop'] = $r[14];
			$_POST['banco'] = $r[9];
			$_POST['ncheque'] = $r[10];
			$_POST['cb'] = $r[12];
			$_POST['transferencia'] = $r[12];
			$_POST['ntransfe'] = $r[10];
			$_POST['fecha'] = $r[3];
			$_POST['fechafi'] = $r[3];
			$_POST['fechafl'] = $r[3];
			$_POST['vigencia'] = $r[4];
		}
		preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
		$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
		$_POST['fecha'] = $fechaf;
		$_POST['egreso'] = $consec;
	}
	switch ($_POST['tabgroup1']) {
		case 1:
			$check1 = 'checked';
			break;
		case 2:
			$check2 = 'checked';
			break;
		case 3:
			$check3 = 'checked';
	}
	?>
	<form name="form2" method="post" action="">
		<input type="hidden" name="anio[]" id="anio[]" value="<?php echo $_POST['anio'] ?>" />
		<input type="hidden" name="anioact" id="anioact" value="<?php echo $_POST['anioact'] ?>" />
		<input type="hidden" name="bloqueo[]" id="bloqueo[]" value="<?php echo $_POST['bloqueo'] ?>" />
		<input type="hidden" id="cajacomp" name="cajacomp" value="<?php echo $_POST['cajacomp'] ?>" />
		<input type="hidden" id="codrec" name="codrec" value="<?php echo $_POST['codrec'] ?>" />
		<input type="hidden" id="icbf" name="icbf" value="<?php echo $_POST['icbf'] ?>" />
		<input type="hidden" id="sena" name="sena" value="<?php echo $_POST['sena'] ?>" />
		<input type="hidden" id="esap" name="esap" value="<?php echo $_POST['esap'] ?>" />
		<input type="hidden" id="iti" name="iti" value="<?php echo $_POST['iti'] ?>" />
		<input type="hidden" id="arp" name="arp" value="<?php echo $_POST['arp'] ?>" />
		<input type="hidden" id="salud_empleador" name="salud_empleador" value="<?php echo $_POST['salud_empleador'] ?>" />
		<input type="hidden" id="salud_empleado" name="salud_empleado" value="<?php echo $_POST['salud_empleado'] ?>" />
		<input type="hidden" id="transp" name="transp" value="<?php echo $_POST['transp'] ?>" />
		<input type="hidden" id="pension_empleador" name="pension_empleador" value="<?php echo $_POST['pension_empleador'] ?>" />
		<input type="hidden" id="pension_empleado" name="pension_empleado" value="<?php echo $_POST['pension_empleado'] ?>" />
		<input type="hidden" id="salmin" name="salmin" value="<?php echo $_POST['salmin'] ?>" />
		<input type="hidden" id="auxalim" name="auxalim" value="<?php echo $_POST['auxalim'] ?>" />
		<input type="hidden" id="auxtran" name="auxtran" value="<?php echo $_POST['auxtran'] ?>" />
		<?php
		if ($_POST['orden'] != '') {
			//*** busca detalle cdp
			$sqlr = "select *from tesoegresosnomina where id_egreso=$_POST[ncomp] ";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			$_POST['concepto'] = $row[8];
			$_POST['tercero'] = $row[11];
			$_POST['ntercero'] = buscatercero($_POST['tercero']);
			$_POST['valororden'] = $row[7];
			$_POST['retenciones'] = 0;
			$_POST['totaldes'] = number_format((float) ($_POST['retenciones'] ?? 0), 2);
			$_POST['valorpagar'] = \App\LegacyNumber::of($_POST['valororden']) - \App\LegacyNumber::of($_POST['retenciones']);
			$_POST['valpalgar'] = \App\LegacyNumber::of($_POST['valororden']) - \App\LegacyNumber::of($_POST['retenciones']);
			$_POST['bop'] = "";
		} else {
			$_POST['cdp'] = "";
			$_POST['detallecdp'] = "";
			$_POST['tercero'] = "";
			$_POST['ntercero'] = "";
			$_POST['bop'] = "";
		}
		?>
		<input type="hidden" id="valpalgar" name="valpalgar" value="<?php echo $_POST['valpalgar'] ?>">
		<table class="inicio" align="center">
			<tr>
				<td colspan="8" class="titulos">Comprobante de Egreso Nomina</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='cont-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:3.5cm;" class="saludo1">No Egreso:</td>
				<td style="width:10%;">
					<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input name="cuentapagar" type="hidden" value="<?php echo $_POST['cuentapagar'] ?>">
					<input name="egreso" type="text" value="<?php echo $_POST['egreso'] ?>" style="width:50%" onKeyUp="return tabular(event,this)" onBlur="validar2()">
					<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
					<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="a" name="atras">
					<input type="hidden" value="s" name="siguiente">
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
				</td>
				<td style="width:2.5cm;" class="saludo1">Fecha: </td>
				<td style="width:10%;"><input id="fc_1198971545" name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" style="width:100%;" onKeyUp="return tabular(event,this)" readonly></td>
				<input type="hidden" name="fechafi" id="fechafi" value="<?php echo $_POST['fechafi']; ?>" />
				<td style="width:3.5cm;" class="saludo1">Forma de Pago:</td>
				<td style="width:10%;">
					<select name="tipop" onChange="validar();"="return tabular(event,this)" style="width:100%">
						<?php
						if ($_POST['tipop'] == 'cheque') {
							echo '<option value="cheque" selected>Cheque</option>';
						} else {
							echo '<option value="transferencia" selected>Transferencia</option>';
						}
						?>
					</select>
				</td>
				<input type="hidden" name="fechafl" id="fechafl" value="<?php echo $_POST['fechafl'] ?>" />
				<td style="width:3.5cm;" class="saludo1">Estado:</td>
				<td style="width:15%;">
					<?php
					if ($_POST['estado'] == "S") {
						$valuees = "ACTIVO";
						$stylest = "width:68%; background-color:#0CD02A; color:white; text-align:center;";
					} else if ($_POST['estado'] == "N") {
						$valuees = "ANULADO";
						$stylest = "width:68%; background-color:#FF0000; color:white; text-align:center;";
					} else if ($_POST['estado'] == "P") {
						$valuees = "PAGO";
						$stylest = "width:68%; background-color:#00472D; color:white; text-align:center;";
					}
					echo "<input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";
					?>
					<input name="estadoc" type="hidden" value="<?php echo $_POST['estadoc'] ?>" size="5" readonly>
					<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" size="4" readonly>
				</td>
			</tr>
			<tr>
				<td style="width:3.5cm" class="saludo1">No Orden Pago:</td>
				<td style="width:10%"><input name="orden" type="text" value="<?php echo $_POST['orden'] ?>" style="width:62%" onKeyUp="return tabular(event,this)" onBlur="buscaop(event)" readonly></td>
				<input type="hidden" value="0" name="bop">
				<td class="saludo1">Tercero:</td>
				<td><input id="tercero" type="text" name="tercero" style="width:100%" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" readonly></td>
				<td colspan="4"><input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Concepto:</td>
				<td colspan="7"><input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" readonly></td>
			</tr>
			<?php
			if ($_POST['tipop'] == 'cheque') //**** if del cheques 
			{
				echo "
							<tr>
								<td class='saludo1'>Cuenta Bancaria:</td>
								<td colspan='5'>
									<select id='banco' name='banco' onChange='validar()' onKeyUp='return tabular(event,this)'>";
				$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S'  and tesobancosctas.tipo='Corriente'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					if ($row[1] == $_POST['banco']) {
						echo "<option value=$row[1] SELECTED>$row[2] - Cuenta $row[3] - $row[4]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
						$_POST['tcta'] = $row[3];
					}
				}
				echo "
									</select>
									<input type='hidden' name='tcta' value='$_POST[tcta]'/>
									<input type='hidden' name='cb' value='$_POST[cb]'/>
									<input type='hidden' name='ter' id='ter' value='$_POST[ter]' >
									<input type='hidden' name='nbanco' id='nbanco' value='$_POST[nbanco]' size='50' readonly/>
								</td>
								<td class='saludo1'>Cheque:</td>
								<td><input type='text' name='ncheque' id='ncheque' value='$_POST[ncheque]' size='20' readonly/></td>
							</tr>";
			}
			if ($_POST['tipop'] == 'transferencia') //**** if del transferencias
			{
				echo "
							<tr>
								<td class='saludo1'>Cuenta Bancaria:</td>
								<td colspan='3'>
									<select id='banco' name='banco' onChange='validar()' onKeyUp='return tabular(event,this)'>";
				$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo, terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					if ($row[1] == $_POST['banco']) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3] - $row[4]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
						$_POST['tcta'] = $row[3];
					}
				}
				echo "
								</select>
									<input type='hidden' name='tcta' value='$_POST[tcta]'/>
									<input type='hidden 'name='cb' value='$_POST[cb]'/>
									<input type='hidden' id='ter' name='ter' value='$_POST[ter]'/>
									<input type='hidden' id='nbanco' name='nbanco' value='$_POST[nbanco]'/>
								</td>
								<td class='saludo1'>No Transferencia:</td>
								<td><input type='text' id='ntransfe' name='ntransfe' value='$_POST[ntransfe]' style='width:100%' readonly/></td>
							</tr>";
			}
			?>
			<tr>
				<td class="saludo1">Valor Orden:</td>
				<td><input type="text" name="valororden" id="valororden" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['valororden'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" readonly /></td>
				<td class="saludo1">Retenciones:</td>
				<td><input name="retenciones" type="text" id="retenciones" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['retenciones'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" readonly /></td>
				<td class="saludo1">Valor a Pagar:</td>
				<td><input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['valorpagar'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" readonly /></td>
				<input type="hidden" name="oculto" value="1" />
			</tr>
		</table>
		<div class="subpantallac4" style="width:100%; height:55%">
			<table class="inicio">
				<tr>
					<td colspan="7" class="titulos">Detalle Egreso Nomina</td>
				</tr>
				<tr class="titulos2">
					<td>No</td>
					<td>Nit</td>
					<td>Tercero</td>
					<td>Detalle</td>
					<td>CC</td>
					<td>Cta Presupuestal</td>
					<td>Valor</td>
				</tr>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dccs'][$posi]);
					unset($_POST['dvalores'][$posi]);
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dccs'][] = $_POST['cc'];
					$_POST['agregadet'] = '0';
					echo "
		 						<script>
									document.form2.banco.value='';
									document.form2.nbanco.value='';
									document.form2.banco2.value='';
									document.form2.nbanco2.value='';
									document.form2.cb.value='';
									document.form2.cb2.value=';
									document.form2.valor.value='';	
									document.form2.numero.value='';	
									document.form2.agregadet.value='0';				
									document.form2.numero.select();
									document.form2.numero.focus();	
		 						</script>";
				}
				$_POST['totalc'] = 0;
				$sqlrul = "SELECT * FROM tesoegresosnomina_det WHERE id_egreso='$_POST[egreso]' AND estado='S' AND (tipo='F' OR tipo='DS')";
				$respul = mysqli_query($linkbd, $sqlrul);
				if (($respul instanceof \mysqli_result ? mysqli_num_rows($respul) : null) > 0) {
					$sqlr = "SELECT * FROM tesoegresosnomina_det WHERE id_egreso='$_POST[egreso]' AND estado='S'";
				} else {
					$sqlr = "SELECT id_det,id_egreso,id_orden,tipo,tercero,ntercero_det,cuentap,cc,SUM(valor),estado,ndes,valordevengado FROM tesoegresosnomina_det WHERE id_egreso='$_POST[egreso]' AND estado='S' GROUP BY tipo ";
				}
				$dcuentas[] = [];
				$dncuentas[] = [];
				$resp2 = mysqli_query($linkbd, $sqlr);
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
					$vauxali = $vauxtra = 0;
					if ($row2[3] == '01') {
						$sqlrnom = "SELECT auxalim, auxtran FROM humnomina_det WHERE id_nom='$_POST[orden]' AND cedulanit='$row2[4]' AND tipopago='01'";
						$resn = mysqli_query($linkbd, $sqlrnom);
						$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
						$vauxali = $rown[0];
						$vauxtra = $rown[1];
						$valorneto = $row2[8] - $vauxali - $vauxtra;
					} else {
						$valorneto = $row2[8];
					}
					$nombre = buscacuentapres($row2[6], 2);
					$tercero = buscatercero($row2[4]);

					if ($row2[10] == '') {
						switch ($row2[3]) {
							case 'SR':
								$nomdetalle = 'Pago Salud Empresa';
								break;
							case 'SE':
								$nomdetalle = 'Pago Salud Empleado';
								break;
							case 'PR':
								$nomdetalle = 'Pago Pension Empresa';
								break;
							case 'PE':
								$nomdetalle = 'Pago Pension Empleado';
								break;
							default:
								$sqlrdes = "SELECT nombre FROM humvariables WHERE estado='S' AND codigo='$row2[3]'";
								$resdes = mysqli_query($linkbd, $sqlrdes);
								$rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_row($resdes) : null;
								$nomdetalle = $rowdes[0];
						}
					} else {
						$sqlrdes = "SELECT nombre FROM humparafiscales WHERE estado='S' AND codigo='$row2[10]'";
						$resdes = mysqli_query($linkbd, $sqlrdes);
						$rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_row($resdes) : null;
						$nomdetalle = $rowdes[0];
					}
					echo "
								<tr class='$iter'>
									<input type='hidden' name='tedet[]' value='$row2[3]'/>
									<input type='hidden' name='ttipo[]' value='$row2[10]'/>
									<input type='hidden' name='decuentas[]' value='$row2[4]'/>
									<input type='hidden' name='idedescuento[]' value='$row2[10]'/>
									<input type='hidden' name='deccs[]' value='$row2[7]'/>
									<input type='hidden' name='derecursos[]' value='$row2[6]'/>
									<input type='hidden' name='devalores[]' value='$valorneto'/>
									<td>$row2[3] - $row2[10]</td>
									<td>$row2[4]</td>
									<td>$tercero </td>
									<td>$nomdetalle</td>
									<td>$row2[7]</td>
									<td>$row2[6]</td>
		 							<td style='text-align:right;'>$" . number_format((float) ($valorneto ?? 0), 2, ',', '.') . "</td>
								</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + $valorneto;
					if ($vauxali != 0) {
						$sqlrdes = "SELECT nombre FROM humvariables WHERE estado='S' AND codigo='07'";
						$resdes = mysqli_query($linkbd, $sqlrdes);
						$rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_row($resdes) : null;
						$nomdetalle = $rowdes[0];
						$sqlrcp = "SELECT cuentapres FROM humvariables_det WHERE codigo='07' AND cc='$row2[7]' AND estado='S' AND vigencia='$_POST[vigencia]'";
						$rescp = mysqli_query($linkbd, $sqlrcp);
						$rcp = $rescp instanceof \mysqli_result ? mysqli_fetch_row($rescp) : null;
						echo "
									<tr class='$iter'>
										<input type='hidden' name='tedet[]' value='07'/>
										<input type='hidden' name='ttipo[]' value='$row2[10]'/>
										<input type='hidden' name='decuentas[]' value='$row2[4]'/>
										<input type='hidden' name='idedescuento[]' value='$row2[10]'/>
										<input type='hidden' name='deccs[]' value='$row2[7]'/>
										<input type='hidden' name='derecursos[]' value='$rcp[0]'/>
										<input type='hidden' name='devalores[]' value='$vauxali'/>
										<td>07 - $row2[10]</td>
										<td>$row2[4]</td>
										<td>$tercero</td>
										<td>$nomdetalle</td>
										<td>$row2[7]</td>
										<td>$rcp[0]</td>
										<td style='text-align:right;'>$" . number_format((float) ($vauxali ?? 0), 2, ',', '.') . "</td>
									</tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + $vauxali;
					}
					if ($vauxtra != 0) {
						$sqlrdes = "SELECT nombre FROM humvariables WHERE estado='S' AND codigo='08'";
						$resdes = mysqli_query($linkbd, $sqlrdes);
						$rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_row($resdes) : null;
						$nomdetalle = $rowdes[0];
						$sqlrcp = "SELECT cuentapres FROM humvariables_det WHERE codigo='07' AND cc='$row2[7]' AND estado='S' AND vigencia='$_POST[vigencia]'";
						$rescp = mysqli_query($linkbd, $sqlrcp);
						$rcp = $rescp instanceof \mysqli_result ? mysqli_fetch_row($rescp) : null;
						echo "
									<tr class='$iter'>
										<input type='hidden' name='tedet[]' value='08'/>
										<input type='hidden' name='ttipo[]' value='$row2[10]'/>
										<input type='hidden' name='decuentas[]' value='$row2[4]'/>
										<input type='hidden' name='idedescuento[]' value='$row2[10]'/>
										<input type='hidden' name='deccs[]' value='$row2[7]'/>
										<input type='hidden' name='derecursos[]' value='$rcp[0]'/>
										<input type='hidden' name='devalores[]' value='$vauxtra'/>
										<td>08 - $row2[10]</td>
										<td>$row2[4]</td>
										<td>$tercero</td>
										<td>$nomdetalle</td>
										<td>$row2[7]</td>
										<td>$rcp[0]</td>
										<td style='text-align:right;'>$" . number_format((float) ($vauxtra ?? 0), 2, ',', '.') . "</td>
									</tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + $vauxtra;
					}

					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
				}
				$resultado = convertir($_POST['valorpagar']);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "<tr class='titulos2'>
			<td colspan='5'></td>
			<td>Total</td>
			<td align='right'>
				<input name='totalcf' type='hidden' value='$_POST[totalcf]'>" . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "
				<input name='totalc' type='hidden' value='$_POST[totalc]'>
			</td>
		</tr>
		<tr class='titulos2'>
			<td >Son:</td> 
			<td colspan='6'>
				<input name='letras' type='hidden' value='$_POST[letras]'>" . $_POST['letras'] . "
			</td>
		</tr>";
				?>
				<script>
					//calcularpago();
				</script>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {

			//$linkbd=conectar_bd();
			//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
			//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
			//************CREACION DEL COMPROBANTE CONTABLE ************************
			//$sqlr="update  tesoegresos set fecha='$fechaf' where id_egreso=$_POST[egreso]";
			//$res=mysql_query($sqlr,$linkbd);
			//$sqlr="update  comprobante_cab set fecha='$fechaf' where 	numerotipo=$_POST[egreso] and tipo_comp=6";
			//$res=mysql_query($sqlr,$linkbd);
			//echo $sqlr;

		} //************ FIN DE IF OCULTO************
		?>
	</form>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>