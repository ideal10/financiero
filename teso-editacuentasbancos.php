<?php
error_reporting(0);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			}
		}

		function validar() {
			document.getElementById('oculto').value = '7';
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.tercero.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar los Cambios', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Modificar los Datos');
				document.form2.tercero.focus();
				document.form2.tercero.select();
			}
		}

		function agregardetalle() {
			if (document.form2.banco.value != "" && document.form2.cb.value != "") {
				document.form2.agregadet.value = 1;
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Agregar el Registro');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar el Registro', '2');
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = '6';
					document.form2.submit();
					break;
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			}
		}

		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('idcuenta').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('idcuenta').value = next;
				var idcta = document.getElementById('idcuenta').value;
				document.form2.action = "teso-editacuentasbancos.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('idcuenta').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('idcuenta').value = prev;
				var idcta = document.getElementById('idcuenta').value;
				document.form2.action = "teso-editacuentasbancos.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idrcta = document.getElementById('idcuenta').value;
			location.href = "teso-buscacuentasbancos.php?idcta=" + idrcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 23 * $totreg;
	?>
	<table>
		<tr>
			<script>
				barra_imagenes("para");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("para"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-cuentasbancos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscacuentasbancos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<?php
		if ($_GET['idr'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idr];</script>";
		}
		$sqlr = "select MIN(tesobancosctas.ncuentaban), MAX(tesobancosctas.ncuentaban) from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta ORDER BY cuentasnicsp.cuenta";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['minimo'] = $r[0];
		$_POST['maximo'] = $r[1];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select * from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta and tesobancosctas.ncuentaban='$_POST[codrec]'";
				} else {
					$sqlr = "select * from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta and tesobancosctas.ncuentaban ='$_GET[idr]'";
				}
			} else {
				$sqlr = "select * from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta ORDER BY cuentasnicsp.cuenta DESC";
			} //echo $sqlr;
			$res = mysqli_query($linkbd, $sqlr);
			$row = ($res ? mysqli_fetch_row($res) : null);
			$_POST['idcuenta'] = $row[24];
		}
		if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "6") && ($_POST['oculto'] != "7")) {
			$sqlr = "select * from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta and tesobancosctas.ncuentaban='$_POST[idcuenta]' ORDER BY cuentasnicsp.cuenta";
			$res = mysqli_query($linkbd, $sqlr);
			$rowt = ($res ? mysqli_fetch_row($res) : null);
			//BUSCAR CUENTAS
			$sqlr = "select terceros.cedulanit, terceros.razonsocial, cuentasnicsp.nombre, cuentasnicsp.cuenta, tesobancosctas.ncuentaban, tesobancosctas.tipo  from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta and tesobancosctas.tercero=$rowt[12] ORDER BY cuentasnicsp.cuenta";
			$res = mysqli_query($linkbd, $sqlr);
			$cont = 0;
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['tercero'] = $row[0];
				$_POST['ntercero'] = $row[1];
				$_POST['dncuentas'][$cont] = $row[2];
				$_POST['dcuentas'][$cont] = $row[3];
				$_POST['dcbs'][$cont] = $row[4];
				$_POST['dtcuentas'][$cont] = $row[5];
				$cont = $cont + 1;
			}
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
		//NEXT
		$sqln = "select * from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta and tesobancosctas.ncuentaban > '$_POST[idcuenta]' ORDER BY tesobancosctas.ncuentaban ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = ($resn ? mysqli_fetch_row($resn) : null);
		$next = "'" . $row[24] . "'";
		//PREV
		$sqlp = "select * from terceros, tesobancosctas, cuentasnicsp where terceros.cedulanit=tesobancosctas.tercero and cuentasnicsp.cuenta=tesobancosctas.cuenta and tesobancosctas.ncuentaban < '$_POST[idcuenta]' ORDER BY tesobancosctas.ncuentaban DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
		$prev = "'" . $row[24] . "'";
		?>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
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
				<td class="titulos" colspan="5">.: Editar Cuentas Bancarias</td>
				<td class="cerrar" style="width:7%" onClick="location.href='para-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:7%;">Nit Tercero:</td>
				<td style="width:15%">
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior"></a>
					<input id="tercero" type="text" name="tercero" style="width:60%" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">
					<input type="hidden" value="0" name="bt">
					<input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto" id="oculto">
					<input type="hidden" name="idcuenta" id="idcuenta" value="<?php echo $_POST['idcuenta'] ?>">
					<a href="#" onClick="mypop=window.open('terceros-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
					<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
				<td width="298" colspan="2">
					<input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:50%" readonly>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">Cuentas</td>
			</tr>
			<tr>
				<td width="27%" class="saludo1">Cuenta Contable:</td>
				<td width="20%">
					<select name="banco" id="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione.....</option>
						<?php
						$sqlr = "SELECT TB1.* FROM cuentasnicsp TB1 WHERE left(TB1.cuenta,4)='1110' AND TB1.estado='S' AND TB1.tipo='Auxiliar' AND NOT EXISTS (SELECT TB2.cuenta FROM tesobancosctas TB2 WHERE TB2.cuenta=TB1.cuenta) ORDER BY TB1.cuenta";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							if ("$row[0]" == $_POST['banco']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								$_POST['nbanco'] = $row[1];
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
				</td>
				<td width="12%" class="saludo1">Cuenta Bancaria:</td>
				<td width="41%"><input name="cb" type="text" size="20" value="<?php echo $_POST['cb'] ?>" onKeyUp="return tabular(event,this)"></td>
			</tr>
			<tr>
				<td class="saludo1">Tipo:</td>
				<td>
					<select name="tipocta" id="tipocta" onKeyUp="return tabular(event,this)" onChange="validar()">
						<option value="Ahorros" <?php if ($_POST['tipocta'] == 'Ahorros') echo "SELECTED"; ?>>Ahorros</option>
						<option value="Corriente" <?php if ($_POST['tipocta'] == 'Corriente') echo "SELECTED"; ?>>Corriente</option>
					</select>
				</td>
				<td>
					<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet">
				</td>
			</tr>
		</table>
		<div class="subpantallac2">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="5">Detalle Cuentas</td>
				</tr>
				<tr>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Cuenta Bancaria</td>
					<td class="titulos2">Cuenta Contable</td>
					<td class="titulos2">Tipo Cuenta</td>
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
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dtcuentas'][$posi]);
					unset($_POST['dcbs'][$posi]);
					$_POST['dcuentas'] = array_values($_POST['dcuentas']);
					$_POST['dncuentas'] = array_values($_POST['dncuentas']);
					$_POST['dtcuentas'] = array_values($_POST['dtcuentas']);
					$_POST['dcbs'] = array_values($_POST['dcbs']);
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dcuentas'][] = $_POST['banco'];
					$_POST['dncuentas'][] = $_POST['nbanco'];
					$_POST['dtcuentas'][] = $_POST['tipocta'];
					$_POST['dcbs'][] = $_POST['cb'];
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
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "<tr>
									<td class='saludo2'>
										<input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='80' readonly>
									</td>
									<td class='saludo2'>
										<input name='dcbs[]' value='" . $_POST['dcbs'][$x] . "' type='text' size='45'>
									</td>
									<td class='saludo2'>
										<input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' readonly>
									</td>
									<td class='saludo2'>
										<input name='dtcuentas[]' value='" . $_POST['dtcuentas'][$x] . "' type='text' size='15'>
									</td>
									<td class='saludo2'>
										<a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a>
									</td>
								</tr>";
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			$sqlr = "delete from tesobancosctas where tercero='" . $_POST['tercero'] . "'";
			mysqli_query($linkbd, $sqlr);
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			echo count((array) $_POST['dcuentas']);
			//************** modificacion del presupuesto **************
			for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
				$sqlr = "insert into tesobancosctas (cuenta,tercero,ncuentaban,tipo,estado) values('" . $_POST['dcuentas'][$x] . "','$_POST[tercero]','" . $_POST['dcbs'][$x] . "','" . $_POST['dtcuentas'][$x] . "','S')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "
							<table class='inicio'>
								<tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>
								Ocurrió el siguiente problema:<br>
								<pre>
								</pre></center></td></tr>
							</table>";
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Cuenta con Exito</center></td></tr></table>";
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
</body>

</html>