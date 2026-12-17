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
		<title>IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon" />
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
				if (document.form2.fecha.value != '' && document.form2.tercero.value != '') {
					Swal.fire({
						icon: 'question',
						title: '¿Esta Seguro de Reflejar la información?',
						showDenyButton: true,
						confirmButtonText: 'Reflejar',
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
									title: 'No se Reflejo',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							}
						}
					)
				} else {
					alert('Faltan datos para completar el registro');
					document.form2.fecha.focus();
					document.form2.fecha.select();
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
				document.form2.action = "pdfegreso.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}

			function adelante() {
				//document.form2.oculto.value=2;
				if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
					document.form2.oculto.value = 1;
					//document.form2.agregadet.value='';
					//document.form2.elimina.value='';
					document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
					dato = document.form2.idcomp.value;
					document.form2.action = "cont-pagotercerosvigant-reflejar.php?idpago=" + dato;
					document.form2.submit();
				}
			}

			function atrasc() {
				//document.form2.oculto.value=2;
				if (document.form2.idcomp.value > 1) {
					document.form2.oculto.value = 1;
					//document.form2.agregadet.value='';
					//document.form2.elimina.value='';
					document.form2.idcomp.value = document.form2.idcomp.value - 1;
					dato = document.form2.idcomp.value;
					document.form2.action = "cont-pagotercerosvigant-reflejar.php?idpago=" + dato;
					document.form2.submit();
				}
			}

			function validar2() {
				if ((document.form2.idcomp.value >= 1) && (parseFloat(document.form2.idcomp.value) <= parseFloat(document.form2.maximo.value))) {
					document.form2.oculto.value = 1;
					document.form2.ncomp.value = document.form2.idcomp.value;
					dato = document.form2.idcomp.value;
					document.form2.action = "cont-pagotercerosvigant-reflejar.php?idpago=" + dato;
					document.form2.submit();
				} else {
					document.form2.idcomp.value = document.form2.ncomp.value;
					document.form2.submit();
				}
			}

			function direccionaCuentaGastos(row) {
				//alert (row);
				window.open("presu-editarcuentaspasiva.php?idcta=" + row);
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
		<script src="css/programas.js"></script>
		<script src="css/calendario.js"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
		<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
		<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />

	</head>

	<body>
		<div class="d-flex" style="height:100vh">
		<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
		<div class="w-100 content-display">
		<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

		<span id="todastablas2"></span>
			<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
				<div class="d-flex">
				<button type="button" onclick="location.href='cont-buscapagoterceros-refleja.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<tr>
			<td colspan="3" class="tablaprin" align="center">
				<?php
					$vigencia = date('Y');
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$v_idpago = $_GET['idpago'];
					$v_consecutvo = $_GET['consecutivo'];

					$sqlr = "SELECT * FROM cuentapagar WHERE estado='S' ";
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$_POST['cuentapagar'] = $row[1];
					}

					$sqlr = "SELECT * FROM admbloqueoanio";
					$res = mysqli_query($linkbd, $sqlr);
					$_POST['anio'] = [];
					$_POST['bloqueo'] = [];
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$_POST['anio'][] = $row[0];
						$_POST['bloqueo'][] = $row[1];
					}

					if ($v_idpago != "") {
						echo "<script>document.getElementById('codrec').value=$v_idpago;</script>";
					} elseif ($v_consecutvo != "") {
						echo "<script>document.getElementById('codrec').value=$v_consecutvo;</script>";
					}
					if (!$_POST['oculto']) {
						if ($v_idpago == '' && $v_consecutvo == '') {
							$sqlr = "SELECT max(id_pago) FROM tesopagotercerosvigant";
							$res = mysqli_query($linkbd, $sqlr);
							$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
							$v_idpago = $row[0];
						}
						$sqlr = "SELECT max(id_pago) FROM tesopagotercerosvigant";
						$resp = mysqli_query($linkbd, $sqlr);
						$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
						$_POST['maximo'] = $row[0];
						$_POST['idcomp'] = $_POST['maximo'];
						if ($v_idpago != "") {
							$_POST['idcomp'] = $v_idpago;
						}
						if ($v_consecutvo != "") {
							$_POST['idcomp'] = $v_consecutvo;
						}
						if ($_POST['codrec'] != "" || $v_idpago != "" || $v_consecutvo != "") {
							if ($_POST['codrec'] != "") {
								$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE id_pago='$_POST[codrec]' ";
							} elseif ($_POST['idpago'] != "") {
								$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE id_pago='$v_idpago' ";
							} else {
								$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE id_pago='$v_consecutvo' ";
							}
						} else {
							$sqlr = "SELECT * FROM tesopagotercerosvigant ORDER BY id_pago DESC";
						}
						$res = mysqli_query($linkbd, $sqlr);
						$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
						$_POST['ncomp'] = $r[0];
						$_POST['idcomp'] = $r[0];
						$check1 = "checked";

						$sqlr = "SELECT * FROM cuentamiles WHERE estado='S' ";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$_POST['cuentamiles'] = $row[1];
						}
					}
					$sqlr = "SELECT * FROM tesoegresos WHERE id_egreso='$_POST[idcomp]' AND tipo_mov='201'";

					$res = mysqli_query($linkbd, $sqlr);
					$consec = 0;
					while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$consec = $r[0];
						$_POST['orden'] = $r[2];
						$_POST['tipop'] = $r[14];
						$_POST['banco'] = $r[9];
						$_POST['estado'] = $r[13];
						$_POST['vigencia'] = substr($r[3], 0, 4);
						if ($_POST['estado'] == 'N')
							$estadoc = "ANULADO";
						else if ($_POST['estado'] == 'S' || $_POST['estado'] == 'P' || $_POST['estado'] == 'C')
							$estadoc = "ACTIVO";
						else
							$estadoc = "REVERSADO";

						$_POST['ncheque'] = $r[10];
						$_POST['cb'] = $r[12];
						$_POST['transferencia'] = $r[12];
						$_POST['fecha'] = $r[3];
					}
					preg_match("/([0-9]{4})\/([0-9]{2})\/([0-9]{2})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
					$_POST['fecha'] = $fechaf;
					$_POST['vigencia2'] = $fecha[1];
					$_POST['egreso'] = $consec;
				?>
			</td>
		<tr>
			<td colspan="3" class="tablaprin" align="center">
				<form name="form2" method="post" action="">
					<?php
						$vigencia = $vigusu;
						$_POST['vigencia'] = $vigusu;
						if ($v_consecutvo != '')
							$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE id_pago=$v_consecutvo";
						else
							$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE id_pago=$v_idpago";
						$res = mysqli_query($linkbd, $sqlr);
						$consec = 0;
						while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$consec = $r[0];
							$fec = $r[10];
							preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $r[10], $fecha);
							$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
							$_POST['fecha'] = $fechaf;
							if ($r[3] != '') {
								$_POST['tipop'] = "cheque";
								$_POST['ncheque'] = $r[3];
							}
							if ($r[4] != '') {
								$_POST['tipop'] = "transferencia";
								$_POST['ntransfe'] = $r[4];
							} else {
								$_POST['tipop'] = "caja";
								$_POST['ntransfe'] = $r[4];
							}
							$_POST['mes'] = $r[6];
							$_POST['banco'] = $r[2];
							if (strlen($_POST['banco']) < 9) {
								$_POST['banco'] = substr($_POST['banco'], 0, -2) . '0' . substr($_POST['banco'], -2);
							}
							$_POST['tercero'] = $r[1];
							$_POST['ntercero'] = buscatercero($r[1]);
							$_POST['cc'] = $r[8];
							$_POST['concepto'] = $r[7];
							$_POST['valorpagar'] = $r[5];
							$_POST['estado'] = $r[9];
							$_POST['idcomp'] = $r[0];
						}
						$consec += 1;
						if ($v_consecutvo != '')
							$sqlr = "SELECT * from tesopagotercerosvigant_det where id_pago='$v_consecutvo'";
						else
							$sqlr = "SELECT * FROM tesopagotercerosvigant_det WHERE id_pago='$v_idpago'";
						$res = mysqli_query($linkbd, $sqlr);
						$consec = 0;
						$_POST['mddescuentos'] = [];
						$_POST['mtdescuentos'] = [];
						$_POST['mddesvalores'] = [];
						$_POST['mddesvalores2'] = [];
						$_POST['mdndescuentos'] = [];
						$_POST['ddescuentos'] = [];
						$_POST['mdctas'] = [];

						$_POST['dndescuentos'] = [];
						$_POST['dtdescuentos'] = [];
						$_POST['dfvalores'] = [];
						$_POST['dvalores'] = [];
						$_POST['dcontable'] = [];

						while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$_POST['dtdescuentos'][] = $r[2];
							$_POST['dfvalores'][] = $r[3];
							$_POST['dvalores'][] = $r[3];
							$_POST['dcontable'][] = $r[4];
							if ($r[2] == 'I') {
								$_POST['dndescuentos'][] = $r[2] . '-' . $r[1] . '-' . buscaingreso($r[1]);
							}
							if ($r[2] == 'R') {
								$_POST['dndescuentos'][] = $r[2] . '-' . buscaretencioncod($r[1]) . '-' . buscaretencionNew($r[1]);
								$resi = buscaretencionNew($r[1]);
							}
							$_POST['ddescuentos'][] = $r[2] . '-' . $r[1];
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

						$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
						if ($_POST['bt'] == '1') {
							$nresul = buscatercero($_POST['tercero']);
							if ($nresul != '') {
								$_POST['ntercero'] = $nresul;
							} else {
								$_POST['ntercero'] = "";
							}
						}
					?>
					<div class="tabsic" style="height:20%; width:99.6%;">
						<div class="tab">
							<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
							<label for="tab-1">Otro Egreso</label>
							<div class="content" style="overflow-x:hidden;">
								<table class="inicio" align="center">
									<tr>
										<td colspan="8" class="titulos">Egreso no presupuestal</td>
										<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
									</tr>
									<tr>
										<td style="width:12%;" class="saludo1">N&uacute;mero Pago:</td>
										<td style="width:12%;">
											<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
											<input type="text" id="idcomp" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()" style="width:60%;" />
											<input type="hidden" name="ncomp" id="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
											<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
											<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
											<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
										</td>
										<td class="saludo1">Fecha: </td>
										<td>
											<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" style="width:50%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" readonly>
										</td>
										<td class="saludo1">Vigencia: </td>
										<td style="width:20%;">
											<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" style="width:30%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>

											<input name="estado" type="hidden" value="<?php echo $_POST['estado'] ?>" onKeyUp="return tabular(event,this) " readonly>
											<?php
											if ($_POST['estado'] == "S") {
												$valuees = "ACTIVO";
												$stylest = "width:67%; background-color:#0CD02A; color:white; text-align:center;";
											} else if ($_POST['estado'] == "N") {
												$valuees = "ANULADO";
												$stylest = "width:67%; background-color:#FF0000; color:white; text-align:center;";
											} else if ($_POST['estado'] == "P") {
												$valuees = "PAGO";
												$stylest = "width:67%; background-color:#00472D; color:white; text-align:center;";
											}
											echo "<input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";
											?>
										</td>
										<td class="saludo1">Forma de Pago:</td>
										<td>
											<input name="vigencia" type="text" value="<?php echo strtoupper($_POST['tipop']) ?>" maxlength="20" style="width:80%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>
										</td>
									</tr>
									<?php
									//**** if del cheques
									if ($_POST['tipop'] == 'cheque') {
									?>
										<tr>
											<td class="saludo1">Cuenta Bancaria:</td>
											<td>
												<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
													<?php
														$sqlr = "SELECT cu.estado,cu.cuenta,cu.ncuentaban,cu.tipo,te.razonsocial,cu.tercero FROM tesobancosctas AS cu, terceros AS te WHERE cu.tercero=te.cedulanit AND cu.estado='S' ";
														$res = mysqli_query($linkbd, $sqlr);
														while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
															$i = $row[1];
															if ($i == $_POST['banco']) {
																$_POST['nbanco'] = $row[4];
																$_POST['ter'] = $row[5];
																$_POST['cb'] = $row[2];
																echo "<option value=$row[1] SELECTED >" . $row[2] . " - Cuenta " . $row[3] . " y mangos</option>";
															}
														}
													?>
												</select>
												<?php
													$sqlr = "SELECT count(*) FROM tesochequeras WHERE banco='$_POST[ter]' AND cuentabancaria='$_POST[cb]' AND estado='S' ";
													$res2 = mysqli_query($linkbd, $sqlr);
													$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;

													if ($row2[0] <= 0 && $_POST['oculto'] != '') {//NO EXISTE CHEQUERA ACTIVA
														$_POST['nbanco'] = "";
														$_POST['ncheque'] = "";
													} else {
														$sqlr = "SELECT * FROM tesochequeras WHERE banco='$_POST[ter]' AND cuentabancaria='$_POST[cb]' AND estado='S' ";
														$res2 = mysqli_query($linkbd, $sqlr);
														$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
													}
												?>
												<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
												<input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
											</td>

											<td colspan="2">
												<input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%;" readonly>
											</td>

											<td class="saludo1">Cheque:</td>

											<td>
												<input type="text" id="ncheque" name="ncheque" value="<?php echo $_POST['ncheque'] ?>">
											</td>
										</tr>
									<?php
									} //cie	rre del if de cheques

									//**** if del transferencias
									if ($_POST['tipop'] == 'transferencia') {
									?>
										<tr>
											<td class="saludo1">Cuenta Bancaria:</td>
											<td>
												<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
													<?php
													$sqlr = "SELECT cu.estado,cu.cuenta,cu.ncuentaban,cu.tipo,te.razonsocial,cu.tercero FROM tesobancosctas AS cu,terceros AS te WHERE cu.tercero=te.cedulanit AND cu.estado='S' ";
													$res = mysqli_query($linkbd, $sqlr);
													while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
														$i = $row[1];
														if ($i == $_POST['banco']) {
															$_POST['nbanco'] = $row[4];
															$_POST['ter'] = $row[5];
															$_POST['cb'] = $row[2];
															echo "<option value=$row[1] SELECTED >" . $row[2] . " - Cuenta " . $row[3] . " y mangos</option>";
														}
													}
													?>
												</select>
												<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
												<input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
											</td>
											<td colspan="2">
												<input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%;" readonly>
											</td>
											<td class="saludo1">No Transferencia:</td>
											<td>
												<input type="text" id="ntransfe" name="ntransfe" style="width:100%;" value="<?php echo $_POST['ntransfe'] ?>">
											</td>
										</tr>
									<?php
									} //cierre del if de cheques 
									else {
										$sqlr = "SELECT cuentacaja FROM tesoparametros";
										$res = mysqli_query($linkbd, $sqlr);
										while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
											$_POST['banco'] = $row[0];
											$_POST['nbanco'] = buscacuenta($row[0]);
										}
										echo "
											<tr>
												<td class='saludo1'>Cuenta Caja:</td>
												<td>
													<input type='text' name='banco' id='banco' value='$_POST[banco]' style='width:80%' readonly/>
												&nbsp;
												</td>
												<td colspan='2'><input type='text' id='nbanco' name='nbanco' value='$_POST[nbanco]' style='width:100%' readonly></td>
												
											</tr>
											<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>";
									}
									?>
									<tr>
										<td class="saludo1">Tercero:</td>
										<td>
											<input id="tercero" type="text" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" style="width:78%;" value="<?php echo $_POST['tercero'] ?>" readonly>
										</td>
										<td colspan="2">
											<input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly>
										</td>
										<td class="saludo1">Centro Costo:</td>
										<td colspan="3">
											<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
												<?php
												$sqlr = "SELECT * FROM centrocosto WHERE estado='S'";
												$res = mysqli_query($linkbd, $sqlr);
												while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
													$i = $row[0];
													if ($i == $_POST['cc']) {
														echo "<option value=$row[0] SELECTED >$row[0]  - $row[1] </option>";
														$_POST['cc_nombre'] = $row[1];
													}
												}
												?>
											</select>
											<input type="hidden" name="cc_nombre" value="<?php echo $_POST['cc_nombre'] ?>">
										</td>
									</tr>
									<tr>
										<td class="saludo1">Concepto</td>
										<td colspan="3">
											<input type="hidden" value="<?php echo "1" ?>" name="oculto">
											<input type="text" name="concepto" style="width:100%;" value="<?php echo $_POST['concepto'] ?>" readonly>
										</td>
										<td class="saludo1">Valor a Pagar:</td>
										<td>
											<input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo number_format((float) ($_POST['valorpagar'] ?? 0), 2) ?>" readonly>
										</td>
									</tr>
								</table>
							</div>
						</div>
						<div class="tab">
							<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
							<label for="tab-2">Retenciones</label>
							<div class="content" style="overflow-x:hidden;">
								<table class="inicio" style="overflow:scroll">
									<tr>
										<td class="titulos">Descuento</td>
										<td class="titulos">%</td>
										<td class="titulos">Valor</td>
									</tr>
									<?php
									$totaldes = 0;
									$sqlr = "SELECT * FROM tesopagotercerosvigant_retenciones WHERE id_egreso='$_POST[idcomp]'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										$sqlr = "SELECT * FROM tesoretenciones WHERE id='$row[1]'";
										$res2 = mysqli_query($linkbd, $sqlr);
										$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
										echo "
											<tr>
												<td class='saludo2'>
													<input name='dndescuentosRet[]' value='" . $row2[2] . "' type='hidden'>
													<input name='ddescuentosRet[]' value='" . $row[1] . "' type='hidden'>" . $row2[2] . "
												</td>
												<td class='saludo2'>
													<input name='dporcentajesRet[]' value='0' type='hidden'>0
												</td>
												<td class='saludo2'>
													<input name='ddesvaloresRet[]' value='" . $row[3] . "' type='hidden'>" . $row[3] . "
												</td>
											</tr>";
										$totaldes += $row[3];
									}
									?>
									<script>
										document.form2.totaldes.value = <?php echo $totaldes; ?>;
									</script>

									<input type='hidden' name='totalDescuentos' value="<?php echo $totaldes; ?>">
								</table>

							</div>
						</div>
					</div>
					<table class="inicio" style="overflow:scroll">
						<?php
						if ($_POST['eliminad'] != '') {
							$posi = $_POST['eliminad'];
							unset($_POST['dcontable'][$posi]);
							unset($_POST['ddescuentos'][$posi]);
							unset($_POST['dtdescuentos'][$posi]);
							unset($_POST['dndescuentos'][$posi]);
							unset($_POST['dfvalores'][$posi]);
							unset($_POST['dvalores'][$posi]);
							$_POST['dcontable'] = is_array($_POST['dcontable']) ? array_values($_POST['dcontable']) : null;
							$_POST['dtdescuentos'] = is_array($_POST['dtdescuentos']) ? array_values($_POST['dtdescuentos']) : null;
							$_POST['ddescuentos'] = is_array($_POST['ddescuentos']) ? array_values($_POST['ddescuentos']) : null;
							$_POST['dndescuentos'] = is_array($_POST['dndescuentos']) ? array_values($_POST['dndescuentos']) : null;
							$_POST['dfvalores'] = is_array($_POST['dfvalores']) ? array_values($_POST['dfvalores']) : null;
							$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
						}
						if ($_POST['agregadetdes'] == '1') {
							$_POST['dtdescuentos'][] = substr($_POST['retencion'], 0, 1);
							$_POST['ddescuentos'][] = $_POST['retencion'];
							$_POST['dndescuentos'][] = $_POST['nretencion'];
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['dfvalores'][] = number_format((float) ($_POST['valor'] ?? 0), 2);
							$_POST['agregadetdes'] = '0';
						?>
							<script>
								document.form2.porcentaje.value = 0;
								document.form2.vporcentaje.value = 0;
								document.form2.retencion.value = '';
								document.form2.valor.value = '';
							</script>
						<?php
						}
						?>
						<tr>
							<td class="titulos">Retenciones e Ingresos</td>
							<td class="titulos">Valor</td>
							<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminad' id='eliminad'></td>
						</tr>
						<?php
						$totalpagar = 0;
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						for ($x = 0; $x < count((array) $_POST['dndescuentos']); $x++) {
							$tm = strlen($_POST['dndescuentos'][$x]);
							if (str_starts_with($_POST['dndescuentos'][$x], 'R')) {
								$v_descuento = substr($_POST['ddescuentos'][$x], 2, $tm - 2);
								$sqlr = "SELECT * FROM tesoretenciones_det AS det INNER JOIN tesoretenciones AS cab ON det.codigo = cab.codigo WHERE cab.codigo = '$v_descuento'"; 
								$res2 = mysqli_query($linkbd, $sqlr);
								while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
									$rest = substr($row2[6], -2);
									$sq = "SELECT fechainicial FROM conceptoscontables_det WHERE codigo='$row2[4]' AND modulo='$row2[5]' AND tipo='$rest' AND fechainicial<'$fechaf' AND cuenta!='' ORDER BY fechainicial ASC";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}
									$sqlr = "SELECT * FROM conceptoscontables_det WHERE codigo='$row2[4]' and modulo='$row2[5]' and tipo='$rest' and fechainicial='{$_POST['fechacausa']}'"; 
									$rst = mysqli_query($linkbd, $sqlr);
									$row1 = $rst instanceof \mysqli_result ? mysqli_fetch_assoc($rst) : null;
									$vcont = $row1['cuenta'];
								}
							}
							if (str_starts_with($_POST['dndescuentos'][$x], 'I')) {
								$v_descuento = substr($_POST['ddescuentos'][$x], 2, $tm - 2);
								$sqlr = "SELECT * FROM  tesoingresos_det WHERE codigo = '$v_descuento'";
								$res2 = mysqli_query($linkbd, $sqlr);
								while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
									$sqlr = "SELECT * FROM  conceptoscontables_det WHERE codigo='$row2[2]' AND modulo='4' AND tipo='C' ";
									$res3 = mysqli_query($linkbd, $sqlr);
									while ($row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null) {
										//if (substr($row3[4], 0, 1) == '2' || substr($row3[4], 0, 1) == '1') {
										if (str_starts_with($row3[4], '2')) {
											$vpor = $row2[5];
											$vcont = $row3[4];
										}
									}
								}
							}
							//**********
							echo "<tr>
									<td class='saludo2'>
										<input name='dtdescuentos[]' value='{$_POST['dtdescuentos'][$x]}' type='hidden'>
										<input name='dndescuentos[]' value='{$_POST['dndescuentos'][$x]}' type='text' size='100' readonly>
										<input name='ddescuentos[]' value='{$_POST['ddescuentos'][$x]}' type='hidden'>
										<input name='dcon[]' value='$vcont' type='hidden' size='20' readonly>
									</td>
									<td class='saludo2'><input name='dfvalores[]' value='{$_POST['dfvalores'][$x]}' type='text' size='20' readonly>
										<input name='dvalores[]' value='{$_POST['dvalores'][$x]}' type='hidden'>
									</td>
								</tr>";
							$totalpagar += \App\LegacyNumber::of($_POST['dvalores'][$x]);
						}
						$_POST['valorretencion'] = $totaldes;
						$resultado = convertir($totalpagar);
						$_POST['letras'] = $resultado . " PESOS M/CTE";
						echo "<tr>
								<td>Total:</td>
								<td class='saludo2'>
									<input type='hidden' name='totalpago2' value='$totalpagar' >
									<input type='text' name='totalpago' value='" . number_format((float) ($totalpagar ?? 0), 2) . "' size='20' readonly>
								</td>
							</tr>";
						echo "<tr>
								<td colspan='3'>
									<input name='letras' type='text' value='{$_POST['letras']}' size='150' >
								</td>
								</tr>";

						//***** busca tercero
						if ($_POST['bt'] == '1') {
							$nresul = buscatercero($_POST['tercero']);
							if ($nresul != '') {
								$_POST['ntercero'] = $nresul;
						?>
								<script>
									document.getElementById('retencion').focus();
									document.getElementById('retencion').select();
								</script>
							<?php
							} else {
								$_POST['ntercero'] = "";
							?>
								<script>
									alert("Tercero Incorrecto o no Existe")
									document.form2.tercero.focus();
								</script>
						<?php
							}
						}
						?>
						<script>
							document.form2.valorpagar.value = <?php echo round($totalpagar, 0); ?>;
						</script>
					</table>
					</div>
					<?php
					if ($_POST['oculto'] == '2') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
						if ($bloq >= 1) {
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
							$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							$n_comprovante = $_POST['idcomp'];
							$v_concepto = $_POST['concepto'];
							if ($_POST['estado'] == 'S' || $_POST['estado'] == 'P')
								$estado = 1;
							else
								$estado = 0;

							/* The voucher (type 15) is written through VoucherStore: closed period, balance, closed bank reconciliation. */
							$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(15, (int) $n_comprovante);
							$voucherDraft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $v_concepto, replaces: true);

							$cuentaDebRete = '';
							for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {

								$valorEgreso = (\App\LegacyNumber::of($_POST['totalDescuentos']) > 0) ? round(\App\LegacyNumber::of($_POST['dvalores'][$x]) - ((\App\LegacyNumber::divide($_POST['dvalores'][$x], $_POST['totalpago2'])) * \App\LegacyNumber::of($_POST['totalDescuentos'])), 2) : round(\App\LegacyNumber::of($_POST['dvalores'][$x]), 2);

								$voucherDraft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['dcon'][$x], (string) $_POST['tercero'], (string) $_POST['cc'], "{$_POST['concepto']} - {$_POST['dndescuentos'][$x]}", (float) $valorEgreso, 0.0, ['cheque' => "{$_POST['ncheque']}{$_POST['ntransfe']}"]));

								//*** Cuenta BANCO **
								$voucherDraft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "{$_POST['concepto']} - {$_POST['dndescuentos'][$x]}", 0.0, (float) $valorEgreso, ['cheque' => "{$_POST['ncheque']}{$_POST['ntransfe']}"]));
								$cuentaDebRete = $_POST['dcon'][$x];	
							}

							//Retenciones
							$cc = $_POST['cc'];
							$cantDescuentos = count((array) $_POST['ddescuentosRet']);
							for ($x = 0; $x < $cantDescuentos; $x++) {
								$dd = $_POST['ddescuentosRet'][$x];
								$sqlr = "SELECT * FROM tesoretenciones, tesoretenciones_det where tesoretenciones_det.codigo=tesoretenciones.id and tesoretenciones.id='$dd' ORDER BY porcentaje DESC";

								$resdes = mysqli_query($linkbd, $sqlr);
								$valordes = 0;
								$valorProcentaje = 0;
								$idRetencion = '';

								while ($rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_assoc($resdes) : null) {
									$valordes = 0;
									$rest = '';
									if ($idRetencion == $rowdes['codigo']) {
										$valorProcentaje = $val2 + $rowdes['porcentaje'];
									} else {
										$valorProcentaje = $rowdes['porcentaje'];
										$idRetencion = $rowdes['codigo'];
									}
									$nomDescuento = $_POST['dndescuentosRet'][$x];

									$codigoIngreso = $rowdes['conceptoingreso'];
									if ($codigoIngreso != "-1") {
										$codigoRetencion = $rowdes['conceptoingreso'];
										$rest = substr($rowdes['tipoconce'], -2);
										$val2 = $rowdes['porcentaje'];
									}

									$val2 = 0;
									$val2 = $rowdes['porcentaje'];

									$val3 = $_POST['ddesvaloresRet'][$x];
									$valordes = round((doubleVal($val2) / 100) * doubleVal($val3), 0);


									$sq = "select fechainicial from conceptoscontables_det where codigo='$codigoRetencion' and modulo='" . $rowdes['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}

									$sqlr = "select * from conceptoscontables_det where codigo='$codigoRetencion' and modulo='" . $rowdes['modulo'] . "' and cc='" . $cc . "' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
									//echo $sqlr."<br>";
									$rst = mysqli_query($linkbd, $sqlr);
									$row1 = $rst instanceof \mysqli_result ? mysqli_fetch_assoc($rst) : null;

									if ($row1['cuenta'] != '' && doubleVal($valordes) > 0) {
										if ($valorProcentaje <= 100) {
											$voucherDraft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row1['cuenta'], (string) $_POST['tercero'], (string) $cc, "Descuento " . $nomDescuento, 0.0, (float) $valordes));

											$voucherDraft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebRete, (string) $_POST['tercero'], (string) $cc, "Descuento " . $nomDescuento, (float) $valordes, 0.0));
										}
									}
								}
							}

							if ($voucherDraft->lines() === []) {
								/* Without lines there is no voucher to keep (the store writes no empty voucher): the stored one is removed. */
								\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
								$resultado = ['status' => true, 'msg' => ''];
								try {
									if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
										(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
									}
								} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
									$resultado = ['status' => false, 'msg' => $e->getMessage()];
								}
							} else {
								$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], $estado == 1);
							}
							if (!$resultado['status']) {
								echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ",
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A'
								});
							</script>";
							} else {

							//************** Auditoria ************** 

							$infoDetalle = [];

							foreach ($_POST['dndescuentos'] as $i => $nombreDetalle) {
								$valoresDetalle = (\App\LegacyNumber::isArgument($_POST['dfvalores'][$i]) ? number_format(\App\LegacyNumber::of($_POST['dfvalores'][$i]), 2, ',', '.') : null);

								$infoDetalle[] = "$nombreDetalle
									|$valoresDetalle";
							}

							$numeroPago = $_POST['idcomp'];
							$vigenciaPago = $_POST['vigencia'];

							$estados = [
								"S" => "ACTIVO",
								"N" => "ANULADO",
								"P" => "PAGO"
							];

							$estadoPago = $estados[$_POST['estado']] ?? "";

							$formaPago = $_POST['tipop'];

							$cuentaPago =$_POST['cb'];
							$bancoPago = $_POST['nbanco'];

							$cabecera = [
								"Numero pago|$numeroPago",
								"Fecha|$fechaf",
								"Vigencia|$vigenciaPago",
								"Estado|$estadoPago",
								"Forma de pago|$formaPago",
								"Cuenta|$cuentaPago",
								"Banco|$bancoPago"
							];
							
							switch ($formaPago) {
								case "transferencia":
									$numeroForma = $_POST['ntransfe'];
									$tipoForma = "Nº transferencia";
									break;
								case "cheque":
									$numeroForma = $_POST['ncheque'];
									$tipoForma = "Nº cheque";
									break;
								default:
									$numeroForma = "";
									$tipoForma = "";
									break;
							}

							if($numeroForma != ''){
								$cabecera = array_merge($cabecera, [
									"$tipoForma|$numeroForma",
								]);
							}

							$documentoTercero = $_POST['tercero'];
							$nombreTercero = $_POST['ntercero'];
							$centroCosto = "{$_POST['cc']} - {$_POST['cc_nombre']}";
							$conceptoPago = $_POST['concepto'];
							$valorGeneral = $_POST['valorpagar'];


							$cabecera = array_merge($cabecera, [
								"Documento|$documentoTercero",
								"Nombre|$nombreTercero",
								"Centro de costo|$centroCosto",
								"Concepto|$conceptoPago",
								"Valor general|$valorGeneral",
							]);


							$info = [
								"cabecera" => $cabecera,
								"detalle" => [
									"columnas" => ["Retenciones e ingresos","Valor"],
									"contenido" => $infoDetalle,
								]
							];
							HelperVarios::auditoria($numeroPago, 'reflejar',"Reflejar egreso no resupuestal",$info);

							echo "
							<script>
								Swal.fire({
									icon: 'success',
									title: 'Se Reflejo el documento con exito',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 3000
								});
							</script>";
							}
						}else{
							echo "
							<script>
								Swal.fire({
										icon: 'info',
										title: 'No se reflejo el documento, fecha de bloqueo por reporte activa',
										confirmButtonText: 'Continuar',
										confirmButtonColor: '#FF121A',
										timer: 3500
									});
							</script>";		
						}
					}
					?>
				</form>
			</td>
		</tr>
		</table>
		</div>
		</div>
	</body>

</html>