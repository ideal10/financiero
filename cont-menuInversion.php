<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag(@$_GET['codpag'], @$_SESSION['nivel']);
date_default_timezone_set('America/Bogota')
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Parametrización</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>

	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("para");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("para"); ?></tr>
		<tr>
			<td colspan="3" class="cinta">
				<a class="mgbt"><img src="imagenes/add2.png" /></a>
				<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar" /></a>
				<a class="mgbt"><img src="imagenes/buscad.png" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a class="mgbt" onClick="mypop=window.open('para-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
					<a href="cont-menupresupuesto.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
			</td>
		</tr>
	</table>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Gesti&oacute;n Inversi&oacute;n </td>
				<td class="cerrar" style="width:7%;"><a href="para-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td>
					<ol id="lista2">
						<li onClick="location.href='cont-inversion-buscaFuncionamiento.php'" style="cursor:pointer;">2.3.1.01 - Inversi&oacute;n Permanente</li>
						<li onClick="location.href='cont-inversion-buscaFunTemp.php'" style="cursor:pointer;">2.3.1.02 - Inversi&oacute;n Temporal</li>
						<li onClick="location.href='cont-inversion-buscaAdquisicion.php'" style="cursor:pointer;">2.3.2 - Adquisici&oacute;n de bienes y servicios</li>
						<li onClick="location.href='cont-inversion-buscaCorrientes.php'" style="cursor:pointer;">2.3.3 - Transferencias corrientes</li>
						<li onClick="location.href='cont-inversion-buscaCapital.php'" style="cursor:pointer;">2.3.4 - Transferencias de capital</li>
						<li onClick="location.href='cont-inversion-buscaProduccion.php'" style="cursor:pointer;">2.3.5 - Gastos de comercializaci&oacute;n y producci&oacute;n</li>
						<li onClick="location.href='cont-inversion-buscaActivos.php'" style="cursor:pointer;">2.3.6 - Adquisici&oacute;n de activos financieros</li>
						<li onClick="location.href='cont-inversion-buscaPasivos.php'" style="cursor:pointer;">2.3.7 - Disminuci&oacute;n de pasivos</li>
						<li onClick="location.href='cont-inversion-buscaGastos.php'" style="cursor:pointer;">2.3.8 - Gastos por tributos, multas, sanciones e intereses de mora</li>
					</ol>
				</td>
			</tr>
		</table>
	</form>
</body>

</html>