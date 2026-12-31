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
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet" />
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		var anterior;

		function ponprefijo(pref, opc, parametros, contabiliza, iva, vrconcepto) {
			if (parametros == true) {
				parent.document.form2.codingreso.value = pref;
				parent.document.form2.ningreso.value = opc;
				parent.document.form2.conciva.value = iva;
				parent.document.form2.vconcepto.value = vrconcepto;
				parent.document.form2.bin.value = 1;
				if (contabiliza == 'N') {
					parent.document.form2.causacion.value = 2;
				} else {
					parent.document.form2.causacion.value = 1;
				}
				parent.despliegamodal2("hidden");
				parent.document.form2.submit();
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Parametriza correctamente el código de ingreso',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}

		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form action="" method="post" name="form2">
		<?php
		if (! $_POST['tipo']) {
			$_POST['tipo'] = $_GET['ti'];
			$_POST['modulo'] = $_GET['modulo'];
		}
		if (@$_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		}
		?>
		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Bienes y Servicios</td>
				<td class="cerrar" style="width:7%"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:4cm;">C&oacute;digo o Nombre:</td>
				<td>
					<input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:60%;" />
					<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="tipo" id="tipo" value="<?php echo @$_POST['tipo'] ?>">
		<input type="hidden" name="modulo" id="modulo" value="<?php echo @$_POST['modulo'] ?>">
		<input type="hidden" name="numres" id="numres" value="<?php echo @$_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo @$_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo @$_POST['nummul']; ?>" />
		<div class="subpantalla" style="height:83.5%; width:99%; overflow-x:hidden;">
			<?php
			$crit1 = " ";
			$crit2 = " ";

			if (@$_POST['nombre'] != "") {
				$crit1 = "AND concat_ws(' ', nombre,codigo) LIKE '%" . $_POST['nombre'] . "%'";
			}
			$sqlr = "SELECT * FROM tesoingresos_ventas WHERE estado='S' $crit1";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
			}
			$sqlr = "SELECT * FROM tesoingresos_ventas WHERE estado='S' $crit1 ORDER BY codigo $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;'>";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			$con = 1;
			echo "
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td colspan='4' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu' colspan='1'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='10'";
			if (@$_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
								<option value='20'";
			if (@$_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
								<option value='30'";
			if (@$_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
								<option value='50'";
			if (@$_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
								<option value='100'";
			if (@$_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
								<option value='-1'";
			if (@$_POST['renumres'] == '-1') {
				echo 'selected';
			}
			echo ">Todos</option>
							</select>
						</td>
						</tr>
						<tr><td colspan='7'>Ingresos Encontrados: " . $_POST['numtop'] . "</td></tr>
						<tr>
							<td class='titulos2' width='2%'>Item</td>
							<td class='titulos2' width='10%'>Codigo</td>
							<td class='titulos2' width='80%'>Nombre</td>
							<td class='titulos2' width='10%'>Tipo</td>
							<td class='titulos2' width='10%'>Parametrización</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$validacion = true;
			$vrconcepto = '';
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				if ($row[4] == "") {
					//Debe validar que tiene cuenta presupuestal
					if ($row[2] == 'S') {

						$sqlDetalle = "SELECT cuentapres,concepto FROM tesoingresos_ventas_det WHERE codigo = '$row[0]' AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ventas_det WHERE codigo = '$row[0]')";
						$rowDetalle = ($legacyQueryResult = mysqli_query($linkbd, $sqlDetalle)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

						$vrconcepto = $rowDetalle[1];

						$sqlFuente = "SELECT fuente FROM tesoingresos_ventas_fuentes WHERE codigo = '$row[0]' AND estado = 'S'";
						$rowFuente = ($legacyQueryResult = mysqli_query($linkbd, $sqlFuente)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

						if ($rowDetalle[0] == "" && $rowFuente[0] == "") {
							$validacion = false;
						} else {
							$validacion = true;
						}
					} else if ($row[2] == 'C') {
						$cont = 0;
						$sqlDetalle = "SELECT cuentapres, concepto FROM tesoingresos_ventas_det WHERE codigo = '$row[0]'";
						$resDetalle = mysqli_query($linkbd, $sqlDetalle);
						while ($rowDetalle = $resDetalle instanceof \mysqli_result ? mysqli_fetch_row($resDetalle) : null) {
							$vrconcepto = $rowDetalle[1];
							if ($rowDetalle[0] != "") {
								$cont++;
							}
						}
						$sqlFuente = "SELECT fuente FROM tesoingresos_ventas_fuentes WHERE codigo = '$row[0]' AND estado = 'S'";
						$rowFuente = ($legacyQueryResult = mysqli_query($linkbd, $sqlFuente)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
						if ($cont > 0 && $rowFuente[0] != "") {
							$validacion = true;
						} else if ($cont == 0 && $rowFuente[0] == "") {
							$validacion = false;
						}
					}
				} else if ($row[4] == "N" || $row[4] == "D" || $row[4] == "M") {
					$validacion = true;
				} else {
					$validacion = false;
				}
				if ($validacion == true) {
					$imgsem = "src='imagenes/sema_verdeON.jpg' title='Parametrizado'";
					$coloracti = "#0F0";
				} else {
					$imgsem = "src='imagenes/sema_rojoON.jpg' title='No parametrizado'";
					$coloracti = "#C00";
				}
				$ncc = $row[1];
				echo "
						<tr class='$iter' onClick=\"javascript:ponprefijo('$row[0]','$ncc','$validacion','$row[6]','$row[7]','$vrconcepto')\" style='text-transform:uppercase'>
							<td>$con</td>
							<td>$row[0]</td>
							<td>$row[1]</td>
							<td>$row[2] </td>
							<td style='text-align:center;'>
								<img $imgsem style='width:20px'/>
							</td>
						</tr>";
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
									<a>$imagensback</a>&nbsp;
									<a>$imagenback</a>&nbsp;&nbsp;";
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
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
				} else {
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
				}
			}
			echo "		&nbsp;&nbsp;<a>$imagenforward</a>
									&nbsp;<a>$imagensforward</a>
								</td>
							</tr>
						</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>