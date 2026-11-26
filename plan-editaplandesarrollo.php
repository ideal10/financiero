<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$buscta = $_GET['buscta'];
$ruta = "'" . $_GET['ruta'] . "'";
//$vigfin="'".$_GET['vigfin']."'";
$padret = "'" . $_GET['padre'] . "'";
$vigini = $_GET['vigini'];
$vigfin = $_GET['vigfin'];
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('nmeta').value;
			if (validacion01.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}


		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value != "0") {
					document.getElementById('valfocus').value = '0';
					document.getElementById('consecutivo').focus();
					document.getElementById('consecutivo').select();
				}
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

		function funcionmensaje() {
			document.location.href = "";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function iratras(scrtop, numpag, limreg, vigini, vigfin, padre, ruta) {
			var idcta = document.getElementById('meta').value;
			location.href = "plan-buscaplandesarrollo.php?idcta=" + idcta + "&vigini=" + vigini + "&vigfin=" + vigfin + "&padret=" + padre + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&ruta=" + ruta;
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='plan-buscaplandesarrollo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $vigini; ?>, <?php echo $vigfin; ?>, <?php echo $padret; ?>, <?php echo $ruta; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>

	<form name="form2" method="post">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$linkbd = conectar_bd();
		$_POST['vigenciai'] = $vigini;
		$_POST['vigenciaf'] = $vigfin;

		if ($_POST['oculto'] == "") {
			$_POST['meta'] = $_GET['idproceso'];
			$vanterior = buscavariable_pd($_POST['meta'], $_POST['vigenciai'], $_POST['vigenciaf']);
			$_POST['nmeta'] = $vanterior[1];
			$_POST['anterior'] = $vanterior[3];
			$vanterior = buscavariable_pd($_POST['anterior'], $_POST['vigenciai'], $_POST['vigenciaf']);
			$_POST['nombre'] = $vanterior[1];
			$_POST['tipo'] = $_GET['tipo'];
			$_POST['ctipo'] = tipos_pd($_POST['tipo']);
		}
		$medi = [];
		if (count((array) $_POST['mmetas']) > 0) {
			for ($i = 0; $i < count((array) $_POST['mmetas']); $i++) {
				$medi[$i] = $_POST['mmetas'][$i];
			}
		}
		$cuanti = [];
		if (count((array) $_POST['vmetas']) > 0) {
			for ($i = 0; $i < count((array) $_POST['vmetas']); $i++) {
				$cuanti[$i] = $_POST['vmetas'][$i];
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">Datos Plan de Desarrollo</td>
				<td class="cerrar"><a href="plan-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Codigo:</td>
				<td><input type="text" name="meta" id="meta" value="<?php echo $_POST['meta'] ?>" size="30" readonly></td>
				<td class="saludo1">Descripcion:</td>
				<td><input type="text" name="nmeta" id="nmeta" value="<?php echo $_POST['nmeta'] ?>" size="100"></td>
			</tr>

			<tr>
				<td class="saludo1">Tipo:</td>
				<td><input name="tipo" type="hidden" value="<?php echo $_POST['tipo'] ?>"><input name="ctipo" type="text" value="<?php echo $_POST['ctipo'] ?>" size="15" readonly></td>
				<td class="saludo1">Nivel Anterior</td>
				<td><input name="anterior" value="<?php echo $_POST['anterior'] ?>" size="20" readonly><input name="nombre" value="<?php echo $_POST['nombre'] ?>" size="80" readonly><input type="hidden" name="oculto" value="1"></td>
			</tr>
			<tr>
				<td class="saludo1">Estado</td>
				<td> <select name="estado" id="estado" onKeyUp="return tabular(event,this)">
						<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>Activo</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>Inactivo</option>
					</select>
				</td>
				<td class="saludo1" style='width:10%'>Vigencia:</td>
				<td>
					<input type="text" name="vigenciai" id="vigenciai" value="<?php echo $_POST['vigenciai'] ?>" style='width:10%' readonly> -
					<input type="text" name="vigenciaf" id="vigenciaf" value="<?php echo $_POST['vigenciaf'] ?>" style='width:10%' readonly>
				</td>
			</tr>
		</table>
		<?php
		//********guardar
		if ($_POST['oculto'] == "2") {
			$sqlr = "update presuplandesarrollo set nombre='$_POST[nmeta]' where id='$buscta'";
			mysql_query($sqlr, $linkbd);
			//metas
			if (!mysql_query($sqlr, $linkbd)) {
				echo "<div class='inicio'><img src='imagenes\alert.png'>No se pudo actualizar </div>";
			} else {
				echo "<div class='inicio'><img src='imagenes\confirm.png'>Se actualizo con exito </div>";
			}
		}
		?>
	</form>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>