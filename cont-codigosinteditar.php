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
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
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
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscactap(e) {
			if (document.form2.cuentap.value != "") {
				document.form2.bcp.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.getElementById('ncuentap').value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar Detalle', '1');
		}

		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			if (document.form2.codigo.value != '' && validacion01.trim() != '' && document.getElementById('condeta').value != "0") {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contcodigosint-ventana01.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value != "0") {
					document.getElementById('valfocus').value = '0';
					document.getElementById('cuentap').focus();
					document.getElementById('cuentap').select();
				}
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

		function funcionmensaje() {
			document.location.href = "cont-codigosint.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "6";
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function adelante(scrtop, numpag, limreg, filtro) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('idnum').value;
			actual = parseFloat(actual) + 1;
			if (actual <= parseFloat(maximo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}
				location.href = "cont-codigosinteditar.php?idr=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('idnum').value;
			actual = parseFloat(actual) - 1;
			if (actual >= parseFloat(minimo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}
				location.href = "cont-codigosinteditar.php?idr=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('idnum').value;
			location.href = "cont-codigosintbuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='cont-codigosint.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='cont-codigosintbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<?php
	if ($_GET['idr'] != "") {
		echo "<script>document.getElementById('codrec').value=" . $_GET['idr'] . ";</script>";
	}
	$sqlr = "SELECT MIN(idnum), MAX(idnum) FROM contcodigosinternos ORDER BY idnum";
	$res = mysqli_query($linkbd, $sqlr);
	$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
	$_POST['minimo'] = $r[0];
	$_POST['maximo'] = $r[1];
	if ($_POST['oculto'] == "") {
		if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
			if ($_POST['codrec'] != "") {
				$sqlr = "SELECT * FROM contcodigosinternos WHERE idnum='" . $_POST['codrec'] . "'";
			} else {
				$sqlr = "SELECT * FROM contcodigosinternos WHERE idnum ='" . $_GET['idr'] . "'";
			}
		} else {
			$sqlr = "SELECT * FROM contcodigosinternos ORDER BY idnum DESC";
		}
		$res = mysqli_query($linkbd, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['idnum'] = $row[0];
		$_POST['codigo'] = $row[1];
		$_POST['nombre'] = $row[2];
		if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "6") && ($_POST['oculto'] != "7") && ($_POST['oculto'] != "1")) {
			$sqlr = "SELECT * FROM contcodigosinternos_det WHERE idnum='" . $_POST['idnum'] . "'";
			$cont = 0;
			unset($_POST['dcodigo']);
			unset($_POST['dncuentas']);
			unset($_POST['dconceptos']);
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['dcodigo'][$cont] = $row[2];
				$_POST['dncuentas'][$cont] = $row[3];
				$_POST['dconceptos'][$cont] = $row[4];
				$cont = $cont + 1;
			}
			$sqlr = "SELECT * FROM contcodigosinternos WHERE idnum='" . $_POST['idnum'] . "'";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['codigo'] = $row[1];
				$_POST['nombre'] = $row[2];
			}
		}
	}
	?>
	<form name="form2" method="post" action="">
		<input type="hidden" name="valfocus" id="valfocus" value="1" />
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="4">.: Agregar C&oacute;digos Internos</td>
				<td style="width:7%"><label class="boton02" onClick="location.href='cont-principal.php'">Cerrar</label></td>
			</tr>
			<tr style="height: 35px;">
				<td class="tamano01" style="width:2cm;">C&oacute;digo:</td>
				<td style="width:10%;"><img src="imagenes/back.png" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior" />&nbsp;<input type="text" name="codigo" id="codigo" value="<?php echo @$_POST['codigo']; ?>" maxlength="5" style="width:35%;height:35px!important;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" class="tamano02" readonly />&nbsp;<img src="imagenes/next.png" onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente" /></td>
				<input type="hidden" name="codrec" id="codrec" value="<?php echo @$_POST['codrec'] ?>" />
				<td class="tamano01" style="width:3cm;">Nombre:</td>
				<td><input type="text" name="nombre" id="nombre" value="<?php echo @$_POST['nombre']; ?>" style="width:100%;height:35px!important;" onKeyUp="return tabular(event,this)" class="tamano02" /></td>
			</tr>
		</table>
		<input type="hidden" name="maximo" id="maximo" value="<?php echo @$_POST['maximo'] ?>" />
		<input type="hidden" name="minimo" id="minimo" value="<?php echo @$_POST['minimo'] ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="idnum" id="idnum" id="" value="<?php echo @$_POST['idnum']; ?>" />
		<table class="inicio">
			<tr>
				<td colspan="6" class="titulos">Agregar Variable de Pago</td>
			</tr>
			<tr style="height: 35px;">
				<td class="tamano01" style="width:15%;">Varible de Pago: </td>
				<td colspan="1" valign="middle" style="width:15%;"><input type="text" id="cuentap" name="cuentap" class="tamano02" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['cuentap'] ?>" style="background-color:#7cf5ba;width:98%;height:35px!important;" title="Doble Click Listado Cuentas" onDblClick="despliegamodal2('visible');" /></td>
				<td><input type="text" name="ncuentap" id="ncuentap" value="<?php echo @$_POST['ncuentap']; ?>" style="width:100%;height:35px!important;" class="tamano02" readonly /></td>
				<td style="padding-bottom:0px"><em class="botonflecha" onClick="agregardetalle()">Agregar</em></td>
				<input type="hidden" name="agregadet" value="0" />
				<input type="hidden" name="bcp" id="bcp" value="" />
				<input type="hidden" name="nconcepto" id="nconcepto" value="<?php echo @$_POST['nconcepto']; ?>" />
			</tr>
		</table>
		<?php
		//**** busca cuenta
		if ($_POST['bcp'] != '') {
			$nresul = buscacuentapres($_POST['cuentap'], 2);
			if ($nresul != '') {
				echo "
							<script>
								document.getElementById('bcp').value='';
								document.getElementById('ncuentap').value='$nresul';
								document.getElementById('concecont').focus();
							</script>";
			} else {
				echo "<script>document.getElementById('valfocus').value='3';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		?>
		<div class="subpantalla" style="height:40.5%; width:99.5%;overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Detalle C&oacute;digo - Variable de Pago</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:5%;">Item</td>
					<td class="titulos2" style="width:15%;">Cod. Variable</td>
					<td class="titulos2">Nombre Variable</td>
					<td class="titulos2" style="width:10%;">Concepto Contable</td>
					<td class="titulos2" style="width:3%;text-align:center;"><img src="imagenes/del.png" /></td>
				</tr>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				if ($_POST['oculto'] == '6') {
					$posi = $_POST['elimina'];
					unset($_POST['dcodigo'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dconceptos'][$posi]);
					$_POST['dcodigo'] = is_array($_POST['dcodigo']) ? array_values($_POST['dcodigo']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dconceptos'] = is_array($_POST['dconceptos']) ? array_values($_POST['dconceptos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dcodigo'][] = $_POST['cuentap'];
					$_POST['dncuentas'][] = $_POST['ncuentap'];
					$_POST['dconceptos'][] = $_POST['nconcepto'];
					$_POST['agregadet'] = 0;
					echo "
								<script>
									document.form2.cuentap.value='';
									document.form2.ncuentap.value='';
									document.form2.nconcepto.value='';
							</script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$cdtll = count((array) $_POST['dcodigo']);
				$_POST['condeta'] = $cdtll;
				for ($x = 0; $x < $cdtll; $x++) {
					echo "
							<input type='hidden' name='dcodigo[]' value='" . $_POST['dcodigo'][$x] . "'/>
							<input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
							<input type='hidden' name='dconceptos[]' value='" . $_POST['dconceptos'][$x] . "'/>
							<tr class='$iter'>
								<td>" . ($x + 1) . "</td>
								<td>" . $_POST['dcodigo'][$x] . "</td>
								<td>" . $_POST['dncuentas'][$x] . "</td>
								<td>" . $_POST['dconceptos'][$x] . "</td>
								<td style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)' class='icomen1'/></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
				<tr></tr>
			</table>
		</div>
		<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST['condeta']; ?>" />
		<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == '2') {
			if ($_POST['nombre'] != "") {
				$sqlr = "UPDATE contcodigosinternos SET nombre='" . iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $_POST['nombre']) . "' WHERE idnum = '" . $_POST['idnum'] . "'";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD contcodigosinternos, No se pudo ejecutar la petici�n');</script>";
				} else {
					$sqlr = "DELETE FROM contcodigosinternos_det WHERE idnum='" . $_POST['idnum'] . "'";
					mysqli_query($linkbd, $sqlr);
					for ($x = 0; $x < count((array) $_POST['dcodigo']); $x++) {
						$niddet = selconsecutivo('contcodigosinternos_det', 'iddet');
						$sqlr = "INSERT INTO contcodigosinternos_det (iddet,idnum,codigo,nombre,concepto,estado)VALUES ('$niddet','" . $_POST['idnum'] . "','" . $_POST['dcodigo'][$x] . "','" . $_POST['dncuentas'][$x] . "', '" . $_POST['dconceptos'][$x] . "','S')";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD contcodigosinternos_det, No se pudo ejecutar la petici�n');</script>";
						} else {
							echo "<script>despliegamodalm('visible','3','Se ha almacenado la Variable con Exito');</script>";
						}
					} //***** fin del for	
				}
			} else {
				echo "<script>despliegamodalm('visible','2','Falta informacion para Crear la Variable');</script>";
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
	</div>
	</div>
</body>

</html>