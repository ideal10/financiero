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
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		function guardar() {
			parent.document.form2.notaf.value = document.form2.texta.value;
			parent.despliegamodal2("hidden");
			parent.document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form action="" method="post" name="form2">
		<?php $_POST['nota1'] = $_GET['nota']; ?>
		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="2">:. Notas para Revelaciones</td>
				<td style="width:7%" class="cerrar"><a onClick="parent.despliegamodal2('hidden');" style="cursor:pointer;">Cerrar</a></td>
			</tr>
		</table>
		<div class="subpantalla" style="height:86%; width:99%; overflow-x:hidden;">
			<table>
				<tr>
					<td style="width:4.5cm" class="saludo1">:. Nota:</td>
				</tr>
				<tr>
					<td>
						<input type="hidden" name="nota1" id="nota1" value="<?php echo $_POST['nota1'] ?>">
						<?php echo "<textarea name='texta' id='texta' rows='24' cols='120' >$_POST[nota1]</textarea>"; ?>
					</td>
				</tr>
				<tr>
					<td><input type="button" value="Guardar" onClick="guardar()"></td>
				</tr>
			</table>

		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>