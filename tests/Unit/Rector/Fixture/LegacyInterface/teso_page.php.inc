<?php
header("Cache-control: no-cache, no-store, must-revalidate");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js"></script>
</head>

<body>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
	<div class="bg-white group-btn p-1"><button type="button" onclick="guardar()"
			class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= $data['botones']['guardar']['nombre'] != "" ? $data['botones']['guardar']['nombre'] : "Guardar" ?></span>
		</button></div>
	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	?>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr><td class="titulos" colspan="8">Liquidacion Orden de Pago CCPET</td></tr>
		</table>
	</form>
</body>

</html>
-----
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex"><button type="button" onclick="guardar()"
			class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= $data['botones']['guardar']['nombre'] != "" ? $data['botones']['guardar']['nombre'] : "Guardar" ?></span>
		</button></div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	?>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr><td class="titulos" colspan="8">Liquidacion Orden de Pago CCPET</td></tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>
