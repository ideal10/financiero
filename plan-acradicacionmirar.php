<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require 'comun.inc';
require 'funciones.inc';
sesion();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Herramientas MIPG</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php
	titlepag();
	?>
	<script>
		function iratras() {
			var id = <?php echo $_GET['id'] ?>;
			location.href = "plan-acradicacionbuscar.php?nradicado=" + id;
		}

		function pdf() {
			var ndoc = document.form2.nradicado.value;
			document.form2.action = "plan-acradicacionmirarpdf.php?iddoc=" + ndoc;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='plan-acradicacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='plan-acradicacionbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("meci"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" id="form2" method="post" enctype="multipart/form-data">
		<?php
		if (@$_POST['oculto'] == "") {
			$_POST['oculid'] = $_GET['id'];
			$_POST['estrad'] = $_GET['esra'];
			$sqlr = "SELECT * FROM planacradicacion WHERE numeror = '" . $_POST['oculid'] . "' AND tipot='RA'";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['nradicado'] = $row[1];
			$_POST['fecharad'] = date("d-m-Y", strtotime($row[2]));
			$_POST['horarad'] = date("h:i a", strtotime($row[3]));
			$sqlrtp = "SELECT nombre FROM plantiporadicacion WHERE codigo='$row[5]'";
			$rowtp = ($legacyQueryResult = mysqli_query($linkbd, $sqlrtp)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['tradicacion'] = $rowtp[0];
			if ($row[6] == "0000-00-00") {
				$_POST['fechares'] = "SIN LIMITE";
			} else {
				$_POST['fechares'] = date("d/m/Y", strtotime($row[6]));
			}
			$_POST['tercero'] = $row[7];
			$_POST['ntercero'] = buscatercero($row[7]);
			$_POST['raddescri'] = $row[8];
			$_POST['trescrito'] = $row[9];
			$_POST['trtelefono'] = $row[10];
			$_POST['trcorreo'] = $row[11];
			$_POST['ntelefono'] = $row[12];
			$_POST['ncelular'] = $row[13];
			$_POST['ndirecc'] = $row[14];
			$_POST['ncorreoe'] = $row[15];
			$_POST['contarch'] = $row[18];
			$_POST['mararcori'] = $row[19];
			$sqlrar = "SELECT nomarchivo FROM planacarchivosad WHERE idradicacion = '" . $_POST['oculid'] . "' AND tipot='RA' ORDER BY idarchivoad ASC";
			$resar = mysqli_query($linkbd, $sqlrar);
			while ($rowar = $resar instanceof \mysqli_result ? mysqli_fetch_row($resar) : null) {
				$_POST['nomarchivo'][] = $rowar[0];
			}
			$sqlres = "SELECT usuariocon,estado FROM planacresponsables WHERE codradicacion = '" . $_POST['oculid'] . "' AND tipot='RA' ORDER BY codigo ASC";
			$resre = mysqli_query($linkbd, $sqlres);
			while ($rowre = $resre instanceof \mysqli_result ? mysqli_fetch_row($resre) : null) {
				$_POST['docres'][] = $rowre[0];
				$_POST['nomdes'][] = buscaresponsable($rowre[0]);
				$_POST['estadoes'][] = $rowre[1];
				$sqlfun = "SELECT id_usu FROM usuarios WHERE cc_usu='$rowre[0]' AND est_usu='1'";
				$resfun = mysqli_query($linkbd, $sqlfun);
				$numfun = $resfun instanceof \mysqli_result ? mysqli_num_rows($resfun) : null;
				if ($numfun == 0) {
					$_POST['estfun'][] = "N";
				} else {
					$_POST['estfun'][] = "S";
				}
			}
			$_POST['tabgroup1'] = 1;
			$_POST['oculto'] = "0";
		}
		//*****************************************************************
		switch (@$_POST['tabgroup1']) {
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
		?>
		<input type="hidden" name="mararcori" id="mararcori" value="<?php echo @$_POST['mararcori']; ?>">
		<div class="tabsmeci" style="height:76.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo @$check1; ?>>
				<label for="tab-1">Informaci&oacute;n General</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td height="25" colspan="7" class="titulos">:.Vista Documento Radicado</td>
							<td class="cerrar" style="width:7%;" onClick="location.href='meci-principal.php'">&nbsp;Cerrar</td>
						</tr>
						<tr>
							<td class="tamano01" style="width:4cm;">:&middot; N&deg; Radicaci&oacute;n:</td>
							<td style="width:16%;"><input type="text" name="nradicado" id="nradicado" style="width:100%" value="<?php echo @$_POST['nradicado'] ?>" class="tamano02" readonly /></td>
							<td class="tamano01" style="width:2cm">:&middot; Fecha:</td>
							<td style="width:16%;"><input type="text" name="fecharad" id="fecharad" style="width:100%" value="<?php echo @$_POST['fecharad']; ?>" class="tamano02" readonly></td>
							<td class="tamano01" style="width:2.5cm">:&middot; Hora:</td>
							<td style="width:16%;"><input type="text" name="horarad" id="horarad" style="width:100%" value="<?php echo @$_POST['horarad']; ?>" class="tamano02" readonly></td>
							<?php
							switch (@$_POST['estrad']) {
								case 'AM':
									$imgprin = "url(imagenes/atencionalc.jpg)";
									break;
								case 'OF':
									$imgprin = "url(imagenes/atencionalc01.png)";
									break;
								case 'RO':
									$imgprin = "url(imagenes/atencionalc02.png)";
									break;
								case 'VE':
									$imgprin = "url(imagenes/atencionalc03.png)";
									break;
							}
							?>
							<td colspan="2" rowspan="8" style="background:<?php echo $imgprin; ?>; background-repeat:no-repeat; background-position:center; background-size: 90% 100%">

							</td>

						</tr>
						<tr>
							<td class="tamano01">:&middot;Tipo Radicaci&oacute;n:</td>
							<td colspan="3"><input type="text" name="tradicacion" id="tradicacion" style="width:100%;text-transform:uppercase;" value="<?php echo @$_POST['tradicacion']; ?>" class="tamano02" readonly></td>
							<td class="tamano01">:&middot; Fecha L&iacute;mite:</td>
							<td><input type="text" name="fechares" id="fechares" style="width:100%" value="<?php echo @$_POST['fechares'] ?>" class="tamano02" readonly></td>
						</tr>
						<tr>
							<td class="tamano01">:&middot; Tercero:</td>
							<td><input type="text" name="tercero" id="tercero" style="width:100%" value="<?php echo @$_POST['tercero'] ?>" class="tamano02" readonly></td>
							<td colspan="4"><input name="ntercero" type="text" value="<?php echo @$_POST['ntercero'] ?>" style="width:100%;text-transform:uppercase;" class="tamano02" readonly></td>
						</tr>
						<tr>
							<td class="tamano01">:&middot; Descripci&oacute;n:</td>
							<td colspan="5"><input id="raddescri" name="raddescri" type="text" style="width:100%;text-transform:uppercase;" value="<?php echo @$_POST['raddescri'] ?>" class="tamano02" readonly></td>
						</tr>
						<tr>
							<td class="tamano01">:&middot; Respuesta :</td>
							<td class="tamano03" colspan="3">
								<input type="checkbox" name="trescrito" id="trescrito" value="<?php echo @$_POST['trescrito']; ?>" class="defaultcheckbox" disabled />&nbsp;Escrita&nbsp;&nbsp;&nbsp;&nbsp;
								<input type="checkbox" name="trtelefono" id="trtelefono" value="<?php echo @$_POST['trtelefono'] ?>" class="defaultcheckbox" disabled />&nbsp;Telef&oacute;nica&nbsp;&nbsp; &nbsp;&nbsp;
								<input type="checkbox" name="trcorreo" id="trcorreo" value="<?php echo @$_POST['trcorreo'] ?>" class="defaultcheckbox" disabled />&nbsp;Correo Electr&oacute;nico
							</td>
							<td class="tamano01">:&middot;Folios:</td>
							<td><input type="text" name="contarch" id="contarch" value="<?php echo @$_POST['contarch'] ?>" style="width:100%;" class="tamano02" readonly></td>
						</tr>
						<tr>
							<td class="tamano01">:&middot; Direcci&oacute;n Corresp.:</td>
							<td colspan="5"><input type="text" name="ndirecc" id="ndirecc" style="width:100%;text-transform:uppercase;" value="<?php echo @$_POST['ndirecc'] ?>" class="tamano02" readonly></td>
						</tr>
						<tr>
							<td class="tamano01">:&middot; Correo Electr&oacute;nico:</td>
							<td colspan="5"><input type="text" name="ncorreoe" id="ncorreoe" style="width:100%" value="<?php echo @$_POST['ncorreoe'] ?>" class="tamano02" readonly></td>
						</tr>
						<tr>
							<td class="tamano01">:&middot; Tel&eacute;fono:</td>
							<td><input type="text" name="ntelefono" id="ntelefono" style="width:100%" class="tamano02" value="<?php echo @$_POST['ntelefono'] ?>" readonly></td>
							<td class="tamano01">:&middot; Celular:</td>
							<td><input type="text" name="ncelular" id="ncelular" style="width:100%" class="tamano02" value="<?php echo @$_POST['ncelular'] ?>" readonly></td>

						</tr>
					</table>
					<?php
					if (@$_POST['trescrito'] == "1") {
						echo "<script>document.getElementById('trescrito').checked=true;</script>";
					}
					if (@$_POST['trtelefono'] == "1") {
						echo "<script>document.getElementById('trtelefono').checked=true;</script>";
					}
					if (@$_POST['trcorreo'] == "1") {
						echo "<script>document.getElementById('trcorreo').checked=true;</script>";
					}
					//Historial*****************************************************************************************
					?>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo @$check2; ?>>
				<label for="tab-2">Responsables</label>
				<div class="content" style="overflow-x:hidden;">
					<table class="inicio">
						<tr>
							<td colspan="7" class="titulos">Responsables</td>
						</tr>
						<tr>
							<td class="titulos2" style="width:5%;">Item</td>
							<td class="titulos2" style="width:15%;">Documento</td>
							<td class="titulos2">Nombre</td>
							<td class="titulos2" style="width:5%;">Tipo</td>
							<td class="titulos2" style="width:5%;" title="Documento Original">Original</td>
							<td class="titulos2" style="width:8%;">Estado Usuario</td>
							<td class="titulos2" style="width:5%;">Estado</td>
						</tr>
						<?php
						$iter = "saludo1a";
						$iter2 = "saludo2";
						$con = 1;
						$tam = count(is_countable($legacyCountable = @$_POST['docres']) ? $legacyCountable : (array) $legacyCountable);
						for ($x = 0; $x < $tam; $x++) {
							if (@$_POST['mararcori'] == $_POST['docres'][$x]) {
								$marcador = 'checked';
							} else {
								$marcador = '';
							}
							switch (@$_POST['estadoes'][$x]) {
								case "AC":
									$imgsem = "<img src='imagenes/sema_verdeON.jpg' title='Contestada' style='width:20px'/>";
									$imgtip = "<img src='imagenes/escritura.png' title='Responder' style='width:20px;'/>";
									break;
								case "AN":
									$imgsem = "<img src='imagenes/sema_amarilloON.jpg' title='Pendiante' style='width:20px'/>";
									$imgtip = "<img src='imagenes/escritura.png' title='Responder' style='width:20px'/>";
									break;
								case "AR":
									$imgsem = "<img src='imagenes/sema_verdeON.jpg' title='Contestado' style='width:20px'/>";
									$imgtip = "<img src='imagenes/redirigir.png' title='Redirigido' style='width:20px'/>";
									break;
								case "LN":
									$imgsem = "<img src='imagenes/sema_amarilloON.jpg' title='Sin Revisar' style='width:20px'/>";
									$imgtip = "<img src='imagenes/lectura.jpg' title='Solo Lectura'style='width:20px'/>";
									break;
								case "LS":
									$imgsem = "<img src='imagenes/sema_verdeON.jpg' title='Revisado' style='width:20px'/>";
									$imgtip = "<img src='imagenes/lectura.jpg' title='Solo Lectura' style='width:20px'/>";
									break;
								case "CN":
									$imgsem = "<img src='imagenes/sema_amarilloON.jpg' title='Sin Contestar' style='width:20px'/>";
									$imgtip = "<img src='imagenes/consulta01.png' title='Consulta'style='width:20px'/>";
									break;
								case "CS":
									$imgsem = "<img src='imagenes/sema_verdeON.jpg' title='Contestada' style='width:20px'/>";
									$imgtip = "<img src='imagenes/consulta01.png' title='Consulta' style='width:20px'/>";
									break;
							}
							if (@$_POST['estfun'][$x] == "S") {
								$imgfun = "<img src='imagenes/usuario01.png' style=width:18px;'/> Activo <img src='imagenes/usuario01.png' style=width:18px;'/>";
							} else {
								$imgfun = "<img src='imagenes/usuario02.png' style=width:18px;'/> Inactivo <img src='imagenes/usuario02.png' style=width:18px;'/>";
							}
							echo "
										<input type='hidden' name='docres[]' value='" . $_POST['docres'][$x] . "'/>
										<input type='hidden' name='nomdes[]' value='" . $_POST['nomdes'][$x] . "'/>
										<input type='hidden' name='estadoes[]' value='" . $_POST['estadoes'][$x] . "'>
										<input type='hidden' name='estfun[]' value='" . $_POST['estfun'][$x] . "'>
										<tr class='$iter' style='text-transform:uppercase'>
											<td>$con</td>
											<td>" . $_POST['docres'][$x] . "</td>
											<td>" . $_POST['nomdes'][$x] . "</td>
											<td style='text-align:center;cursor:pointer;'> $imgtip </td>
											<td><input type='radio' name='docorig' class='defaultradio' $marcador disabled /></td>
											<td>$imgfun</td>
											<td style='text-align:center;'> $imgsem </td>
										</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$con = $con + 1;
						}
						?>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo @$check3; ?>>
				<label for="tab-3">Archivos Adjuntos</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Archivos Adjuntos</td>
						</tr>
						<tr>
							<td class="titulos2" style="width:5%;">Item</td>
							<td class="titulos2" style="width:85%;">Nombre del Archivo</td>
							<td class="titulos2" style="width:10%;">Tipo</td>

						</tr>
						<?php
						$iter = "saludo1";
						$iter2 = "saludo2";
						$con = 1;
						$tam = count(is_countable($legacyCountable = @$_POST['nomarchivo']) ? $legacyCountable : (array) $legacyCountable);
						for ($x = 0; $x < $tam; $x++) {
							echo "
										<tr class='$iter'>
											<td>$con</td>
											<td><input class='inpnovisibles type='text' name='nomarchivo[]' value='" . $_POST['nomarchivo'][$x] . "' style='width:100%;' readonly></td>
											<td style='text-align:center;'>" . traeico($_POST['nomarchivo'][$x]) . "</td>
										</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$con = $con + 1;
						}
						?>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-4" name="tabgroup1" value="4" <?php echo @$check3; ?>>
				<label for="tab-4">Historial</label>
				<div class="content" style="overflow:hidden;">
					<?php
					$sqlr2 = "SELECT * FROM planacresponsables WHERE codradicacion='" . $_POST['oculid'] . "' AND tipot='RA' ORDER BY idhistory DESC, codigo";
					$res2 = mysqli_query($linkbd, $sqlr2);
					$iter = 'zebra1';
					$iter2 = 'zebra2';
					$iter3 = 'saludo12';
					$ntr = $res2 instanceof \mysqli_result ? mysqli_num_rows($res2) : null;
					$cont = 1;
					if ($ntr > 0) {
						echo "
								<table class='inicio'>
									<tr>
										<td class='titulos' colspan='12'>:.Historial</td>
									</tr>
									<tr>
										<td class='titulos2' style='width:3%' rowspan='2'>Item</td>
										<td class='titulos2' colspan='2' style='text-align:center;'>Asignaci&oacute;n</td>
										<td class='titulos2' colspan='2' style='text-align:center;'>Respuesta</td>
										<td class='titulos2' style='width:20%' rowspan='2'>Asignado Por</td>
										<td class='titulos2' style='width:20%' rowspan='2'>Contestado Por</td>
										<td class='titulos2' rowspan='2'>Solicitud o Respuesta</td>
										<td class='titulos2' style='width:4%' rowspan='2'>Tipo</td>
										<td class='titulos2' style='width:4%' rowspan='2'>Estado</td>
										<td class='titulos2' colspan='2' rowspan='2'>Archivos</td>
									 </tr>
									 <tr>
									 	<td class='titulos2' style='width:7%'>Fecha</td>
										<td class='titulos2' style='width:7%'>Hora</td>
										<td class='titulos2' style='width:7%'>Fecha</td>
										<td class='titulos2' style='width:7%'>Hora</td>
									 </tr>";
						while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
							$hisasig = buscaresponsable($row2[4]);
							$hiscont = buscaresponsable($row2[5]);
							if ($cont == 1) {
								$color = $iter3;
							} else {
								$color = $iter;
							}
							$vardisable = "";
							switch ($row2[6]) {
								case "AN":
									$estadores = '<img src="imagenes/sema_amarilloON.jpg" style="height:22px;" title="Sin Responder">';
									$imgtip = '<img src="imagenes/escritura.png" style="height:22px;" title="Tarea">';
									break;
								case "AC":
									$estadores = '<img src="imagenes/sema_verdeON.jpg" style="height:20px;" title="Contestada">';
									$imgtip = '<img src="imagenes/escritura.png" style="height:20px;" title="Tarea">';
									break;
								case "LS":
									$estadores = '<img src="imagenes/sema_verdeON.jpg" style="height:20px;" title="Revisada">';
									$vardisable = "disabled";
									$imgtip = '<img src="imagenes/lectura.png" style="height:20px;" title="Solo Lectura">';
									break;
								case "LN":
									$estadores = '<img src="imagenes/sema_amarilloON.jpg" style="height:20px;" title="Sin Revisar">';
									$vardisable = "disabled";
									$imgtip = '<img src="imagenes/lectura.png" style="height:20px;" title="Solo Lectura">';
									break;
								case "AR":
									$estadores = '<img src="imagenes/sema_verdeON.jpg" style="height:22px;" title="Sin Contestar">';
									$imgtip = '<img src="imagenes/redirigir.png" style="height:20px;" title="Redirigida">';
									break;
								case "CN":
									$estadores = '<img src="imagenes/sema_amarilloON.jpg" style="height:22px;" title="Sin Contestar">';
									$imgtip = '<img src="imagenes/consulta01.png" style="height:20px;" title="Consulta">';
									break;
								case "CS":
									$estadores = '<img src="imagenes/sema_verdeON.jpg" style="height:20px;" title="Contestada">';
									$imgtip = '<img src="imagenes/consulta01.png" style="height:22px;" title="Consulta">';
									break;
							}
							if ($row2[8] != '') {
								$contex = str_replace("&lt;br/&gt;", " ", $row2[8]);
							} else {
								$contex = str_replace("&lt;br/&gt;", " ", $row2[11]);
							}
							if ($row2[2] != '0000-00-00') {
								$fecharadst = date('d-m-Y', strtotime($row2[2]));
							} else {
								$fecharadst = '00-00-0000';
							}
							if ($row2[3] != '0000-00-00') {
								$fecharesst = date('d-m-Y', strtotime($row2[3]));
							} else {
								$fecharesst = '00-00-0000';
							}
							if ($row2[13] != '00:00:00') {
								$horaradst = date('h:i:s a', strtotime($row2[13]));
							} else {
								$horaradst = $row2[13];
							}
							if ($row2[14] != '00:00:00') {
								$horaresst = date('h:i:s a', strtotime($row2[14]));
							} else {
								$horaresst = $row2[14];
							}
							echo "
									<tr class='$color' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'> 
										<td>$cont</td>
										<td>$fecharadst</td>
										<td>$horaradst</td>
										<td>$fecharesst</td>
										<td>$horaresst</td>
										<td>$hisasig</td>
										<td>$hiscont</td>
										<td>$contex</td>
										<td style='text-align:center;'>$imgtip</td>
										<td style='text-align:center;'>$estadores</td>
										<td>
											<select id='archiad" . $row2[0] . "' name='archiad" . $row2[0] . "' class='elementosmensaje' style='width:100%'  onKeyUp='return tabular(event,this)' onChange='document.form2.submit();' $vardisable>";

							$sqlr4 = "SELECT nomarchivo FROM planarchresponsables WHERE codresponsable='$row2[0]' ORDER BY nomarchivo ASC ";
							$res4 = mysqli_query($linkbd, $sqlr4);
							if (($res4 instanceof \mysqli_result ? mysqli_num_rows($res4) : null) > 0) {
								echo "<option onChange='' value='' >Seleccione....</option>";
								while ($row4 = $res4 instanceof \mysqli_result ? mysqli_fetch_row($res4) : null) {
									if ($row4[0] == $_POST["archiad" . $row2[0]]) {
										echo "<option value='$row4[0]' SELECTED> - $row4[0]</option>";
									} else {
										echo "<option value='$row4[0]'> - $row4[0]</option>";
									}
								}
							} else {
								echo "<option onChange='' value=''>Sin Archivos</option>";
							}
							echo "	
											</select>
										</td>
										<td>";
							if ((@$_POST["archiad" . $row2[0]]) != "") {
								echo '<a href="' . htmlspecialchars(App\Storage::uploads()->url('informacion/documentosradicados/responsables/RA/' . basename($row2[0]) . '/' . basename($_POST["archiad" . $row2[0]]), download: true)) . '" download><img src="imagenes/descargar.png" title="Descargar Archivo" ></a>';
							} else {
								echo '<a ><img src="imagenes/descargard.png" title="Sin Archivo" ></a>';
							}
							echo '</td>
									</tr>';
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$cont++;
						}
						echo '</table>';
					}
					?>
				</div>
			</div>
		</div>
		<input type="hidden" name="estrad" id="estrad" value="<?php echo @$_POST['estrad'] ?>">
		<input type="hidden" id="oculid" name="oculid" value="<?php echo @$_POST['oculid'] ?>">
		<input type="hidden" id="oculto" name="oculto" value="<?php echo @$_POST['oculto'] ?>">
	</form>
	</div>
	</div>
</body>

</html>