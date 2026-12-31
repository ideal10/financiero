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

if (!checkPermisoLegacy("r", "serv-menuPQR.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
			</svg>
		</button>
		<button type="button" class="btn btn-success d-flex justify-between align-items-center" onClick="window.location.href='serv-menuPQR'">
			<span>Atrás</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
			</svg>
		</button>
	</div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="1">Menú de PQRs servicios públicos</td>
				<td class="cerrar" style="width:7%;"><a href="serv-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td>
					<ol id="lista2">
						<li onClick="location.href='serv-buscaTipoTramite'" style="cursor:pointer;">Tipo de tramite</li>
						<li onClick="location.href='serv-buscaTipoCausal'" style="cursor:pointer;">Tipo de causal</li>
						<li onClick="location.href='serv-buscaDetalleCausal'" style="cursor:pointer;">Detalle de causal</li>
						<li onClick="location.href='serv-buscaTipoRespuesta'" style="cursor:pointer;">Tipo de respuesta</li>
						<li onClick="location.href='serv-buscaTipoNotificacion'" style="cursor:pointer;">Tipo de notifación</li>
					</ol>
				</td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>