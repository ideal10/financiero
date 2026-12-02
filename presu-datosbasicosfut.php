<?php //V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>

	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-datosbasicos.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div class="subpantalla" style="height:76.5%; width:99.6%; overflow-x:hidden;">
		<table class="inicio" width="50%">
			<tr>
				<td colspan="2" class="titulos" style="width:90%">DATOS BASICOS FUT</td>
				<td class="cerrar" style="width:10%"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class='saludo1'>
					<ol id="lista2">
						<li><a href='presu-buscacodfun.php'>C&Oacute;DIGOS DE FUNCIONAMIENTO>></a></li>
						<li><a href='presu-buscacoding.php'>C&Oacute;DIGOS INGRESO >></a></li>
						<li><a href='presu-buscafutdependencias.php'>UNIDADES >></a></li>
						<li><a href='presu-buscafutdeudas.php'>DEUDA >></a></li>
						<li><a href='presu-buscafutfuentefun.php'>FUENTE FUNCIONAMIENTO >></a></li>
						<li><a href='presu-buscafutfuenteinv.php'>FUENTE DE INVERSION >></a></li>
						<li><a href='presu-buscafuttipooper.php'>TIPO DE OPERACION >></a></li>
						<li><a href='presu-buscafutinversion.php'>TIPO DE INVERSION >></a></li>

					</ol>
				</td>
			</tr>

		</table>
	</div>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>