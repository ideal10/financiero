<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function cargarinforme() {
			var tinfo = document.form1.tinforme.value;
			switch (tinfo) {
				case "1":
					var winat = "derogados";
					var pagaux = "meci-docderogados1.php";
					mostrarboton('botbuscar', "parent.derogados.funbuscar();cargabotones('1');");
					break;
				case "2":
					var winat = "enmejora";
					var pagaux = "meci-docenmejora1.php";
					mostrarboton('botbuscar', "parent.enmejora.funbuscar();cargabotones('2');");
					break;
				case "3":
					var winat = "mejoraspub";
					var pagaux = "meci-docmejoraspub.php";
					mostrarboton('botbuscar', "parent.mejoraspub.funbuscar();cargabotones('3');");
					break;
				default:
					document.form1.submit();
			}
			if (tinfo != "0") {
				document.getElementById('todastablas').innerHTML = '<IFRAME src="' + pagaux + '" name="' + winat + '" scrolling="no" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana1" frameSpacing=0 style="width:100%; height:65%;"></IFRAME>';
			}
		}

		function mostrarboton(id, accion) {
			var boton = document.getElementById(id);
			boton.setAttribute('onclick', accion);
			boton.style.removeProperty('display');
		}

		function cargabotones(tinf) {
			switch (tinf) {
				case "1":
					mostrarboton('botcsv', "window.open(" + <?php echo json_encode(App\Storage::uploads()->url("informacion/temp/documentos_derogados.csv", download: true)); ?> + ",'_blank')");
					break;
				case "2":
					mostrarboton('botcsv', "window.open(" + <?php echo json_encode(App\Storage::uploads()->url("informacion/temp/documentos_en_mejora.csv", download: true)); ?> + ",'_blank')");
					break;
				case "3":
					mostrarboton('botcsv', "window.open(" + <?php echo json_encode(App\Storage::uploads()->url("informacion/temp/mejoras_publicadas.csv", download: true)); ?> + ",'_blank')");
					break;
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" id="botbuscar" style="display: none !important;" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" id="botcsv" style="display: none !important;" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form1" method="post" action="#">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2" style="width:90%">:: Informes de Documentos de Calidad </td>
				<td width="10%" class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:5%" class="saludo1">Seleccionar Informe:</td>
				<td>
					<select id="tinforme" name="tinforme" class="elementosmensaje" style="width:30%" onKeyUp="return tabular(event,this)" onChange="cargarinforme();">
						<option onChange="" value="0" <?php if ($_POST['tinforme'] == "0") {
															echo " SELECTED";
														} ?>>Seleccione....</option>
						<option onChange="" value="1" <?php if ($_POST['tinforme'] == "1") {
															echo " SELECTED";
														} ?>>Documentos Derogados</option>
						<option onChange="" value="2" <?php if ($_POST['tinforme'] == "2") {
															echo " SELECTED";
														} ?>>Documentos En Mejora</option>
						<option onChange="" value="3" <?php if ($_POST['tinforme'] == "3") {
															echo " SELECTED";
														} ?>>Mejoras Publicadas</option>
					</select>
				</td>
			</tr>
		</table>
		<input name="menubotones" id="menubotones" type="hidden" value="<?php echo $_POST['menubotones'] ?>">
		<span id="todastablas"></span>
	</form>
	</div>
	</div>
</body>

</html>