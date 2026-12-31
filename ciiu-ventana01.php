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
	<title>:: Spid - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script>
		function ponprefijo(pref, opc, tarifa) {
			parent.document.form2.ciiu.value = pref;
			parent.document.form2.nciiu.value = opc;
			parent.document.form2.tciiu.value = tarifa;
			parent.document.form2.bci.value = '1';
			parent.document.form2.submit();
			parent.despliegamodal2("hidden");
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form method="post" name="form1">
		<table class="inicio ancho" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Actividad Economica</td>
				<td class="cerrar" style="width:7%"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">:: Nombre:</td>
				<td><input type="text" name="nombre" value="" style="width:100%;"></td>
				<td class="saludo1">:: Codigo:</td>
				<td>
					<input type="search" name="documento" id="documento" value="<?php echo $_POST['documento']; ?>" style="width:60%;" />
					<input type="button" name="bboton" onClick="document.form1.submit();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<input name="oculto" type="hidden" value="1">
		<div class="subpantalla" style="height:83.5%; width:99%; overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['nombre'] != "") {
				$crit1 = "AND (nombre LIKE '%" . $_POST['nombre'] . "%')";
			}
			if ($_POST['documento'] != "") {
				$crit2 = "AND codigo LIKE '%" . $_POST['documento'] . "%'";
			}
			$sqlmax = "SELECT MAX(version) as max_version FROM codigosciiu";
			$resmax = mysqli_query($linkbd, $sqlmax);
			$rowmax = $resmax instanceof \mysqli_result ? mysqli_fetch_row($resmax) : null;
			$sqlr = "SELECT * FROM codigosciiu WHERE version = '$rowmax[0]' $crit1 $crit2 ORDER BY codigo";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$con = 1;
			echo "
					<table class='inicio' align='center' width='99%'>
						<tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr>
						<tr><td colspan='8'>Centro Costo Encontrados: $ntr</td></tr>
						<tr>
							<td class='titulos2' width='2%'>Item</td>
							<td class='titulos2' width='10%'>Código</td>
							<td class='titulos2' width='80%'>Nombre</td>
							<td class='titulos2' width='10%'>Estado</td>
						</tr>";
			$iter = 'saludo1';
			$iter2 = 'saludo2';
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				if ($row[0] != '') {
					$ncc = $row[1];
					echo "
							<tr onClick=\"javascript:ponprefijo('$row[0]','$ncc','$row[2]')\">
								<td class='$iter'>$con</td>
								<td class='$iter'>" . strtoupper($row[0]) . "</td>
								<td class='$iter'>" . strtoupper($row[1]) . "</td>
								<td class='$iter'>$row[2]</td>
							</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
			}
			echo "</table>";
			?>
		</div>
	</form>
</body>

</html>