<?php
/**
 * RETIRED: Contabilidad > Herramientas > Nivel de cuentas now lives at
 * contabilidad/herramientas/nivel-cuentas
 * (app/Http/Controllers/Contabilidad/Herramientas/NivelCuentasController.php,
 * Modules\Contabilidad\CatalogoCuentas\AccountLevelRepository), which edits the
 * same NICSP levels (`nivelesctasing`). This page also emptied
 * `nivelesctasgas` on every save, since its expense tab was gone; the new
 * screen leaves that table alone. The menu option still points here, so
 * this page only forwards; the code below is kept only as a record. See
 * docs/es/nivel-cuentas.md.
 */
header('Location: contabilidad/herramientas/nivel-cuentas');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (!checkPermisoLegacy("r", "cont-nivelcuentas.php")) {
	header("location: index2");
	die();
}

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function recalcularctas(tipo) {
			if (tipo == 1) {
				var diging = document.getElementsByName('digitosi[]');
				var posing = document.getElementsByName('posicionesi[]');
				acumulapos = 0;
				//alert('tipo'+diging.length);
				for (x = 0; x < diging.length; x++) {
					acumulapos += parseFloat(diging.item(x).value);
					posing.item(x).value = acumulapos;
				}
			}
			if (tipo == 2) {
				var diging = document.getElementsByName('digitosg[]');
				var posing = document.getElementsByName('posicionesg[]');
				acumulapos = 0;
				//alert('tipo'+diging.length);
				for (x = 0; x < diging.length; x++) {
					acumulapos += parseFloat(diging.item(x).value);
					posing.item(x).value = acumulapos;
				}
			}
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}
		}

		function eliminari(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.eliminai.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminai');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function eliminarg(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.eliminag.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminag');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function agregardetallei() {
			document.form2.agregadeti.value = 1;
			//document.form2.chacuerdo.value=2;
			document.form2.submit();
		}

		function agregardetalleg() {

			document.form2.agregadetg.value = 1;
			//document.form2.chacuerdo.value=2;
			document.form2.submit();

		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<?php
	$data['botones'] = [
		"nuevo" => ["mostrar" => checkPermisoLegacy("w"), "evento" => "onclick", "funcion" => "document.form2.submit();"],
		"guardar" => ["mostrar" => checkPermisoLegacy("w", "cont-nivelcuentas.php"), "evento" => "onclick", "funcion" => "guardar()"],
		"ventana" => ["mostrar" => true],
		"duplicar_ventana" => ["mostrar" => true, "url" => URL_LEGACY . "/cont-nivelcuentas.php"],
	];
	getTemplateLegacy('navButtons', $data);
	?>
	<form action="" method="post" enctype="multipart/form-data" name="form2">
		<?php

		if ($_POST['oculto'] == '2') {
			$cuentaexi = 0;
			$cuentaexig = 0;
			$sqlr = "delete from nivelesctasgas";
			mysqli_query($linkbd, $sqlr);
			for ($x = 0; $x < count((array) $_POST['nivelesg']); $x++) {
				$sqlr = "insert  nivelesctasgas (id_nivel,digitos,estado,posiciones) values (" . $_POST['nivelesg'][$x] . "," . $_POST['digitosg'][$x] . ",'S'," . $_POST['posicionesg'][$x] . ")";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";
				} else {
					$cuentaexig += 1;
				}
			}
			$sqlr = "delete from nivelesctasing";
			mysqli_query($linkbd, $sqlr);
			for ($x = 0; $x < count((array) $_POST['nivelesi']); $x++) {
				$sqlr = "insert  nivelesctasing (id_nivel,digitos,estado,posiciones) values (" . $_POST['nivelesi'][$x] . "," . $_POST['digitosi'][$x] . ",'S'," . $_POST['posicionesi'][$x] . ")";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";
				} else {
					$cuentaexi += 1;
				}
			}
			echo "<table class='inicio'><tr><td class='saludo1'> Se han actualizado las Niveles de Cuentas <img src='imagenes\confirm.png'></td></tr></table>";
		?>
			<script>
				function recarga() {
					var pagina = "cont-nivelcuentas.php";
					location.href = pagina;
				}
				setTimeout("recarga()", 2000);
			</script>
		<?php
			$check1 = "checked";
		}

		if (!$_POST['oculto']) {
			$check1 = "checked";
			switch ($_POST['tabgroup1']) {
				case 1:
					$check1 = 'checked';
					break;
				case 2:
					$check2 = 'checked';
					break;
				case 3:
					$check3 = 'checked';
			}
		}
		if ($_POST['oculto']) {
			switch ($_POST['tabgroup1']) {
				case 1:
					$check1 = 'checked';
					break;
				case 2:
					$check2 = 'checked';
					break;
				case 3:
					$check3 = 'checked';
			}
		}
		?>
		<input type="hidden" value="1" name="oculto">
		<div class="tabsctas" style="height:76.5%; width:99.6%;">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Cuentas NICSP</label>
				<div class="content" style="overflow-x:hidden;">
					<table class="inicio" style="width:30%">
						<tr>
							<td height="25" colspan="3" class="titulos">Niveles Cuentas NICSP
								<?php if (checkPermisoLegacy("w", "cont-nivelcuentas.php")) { ?>
									<input name="Agregari" type="button" value=" + " onClick="agregardetallei()">
								<?php } ?>
								<input type="hidden" value="0" name="agregadeti">
							</td>
							<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td width="76" class="titulos2">Nivel </td>
							<td width="140" class="titulos2">Digitos</td>
							<td width="5" class="titulos2">Posicion</td>
							<td width="5" class="titulos2">
								<center><img src="imagenes/del.png"></center><input type='hidden' name='eliminai' id='eliminai'>
							</td>
						</tr>
						<?php
						if ($_POST['eliminai'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['eliminai'];
							unset($_POST['nivelesi'][$posi]);
							unset($_POST['digitosi'][$posi]);
							unset($_POST['posicionesi'][$posi]);
							$_POST['nivelesi'] = is_array($_POST['nivelesi']) ? array_values($_POST['nivelesi']) : null;
							$_POST['digitosg'] = is_array($_POST['digitosi']) ? array_values($_POST['digitosi']) : null;
							$_POST['posicionesi'] = is_array($_POST['posicionesi']) ? array_values($_POST['posicionesi']) : null;
						}
						//agregar 
						if ($_POST['agregadeti'] == '1') {
							$indice = count((array) $_POST['nivelesi']) + 1;
							$_POST['nivelesi'][] = $indice;
							$_POST['digitosi'][] = 0;
							$_POST['posicionesi'][] = $_POST['posicionesi'][$indice];
							$_POST['agregadetg'] = '0';
						}

						//echo $oculto;
						if (!$_POST['oculto']) {
							$sqlr = "Select  * from nivelesctasing   order by id_nivel";
							//echo $sqlr;
							$resp = mysqli_query($linkbd, $sqlr);
							$co = 'saludo1';
							$co2 = 'saludo2';
							$i = 1;
							while ($r = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
								$negrilla = "style='font-weight:bold'";
								$tipo = $r[2];
						?><tr class="<?php echo $co ?>">
									<td> <input name="<?php echo 'nivelesi[]'; ?>" type='text' value="<?php echo $r[0]; ?>" readonly></td>
								<?php
								echo "<td $negrilla><input name='digitosi[]' type='text' size='3' value='" . ucwords(strtolower($r[1])) . "' onBlur='recalcularctas(1)' onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' ></td>";
								echo "<td class='$iter'><input type='text' name='posicionesi[]' size='3' value='" . ucwords(strtolower($r[3])) . "'  onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' readonly></td>";
								echo "<td class='$iter'><center><a href='#' onclick='eliminari($x)'><img src='imagenes/del.png'></a></center></td></tr>";
								$aux = $co;
								$co = $co2;
								$co2 = $aux;

								$i = 1 + $i;
							}
						}
						if ($_POST['oculto']) {
							$co = 'saludo1';
							$co2 = 'saludo2';
							$i = 1;
							for ($x = 0; $x < count((array) $_POST['nivelesi']); $x++) {
								?>
								<tr class="<?php echo $co ?>">
									<td><input name="<?php echo 'nivelesi[]'; ?>" type='text' value="<?php echo $_POST['nivelesi'][$x]; ?>" readonly></td>
							<?php
								echo "<td $negrilla><input name='digitosi[]' type='text' size='3' value='" . ucwords(strtolower($_POST['digitosi'][$x])) . "' onBlur='recalcularctas(1)' onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' ></td>";
								echo "<td class='$iter'><input type='text' name='posicionesi[]' size='3' value='" . ucwords(strtolower($_POST['posicionesi'][$x])) . "' readonly></td>";
								if ($x == count((array) $_POST['nivelesi']) - 1)
									echo "<td class='$iter'><center><a href='#' onclick='eliminari($x)'><img src='imagenes/del.png'></a></center></td></tr>";
								else
									echo "<td class='$iter'></td></tr>";
								$aux = $co;
								$co = $co2;
								$co2 = $aux;
								$i = 1 + $i;
							}
						}
							?>
					</table>
				</div>
	</form>
	</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>