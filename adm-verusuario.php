<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<meta http-equiv="expira" content="no-cache">
	<title>IDEAL 10 - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "";
		}

		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			var validacion02 = document.getElementById('usuario').value;
			var validacion03 = document.getElementById('contras').value;
			if (validacion01.trim() != '' && validacion02.trim() != '' && validacion03.trim() != '' && document.getElementById('cc').value != "" && document.getElementById('rol').value != "-1") {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Modificar el registro');
			}
		}

		function existeDetalle(movimiento, modulo, transaccion) {
			var arreglo_mov = document.getElementsByName("tipomovs[]");
			var arreglo_tran = document.getElementsByName("transacciones[]");
			var arreglo_mod = document.getElementsByName("modulos[]");
			var existe = false;

			for (var i = 0; i < arreglo_mod.length; i++) {
				if (arreglo_mod[i] == modulo && arreglo_mov[i] == movimiento && arreglo_mod[i] == modulo) {
					existe = true;
					break;
				}
			}
			return existe;
		}

		function agregar() {
			var tipomov = document.form2.tipomov.value;
			var modulo = document.form2.modulo01.value;
			var transac = document.form2.transaccion.value;

			if (tipomov == '' || modulo == '' || transac == '') {
				despliegamodalm('visible', '2', 'Faltan datos para agregar el detalle');
			} else if (existeDetalle(tipomov, modulo, transac)) {
				despliegamodalm('visible', '2', 'Este registro existe');
			} else {
				document.form2.agrega.value = 2;
				document.form2.submit();
			}
		}

		function eliminar(pos) {
			if (confirm("¿Realmente desea eliminar el elemento No. " + pos + "?")) {
				document.form2.elimina.value = 2;
				document.form2.posicion.value = pos;
				document.form2.submit();
			}

		}
	</script>
	<script>
		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codigo').value;
			location.href = "adm-usuarios.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
	<?php
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='adm-addusuario.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='adm-usuarios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("adm"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data" action="">
		<input type="hidden" name="dirimag" id="dirimag" value="<?php echo $_POST['dirimag']; ?>" onChange="document.form2.submit();" />
		<?php
		if (!$_POST['oculto']) {
			$sqlr = "SELECT * FROM usuarios WHERE id_usu=$_GET[r]";
			$resp = mysqlI_query($linkbd, $sqlr);
			$fila = $resp ? mysqlI_fetch_row($resp) : null;
			$_POST['codigo'] = $fila[0];
			$_POST['nombre'] = $fila[1];
			$_POST['cc'] = $fila[2];
			$_POST['usuario'] = $fila[3];
			$_POST['contras'] = $fila[4];
			$_POST['estado'] = $fila[6];
			$_POST['tiprol'] = $fila[5];
			$_POST['rol'] = $fila[5];
			$_POST['nimagen'] = $fila[7];
			$_POST['noimin'] = $fila[7];
			$_POST['imaini'] = "1";
			$sql = "SELECT modulo,nombre_modulo,transaccion,codmov,tipomov FROM permisos_movimientos WHERE usuario='$_POST[cc]' AND estado<>'T' ";
			$res = mysqlI_query($linkbd, $sql);
			while ($row = $res instanceof \mysqli_result ? mysqlI_fetch_row($res) : null) {
				$_POST['modulos'][] = $row[0];
				$_POST['nmodulos'][] = $row[1];
				$_POST['transacciones'][] = $row[2];
				$_POST['tipomovs'][] = $row[3];
				$_POST['ntipomovs'][] = $row[4];
			}
			$sql = "select 1 from permisos_movimientos WHERE usuario='$_POST[cc]'";
			$res = mysqli_query($linkbd, $sql);
			$num = $res ? mysqli_num_rows($res) : null;
			if ($num > 0) {
				$_POST["todos"] = 1;
			}

			if ($_POST['nimagen'] != "") {
				echo "<script>document.getElementById('dirimag').value=" . json_encode(App\Storage::uploads()->url("informacion/fotos_usuarios/" . basename($_POST['nimagen']))) . ";</script>";
			} else {
				echo "<script>document.getElementById('dirimag').value='imagenes/usuario_on.png';</script>";
			}
			$sqlr = "SELECT * FROM usuarios_privilegios WHERE id_usu=$_GET[r]";
			$resp = mysqli_query($linkbd, $sqlr);
			$numfilas = $resp ? mysqli_num_rows($resp) : null;
			if ($numfilas != 0) {
				$row = $resp ? mysqli_fetch_row($resp) : null;
				$_POST['trcrear'] = $row[1];
				$_POST['treditar'] = $row[2];
				$_POST['trdesactivar'] = $row[3];
				$_POST['treliminar'] = $row[4];
				$_POST['nfilas'] = $numfilas;
			} else {
				$_POST['nfilas'] = "0";
			}
		}
		?>
		<input type="hidden" name="tiprol" id="tiprol" value="<?php echo $_POST['tiprol']; ?>" />
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">:: Informacion Usuario</td>
				<td class="cerrar" style='width:7%'><a onClick="location.href='adm-principal.php'">Cerrar</a></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:4cm;">:&middot; Nombres y Apellidos: </td>
				<td colspan="6"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" class="tamano02" style="width:100%" onKeyUp="return tabular(event,this)" /></td>
				<td rowspan="6" style="width:15%">
					<div class="mfoto01">
						<span></span>
						<img id="imagencm" src="imagenes/usuario_on.png" style="height:160px; width:120px;" />
					</div>
				</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:4cm;">:&middot; Cedula:</td>
				<td style="width:30%" colspan="3"><input type="text" name="cc" id="cc" value="<?php echo $_POST['cc'] ?>" class="tamano02" style="width:100%" onKeyUp="return tabular(event,this)" /></td>
				<td class="tamano01" style="width: 9% !important">:&middot; Perfil: </td>
				<td>
					<select name="rol" id="rol" class="tamano02" style="width:100%;text-transform:uppercase;">
						<option value='-1'>Seleccione Rol</option>
						<?php
						$sqlr = "select * from roles where id_rol>1 AND est_rol='1' order by nom_rol";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($resp && ($fila = mysqli_fetch_row($resp))) {
							$nar = $fila[1];
							if ($fila[0] == $_POST['rol']) {
								echo "<option value='$fila[0]' SELECTED>$fila[1]</option>";
								$nam = $fila[1];
							} else {
								echo "<option value='$fila[0]'>$fila[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; Username:</td>
				<td colspan="3">
					<input type="text" name="usuario" id="usuario" value="<?php echo $_POST['usuario'] ?>" class="tamano02" style="width:100%" onKeyUp="return tabular(event,this)" />
				</td>
				<td class="saludo1">Contrase&ntilde;a:</td>
				<td><input type="password" name="contras" id="contras" value="<?php echo $_POST['contras'] ?>" class="tamano02" style="width:100%" onKeyUp="return tabular(event,this)" /></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">:&middot; Imagen:</td>
				<td colspan="5">
					<input type="text" name="nimagen" id="nimagen" style="width:95%" value="<?php echo $_POST['nimagen'] ?>" class="tamano02" readonly />
					<div class='upload' style="height:24px;float:right !important;">
						<input type="file" name="adnimagen" id="adnimagen" value="<?php echo $_POST['adnimagen']; ?>" onChange="document.form2.submit();" title="Cargar Imagen" />
						<img src='imagenes/upload01.png' style="width:23px" />
					</div>
				</td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; Privilegios:</td>
				<td class="tamano03" colspan="3">
					<input type="checkbox" name="trcrear" id="trcrear" value="<?php echo $_POST['trcrear']; ?>" class="defaultcheckbox" onClick="cambiocheckbox('trcrear');" />Crear &nbsp;&nbsp;&nbsp;&nbsp;
					<input type="checkbox" name="treditar" id="treditar" value="<?php echo $_POST['treditar']; ?>" class="defaultcheckbox" onClick="cambiocheckbox('treditar');" />Editar &nbsp;&nbsp; &nbsp;&nbsp;
					<input type="checkbox" name="trdesactivar" id="trdesactivar" value="<?php echo $_POST['trdesactivar']; ?>" class="defaultcheckbox" onClick="cambiocheckbox('trdesactivar');" />Desactivar &nbsp;&nbsp; &nbsp;&nbsp;
					<input type="checkbox" name="treliminar" id="treliminar" value="<?php echo $_POST['treliminar']; ?>" class="defaultcheckbox" onClick="cambiocheckbox('treliminar');" />Eliminar
				</td>
				<td class="tamano01">:&middot; Estado:</td>
				<td>
					<select name="estado" id="estado" class="tamano02" style="width:100%;text-transform:uppercase;">
						<option value="1" <?php if ($_POST['estado'] == 1) echo " SELECTED"; ?>>Activo</option>
						<option value="0" <?php if ($_POST['estado'] == 0) echo " SELECTED"; ?>>Inactivo</option>
					</select>
				</td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; M&oacute;dulo:</td>
				<td>
					<select name="modulo01" id="modulo01" style="width:100%;" onChange="document.form2.submit();">
						<option value="-1" <?php if ($_POST['modulo01'] == "-1") {
												$_POST['nmodulo01'] = '';
												echo "SELECTED";
											} ?>>Seleccionar...</option>
						<option value="6" <?php if ($_POST['modulo01'] == "6") {
												$_POST['nmodulo01'] = 'Activos Fijos';
												echo "SELECTED";
											} ?>>Activos Fijos</option>
						<option value="0" <?php if ($_POST['modulo01'] == "0") {
												$_POST['nmodulo01'] = 'Administracion';
												echo "SELECTED";
											} ?>>Administraci&oacute;n</option>
						<option value="5" <?php if ($_POST['modulo01'] == "5") {
												$_POST['nmodulo01'] = 'Almacen';
												echo "SELECTED";
											} ?>>Almac&eacute;n</option>
						<option value="1" <?php if ($_POST['modulo01'] == "1") {
												$_POST['nmodulo01'] = 'Contabilidad';
												echo "SELECTED";
											} ?>>Contabilidad</option>
						<option value="8" <?php if ($_POST['modulo01'] == "8") {
												$_POST['nmodulo01'] = 'Contratacion';
												echo "SELECTED";
											} ?>>Contrataci&oacute;n</option>
						<option value="2" <?php if ($_POST['modulo01'] == "2") {
												$_POST['nmodulo01'] = 'Gestion Humana';
												echo "SELECTED";
											} ?>>Gesti&oacute;n Humana</option>
						<option value="7" <?php if ($_POST['modulo01'] == "7") {
												$_POST['nmodulo01'] = 'Meci Calidad';
												echo "SELECTED";
											} ?>>Meci Calidad</option>
						<option value="9" <?php if ($_POST['modulo01'] == "9") {
												$_POST['nmodulo01'] = 'Planeacion Estrategica';
												echo "SELECTED";
											} ?>>Planeaci&oacute;n Estrategica</option>
						<option value="3" <?php if ($_POST['modulo01'] == "3") {
												$_POST['nmodulo01'] = 'Presupuesto';
												echo "SELECTED";
											} ?>>Presupuesto</option>
						<option value="4" <?php if ($_POST['modulo01'] == "4") {
												$_POST['nmodulo01'] = 'Tesoreria';
												echo "SELECTED";
											} ?>>Tesorer&iacute;a</option>
					</select>
				</td>
				<td class="tamano01">:&middot; Transacci&oacute;n:</td>
				<td>
					<select name="transaccion" id="transaccion" class="tamano02" style="width:100%;text-transform:uppercase;">
						<?php
						if (!empty($_POST['modulo01'])) {
							$sql = "SELECT comando FROM opciones WHERE comando<>'' AND modulo='$_POST[modulo01]' ";
							$res = mysqli_query($linkbd, $sql);
							while ($res && ($row = mysqli_fetch_row($res))) {
								if ($_POST['transaccion'] == $row[0]) {
									echo "<option value='$row[0]' SELECTED>$row[0]</option>";
								} else {
									echo "<option value='$row[0]'>$row[0]</option>";
								}
							}
						} else {
							echo "<option value=''>*****</option> ";
						}

						?>
					</select>
				</td>
				<td class="tamano01">:&middot; Movimiento:</td>
				<td class="tamano03">
					<select name="tipomov" id="tipomov" class="tamano02" style="width:60%;text-transform:uppercase;">
						<?php
						if (!empty($_POST['modulo01'])) {
							$sql = "SELECT CONCAT(id,codigo),descripcion FROM tipo_movdocumentos where estado='S' AND modulo='$_POST[modulo01]' ";
							$res = mysqli_query($linkbd, $sql);
							while ($res && ($row = mysqli_fetch_row($res))) {
								if ($_POST['tipomov'] == $row[0]) {
									echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option> ";
									$_POST['ntipomov'] = $row[1];
								} else {
									echo "<option value='$row[0]' >$row[0] - $row[1]</option> ";
								}
							}
						} else {
							echo "<option value=''>************</option> ";
						}

						?>

					</select>
					<input type="button" name="aceptar" id="aceptar" value=" Agregar " onClick="agregar()" />
					<input type="checkbox" name="todos" id="todos" class="defaultcheckbox" style="top:-6px !important" <?php if (!empty($_POST['todos'])) {
																															echo "CHECKED";
																														} ?> />Todos
					<input type="hidden" name="agrega" id="agrega" value="<?php echo $_POST['agrega']; ?>" />
					<input type="hidden" name="ntipomov" id="ntipomov" value="<?php echo $_POST['ntipomov']; ?>" />
					<input type="hidden" name="elimina" id="elimina" value="<?php echo $_POST['elimina']; ?>" />
					<input type="hidden" name="posicion" id="posicion" value="<?php echo $_POST['posicion']; ?>" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="codigo" id="codigo" value="<?php echo $_POST['codigo']; ?>" />
		<input type="hidden" name="imaini" id="imaini" value="<?php echo $_POST['imaini']; ?>" />
		<input type="hidden" name="noimin" id="noimin" value="<?php echo $_POST['noimin']; ?>" />
		<input type="hidden" name="nfilas" id="nfilas" value="<?php echo $_POST['nfilas']; ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<script>
			//function cargar_imagen
			function preloader() {
				if (document.getElementById) {
					document.getElementById('imagencm').src = document.getElementById('dirimag').value;
				}
			}

			function addLoadEvent(func) {
				var oldonload = window.onload;
				if (typeof window.onload != 'function') {
					window.onload = func;
				} else {
					window.onload = function() {
						if (oldonload) {
							oldonload();
						}
						func();
					}
				}
			}
			addLoadEvent(preloader);
		</script>
		<?php
		echo " <table width='100%'  class='inicio' align='center'>"; //*****tabla de Privilegios *****
		echo " <tr class='titulos'><td height='25' colspan='5'>:: Privilegios del Perfil ";
		echo "</td></tr>";
		echo "<tr >";
		echo "<td class='titulos2' width='10%'><center>Item</center></td>";
		echo "<td class='titulos2' width='25%'><center>Modulo</center></td>";
		echo mb_convert_encoding("<td class='titulos2' width='25%'><center>Transacción</center></td>", 'ISO-8859-1');
		echo "<td class='titulos2' width='30%'><center>Movimiento</center></td>";
		echo "<td class='titulos2' width='10%' height='25'><center> <img src='imagenes/del.png'> </center></td></tr>";
		if ($_POST['elimina'] == 2) {
			$pos = $_POST['posicion'];
			unset($_POST['modulos'][$pos], $_POST['transacciones'][$pos], $_POST['tipomovs'][$pos]);
			echo "<script>document.getElementById('elimina').value=''; </script>";
			echo "<script>document.getElementById('posicion').value=''; </script>";
		}
		if ($_POST['agrega'] == 2) {
			$_POST['modulos'][] = $_POST['modulo01'];
			$_POST['nmodulos'][] = $_POST['nmodulo01'];
			$_POST['transacciones'][] = $_POST['transaccion'];
			$_POST['tipomovs'][] = $_POST['tipomov'];
			$_POST['ntipomovs'][] = $_POST['ntipomov'];
			echo "<script>document.getElementById('agrega').value=''; </script>";
		}
		$zebra1 = "zebra1";
		$zebra1 = "zebra2";
		for ($i = 0; $i < count((array) $_POST['modulos']); $i++) {

			echo "<tr class='$zebra1'>";
			echo "<td style='text-align: center' >" . ($i + 1) . "</td>";
			echo "<td style='text-align: center'><input type='hidden' name='modulos[]' value='" . $_POST['modulos'][$i] . "' /><input type='hidden' name='nmodulos[]' value='" . $_POST['nmodulos'][$i] . "' /> " . $_POST['nmodulos'][$i] . " </td>";
			echo "<td style='text-align: center'><input type='hidden' name='transacciones[]' value='" . $_POST['transacciones'][$i] . "' /> " . $_POST['transacciones'][$i] . " </td>";
			echo "<td style='text-align: center'><input type='hidden' name='tipomovs[]' value='" . $_POST['tipomovs'][$i] . "' /><input type='hidden' name='ntipomovs[]' value='" . $_POST['ntipomovs'][$i] . "' /> " . $_POST['tipomovs'][$i] . " - " . $_POST['ntipomovs'][$i] . " </td>";
			echo "<td style='text-align: center'><a href='javascript:void(0)' onClick='eliminar($i)'> <img src='imagenes/del.png' /> </a> </td>";
			echo "</tr>";
			$aux = $zebra1;
			$zebra1 = $zebra2;
			$zebra2 = $aux;
		}
		if ($_POST['trcrear'] == "1") {
			echo "<script>document.getElementById('trcrear').checked=true;</script>";
		}
		if ($_POST['treditar'] == "1") {
			echo "<script>document.getElementById('treditar').checked=true;</script>";
		}
		if ($_POST['trdesactivar'] == "1") {
			echo "<script>document.getElementById('trdesactivar').checked=true;</script>";
		}
		if ($_POST['treliminar'] == "1") {
			echo "<script>document.getElementById('treliminar').checked=true;</script>";
		}
		if (is_uploaded_file($_FILES['adnimagen']['tmp_name'])) {
			$tipo = $_FILES['adnimagen']['type'];
			$usersave = $_SESSION['cedulausu'];
			try {
				$destino = App\Storage::uploads()->storeUpload($_FILES['adnimagen'], "informacion/temp/us$usersave/", overwrite: true);
				$archivo = basename($destino);
				$destino = App\Storage::uploads()->url($destino);
				echo "
						<script>
							document.getElementById('nimagen').value='$archivo';
							document.getElementById('dirimag').value='$destino';
							document.getElementById('dirimag').scr='$destino';
							document.getElementById('imaini').value='2';
						</script>";
			} catch (App\Storage\StorageException) {
				echo "<script>document.getElementById('nimagen').value='';
						despliegamodalm('visible','2','Error Al Cargar el Archivo');</script>";
			}
		}
		if ($_POST['oculto'] == "2") {
			//almacenar en el servidor imagen
			$camarchi = "";
			if ($_POST['imaini'] == "2" && $_POST['nimagen'] != "") {
				if ($_POST['noimin'] != "") {
					$adnombre = "$_POST[noimin]";
					$adnombre = basename($adnombre);
					App\Storage::attempt(fn () => App\Storage::uploads()->delete("informacion/fotos_usuarios/$adnombre"));
				} else {
					$extci = explode('.', $_POST['nimagen']);
					$adnombre = "foto$_POST[codigo]." . $extci[1];
				}
				$camarchi = ",foto_usu='$adnombre'";
				$usersave = $_SESSION['cedulausu'];
				$temarchivo = "informacion/temp/us$usersave/" . basename($_POST['nimagen']); // @storage-path
				App\Storage::attempt(fn () => App\Storage::uploads()->copy($temarchivo, "informacion/fotos_usuarios/$adnombre"));
			} else if ($_POST['imaini'] == "2" && $_POST['nimagen'] == "") {
				$camarchi = ",foto_usu=''";
			}
			$_POST['oculto'] = "1";
			$sqlr = "UPDATE usuarios SET nom_usu='$_POST[nombre]',cc_usu='$_POST[cc]',usu_usu='$_POST[usuario]', pass_usu='$_POST[contras]',est_usu=$_POST[estado],id_rol=$_POST[rol] $camarchi WHERE id_usu='$_POST[codigo]'";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
			} else {
				if ($_POST['nfilas'] == "0") {
					$sqlr = "INSERT INTO usuarios_privilegios VALUES ('$_POST[codigo]','$_POST[trcrear]','$_POST[treditar]', '$_POST[trdesactivar]','$_POST[treliminar]')";
					mysqli_query($linkbd, $sqlr);
				} else {
					$sqlr = "UPDATE usuarios_privilegios SET crear='$_POST[trcrear]',editar='$_POST[treditar]', desactivar= '$_POST[trdesactivar]', eliminar='$_POST[treliminar]'  WHERE id_usu='$_POST[codigo]'";
					mysqli_query($linkbd, $sqlr);
				}
				$_SESSION["prcrear"] = $_POST['trcrear'];
				$_SESSION["preditar"] = $_POST['treditar'];
				$_SESSION["prdesactivar"] = $_POST['trdesactivar'];
				$_SESSION["preliminar"] = $_POST['treliminar'];
				$sql = "DELETE FROM permisos_movimientos WHERE usuario='$_POST[cc]' ";
				mysqli_query($linkbd, $sql);
				if (!empty($_POST['todos'])) {
					$sql = "INSERT INTO permisos_movimientos(modulo,nombre_modulo,transaccion,codmov,tipomov,usuario,estado) VALUES (0,'-','-','-','-','$_POST[cc]','T')";
					mysqli_query($linkbd, $sql);
				} else {
					for ($i = 0; $i < count((array) $_POST['modulos']); $i++) {

						$sql = "INSERT INTO permisos_movimientos(modulo,nombre_modulo,transaccion,codmov,tipomov,usuario,estado) VALUES('" . $_POST['modulos'][$i] . "','" . $_POST['nmodulos'][$i] . "','" . $_POST['transacciones'][$i] . "','" . $_POST['tipomovs'][$i] . "','" . $_POST['ntipomovs'][$i] . "','$_POST[cc]','S') ";
						mysqli_query($linkbd, $sql);
					}
				}

				echo "<script>despliegamodalm('visible','3','Se Modificaron los datos del Usuario con Exito');</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>