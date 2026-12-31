<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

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
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		//************* ver reporte ************
		//***************************************
		function guardar() {
			if (document.form2.codigo.value != "") {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.codigo.focus();
				document.form2.codigo.select();
			}
		}
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}

		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function buscactac(e) {
			if (document.form2.cuentacerrar.value != "") {
				document.form2.bcr.value = '1';
				document.form2.submit();
			}
		}

		function buscactacr(e) {
			if (document.form2.cuentacierre.value != "") {
				//alert();
				document.form2.bcre.value = '1';
				document.form2.submit();
			}
		}

		function buscactat(e) {
			if (document.form2.cuentas.value != "") {
				document.form2.bct.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			//alert('valor'+valordeb);
			if (document.form2.campo.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function agregardetalleFija() {
			//alert('valor'+valordeb);
			let columnas = document.getElementsByName('dColumnaFija[]').values;
			let columnaSel = document.form2.columnaFija.value;
			//console.log(columnas[2].value);
			//console.log(columnas[0].value);
			let exists = true;
			console.log(columnas.length, 'hhh', columnas);
			if (columnas.length > 0) {
				for (let i = 0; i <= columnas.length; i++) {
					console.log(columnas[i].value);
					console.log(columnaSel);
					if (columnas[i].value == columnaSel) {
						exists = false;
						console.log('hola');
					}
				}
			}

			if (exists) {
				if (document.form2.columnaFija.value != "") {
					document.form2.agregadetFija.value = 1;
					//document.form2.submit();
				} else {
					alert("Falta informacion para poder Agregar");
				}
			} else {
				alert("Ya existe esta columna fija agregada.");
			}

		}

		function agregardetalle2() {
			//alert('valor'+valordeb);
			if (document.form2.concepto.value != "") {
				document.form2.agregadet2.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function validar() {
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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-formatosexogena.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-buscaformatosexogena.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='informes/contabilidad/informacion-exogena'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td>
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			//echo  "oc".$_POST[oculto];
			if ($_POST['oculto'] == "") {
				$check1 = 'checked';
				$_POST['dcuentas'] = [];
				$_POST['dncuentas'] = [];
				$_POST['dtipos'] = [];
				/*$sqlr="select * from  contexogenaconce_cab";
					$res=mysql_query($sqlr,$linkbd);
					while($row=mysql_fetch_row($res))
					{
						$_POST[dcuentacerrar][]=$row[0];
						$_POST[dcuentacierre][]=$row[1];
						$_POST[dcuentatras][]=$row[2];	
					}*/
			}
			switch ($_POST['tabgroup1']) {
				case 1:
					$check1 = 'checked';
					break;
				case 2:
					$check2 = 'checked';
					break;
				case 3:
					$check3 = 'checked';
					break;
				case 4:
					$check4 = 'checked';
					break;
			}
			if ($_POST['bct'] == '1') {
				$nresul = buscacuenta($_POST['cuentas']);
				if ($nresul != '') {
					$_POST['ncuentas'] = $nresul;
				} else {
					$_POST['ncuentas'] = "";
				}
			}
			?>
			<form name="form2" method="post" action="cont-formatosexogena.php">
				<div class="tabs_full">
					<div class="tab">
						<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
						<label for="tab-1">Formatos Ex&oacute;gena - Datos B&aacute;sicos</label>
						<div class="content">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="6">:: Formatos Ex&oacute;gena</td>
									<td width="5%" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
								</tr>
								<tr>
									<td class="saludo1">C&oacute;digo:</td>
									<td valign="middle"><input type="text" id="codigo" name="codigo" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codigo'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('nombre').select();"></td>
									<td class="saludo1">Nombre:</td>
									<td valign="middle"><input type="text" id="nombre" name="nombre" size="80" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('nombre').focus();document.getElementById('nombre').select();"></td>
								</tr>
							</table>
							<table class="iniciop">
								<tr>
									<td class="titulos" colspan="3">Datos B&aacute;sicos</td>
								</tr>
								<tr>
									<td class="titulos2">Id</td>
									<td class="titulos2">Nombre</td>
									<td class="titulos2" align="center"><input type="checkbox" name="todos" value="1" <?php echo $chektodos; ?>></td>
								</tr>
								<?php
								$sqlr = "show full columns from terceros";
								$resp = mysqli_query($linkbd, $sqlr);
								if ($resp > 0) {
									$cont = 0;
									$_POST['total'] = 0;
									$nrow = $resp ? mysqli_num_rows($resp) : null;
									while ($cont < $nrow) {
										//$comentario=mysqli_result($resp,$cont,('Comment'));
										//$campo=mysqli_result($resp,$cont,('Field'));
										if ($comentario != "") {
											$chkter = "";
											if (esta_en_array($_POST['listadatos'], $campo))
												$chkter = " checked";
											echo "<tr><td>$cont</td>";
											echo "<td><input type='hidden' name='tcampos[]' value='" . $campo . "'/><input type='text' name='comentarios[]' value='" . $comentario . "' class='inpnovisibles'/></td><td align='center'><input type='checkbox' name='listadatos[]' value='" . $campo . "' $chkter></td></tr>";
											//$_POST[campos][$cont]=$campo;
											//$_POST[comentarios][$cont]=$comentario;
										}
										$cont += 1;
									}
								}
								?>
							</table>
						</div>
					</div>

					<div class="tab">
						<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
						<label for="tab-2">Columnas fijas</label>
						<div class="content">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="6">:: Agregar Columnas Fijas Formato </td>
									<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
								</tr>
								<tr>
									<td class="saludo1">:: Nombre Columna fija:
									</td>
									<td>
										<select name="columnaFija" onKeyUp="return tabular(event,this)" style="width:80%;">
											<option value="" <?php if ($_POST['columnaFija'] == '') echo "SELECTED"; ?>>Seleccione...</option>
											<?php
											$sqlr = "select *from contexocolumnasfijas where estado='S' ORDER BY id ASC";
											$res = mysqli_query($linkbd, $sqlr);
											while ($res && ($row = mysqli_fetch_row($res))) {
												echo "<option value=$row[0] ";
												$i = $row[0];

												if ($i == $_POST['columnaFija']) {
													echo "SELECTED";
													$_POST['nColumnaFija'] = $row[1];
												}
												echo ">" . strtoupper($row[0] . " - " . $row[1]) . "</option>";
											}
											?>
										</select>
										<input type="hidden" id="nColumnaFija" name="nColumnaFija" value="<?php echo $_POST['nColumnaFija'] ?>">
									</td>
									<td>
										<input type="button" name="agrega" value="  Agregar  " onClick="agregardetalleFija()">
										<input type="hidden" value="0" name="agregadetFija">
										<input name="oculto" type="hidden" id="oculto" value="1">
									</td>
								</tr>
							</table>
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="4">Detalle Columnas Fijas</td>
								</tr>
								<tr>
									<td class="titulos2">No</td>
									<td class="titulos2">Nombre Columna</td>
									<td class="titulos2">
										<center>
											<img src="imagenes/del.png">
											<input type='hidden' name='eliminaFija' id='eliminaFija'>
										</center>
									</td>
								</tr>
								<?php


								if ($_POST['eliminaFija'] != '') {
									$posi = $_POST['eliminaFija'];
									unset($_POST['dColumnaFija'][$posi]);
									unset($_POST['dnColumnaFija'][$posi]);
								}
								if ($_POST['agregadetFija'] == '1') {
									$_POST['dColumnaFija'][] = $_POST['columnaFija'];
									$_POST['dnColumnaFija'][] = $_POST['nColumnaFija'];
									$_POST['agregadetFija'] = 0;
								}
								$numctas = count((array) $_POST['dnColumnaFija']);
								//echo "numero ".$numctas;
								$co = "saludo1";
								$co2 = "saludo2";
								for ($x = 0; $x < $numctas; $x++) {
									echo "<tr class='$co'>
												<td>
													<input type='hidden' name='dColumnaFija[]' value='" . $_POST['dColumnaFija'][$x] . "'>" . $_POST['dColumnaFija'][$x] . "
												</td>
												<td>
													<input type='hidden' name='dnColumnaFija[]' value='" . $_POST['dnColumnaFija'][$x] . "'> " . strtoupper($_POST['dnColumnaFija'][$x]) . "
												</td>
												<td>
													<center>
														<a href='#' onclick='eliminarFija($x)'>
														<img src='imagenes/del.png'>
														</a>
													</center>
												</td>
											</tr>";
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
								}
								?>
							</table>
						</div>
					</div>

					<div class="tab">
						<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
						<label for="tab-3">Columnas calculadas</label>
						<div class="content">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="6">:: Agregar Campos Formato </td>
									<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
								</tr>
								<tr>
									<td class="saludo1">:: Nombre Campo:
									</td>
									<td>
										<input type="text" id="campo" name="campo" size="70"
											onKeyUp="return tabular(event,this)" value="<?php echo $_POST['campo'] ?>">
									</td>
									<td class="saludo1">Valor Limite:</td>
									<td valign="middle"><input type="text" id="valor" name="valor" size="10"
											onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valor'] + 0 ?>"></td>
									<td> <input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"><input name="oculto" type="hidden" id="oculto" value="1">
									</td>
								</tr>
							</table>
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="4">Detalle Campos Formato</td>
								</tr>
								<tr>
									<td class="titulos2">No</td>
									<td class="titulos2">Nombre Campo</td>
									<td class="titulos2">Valor Limite</td>
									<td class="titulos2">
										<center><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></center>
									</td>
								</tr>
								<?php
								// echo "bcr".$_POST[bcr];
								//  echo "bcre".$_POST[bcre];
								// echo "bct".$_POST[bct];
								if ($_POST['bct'] == 1) {
									$nresul = buscacuenta($_POST['cuentas']);
									if ($nresul != '') {
										$_POST['ncuentas'] = $nresul;
								?>
										<script>
											document.getElementById('ncuentas').value = '<?php echo $_POST['ncuentas'] ?>';
											document.getElementById('bct').value = '';
										</script>
									<?php
									} else {
										$_POST['ncuentas'] = "";
										//echo "bcr--".$_POST[bcr];
										//echo "bcre--".$_POST[bcre];
										// echo "bct--".$_POST[bct];
									?>
										<script>
											alert("Cuenta Incorrecta ");
											document.form2.cuentas.focus();
										</script>
								<?php
									}
								}

								if ($_POST['elimina'] != '') {
									//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
									$posi = $_POST['elimina'];
									unset($_POST['dcampos'][$posi]);
									$_POST['dcampos'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
								}
								if ($_POST['agregadet'] == '1') {
									$_POST['dcampos'][] = $_POST['campo'];
									$_POST['dvalores'][] = $_POST['valor'];
									//echo "numero ".$_POST[cuentacierre];	 		 
									$_POST['agregadet'] = 0;
								}
								$numctas = count((array) $_POST['dcampos']);
								//echo "numero ".$numctas;
								$co = "saludo1";
								$co2 = "saludo2";
								$tipos = ['', 'Debito', 'Credito', 'Saldos'];
								for ($x = 0; $x < $numctas; $x++) {
									echo "<tr class='$co'><td ><input type='hidden' name='idcampos[]' value='" . ($x + 1) . "'>" . ($x + 1) . "</td><td ><input type='hidden' name='dcampos[]' value='" . $_POST['dcampos'][$x] . "'> " . strtoupper($_POST['dcampos'][$x]) . "</td><td ><input type='hidden' name='dvalores[]' value='" . $_POST['dvalores'][$x] . "'> " . number_format((float) ($_POST['dvalores'][$x] ?? 0), 0, ",", ".") . "</td><td ><center><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></center></td></tr>";
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
								}
								?>
							</table>
						</div>
					</div>

					<div class="tab">
						<input type="radio" id="tab-4" name="tabgroup1" value="4" <?php echo $check4; ?>>
						<label for="tab-4">Formatos Ex&oacute;gena - Agregar Concepto</label>
						<div class="content">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="6">:: Agregar Conceptos </td>
									<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
								</tr>
								<tr>
									<td class="saludo1" style="width:9%;">:: Conceptos:
									</td>
									<td style="width:20%;">
										<select name="concepto" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:80%;">
											<option value="" <?php if ($_POST['concepto'] == '') echo "SELECTED"; ?>>Seleccione...</option>
											<?php
											$sqlr = "select *from contexogenaconce_cab where estado='S' ORDER BY codigo";
											$res = mysqli_query($linkbd, $sqlr);
											while ($res && ($row = mysqli_fetch_row($res))) {
												echo "<option value=$row[0] ";
												$i = $row[0];

												if ($i == $_POST['concepto']) {
													echo "SELECTED";
													$_POST['nconcepto'] = $row[1];
												}
												echo ">" . strtoupper($row[0] . " - " . $row[1]) . "</option>";
											}
											?>
										</select>
										<input type="hidden" id="nconcepto" name="nconcepto" size="10" value="<?php echo $_POST['nconcepto'] ?>">
									</td>
									<td style="width:10%;">
										<input type="button" name="agrega2" value="  Agregar  " onClick="agregardetalle2()"><input type="hidden" value="0" name="agregadet2"><input name="oculto2" type="hidden" id="oculto2" value="1">
									</td>
								</tr>
							</table>
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="3">Detalle Conceptos Formato</td>
								</tr>
								<tr>
									<td class="titulos2">C&oacute;digo Concepto</td>
									<td class="titulos2">Nombre Concepto</td>
									<td class="titulos2">
										<center><img src="imagenes/del.png"><input type='hidden' name='elimina2' id='elimina2'></center>
									</td>
								</tr>
								<?php
								// echo "bcr".$_POST[bcr];
								//  echo "bcre".$_POST[bcre];
								// echo "bct".$_POST[bct];
								if ($_POST['bct'] == 1) {
									$nresul = buscacuenta($_POST['cuentas']);
									if ($nresul != '') {
										$_POST['ncuentas'] = $nresul;
								?>
										<script>
											document.getElementById('ncuentas').value = '<?php echo $_POST['ncuentas'] ?>';
											document.getElementById('bct').value = '';
										</script>
									<?php
									} else {
										$_POST['ncuentas'] = "";
										//echo "bcr--".$_POST[bcr];
										//echo "bcre--".$_POST[bcre];
										//echo "bct--".$_POST[bct];
									?>
										<script>
											alert("Cuenta Incorrecta ");
											document.form2.cuentas.focus();
										</script>
								<?php
									}
								}

								if ($_POST['elimina2'] != '') {
									//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
									$posi = $_POST['elimina'];
									unset($_POST['dcuentas'][$posi]);
									unset($_POST['dncuentas'][$posi]);
									unset($_POST['dtipos'][$posi]);
									$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
									$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
									$_POST['dtipos'] = is_array($_POST['dtipos']) ? array_values($_POST['dtipos']) : null;
								}
								if ($_POST['agregadet2'] == '1') {
									$_POST['dcuentas'][] = $_POST['concepto'];
									$_POST['dncuentas'][] = $_POST['nconcepto'];
									//echo "numero ".$_POST[cuentacierre];	 		 
									$_POST['agregadet'] = 0;
								}
								$numctas = count((array) $_POST['dcuentas']);
								//echo "numero ".$numctas;
								$co = "saludo1";
								$co2 = "saludo2";
								$tipos = ['', 'Debito', 'Credito', 'Saldos'];
								for ($x = 0; $x < $numctas; $x++) {
									echo "<tr class='$co'><td ><input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'> " . $_POST['dcuentas'][$x] . "</td><td ><input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'> " . strtoupper($_POST['dncuentas'][$x]) . "</td><td ><center><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></center></td></tr>";
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
								}
								?>
							</table>
						</div>
					</div>
					<div class="tab">
						<input type="radio" id="tab-5" name="tabgroup1" value="5" <?php echo $check5; ?>>
						<label for="tab-5">Formatos Ex&oacute;gena - Variables</label>
						<div class="content">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="6">:: Conceptos - Campos </td>
									<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
								</tr>
								<tr>
									<td class="titulos2">Concepto</td>
									<td class="titulos2">Nombre Concepto</td>
									<td class="titulos2">Cuenta</td>
									<td class="titulos2">Nombre Cuenta</td>
									<td class="titulos2">Campo</td>
								</tr>
								<?php
								$numctas = count((array) $_POST['dcuentas']);
								//echo "numero ".$numctas;
								$co = "saludo1";
								$co2 = "saludo2";
								$contsel = 0;
								for ($x = 0; $x < $numctas; $x++) {
									$nombreconc = strtoupper($_POST['dncuentas'][$x]);
									$sqlr = "select *from contexogenaconce_det where codigo='" . $_POST['dcuentas'][$x] . "'";
									$res = mysqli_query($linkbd, $sqlr);

									while ($res && ($row = mysqli_fetch_row($res))) {
										$ncuenta = buscacuentacont($row[1]);
										echo "<tr class=$co><td><input type='hidden' name='didconc[]' value='" . $row[0] . "'> " . $row[0] . "</td><td ><input type='hidden' name='didnconc[]' value='" . $nombreconc . "'> " . $nombreconc . "</td><td><input type='hidden' name='didcuentas[]' value='" . $row[1] . "'> " . $row[1] . "</td><td><input type='hidden' name='didncuentas[]' value='" . $ncuenta . "'> " . $ncuenta . "</td>";
										echo "<td>";
										echo "<select name='camposvar[]'  >";
										echo "<option value=''";
										if ($_POST['camposvar'][$contsel] == '')
											echo "SELECTED";
										echo '>Seleccione...</option>';
										$numctas = count((array) $_POST['dcampos']);
										for ($y = 0; $y < $numctas; $y++) {
											echo "<option value='" . $_POST['idcampos'][$y] . "'";
											if ($_POST['camposvar'][$contsel] == $_POST['idcampos'][$y])
												echo " SELECTED ";
											echo ">" . $_POST['idcampos'][$y] . " - " . $_POST['dcampos'][$y] . "</option>";
										}
										echo "</select></td></tr>";
										$contsel += 1;
									}
								}
								?>
							</table>
						</div>
					</div>
				</div>
			</form>
			<?php

			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == "2") {
				$sqlr = "insert into contexogenaforma_cab (codigo, nombre,valor_limite, estado) values ('" . $_POST['codigo'] . "','" . $_POST['nombre'] . "'," . $_POST['valor'] . ",'S')";
				if (mysqli_query($linkbd, $sqlr)) {
					$numctas = count((array) $_POST['dcampos']);
					//echo "numero ".$numctas;
					//*************** ALMACENA LOS CAMPOS ****************
					for ($x = 0; $x < $numctas; $x++) {
						// echo "<div><div>sqlr:".$sqlr."</div></div>";
						$sqlr = "insert into contexogenaforma_campos (codigo, codcampo, nombrecampo,valor) values ('" . $_POST['codigo'] . "','" . $_POST['idcampos'][$x] . "','" . $_POST['dcampos'][$x] . "'," . $_POST['dvalores'][$x] . ") ";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
							// $e = mysql_error($respquery);
							echo "Ocurri� el siguiente problema:<br>";
							//echo htmlentities($e['message']);
							echo "<pre>" . mysqli_error($linkbd);
							//echo htmlentities($e['sqltext']);
							//printf("\n%".($e['offset']+1)."s", "^");
							echo "</pre></center></td></tr></table>";
						} else {
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado El Formato  <img src='imagenes/confirm.png'></center></td></tr></table>";
						}
					}
					//**** DATOS BASICOS ***********
					$numctas = count((array) $_POST['comentarios']);
					//echo "numero ".$numctas;
					//*************** DATOS BASICOS TABLA TERCEROS ****************
					for ($x = 0; $x < $numctas; $x++) {
						// echo "<div><div>sqlr:".$sqlr."</div></div>";
						if (esta_en_array($_POST['listadatos'], $_POST['tcampos'][$x])) {
							$sqlr = "insert into contexogenaforma_basicos(codigo, codcampo, nombrecampo) values ('" . $_POST['codigo'] . "','" . $_POST['tcampos'][$x] . "','" . $_POST['comentarios'][$x] . "') ";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
								// $e = mysql_error($respquery);
								echo "Ocurri� el siguiente problema:<br>";
								//echo htmlentities($e['message']);
								echo "<pre>" . mysqli_error($linkbd);
								//echo htmlentities($e['sqltext']);
								//printf("\n%".($e['offset']+1)."s", "^");
								echo "</pre></center></td></tr></table>";
							} else {
								echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado El Formato  <img src='imagenes/confirm.png'></center></td></tr></table>";
							}
						}
					}
					//************ ALMACENA CONCEPTOS ************
					$numctas = count((array) $_POST['dcuentas']);
					for ($x = 0; $x < $numctas; $x++) {
						// echo "<div><div>sqlr:".$sqlr."</div></div>";
						$sqlr = "insert into contexogenaforma_det (codigo, concepto,tipo,estado) values ('" . $_POST['codigo'] . "','" . $_POST['dcuentas'][$x] . "','','S') ";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
							// $e = mysql_error($respquery);
							echo "Ocurri� el siguiente problema:<br>";
							//echo htmlentities($e['message']);
							echo "<pre>" . mysqli_error($linkbd);
							//echo htmlentities($e['sqltext']);
							//printf("\n%".($e['offset']+1)."s", "^");
							echo "</pre></center></td></tr></table>";
						} else {
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado El Formato  <img src='imagenes/confirm.png'></center></td></tr></table>";
						}
					}
					//**********ALMACENA PARAMETRIZACION CAMPOS CONCEPTOS **************
					$numctas = count((array) $_POST['didconc']);
					for ($x = 0; $x < $numctas; $x++) {
						// echo "<div><div>sqlr:".$sqlr."</div></div>";
						$sqlr = "insert into contexogenaforma_campos_conce (codigo, codcampo, concepto,cuenta,estado) values ('" . $_POST['codigo'] . "','" . $_POST['camposvar'][$x] . "','" . $_POST['didconc'][$x] . "','" . $_POST['didcuentas'][$x] . "','S') ";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
							// $e = mysql_error($respquery);
							echo "Ocurri� el siguiente problema:<br>";
							//echo htmlentities($e['message']);
							echo "<pre>" . mysqli_error($linkbd);
							//echo htmlentities($e['sqltext']);
							//printf("\n%".($e['offset']+1)."s", "^");
							echo "</pre></center></td></tr></table>";
						} else {
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado El Formato  <img src='imagenes/confirm.png'></center></td></tr></table>";
						}
					}
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b></b></font></p>";
					// $e = mysql_error($respquery);
					echo "Ocurri� el siguiente problema:<br>";
					//echo htmlentities($e['message']);
					echo "<pre>" . mysqli_error($linkbd);
					//echo htmlentities($e['sqltext']);
					//printf("\n%".($e['offset']+1)."s", "^");
					echo "</pre></center></td></tr></table>";
				}
			}
			?>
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