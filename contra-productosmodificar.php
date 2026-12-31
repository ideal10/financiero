<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid</title>
	<script>
		function modificarf() {
			document.getElementById('oculto').value = "1";
			document.fmodificar.submit();
		}

		function modificado() {
			parent.despliegamodalm("hidden");
			parent.document.getElementById('oculto').value = "4"
			parent.document.form2.submit();
		}

		function salir() {
			parent.despliegamodalm("hidden");
		}
	</script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
</head>

<body style="overflow:hidden"></br></br>
	<form name="fmodificar" id="fmodificar" method="post">
		<?php
		if ($_POST['oculto'] == "") {
			$sqlr = "SELECT nombre FROM productospaa WHERE codigo='$_GET[codigo]'";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['descrip'] = $row[0];
			$_POST['oculto'] = "0";
		}
		?>
		<table id='sa' class='inicio'>
			<tr>
				<td class="titulos" colspan="2" style="width:80%">:: Modificar <?php echo $_GET['clase']; ?></td>
			</tr>
			<tr>
				<td class='saludo1' style="width:15%">Descripci&oacute;n:</td>
				<td style="width:85%"><input type="text" name="descrip" id="descrip" value="<?php echo $_POST['descrip'] ?>" style="width:100%"></td>
			</tr>
		</table>
		<table>
			<tr>
				<td style="width:35%"></td>
				<td style="text-align:center"><input type="button" name="modificar" id="modificar" value="   Modificar   " onClick="modificarf();"></td>
				<td style="text-align:center"><input type="button" name="cancelar" id="cancelar" value="   Cancelar   " onClick="salir();"></td>
				<td style="width:35%"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
		<?php
		if ($_POST['oculto'] == "1") {
			$sqlm = "UPDATE productospaa SET nombre='$_POST[descrip]' WHERE codigo='$_GET[codigo]'";
			$rowm = ($legacyQueryResult = mysqli_query($linkbd, $sqlm)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['oculto'] = "0";
		?><script>
				modificado();
			</script><?php
					}
						?>
	</form>
</body>

</html>