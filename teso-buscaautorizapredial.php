<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function consul() {
			document.getElementById('consul1').value = "";
			document.getElementById('consul2').value = "";
			switch (document.getElementById('tbusqueda').value) {
				case "":
					document.getElementById('escon1').value = "none";
					document.getElementById('escon2').value = "none";
					break;
				case "2":

					document.getElementById('escon1').value = "none";
					document.getElementById('escon2').value = "inline";
					break;
				case "1":
				case "3":

					document.getElementById('escon1').value = "inline";
					document.getElementById('escon2').value = "none";
			}
			document.form2.submit();
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-autorizapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-buscaautorizapredial.php">
		<?php if ($_POST['oculto'] == "") {
			$_POST['escon1'] = "none";
			$_POST['escon2'] = "none";
		} ?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6" style='width:93%'>:. Buscar Autorizaciones Liquidaci&oacute;n Predial</td>
				<td width="139" class="cerrar" style='width:7%'><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style='width:8%'>Buscar Por:</td>
				<td>
					<select name="tbusqueda" id="tbusqueda" onChange="consul();">
						<option value="" <?php if ($_POST['tbusqueda'] == "") {
												echo "SELECTED";
											} ?>>Seleccione ...</option>
						<option value="1" <?php if ($_POST['tbusqueda'] == "1") {
												echo "SELECTED";
											} ?>>N&deg; Autorizaci&oacute;</option>
						<option value="2" <?php if ($_POST['tbusqueda'] == "2") {
												echo "SELECTED";
											} ?>>Fecha</option>
						<option value="3" <?php if ($_POST['tbusqueda'] == "3") {
												echo "SELECTED";
											} ?>>Autoriza</option>
					</select>
					<input type="text" name="consul1" id="consul1" style="display:<?php echo $_POST['escon1']; ?>; width:30%">
					<input type="date" name="consul2" id="consul2" style="display:<?php echo $_POST['escon2']; ?>">
					<input type="hidden" name="escon1" id="escon1" value="<?php echo $_POST['escon1']; ?>">
					<input type="hidden" name="escon2" id="escon2" value="<?php echo $_POST['escon2']; ?>">
					<input name="oculto" type="hidden" value="1">
				</td>
			</tr>
		</table>
		<div class="subpantallap" style="height:68.5%; width:99.6%;">
			<?php
			//if($_POST[oculto])
			{
				switch ($_POST['tbusqueda']) {
					case "":
						$sqlr = "SELECT * FROM tesoautorizapredial ORDER BY id_auto DESC";
						break;
					case "1":
						$sqlr = "SELECT * FROM tesoautorizapredial WHERE id_auto LIKE '%$_POST[consul1]%' ORDER BY id_auto DESC";
						break;
					case "2":
						$sqlr = "SELECT * FROM tesoautorizapredial WHERE fecha_auto='$_POST[consul2]' ORDER BY id_auto DESC";
						break;
					case "3":
						$sqlr = "SELECT * FROM tesoautorizapredial WHERE autoriza LIKE '%$_POST[consul1]%' ORDER BY id_auto DESC";
				}
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				$con = 1;
				echo "
					<table class='inicio'>
						<tr><td colspan='12' class='titulos'>.: Resultados Busqueda:</td></tr>
						<tr><td colspan='12'>Autorizaciones Encontradas: $ntr</td></tr>
						<tr>
							<td class='titulos2' style='width:3%'>Item</td>
							<td class='titulos2' style='width:3%'>N&deg;</td>
							<td class='titulos2' style='width:7%'>Fecha</td>
							<td class='titulos2' style='width:7%'>Fecha Proyecci&oacute;n</td>
							<td class='titulos2' style='width:15%'>C&oacute;digo Catastral</td>
							<td class='titulos2' >Descripci&oacute;n</td>
							<td class='titulos2' style='width:15%'>Autorizado por</td>
							<td class='titulos2' style='width:6%'>Valor</td>
							<td class='titulos2' style='width:6%'>A&ntilde;os</td>
							<td class='titulos2' style='width:3%'>Estado</td>
							<td class='titulos2' style='width:3%'>Anular</td>
							<td class='titulos2' style='width:3%'>Ver</td>
						</tr>";
				$iter = 'zebra1';
				$iter2 = 'zebra2';
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$anos = "";
					$sqlra = "SELECT vigencia FROM tesoautorizapredial_det WHERE id_auto='$row[0]' ORDER BY vigencia DESC";
					$respa = mysqli_query($linkbd, $sqlra);
					while ($rowa = ($respa ? mysqli_fetch_row($respa) : null)) {
						$anos = $anos . $rowa[0] . ", ";
					}
					switch ($row[10]) {
						case "P":
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Pagada'";
							$imganu = "<a href='#'><img src='imagenes/anulard.png' title='No se puede Anular' style='width:20px'/></a>";
							break;
						case "S":
							$imgsem = "src='imagenes/sema_amarilloON.jpg' title='Activa'";
							$imganu = "<a href='#'><img src='imagenes/anular.png' title='Anular' style='width:20px'/></a>";
							break;
						case "N":
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Anulada'";
							$imganu = "<a href='#'><img src='imagenes/anulard.png' title='Ya est&aacute; Anulada' style='width:20px'/></a>";
					}
					echo "
						<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
					 		<td>$con</td>
					 		<td>$row[0]</td>
					 		<td>" . date('d-m-Y', strtotime($row[2])) . "</td>
							<td>" . date('d-m-Y', strtotime($row[3])) . "</td>
							<td>$row[1]</td>
							<td>$row[5]</td>
							<td>$row[6]</td>
							<td style='text-align:right;'>$" . number_format($row[4], 2) . "</td>
							<td>$anos</td>
							<td style='text-align:center;width:4%'><img $imgsem style='width:18px'/></td>
							<td style='text-align:center;width:4%'>$imganu</td>
							<td style='text-align:center;width:4%'><a href='teso-autorizapredialmirar.php?idauto=$row[0]'><img src='imagenes/buscarep.png'></a></td>
							
						</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?>
		</div>
	</form>
</body>

</html>