<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Ideal</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function ponprefijo(cuentaDeb, cuentaCredito, pos) {
			var cuentasDeb = parent.document.form2.elements['cuentaDebito[]'];
			var cuentasCred = parent.document.form2.elements['cuentaCredito[]'];
			//console.log(cuentasDeb);
			if (cuentasDeb.length > 1) {
				cuentasDeb[pos].value = cuentaDeb;
				cuentasCred[pos].value = cuentaCredito;
			} else {
				cuentasDeb.value = cuentaDeb;
				cuentasCred.value = cuentaCredito;
			}
			parent.despliegamodal2("hidden");
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form name="form2" action="" method="post">
		<?php
		if ($_POST['oculto'] == '') {
			$_POST['cuenta'] = $_GET['cuenta'];
			$_POST['posicion'] = $_GET['posicion'];
			$_POST['sector'] = $_GET['sector'];
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		}
		?>
		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Cuenta contable</td>
				<td class="cerrar" style="width:7%" onClick="parent.despliegamodal2('hidden');">Cerrar</td>
			</tr>
		</table>
		<input type="hidden" name="cuenta" value="<?php echo $_POST['cuenta'] ?>" />
		<input type="hidden" name="posicion" value="<?php echo $_POST['posicion'] ?>" />
		<input type="hidden" name="sector" value="<?php echo $_POST['sector'] ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantalla" style="height:84.5%; width:99%; overflow-x:hidden;">
			<?php
			$crit1 = "";
			$crit2 = "";
			$sqrlCuentaSector = "SELECT id_cuenta FROM ccpet_cuentasectores WHERE id_sector='" . $_POST['sector'] . "'";
			$resCuentaSector = mysqli_query($linkbd, $sqrlCuentaSector);
			$rowCuentaSector = $resCuentaSector instanceof \mysqli_result ? mysqli_fetch_row($resCuentaSector) : null;

			$sqrlconceptoContable = "SELECT concepto_cont, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p='" . $_POST['cuenta'] . "' AND estado='S'";
			$resconceptoContable = mysqli_query($linkbd, $sqrlconceptoContable);
			$rowconceptoContable = $resconceptoContable instanceof \mysqli_result ? mysqli_fetch_row($resconceptoContable) : null;

			if (str_starts_with($_POST['cuenta'], '2.1.1')) {
				$sqlrCuentaContable = "SELECT cuenta, debito, credito, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND tipo = '$rowconceptoContable[1]'";
				$resCuentaContable = mysqli_query($linkbd, $sqlrCuentaContable);
				$con = 1;
				echo "
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class='titulos2' style='width:3%'>Item</td>
								<td class='titulos2' style='width:20%'>Cuenta contable</td>
								<td class='titulos2' style='width:60'>Nombre cuenta</td>
								<td class='titulos2' style='width:10/'>Centro costo</td>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$cuentasDebito = [];
				$cuentasCredito = [];
				$cc = [];
				while ($rowCuentaContable = $resCuentaContable instanceof \mysqli_result ? mysqli_fetch_row($resCuentaContable) : null) {
					if ($rowCuentaContable[1] == 'S') {
						$cuentasDebito[] = $rowCuentaContable[0];
					} else {
						$cuentasCredito[] = $rowCuentaContable[0];
					}
					$cc[] = $rowCuentaContable[3];
				}

				for ($x = 0; $x < count($cuentasDebito); $x++) {
					$nombreCuentaContable = buscacuenta($cuentasDebito[0]);

					$con2 = $con + \App\LegacyNumber::of($_POST['numpos']);
					echo "
							<tr class='$iter' onClick=\"javascript:ponprefijo('$cuentasDebito[$x]','$cuentasCredito[$x]', '" . $_POST['posicion'] . "')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
								<td>$con2</td>
								<td>$cuentasDebito[$x]</td>
								<td>$nombreCuentaContable</td>
								<td>$cc[$x]</td>
							</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			} else if (str_starts_with($_POST['cuenta'], '2.3.1')) {
				$sqlrCuentaContable = "SELECT cuenta, debito, credito, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND tipo = '$rowconceptoContable[1]'";
				$resCuentaContable = mysqli_query($linkbd, $sqlrCuentaContable);
				$con = 1;
				echo "
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class='titulos2' style='width:3%'>Item</td>
								<td class='titulos2' style='width:20%'>Cuenta contable</td>
								<td class='titulos2' style='width:60'>Nombre cuenta</td>
								<td class='titulos2' style='width:10%'>Centro costo</td>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$cuentasDebito = [];
				$cuentasCredito = [];
				$cc = [];
				while ($rowCuentaContable = $resCuentaContable instanceof \mysqli_result ? mysqli_fetch_row($resCuentaContable) : null) {
					if ($rowCuentaContable[1] == 'S') {
						$cuentasDebito[] = $rowCuentaContable[0];
					} else {
						$cuentasCredito[] = $rowCuentaContable[0];
					}
					$cc[] = $rowCuentaContable[3];
				}
				for ($x = 0; $x < count($cuentasDebito); $x++) {
					if (substr($cuentasDebito[$x], 0, 4) == $rowCuentaSector[0]) {
						$nombreCuentaContable = buscacuenta($cuentasDebito[0]);

						$con2 = $con + \App\LegacyNumber::of($_POST['numpos']);
						echo "
								<tr class='$iter' onClick=\"javascript:ponprefijo('$cuentasDebito[0]','$cuentasCredito[0]', '" . $_POST['posicion'] . "')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
									<td>$con2</td>
									<td>$cuentasDebito[0]</td>
									<td>$nombreCuentaContable</td>
									<td>$cc[$x]</td>
								</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
				}
				echo "</table>";
			} else {
				$sqlrCuentaContable = "SELECT cuenta, asociado_a, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND tipo = '$rowconceptoContable[1]' AND debito = 'S'";
				$resCuentaContable = mysqli_query($linkbd, $sqlrCuentaContable);
				$con = 1;
				echo "
						<table class='inicio' align='center' width='99%'>

							<tr>
								<td class='titulos2' style='width:3%'>Item</td>
								<td class='titulos2' style='width:20%'>Cuenta contable</td>
								<td class='titulos2' style='width:60'>Nombre cuenta</td>
								<td class='titulos2' style='width:10%'>Centro costo</td>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($rowCuentaContable = $resCuentaContable instanceof \mysqli_result ? mysqli_fetch_row($resCuentaContable) : null) {
					if (substr($rowCuentaContable[0], 0, 4) == $rowCuentaSector[0] || !str_starts_with($_POST['cuenta'], '2.3')) {
						$nombreCuentaContable = buscacuenta($rowCuentaContable[0]);

						$con2 = $con + \App\LegacyNumber::of($_POST['numpos']);
						echo "
								<tr class='$iter' onClick=\"javascript:ponprefijo('$rowCuentaContable[0]','$rowCuentaContable[1]', '" . $_POST['posicion'] . "')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
									<td>$con2</td>
									<td>$rowCuentaContable[0]</td>
									<td>$nombreCuentaContable</td>
									<td>$rowCuentaContable[2]</td>
								</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
				}
				echo "</table>";
			}
			?>
		</div>
	</form>
</body>

</html>