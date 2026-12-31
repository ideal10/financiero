<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Actualizacion IGAC (ams-treasury/property_mutations).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			var ult = document.form2.ultimo.value;
			if (ult == document.form2.dvigen.value) {
				alert("Existe avaluo para esta vigencia");
			} else {
				if (document.form2.dvigen.value != "" && document.form2.ava.value != "") {
					document.form2.agregadet.value = 1;
					document.form2.submit();
				} else {
					alert("Falta informacion para poder Agregar");
				}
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

			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}

		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscar() {
			document.form2.actualiza.value = '0';
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "catastral-ventana01.php";
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-predialactualizar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="buscar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	function buscarCc($cc)
	{
		$vecotorCcInsert = explode('@@@', $_POST['vecotorCcInsert']);
		$existe = false;
		for ($i = 0; $i < count(is_array($vecotorCcInsert ?? null) ? $vecotorCcInsert : []); $i++) {
			if ($vecotorCcInsert[$i] == $cc) {
				$existe = true;
			}
		}
		return $existe;
	}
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
		$_POST['diferencia'] = 0;
		$_POST['cuentagas'] = 0;
		$_POST['cuentaing'] = 0;
	}
	?>
	<form name="form2" method="post" action="">
		<?php
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		if ($_POST['oculto'] == '2') {
			$sqlr = "select *from tesopredios where cedulacatastral='" . $_POST['codcat'] . "' order by ord";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['doc'][] = $row[4];
				$_POST['ords'][] = $row[1];
				$_POST['ntercero'][] = $row[6];
				$_POST['tercero'][] = $row[5];
			}
		}
		if ($_POST['buscav'] == '1') {
			$_POST['dvigencias'] = [];
			$_POST['davaluos'] = [];
			$_POST['dtodos'] = [];
			$_POST['dtots'] = [];
			$_POST['dords'] = [];
			$_POST['doc'] = [];
			$_POST['ords'] = [];
			$_POST['ntercero'] = [];
			$_POST['tercero'] = [];
			$_POST['dtasa'] = [];
			$sqlr = "select *from tesopredios where cedulacatastral='" . $_POST['codcat'] . "' order by ord";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {

				$_POST['doc'][] = $row[4];
				$_POST['ords'][] = $row[1];
				$_POST['ntercero'][] = $row[6];
				$_POST['tercero'][] = $row[5];
				$_POST['catastral'] = $row[0];
				$_POST['direccion'] = $row[7];
				$_POST['ha'] = $row[8];
				$_POST['mt2'] = $row[9];
				$_POST['areac'] = $row[10];
				$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
				$_POST['avaluo2'] = number_format((float) ($row[11] ?? 0), 2);
				$_POST['vavaluo'] = $row[11];
				$_POST['tipop'] = $row[15];
				$_POST['rangos'] = $row[16];
				$tipopp = $row[15];
				$_POST['dtcuentas'][] = $row[1];
				$_POST['dvalores'][] = $row[5];
				$_POST['buscav'] = "";
			}
			$sqlr = "select * from tesoprediosavaluos where codigocatastral='" . $_POST['codcat'] . "'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['dvigencias'][] = $row[0];
				$_POST['davaluos'][] = $row[2];
				$_POST['dtodos'][] = $row[3];
				$_POST['dords'][] = $row[6];
				$_POST['dtots'][] = $row[5];
				$_POST['dtod'] = $row[3];
				$_POST['dor'] = $row[6];
				$_POST['dtot'] = $row[5];
				$_POST['dtasa'][] = $row[10];
			}
		}
		?>
		<input type="hidden" value="" name="tipoDoc" id="tipoDoc">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Actualizar Avaluos</td>
				<td class="cerrar" style='width:7%'><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>

			<tr>
				<td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
				<td colspan="2"><input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('codcat').focus();document.getElementById('codcat').select();">
					<input id="ord" type="hidden" name="ord" value="<?php echo $_POST['ord'] ?>" style="width:5%;" readonly>
					<input id="tot" type="hidden" name="tot" value="<?php echo $_POST['tot'] ?>" style="width:5%;" readonly>
					<input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" id="oculto" name="oculto">
					<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav">
					<input type="hidden" value="<?php echo $_POST['actualiza'] ?>" name="actualiza">
					<a title="Listado de Predios" onClick="despliegamodal2('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
					<input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()">
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="10">Informaci&oacute;n Predio</td>
			</tr>
			<tr>
				<td class="saludo1">C&oacute;digo Catastral:</td>
				<td style="width:10%;">
					<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
					<input style="width:100%;" name="catastral" type="text" id="catastral" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" readonly>
				</td>

				<td class="saludo1">Avaluo:</td>
				<td style="width:10%;">
					<input style="width:100%;" name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>">
				</td>

				<td class="saludo1">Area Cons:</td>
				<td style="width:10%;">
					<input style="width:100%;" name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>">
				</td>
				<td class="saludo1">Ha:</td>
				<td style="width:10%;">
					<input style="width:100%;" name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>">
				</td>
				<td class="saludo1">Mt2:</td>
				<td style="width:10%;">
					<input style="width:100%;" name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>">
				</td>
			</tr>
			<tr>
				<td width="119" class="saludo1">Tipo:</td>
				<td width="202">
					<select name="tipop" id="tipop" style="width: 100%">
						<option value="">Seleccione ...</option>
						<?php
						$sql = "SELECT codigo,nombre FROM teso_clasificapredios WHERE vigencia='$vigusu' GROUP BY codigo,nombre";
						$result = mysqli_query($linkbd, $sql);
						while ($row = ($result ? mysqli_fetch_array($result) : null)) {
							if ($row[0] == $_POST['tipop']) {
								echo "<option value='$row[0]' SELECTED >$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}

						?>
					</select>
				</td>
				<td class="saludo1">Direcci&oacute;n:</td>
				<td colspan='3'>
					<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
					<input style='width: 100%;' name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>">
				</td>

				<td class="saludo1">Estado:</td>
				<td style="width:10%;">
					<select style="width:100%;" name="estadop" onChange="">
						<option value="">Seleccione ...</option>
						<option value="S" <?php if ($_POST['estadop'] == 'S') echo "SELECTED" ?>>Activo</option>
						<option value="N" <?php if ($_POST['estadop'] == 'N') echo "SELECTED" ?>>Inactivo</option>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Vigencia:</td>
				<td style="width:10%;">
					<input type="text" value="<?php echo $_POST['dvigen'] ?>" name="dvigen">
				</td>
				<td class="saludo1">Avaluo:</td>
				<td style="width:10%;">
					<input type="text" value="<?php echo $_POST['ava'] ?>" name="ava">
					<input type="hidden" value="<?php echo $_POST['dtod'] ?>" name="dtod">
					<input type="hidden" value="<?php echo $_POST['dor'] ?>" name="dor">
					<input type="hidden" value="<?php echo $_POST['dtot'] ?>" name="dtot">
				</td>
				<td class="saludo1">Tasa:</td>
				<td>
					<input type="text" name="tasa" value="<?php echo $_POST['tasa'] ?>">
				</td>
				<td>
					<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
					<input type="hidden" value="0" name="agregadet">
				</td>
			</tr>
		</table>
		</div>
		</td>

		<td style="width:25%;" valign="top">
			<div class="subpantalla" style=" width:99.6%; overflow-x:hidden;">
				<table class="inicio" id='tablavaluos'>
					<tr>
						<td class="titulos" colspan="8">Avaluos Vigencias</td>
					</tr>

					<tr>
						<td class="titulos2">Vigencia</td>
						<td class="titulos2">Avaluo</td>
						<td class="titulos2">PAGO(S/N)</td>
						<td class="titulos2">Ord</td>
						<td class="titulos2">Tot</td>
						<td class="titulos2">Tasa x mil</td>
						<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
					</tr>
					<?php
					if ($_POST['elimina'] != '') { 	//echo "entra";
						//echo $_POST[elimina];
						//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
						$posi = $_POST['elimina'];
						unset($_POST['dvigencias'][$posi]);
						unset($_POST['davaluos'][$posi]);
						unset($_POST['dtodos'][$posi]);
						unset($_POST['dords'][$posi]);
						unset($_POST['dtots'][$posi]);
						unset($_POST['dtasa'][$posi]);
						$_POST['dvigencias'] = is_array($_POST['dvigencias']) ? array_values($_POST['dvigencias']) : null;
						$_POST['davaluos'] = is_array($_POST['davaluos']) ? array_values($_POST['davaluos']) : null;
						$_POST['dtodos'] = is_array($_POST['dtodos']) ? array_values($_POST['dtodos']) : null;
						$_POST['dords'] = is_array($_POST['dords']) ? array_values($_POST['dords']) : null;
						$_POST['dtots'] = is_array($_POST['dtots']) ? array_values($_POST['dtots']) : null;
						$_POST['dtasa'] = is_array($_POST['dtasa']) ? array_values($_POST['dtasa']) : null;
					?>
						<script>
							//document.form2.cuenta.focus();	
							document.form2.dvigen.value = "";
							document.form2.ava.value = "";
							document.form2.cb.value = "";
							document.form2.dvigen.select();
							document.form2.dvigen.focus();
						</script>
					<?php
					}
					if ($_POST['agregadet'] == '1') {
						// $_POST[dcuentas][]=$_POST[estrato];		
						$_POST['dvigencias'][] = $_POST['dvigen'];
						$_POST['davaluos'][] = $_POST['ava'];
						$_POST['dtodos'][] = $_POST['dtod'];
						$_POST['dords'][] = $_POST['dor'];
						$_POST['dtots'][] = $_POST['dtot'];
						$_POST['dtasa'][] = $_POST['tasa'];
						$_POST['agregadet'] = 0;

					?>
						<script>
							//document.form2.cuenta.focus();	
							document.form2.dvigen.value = "";
							document.form2.ava.value = "";
							document.form2.cb.value = "";
							document.form2.dvigen.select();
							document.form2.dvigen.focus();
						</script>
					<?php
					}
					$co = "zebra1";
					$co2 = "zebra2";
					$_POST['ultimo'] = '';
					$tam = count((array) $_POST['dvigencias']);
					for ($x = 0; $x < $tam; $x++) {
						echo "
									<tr>
										<td class='$co' style='width:20%'>
											<input type='text' style='width:100%' name='dvigencias[]' value='" . $_POST['dvigencias'][$x] . "' readonly>
										</td>
										<td class='$co' style='width:30%'>
											<input type='text' style='width:100%' name='davaluos[]' value='" . $_POST['davaluos'][$x] . "' readonly>
										</td>
										<td class='$co' style='width:20%'>
											<input type='text' style='width:100%' name='dtodos[]' value='" . $_POST['dtodos'][$x] . "' maxlength=1>
											<input type='hidden'  name='dsistema[]' value='S'>
										</td>
										<td class='$co' style='width:12%'>
											<input type='text' style='width:100%' name='dords[]' value='" . $_POST['dords'][$x] . "' readonly>
										</td>
										<td class='$co' style='width:12%'>
											<input type='text' style='width:100%' name='dtots[]' value='" . $_POST['dtots'][$x] . "' readonly>
										</td>
										<td class='$co' style='width:12%'>
											<input type='text' style='width:100%' name='dtasa[]' value='" . $_POST['dtasa'][$x] . "'>
										</td>
										<td class='$co' style='width:5%;'>
											<a href='#' onclick='eliminar($x)' style='100%'>
												<img src='imagenes/del.png'>
											</a>
										</td>
									</tr>";
						$_POST['ultimo'] = $_POST['dvigencias'][$x];
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
					}

					?>
					<input type="hidden" value="<?php echo $_POST['ultimo'] ?>" name="ultimo">
				</table>
			</div>
		</td>
		</tr>

		<input id="vectorOrd" type="hidden" name="vectorOrd">
		<input id="vectorTipoDoc" type="hidden" name="vectorTipoDoc">
		<input id="vecotorCc" type="hidden" name="vecotorCc">
		<input id="vecotorNombre" type="hidden" name="vecotorNombre">

		<input id="vecotorCcEliminar" type="hidden" name="vecotorCcEliminar">
		<input id="vecotorCcInsert" type="hidden" name="vecotorCcInsert">
		</table>
		<?php
		if ($_POST['oculto'] == '2') {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Actualizacion IGAC (ams-treasury/property_mutations)');
			//******crear y actualizar predio avaluos	
			$tam = count((array) $_POST['dvigencias']);
			$sql = "UPDATE tesopredios SET ha=$_POST[ha],met2=$_POST[mt2],areacon=$_POST[areac] WHERE cedulacatastral='" . $_POST['catastral'] . "' ";
			mysqli_query($linkbd, $sql);
			for ($x = 0; $x < $tam; $x++) {
				$sqlr = "insert into tesoprediosavaluos (vigencia,codigocatastral,avaluo,pago,estado,tot,ord,ha,met2,areacon,tasa) values ('" . $_POST['dvigencias'][$x] . "','" . $_POST['catastral'] . "','" . $_POST['davaluos'][$x] . "','" . $_POST['dtodos'][$x] . "','S','" . $_POST['dtots'][$x] . "','" . $_POST['dords'][$x] . "',$_POST[ha],$_POST[mt2],$_POST[areac],'" . $_POST['dtasa'][$x] . "')";
				if ($_POST['ha'] == '') {
					$_POST['ha'] = 0;
				}
				if ($_POST['areac'] == '') {
					$_POST['areac'] = 0;
				}
				if ($_POST['mt2'] == '') {
					$_POST['mt2'] = 0;
				}

				//echo $sqlr;
				mysqli_query($linkbd, $sqlr);
				$sqlr = "update tesoprediosavaluos set pago='" . $_POST['dtodos'][$x] . "',ha=$_POST[ha],met2=$_POST[mt2],areacon=$_POST[areac],tasa='" . $_POST['dtasa'][$x] . "' where codigocatastral='" . $_POST['catastral'] . "' AND Vigencia='" . $_POST['dvigencias'][$x] . "'";
				mysqli_query($linkbd, $sqlr);

				$sqlr = "update tesoprediosavaluos set avaluo='" . $_POST['davaluos'][$x] . "' where codigocatastral='" . $_POST['catastral'] . "' AND Vigencia='" . $_POST['dvigencias'][$x] . "'";
				mysqli_query($linkbd, $sqlr);

				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<table class='inicio'><tr class='saludo1'><td><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
					//	 $e =mysql_error($respquery);
					echo "Ocurrió el siguiente problema:<br>";
					//echo htmlentities($e['message']);
					echo "<pre>";
					///echo htmlentities($e['sqltext']);
					// printf("\n%".($e['offset']+1)."s", "^");
					echo "</pre></center></td></tr></table>";
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha actualizado con exito <img src='imagenes/confirm.png'></center></td></tr></table>";
		?>
					<script>
						document.form2.tercero.value = "";
						document.form2.ntercero.value = "";
					</script>
		<?php
				}
			}
		}
		?>

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</table>
	</div>
	</div>
</body>

</html>