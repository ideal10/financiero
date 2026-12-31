<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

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
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpredialexoneracion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function atrasc(id) {
			var id = document.form2.idpres.value - 1;
			if (id != 0) {
				document.form2.action = "cont-exoneracion-reflejar.php?idpres=" + id;
				document.form2.submit();
			}
		}

		function adelente() {
			var id = parseFloat(document.form2.idpres.value) + 1;
			if (id <= document.form2.maximo.value) {
				document.form2.action = "cont-exoneracion-reflejar.php?idpres=" + id;
				document.form2.submit();
			}

		}

		function guardar() {
			if (document.form2.fecha.value != '' && document.form2.tercero.value != '' && document.form2.banco.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function guardar() {
			if (document.form2.idpres.value != '' && document.form2.codcat.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.idpres.focus();
				document.form2.codcat.select();
			}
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
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscaexoneracion-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			$vigencia = $vigusu;

			$idpred = $_GET['idpres'];

			if ($idpred == '') {
				$sqlr = "SELECT max(id) from tesoexoneracion";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
				$idpred = $ntr[0];
			}
			// echo $idpred;
			//$_POST[codcat]=$_GET[idpredial];
			$_POST['idpres'] = $idpred;
			$_POST['dcuentas'] = [];
			$_POST['dncuentas'] = [];
			$_POST['dtcuentas'] = [];
			$_POST['dvalores'] = [];

			$sqlr = "SELECT max(id) from tesoexoneracion";
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['maximo'] = $row[0];

			$sqlr = "select *from tesoexoneracion where id=" . $_POST['idpres'] . " ";
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			//echo "s:$sqlr";

			$_POST['idpres'] = $row[0];
			$_POST['fecha'] = $row[1];
			$_POST['nresol'] = $row[2];
			$_POST['codcat'] = $row[3];
			$sqlr = "select *from tesopredios where cedulacatastral=" . $_POST['codcat'] . " ";
			//echo "s:$sqlr";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				//$_POST[vigencia]=$row[0];
				$_POST['catastral'] = $row[0];
				$_POST['propietario'] = $row[6];
				$_POST['documento'] = $row[5];
				$_POST['direccion'] = $row[7];
				$_POST['ha'] = $row[8];
				$_POST['mt2'] = $row[9];
				$_POST['areac'] = $row[10];
				$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
				$_POST['tipop'] = $row[14];
				if ($_POST['tipop'] == 'urbano')
					$_POST['estrato'] = $row[15];
				else
					$_POST['rangos'] = $row[15];
				// $_POST[dcuentas][]=$_POST[estrato];		
				$_POST['dtcuentas'][] = $row[1];
				$_POST['dvalores'][] = $row[5];
				$_POST['buscav'] = "";
			}
			?>
			<form name="form2" method="post" action="">
				<input type="hidden" name="maximo" value="<?php echo $_POST['maximo'] ?>">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="6">.: Exentos Predios</td>
						<td width="72" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">No Exoneracion:</td>
						<td style="width:12%;">
							<a href="#" onclick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input style="width:65%;" name="idpres" type="text" id="idpres" onClick="document.getElementById('idpres').focus();document.getElementById('idpres').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['idpres'] ?>" readonly>
							<a href="#" onclick="adelente()"><img src="imagenes/next.png" alt="anterior" align="absmiddle"></a>
						</td>

						<td class="saludo1" style="width:10%;"> Tipo:</td>
						<td style="width:15%;">
							<select name="tipoex" id="tipoex" onChange="validar();" onKeyUp="return tabular(event,this)" style="width:50%">
								<option value="Exoneracion" <?php if ($_POST['tipoex'] == 'Exoneracion') echo "SELECTED" ?>> Exoneracion</option>

							</select>
						</td>
					</tr>
					<tr>
						<td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
						<td>
							<input name="tesorero" type="hidden" value="<?php echo $_POST['tesorero'] ?>">
							<input id="codcat" type="text" name="codcat" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" readonly>

							<input type="hidden" value="0" name="bt"> <input type="hidden" name="chacuerdo" value="1">
							<input type="hidden" value="1" name="oculto" id="oculto">
						</td>
						<td class="saludo1" style="width:10%;">No Resoluci&oacute;n:</td>
						<td style="width:10%;">
							<input name="nresol" type="text" id="nresol" onClick="document.getElementById('nresol').focus();document.getElementById('nresol').select();" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['nresol'] ?>" readonly>
						</td>
						<td class="saludo1">Fecha: </td>
						<td>
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" readonly>

						</td>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="8">Informaci&oacute;n Predio</td>
					</tr>
					<tr>
						<td width="119" class="saludo1">C&oacute;digo Catastral:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
							<input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" size="20" readonly>
						</td>
						<td width="82" class="saludo1">Avaluo:</td>
						<td colspan="5">
							<input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" size="20" readonly>
						</td>
					</tr>
					<tr>
						<td width="82" class="saludo1">Documento:</td>
						<td>
							<input name="documento" type="text" id="documento" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" size="20" readonly>
						</td>
						<td width="119" class="saludo1">Propietario:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
							<input name="propietario" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['propietario'] ?>" size="40" readonly>
						</td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Direcci&oacute;n:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
							<input type="hidden" value="<?php echo $_POST['tercero'] ?>" name="tercero" id="tercero">
							<input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" size="40" readonly>
						</td>
						<td width="82" class="saludo1">Ha:</td>
						<td>
							<input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" size="6" readonly>
						</td>
						<td class="saludo1">Mt2:</td>
						<td width="144">
							<input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" size="6" readonly>
						</td>
						<td class="saludo1">Area Cons:</td>
						<td width="206"><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" size="6" readonly></td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Tipo:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['tipopn'] ?>" name="tipopn" id="tipopn">
							<select name="tipop" onChange="validar();" disabled>
								<option value="">Seleccione ...</option>
								<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
								<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
							</select>
						</td>
						<?php
						if ($_POST['tipop'] == 'urbano') {
							$_POST['tipopn'] = '2';
						?>
							<td class="saludo1">Estratos:</td>
							<td>
								<select name="estrato" disabled>
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "select *from estratos where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['estrato']) {
											echo "SELECTED";
											$_POST['nestrato'] = $row[1];
										}
										echo ">" . $row[1] . "</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
							</td>
						<?php
						} else {
							$_POST['tipopn'] = '1';
						?>
							<td class="saludo1">Rango Avaluo:</td>
							<td>
								<select name="rangos" disabled>
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "select *from rangoavaluos where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['rangos']) {
											echo "SELECTED";
											$_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
										}
										echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango">
								<input type="hidden" value="0" name="agregadet">
							</td>
						<?php
						}
						?>
					</tr>
				</table>
				<div class="subpantallac4">
					<table class="inicio">
						<tr>
							<td colspan="12" class="titulos">.: Detalles</td>
						</tr>
						<tr>
							<td class="titulos2">Vigencia</td>
							<td class="titulos2">Avaluo</td>
							<td class="titulos2"> Fecha Exento </td>
						</tr>
						<?php
						$sqlr = "Select * from tesoexoneracion_det where cedulacatastral=$_POST[codcat]";
						// echo $sqlr;
						$res = mysqli_query($linkbd, $sqlr);
						while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$sqlrAvaluo = "SELECT avaluo from tesoprediosavaluos where codigocatastral=$_POST[codcat] AND vigencia='$r[4]'";
							$resAvaluo = mysqli_query($linkbd, $sqlrAvaluo);
							$rowAvaluo = $resAvaluo instanceof \mysqli_result ? mysqli_fetch_row($resAvaluo) : null;
							echo "<tr>
										<td class='saludo1'>
											<input type='hidden' name='pvigencias[]' id='pvigencias[]' value='" . $r[4] . "'>
											$r[4]
										</td>
										<td class='saludo1'>
										<input type='hidden' name='pavaluo[]' id='pavaluo[]' value='" . $rowAvaluo[0] . "'>
											" . number_format((float) ($rowAvaluo[0] ?? 0), 2) . "
										</td>
										<td class='saludo1'>
											$r[1]
										</td>
									</tr>";
						}

						if ($_POST['oculto'] == '2') {
							//preg_match("/([0-9]{2})/([0-9]{2})/([0-9]{2,4})", $_POST[fecha],$fecha);
							$fechaf = $_POST['fecha'];
							$nid = $_POST['idpres'];
							/* The voucher (type 32) is written through VoucherStore: closed period, balance, closed bank reconciliation. */
							$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(32, (int) $nid);
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, (string) $fechaf, "EXONERACION PREDIAL COD CAT: " . $_POST['catastral'], replaces: true);
							$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

							if ($_POST['tipop'] == 'urbano') {
								$esra = $_POST['estrato'];
							} else {
								$esra = $_POST['rangos'];
							}

							$tam = count((array) $_POST['pvigencias']);
							//************** modificacion del presupuesto **************
							for ($x = 0; $x < $tam; $x++) {
								echo "<input name='pvigencias[]' type='hidden' value='" . $_POST['pvigencias'][$x] . "'>";
								echo "<input name='pavaluo[]' type='hidden' value='" . $_POST['pavaluo'][$x] . "'>";
								$vig = $_POST['pvigencias'][$x];

								//*********COMPROBANTE CONTABLE - CONFIGURACIONES CONTABLES ******
								$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipopn]' and estratos=$esra";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
								$base = $_POST['pavaluo'][$x];
								$predial = $base * ($row2[5] / 1000);

								$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='03' order by concepto";

								$res3 = mysqli_query($linkbd, $sqlr2);
								$r3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
								$bomberil = ceil($predial * ($r3[5] / 100));

								$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by concepto";
								//echo $sqlr2;
								$res3 = mysqli_query($linkbd, $sqlr2);
								$r3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
								$ambiental = ceil($predial * ($r3[5] / 100));
								//*** conceptos contables ***
								//***BOMBERIL
								$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='02' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
									if ($row2[3] == 'N') {
										if ($row2[6] == 'S') {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['documento'], (string) $row2[5], "EXONERACION BOMBERIL COD CAT " . $_POST['catastral'] . " - $vig", (float) $bomberil, 0.0));
										}
										if ($row2[6] == 'N') {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['documento'], (string) $row2[5], "EXONERACION BOMBERIL COD CAT " . $_POST['catastral'] . " - $vig", 0.0, (float) $bomberil));
										}
									}
								}
								//*****AMBIENTAL
								$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='09' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
									if ($row2[3] == 'N') {
										if ($row2[6] == 'S') {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['documento'], (string) $row2[5], "EXONERACION SOBRETASA AMBIENTAL COD CAT " . $_POST['catastral'] . " - $vig", (float) $ambiental, 0.0));
										}
										if ($row2[6] == 'N') {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['documento'], (string) $row2[5], "EXONERACION SOBRETASA AMBIENTAL COD CAT " . $_POST['catastral'] . " - $vig", 0.0, (float) $ambiental));
										}
									}
								}
								//****** PREDIAL ***
								$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='07' and tipo='PR'and fechainicial='" . $_POST['fechacausa'] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
									if ($row2[3] == 'N') {
										if ($row2[6] == 'S') {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['documento'], (string) $row2[5], "EXONERACION PREDIAL COD CAT " . $_POST['catastral'] . " - $vig", (float) $predial, 0.0));
										}
										if ($row2[6] == 'N') {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['documento'], (string) $row2[5], "EXONERACION PREDIAL COD CAT " . $_POST['catastral'] . " - $vig", 0.0, (float) $predial));
										}
									}
								}
								//****FIN CONTABLE
						?>
								<script>
									document.form2.tercero.value = "";
									document.form2.ntercero.value = "";
								</script>
						<?php
							}
							if ($draft->lines() === []) {
								// No lines: no voucher; the stored one, if any, is removed through the store.
								\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
								$resultado = ['status' => true, 'msg' => ''];
								if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
									try {
										(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
									} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
										$resultado = ['status' => false, 'msg' => $e->getMessage()];
									}
								}
							} else {
								$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], true);
							}
							if ($resultado['status']) {
								if ($tam > 0) {
									echo "<script>
										despliegamodalm('visible','1','Vigencia Exonerada con Exito $vig ');
										document.form2.vguardar.value='1';
									</script>";
								}
							} else {
								echo "<script>alert(" . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
							}
						}
						?>
					</table>
				</div>

			</form>
			</table>
	</div>
	</div>
</body>

</html>