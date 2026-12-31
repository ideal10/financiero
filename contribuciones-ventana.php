<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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
	<title>:: IDEAL 10 - Servicios P&uacute;bilicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		var anterior;

		function ponprefijo(pref, opc) {
			parent.document.form2.contribucion.value = pref;
			parent.document.form2.nContribucion.value = opc;
			parent.document.form2.contribucion.focus();

			parent.despliegamodal2("hidden");
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<?php
	if (!$_POST['tipo'])
		$_POST['tipo'] = $_GET['ti'];

	?>
	<form action="" method="post" enctype="multipart/form-data" name="form1">
		<table class="inicio">
			<tr>
				<td height="25" colspan="4" class="titulos">Buscar Contribuciones:</td>
				<td class="cerrar"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">:&middot; C&oacute;digo:</td>
				<td colspan="3">
					<input name="numero" type="text" size="30">
					<input type="hidden" name="tipo" id="tipo" value="<?php echo $_POST['tipo'] ?>">
					<input type="hidden" name="pos" id="pos" value="<?php echo $_POST['pos'] ?>">
					<input type="hidden" name="oculto" id="oculto" value="1">
					<input type="submit" name="Submit" value="Buscar">
				</td>
			</tr>
			<tr>
				<td colspan="4" align="center">&nbsp;</td>
			</tr>
		</table>
		<div class="subpantalla" style="height:73.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td height="25" colspan="6" class="titulos">Resultados Busqueda </td>
				</tr>
				<tr>
					<td width="10%" class="titulos2">C&oacute;digo</td>
					<td width="30%" class="titulos2">Nombre</td>
					<td width="10%" class="titulos2">Servicio</td>
					<td width="20%" class="titulos2">Estrato</td>
					<td width="10%" class="titulos2">Porcentaje Descuento</td>
					<td width="10%" class="titulos2">Valor Descuento</td>
				</tr>
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$oculto = $_POST['oculto'];
				//echo $oculto;
				//if($oculto!="")
				{
					$link = conectar_v7();

					$cond = " AND  (id LIKE'%" . $_POST['numero'] . "%')";

					$maxVersion = ultimaVersionIngresosCCPET();

					$sqlr = "SELECT id,nombre,id_servicio,id_estrato,porcentaje,valor FROM srvcontribuciones WHERE estado = 'S' $cond";

					$resp = mysqli_query($link, $sqlr);

					$co = 'saludo1a';
					$co2 = 'saludo2';

					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						$sqlEstrato = "SELECT descripcion,uso FROM srvestratos WHERE id = '$row[3]' ";
						$respEstrato = mysqli_query($link, $sqlEstrato);
						$rowEstrato = $respEstrato instanceof \mysqli_result ? mysqli_fetch_row($respEstrato) : null;

						$sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$row[2]' ";
						$respServicio = mysqli_query($link, $sqlServicio);
						$rowServicio = $respServicio instanceof \mysqli_result ? mysqli_fetch_row($respServicio) : null;

						$sqlUsoSuelo = "SELECT nombre FROM srvusosdesuelo WHERE id = '$rowEstrato[1]' ";
						$respUsoSuelo = mysqli_query($link, $sqlUsoSuelo);
						$rowUsoSuelo = $respUsoSuelo ? mysqli_fetch_row($respUsoSuelo) : null;

						echo
						"<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" ";

						echo " onClick=\"javascript:ponprefijo('$row[0]','$row[1]')\"";

						echo "
                            <td></td>
                            <td>$row[0]</td>
                            <td>$row[1]</td>
                            <td>$rowServicio[0]</td>
                            <td>$rowEstrato[0] - $rowUsoSuelo[0]</td>
                            <td>$row[4] %</td>
							<td>$row[5]</td>
						</tr> ";

						$aux = $co;
						$co = $co2;
						$co2 = $aux;
					}
					$_POST['oculto'] = "";
				}
				?>
			</table>
		</div>
	</form>
</body>

</html>