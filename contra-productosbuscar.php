<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "contra-productosbuscar.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 - Parametrización</title>
	<?php titlepag(); ?>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

	<script>
		function buscarp(padreo, nivelo, codigo, despro, filas) {
			var nivel = 0;
			nivel = parseInt(nivelo) + 1;
			document.getElementById("padreo").value = codigo;
			document.getElementById("nivelo").value = nivel;
			document.getElementById("despro").value = despro;
			document.getElementById("filas").value = filas;
			document.form2.submit();
		}

		function buscart() {
			if (document.getElementById("padreo").value != "0") {
				var nivel = document.getElementById("nivelo").value;
				var scrtop = document.getElementById("filas").value * 26;
				var idcta = document.getElementById("padreo").value;
				nivel = parseInt(nivel) - 1;

				document.getElementById("padreo").value = document.getElementById("padrea").value;
				document.getElementById("nivelo").value = nivel;
				document.getElementById("scrtop").value = scrtop;
				document.form2.action = "contra-productosbuscar.php?idcta=" + idcta;
				document.form2.submit();
			}
		}

		function buscarr() {
			document.getElementById("padreo").value = "0";
			document.getElementById("nivelo").value = "1";
			document.getElementById("despro").value = "";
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
						document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
					case "5":
						document.getElementById('ventanam').src = "contra-productosmodificar.php?codigo=" + mensa + "&clase=" + pregunta;
				}
			}
		}

		function funcionmensaje() {}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.form2.cambioestado.value = "1";
						break;
					case "2":
						document.form2.cambioestado.value = "0";
						break;
				}
			} else {
				switch (pregunta) {
					case "1":
						document.form2.nocambioestado.value = "1";
						break;
					case "2":
						document.form2.nocambioestado.value = "0";
						break;
				}
			}
			document.form2.submit();
		}

		function cambioswitch(id, valor) {
			document.getElementById('idestado').value = id;
			var menswitch1 = 'Seguro de Desactivar ' + document.form2.clprod.value;
			var menswitch2 = 'Seguro de Activar ' + document.form2.clprod.value;
			if (valor == 1) {
				despliegamodalm('visible', '4', menswitch2, '1');
			} else {
				despliegamodalm('visible', '4', menswitch1, '2');
			}
		}
	</script>
	<script>
		window.onload = function() {
			var scrtop = document.getElementById("scrtop").value;
			$('#divdet').scrollTop(scrtop)
		}
	</script>
	<?php titlepag(); ?>
	<?php
	if (isset($_GET['idcta']))
		$gidcta = $_GET['idcta'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-productosguardar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="buscarr()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="buscart()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="contra-productosbuscar.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['padreo'] = "0";
			$_POST['nivelo'] = "1";
			$_POST['oculto'] = "1";
		}
		switch ($_POST['nivelo']) {
			case "1":
				$_POST['clprod'] = "GRUPO";
				$_POST['clpro2'] = "";
				break;
			case "2":
				$_POST['clprod'] = "SEGMENTO";
				$_POST['clpro2'] = "GRUPO";
				break;
			case "3":
				$_POST['clprod'] = "FAMILIA";
				$_POST['clpro2'] = "SEGMENTO";
				break;
			case "4":
				$_POST['clprod'] = "CLASE";
				$_POST['clpro2'] = "FAMILIA";
				break;
			case "5":
				$_POST['clprod'] = "PRODUCTO";
				$_POST['clpro2'] = "CLASE";
				break;
		}
		if ($_POST['oculto2'] == "") {
			$_POST['oculto2'] = "0";
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
		}
		//*****************************************************************
		if ($_POST['cambioestado'] != "") {
			if ($_POST['cambioestado'] == "1") {
				$sqlr = "UPDATE productospaa SET estado='S' WHERE codigo='$_POST[idestado]'";
				($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			} else {
				$sqlr = "UPDATE productospaa SET estado='N' WHERE codigo='$_POST[idestado]'";
				($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			}
			echo "<script>document.form2.cambioestado.value=''</script>";
		}
		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado']] = 0;
			}
			echo "<script>document.form2.nocambioestado.value=''</script>";
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="1">:: PRODUCTOS</td>
				<td class="cerrar" style='width:7%'><a href="para-principal.php">Cerrar</a></td>
			</tr>
			<tr>
			</tr>
		</table>
		<input type="hidden" name="filas" id="filas" value="<?php echo $_POST['filas']; ?>">
		<input type="hidden" name="scrtop" id="scrtop" value="<?php echo $_POST['scrtop']; ?>">
		<input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2']; ?>">
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
		<div id="divdet" class="subpantallac5" style="height:72%; width:99.6%; margin-top:0px; overflow-x:hidden">
			<table>
				<?php
				$sqlr = "SELECT * FROM productospaa WHERE padre='$_POST[padreo]' ORDER BY codigo";
				$sqlt = "SELECT * FROM productospaa WHERE padre='$_POST[padreo]' ORDER BY codigo";
				$resp = mysqli_query($linkbd, $sqlr);
				$rest = mysqli_query($linkbd, $sqlt);
				$rowt = $rest instanceof \mysqli_result ? mysqli_fetch_row($rest) : null;
				$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$sqlp = "SELECT * FROM productospaa WHERE codigo='$rowt[3]'";
				$rowp = ($legacyQueryResult = mysqli_query($linkbd, $sqlp)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$_POST['padrea'] = $rowp[3];
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$con = 1;
				if ($rowp[1] != "") {
					$titulo = $_POST['clpro2'] . " \"$rowp[1]\"";
				} else {
					$titulo = $_POST['clprod'];
				}
				echo "<table  class='inicio' align='center' >
      					<tr>
        					<td class='titulos' style=\"width:97%;\" colspan='7'>::BUSQUEDA POR $titulo</td>
      					</tr>
      					<tr>
							<td class='titulos2' style='width:6%;'>Item</td>
							<td class='titulos2' style='width:10%;'>C&oacute;digo</td>
							<td class='titulos2' >Descripci&oacute;n " . ucfirst(strtolower($_POST['clprod'])) . "</td>
							<td class='titulos2' colspan='2' style='width:5%;'>ESTADO</td>
							<td class='titulos2' style='width:5%; '>Modificar</td>
      					</tr>";
				$filas = 1;
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					if ($_POST['nivelo'] != "5") {
						$tbusqueda = "onClick='buscarp(\"$row[3]\",\"$row[2]\",\"$row[0]\",\"$row[1]\",\"$filas\");'";
					} else {
						$tbusqueda = "";
					}
					if ($row[4] == 'S') {
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						$coloracti = "#0F0";
						$_POST['lswitch1'][$row[0]] = 0;
					} else {
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
						$coloracti = "#C00";
						$_POST['lswitch1'][$row[0]] = 1;
					}
					if ($gidcta != "") {
						if ($gidcta == $row[0]) {
							$estilo = 'background-color:yellow';
						} else {
							$estilo = "";
						}
					} else {
						$estilo = "";
					}

					echo "
						<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" style='$estilo'>
							<td $tbusqueda><a href='#'>$con</a></td>
							<td $tbusqueda><a href='#'>$row[0]</a></td>
							<td $tbusqueda><a href='#'>$row[1]</a></td>
							<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
							<td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"$row[0]\",\"" . $_POST['lswitch1'][$row[0]] . "\")' /></td>
							<td style='text-align:center;'><a href='#' onClick='despliegamodalm(\"visible\",\"5\",\"$row[0]\",\"" . ucfirst(strtolower($_POST['clprod'])) . "\")'><img src='imagenes/b_edit.png' title='Modificar' style='width:18px'/></a></td>
						</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$filas++;
				}
				echo "</table>";
				if ($_POST['oculto'] == "4") {
					$_POST['oculto'] = "1";
					echo "<script>despliegamodalm('visible','3','Se realizo con Exito la Modificaci�n');</script>";
				}
				?>
			</table>
		</div>
		<input type="hidden" name="despro" id="despro" value="<?php echo $_POST['despro']; ?>">
		<input type="hidden" name="padreo" id="padreo" value="<?php echo $_POST['padreo']; ?>">
		<input type="hidden" name="padrea" id="padrea" value="<?php echo $_POST['padrea']; ?>">
		<input type="hidden" name="clprod" id="clprod" value="<?php echo $_POST['clprod']; ?>">
		<input type="hidden" name="clpro2" id="clpro2" value="<?php echo $_POST['clpro2']; ?>">
		<input type="hidden" name="nivelo" id="nivelo" value="<?php echo $_POST['nivelo']; ?>">
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
	</form>
	</div>
	</div>
</body>

</html>