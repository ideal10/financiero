<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";
	require 'Helpers/HelperVarios.php';
	require 'Librerias/core/Helpers.php';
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
	<title>IDEAL 10 SAS - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.fecha.value != '') {
				Swal.fire({
					icon: 'question',
					title: '¿Esta Seguro de Reflejar?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed) {
							document.form2.oculto.value = 2;
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire({
								icon: 'info',
								title: 'No se guardo',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Faltan datos para poder Reflejar',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "cont-industriaver-reflejar.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "cont-industriaver-reflejar.php";
				document.form2.submit();
			}
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			document.form2.action = "cont-industriaver-reflejar.php";
			document.form2.submit();
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='cont-buscaindustria-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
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
			<button type="button" onclick="location.href='<?=URL?>/contabilidad/herramientas/reflejar/menu'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		$anios = [];
		$bloqueos = [];

		$sqlr = "SELECT * FROM admbloqueoanio";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$anios[] = $row[0];
			$bloqueos[] = $row[1];
		}
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		if ($_GET['consecutivo'] != "") {
			echo "<script>document.getElementById('codrec').value='{$_GET['consecutivo']}';</script>";
		}
		if ($_POST['oculto'] == "") {
			$sqlr = "SELECT tmindustria,desindustria,desavisos,desbomberil,intindustria,intavisos,intbomberil FROM tesoparametros";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['salariomin'] = $row[0];
				$_POST['descunidos'] = "$row[1]$row[2]$row[3]";
				$_POST['intecunidos'] = "$row[4]$row[5]$row[6]";
			}
			$sqlr = "SELECT max(id_industria) FROM tesoindustria ";
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['maximo'] = $r[0];
			if ($_POST['codrec'] != "" || $_GET['consecutivo'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "SELECT * FROM tesoindustria WHERE id_industria='{$_POST['codrec']}'";
				} else {
					$sqlr = "SELECT * FROM tesoindustria WHERE id_industria='{$_GET['consecutivo']}'";
				}
			} else {
				$sqlr = "SELECT max(id_industria) FROM tesoindustria";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['idcomp'] = $r[0];
			$_POST['ncomp'] = $r[0];
			$check1 = "checked";
			$_POST['valor'] = 0;
		}
		$sqlr = "SELECT * FROM tesoindustria WHERE id_industria='{$_POST['idcomp']}'";
		$res = mysqli_query($linkbd, $sqlr);
		$consec = 0;
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			
			$_POST['vigencia'] = $r[2];
			$_POST['fecha'] = $r[1];
			$_POST['idcomp'] = $r[0];
			$_POST['ageliquida'] = $r[3];
			$_POST['tipomov'] = $r[4];
			$_POST['tercero'] = $r[5];
			$_POST['ntercero'] = buscatercero($r[5]);
			$_POST['tipo_impuesto'] = $r[16];

			$estados = [
				'N' => 'ANULADO',
				'P' => 'PAGO',
				'S' => 'ACTIVO',
				'H' => 'HISTORIAL',
			];

			$_POST['estadoc'] = $estados[$r[7] ?? ''] ?? '';
			
			$sqlr = "SELECT * FROM tesoindustria_det WHERE id_industria='{$_POST['idcomp']}'";
			$res2 = mysqli_query($linkbd, $sqlr);
			while ($r2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
				$_POST['industria'] = $r2[1];
				$_POST['avisos'] = $r2[2];
				$_POST['sanciones'] = $r2[5];
				$_POST['retenciones'] = $r2[4];
				$_POST['bomberil'] = $r2[3];
				$_POST['valortotal'] = $r2[30];
				$_POST['intereses'] = $r2[25];
				$_POST['interesesind'] = $r2[26];
				$_POST['interesesavi'] = $r2[27];
				$_POST['interesesbom'] = $r2[28];
				$_POST['antivigant'] = $r2[10];
				$_POST['antivigact'] = $r2[11];
				$_POST['saldopanterior'] = $r2[20];
				$_POST['saldopagar'] = $r2[8];
				$_POST['descuenindus'] = $r2[22];
				$_POST['descuenaviso'] = $r2[23];
				$_POST['descuenbombe'] = $r2[24];
				$_POST['pagoVoluntario'] = $r2[31];
				$_POST['autoretenciones'] = $r2[19];
				$_POST['seguridad'] = $r2[18];
				$_POST['unidadesComerciales'] = $r2[15];
				if (($r2[22] + $r2[23] + $r2[24]) > 0) {
					$_POST['descuenindus'] = $r2[22]; //descuento industria
					$_POST['descuenaviso'] = $r2[23]; //descuento avisos
					$_POST['descuenbombe'] = $r2[24]; //descuento bomberil
				} else {
					if ($r2[13] > 0) {
						if (buscaconcontalbles('02', 'P14', $vigusu) > 0) {
							if (substr($_POST['descunidos'], -3, 1) == 'S') {
								if ($row[22] > 0) {
									$_POST['descuenindus'] = $row[22];
								} else {
									$_POST['descuenindus'] = $r2[1] * ($r2[13] / 100);
								}
							} else {
								$_POST['descuenindus'] = 0;
							}
						} else {
							$_POST['descuenindus'] = 0;
						}
						if (buscaconcontalbles('02', 'P15', $vigusu) > 0) {
							if (substr($_POST['descunidos'], -2, 1) == 'S') {
								if ($row[23] > 0) {
									$_POST['descuenaviso'] = $row[23];
								} else {
									$_POST['descuenaviso'] = $r2[2] * ($r2[13] / 100);
								}
							} else {
								$_POST['descuenaviso'] = 0;
							}
						} else {
							$_POST['descuenaviso'] = 0;
						}
						if (buscaconcontalbles('02', 'P10', $vigusu) > 0) {
						if (str_ends_with($_POST['descunidos'], 'S')) {
								if ($row[24] > 0) {
									$_POST['descuenbombe'] = $row[24];
								} else {
									$_POST['descuenbombe'] = $r2[3] * ($r2[13] / 100);
								}
							} else {
								$_POST['descuenbombe'] = 0;
							}
						} else {
							$_POST['descuenbombe'] = 0;
						}
					}
				}
			}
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
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		
		<input type="hidden" name="anioact" id="anioact" value="<?php echo $_POST['anioact'] ?>">
		<div class="tabsic">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Base</label>
				<div class="content">
					<table class="inicio" align="center">
						<tr>
							<td class="titulos" colspan="8">Liquidar Industria y Comercio</td>
							<td style="width:7%" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td style="width:2.5cm" class="saludo1">N&uacute;mero Comp:</td>
							<td style="width:10%">
								<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
								<input type="text" name="idcomp" style="width:50%;" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" onKeyUp="return tabular(event,this)" onBlur="validar2();" />
								<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>" />
								<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
								<input type="hidden" value="a" name="atras" />
								<input type="hidden" value="s" name="siguiente" />
								<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
								<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec" />
							</td>
							<td style="width:2.5cm" class="saludo1">Fecha:</td>
							<td style="width:30%">
								<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="width:30%" onKeyUp="return tabular(event,this)" readonly />
								<?php

									$valuees = $_POST['estadoc'] ?? '';

									$estilos = [
										'ACTIVO'    => 'width:30%; background-color:#0CD02A; color:white; text-align:center;',
										'ANULADO'   => 'width:30%; background-color:#FF0000; color:white; text-align:center;',
										'PAGO'      => 'width:30%; background-color:#00472D; color:white; text-align:center;',
										'HISTORIAL' => 'width:30%; background-color:#04b4b4; color:white; text-align:center;',
									];

									$stylest = $estilos[$valuees] ?? '';
									$valueesSeguro = htmlspecialchars($valuees, ENT_QUOTES, 'UTF-8');
									echo "<span style='display:inline-block; $stylest'>$valueesSeguro</span>";

								
								?>
								<input name="estadoc" type="hidden" id="estadoc" value="<?php echo $_POST['estadoc'] ?>"/>
							</td>
							<td style="width:4cm" class="saludo1">Tipo:</td>
							<td style="width:10%">
								<select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)">
									<?php
										$tiposMov = [
											'2' => 'Normal',
											'3' => 'Correccion',
											'4' => 'Clausura',
											'5' => 'Vigencia Anterior',
										];

										$tipomovActual = $_POST['tipomov'] ?? '';
										$textoTipomov   = $tiposMov[$tipomovActual] ?? null;

										if ($textoTipomov !== null) {
											$valorSeguro  = htmlspecialchars($tipomovActual, ENT_QUOTES, 'UTF-8');
											$textoSeguro  = htmlspecialchars($textoTipomov,   ENT_QUOTES, 'UTF-8');
											echo "<option value='$valorSeguro' selected>$textoSeguro</option>";
										}
									?>
								</select>
							</td>
							<td style="width:2cm" class="saludo1">A&ntilde;o Liquidar:</td>
							<td style="width:10%">
								<input type="text" id="ageliquida" name="ageliquida" style="width:100%; text-align:center" value="<?php echo $_POST['ageliquida'] ?>" readonly />
								<input type="hidden" id="vigencia" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" />
							</td>

						</tr>
						<tr>
							<td class="saludo1">NIT/Cedula: </td>
							<td>
								<input id="tercero" type="text" name="tercero" style="width:100%" value="<?php echo $_POST['tercero'] ?>" readonly>
							</td>
							<td class="saludo1">Contribuyente:</td>
							<td>
								<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" size="50" onKeyUp="return tabular(event,this) " readonly />
								<input type="hidden" value="0" name="bt" />
								<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>" />
								<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>" />
								<input type="hidden" value="1" name="oculto" />
							</td>
							<td class="saludo1">.: Tipo Liquidación:</td>
							<td colspan="3">
								<select name="tipo_impuesto" id="tipo_impuesto" style="width:100%">
									<?php
										$tiposImp = [
											'01' => 'IMPUESTO INDUSTRIA Y COMERCIO SOBRE ACT COMERCIALES',
											'02' => 'IMPUESTO INDUSTRIA Y COMERCIO SOBRE ACT INDUSTRIALES',
											'03' => 'IMPUESTO INDUSTRIA Y COMERCIO SOBRE ACT DE SERVICIOS',
										];

										$tipoImpActual = $_POST['tipo_impuesto'] ?? '';
										$textoTiposImp = $tiposImp[$tipoImpActual] ?? null;

										if ($textoTiposImp !== null) {
											$valorSeguroTI  = htmlspecialchars($tipoImpActual, ENT_QUOTES, 'UTF-8');
											$textoSeguroTI  = htmlspecialchars($textoTiposImp,   ENT_QUOTES, 'UTF-8');
											echo "<option value='$valorSeguroTI' selected>$textoSeguroTI</option>";
										}
									
									?>
								</select>
							</td>

						</tr>
					</table>
					<table class="inicio">
						<tr>
							<td class="titulos2">C&oacute;digo</td>
							<td class="titulos2">Actividad</td>
							<td class="titulos2">Ingreso Actividad</td>
							<td class="titulos2">Tarifa x mil</td>
							<td class="titulos2">Valor</td>
						</tr>
						<?php
						$totaldes = 0;
						$sqlr = "SELECT * FROM tesoindustria_ciiu WHERE id_industria='{$_POST['idcomp']}'";
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$nomciiu = buscacodigociiu($row[1]);
							echo "<tr class='$iter'>
										<td class='icoop' style='width:10%'>$row[1]</td>
										<td class='icoop'>$nomciiu</td>
										<td class='icoop' style='width:10%' align='right'>" . number_format((float) ($row[3] ?? 0), 2, ',', '.') . "</td>
										<td class='icoop' style='width:10%' align='center'>$row[2]</td>
										<td class='icoop' style='width:10%' align='right'>" . number_format((float) ($row[4] ?? 0), 2, ',', '.') . "</td>
									</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$totaldes = $totaldes + ($row[4]);
						}
						?>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Sanciones</label>
				<div class="content">
					<table class="inicio" align="center">
						<tr>
							<td class="titulos" colspan="8">Sanciones</td>
							<td style="width:7%" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td class="titulos2">Sancion</td>
							<td class="titulos2">%</td>
							<td class="titulos2">Valor</td>
						</tr>
						<?php
						$totaldes = 0;
						for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {
							echo "<tr>
										<td class='saludo2'>
											<input name='dndescuentos[]' value='{$_POST['dndescuentos'][$x]}' type='text' size='100' readonly>
											<input name='ddescuentos[]' value='{$_POST['ddescuentos'][$x]}' type='hidden'>
										</td>
									</tr>";
						}
						?>
					</table>
				</div>
			</div>
		</div>
		<div class="subpantallac">
			<table class="inicio">
				<tr>
					<td colspan="2" class="titulos">Liquidaci&oacute;n Privada</td>
				</tr>
				<tr>
					<td width="21%" class="saludo1">Industria y Comercio</td>
					<td class="saludo2" width="79%">
						<input id="industria" name="industria" type="text" value="<?php echo number_format((float) ($_POST['industria'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Avisos y Tableros</td>
					<td class="saludo2">
						<input id="avisos" name="avisos" type="text" value="<?php echo number_format((float) ($_POST['avisos'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Recargo Bomberil</td>
					<td class="saludo2">
						<input id="bomberil" name="bomberil" type="text" value="<?php echo number_format((float) ($_POST['bomberil'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Anticipo Vigencia Actual</td>
					<td class="saludo2">
						<input id="antivigact" name="antivigact" type="text" value="<?php echo number_format((float) ($_POST['antivigact'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Anticipo Vigencia Anterior</td>
					<td class="saludo2">
						<input id="antivigant" name="antivigant" type="text" value="<?php echo number_format((float) ($_POST['antivigant'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Saldo a favor del periodo Anterior sin solicitud...:</td>
					<td class="saludo2">
						<input id="saldopanterior" name="saldopanterior" type="text" value="<?php echo number_format((float) ($_POST['saldopanterior'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Retenciones</td>
					<td class="saludo2">
						<input id="retenciones" name="retenciones" type="text" value="<?php echo number_format((float) ($_POST['retenciones'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>

					</td>
				</tr>
				<tr>
					<td class="saludo1">Autoretenciones</td>
					<td class="saludo2">
						<input id="autoretenciones" name="autoretenciones" type="text" value="<?php echo number_format((float) ($_POST['autoretenciones'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>

					</td>
				</tr>
				<tr>
					<td class="saludo1">Sanciones</td>
					<td class="saludo2">
						<input type="text" id="sanciones" name="sanciones" value="<?php echo number_format((float) ($_POST['sanciones'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Descuento Industria</td>
					<td class="saludo2">
						<input id="descuenindus" name="descuenindus" type="text" value="<?php echo number_format((float) ($_POST['descuenindus'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Descuento Avisos y Tableros</td>
					<td class="saludo2">
						<input id="descuenaviso" name="descuenaviso" type="text" value="<?php echo number_format((float) ($_POST['descuenaviso'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Descuento Bomberil</td>
					<td class="saludo2">
						<input id="descuenbombe" name="descuenbombe" type="text" value="<?php echo number_format((float) ($_POST['descuenbombe'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Valor Total</td>
					<td class="saludo2">
						<input id="valortotal" name="valortotal" type="text" value="<?php echo number_format((float) ($_POST['valortotal'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Intereses</td>
					<td class="saludo2">
						<input type="text" id="intereses" name="intereses" value="<?php echo number_format((float) ($_POST['intereses'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Pago Voluntario</td>
					<td class="saludo2">
						<input id="pagoVoluntario" name="pagoVoluntario" type="text" value="<?php echo number_format((float) ($_POST['pagoVoluntario'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Saldo a Pagar</td>
					<td class="saludo2">
						<input id="saldopagar" name="saldopagar" type="text" value="<?php echo number_format((float) ($_POST['saldopagar'] ?? 0), 2, ',', '.') ?>" style="text-align:right;" readonly>
					</td>
				</tr>
				<input type="hidden" name="interesesind" id="interesesind" value="<?php echo $_POST['interesesind']; ?>" />
				<input type="hidden" name="interesesavi" id="interesesavi" value="<?php echo $_POST['interesesavi']; ?>" />
				<input type="hidden" name="interesesbom" id="interesesbom" value="<?php echo $_POST['interesesbom']; ?>" />
				<input type="hidden" name="unidadesComerciales" id="unidadesComerciales" value="<?php echo $_POST['unidadesComerciales']; ?>" />
				<?php
				$_POST['totalc'] = 0;
				for ($x = 0; $x < count((array) $_POST['dbancos']); $x++) {
					echo "
							<tr>
								<td class='saludo2'>
									<input name='dccs[]' value='{$_POST['dccs'][$x]}' type='text' size='4' readonly>
								</td>
								<td class='saludo2'>
									<input name='dconsig[]' value='{$_POST['dconsig'][$x]}' type='text' >
								</td>
								<td class='saludo2'>
									<input name='dcts[]' value='{$_POST['dcts'][$x]}' type='hidden' >
									<input name='dbancos[]' value='{$_POST['dbancos'][$x]}' type='hidden' >
									<input name='dcbs[]' value='{$_POST['dcbs'][$x]}' type='text' size='45'>
								</td>
								<td class='saludo2'>
									<input name='dnbancos[]' value='{$_POST['dnbancos'][$x]}' type='text' size='50'>
								</td>
								<td class='saludo2'>
									<input name='dvalores[]' value='{$_POST['dvalores'][$x]}' type='text' size='15'>
								</td>
								<td class='saludo2'>
									<input type='checkbox' name='liquidaciones' value='1'>
								</td>
							</tr>";
					$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
				}
				$resultado = convertir($_POST['saldopagar']);
				$_POST['letras'] = "$resultado PESOS M/CTE";
				echo "
						<tr>
							<td class='saludo2'  >Son: </td>
							<td><input name='letras' type='text' value='{$_POST['letras']}' size='90' readonly></td>
						</tr>";
				?>
			</table>
		</div>
		<input type="hidden" name="descunidos" id="descunidos" value="<?php echo $_POST['descunidos']; ?>" />
		<input type="hidden" name="intecunidos" id="intecunidos" value="<?php echo $_POST['intecunidos']; ?>" />
		<?php
		if ($_POST['oculto'] == '2') {
			if($_POST['estadoc'] != "HISTORIAL"){
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$anioact = explode("-", $_POST['fecha']);
				$_POST['anioact'] = $anioact[0];
				for ($x = 0; $x < count($anios); $x++) {
					if ($_POST['anioact'] == $anios[$x]) {
						if ($bloqueos[$x] == 'S') {
							$bloquear = "S";
						} else {
							$bloquear = "N";
						}
					}
				}
				if ($bloquear == "N") { //*********************CREACION DE LA LIQUIDACION ***************************
					if ($_POST['estadoc'] == 'ANULADO') {
						$sqlr = "UPDATE comprobante_cab SET estado=0 WHERE tipo_comp=3 AND numerotipo='{$_POST['idcomp']}'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE comprobante_det SET valcredito=0, valcredito=0 WHERE tipo_comp=3 AND numerotipo='{$_POST['idcomp']}'";
						mysqli_query($linkbd, $sqlr);
					} else {
						$sumtop = $_POST['industria'] + $_POST['avisos'] + $_POST['bomberil'] - $_POST['descuenindus'] - $_POST['descuenaviso'] - $_POST['descuenbombe'] - $_POST['antivigant'] - $_POST['saldopanterior'] - $_POST['retenciones'] - $_POST['autoretenciones'] + $_POST['sanciones'] + $_POST['pagoVoluntario'] + $_POST['unidadesComerciales'];
						$totalica = $_POST['industria'] + $_POST['antivigact'] - $_POST['descuenindus'] + $_POST['pagoVoluntario'] + $_POST['seguridad'] + $_POST['unidadesComerciales'];
						$totalbombe = $_POST['bomberil'] - $_POST['descuenbombe'];
						$totalavisos = $_POST['avisos'] - $_POST['descuenaviso'];
						$totalRetenciones = $_POST['retenciones'] + $_POST['autoretenciones'] + $_POST['antivigant'] + $_POST['saldopanterior'];
						$totalretencionica = $totalretencionavisos = $totalretencionbomberil = 0;
						$restem1 = $totalica - $totalRetenciones;
						$totalVigenciaAnterior = $_POST['antivigant'];
						$totalVigenciaAnteriorica = $totalVigenciaAnterioravisos = $totalVigenciaAnteriorbomberil = 0;

						if ($restem1 >= 0) { 
							$totalretencionica = $totalRetenciones;
							
						} else {
							$totalretencionica = $totalica;
							if ($totalavisos > 0) {
								$restem2 = $totalavisos + $restem1; 
								if ($restem2 >= 0) {
									$totalavisos = $restem2;
									$totalretencionavisos = $totalRetenciones - $totalica; 
								} else {
									$totalretencionavisos = $totalavisos;
									if ($totalbombe > 0) {
										$restem3 = $totalbombe + $restem2; 
										if ($restem3 > 0) {
											$totalbombe = $restem3;
											$totalretencionbomberil = $totalRetenciones - $totalica - $totalavisos;
										} else {
											$totalretencionbomberil = $totalbombe;
											
										}
									}
								}
							} else if ($totalbombe > 0){
								$restem3 = $totalbombe + $restem1;
								if ($restem3 > 0) {
									$totalbombe = $restem3;
									$totalretencionbomberil = $_POST['retenciones'] + $_POST['autoretenciones'] - $totalica - $totalavisos;
								} else {
									$totalbombe = 0;
								}
							}
						}

						$desindustriant = $desavisosant = $desbomberilant = 0;
						if (($_POST['antivigant'] > 0 || $_POST['saldopanterior'] > 0) && $sumtop >= 0) {
							$desindustriant = $_POST['industria'] - $_POST['antivigant'] - $_POST['saldopanterior'];
							if ($desindustriant < 0) {
								$desindustriant = $_POST['industria'];
								$desavisosant = $desindustriant + $_POST['avisos'] - $_POST['antivigant'] - $_POST['saldopanterior'];
								if ($desavisosant < 0) {
									$desavisosant = $_POST['avisos'];
									$desbomberilant = $desindustriant + $desavisosant + $_POST['bomberil'] - $_POST['antivigant'] - $_POST['saldopanterior'];
									if ($desbomberilant < 0) {
										$desbomberilant = 0;
									} else {
										$desbomberilant = $_POST['antivigant'] + $_POST['saldopanterior'] - $_POST['industria'] - $_POST['avisos'];
									}
								} else {
									$desavisosant = $_POST['antivigant'] + $_POST['saldopanterior'] - $_POST['industria'];
								}
							} else {
								$desindustriant = $_POST['antivigant'] + $_POST['saldopanterior'];
							}
						}
						$sqlr = "UPDATE comprobante_cab SET estado=1 WHERE tipo_comp=3 AND numerotipo='{$_POST['idcomp']}'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "DELETE FROM comprobante_det WHERE id_comp='3 {$_POST['idcomp']}'";
						mysqli_query($linkbd, $sqlr);
						$nter = buscatercero($_POST['tercero']);
						if ((float)$_POST['intereses'] > 0) {
							$intetodos = (float)$_POST['interesesind'] + (float)$_POST['interesesavi'] + (float)$_POST['interesesbom'];
							if ($intetodos > 0) {
								$indinteres = (float)$_POST['interesesind'];
								$aviinteres = (float)$_POST['interesesavi'];
								$bominteres = (float)$_POST['interesesbom'];
							} else {
								$indinteres = (float)$_POST['intereses'];
								$aviinteres = 0;
								$bominteres = 0;
							}
						}
						//*********************CREACION DEL COMPROBANTE CONTABLE ***************************		  
						//*******************DETALLE DEL COMPROBANTE CONTABLE *****************************
						//*************BUSCAR EL CONCEPTO CONTABLE DEL INGRESO INDUSTRIA Y COMERCIO *****************
						$sqlr = "SELECT * FROM tesoingresos_ica_det WHERE codigo = '{$_POST['tipo_impuesto']}' OR codigo = '04' AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = '{$_POST['tipo_impuesto']}' OR codigo = '04') ORDER BY concepto ASC";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							switch ($row[2]) {
								case '00': { //************Sanciones
										if ($_POST['sanciones'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='00' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='00' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['sanciones'];
														$valorcred = 0;
													} else {
														$valorcred = $_POST['sanciones'];
														$valordeb = 0;
													}
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]', '{$_POST['tercero']}','$row2[5]','Sanciones Industria Y Comercio {$_POST['ageliquida']}','','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
									break;
								case '04': { //*****industria
										$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='04' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='04' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$valordeb = $_POST['industria'];
													//$valordeb=$totalica;
													$valorcred = 0;
													$cuentaindustria = $row2[4];
												} else {
													$valorcred = $_POST['industria'];
													//$valorcred=$totalica;
													$valordeb = 0;
												}
												$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]', '{$_POST['tercero']}', '$row2[5]','Industria y Comercio {$_POST['ageliquida']}','','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
												mysqli_query($linkbd, $sqlr);
												if ($row2[6] == 'S') {
													if ($_POST['antivigact'] > 0) { //anticipo vigencia actual
														$cuenta_antivigact = $row2[4];
													}
													if ($_POST['antivigant'] > 0 || $_POST['saldopanterior'] > 0) { //anticipo vigencia Anterior
														$cuenta_saldoica = $row2[4];
													}
													if ($totalretencionica > 0) { //retenciones
														$cuenta_retencionica = $row2[4];
													}
												}
											}
										}
									}
									//break;
								case '04': { //*****pago voluntario
										if($_POST['pagoVoluntario'] > 0){
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='04' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='04' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['pagoVoluntario'];
														//$valordeb=$totalica;
														$valorcred = 0;
														$cuentaindustria = $row2[4];
													} else {
														$valorcred = $_POST['pagoVoluntario'];
														//$valorcred=$totalica;
														$valordeb = 0;
													}
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}', '$row2[5]','Pago voluntario {$_POST['ageliquida']}','','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
									//break;
								case '04': { //*****unidades comerciales
										if($_POST['unidadesComerciales'] > 0){
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='04' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='04' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['unidadesComerciales'];
														$valorcred = 0;
														$cuentaindustria = $row2[4];
													} else {
														$valorcred = $_POST['unidadesComerciales'];
														$valordeb = 0;
													}
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}', '$row2[5]','Pago por unidades comerciales adicionales {$_POST['ageliquida']}','','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
									break;
								case '05': { //************avisos
										if ($_POST['avisos'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='05' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='05' AND tipo='C' AND fechainicial <= '{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['avisos'];
														$valorcred = 0;
														$cuentaavisos = $row2[4];
													} else {
														$valorcred = $_POST['avisos'];
														$valordeb = 0;
													}
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}','$row2[5]','Avisos y Tableros {$_POST['ageliquida']}','','$valordeb', '$valorcred','1', '{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
													if ($row2[6] == 'S') {
														if ($totalretencionavisos > 0) { //retenciones
															$cuenta_retencionavisos = $row2[4];
														}
													}
												}
											}
										}
									}
									break;
								case '06': { //*********bomberil ********
										if ($_POST['bomberil'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='06' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='06' AND tipo='C' AND fechainicial <= '{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['bomberil'];
														$valorcred = 0;
														$cuentabomberil = $row2[4];
													} else {
														$valorcred = $_POST['bomberil'];
														$valordeb = 0;
													}
													$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]', '{$_POST['tercero']}','$row2[5]','Bomberil {$_POST['ageliquida']}', '','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
													if ($row2[6] == 'S') {
														if ($totalretencionbomberil > 0) { //retenciones
															$cuenta_retencionbomberil = $row2[4];
														}
													}
												}
											}
										}
									}
									break;
								case 'P04': { //*****INTERESES BOMBERIL
										if ($bominteres > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P04' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P04' AND tipo='C' AND fechainicial<='$_POST[fecha]')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $bominteres;
														$valorcred = 0;
													} else {
														$valorcred = $bominteres;
														$valordeb = 0;
													}
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 $_POST[idcomp]', '$row2[4]','$_POST[tercero]', '$row2[5]','Intereses Bomberil " . $_POST['ageliquida'] . "','','$valordeb', '$valorcred','1','" . $_POST['vigencia'] . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
									break;
								case 'P10': { //descuentos sobretasa bomberil
										if ($_POST['descuenbombe'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P10' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P10' AND tipo='C' AND fechainicial<='$_POST[fecha]')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['descuenbombe'];
														$valorcred = 0;
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "','$row2[4]','" . $_POST['tercero'] . "','$row2[5]','Descuentos Bomberil " . $_POST['ageliquida'] . "','','$valordeb', '$valorcred','1','" . $_POST['vigencia'] . "')";
														mysqli_query($linkbd, $sqlr);
														$valordeb = 0;
														$valorcred = $_POST['descuenbombe'];
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto, detalle,cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "','$cuentabomberil','" . $_POST['tercero'] . "','$row2[5]', 'Descuentos Bomberil " . $_POST['ageliquida'] . "', '','$valordeb','$valorcred','1', '" . $_POST['vigencia'] . "')";
														mysqli_query($linkbd, $sqlr);
													}
												}
											}
										}
									}
									break;
								case 'P11': { //RETENCIONES INDUSTRIA Y COMERCIO 
										if ($totalretencionica > 0) { 
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P11' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P11' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'N') {
														if ($totalretencionica > 0) {
															$valordeb = $totalretencionica;
															$valorcred = 0;
															$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}','$row2[5]','Retenciones Industria y Comercio','','$valordeb','$valorcred', '1', '{$_POST['vigencia']}')";
															mysqli_query($linkbd, $sqlr);
															$valordeb = 0;
															$valorcred = $totalretencionica;
															$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "', '$cuenta_retencionica','" . $_POST['tercero'] . "','$row2[5]','Retenciones Industria y Comercio','','$valordeb','$valorcred', '1', '" . $_POST['vigencia'] . "')";
															mysqli_query($linkbd, $sqlr);
														}
														if ($totalretencionavisos > 0) {
															$valordeb = $totalretencionavisos;
															$valorcred = 0;
															$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "', '$row2[4]','" . $_POST['tercero'] . "','$row2[5]','Retenciones Avisos y Tableros','','$valordeb','$valorcred', '1', '" . $_POST['vigencia'] . "')";
															mysqli_query($linkbd, $sqlr);
															$valordeb = 0;
															$valorcred = $totalretencionavisos;
															$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "', '$cuenta_retencionavisos','" . $_POST['tercero'] . "','$row2[5]','Retenciones Avisos y Tableros','','$valordeb','$valorcred', '1', '" . $_POST['vigencia'] . "')";
															mysqli_query($linkbd, $sqlr);
														}
														if ($totalretencionbomberil > 0) {
															$valordeb = $totalretencionbomberil;
															$valorcred = 0;
															$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "', '$row2[4]','" . $_POST['tercero'] . "','$row2[5]','Retenciones bomberil','','$valordeb','$valorcred', '1', '" . $_POST['vigencia'] . "')";
															mysqli_query($linkbd, $sqlr);
															$valordeb = 0;
															$valorcred = $totalretencionbomberil;
															$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 " . $_POST['idcomp'] . "', '$cuenta_retencionbomberil','" . $_POST['tercero'] . "','$row2[5]','Retenciones Bomberil','','$valordeb','$valorcred', '1', '" . $_POST['vigencia'] . "')";
															mysqli_query($linkbd, $sqlr);
														}
													}
												}
											}
										}
									}
									break;
								
								case 'P12': { //Anticipo vigencia Actual
										if ($_POST['antivigact'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P12' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P12' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'N') {
														$valordeb = 0;
														$valorcred = $_POST['antivigact'];
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito, estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}','$row2[5]','Anticipo vigencia Actual','', '$valordeb','$valorcred','1','{$_POST['vigencia']}')";
														mysqli_query($linkbd, $sqlr);
														$valordeb = $_POST['antivigact'];
														$valorcred = 0;
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito, estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$cuenta_antivigact','{$_POST['tercero']}','$row2[5]','Anticipo vigencia Actual','', '$valordeb','$valorcred','1','{$_POST['vigencia']}')";
														mysqli_query($linkbd, $sqlr);
													}
												}
											}
										}
									}
									break;
								case 'P13': { //Anticipo vigencia Anterior
										/* if ($_POST['antivigant'] > 0 || $_POST['saldopanterior'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P13' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P13' AND tipo='C' AND fechainicial<='" . $_POST['fecha'] . "')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'N') {
														if ($sumtop < 0) { //si el total es negativo
															if ($_POST['industria'] > 0) {
																$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito, estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$cuenta_saldoica','{$_POST['tercero']}','$row2[5]','Cruce  ICA con el saldo del contribuyente','', '$valordeb','$valorcred','1','{$_POST['vigencia']}')";
																mysqli_query($linkbd, $sqlr);

																$sqlry = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) VALUES ('3 $_POST[idcomp]','$row2[4]','$_POST[tercero]','$row2[5]','Cruce  ICA con el saldo del contribuyente', '','$totalica','0','1', '$_POST[vigencia]')";
																mysqli_query($linkbd, $sqlry);
															}
															if ($_POST['bomberil'] > 0) {
																$sqlry = "insert into comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) values ('3 $_POST[idcomp]', '$row2[4]','$_POST[tercero]', '$row2[5]','Cruce Bomberil con el saldo del contribuyente','','$totalbombe','0','1', '$_POST[vigencia]')";
																mysqli_query($linkbd, $sqlry);
															}
															if ($_POST['avisos'] > 0) {
																$sqlry = "insert into comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) values ('3 $_POST[idcomp]', '$row2[4]','$_POST[tercero]', '$row2[5]','Cruce Avisos con el saldo del contribuyente','','$totalavisos','0','1', '$_POST[vigencia]')";
																mysqli_query($linkbd, $sqlry);
															}
														} else {
															if ($_POST['antivigant'] > 0) {
																$valordeb = $_POST['antivigant'];
																$valorcred = 0;
																$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) VALUES ('3 $_POST[idcomp]','$row2[4]','$_POST[tercero]', '$row2[5]','Anticipo vigencia Anterior','', '$valordeb','$valorcred','1', '$_POST[vigencia]')";
																mysqli_query($linkbd, $sqlr);
															}
															if ($_POST['saldopanterior'] > 0) {
																$valordeb = $_POST['saldopanterior'];
																$valorcred = 0;
																$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) VALUES ('3 $_POST[idcomp]','$row2[4]','$_POST[tercero]', '$row2[5]','Saldo a favor del periodo anterior sin solicitud de devolución o compensación','', '$valordeb','$valorcred','1', '$_POST[vigencia]')";
																mysqli_query($linkbd, $sqlr);
															}
														}
													}
												}
											}
										} */
									}
									break;
								case 'P14': { //descuento industria y comercio
										if ($_POST['descuenindus'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P14' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P14' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['descuenindus'];
														$valorcred = 0;
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito, estado,vigencia) VALUES ('3 {$_POST['idcomp']}','$row2[4]', '{$_POST['tercero']}','$row2[5]','Descuento Industria y Comercio {$_POST['ageliquida']}','', '$valordeb','$valorcred','1', '{$_POST['vigencia']}')";
														mysqli_query($linkbd, $sqlr);
														$valordeb = 0;
														$valorcred = $_POST['descuenindus'];
														$sqlry = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$cuentaindustria','{$_POST['tercero']}','$row2[5]','Descuento Industria y Comercio {$_POST['ageliquida']}','','$valordeb','$valorcred','1', '{$_POST['vigencia']}')";
														mysqli_query($linkbd, $sqlry);
													}
												}
											}
										}
									}
									break;
								case 'P15': { //descuento avisos y tableros
										if ($_POST['descuenaviso'] > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P15' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P15' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													if ($row2[6] == 'S') {
														$valordeb = $_POST['descuenaviso'];
														$valorcred = 0;
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('3 {$_POST['idcomp']}','$row2[4]','{$_POST['tercero']}','$row2[5]','Descuento Avisos y Tableros {$_POST['ageliquida']}','','$valordeb', '$valorcred','1', '{$_POST['vigencia']}')";
														mysqli_query($linkbd, $sqlr);
														$valordeb = 0;
														$valorcred = $_POST['descuenaviso'];
														$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto, detalle,cheque,valdebito,valcredito,estado,vigencia) VALUES ('3 {$_POST['idcomp']}', '$cuentaavisos','{$_POST['tercero']}', '$row2[5]', 'Descuento Avisos y Tableros {$_POST['ageliquida']}','','$valordeb', '$valorcred','1', '{$_POST['vigencia']}')";
														mysqli_query($linkbd, $sqlr);
													}
												}
											}
										}
									}
									break;
								case 'P16': { //*****INTERESES INDUSTRIA
										if ($indinteres > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND debito='S' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND debito='S' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													$valordeb = $indinteres;
													$valorcred = 0;
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}', '$row2[5]','Intereses Industria y Comercio {$_POST['ageliquida']}','','$valordeb','$valorcred','1', '{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND debito='N' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND debito='N' AND fechainicial<='" . $_POST['fecha'] . "')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													$valorcred = $indinteres;
													$valordeb = 0;
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}', '$row2[5]','Intereses Industria y Comercio {$_POST['ageliquida']}','','$valordeb','$valorcred','1', '{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
									break;
								case 'P17': { //*****INTERESES AVISOS Y TABLEROS
										if ($aviinteres > 0) {
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P17' AND tipo='C' AND debito='S' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P17' AND tipo='C' AND fechainicial<='{$_POST['fecha']}')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													$valordeb = $aviinteres;
													$valorcred = 0;
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) values ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}', '$row2[5]','Intereses Avisos y Tableros {$_POST['ageliquida']}','','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
											$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P17' AND tipo='C' AND debito='N' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P17' AND tipo='C' AND fechainicial<='$_POST[fecha]')";
											$res2 = mysqli_query($linkbd, $sqlr2);
											while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
												if ($row2[3] == 'N') {
													$valorcred = $aviinteres;
													$valordeb = 0;
													$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('3 {$_POST['idcomp']}', '$row2[4]','{$_POST['tercero']}', '$row2[5]','Intereses Avisos y Tableros {$_POST['ageliquida']}','','$valordeb', '$valorcred','1','{$_POST['vigencia']}')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
									}
									break;
							}
						}
						echo "
								<script>
									Swal.fire({
										icon: 'success',
										title: 'Se ha reflejo la liquidacion con Exito',
										confirmButtonText: 'Continuar',
										confirmButtonColor: '#FF121A',
										timer: 3000
									});
								</script>";
					} //**** FIN DEL ELSE DE PRIMERA SQL GUARDA LIQUIDACION ***********************
					
					//**** AUDITORIA**********************
					
					$numeroLiquidacion = $_POST['idcomp'];
					$estadoLiquidacion = $_POST['estadoc'];
					$vigenciaLiquidacion = $_POST['ageliquida'];
					$documentoTercero = $_POST['tercero'];
					$nombreTercero = $_POST['ntercero'];
					$valorLiqidacion = $_POST['saldopagar'];
					$fechaLiquidacion = $_POST['fecha'];

					$valorIndustria = $_POST['industria'];
					$valorAvisos = $_POST['avisos'];
					$valorBomberil = $_POST['bomberil'];
					$valorSanciones = $_POST['sanciones'];
					$valorRetenciones = $_POST['retenciones'];
					$valorIntereses = $_POST['intereses'];
					$valorInteresesIndustria = $_POST['interesesind'];
					$valorInteresesAvisos = $_POST['interesesavi'];
					$valorInteresesBomberil = $_POST['interesesbom'];
					$valorAnticipoVigenciaAnterior = $_POST['antivigant'];
					$valorAnticioVigenciaActual = $_POST['antivigact'];
					$valorSaldoAnterior = $_POST['saldopanterior'];
					$valorSaldoPagar = $_POST['saldopagar'];
					$valorDescuentosIndustria = $_POST['descuenindus'];
					$valorDescuentosAvisos = $_POST['descuenaviso'];
					$valorDescuentosBomberil = $_POST['descuenbombe'];
					$valorPagoVoluntario = $_POST['pagoVoluntario'];
					$valorAutoretenciones = $_POST['autoretenciones'];
					$vaorSeguridad = $_POST['seguridad'];
					$valorUnidadesComerciaes = $_POST['unidadesComerciales'];

					$campos = [
						"Industria"                  => $valorIndustria,
						"Avisos"                     => $valorAvisos,
						"Bomberil"                   => $valorBomberil,
						"Sanciones"                  => $valorSanciones,
						"Retenciones"                => $valorRetenciones,
						"Intereses"                  => $valorIntereses,
						"Intereses Industria"        => $valorInteresesIndustria,
						"Intereses Avisos"           => $valorInteresesAvisos,
						"Intereses Bomberil"         => $valorInteresesBomberil,
						"Anticipo vigencia anterior" => $valorAnticipoVigenciaAnterior,
						"Anticipo vigencia actual"   => $valorAnticioVigenciaActual,
						"Saldo anterior"             => $valorSaldoAnterior,
						"Saldo a pagar"              => $valorSaldoPagar,
						"Descuento industria"        => $valorDescuentosIndustria,
						"Descuento avisos"           => $valorDescuentosAvisos,
						"Descuento bomberil"         => $valorDescuentosBomberil,
						"Pago voluntario"            => $valorPagoVoluntario,
						"Autoretenciones"            => $valorAutoretenciones,
						"Seguridad"                  => $vaorSeguridad,
						"Unidades comerciales"       => $valorUnidadesComerciaes,
					];
					

					$infoTitulos = [];
					$valoresDetalle = [];
					$infoDetalle = [];

					foreach ($campos as $titulo => $valor) {
						if ((float)$valor != 0) {
							$infoTitulos[] = $titulo;
							$valoresDetalle[] = $valor;
						}
					}

					$infoDetalle = [ implode("|", $valoresDetalle) ];

					$info = [
						"cabecera" => [
							"Liquidacion|$numeroLiquidacion",
							"Fecha|$fechaLiquidacion",
							"Vigencia liquidada|$vigenciaLiquidacion",
							"Estado|$estadoLiquidacion",
							"Tipo Liquidación|$textoTipomov",
							"Documento|$documentoTercero ",
							"Nombre|$nombreTercero",
							"Tipo Impuesto|$textoTiposImp",
							"Valor|$valorLiqidacion",
						],
						"detalle" => [
							"columnas"  => $infoTitulos,
							"contenido" => $infoDetalle,
						]
					];
					HelperVarios::auditoria($numeroLiquidacion, 'reflejar',"Reflejar industria y comercio",$info);

				} else {
					echo "
					<script>
						Swal.fire({
							icon: 'success',
							title: 'No se puede reflejar por Cierre de Año',
							showConfirmButton: true,
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#01CC42',
							timer: 3500
						});
					</script>";
				}
			}else{
				echo "
					<script>
						Swal.fire({
							icon: 'success',
							title: 'No se puede reflejar las liquidaciones creadas en el historial',
							showConfirmButton: true,
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#01CC42',
							timer: 3500
						});
					</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>