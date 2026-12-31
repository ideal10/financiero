<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>

		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<form name="form2" method="post" action="adm-cambiacontra.php">
		<table width="40%" class="inicio">
			<tr>
				<td class="titulos" colspan="4" style='width:93%'>:: Cambiar Contrase&ntilde;a</td>
				<td class="cerrar" style='width:7%'><a href="adm-principal.php">Cerrar</a></td>
			</tr>

			<tr>
				<td class="saludo1" style='width:17%'>:: Usuario Activo:</td>
				<td>
					<input name="usu" size="30" value="<?php echo $_SESSION['usuario']; ?>" readonly>
				</td>
				<td class="saludo1">:: Perfil:</td>
				<td>
					<input name="rolu" size="50" value="<?php echo $_SESSION['perfil']; ?>" readonly>
				</td>
			</tr>

			<tr>
				<td class="saludo1">:: Digite Contraseña Anterior:</td>
				<td>
					<input name="anterior" type="password" value="<?php echo $_POST['anterior'] ?>" size="30">
				</td>
			</tr>

			<tr>
				<td class="saludo1">:: Digite Contraseña Nueva:</td>
				<td>
					<input name="nueva1" type="password" value="<?php echo $_POST['nueva1'] ?>" size="30">
				</td>
			</tr>

			<tr>
				<td class="saludo1">:: Confirme Contraseña Nueva:</td>
				<td>
					<input name="nueva2" type="password" value="<?php echo $_POST['nueva2'] ?>" size="30">
					<input name="oculto" type="hidden" value="1">
				</td>
			</tr>
		</table>
	</form>

	<?php

	$oculto = $_POST['oculto'];
	if ($_POST['oculto']) {

		$linkbd = conectar_v7();
		$contra1 = $_POST['anterior'];
		$contra2 = $_POST['nueva1'];
		$contra3 = $_POST['nueva2'];
		//sacar el consecutivo 
		$sqlr = "SELECT * FROM usuarios WHERE id_usu=$_SESSION[idusuario] ";
		$resp = mysqli_query($linkbd, $sqlr);
		$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

		$origpass = $row[4];

		if (($contra2 == $contra3) && ($contra1 == $origpass)) {
			$sqlr = "UPDATE usuarios SET pass_usu='$contra2' WHERE id_usu=$_SESSION[idusuario] ";
			if (!mysqli_query($linkbd, $sqlr)) {

				echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
				// $e = mysql_error($respquery);
				echo "Ocurrio el siguiente problema:<br>";
				//echo htmlentities($e['message']);
				echo "<pre>";
				//echo htmlentities($e['sqltext']);
				//printf("\n%".($e['offset']+1)."s", "^");
				echo "</pre></center></td></tr></table>";
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado la Contrase�a con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
			}
		} else {
			echo "<table class='inicio'><tr><td class='saludo1'><center>Los datos son incorrectos, Intente de nuevo <img src='imagenes/alert.png'></center></td></tr></table>";
		}
	}
	?>
	</div>
	</div>
</body>

</html>