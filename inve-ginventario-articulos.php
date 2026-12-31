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
titlepag();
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
			parent.document.getElementById('articulo').value = opc1;
			parent.document.getElementById('narticulo').value = opc2;
			parent.document.getElementById('dispo').value = opc3;
			parent.document.getElementById('unsart').value = opc4;
			parent.document.getElementById('traslado').focus();
			parent.document.getElementById('traslado').select();
			parent.document.form2.submit();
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
				<td class="titulos" colspan="4">:: Buscar Articulos</td>
				<td class="cerrar" style="width:10%;"><a onClick="parent.despliegamodal2('hidden');" href="#">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">:: C&oacute;digo:</td>
				<td style="width:20%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo']; ?>" style="width:100%;" /></td>
				<td class="saludo1" style="width:2cm;">:: Nombre:</td>
				<td>
					<input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:70%" />&nbsp;
					<input type="button" name="Submit" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" onClick="document.form2.submit();" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac" style="height:87%; width:99.1%; overflow-x:hidden;">
			<?php
			//BODEGA
			$bodega = $_GET['bodega'];
			$co = 'saludo1a';
			$co2 = 'saludo2';
			$crit1 = "";
			$crit2 = "";
			if ($_POST['codigo'] != "") {
				$crit1 = "AND concat_ws('', almarticulos.grupoinven, almarticulos.codigo) LIKE '%$_POST[codigo]%'";
			}
			if ($_POST['nombre'] != "") {
				$crit2 = "AND almarticulos.nombre LIKE '%$_POST[nombre]%'";
			}
			$sqlr = "SELECT almarticulos.* FROM almarticulos INNER JOIN almarticulos_exis ON CONCAT(almarticulos.grupoinven,almarticulos.codigo)=almarticulos_exis.articulo WHERE almarticulos.estado='S' AND almarticulos_exis.existencia > 0 AND almarticulos_exis.bodega = '$bodega' $crit1 $crit2";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$sqlr = "SELECT almarticulos.* FROM almarticulos INNER JOIN almarticulos_exis ON CONCAT(almarticulos.grupoinven,almarticulos.codigo)=almarticulos_exis.articulo WHERE almarticulos.estado='S' AND almarticulos_exis.existencia > 0 AND almarticulos_exis.bodega = '$bodega' $crit1 $crit2 ORDER BY length(almarticulos.grupoinven),almarticulos.grupoinven ASC, length(almarticulos.codigo),almarticulos.codigo ASC LIMIT $_POST[numpos],$_POST[numres]";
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
						<tr><td colspan='5'>Articulos Encontrados: $_POST[numtop]</td></tr>
						<tr>
							<td class='titulos2' style='width:10%'>Codigo</td>
							<td class='titulos2'>Nombre</td>
							<td class='titulos2'>Codigo UNSPSC</td>
							<td class='titulos2' colspan='2' style='width:25%'>Grupo Inventario</td>
						</tr>";
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$sqlr1 = "SELECT nombre FROM productospaa  WHERE codigo='$row[2]' AND tipo='5'";
				$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$codUNSPSC = "$row[2] - $row1[0]";
				$sqlr2 = "SELECT nombre FROM almgrupoinv WHERE codigo='$row[3]'";
				$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$grupinv = "$row2[0]";

				$codart = $row[3] . $row[0];
				$sqlb = "SELECT existencia FROM almarticulos_exis WHERE articulo='$codart' AND bodega='$bodega'";
				$rowb = ($legacyQueryResult = mysqli_query($linkbd, $sqlb)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				//RESERVADAS
				$sqlg = "SELECT SUM(almreservas_det.cantidad) FROM almreservas_det INNER JOIN almreservas ON almreservas_det.codreserva=almreservas.codigo WHERE almreservas.estado='ACT' AND almreservas_det.articulo='$codart'";
				$rowg = ($legacyQueryResult = mysqli_query($linkbd, $sqlg)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$disponible = $rowb[0] - $rowg[0];

				echo "
						<tr class='$co' onClick=\"ponprefijo('$row[3]$row[0]','$row[1]','$disponible','$row[2]')\" style='text-transform:uppercase'>
							<td>$row[3]$row[0]</td>
							<td>$row[1]</td>
							<td>$codUNSPSC</td>
							<td colspan='2'>$grupinv</td>
						</tr>";
				$aux = $co;
				$co = $co2;
				$co2 = $aux;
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