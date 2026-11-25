<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
header("Content-Type: text/html;charset=iso-8859-1");
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Gestion humana</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="<?php echo paginasnuevas("hum"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$accion = "INGRESO MENU DE NOMINA";
		$origen = getUserIpAddr();
		generaLogs($_SESSION["nickusu"], 'HUM', 'V', $accion, $origen);
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Men&uacute; Tramites Nomina</td>
				<td class="cerrar" style="width:7%"><a onClick="location.href='hum-principal.php'">Cerrar</a></td>
			</tr>
			<tr>
				<td class="titulos2">&nbsp;Informaci&oacute;n General Nomina</td>
			</tr>
			<tr>

				<ol id="lista2">
					<li class='icoom' onClick="location.href='hum-buscaterceros.php'">Terceros</li>
					<li class='icoom' onClick="location.href='hum-bancosbuscar.php'">Bancos</li>
					<li class='icoom' onClick="location.href='hum-nivelesarlbuscar.php'">Tarifas ARL</li>
					<li class='icoom' onClick="location.href='hum-funcionariosbuscar.php'">Funcionarios</li>
					<li class='icoom' onClick="location.href='hum-funcionarios.php">Salarios</li>
				</ol>
				<td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>