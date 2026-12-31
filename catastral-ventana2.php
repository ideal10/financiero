<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/calendario.js"></script>
	<script language="javascript">
		var anterior;
	</script>
	<script>
		function ponprefijo(pref) {
			//alert(pref);
			opener.document.form2.codcat.value = pref;
			// opener.document.form2.ord.value =pref2  ;
			//opener.document.form2.tot.value =pref3  ;
			opener.document.form2.codcat.focus();
			//	opener.document.form2.cc.select();
			window.close();
		}
	</script>

</head>

<body>
	<form action="" method="post" enctype="multipart/form-data" name="form1">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">:: Buscar Codigo Catastral</td>
			</tr>
			<tr>
				<td class="saludo1">Nombres:</td>
				<td><input name="nombre" type="text" value="" size="20"></td>
				<td class="saludo1">Documento Propietario:</td>
				<td><input name="cedula" type="text" value="" size="20"></td>
			</tr>
			<tr>
				<td class="saludo1">Cod Catastral:</td>
				<td><input name="documento" type="text" id="documento" value="" size="30"></td>
				<td class="saludo1">Direccion:</td>
				<td><input name="direccion" type="text" value="" size="30"> <input type="submit" name="Submit" value="Buscar"></td>
			</tr>
			<input name="oculto" type="hidden" value="1">
		</table>
		<div class="subpantalla" style="height:78.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['nombre'] != "") {
				$crit1 = " and (tesopredios.nombrepropietario  like '%" . $_POST['nombre'] . "%') ";
			}
			if ($_POST['documento'] != "") {
				$crit2 = " and tesopredios.cedulacatastral like '%$_POST[documento]%' ";
			}
			if ($_POST['direccion'] != "") {
				$crit3 = " and (tesopredios.direccion  like '%" . $_POST['direccion'] . "%') ";
			}
			if ($_POST['cedula'] != "") {
				$crit4 = " and (tesopredios.documento  like '%" . $_POST['cedula'] . "%') ";
			}
			//sacar el consecutivo 
			$sqlr = "select *from tesopredios where tesopredios.estado='S'" . $crit1 . $crit2 . $crit3 . $crit4 . " order by tesopredios.cedulacatastral, tesopredios.nombrepropietario, tesopredios.cedulacatastral ";
			//	 echo "<div><div>sqlr:".$sqlr."</div></div>";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$con = 1;
			echo "<table class='inicio' align='center' width='99%'><tr>
				<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
				</tr>
				<tr>
					<td colspan='8'>Terceros Encontrados: $ntr</td>
				</tr>
				<tr>
					<td class='titulos2' width='2%'>Item</td>
					<td class='titulos2' width='30%'>CODIGO CATASTRAL</td>
					<td class='titulos2' >ORD</td>
					<td class='titulos2' >TOT</td>
					<td class='titulos2' >PROPIETARIO</td>
					<td class='titulos2' width='20%'>DOCUMENTO</td>
					<td class='titulos2' width='20%'>DIRECCION</td>
					<td class='titulos2' width='20%'>TIPO PREDIO</td>
				</tr>";
			//echo "nr:".$nr;
			$iter = 'zebra1';
			$iter2 = 'zebra2';
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				echo "<tr onClick=\"javascript:ponprefijo('$row[0]')\" class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
					<td >$con</td>
					<td >" . strtoupper($row[0]) . "</td>
					<td >" . strtoupper($row[1]) . "</td>
					<td>" . strtoupper($row[2]) . "</td>
					<td >" . strtoupper($row[6]) . " </td>
					<td>$row[5]</td>
					<td >$row[7] </td>
					<td>" . strtoupper($row[14]) . "</td>
					</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "</table>";

			?>
		</div>
	</form>
</body>

</html>