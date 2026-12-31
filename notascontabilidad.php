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
$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: Ideal 10</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			document.form2.oculto.value = 2;
			document.form2.submit();
		}

		function limpiar() {
			document.form2.oculto.value = 3;
			document.form2.submit();
		}

		function funcionmensaje() {
			alert("Se almaceno con exito");
			document.form2.submit();
		}

		function funcionmensaje2() {
			alert("Se actualizo con exito");
			document.form2.submit();
		}

		function funcionmensaje1() {
			alert("Se elimino con exito");
			document.form2.submit();
		}

		function countChar(val) {
			var len = val.value.length;
			document.getElementById('charCount').value = len;
		};
	</script>
</head>

<body>
	<form action="" method="post" name="form2">
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="guardo" id="guardo" value="1" />
		<?php
		$_POST['periodo'] = $_GET['periodo1'];
		$num_cuenta = $_GET['cuenta'];
		$saldo = $_GET['saldo'];
		$saldo1 = round(\App\LegacyNumber::of($saldo), 2);
		$vigenciaNota = $_GET['vigencia'];
		$vigencia = $vigenciaNota == '' ? vigencia_usuarios($_SESSION['cedulausu']) : $vigenciaNota;
		$sql = "SELECT notas FROM conta_notas WHERE vigencia='$vigencia' AND cuenta='$num_cuenta' AND periodo='$_POST[periodo]'";
		$resp = mysqli_query($linkbd_v7, $sql);
		$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		$_POST['nota1'] = $row[0];
		$_POST['charCount'] = strlen($_POST['nota1']);

		//$_POST[guardo]=1;

		?>
		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="2">:. Notas Contabilidad:</td>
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

						<?php echo "<textarea name='texta' id='texta' rows='24' cols='120' onKeyUp='countChar(this)' >$_POST[nota1]</textarea>"; ?>
						<input type="hidden" name="nota1" id="nota1" value="<?php echo $_POST['nota1'] ?>">

					</td>
				</tr>
				<tr>
					<td>
						<input type="button" value="Guardar" onClick="guardar()">
						<input type="button" value="Limpiar" onClick="limpiar()">
						<?php
						if ($_POST['guardo'] == '3')
							echo "Se almaceno la nota con exito";
						?>

						<label style=" margin-left: 10px; margin-right: 10px; margin-top: 10px; color: #000000; font-size: 14px;" for="">Cantidad de caracteres:</label>
						<input type="text" id="charCount" name="charCount" style=" width: 10%; text-align: center; border: none; background: none; font-weight: bold; color: #000000; font-size: 15px;" value="<?php echo $_POST['charCount']; ?>" readonly>

						<em style=" margin-left: 10px; margin-right: 10px; margin-top: 10px; color: #ff0000; font-size: 12px;">* Mínimo 200 caracteres</em>

					</td>

				</tr>

			</table>

		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
		<?php
		if ($_POST['oculto'] == '2') {
			$sqlr1 = "SELECT *FROM conta_notas WHERE vigencia='$vigencia' AND cuenta='$num_cuenta' AND periodo='$_POST[periodo]'";
			$res1 = mysqli_query($linkbd_v7, $sqlr1);
			$row1 = $res1 instanceof \mysqli_result ? mysqli_fetch_row($res1) : null;
			if ($row1[0] != '') {
				$sqlr = "UPDATE conta_notas SET notas='$_POST[texta]', saldofinal='" . $saldo1 . "' WHERE vigencia='$vigencia' AND cuenta='$num_cuenta' AND periodo='$_POST[periodo]'";
				mysqli_query($linkbd_v7, $sqlr);
				echo "<script> funcionmensaje2();</script>";
			} else {
				if ($_POST['texta'] != '') {
					$date = getdate();
					$h = $date["hours"];
					$min = $date["minutes"];
					$dia = $date["mday"];
					$mes = $date["mon"];
					$ano = $date["year"];
					$hora = $h . ":" . $min;
					$fechaf = $ano . "-" . $mes . "-" . $dia;

					$sqlr = "insert into conta_notas (hora,fecha,usuario,modulo,vigencia,periodo,cuenta,notas,saldofinal) values('$hora','$fechaf','" . $_SESSION["usuario"] . "','conta','$vigencia','$_POST[periodo]','$num_cuenta','$_POST[texta]','" . $saldo1 . "')";
					mysqli_query($linkbd_v7, $sqlr);
					echo "<script> funcionmensaje();</script>";
				}
			}
		}
		if ($_POST['oculto'] == '3') {
			$sqlr = "delete from conta_notas where vigencia='$vigencia' AND cuenta='$num_cuenta' AND periodo='$_POST[periodo]' AND modulo='conta'";
			mysqli_query($linkbd_v7, $sqlr);
			echo "<script> funcionmensaje1();</script>";
		}
		?>
	</form>
</body>

</html>