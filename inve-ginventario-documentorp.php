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
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function buscaref() {
			document.form2.oculto.value = 2;
			document.form2.submit();
		}

		function ponprefijo(opc1, opc2, opc3, opc4) {
			parent.document.getElementById('docum').value = opc1;
			parent.document.getElementById('ndocum').value = opc2;
			parent.document.getElementById('valoregreso').value = opc3;
			parent.document.getElementById('vigenciaorden').value = opc4;
			parent.document.getElementById('actcheck').value = 1;
			parent.document.getElementById('limpiar').value = '';
			parent.validar();
			parent.despliegamodal2('hidden');
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form name="form2" method="post">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		}
		?>
		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Documentos</td>
				<td class="cerrar" style="width:7%" onClick="parent.despliegamodal2('hidden');">Cerrar</td>
			</tr>
			<tr>

			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac" style="height:87%; width:99.1%; overflow-x:hidden;">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$crit1 = "";
			$crit2 = "";
			$co = 'saludo1a';
			$co2 = 'saludo2';
			if ($_POST['codigo'] != "") {
				$crit1 = "AND id_orden LIKE '%$_POST[codigo]%'";
			}
			if ($_POST['nombre'] != "") {
				$crit2 = "AND concepto LIKE '%$_POST[nombre]%'";
			}
			//$sqlr="SELECT DISTINCT TB1.consvigencia FROM pptorp_detalle TB1, pptocuentas TB2, conceptoscontables TB3 WHERE TB1.cuenta = TB2.cuenta AND TB1.tipo_mov='201' AND vigencia='$vigusu' $crit1 AND TB2.codconcecausa = TB3.codigo AND TB3.almacen =  'S'";

			//$sqlr = "SELECT id_rp FROM pptorp_almacen WHERE vigencia='$vigusu' AND destino='01'";
			$sqlr = "SELECT idrp FROM ccpetdc_detalle WHERE vigencia='$vigusu' AND destino_compra='01' GROUP BY idrp";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			//$sqlr="SELECT DISTINCT TB1.consvigencia FROM pptorp_detalle TB1, pptocuentas TB2, conceptoscontables TB3 WHERE TB1.cuenta = TB2.cuenta AND TB1.tipo_mov='201' AND TB1.vigencia='$vigusu' $crit1 AND TB2.codconcecausa = TB3.codigo AND TB3.almacen = 'S' ORDER BY TB1.consvigencia DESC";
			$sqlr = "SELECT idrp, SUM(valor), vigencia, LEFT(productoservicio, 1) FROM ccpetdc_detalle WHERE vigencia='$vigusu' AND destino_compra='01' GROUP BY idrp";
			$resp = mysqli_query($linkbd, $sqlr);
			$numcontrol = $_POST['nummul'] + 1;
			if ($nuncilumnas == $numcontrol) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ($_POST['numpos'] == 0) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
					<table class='inicio'>
						<tr>
							<td colspan='4' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu' style='width:5%;'>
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
						<tr><td colspan='5'>Registros Encontrados: $_POST[numtop]</td></tr>
						<tr>
							<td class='titulos2' style='width:10%'>Rp</td>
							<td class='titulos2' style='width:10%'>Fecha</td>
							<td class='titulos2'>Detalle</td>
							<td class='titulos2' colspan='2' style='width:15%'>Valor</td>
						</tr>";



			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				if ($row[3] <= 4) {
					$sqlrAlm = "SELECT consec, tiporeg FROM almginventario WHERE codmov = '" . $row[0] . "' AND fecha LIKE '%" . $row[2] . "%' AND tipomov = '1'";
					$resAlm = mysqli_query($linkbd, $sqlrAlm);
					$totRp = 0;
					while ($rowAlm = $resAlm instanceof \mysqli_result ? mysqli_fetch_row($resAlm) : null) {

						$sqlrAlmDet = "SELECT SUM(valortotal) FROM almginventario_det WHERE codigo = '" . $rowAlm[0] . "' AND tipomov = '1' AND tiporeg = '" . $rowAlm[1] . "' GROUP BY codigo, tiporeg";
						$resAlmDet = mysqli_query($linkbd, $sqlrAlmDet);
						$rowAlmDet = $resAlmDet instanceof \mysqli_result ? mysqli_fetch_row($resAlmDet) : null;
						$totRp += $rowAlmDet[0];
						//echo $rowAlmDet[0]." < ".$row[1]."---->".$row[0]."<br>";

					}

					if ($totRp < $row[1]) {

						$sqlr1 = "SELECT fecha,detalle,valor,vigencia FROM ccpetrp WHERE consvigencia='$row[0]' and vigencia='$vigusu'";
						$result = mysqli_query($linkbd, $sqlr1);
						$row2 = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null;
						echo "<tr class='$co' onClick=\"ponprefijo('$row[0]','$row2[1]','$row2[2]','$row2[3]')\" style='text-transform:uppercase'>
										<td>$row[0]</td>
										<td>$row2[0]</td>
										<td>$row2[1]</td>
										<td colspan='2'>$row2[2]</td>
										</tr>";
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
					}
				}
			}


			echo "</table>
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
			echo "&nbsp;&nbsp;<a href='#'>$imagenforward
										</a>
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