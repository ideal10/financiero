<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Cambiar Banco </td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td style="background-repeat:no-repeat; background-position:center;" class="saludo1">
					<ol id="lista2">
						<li class='mgbt3' onClick="location.href='teso-buscaegresobanco.php'">Modificar Banco Egreso</li>
						<li class='mgbt3' onClick="location.href='teso-buscaegresonominabanco.php'">Modificar Banco Egreso Nomina</li>
						<li class='mgbt3' onClick="location.href='teso-modificarBancoReciboCajaBuscar.php'">Modificar Banco Recibo Caja</li>
						<li class='mgbt3' onClick="location.href='teso-modificarBancoRecaudoBuscar.php'" style="cursor:pointer;">Modificar Banco Recaudo Transferencia</li>
						<li class='mgbt3' onClick="location.href='teso-modificarBancoIngresosBuscar.php'">Modificar Banco Ingresos Internos</li>
					</ol>
				</td>
			</tr>
		</table>
	</form>
</body>

</html>