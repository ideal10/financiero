<?php //V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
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
		<table class="inicio">
			<tr>
				<td colspan="2" class="titulos" style="width:93%">DATOS B&Aacute;SICOS CGR</td>
				<td class="cerrar" style="width:7%"><a href="presu-principal.php">Cerrar</a></td>
			</tr>

			<td class='saludo1'>
				<ol id="lista2">
					<table>
						<tr>
							<td style="40%;">
								<li><a href='presu-buscarecursos.php'>CREAR RECURSOS >></a></li>
								<li><a href='presu-buscaclasificacion.php'>CLASIFICACI&Oacute;N C.G.R. >></a></li>
								<li><a href='presu-buscarecurcgs.php'>RECURSOS C.G.R. >></a></li>
								<li><a href='presu-buscaorigen.php'> ORIGEN C.G.R. >></a></li>
								<li><a href='presu-buscadestinacion.php'>DESTINACI&Oacute;N C.G.R. >></a></li>
							</td>
							<td style="40%;">
								<li><a href='presu-buscatercgs.php'>TERCEROS C.G.R. >></a></li>
								<li><a href='presu-buscaviggasto.php'>VIGENCIA GASTO C.G.R. >></a></li>
								<li><a href='presu-buscaviggastofin.php'>FINALIDAD GASTO C.G.R. >></a></li>
								<li><a href='presu-buscadependencia.php'>DEPENDENCIA C.G.R. >></a></li>
								<li><a href='presu-buscafondos.php'>SITUACI&Oacute;N FONDOS C.G.R. >></a></li>
							</td>
						</tr>
					</table>
				</ol>
			</td>


		</table>
	</div>
	</div>
	</div>
</body>

</html>