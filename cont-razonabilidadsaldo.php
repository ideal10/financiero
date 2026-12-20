<?php
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd_v7 = conectar_v7();

// $linkbd_concejo_v7 = conectar_concejo_V7();

// $linkbd_personeria_v7 = conectar_personeria_V7();

// $linkbd_servicios_v7 = conectar_servicios_V7();

// $linkbd_regalias_v7 = conectar_regalias_V7();

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-1.12.0.min.js"></script>

	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function excel() {
			document.form2.action = "xlsvalidarchip.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}

		function generar() {
			document.form2.oculto.value = 2;
			document.form2.genbal.value = 1;
			//				document.form2.gbalance.value=0;
			document.form2.submit();
		}

		function direccionaCuentaGastos(row) {
			var cell = row.getElementsByTagName("td")[0];
			var id = cell.innerHTML;
			var fech = document.getElementById("fecha").value;
			var fech1 = document.getElementById("fecha2").value;
			window.open("contabilidad/reportes/auxiliar-cuenta?cod=" + id + "&fec=" + fech + "&fec1=" + fech1);
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-razonabilidadsaldo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-gestioninformecgr.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" action="cont-razonabilidadsaldo.php" method="post" enctype="multipart/form-data">
		<div class="loading" id="divcarga"><span>Cargando...</span></div>
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (\App\LegacyNumber::of($_POST['reglas']) == 1) {
			$chkchip = " checked";
		} else {
			$chkchip = " ";
		}
		if (!$_POST['oculto']) {
			$_POST['oculto'] = 1;
			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
		}
		if (\App\LegacyNumber::of($_POST['oculto']) == 1) {
			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
		}
		$vact = (int) $vigusu;
		//*** PASO 2
		$sqlr = "select *from configbasica where estado='S'";
		$res = mysqli_query($linkbd_v7, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['nitentidad'] = $row[0];
			$_POST['entidad'] = $row[1];
			$_POST['codent'] = $row[8];
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
		<input type="hidden" name="periodo" id="periodo" value="<?php echo $_POST['periodo'] ?>">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">Razonabilidad del Saldo</td>
				<td class="cerrar" style="width:7%;"><a href="info-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo3" style="width:6%;">Vigencia:</td>
				<td style="width:11%;">
					<select name="vigencias" id="vigencias" style="width:98%;">
						<option value="">Sel..</option>
						<?php
						for ($x = $vact; $x >= $vact - 2; $x--) {
							if ($x == $_POST['vigencias']) {
								echo "<option  value=$x SELECTED>$x</option>";
							} else {
								echo "<option value=$x>$x</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo3" style="width:6%;">Periodo:</td>
				<td style="width:14%;">
					<select name="periodos" id="periodos" onChange="validar()" style="width:45%;">
						<option value="">Sel..</option>
						<?php
						$sqlr = "Select * from chip_periodos  where estado='S' order by id";
						$resp = mysqli_query($linkbd_v7, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['periodos']) {
								echo "<option value=$row[0] SELECTED>$row[2]</option>";
								$_POST['nperiodo'] = $row[0];
								$_POST['periodo'] = $row[1];
								$_POST['cperiodo'] = $row[2];
							} else {
								echo "<option value=$row[0]>$row[2]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="periodo" value="<?php echo $_POST['periodo'] ?>">
					<input type="hidden" name="nperiodo" value="<?php echo $_POST['nperiodo'] ?>">
					<input type="text" name="cperiodo" value="<?php echo $_POST['cperiodo'] ?>" style="width:45%;" readonly>
				</td>

				<td></td>
				<td class="saludo3" style="width:11%;">Codigo Entidad</td>
				<td><input name="codent" type="text" value="<?php echo $_POST['codent'] ?>"></td>
			</tr>
			<tr>
				<td class="saludo3">Nit:</td>
				<td>
					<input type="hidden" name="nivel" value="3">
					<input type="hidden" name="genbal" value=" <?php echo $_POST['genbal'] ?>">
					<input type="text" name="nitentidad" value="<?php echo $_POST['nitentidad'] ?>" style="width:98%;" readonly>
				</td>
				<td class="saludo3">Entidad:</td>
				<td colspan="3">
					<input type="text" name="entidad" value="<?php echo $_POST['entidad'] ?>" style="width:100%;" readonly>
				</td>
				<td colspan="2">
					<input type="button" name="genera" value=" Generar " onClick="generar()">
				</td>
			</tr>
		</table>


		<div class="subpantallap" style="height:62.2%; width:99.6%; overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
				$_POST['cuenta1'] = '1';
				$_POST['cuenta2'] = '9999999999999';
				$horaini = date('h:i:s');
				$niveles = [];
				$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
				$resp = mysqli_query($linkbd_v7, $sqlr);
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$niveles[] = $row[4];
				}

				$mes1 = substr($_POST['periodo'], 1, 2);
				$mes2 = substr($_POST['periodo'], 3, 2);
				$_POST['fecha'] = '01' . '/' . $mes1 . '/' . $_POST['vigencias'];
				$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $_POST['vigencias'];
			?>
				<input name="fecha" type="hidden" id="fecha" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <input id="periodonom1" name="periodonom1" type="hidden" value="<?php echo $_POST['periodonom1'] ?>">
				<input name="fecha2" type="hidden" id="fecha2" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <input id="periodo2" name="periodo2" type="hidden" value="<?php echo $_POST['periodo2'] ?>">
			<?php

				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				//echo "Fechas2:".$fechaf1.'  '.$fechaf2;
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
				$f1 = $fechafa2;
				$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
				$fechafa = $_POST['vigencias'] . "-01-01";
				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
				//Borrar el balance de prueba anterior
				$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
				$resn = mysqli_query($linkbd_v7, $sqlr2);
				$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
				$nivmax = $rown[0];
				$dignivmax = $rown[1];
				//TRIMESTRE Y VIGENCIA CHIP
				$arrper = ['', 'Ene-Mar', 'Abr-Jun', 'Jul-Sep', 'Oct-Dic'];
				if ($_POST['nperiodo'] != "") {
					if (\App\LegacyNumber::of($_POST['nperiodo']) > 1) {
						$trimchip = \App\LegacyNumber::of($_POST['nperiodo']) - 1;
						$vigchip = $_POST['vigencias'];
					} else {
						$trimchip = 4;
						$vigchip = \App\LegacyNumber::of($_POST['vigencias']) - 1;
					}
				}
				//FIN CHIP
				echo "<table class='inicio' >
					<tr>
						<td colspan='5' class='titulos'>Validar Saldos - Valores en miles</td>
					</tr>
					<tr>
						<td class='titulos2'  align='center'>Cuenta</td>
						<td class='titulos2' align='center'>Nombre</td>
						<td class='titulos2' align='center'>Saldo Final</td>
						<td class='titulos2'  align='center'>Estado Saldo</td>
					</tr>";

				$tam = $niveles[$_POST['nivel']]; // largor? 6

				$bases = [];
				$usuariosBase = [];
				foreach (\App\TenantNetwork::members() as $rowBases) {
					array_push($bases, $rowBases['base']);
					array_push($usuariosBase, $rowBases['usuario']);
				}

				//echo $tam;
				$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
				$sqlr2 = "select distinct cuenta,tipo,naturaleza from cuentas where estado ='S' and length(cuenta)=$tam " . $crit1 . " group by cuenta,tipo order by cuenta ";
				$rescta = mysqli_query($linkbd_v7, $sqlr2);
				$i = 0;
				//echo $sqlr2;
				$pctas = [];
				$pctasb[] = [];
				while ($row = $rescta instanceof \mysqli_result ? mysqli_fetch_row($rescta) : null) {
					$pctas[] = $row[0];
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] = 0;
					$pctasb["$row[0]"][2] = 0;
					$pctasb["$row[0]"][3] = 0;
					$pctasb["$row[0]"][4] = '';
				}
				$rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
				$tam = $niveles[$_POST['nivel']];
				//$tam=$niveles[$_POST[nivel]-1];
				//echo "tc:".count($pctas);
				//******MOVIMIENTOS PERIODO
				$sqlr3 = "SELECT DISTINCT
				SUBSTR(comprobante_det.cuenta,1,$tam),
				sum(comprobante_det.valdebito),
				sum(comprobante_det.valcredito),
				comprobante_cab.fecha
				FROM comprobante_det, comprobante_cab
				WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
				AND comprobante_det.numerotipo = comprobante_cab.numerotipo
				AND comprobante_cab.estado = 1
				AND (   comprobante_det.valdebito > 0
				OR comprobante_det.valcredito > 0)
				AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
				AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
				AND comprobante_det.centrocosto like '%$_POST[cc]%'
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";

				//echo $sqlr3;
				/* $res = mysqli_query($linkbd_v7, $sqlr3);
				// echo $sqlr3;
				while ($row = mysqli_fetch_row($res))
				{
					$pctasb["$row[0]"][0]=$row[0];
					$pctasb["$row[0]"][2]=$row[1];
					$pctasb["$row[0]"][3]=$row[2];
					$pctasb["$row[0]"][4]=$row[3];
				} */

				foreach ($bases as $key => $base) {
					$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
					$linkmulti->set_charset("utf8");
					$res = mysqli_query($linkmulti, $sqlr3);
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {

						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][2] += $row[1];
						$pctasb["$row[0]"][3] += $row[2];
						$pctasb["$row[0]"][4] = $row[3];
					}
				}

				// //centrtal
				// $res = mysqli_query($linkbd_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][2]=$row[1];
				// 	$pctasb["$row[0]"][3]=$row[2];
				// 	$pctasb["$row[0]"][4]=$row[3];
				// }

				// //concejo
				// $res = mysqli_query($linkbd_concejo_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][2]+=$row[1];
				// 	$pctasb["$row[0]"][3]+=$row[2];
				// 	$pctasb["$row[0]"][4]=$row[3];
				// }

				// //personeria
				// $res = mysqli_query($linkbd_personeria_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][2]+=$row[1];
				// 	$pctasb["$row[0]"][3]+=$row[2];
				// 	$pctasb["$row[0]"][4]=$row[3];
				// }

				// //servicios publicos
				// $res = mysqli_query($linkbd_servicios_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][2]+=$row[1];
				// 	$pctasb["$row[0]"][3]+=$row[2];
				// 	$pctasb["$row[0]"][4]=$row[3];
				// }

				// //regalias
				// $res = mysqli_query($linkbd_regalias_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][2]+=$row[1];
				// 	$pctasb["$row[0]"][3]+=$row[2];
				// 	$pctasb["$row[0]"][4]=$row[3];
				// }

				$sqlrTipoComp = "SELECT codigo FROM tipo_comprobante WHERE codigo=102";
				$resTipoComp = mysqli_query($linkbd_v7, $sqlrTipoComp);
				$rowTipoComp = $resTipoComp instanceof \mysqli_result ? mysqli_fetch_row($resTipoComp) : null;
				if ($rowTipoComp[0] != '') {
					$tipo_comp = 102;
				} else {
					$tipo_comp = 7;
				}
				//**** SALDO INICIAL ***
				$sqlr3 = "SELECT DISTINCT
				SUBSTR(comprobante_det.cuenta,1,$tam),
				sum(comprobante_det.valdebito)-
				sum(comprobante_det.valcredito),
				comprobante_cab.fecha
				FROM comprobante_det, comprobante_cab
				WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
				AND comprobante_det.numerotipo = comprobante_cab.numerotipo
				AND comprobante_cab.estado = 1
				AND (   comprobante_det.valdebito > 0
				OR comprobante_det.valcredito > 0)
				AND comprobante_det.tipo_comp = $tipo_comp
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
		  		AND comprobante_det.centrocosto like '%$_POST[cc]%'
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";

				/* $res = mysqli_query($linkbd_v7, $sqlr3);
				//echo $sqlr3;
				while ($row = mysqli_fetch_row($res))
				{
					$pctasb["$row[0]"][0]=$row[0];
					$pctasb["$row[0]"][1]=$row[1];
					$pctasb["$row[0]"][4]=$row[2];
				} */

				foreach ($bases as $key => $base) {

					$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
					$linkmulti->set_charset("utf8");
					$res = mysqli_query($linkmulti, $sqlr3);
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][1] += $row[1];
						$pctasb["$row[0]"][4] = $row[2];
					}
				}

				//centrtal
				// $res = mysqli_query($linkbd_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][1]=$row[1];
				// 	$pctasb["$row[0]"][4]=$row[2];
				// }
				// //concejo
				// $res = mysqli_query($linkbd_concejo_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][1]+=$row[1];
				// 	$pctasb["$row[0]"][4]=$row[2];
				// }
				// //personeria
				// $res = mysqli_query($linkbd_personeria_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][1]+=$row[1];
				// 	$pctasb["$row[0]"][4]=$row[2];
				// }
				// //servicios publicos
				// $res = mysqli_query($linkbd_servicios_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][1]+=$row[1];
				// 	$pctasb["$row[0]"][4]=$row[2];
				// }

				// //regalias
				// $res = mysqli_query($linkbd_regalias_v7, $sqlr3);
				// while ($row =mysqli_fetch_row($res))
				// {
				// 	$pctasb["$row[0]"][0]=$row[0];
				// 	$pctasb["$row[0]"][1]+=$row[1];
				// 	$pctasb["$row[0]"][4]=$row[2];
				// }

				if ($fechafa2 >= '2018-01-01') {
					//*******MOVIMIENTOS PREVIOS PERIODO
					$fecini = '2018-01-01';
					$sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito)-
					sum(comprobante_det.valcredito),
					comprobante_cab.fecha
					FROM comprobante_det, comprobante_cab
					WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND comprobante_det.tipo_comp <> 100
					AND comprobante_det.tipo_comp <> 101
					AND comprobante_det.tipo_comp <> 103
					AND comprobante_det.tipo_comp <> 102
					AND comprobante_det.tipo_comp <> 104
					AND comprobante_det.cuenta!=''
					AND (   comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0)
					AND comprobante_det.tipo_comp <> 7
					AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
					AND comprobante_det.centrocosto like '%$_POST[cc]%'
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";
					/* $res = mysqli_query($linkbd_v7, $sqlr3);
					while ($row = mysqli_fetch_row($res))
					{
						$pctasb["$row[0]"][0]=$row[0];
						$pctasb["$row[0]"][1]+=$row[1];
						$pctasb["$row[0]"][4]=$row[2];
					} */

					foreach ($bases as $key => $base) {

						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][1] += $row[1];
							$pctasb["$row[0]"][4] = $row[2];
						}
					}

					//centrtal
					// $res = mysqli_query($linkbd_v7, $sqlr3);
					// while ($row =mysqli_fetch_row($res))
					// {
					// 	$pctasb["$row[0]"][0]=$row[0];
					// 	$pctasb["$row[0]"][1]+=$row[1];
					// 	$pctasb["$row[0]"][4]=$row[2];
					// }

					// //concejo
					// $res = mysqli_query($linkbd_concejo_v7, $sqlr3);
					// while ($row =mysqli_fetch_row($res))
					// {
					// 	$pctasb["$row[0]"][0]=$row[0];
					// 	$pctasb["$row[0]"][1]+=$row[1];
					// 	$pctasb["$row[0]"][4]=$row[2];
					// }
					// //personeria
					// $res = mysqli_query($linkbd_personeria_v7, $sqlr3);
					// while ($row =mysqli_fetch_row($res))
					// {
					// 	$pctasb["$row[0]"][0]=$row[0];
					// 	$pctasb["$row[0]"][1]+=$row[1];
					// 	$pctasb["$row[0]"][4]=$row[2];
					// }
					// //servicios publicos
					// $res = mysqli_query($linkbd_servicios_v7, $sqlr3);
					// while ($row =mysqli_fetch_row($res))
					// {
					// 	$pctasb["$row[0]"][0]=$row[0];
					// 	$pctasb["$row[0]"][1]+=$row[1];
					// 	$pctasb["$row[0]"][4]=$row[2];
					// }
					// //regalias
					// $res = mysqli_query($linkbd_regalias_v7, $sqlr3);
					// while ($row =mysqli_fetch_row($res))
					// {
					// 	$pctasb["$row[0]"][0]=$row[0];
					// 	$pctasb["$row[0]"][1]+=$row[1];
					// 	$pctasb["$row[0]"][4]=$row[2];
					// }
				}



				for ($y = 0; $y < $_POST['nivel']; $y++) {
					$lonc = count(is_countable($pctasb) ? $pctasb : (array) $pctasb);
					$k = 0;
					foreach ($pctasb as $k => $valores) {
						if (strlen($pctasb[$k][0]) >= $niveles[$y]) {
							$ncuenta = substr($pctasb[$k][0], 0, $niveles[$y]);
							if ($ncuenta != '') {
								$pctasb["$ncuenta"][0] = $ncuenta;
								$pctasb["$ncuenta"][1] += $pctasb[$k][1];
								$pctasb["$ncuenta"][2] += $pctasb[$k][2];
								$pctasb["$ncuenta"][3] += $pctasb[$k][3];
								$pctasb["$ncuenta"][4] = (float) ($pctasb["$ncuenta"][4] ?? 0) + (float) ($pctasb[$k][4] ?? 0);
							}
						}
						$k++;
					}
				}
				$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicial double,debito double,credito double,saldofinal double, fecha date)";
				//echo $sqlr;
				mysqli_query($linkbd_v7, $sqlr);
				$i = 1;
				foreach ($pctasb as $k => $valores) {
					if (($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0) || ($pctasb[$k][2] < 0 || $pctasb[$k][2] > 0) || ($pctasb[$k][3] < 0 || $pctasb[$k][3] > 0)) {
						$saldofinal = $pctasb[$k][1] + $pctasb[$k][2] - $pctasb[$k][3];
						$nomc = existecuentanicsp($pctasb[$k][0]);
						$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal, fecha) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "','" . $pctasb[$k][1] . "','" . $pctasb[$k][2] . "','" . $pctasb[$k][3] . "','" . $saldofinal . "'," . $pctasb[$k][4] . ")";
						mysqli_query($linkbd_v7, $sqlr);
						$i += 1;
					}
					//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];
				}
				$sqlr = "select *from usr_session order by cuenta";
				$res = mysqli_query($linkbd_v7, $sqlr);
				$_POST['tsaldoant'] = 0;
				$_POST['tdebito'] = 0;
				$_POST['tcredito'] = 0;
				$_POST['tsaldofinal'] = 0;
				$cuentachipno = [];
				$co = 'saludo1a';
				$co2 = 'saludo2';
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					if (strlen($row[1]) == 6) {
						$sqlrchip = "select count(*) from chipcuentas where cuenta=$row[1]";
						$reschip = mysqli_query($linkbd_v7, $sqlrchip);
						$rowchip = $reschip instanceof \mysqli_result ? mysqli_fetch_row($reschip) : null;
						if ($rowchip[0] == 0) {
							$cuentachipno[] = $row[1];
						}
					}
					$negrilla = "style='font-weight:bold'";
					$puntero = "";
					$dobleclick = "";
					//echo $niveles[$_POST[nivel]]." -- ".strlen($row[1]);
					if ($niveles[$_POST['nivel']] == strlen($row[1])) {
						$negrilla = " ";
						$puntero = 'cursor: hand';
						$dobleclick = "ondblclick='direccionaCuentaGastos(this)'";
						$_POST['tsaldoant'] = \App\LegacyNumber::of($_POST['tsaldoant']) + ($row[3]);
						$_POST['tdebito'] = \App\LegacyNumber::of($_POST['tdebito']) + ($row[4]);
						$_POST['tcredito'] = \App\LegacyNumber::of($_POST['tcredito']) + ($row[5]);
						$_POST['tsaldofinal'] = \App\LegacyNumber::of($_POST['tsaldofinal']) + ($row[6]);
					}
					$sqlc = "select * from cuentasaldos where cuenta='$row[1]' and trimestre='$trimchip' and vigencia='$vigchip'";
					$resc = mysqli_query($linkbd_v7, $sqlc);
					$rowc = $resc instanceof \mysqli_result ? mysqli_fetch_array($resc) : null;
					// se quita la division entre 1000
					$miles = $row[3];
					//echo $row[1];echo " ";
					//echo $rowc[2]; echo "<br>";

					/*echo $row[1];echo "<br>"; // id
					echo $row[2];echo "<br>"; // nombre
					echo $row[3];echo "<br>";
					echo $row[4];echo "<br>";
					echo $row[5];echo "<br>";
					echo $row[6];echo "<br>"; // valor final */
					$sql = "SELECT naturaleza from cuentasnicsp WHERE cuenta='$row[1]' ";
					$res2 = mysqli_query($linkbd_v7, $sql);
					$ro = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;

					if (str_starts_with($row[1], '2') || str_starts_with($row[1], '3') || str_starts_with($row[1], '4')) {
						$var1 = number_format((float) ($miles ?? 0), 0, ",", ".");
						$var2 = number_format((float) ($rowc[2] ?? 0), 0, ",", ".");
						$sumvar = $var1 + $var2;
						if ((strlen($row[1]) == 6) && $row[6] > '0.1' && ($ro[0] == 'CREDITO' or $ro[0] == 'credito')) {
							$estilo = 'background-color:yellow;';
							$var1 = str_replace(',', '.', str_replace('.', '', $var1));
							$var2 = str_replace(',', '.', str_replace('.', '', $var2));
							$dif = "REVISAR SALDO  O NATURALEZA DE LA CUENTA &nbsp &nbsp <img src='imagenes/burro_contador.jpg' height='60' width='60' >";
							//echo "IF se pinta: "; echo $row[1]; echo "<br>";
						} else {
							$estilo = "";
							$dif = "";
						}
					} else {
						$var1 = number_format((float) ($miles ?? 0), 0, ",", ".");
						$var2 = number_format((float) ($rowc[2] ?? 0), 0, ",", ".");
						if ((strlen($row[1]) == 6) && $row[6] < '-0.1' && ($ro[0] == 'DEBITO' or $ro[0] == 'debito')) {
							$estilo = 'background-color:yellow;';
							$var1 = str_replace(',', '.', str_replace('.', '', $var1));
							$var2 = str_replace(',', '.', str_replace('.', '', $var2));

							$dif = "REVISAR SALDO  O NATURALEZA DE LA CUENTA  &nbsp &nbsp   <img src='imagenes/burro_contador.jpg' height='60' width='60'>";
						} else {

							$estilo = "";
							$dif = "";
						}
					}

					$signo = cuenta_colocar_signo($row[1]);
					//$miles=abs($miles);
					//$miles=$miles*$signo;
					//$rowc[2]=abs($rowc[2]);
					//$rowc[2]=$rowc[2]*$signo;

					//$newvalor=0;
					//$newvalor=number_format($miles,$row[6],",",".");
					//echo $newvalor;

					echo "<tr class='$co' $dobleclick style='text-transform:uppercase; $estilo $puntero' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" >
						<td $negrilla width='10%'>$row[1]</td>
						<td $negrilla width='30%'>$row[2]</td>
						<td $negrilla align='right' width='15%'>" . number_format((float) ($row[6] ?? 0), 2, ".", ",") . "</td>
						<td $negrilla align='center' width='30%' >$dif</td>";
					echo "<input type='hidden' name='dcuentas[]' value= '" . $row[1] . "'>
							<input type='hidden' name='dncuentas[]' value= '" . $row[2] . "'>
							<input type='hidden' name='dsaldoant[]' value= '" . $row[3] . "'>
							<input type='hidden' name='dsaldochip[]' value= '" . $rowc[2] . "'>
						</td>
					</tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$i = 1 + $i;
				}
				echo "<script>document.getElementById('divcarga').style.display='none';</script>";
				//$sqld="SELECT cuenta, count(*) as total FROM (SELECT cuenta FROM cuentasaldos UNION ALL SELECT cuenta FROM usr_session WHERE fecha BETWEEN '$fechaf1' AND '$fechaf2') as list GROUP BY cuenta HAVING total=1";
				$sqld = "SELECT cuenta, count(*) as total FROM ( SELECT cuenta FROM usr_session  NOT IN (SELECT cuenta FROM cuentasaldos)) as list GROUP BY cuenta HAVING total=1";
				$resd = mysqli_query($linkbd_v7, $sqld);
				if (($resd instanceof \mysqli_result ? mysqli_num_rows($resd) : null) != 0) {
					echo "<table class='inicio' >
						<tr>
							<td colspan='5' class='titulos'>Cuentas Faltantes</td>
						</tr>
						<tr>
							<td class='titulos2' width='10%' align='center'>Cuenta</td>
						</tr>";
					while ($wd = $resd instanceof \mysqli_result ? mysqli_fetch_array($resd) : null) {
						echo "<tr class='$co'>
							<td class='$co' align='right'>" . $wd[0] . "</td>
						</tr>";
					}
					echo "</table>";
				}
				$horafin = date('h:i:s');
				echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
			}
			?>
		</div>




	</form>
	</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>