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
	<title>:: IDEAL 10 - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		var anterior;

		function ponprefijo(pref, opc) {
			parent.document.form2.cuenta.value = pref;
			parent.document.form2.ncuenta.value = opc;
			parent.document.form2.cuenta.focus();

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
				<td height="25" colspan="4" class="titulos">Buscar Cuentas Presupuestales</td>
				<td class="cerrar"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td colspan="4" class="titulos2">:&middot; Por Descripcion </td>
			</tr>
			<tr>
				<td class="saludo1">:&middot; Numero Cuenta:</td>
				<td colspan="3"><input name="numero" type="text" size="30">
					<input type="hidden" name="tipo" id="tipo" value="<?php echo $_POST['tipo'] ?>">
					<input type="hidden" name="pos" id="pos" value="<?php echo $_POST['pos'] ?>">
					<input type="hidden" name="oculto" id="oculto" value="1">
					<input type="submit" name="Submit" value="Buscar">
				</td>
			</tr>
		</table>
		<div class="subpantalla" style="height:78%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td height="25" colspan="4" class="titulos">Resultados Busqueda </td>
				</tr>
				<tr>
					<td width="10%" class="titulos2">Item</td>
					<td width="30%" class="titulos2">Cuenta </td>
					<td width="40%" class="titulos2">Descripcion</td>
					<td width="10%" class="titulos2">Tipo</td>
				</tr>
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$oculto = $_POST['oculto'];
				//echo $oculto;
				//if($oculto!="")
				{
					$link = conectar_v7();

					$cond = " WHERE  (codigo LIKE'%" . $_POST['numero'] . "%' OR nombre LIKE '%" . ($_POST['numero']) . "%')";

					$maxVersion = ultimaVersionIngresosCCPET();

					$sqlr = "SELECT codigo, nombre, tipo, nivel FROM cuentasingresosccpetseleccionadas  $cond";
					//echo $sqlr;
					$resp = mysqli_query($link, $sqlr);
					$co = 'saludo1a';
					$co2 = 'saludo2';
					$i = 1;
					while ($r = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						$action = "";
						$stilos = "";
						if ($r[2] == 'C') {
							$action = " onClick=\"javascript:ponprefijo('$r[0]','$r[1]')\"";
						} else {
							$stilos = 'font-weight: bold; background-color: #E1E2E2;';
						}
						echo
						"<tr class='$co' $action style='$stilos' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" ";

						echo "
						<td></td>
						<td>$i</td>
						<td>$r[0]</td>
						<td>" . ucwords(strtolower($r[1])) . "</td>
						<td>$r[2]</td>
						</tr> ";

						$aux = $co;
						$co = $co2;
						$co2 = $aux;
						$i = 1 + $i;
					}
					$_POST['oculto'] = "";
				}
				?>
			</table>
		</div>
	</form>
</body>

</html>