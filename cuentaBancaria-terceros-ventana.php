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
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function ponprefijo(numeroCuentaSel) {
			parent.document.form2.numeroCuentaSel.value = numeroCuentaSel;
			parent.document.form2.oculto.value = 2;
			parent.document.form2.submit();
			parent.despliegamodal2("hidden");
		}
	</script>
</head>

<body>
	<form action="" method="post" name="form2">
		<?php if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		} ?>
		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="4">:: Cuenta Bancaria</td>
				<td class="cerrar"><a onClick="parent.despliegamodal2('hidden');" href="#">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<!-- <td class="saludo1" style="width:5cm">:: Documento o Nombre Tercero:</td>
        		<td style="width:35%"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:98%;"></td>
                <td class="saludo1" style="width:2cm">:: Obligaci&oacute;n:</td>
                <td><input type="search" name="obligacion" id="obligacion" value="<?php echo $_POST['obligacion']; ?>" style="width:50%;">&nbsp;&nbsp;<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td> -->
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="vigencia" value="<?php echo $_GET['vigencia'] ?>">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input type="hidden" name="tercero" id="tercero" value="<?php echo $_POST['tercero']; ?>" />
		<div class="subpantalla" style="height:86%; width:99%; overflow-x:hidden;">
			<?php
			$_POST['tercero'] = $_GET['tercero'];
			$crit1 = "";
			$crit2 = " ";
			$crit3 = " ";
			/* if ($_POST['numero']!="")
				{
					$crit1="AND EXISTS (SELECT cedulanit FROM terceros WHERE concat_ws(' ', nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit) LIKE '%$_POST[numero]%' AND terceros.cedulanit = tesoordenpago.tercero)";
				}

                if($_POST['obligacion']!="")
                {
                    $crit3="AND id_orden LIKE '%$_POST[obligacion]%'";
                } */

			$cuentasBanco = [];

			$sqlTercero = "SELECT id_tercero FROM terceros WHERE cedulanit = '$_POST[tercero]'";
			$rowTercero = ($legacyQueryResult = mysqli_query($linkbd, $sqlTercero)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

			$sqlCuentasTercero = "SELECT tipo_cuenta, codigo_banco, numero_cuenta FROM teso_cuentas_terceros WHERE id_tercero = $rowTercero[0]";
			$resCuentasTercero = mysqli_query($linkbd, $sqlCuentasTercero);

			$_POST['numtop'] = $resCuentasTercero instanceof \mysqli_result ? mysqli_num_rows($resCuentasTercero) : null;
			$nuncilumnas = ceil(doubleVal($_POST['numtop']) / doubleVal($_POST['numres']));

			$con = 1;
			$numcontrol = doubleVal($_POST['nummul']) + 1;
			if ($nuncilumnas == $numcontrol) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if (\App\LegacyNumber::of($_POST['numpos']) == 0) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
				<table class='inicio' align='center' width='99%'>
				<tr>
					<td colspan='3' class='titulos'>.: Resultados Busqueda:</td>
					<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'";
			if ($_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
									<option value='20'";
			if ($_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
									<option value='30'";
			if ($_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
									<option value='50'";
			if ($_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
									<option value='100'";
			if ($_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
								</select>
							</td>
				</tr>
				<tr><td colspan='4'>Registros Presupuestales Encontrados: $_POST[numtop]</td></tr>
				<tr>
					<td class='titulos2' style='width:5%'>Item</td>
					<td class='titulos2' style='width:15%'>Tipo cuenta</td>
					<td class='titulos2' >Banco</td>
					<td class='titulos2' style='width:10%'>Numero cuenta</td>
				</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = $resCuentasTercero instanceof \mysqli_result ? mysqli_fetch_row($resCuentasTercero) : null) {
				$sqlBancos = "SELECT nombre FROM hum_bancosfun WHERE codigo = '$row[1]'";
				$rowBancos = ($legacyQueryResult = mysqli_query($linkbd, $sqlBancos)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

				$con2 = $con + \App\LegacyNumber::of($_POST['numpos']);
				echo "<tr class='$iter' style='text-transform:uppercase' onClick=\"javascript:ponprefijo('$row[2]')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
					<td>$con2</td>
					<td>$row[0]</td>
					<td>$rowBancos[0]</td>
					<td>$row[2]</td></tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			if (\App\LegacyNumber::of($_POST['numtop']) == 0) {
				echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
							</tr>
						</table>";
			}
			echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a href='#'>$imagensback</a>&nbsp;
									<a href='#'>$imagenback</a>&nbsp;&nbsp;";
			if ($nuncilumnas <= 9) {
				$numfin = $nuncilumnas;
			} else {
				$numfin = 9;
			}
			for ($xx = 1; $xx <= $numfin; $xx++) {
				if ($numcontrol <= 9) {
					$numx = $xx;
				} else {
					$numx = $xx + ($numcontrol - 9);
				}
				if ($numcontrol == $numx) {
					echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
				} else {
					echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
				}
			}
			echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>