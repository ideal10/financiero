<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
ini_set('max_execution_time', 3600);

require "comun.inc";
require "funciones.inc";
require "validaciones.inc";

session_start();
$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function despliegamodal2(_valor, v, cuenta, saldo) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			num_periodo = document.getElementById("periodo").value;

			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (v == 1) {
					document.getElementById('ventana2').src = "tesoreria/cuentas-bancarias/ventana?tipo=D&enviar=1&campos[banco]=account&campos[nbanco]=account_name&campos[cb]=number&campos[ter]=holder";
				} else {
					let vigenciaNota = document.getElementById("vigencias").value;
					document.getElementById('ventana2').src = "notascontabilidad.php?periodo1=" + num_periodo + "&cuenta=" + cuenta + "&saldo=" + saldo + "&vigencia=" + vigenciaNota;
				}
			}

		}

		function excell() {
			document.form2.action = "cont-var_trimestra_excel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.form2.submit();
		}

		function validarchip() {
			document.form2.vchip.value = 1;
			document.form2.submit();
		}

		function next() {
			document.form2.pasos.value = parseFloat(document.form2.pasos.value) + 1;
			document.form2.submit();
		}

		function generar() {
			document.form2.genbal.value = 1;
			document.form2.submit();
		}

		function guardarbalance() {
			document.form2.gbalance.value = 1;
			document.form2.submit();
		}

		function guardarchip() {
			document.form2.gchip.value = 1;
			document.form2.submit();
		}

		function cargarotro() {
			document.form2.cargabal.value = 1;
			document.form2.submit();
		}

		function checktodos() {
			cali = document.getElementsByName('ctes[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todoscte").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todoscte").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todoscte").value = 0;
				}
			}
		}



		function checktodosn() {
			cali = document.getElementsByName('nctes[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todoscten").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todoscten").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todoscten").value = 0;
				}
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>
	<div class="loading" id="divcarga"><span>Cargando...</span></div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-var_trimestral.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<?php if ($_POST['gchip'] == '1') { ?>
			<button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "VARIACIONES-TRIMESTRALES-$_POST[periodo].csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('descargartxt.php?id=VARIACIONES_TRIMESTRALES.txt&dire=archivos','_blank')" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Exportar txt</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M288 248v28c0 6.6-5.4 12-12 12H108c-6.6 0-12-5.4-12-12v-28c0-6.6 5.4-12 12-12h168c6.6 0 12 5.4 12 12zm-12 72H108c-6.6 0-12 5.4-12 12v28c0 6.6 5.4 12 12 12h168c6.6 0 12-5.4 12-12v-28c0-6.6-5.4-12-12-12zm108-188.1V464c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V48C0 21.5 21.5 0 48 0h204.1C264.8 0 277 5.1 286 14.1L369.9 98c9 8.9 14.1 21.2 14.1 33.9zm-128-80V128h76.1L256 51.9zM336 464V176H232c-13.3 0-24-10.7-24-24V48H48v416h288z"></path>
				</svg>
			</button>
			<?php } ?>
			<button type="button" onclick="location.href='cont-gestioninformecgr.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onClick="generar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Refrescar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M480-160q-134 0-227-93t-93-227q0-134 93-227t227-93q69 0 132 28.5T720-690v-110h80v280H520v-80h168q-32-56-87.5-88T480-720q-100 0-170 70t-70 170q0 100 70 170t170 70q77 0 139-44t87-116h84q-28 106-114 173t-196 67Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" action="cont-var_trimestral.php" method="post" enctype="multipart/form-data">

		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (\App\LegacyNumber::of($_POST['reglas']) == 1) {
			$chkchip = " checked";
		} else {
			$chkchip = " ";
		}
		if (!$_POST['oculto']) {
			$_POST['pasos'] = 1;
			$_POST['oculto'] = 1;
		}
		$vact = $vigusu;
		//*** PASO 2
		$sqlr = "select *from configbasica where estado='S'";
		$res = mysqli_query($linkbd_v7, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['nitentidad'] = $row[0];
			$_POST['entidad'] = $row[1];
			$_POST['codent'] = $row[8];
		}
		if ($_POST['oculto'] == "") {
			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
		<input type="hidden" name="pasos" id="pasos" value="<?php echo $_POST['pasos'] ?>">
		<input type="hidden" name="periodo" id="periodo" value="<?php echo $_POST['periodo'] ?>">

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">Variacion Trimestral</td>
				<td class="cerrar" style="width:7%;"><a href="info-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo3" style="width:6%;">Vigencia:</td>
				<td style="width:11%;">
					<?php

					if (\App\LegacyNumber::of($_POST['pasos']) > 1) {
					?>
						<input type="text" name="vigencias" value="<?php echo $_POST['vigencias'] ?>" style="width:98%;" readonly>
					<?php
					} else {
					?>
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
					<?php
					}
					?>
				</td>
				<td class="saludo3" style="width:6%;">Periodo:</td>
				<td style="width:14%;">
					<?php
					if (\App\LegacyNumber::of($_POST['pasos']) > 1) {
						$sqlr = "Select * from chip_periodos  where id=$_POST[periodos] ";
						$resp = mysqli_query($linkbd_v7, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$_POST['periodo'] = $row[1];
							$_POST['cperiodo'] = $row[2];
						}
					?>
						<input type="hidden" name="periodos" value="<?php echo $_POST['periodos'] ?>">
					<?php
					} else {
					?>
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
					<?php
					}
					?>
					<input type="hidden" name="periodo" value="<?php echo $_POST['periodo'] ?>">
                    <input type="hidden" name="nperiodo" value="<?php echo $_POST['nperiodo']; ?>" />
					<input type="text" name="cperiodo" value="<?php echo $_POST['cperiodo'] ?>" style="width:45%;" readonly>
				</td>

				<td></td>
				<td class="saludo3" style="width:11%;">Codigo Entidad</td>
				<td><input name="codent" type="text" value="<?php echo $_POST['codent'] ?>"></td>
			</tr>
			<tr>
				<td class="saludo3">Nit:</td>
				<td>
					<input type="hidden" name="nivel" value="4">
					<input type="hidden" name="genbal" value=" <?php echo $_POST['genbal'] ?>">
					<input type="text" name="nitentidad" value="<?php echo $_POST['nitentidad'] ?>" style="width:98%;" readonly>
				</td>
				<td class="saludo3">Entidad:</td>
				<td colspan="3">
					<input type="text" name="entidad" value="<?php echo $_POST['entidad'] ?>" style="width:100%;" readonly>
				</td>
				<td colspan="2">
					<input type="button" name="genera" value=" Generar " onClick="generar()">
					<input name="finalizar" type="button" value="Generar Archivo CSV" onClick="guardarchip()">
				</td>
			</tr>
		</table>
		<div id="divdet" class="subpantallap" style="height:58.2%; width:99.6%; overflow-x:hidden;">
			<?php
			//echo "$_POST[genbal]";
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final



			if (\App\LegacyNumber::of($_POST['genbal']) == 1 && \App\LegacyNumber::of($_POST['gbalance']) == 0) {
				//**** para sacar la consulta del balance se necesitan estos datos ********
				//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
				$oculto = $_POST['oculto'];
				if ($_POST['oculto']) {
					$critcons = " and comprobante_det.tipo_comp <> 19 ";

					$sqlrcc = "select id_cc from centrocosto where entidad='N'";
					$rescc = mysqli_query($linkbd_v7, $sqlrcc);
					while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
						$critcons2 .= " and comprobante_det.centrocosto <> '$rowcc[0]' ";
					}

					$_POST['cuenta1'] = '1';
					$_POST['cuenta2'] = '9999999999999';
					$horaini = date('h:i:s');
					$niveles = [];
					$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
					$resp = mysqli_query($linkbd_v7, $sqlr);
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						$niveles[] = $row[4];
					}
					/*
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						$fechaf1=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$f1=$fechafa2;
						$f2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$fechafa=$vigusu."-01-01";
						$fechafa2=date('Y-m-d',$fechafa2-((24*60*60)));*/

					$mes1 = substr($_POST['periodo'], 1, 2);
					$mes2 = substr($_POST['periodo'], 3, 2);
					$vig = \App\LegacyNumber::of($_POST['vigencias']) - 1;
					$numero = cal_days_in_month(CAL_GREGORIAN, $mes2, $vig);

					$_POST['fecha'] = '01' . '/' . $mes1 . '/' . $_POST['vigencias'];
					$_POST['fecha3'] = '01' . '/' . $mes1 . '/' . $vig;
					$_POST['fecha4'] = $numero . '/' . $mes2 . '/' . $vig;
					$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $_POST['vigencias'];
					/* echo "Fechas:".$_POST['fecha'].'  '.$_POST['fecha2']."<br>";
						echo "Fechas:".$_POST['fecha3'].'  '.$_POST['fecha4']."<br>"; */
					/* ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
						$fechaf1=$fecha[3]."-".$fecha[2]."-".$fecha[1]; */

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
					$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));

					/* ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1]; */

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
					$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					/* ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha3'],$fecha);
						$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1]; */

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha3'], $fecha);
					$fechaf3 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					$fechafa3 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
					$fechafa3 = date('Y-m-d', $fechafa3 - ((24 * 60 * 60)));

					/* $fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$f1=$fechafa2; */
					$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
					$fechafa = $_POST['vigencias'] . "-01-01";
					/* $fechafa2=date('Y-m-d',$fechafa2); */


					//Borrar el balance de prueba anterior
					/* ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha4'],$fecha);
						$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1]; */
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha4'], $fecha);
					$fechaf4 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					/* echo "Fechas2:".$fechafa3.'  '.$fechaf4.'  '.$fechaf3;	 */

					$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
					$resn = mysqli_query($linkbd_v7, $sqlr2);
					$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
					$nivmax = $rown[0];
					$dignivmax = $rown[1];
					//continuar**** creacion balance de prueba
					//$namearch="archivos/".$_SESSION[usuario]."balanceprueba.csv";
					//$Descriptor1 = fopen($namearch,"w+");
					//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
					$bases = [];
					$usuariosBase = [];
					foreach (\App\TenantNetwork::members(['in_accounting_consolidation' => true]) as $rowBases) {
						array_push($bases, $rowBases['base']);
						array_push($usuariosBase, $rowBases['usuario']);
					}

					echo "<table class='inicio' >
								<tr>
									<td colspan='8' class='titulos'>Balance de Prueba</td>
								</tr>";
					echo "<tr>
									<td align='center' class='titulos2'>Codigo</td>
									<td align='center' class='titulos2'>Cuenta</td>
									<td align='center' class='titulos2'>Saldo Final - Vigencia Anterior</td>
									<td align='center' class='titulos2'>Saldo Final - Vigencia Actual</td>
									<td align='center' class='titulos2'>Variacion Relativa</td>
									<td align='center' class='titulos2'>Variacion Porcentual</td>
									<td align='center' class='titulos2'>Notas</td>
							</tr>";
					$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
					$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
					$sqlr2 = "select distinct cuenta,tipo from cuentasnicsp where estado ='S' and length(cuenta)=$tam " . $crit1 . " group by cuenta,tipo order by cuenta ";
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
					}
					$rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
					$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
					// MOVIMIENTOS DEL PERIODO
					$sqlr3 = "SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito)-
						sum(comprobante_det.valcredito)
						FROM comprobante_det, comprobante_cab
						WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (comprobante_det.valdebito > 0
						OR comprobante_det.valcredito > 0)
						AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
						AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 AND comprobante_det.tipo_comp <> 13 " . $critcons . " " . $critconscierre . "
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
						$busqueda
						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";

					foreach ($bases as $key => $base) {
						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][2] += $row[1];
						}
					}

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
						sum(comprobante_det.valcredito)
     					FROM comprobante_det, comprobante_cab
    					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (comprobante_det.valdebito > 0
               			OR comprobante_det.valcredito > 0)
						AND comprobante_det.tipo_comp = $tipo_comp
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
		  		  		AND comprobante_det.centrocosto like '%$_POST[cc]%' " . $critcons . " " . $critcons2 . "
		  				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
   						ORDER BY comprobante_det.cuenta";

					foreach ($bases as $key => $base) {
						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][2] += $row[1];
						}
					}

					/* $res=mysqli_query($linkbd_v7, $sqlr3);
						while ($row = mysqli_fetch_row($res))
 						{
							$pctasb["$row[0]"][0]=$row[0];
							$pctasb["$row[0]"][1]=$row[1];
 						} */
					//*******MOVIMIENTOS PREVIOS PERIODO
					if ($fechafa2 >= '2018-01-01') {
						$fecini = '2018-01-01';
						$sqlr3 = "SELECT DISTINCT
							SUBSTR(comprobante_det.cuenta,1,$tam),
							sum(comprobante_det.valdebito)-
							sum(comprobante_det.valcredito)
							FROM comprobante_det, comprobante_cab
							WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
							AND comprobante_det.numerotipo = comprobante_cab.numerotipo
							AND comprobante_cab.estado = 1
							AND (comprobante_det.valdebito > 0
							OR comprobante_det.valcredito > 0)
							AND comprobante_det.tipo_comp <> 100
							AND comprobante_det.tipo_comp <> 101
							AND comprobante_det.tipo_comp <> 103
							AND comprobante_det.tipo_comp <> 102
							AND comprobante_det.tipo_comp <> 104
							AND comprobante_det.cuenta!=''
							AND comprobante_det.tipo_comp <> 7  $critcons $critcons2
							AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
							AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
							AND comprobante_det.centrocosto like '%$_POST[cc]%'
							GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
							ORDER BY comprobante_det.cuenta";

						foreach ($bases as $key => $base) {
							$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
							$linkmulti->set_charset("utf8");
							$res = mysqli_query($linkmulti, $sqlr3);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								$pctasb["$row[0]"][0] = $row[0];
								$pctasb["$row[0]"][2] += $row[1];
							}
						}

						/* $res=mysqli_query($linkbd_v7, $sqlr3);
							//  sort($pctasb[]);
							while ($row =mysqli_fetch_row($res))
							{
								$pctasb["$row[0]"][0]=$row[0];
								$pctasb["$row[0]"][1]+=$row[1];
							} */
					}
					/*$sqlr3="SELECT DISTINCT
								SUBSTR(comprobante_det.cuenta,1,$tam),
								sum(comprobante_det.valdebito)-
								sum(comprobante_det.valcredito)
							FROM comprobante_det, comprobante_cab
							WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
								AND comprobante_det.numerotipo = comprobante_cab.numerotipo
								AND comprobante_cab.estado = 1
								AND (   comprobante_det.valdebito > 0
									OR comprobante_det.valcredito > 0)
								AND comprobante_det.tipo_comp <> 7
								AND comprobante_cab.fecha BETWEEN '' AND '$fechafa2'
								AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
								AND comprobante_det.centrocosto like '%$_POST[cc]%'
								GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";
						$res=mysql_query($sqlr3,$linkbd);
						// echo $sqlr3;
						//  sort($pctasb[]);
						while ($row =mysql_fetch_row($res))
						{
						$pctasb["$row[0]"][0]=$row[0];
						$pctasb["$row[0]"][1]+=$row[1];
						} */

					// MOVIMIENTOS DEL PERIODO
					$sqlr3 = "SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito)-
						sum(comprobante_det.valcredito)
						FROM comprobante_det, comprobante_cab
						WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (comprobante_det.valdebito > 0
						OR comprobante_det.valcredito > 0)
						AND comprobante_cab.fecha BETWEEN '$fechaf3' AND '$fechaf4'
						AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 AND comprobante_det.tipo_comp <> 13 " . $critcons . " " . $critconscierre . "
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
						$busqueda
						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";

					foreach ($bases as $key => $base) {
						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][1] += $row[1];
						}
					}

					//**** SALDO INICIAL ***
					$sqlr3 = "SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito)-
						sum(comprobante_det.valcredito)
     					FROM comprobante_det, comprobante_cab
    					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (comprobante_det.valdebito > 0
               			OR comprobante_det.valcredito > 0)
						AND comprobante_det.tipo_comp = $tipo_comp
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
		  		  		AND comprobante_det.centrocosto like '%$_POST[cc]%' " . $critcons . " " . $critcons2 . "
		  				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
   						ORDER BY comprobante_det.cuenta";

					foreach ($bases as $key => $base) {
						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][1] += $row[1];
						}
					}

					/* $res=mysqli_query($linkbd_v7, $sqlr3);
  						// echo $sqlr3;
						while ($row =mysqli_fetch_row($res))
						{
							$pctasb["$row[0]"][0]=$row[0];
							$pctasb["$row[0]"][2]=$row[1];
 						} */
					//*******MOVIMIENTOS PREVIOS PERIODO

					if ($fechafa3 >= '2018-01-01') {
						$fecini = '2018-01-01';
						$sqlr3 = "SELECT DISTINCT
							SUBSTR(comprobante_det.cuenta,1,$tam),
							sum(comprobante_det.valdebito)-
							sum(comprobante_det.valcredito)
							FROM comprobante_det, comprobante_cab
							WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
							AND comprobante_det.numerotipo = comprobante_cab.numerotipo
							AND comprobante_cab.estado = 1
							AND (comprobante_det.valdebito > 0
							OR comprobante_det.valcredito > 0)
							AND comprobante_det.tipo_comp <> 100
							AND comprobante_det.tipo_comp <> 101
							AND comprobante_det.tipo_comp <> 103
							AND comprobante_det.tipo_comp <> 102
							AND comprobante_det.tipo_comp <> 104
							AND comprobante_det.cuenta!=''
							AND comprobante_det.tipo_comp <> 7 $critcons $critcons2
							AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa3'
							AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
							AND comprobante_det.centrocosto like '%$_POST[cc]%'
							GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
							ORDER BY comprobante_det.cuenta";

						foreach ($bases as $key => $base) {
							$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
							$linkmulti->set_charset("utf8");
							$res = mysqli_query($linkmulti, $sqlr3);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								$pctasb["$row[0]"][0] = $row[0];
								$pctasb["$row[0]"][1] += $row[1];
							}
						}
					}
					/*
   						$res=mysqli_query($linkbd_v7, $sqlr3);
						// echo $sqlr3;
						//  sort($pctasb[]);
						while ($row = mysqli_fetch_row($res))
						{
							$pctasb["$row[0]"][0]=$row[0];
							$pctasb["$row[0]"][2]+=$row[1];
 						} */

					for ($y = 0; $y < $_POST['nivel']; $y++) {
						if (!isset($niveles[$y - 1])) {
							continue;
						}
						$lonc = count($pctasb);
						//foreach($pctasb as $k => $valores )
						$k = 0;
						// echo "lonc:".$lonc;
						//   while($k<$lonc)
						foreach ($pctasb as $k => $valores) {
							if (strlen($pctasb[$k][0]) >= $niveles[$y - 1]) {
								$ncuenta = substr($pctasb[$k][0], 0, $niveles[$y - 1]);
								if ($ncuenta != '') {
									//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];
									$pctasb["$ncuenta"][0] = $ncuenta;
									$pctasb["$ncuenta"][1] += $pctasb[$k][1];
									$pctasb["$ncuenta"][2] += $pctasb[$k][2];
									//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];
								}
							}
							$k++;
						}
					}
					$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicial double,debito double,credito double,saldofinal double)";
					mysqli_query($linkbd_v7, $sqlr);
					$i = 1;
					foreach ($pctasb as $k => $valores) {
						if (($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0) || ($pctasb[$k][2] < 0 || $pctasb[$k][2] > 0)) {
							//echo "<br> hola $k --> ".$pctasb[$k][1];
							$nomc = existecuentanicsp($pctasb[$k][0]);
							$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,saldofinal) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "'," . $pctasb[$k][1] . "," . $pctasb[$k][2] . ")";
							// $sqlr="insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal) values($i,'".$pctasb[$k][0]."','".$nomc."',".$viva.",".$pctasb[$k][2].",".$pctasb[$k][3].",".$saldofinal.")";
							mysqli_query($linkbd_v7, $sqlr);
							//echo "<br>".$sqlr;
							$i += 1;
						}
						//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];
					}
					$sqlr = "select *from usr_session order by cuenta";
					$res = mysqli_query($linkbd_v7, $sqlr);
					$_POST['tsaldoant'] = 0;
					$_POST['tsaldofinal'] = 0;
					$cuentachipno = [];
					$namearch2 = "archivos/VARIACIONES_TRIMESTRALES.txt";
					$Descriptor2 = fopen($namearch2, "w+");
					fputs($Descriptor2, "S\t" . $_POST['codent'] . "\t" . $_POST['periodo'] . "\t" . $_POST['vigencias'] . "\tCGN2016C01_VARIACIONES_TRIMESTRALES_SIGNIFICATIVAS\r\n");

					$namearch = "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv";
					$Descriptor1 = fopen($namearch, "w+");
					fputs($Descriptor1, "CODIGO;CUENTA;SALDO ANTERIOR;SALDO FINAL\r\n");
					$co = 'saludo1a';
					$co2 = 'saludo2';
					$totalrelativo = 0;
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {	  //echo "hola ".$row["saldofinal"];
						if (strlen($row["cuenta"]) == 6) {
							$sqlrchip = "select count(*) from chipcuentas where cuenta='" . $row['cuenta'] . "'";
							$reschip = mysqli_query($linkbd_v7, $sqlrchip);
							$rowchip = $reschip instanceof \mysqli_result ? mysqli_fetch_row($reschip) : null;
							if ($rowchip[0] == 0) {
								$cuentachipno[] = $row["cuenta"];
								// $ncuentachipno[]=buscacuenta($row[1]);
							}
						}
						$negrilla = "style='font-weight:bold'";
						$notas = "";
						if (strlen($row["cuenta"]) == ($dignivmax)) {
							// $negrilla=" ";
							//$_POST[tsaldoant]+=$row[3];
							//$_POST[tdebito]+=$row[4];
							//$_POST[tcredito]+=$row[5];
						}
                        $vigChip = \App\LegacyNumber::of($_POST['vigencias']) - 1;
                        $sqlc = "select * from cuentasaldos where cuenta='$row[cuenta]' and trimestre='$_POST[nperiodo]' and vigencia='$vigChip'";
                        $resc = mysqli_query($linkbd_v7, $sqlc);
                        $rowc = $resc instanceof \mysqli_result ? mysqli_fetch_assoc($resc) : null;

                        if($row["cuenta"] === '310902'){
                            $row["saldofinal"] = $row["saldofinal"] * -1;
                        }else if(str_starts_with($row["cuenta"], '2') || str_starts_with($row["cuenta"], '3') || str_starts_with($row["cuenta"], '4')){
                            $row["saldofinal"] = abs($row["saldofinal"]);
                        }
						$totalrelativo = $row["saldofinal"] - $rowc["saldofinal"];
						if ($niveles[\App\LegacyNumber::of($_POST['nivel']) - 1] == strlen($row["cuenta"])) {
							$notas = "<a onClick=\"despliegamodal2('visible',2,'" . $row['cuenta'] . "','" . $totalrelativo . "');\" title='Notas'><img src='imagenes/notavariaciones.png' style='width:20px; cursor:pointer'></a>";
							$sq = "SELECT cuenta FROM conta_notas WHERE vigencia='$_POST[vigencias]' AND cuenta='" . $row['cuenta'] . "' AND periodo='$_POST[periodo]'";
							$re = mysqli_query($linkbd_v7, $sq);
							$ro = $re instanceof \mysqli_result ? mysqli_fetch_row($re) : null;
							if ($ro[0] == '') {
								$notas = "<a onClick=\"despliegamodal2('visible',2,'" . $row['cuenta'] . "','" . $totalrelativo . "');\" title='Notas'><img src='imagenes/notaf.png' style='width:20px; cursor:pointer'></a>";
							}

							$negrilla = " ";
							$_POST['tsaldoant'] = \App\LegacyNumber::of($_POST['tsaldoant']) + ($rowc["saldofinal"]);
							$_POST['tsaldofinal'] = \App\LegacyNumber::of($_POST['tsaldofinal']) + ($row["saldofinal"]);
						}
						$total = (($row["saldofinal"] - $rowc["saldofinal"]) / $rowc["saldofinal"]) * 100;
						$estilo = '';
						if (abs($total) > 15) {
							$estilo = 'background-color:yellow;';
						}


						echo "<tr class='$co' style='text-transform:uppercase; $estilo' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
							onMouseOut=\"this.style.backgroundColor=anterior\" >
							<td align='center' width='8%' $negrilla>" . $row['cuenta'] . "</td>
							<td align='center'  width='25%' $negrilla>" . $row['nombrecuenta'] . "</td>
							<td align='center'  width='12%' $negrilla align='right'>" . number_format((float) ($rowc["saldofinal"] ?? 0), 2, ".", ",") . "</td>
							<td align='center' width='12%' $negrilla align='right'>" . number_format((float) ($row["saldofinal"] ?? 0), 2, ".", ",") . "</td>
							<td align='center' width='7%' $negrilla> " . number_format((float) ($totalrelativo ?? 0), 2, ",", ".") . " </td>
							<td align='center' width='7%' $negrilla> " . number_format((float) ($total ?? 0), 2, ",", ".") . " %</td>
							<td align='center' width='7%'>$notas</td>";
						echo "<input type='hidden' name='dcuentas[]' value= '" . $row["cuenta"] . "'>
									<input type='hidden' name='dncuentas[]' value= '" . $row["nombrecuenta"] . "'>
									<input type='hidden' name='dsaldoant[]' value= '" . round($rowc["saldofinal"], 2) . "'>
									<input type='hidden' name='dsaldo[]' value= '" . round($row["saldofinal"], 2) . "'>
								</td>
							</tr>";
						fputs($Descriptor1, $row["cuenta"] . ";" . $row["nombrecuenta"] . ";" . number_format((float) ($rowc["saldofinal"] ?? 0), 3, ",", "") . ";" . number_format((float) ($row["saldofinal"] ?? 0), 3, ",", "") . "\r\n");

						fputs($Descriptor2, "D\t" . $row["cuenta"] . "\t" . $row["nombrecuenta"] . "\t" . round($rowc["saldofinal"], 2) . "\t" . round($row["saldofinal"], 2) . "\r\n");
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
						$i = 1 + $i;
					}
					fclose($Descriptor1);
					fclose($Descriptor2);
					echo "<tr class='$co'>
							<td colspan='2'>
							</td>
							<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ",") . "
								<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'>
							</td>
							<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ",") . "
								<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'>
							</td>


						</tr>";
					$horafin = date('h:i:s');
					//echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
				}

				if (\App\LegacyNumber::of($_POST['vchip']) == 1) {
			?>
					<div class="inicio">
						<div class="titulos">ERROR CUENTAS INEXISTENTES VALIDACION CHIP: <input type="text" name="erroresent" size="5" value="<?php echo count($cuentachipno) ?>" readonly></div>
					<?php
				}

				foreach ($cuentachipno as $cch) {
					$ncta = existecuenta($cch);
					//echo "<div class='saludo3'>".strtoupper($cch)."  -  ".strtoupper($ncta)."</div>";
				}
					?>
					</div>
				<?php
			}
			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
			if (\App\LegacyNumber::of($_POST['gbalance']) == 1 && $_POST['gchip'] != '1') {
				$fechab = date('Y-m-d');
				$sqlr = "Delete from chipcarga_cab where vigencia=$_POST[vigencias] and periodo=$_POST[periodo]";
				mysqli_query($linkbd_v7, $sqlr);
				$sqlr = "Delete from chipcarga_det where vigencia=$_POST[vigencias] and periodo=$_POST[periodo]";
				mysqli_query($linkbd_v7, $sqlr);
				$sqlr = "insert into chipcarga_cab (entidad, nombre_entidad, vigencia, fecha, periodo, estado) values ('$_POST[nitentidad]','$_POST[entidad]','$_POST[vigencias]','$fechab','$_POST[periodo]','S') ";
				mysqli_query($linkbd_v7, $sqlr);
				//echo "Error".mysql_error($linkbd);
				$cerror = 0;
				$cexit = 0;
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					$sqlr = "insert into chipcarga_det (entidad, vigencia, periodo, cuenta, saldoinicial, debitos, creditos, saldofinal, saldofincte, saldofincteno) values ('$_POST[nitentidad]','$_POST[vigencias]','$_POST[periodo]'," . $_POST['dcuentas'][$x] . "," . $_POST['dsaldoant'][$x] . "," . $_POST['ddebitos'][$x] . "," . $_POST['dcreditos'][$x] . "," . $_POST['dsaldo'][$x] . ",'','') ";
					if (mysqli_query($linkbd_v7, $sqlr)) {
						$cexit += 1;
					} else {
						$cerror += 1;
						//echo "$sqlr<br>Error".mysql_error($linkbd);
					}
				}
				echo "<div class='inicio'>CUENTAS INSERTADAS:" . $cexit . " <img src='imagenes\confirm.png'></div>";
				echo "<div class='inicio'>CUENTAS NO INSERTADAS:" . $cerror . " <img src='imagenes\alert.png'></div>";
			}
			//**FIN PASO 2
			//***** PASO 3 ****
			//**** FIN PASO 3 ****
			//***** PASO 3 ****
				?>

				<table class="inicio">
					<tr class="saludo3">
						<td></td>
						<td></td>
						<td><?php echo $totalsalini ?></td>
						<td><?php echo $totaldeb ?></td>
						<td><?php echo $totalcred ?></td>
						<td><?php echo $totalsalfin ?> <input type="hidden" name="gchip" value="<?php //echo $_POST[gchip] 
																								?>"></td>
					</tr>
				</table>
		</div>

		<!--    Archivo CSV    -->
		<?php
		if ($_POST['gchip'] == '1') {
			$namearch2 = "archivos/VARIACIONES_TRIMESTRALES.txt";
			$Descriptor2 = fopen($namearch2, "w+");
			fputs($Descriptor2, "S\t" . $_POST['codent'] . "\t" . $_POST['periodo'] . "\t" . $_POST['vigencias'] . "\tCGN2016C01_VARIACIONES_TRIMESTRALES_SIGNIFICATIVAS\r\n");

			$namearch = "archivos/" . $_SESSION['usuario'] . "VARIACIONES-TRIMESTRALES-$_POST[periodo].csv";
			$Descriptor1 = fopen($namearch, "w+");
			fputs($Descriptor1, "S;" . $_POST['codent'] . ";" . $_POST['periodo'] . ";" . $_POST['vigencias'] . ";CGN2016C01_VARIACIONES_TRIMESTRALES_SIGNIFICATIVAS\r\n");
			$sqlr = "SELECT cuenta,notas,saldofinal FROM conta_notas WHERE vigencia='" . $_POST['vigencias'] . "' AND periodo='" . $_POST['periodo'] . "'";
			$res = mysqli_query($linkbd_v7, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$ncuentas = substr($row[0], 0, 1) . "." . substr($row[0], 1, 1) . "." . substr($row[0], 2, 2) . "." . substr($row[0], 4, 2);
				fputs($Descriptor1, "D;" . $ncuentas . ";" . $row[1] . ";" . round($row[2], 2) . "\r\n");
				fputs($Descriptor2, "D\t" . $ncuentas . "\t" . $row[1] . "\t" . round($row[2], 2) . "\r\n");
			}
		?>
			<div class='inicio'>Formato CHIP da Click <a href="<?php echo "archivos/" . $_SESSION['usuario'] . "VARIACIONES-TRIMESTRALES-$_POST[periodo].csv"; ?>" target="_blank"><img src="imagenes/csv.png" alt="csv"></a> </div>
		<?php
		}
		?>

		<!-- <div class='inicio'>Guardar y Finalizar Consolidado <input name="finalizar" type="button" value="Finalizar" onClick="guardarchip()" ></div>      -->

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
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