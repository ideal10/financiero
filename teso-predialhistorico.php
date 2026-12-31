<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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

	<script src="JQuery/jquery-2.1.4.min.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript">
		function buscar() {
			// alert("dsdd");
			document.form2.oculto.value = '1';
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
			<button type="button" onclick="location.href='teso-predialactualizar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<form name="form2" method="post" action="">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">.: Actualizar Predios</td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>

			<tr>
				<td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
				<td>
					<input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('codcat').focus();document.getElementById('codcat').select();">
					<input id="ord" type="hidden" name="ord" value="<?php echo $_POST['ord'] ?>" style="width:5%;" readonly>
					<input id="tot" type="hidden" name="tot" value="<?php echo $_POST['tot'] ?>" style="width:5%;" readonly>
					<input type="hidden" value="0" name="oculto" id="oculto">
					<a title="Listado de Predios" onClick="despliegamodal2('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
					<input type="button" name="buscarb" id="buscarb" value="Buscar" onClick="buscar()">
				</td>
			</tr>
		</table>


		<div class="subpantalla" style="height:55.5%; width:99.6%; ">
			<table class="inicio" id='tablaPropietarios'>
				<tr>
					<td class="titulos" colspan="16">Historial Predio</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:3%">No Resoluci&oacute;n</td>
					<td class="titulos2" style="width:8%">Fecha Res</td>
					<td class="titulos2" style="width:15%">Detalle</td>
					<td class="titulos2" style="width:3%">Tot</td>
					<td class="titulos2" style="width:3%">Ord</td>
					<td class="titulos2" style="width:3%">Tipo Doc</td>
					<td class="titulos2" style="width:8%">Documento</td>
					<td class="titulos2" style="width:12%">Nombres Propietarios</td>
					<td class="titulos2" style="width:8%">Direccion</td>
					<td class="titulos2" style="width:8%">Avaluo</td>
					<td class="titulos2" style="width:5%">Area Const.</td>
					<td class="titulos2" style="width:5%">Ha.</td>
					<td class="titulos2" style="width:5%">Met2.</td>
					<td class="titulos2" style="width:3%">Vigencia</td>
					<td class="titulos2" style="width:8%">Fecha, hora. Act.</td>
					<td class="titulos2">Accion</td>
				</tr>
				<?php
				if (\App\LegacyNumber::of($_POST['oculto']) == 1) {
					$saludo1 = 'saludo1a';
					$saludo2 = 'saludo2';
					$sqlr = "SELECT * FROM tesopredioshistorico WHERE cedulacatastral='$_POST[codcat]' order by fecha desc";
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = ($res ? mysqli_fetch_array($res) : null)) {
						echo '<tr class="' . $saludo1 . '">';
						echo '<td style="width:3%">' . $row['numresolucion'] . '</td>';
						echo '<td style="width:8%">' . $row['fecharesolucion'] . '</td>';
						echo '<td style="width:15%">' . $row['descripcionreso'] . '</td>';
						echo '<td style="width:3%">' . $row['tot'] . '</td>';
						echo '<td style="width:3%">' . $row['ord'] . '</td>';
						echo '<td style="width:3%">' . $row['d'] . '</td>';
						echo '<td style="width:8%">' . $row['documento'] . '</td>';
						echo '<td style="width:12%">' . $row['nombrepropietario'] . '</td>';
						echo '<td style="width:8%">' . $row['direccion'] . '</td>';
						echo '<td style="width:8%">' . $row['avaluo'] . '</td>';
						echo '<td style="width:5%">' . $row['areacon'] . '</td>';
						echo '<td style="width:5%">' . $row['ha'] . '</td>';
						echo '<td style="width:5%">' . $row['met2'] . '</td>';
						echo '<td style="width:5%">' . $row['vigencia'] . '</td>';
						echo '<td style="width:8%">' . $row['fecha'] . '</td>';
						echo '<td style="width:8%">' . $row['accion'] . '</td>';
						echo '</tr>';
						$aux = $saludo1;
						$saludo1 = $saludo2;
						$saludo2 = $aux;
					}
				}

				?>

		</div>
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