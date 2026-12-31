<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />" rel="stylesheet" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			var x = document.getElementById("tipop").value;
			document.form2.codigo.value = x;
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.tipop.value != "" && document.form2.tasa.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.buscav.value = '';
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				vvend = document.getElementById('elimina');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			if (document.form2.vigencia.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.tercero.focus();
				document.form2.tercero.select();
			}
		}

		function validafinalizar(e) {
			var id = e.id;
			var check = e.checked;
			if (id == 'avaluoc') {
				document.form2.fijo.checked = false;
			} else {
				document.form2.avaluoc.checked = false;
			}
			var x = document.getElementById("tipop").value;
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscar() {
			document.form2.buscav.value = '1';
			document.form2.vigencia.value = document.form2.bvigencia.value;
			document.form2.submit();
		}
	</script>
	<style>
		.c1 input[type="checkbox"]:not(:checked),
		.c1 input[type="checkbox"]:checked {
			position: absolute !important;
			left: -9999px !important;
		}

		.c1 input[type="checkbox"]:not(:checked)+#t1,
		.c1 input[type="checkbox"]:checked+#t1 {
			position: relative !important;
			padding-left: 1.95em !important;
			cursor: pointer !important;
		}

		/* checkbox aspect */
		.c1 input[type="checkbox"]:not(:checked)+#t1:before,
		.c1 input[type="checkbox"]:checked+#t1:before {
			content: '' !important;
			position: absolute !important;
			left: 0 !important;
			top: -3 !important;
			width: 1.55em !important;
			height: 1.55em !important;
			border: 2px solid #ccc !important;
			background: #fff !important;
			border-radius: 4px !important;
			box-shadow: inset 0 1px 3px rgba(0, 0, 0, .1) !important;
		}

		/* checked mark aspect */
		.c1 input[type="checkbox"]:not(:checked)+#t1:after,
		.c1 input[type="checkbox"]:checked+#t1:after {
			content: url(imagenes/tilde.png) !important;
			position: absolute !important;
			top: .1em;
			left: .3em !important;
			font-size: 1.3em !important;
			line-height: 0.8 !important;
			color: #09ad7e !important;
			transition: all .2s !important;
		}

		/* checked mark aspect changes */
		.c1 input[type="checkbox"]:not(:checked)+#t1:after {
			opacity: 0 !important;
			transform: scale(0) !important;
		}

		.c1 input[type="checkbox"]:checked+#t1:after {
			opacity: 1 !important;
			transform: scale(1) !important;
		}

		/* disabled checkbox */
		.c1 input[type="checkbox"]:disabled:not(:checked)+#t1:before,
		.c1 input[type="checkbox"]:disabled:checked+#t1:before {
			box-shadow: none !important;
			border-color: #bbb !important;
			background-color: #ddd !important;
		}

		.c1 input[type="checkbox"]:disabled:checked+#t1:after {
			color: #999 !important;
		}

		.c1 input[type="checkbox"]:disabled+#t1 {
			color: #aaa !important;
		}

		/* accessibility */
		.c1 input[type="checkbox"]:checked:focus+#t1:before,
		.c1 input[type="checkbox"]:not(:checked):focus+#t1:before {
			border: 2px dotted blue !important;
		}

		/* hover style just for information */
		.c1 #t1:hover:before {
			border: 2px solid #029461 !important;
		}

		#t1 {
			background-color: white !important;
		}
	</style>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-tarifaspredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="buscar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		function obtenerRangoTipo($codigo, $idrango, $tipo)
		{
			$linkbd = conectar_v7();
			$linkbd->set_charset("utf8");
			$sql = "SELECT nombre,nom_rango,avaluo_fijo,val1,val2 FROM teso_clasificapredios WHERE codigo=$codigo AND id_rango=$idrango";
			$result = mysqli_query($linkbd, $sql);
			$row = ($result ? mysqli_fetch_row($result) : null);
			$nomtipo = $row[0];
			$nomrango = $row[1];
			$tipoval = $row[2];
			$val1 = $row[3];
			$val2 = $row[4];
			if ($tipo == 0) {
				$resultado = $nomtipo;
			} else if ($tipo == 1) {
				$resultado = $nomrango;
			} else if ($tipo == 2) {
				if ($tipoval == 'A') {
					$resultado = "AVALUO";
				} else if ($tipoval == 'F') {
					$resultado = "FIJO";
				}
			} else if ($tipo == 3) {
				$resultado = $val1;
			} else if ($tipo == 4) {
				$resultado = $val2;
			}
			return $resultado;
		}
		$vigencia = date('Y');
		if (!$_POST['oculto']) {
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['valoradicion'] = 0;
			$_POST['valorreduccion'] = 0;
			$_POST['valortraslados'] = 0;
			$_POST['valor'] = 0;
		}
		if ($_POST['chacuerdo'] == '2') {
			$_POST['dcuentas'] = [];
			$_POST['dncuetas'] = [];
			$_POST['dingresos'] = [];
			$_POST['dgastos'] = [];
			$_POST['arreglotipo'] = [];
			$_POST['arreglorango'] = [];
			$_POST['dtcuentascod'] = [];
			$_POST['diferencia'] = 0;
			$_POST['cuentagas'] = 0;
			$_POST['cuentaing'] = 0;
		}
		if ($_POST['buscav'] == '1') {
			$_POST['dcuentas'] = [];
			$_POST['dncuentas'] = [];
			$_POST['dtcuentas'] = [];
			$_POST['dvalores'] = [];
			$sqlr = "select *from tesotarifaspredial where vigencia=" . $_POST['bvigencia'] . " order by tipo,estratos";

			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['dncuentas'][] = obtenerRangoTipo($row[1], $row[2], 1);
				$_POST['dtcuentas'][] = obtenerRangoTipo($row[1], $row[2], 0);
				$_POST['dvalores'][] = $row[5];
				$_POST['arreglotipo'][] = obtenerRangoTipo($row[1], $row[2], 2);
				$tipoul = obtenerRangoTipo($row[1], $row[2], 2);
				$_POST['arreglorango'][] = obtenerRangoTipo($row[1], $row[2], 3) . " - " . obtenerRangoTipo($row[1], $row[2], 4);
				$_POST['buscav'] = "";
				$_POST['dtcuentascod'][] = $row[1];
				$_POST['dcuentas'][] = $row[2];
			}
			if ($tipoul == "AVALUO") {
				$_POST['avaluoc'] = "1";
			} else if ($tipoul == "FIJO") {
				$_POST['fijo'] = "1";
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">Tarifas Vigencias</td>
			</tr>
			<tr>
				<td width="8%" class="saludo1">Buscar Vigencia:</td>
				<td width="88%"><input name="bvigencia" type="text" value="<?php echo $_POST['bvigencia'] ?>"> <input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()"> <input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav"></td>
			</tr>
		</table>
		<?php
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td style="width:97%;" class="titulos" colspan="7">Tarifas Predial</td>
				<td style="width:3%;" class="cerrar">
					<a href="teso-principal.php"> Cerrar</a>
				</td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Vigencia:</td>
				<td style="width:20%;">
					<input type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" style="width: 40%" readonly>
				</td>
				<td style="width:10%;" class="saludo1">Tipo:</td>
				<td style="width: 25%">
					<select name="tipop" onChange="validar();" id="tipop">
						<option value="">Seleccione ...</option>
						<?php
						$sql = "SELECT codigo,nombre FROM teso_clasificapredios GROUP BY codigo,nombre";
						$result = mysqli_query($linkbd, $sql);
						$check = "";
						if (isset($_POST['tipop'])) {
							if (!empty($_POST['tipop'])) {
								$check = "SELECTED";
							}
						}
						while ($row = ($result ? mysqli_fetch_array($result) : null)) {
							if (!empty($check)) {
								if ($row[0] == $_POST['tipop']) {
									echo "<option value='$row[0]' $check >$row[1]</option>";
								} else {
									echo "<option value='$row[0]'>$row[1]</option>";
								}
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name='codigo' id="codigo" val="<?php echo $_POST['codigo']; ?>" />
				</td>
				<td style="width:10%;" class="saludo1">Por Avaluo:</td>
				<td>
					<div class="c1"><input type="checkbox" id="avaluoc" name="avaluoc" onChange="validafinalizar(this)" <?php if ($_POST['avaluoc'] != "") {
																															echo "checked";
																														} ?> /><label for="avaluoc" id="t1"></label><input type="text" name="num1" value="<?php echo $_POST['num1'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 18%;text-align: center;margin-left: 3%" <?php if ($_POST['avaluoc'] == "") {
																																																																																															echo "readonly";
																																																																																														} ?>> <span>- </span> <input type="text" name="num2" value="<?php echo $_POST['num2'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 18%;text-align: center" <?php if ($_POST['avaluoc'] == "") {
																																																																																																																																																					echo "readonly";
																																																																																																																																																				} ?>></div>
				</td>
				<?php
				if ($_POST['tipop'] == 'urbano') {
				?>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Estratos:</td>
				<td>
					<select name="estrato">
						<option value="">Seleccione ...</option>
						<?php
						$sqlr = "select *from estratos where estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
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
			?>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Rango Avaluo:</td>
				<td style="width:20%;">
					<select name="rangos">
						<option value="">Seleccione ...</option>
						<?php
						if (isset($_POST['tipop'])) {
							if (!empty($_POST['tipop'])) {
								$sql = "SELECT id_rango,nom_rango FROM teso_clasificapredios WHERE codigo=$_POST[tipop] and vigencia=" . $_POST['vigencia'] . "";
								$result = mysqli_query($linkbd, $sql);
								while ($row = ($result ? mysqli_fetch_array($result) : null)) {
									echo "<option value='$row[0]'>$row[1]</option>";
								}
							}
						}
						?>
					</select>
					<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango">
				</td>
			<?php
				}
			?>
			<td style="width:10%;" class="saludo1">Valor:</td>
			<td>
				<input type="text" name="tasa" value="<?php echo $_POST['tasa'] ?>" maxlength="4" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">&nbsp; &nbsp; &nbsp; &nbsp; Por Mil
				<input type="hidden" value="0" name="agregadet">
				<input type="hidden" value="0" name="oculto">
			</td>
			<td style="width:10%;" class="saludo1">Fijo:</td>
			<td>
				<div class="c1"><input type="checkbox" id="fijo" name="fijo" onChange="validafinalizar(this)" <?php if ($_POST['fijo'] != "") {
																													echo "checked";
																												} ?> /><label for="fijo" id="t1"></label><input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()" style="margin-left: 12%"></div>
			</td>
			</tr>
		</table>
		<div class="subpantallac2">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">Detalle Tarifas</td>
				</tr>
				<tr>
					<td class="titulos2">Estratos/Rango</td>
					<td class="titulos2">Tipo</td>
					<td class="titulos2">Tasifica por</td>
					<td class="titulos2">Rango</td>
					<td class="titulos2">Tasa</td>
					<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
				</tr>
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
						echo "
								<script>
									document.getElementById('banco').focus();
									document.getElementById('banco').select();
								</script>";
					} else {
						$_POST['ntercero'] = "";
						echo "
								<script>
									document.form2.tercero.focus();	
								</script>";
					}
				}
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dtcuentas'][$posi]);
					unset($_POST['dtcuentascod'][$posi]);
					unset($_POST['dvalores'][$posi]);
					unset($_POST['arreglotipo'][$posi]);
					unset($_POST['arreglorango'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dtcuentas'] = is_array($_POST['dtcuentas']) ? array_values($_POST['dtcuentas']) : null;
					$_POST['dtcuentascod'] = is_array($_POST['dtcuentascod']) ? array_values($_POST['dtcuentascod']) : null;
					$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
					$_POST['arreglotipo'] = is_array($_POST['arreglotipo']) ? array_values($_POST['arreglotipo']) : null;
					$_POST['arreglorango'] = is_array($_POST['arreglorango']) ? array_values($_POST['arreglorango']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$sqlr = "select nombre,nom_rango from teso_clasificapredios where codigo='" . $_POST['tipop'] . "' AND id_rango='" . $_POST['rangos'] . "' ";
					$res = mysqli_query($linkbd, $sqlr);
					$row = ($res ? mysqli_fetch_array($res) : null);
					$_POST['dcuentas'][] = $_POST['rangos'];
					$_POST['dtcuentascod'][] = $_POST['tipop'];
					$_POST['dncuentas'][] = $row[1];
					$_POST['dtcuentas'][] = $row[0];
					$_POST['dvalores'][] = $_POST['tasa'];
					if ($_POST["fijo"] != '') {
						$_POST['arreglotipo'][] = "FIJO";
						$_POST['arreglorango'][] = " ";
					}
					if ($_POST["avaluoc"] != '') {
						$_POST['arreglotipo'][] = "AVALUO";
						$_POST['arreglorango'][] = $_POST['num1'] . " - " . $_POST['num2'];
					}
					$_POST['agregadet'] = 0;
					echo "
							<script>
								document.form2.banco.value='';
								document.form2.nbanco.value='';
								document.form2.cb.value='';
								document.form2.cuenta.select();
								document.form2.cuenta.focus();	
							</script>";
				}
				for ($x = 0; $x < count((array) $_POST['dncuentas']); $x++) {
					echo "
							<tr class='saludo2'>
								<td style='width:25%;'>
									<input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='hidden'>
									<input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text'  class='inpnovisibles' style='width: 100%' readonly>
								</td>
								<td style='width:20%;'>
									<input name='dtcuentascod[]' value='" . $_POST['dtcuentascod'][$x] . "' type='hidden'>
									<input name='dtcuentas[]' value='" . $_POST['dtcuentas'][$x] . "' type='text'  class='inpnovisibles' style='width: 100%' readonly>
								</td>
								<td style='width:20%;'>
									<input name='arreglotipo[]' value='" . $_POST['arreglotipo'][$x] . "' type='text'  class='inpnovisibles' style='width: 100%'>
								</td>
								<td style='width:10%;'>
									<input name='arreglorango[]' value='" . $_POST['arreglorango'][$x] . "' type='text'  class='inpnovisibles' style='width: 100%'>
								</td>
								<td style='width:10%;'>
									<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text'  class='inpnovisibles' style='width: 100%'>
								</td>
								<td style='width:5%;'>
									<a href='#' onclick='eliminar($x)'>
										<img src='imagenes/del.png'>
									</a>
								</td>
							</tr>";
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes)');
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$sqlr = "delete from tesotarifaspredial where vigencia=" . $_POST['vigencia'];
			mysqli_query($linkbd, $sqlr);
			//************** modificacion del presupuesto **************
			for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
				$sqlr = "insert into tesotarifaspredial(vigencia,tipo,estratos,ha,avaluo,tasa,estado) values('" . $_POST['vigencia'] . "','" . $_POST['dtcuentascod'][$x] . "','" . $_POST['dcuentas'][$x] . "','','','" . $_POST['dvalores'][$x] . "','S')";

				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<table class='inicio'><tr class='saludo1'><td><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>
							Ocurrió el siguiente problema:<br>
							<pre>
							</pre></center></td></tr></table>";
				} else {
					$opctipo = "";
					$val1 = 0;
					$val2 = 0;
					if ($_POST['arreglotipo'][$x] == "FIJO") {
						$opctipo = "F";
					} else {
						$opctipo = "A";
						$arreglo = explode("-", $_POST['arreglorango'][$x]);
						$val1 = $arreglo[0];
						$val2 = $arreglo[1];
					}
					$sql = "UPDATE teso_clasificapredios SET avaluo_fijo='$opctipo',val1=$val1 ,val2=$val2 WHERE codigo='" . $_POST['dtcuentascod'][$x] . "' AND  id_rango='" . $_POST['dcuentas'][$x] . "'  ";
					mysqli_query($linkbd, $sql);
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado las Tarifas con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
					echo "
							<script>
								document.form2.tercero.value='';
								document.form2.ntercero.value='';
							</script>";
				}
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>