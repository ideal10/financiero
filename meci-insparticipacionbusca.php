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
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function eliminar_arch(cod1, narch) {
			if (confirm("Esta Seguro de Eliminar el Documento " + narch.toUpperCase())) {
				document.getElementById('idclase').value = cod1;
				document.getElementById('archdel').value = narch;
				document.getElementById('ocudelplan').value = "1";
				document.form2.submit();
			}
		}

		function cambioswitch(id, valor) {
			if (valor == 1) {
				if (confirm("Desea activar esta Normativa")) {
					document.form2.cambioestado.value = "1";
				} else {
					document.form2.nocambioestado.value = "1"
				}
			} else {
				if (confirm("Desea Desactivar esta Normativa")) {
					document.form2.cambioestado.value = "0";
				} else {
					document.form2.nocambioestado.value = "0"
				}
			}
			document.getElementById('idestado').value = id;
			document.form2.submit();
		}
	</script>
	<style>
		input[type='range'] {
			-webkit-appearance: none;
			border-radius: 5px;
			box-shadow: inset 0 0 5px #333;
			background-color: #999;
			height: 10px;
			vertical-align: middle;
		}
	</style>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='meci-insparticipacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="meci-insparticipacionbusca.php" enctype="multipart/form-data">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['oculto'] = "0";
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
		}
		//*****************************************************************
		if ($_POST['cambioestado'] != "") {
			if ($_POST['cambioestado'] == "1") {
				if ($_POST['proceso'] != "CPE") {
					$sqlr = "UPDATE mecinsparticipacion SET estado='S' WHERE id='" . $_POST['idestado'] . "'";
				} else {
					$sqlr = "UPDATE meciprotocoloseticos SET estado='S' WHERE id='" . $_POST['idestado'] . "'";
				}
				($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			} else {
				if ($_POST['proceso'] != "CPE") {
					$sqlr = "UPDATE mecinsparticipacion SET estado='N' WHERE id='" . $_POST['idestado'] . "'";
				} else {
					$sqlr = "UPDATE meciprotocoloseticos SET estado='N' WHERE id='" . $_POST['idestado'] . "'";
				}
				($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			}
		}

		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado']] = 0;
			}
			$_POST['nocambioestado'] = "";
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4" style="width:95%">:: Buscar Estrucctura Organizacional </td>
				<td class="cerrar" style="width:5%"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:9%" class="saludo1">Clase Proceso:</td>
				<td style="width:11%">
					<select name="proceso" id="proceso" onKeyUp="return tabular(event,this)" style="width:95%;" onChange="document.form2.submit();">
						<option value="" <?php if ($_POST['proceso'] == '') {
												echo "SELECTED";
											} ?>>....</option>
						<option value="CCI" <?php if ($_POST['proceso'] == 'CCI') {
												echo "SELECTED";
											} ?>>Comit&eacute; Coordinador CI</option>
						<option value="RAD" <?php if ($_POST['proceso'] == 'RAD') {
												echo "SELECTED";
											} ?>>Alta Direcci&oacute;n</option>
						<option value="REM" <?php if ($_POST['proceso'] == 'REM') {
												echo "SELECTED";
											} ?>>Equipo Meci</option>
						<option value="CPE" <?php if ($_POST['proceso'] == 'CPE') {
												echo "SELECTED";
											} ?>>Protocolos Eticos</option>
					</select>
				</td>
				<td style="width:10%;"></td>
				<td style="width:43%;"></td>
			</tr>
		</table>
		<input name="idclase" id="idclase" type="hidden" value="<?php echo $_POST['idclase'] ?>">
		<input name="contador" id="contador" type="hidden" value="<?php echo $_POST['contador'] ?>">
		<input name="archdel" id="archdel" type="hidden" value="<?php echo $_POST['archdel'] ?>">
		<input name="ocudelplan" id="ocudelplan" type="hidden" value="<?php echo $_POST['ocudelplan'] ?>">
		<div class="subpantallac5" style="height:68%; width:99.5%; overflow-x:hidden">
			<?php
			//Cargar Archivo
			if (is_uploaded_file($_FILES['upload']['tmp_name'][$_POST['contador']])) {
				$trozos = explode(".", $_FILES['upload']['name'][$_POST['contador']]);
				$extension = end($trozos);
				try {
					$nomar = basename(App\Storage::uploads()->storeUpload(array_map(fn ($campo) => $campo[$_POST['contador']], $_FILES['upload']), "informacion/protocolos_eticos/", overwrite: true));
					$sqlr = "UPDATE meciprotocoloseticos SET adjunto='" . $nomar . "' WHERE id='" . $_POST['idclase'] . "'";
					mysqli_query($linkbd, $sqlr);
				} catch (App\Storage\StorageException) {
					// La carga fue rechazada: el registro queda como estaba.
				}
			}
			//Eliminar Archivos
			if ($_POST['ocudelplan'] == "1") {
				$sqlr = "UPDATE meciprotocoloseticos SET adjunto='' WHERE id='" . $_POST['idclase'] . "'";
				mysqli_query($linkbd, $sqlr);
				App\Storage::attempt(fn () => App\Storage::uploads()->delete("informacion/protocolos_eticos/" . basename($_POST['archdel'])));
			?><script>
					document.form2.ocudelplan.value = "2";
				</script><?php
						}
						//************************************************************************
						if ($_POST['proceso'] != "") {
							switch ($_POST['proceso']) {
								case 'CCI':
									$clase = "Comit&eacute; Coordinador CI";
									break;
								case 'RAD':
									$clase = "Alta Direcci&oacute;n";
									break;
								case 'REM':
									$clase = "Equipo Meci";
									break;
							}
							if ($_POST['proceso'] != "CPE") {
								$sqlr = "SELECT * FROM mecinsparticipacion WHERE clase='" . $_POST['proceso'] . "'  ORDER BY id ASC";
								$resp = mysqli_query($linkbd, $sqlr);
								$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
								$con = 1;
								$iter = 'saludo1';
								$iter2 = 'saludo2';
								echo "
								<table class='inicio' align='center' width='80%'>
									<tr>
										<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr class='saludo3'>
										<td colspan='10'>Encontrados: $ntr</td>
									</tr>
									<tr>
										<td class='titulos' style='width:4%;'>N&deg;</td>
										<td class='titulos' style='width:15%;'>Clase</td>
										<td class='titulos' style='width:10%;'>Documento</td>
										<td class='titulos' style='width:30%;'>Nombre</td>
										<td class='titulos' style='width:15%;'>Cargo</td>
										<td class='titulos' style='width:8%;'>Fecha Inicio</td>
										<td class='titulos' style='width:8%;'>Fecha Retiro</td>
										<td class='titulos' style='width:6%;' colspan='2'>Estado</td>
										<td class='titulos' style='width:4%;'>Editar</td>
									</tr>";
								while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
									if ($row[6] == 'S') {
										$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
										$coloracti = "#0F0";
										$_POST['lswitch1'][$row[0]] = 0;
									} else {
										$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
										$coloracti = "#C00";
										$_POST['lswitch1'][$row[0]] = 1;
									}
									$nombre = buscaresponsable($row[2]);
									$fechai = date("d-m-Y", strtotime($row[4]));
									$fechar = date("d-m-Y", strtotime($row[5]));
									$imgedi = "<a href='meci-insparticipacioneditar.php?id=" . $row[0] . "&clase=" . $_POST['proceso'] . "'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a>";
									$sqlrcg = "SELECT nombre FROM mecivariables WHERE id='" . $row[3] . "'";
									$rowcg = ($legacyQueryResult = mysqli_query($linkbd, $sqlrcg)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
									echo "
									<tr class='$iter'>	
										<td>$con</td>
										<td>$clase</td>
										<td>$row[2]</td>
										<td>" . substr(ucwords(strtolower(str_replace("&lt;br/&gt;", "\n", $nombre))), 0, 80) . "</td>
										<td>$rowcg[0]</td>
										<td>$fechai</td>
										<td>$fechar</td>
										<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
										<td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"" . $row[0] . "\",\"" . $_POST['lswitch1'][$row[0]] . "\")' /></td>
										<td style='text-align:center;'>$imgedi</td>
									</tr>";
									$con += 1;
									$aux = $iter;
									$iter = $iter2;
									$iter2 = $aux;
								}
								echo "</table>";
							} else {
								$sqlr = "SELECT * FROM meciprotocoloseticos ORDER BY id ASC";
								$resp = mysqli_query($linkbd, $sqlr);
								$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
								$contad = 0;
								$con = 1;
								$iter = 'saludo1';
								$iter2 = 'saludo2';
								echo "
								<table class='inicio' align='center' width='80%'>
									<tr>
										<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr class='saludo3'>
										<td colspan='10'>Encontrados: $ntr</td>
									</tr>
									<tr>
										<td class='titulos2' style='width:4%'>Item</td>
										<td class='titulos2' style='width:10%'>Clase</td>
										<td class='titulos2' style='width:39%'>Descripci&oacute;n</td>
										<td class='titulos2' style='width:8%'>Fecha</td>
										<td class='titulos2' style='width:8%' colspan='3'>Documentos</td>
										<td class='titulos2' style='width:6%' colspan='2'>Estado</td>
										<td class='titulos2' style='width:4%'>Editar</td>
									</tr>";
								while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
									if ($row[5] == 'S') {
										$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
										$coloracti = "#0F0";
										$_POST['lswitch1'][$row[0]] = 0;
									} else {
										$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
										$coloracti = "#C00";;
										$_POST['lswitch1'][$row[0]] = 1;
									}
									$nombre = buscaresponsable($row[2]);
									$fecha = date("d-m-Y", strtotime($row[2]));
									if ($row[4] != "") {
										$bdescargar = '<a href="' . htmlspecialchars(App\Storage::uploads()->url("informacion/protocolos_eticos/" . basename($row[4]))) . '" target="_blank" ><img src="imagenes/descargar.png" title="Descargar: ' . $row[4] . '" ></a><div class="upload" style="display:none"><input type="file" name="upload[]"/></div>';
										$beliminar = '<a href="#" onClick="eliminar_arch(' . $row[0] . ',\'' . $row[4] . '\');"><img src="imagenes/cross.png" title="Eliminar Documento"></a>';
									} else {
										$bdescargar = "<div class='upload'><input type='file' name='upload[]' onFocus='document.form2.contador.value=" . $contad . "; document.form2.idclase.value=" . $row[0] . ";' onChange='document.form2.submit();' /><img src='imagenes/attach.png'  title='Cargar Documento'  /> </div>";
										$beliminar = '<img src="imagenes/del4.png" >';
									}
									$imgedi = "<a href='meci-insparticipacioneditar.php?id=" . $row[0] . "&clase=CPE'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a>";
									$contad++;
									echo "
									<tr class='$iter'>	
										<td>$con</td>
										<td>Protocolo Etico</td>
										<td>" . substr(ucfirst(strtolower(str_replace("&lt;br/&gt;", "\n", $row[3]))), 0, 80) . "</td>
										<td>$fecha</td>
										<td style='text-align:center;'>" . $bdescargar . "</td>
										<td align=\"middle\">" . $beliminar . "</td>
										<td style='text-align:center;'>" . traeico($row[4]) . "</td>
										<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
										<td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"" . $row[0] . "\",\"" . $_POST['lswitch1'][$row[0]] . "\")' /></td>
										<td style='text-align:center;'>$imgedi </td>
									</tr>";
									$con += 1;
									$aux = $iter;
									$iter = $iter2;
									$iter2 = $aux;
								}
								echo "</table>";
							}
						}
							?>
		</div>
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
	</form>
	</div>
	</div>
</body>

</html>