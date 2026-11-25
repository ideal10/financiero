<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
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
			//			document.form2.chacuerdo.value=2;
			document.form2.submit();

		}

		function agregardetalleg() {

			document.form2.agregadetg.value = 1;
			//			document.form2.chacuerdo.value=2;
			document.form2.submit();

		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='presu-nivelcuentas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form action="" method="post" enctype="multipart/form-data" name="form2">
		<?php

		if ($_POST['oculto'] == '2') {
			$link = conectar_bd();
			$cuentaexi = 0;
			$cuentaexig = 0;
			$sqlr = "delete from nivelesctasgas";
			mysql_query($sqlr, $link);
			for ($x = 0; $x < count((array) $_POST['nivelesg']); $x++) {
				$sqlr = "insert  nivelesctasgas (id_nivel,digitos,estado,posiciones) values (" . $_POST['nivelesg'][$x] . "," . $_POST['digitosg'][$x] . ",'S'," . $_POST['posicionesg'][$x] . ")";
				if (!mysql_query($sqlr, $link)) {
					echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";
				} else {
					$cuentaexig += 1;
				}
			}
			$sqlr = "delete from nivelesctasing";
			mysql_query($sqlr, $link);
			for ($x = 0; $x < count((array) $_POST['nivelesi']); $x++) {
				$sqlr = "insert  nivelesctasing (id_nivel,digitos,estado,posiciones) values (" . $_POST['nivelesi'][$x] . "," . $_POST['digitosi'][$x] . ",'S'," . $_POST['posicionesi'][$x] . ")";
				if (!mysql_query($sqlr, $link)) {
					echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";
				} else {
					$cuentaexi += 1;
				}
			}
			echo "<table class='inicio'><tr><td class='saludo1'> Se han actualizado las Niveles de Cuentas <img src='imagenes\confirm.png'></td></tr></table>";
		?><script>
				function recarga() {
					var pagina = "presu-nivelcuentas.php";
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
				<label for="tab-1">Cuentas Ingresos</label>
				<div class="content" style="overflow-x:hidden;">
					<table class="inicio" style="width:30%">
						<tr>
							<td height="25" colspan="3" class="titulos">Niveles Cuentas Ingresos <input name="Agregari" type="button" value=" + " onClick="agregardetallei()"><input type="hidden" value="0" name="agregadeti"></td>
							<td class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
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
						?>
						<?php

						//echo $oculto;
						if (!$_POST['oculto']) {
							$link = conectar_bd();
							$sqlr = "Select  * from nivelesctasing   order by id_nivel";
							//echo $sqlr;
							$resp = mysql_query($sqlr, $link);
							$co = 'saludo1';
							$co2 = 'saludo2';
							$i = 1;
							while ($r = mysql_fetch_row($resp)) {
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
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Cuentas Gastos</label>
				<div class="content" style="overflow-x:hidden;">
					<table class="inicio" style="width:30%">
						<tr>
							<td height="25" colspan="3" class="titulos">Niveles Cuentas Gastos <input name="Agregarg" type="button" value=" + " onClick="agregardetalleg()"><input type="hidden" value="0" name="agregadetg"></td>
							<td class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td width="76" class="titulos2">Nivel </td>
							<td width="140" class="titulos2">Digitos</td>
							<td width="5" class="titulos2">Posicion</td>
							<td width="5" class="titulos2">
								<center><img src="imagenes/del.png"></center><input type='hidden' name='eliminag' id='eliminag'>
							</td>
						</tr>
						<?php
						if ($_POST['eliminag'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['eliminag'];
							unset($_POST['nivelesg'][$posi]);
							unset($_POST['digitosg'][$posi]);
							unset($_POST['posicionesg'][$posi]);
							$_POST['nivelesg'] = is_array($_POST['nivelesg']) ? array_values($_POST['nivelesg']) : null;
							$_POST['digitosg'] = is_array($_POST['digitosg']) ? array_values($_POST['digitosg']) : null;
							$_POST['posicionesg'] = is_array($_POST['posicionesg']) ? array_values($_POST['posicionesg']) : null;
						}
						//agregar 
						if ($_POST['agregadetg'] == '1') {
							$indice = count((array) $_POST['nivelesg']) + 1;
							$_POST['nivelesg'][] = $indice;
							$_POST['digitosg'][] = 0;
							$_POST['posicionesg'][] = $_POST['posicionesg'][$indice];
							$_POST['agregadetg'] = '0';
						}
						?>
						<?php

						if (!$_POST['oculto']) {

							$link = conectar_bd();
							$sqlr = "Select  * from nivelesctasgas   order by id_nivel";
							//echo $sqlr;
							$resp = mysql_query($sqlr, $link);
							$co = 'saludo1';
							$co2 = 'saludo2';
							$i = 1;
							while ($r = mysql_fetch_row($resp)) {
								$negrilla = "style='font-weight:bold'";
								$tipo = $r[2];
						?><tr class="<?php echo $co ?>">
									<td><input name="<?php echo 'nivelesg[]'; ?>" type='text' value="<?php echo $r[0]; ?>" readonly></td>
								<?php
								echo "<td $negrilla><input name='digitosg[]' size='3' value='" . ucwords(strtolower($r[1])) . "' onChange='recalcularctas(2)' onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' ></td>";
								echo "<td class='$iter'><input name='posicionesg[]' size='3' value='" . ucwords(strtolower($r[3])) . "' readonly></td>";
								echo "<td class='$iter'><center><a href='#' onclick='eliminarg($x)'><img src='imagenes/del.png'></a></center></td></tr>";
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
							for ($x = 0; $x < count((array) $_POST['nivelesg']); $x++) {
								?>
								<tr class="<?php echo $co ?>">
									<td><input name="<?php echo 'nivelesg[]'; ?>" type='text' value="<?php echo $_POST['nivelesg'][$x]; ?>" readonly></td>
							<?php
								echo "<td $negrilla><input name='digitosg[]' type='text' size='3' value='" . ucwords(strtolower($_POST['digitosg'][$x])) . "' onBlur='recalcularctas(2)' onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' ></td>";
								echo "<td class='$iter'><input type='text' name='posicionesg[]' size='3' value='" . ucwords(strtolower($_POST['posicionesg'][$x])) . "' readonly></td>";
								if ($x == count((array) $_POST['nivelesg']) - 1)
									echo "<td class='$iter'><center><a href='#' onclick='eliminarg($x)'><img src='imagenes/del.png'></a></center></td></tr>";
								else
									echo "<td class='$iter'><center></center></td></tr>";
								$aux = $co;
								$co = $co2;
								$co2 = $aux;
								$i = 1 + $i;
							}
						}
							?>

					</table>
				</div>
			</div>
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