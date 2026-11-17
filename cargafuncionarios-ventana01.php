<?php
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
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SieS</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		function fseltodos() {
			selgeneral = document.getElementsByName('totalsel');
			if (selgeneral.item(0).checked) {
				selfuncionario = document.getElementsByName('selfuncionario[]');
				for (var x = 0; x < selfuncionario.length; x++) {
					selfuncionario.item(x).checked = true;
				}
			} else {
				selfuncionario = document.getElementsByName('selfuncionario[]');
				for (var x = 0; x < selfuncionario.length; x++) {
					selfuncionario.item(x).checked = false;
				}
			}
		}

		function fagregar() {
			selfuncionario = document.getElementsByName('selfuncionario[]');
			var conteofun = 0;
			var listafun = "";
			for (var x = 0; x < selfuncionario.length; x++) {
				if (selfuncionario.item(x).checked) {
					conteofun = 1;
					if (listafun == "") {
						listafun = ":" + selfuncionario.item(x).value + ":"
					} else {
						listafun = listafun + "<->:" + selfuncionario.item(x).value + ":";
					}
				}
			}
			if (conteofun != 0) {
				tobjeto = document.getElementById('tobjeto').value;
				parent.document.getElementById('' + tobjeto).value = listafun;
				parent.document.form2.submit();
				parent.despliegamodal2("hidden");
			} else {
				parent.despliegamodalm('visible', '2', 'Para agregar se debe seleccionar al menos un funcionario');
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form name="form2" method="post">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['tobjeto'] = $_GET['objeto'];
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Funcionario</td>
				<td class="cerrar" style="width:7%;" onClick="parent.despliegamodal2('hidden')">&nbsp;Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style='width:4cm;'>:: Documento o Nombre:</td>
				<td colspan="3"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style='width:100%;' /></td>
			</tr>
			<tr>
				<td class="saludo1">Centro de Costo:</td>
				<td style="width:30%;">
					<select name="cc" onChange="document.form2.submit();" style="width:100%;">
						<option value='' <?php if ('' == $_POST['cc']) echo "SELECTED" ?>>Todos</option>
						<?php
						$sqlr = "SELECT * FROM centrocosto WHERE estado='S' ORDER BY ID_CC	";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td style="padding-bottom:2px;width:13%;"><em class="botonflecha" onClick="document.form2.submit();">Buscar</em></td>
				<td style="padding-bottom:2px"><em class="botonflechaverde" onClick="fagregar();">Agregar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="tobjeto" id="tobjeto" value="<?php echo $_POST['tobjeto'] ?>" />
		<div class="subpantalla" style="height:82%; width:99.2%; overflow-x:hidden;">
			<?php
			if ($_POST['nombre'] != "") {
				$crit1 = " AND (SELECT T4.codfun FROM hum_funcionarios T4 WHERE T4.descripcion  LIKE  '%" . $_POST['nombre'] . "%' AND T4.estado = 'S' AND T4.codfun = T1.codfun AND (T4.item = 'NOMTERCERO' OR T4.item = 'DOCTERCERO'))";
			} else {
				$crit1 = "";
			}
			if ($_POST['cc'] != '') {
				$crit2 = " AND (SELECT T3.codfun FROM hum_funcionarios T3 WHERE T3.descripcion LIKE '" . $_POST['cc'] . "' AND T3.estado = 'S' AND T3.codfun = T1.codfun AND T3.item='NUMCC')";
			} else {
				$crit2 = "";
			}
			$sqlr = "SELECT T1.codfun, 
					GROUP_CONCAT(T1.descripcion ORDER BY CONVERT(T1.valor, SIGNED INTEGER) SEPARATOR '<->')
					FROM hum_funcionarios T1
					WHERE (T1.item = 'NOMCARGO' OR T1.item = 'DOCTERCERO' OR T1.item = 'NOMTERCERO' OR T1.item = 'ESTGEN' OR T1.item = 'NUMCC' OR T1.item = 'NOMCC') AND T1.estado='S' AND (SELECT T2.codfun FROM hum_funcionarios T2 WHERE T2.descripcion LIKE 'S' AND T2.estado='S' AND T2.codfun=T1.codfun AND T2.item='ESTGEN') $crit2 $crit1
					GROUP BY T1.codfun
					ORDER BY CONVERT(T1.codfun, SIGNED INTEGER)";
			$resp = mysqli_query($linkbd, $sqlr);
			$con = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			echo "
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td colspan='7' class='titulos'>.: Resultados Busqueda:</td>
						</tr>
						<tr><td colspan='7'>funcionarios Encontrados: $con</td></tr>
						<tr>
							<td class='titulos2' width='3%'>No</td>
							<td class='titulos2' width='3%'>ID</td>
							<td class='titulos2' width='10%'>DOCUMENTO</td>
							<td class='titulos2' width='20%'>NOMBRE</td>
							<td class='titulos2' >CARGO</td>
							<td class='titulos2' width='15%'>CENTRO COSTO</td>
							<td class='titulos2' width='4%'><input type='checkbox' name='totalsel' value='0' onClick='fseltodos()'/></td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$conta = 1;
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$datos = explode('<->', $row[1]);
				echo "
						<tr class='$iter'>
							<td>$conta</>
							<td>$row[0]</td>
							<td>$datos[1]</td>
							<td>$datos[2]</td>
							<td>$datos[0]</td>
							<td>$datos[4]</td>
							<td><input type='checkbox' name='selfuncionario[]' value='$row[0]' /></td>
						</tr>";
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$conta++;
			}
			echo "</table>";
			?>
		</div>
	</form>
</body>

</html>