<?php
/**
 * RETIRED: Contabilidad > Herramientas > Estado comprobantes now lives at
 * contabilidad/herramientas/estado-comprobantes/menu
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/EstadoComprobantesMenuController.php).
 * This page stays as a redirect because it is the route of the menu option
 * that carries the permissions of every Estado comprobantes screen. The code below is kept only as a record.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/menu');
exit;
?>
<?php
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
if (!checkPermisoLegacy("r", "cont-estadocomprobantes.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>
	<header>
		<nav>
				<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
					<div class="d-flex">
					<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nueva ventana</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
						</svg>
					</button>
				</div>
					<?php getTemplateLegacy('legacyMenuSearch'); ?>
				</div>
		</nav>

		<span id="todastablas2"></span>
	</header>
	<section>
		<div style="height:79vh; width:99.9%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Estado comprobantes </td>
					<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
				</tr>
				<tr id="listamenus" style="vertical-align: top;text-align: left;">
					<td style="background-repeat:no-repeat; background-position:center;">
						<ol>
							<li onClick="location.href='cont-estadoComprobantesEstructura.php'" class='mgbt3'>Estructura</li>
							<li onClick="location.href='cont-estadoComprobantesComparacion.php'" class='mgbt3'>Comparación frente a documento origen</li>
							<li onClick="location.href='cont-estadoComprobantesTrazabilidad.php'" class='mgbt3'>Trazabilidad</li>
						</ol>
					</td>
				</tr>
			</table>
		</div>
		</form>
	</div>
	</div>
</body>

</html>