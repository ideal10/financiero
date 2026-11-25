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
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type='text/javascript' src='css/programas.js'></script>
	<script>
		function guardar(idfac) {
			if (document.form2.vigenciai.value != '' && document.form2.vigenciai.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = "2";
					document.form2.submit();
				}
			} else {
				alert("No hay vigencia nueva seleccionada");
			}
		}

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

		function funcionmensaje() {
			document.location.href = "plan-vigencia.php";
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
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='plan-vigencia.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='plan-buscavigencia.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if (!$_POST['oculto']) {
			$sqlr = "select *from DOMINIOS where NOMBRE_DOMINIO='VIGENCIA_PD' and tipo='S'";
			$res = mysql_query($sqlr, $linkbd);
			while ($r = mysql_fetch_row($res)) {
				$_POST['vigenciaacti'] = $r[0];
				$_POST['vigenciaactf'] = $r[1];
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="4">Crear Vigencia PD</td>
				<td class="cerrar" style="width:7%;"><a href="plan-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5cm;">Vigencia Activa:</td>
				<td colspan="3"><input name="vigenciaacti" type="text" id="vigenciaacti" size="5" value="<?php echo $_POST['vigenciaacti'] ?>" readonly>&nbsp;-&nbsp;<input name="vigenciaactf" type="text" id="vigenciaactf" size="5" value="<?php echo $_POST['vigenciaactf'] ?>" readonly></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5cm;">Nueva Vigencia Inicial:</td>
				<td style="width:15%;"><input name="vigenciai" type="text" id="vigenciai" size="5" value="<?php echo $_POST['vigenciai'] ?>" onKeyPress="javascript:return solonumeros(event)"></td>
				<td class="saludo1" style="width:5cm;">Nueva Vigencia Final:</td>
				<td><input name="vigenciaf" type="text" id="vigenciaf" size="5" value="<?php echo $_POST['vigenciaf'] ?>" onKeyPress="javascript:return solonumeros(event)"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if ($_POST['oculto'] == 2) {
			$sqlr = "select count(*) from dominios where nombre_dominio='VIGENCIA_PD' and  ('$_POST[vigenciai]' between valor_inicial and valor_final or '$_POST[vigenciaf]' between valor_inicial and valor_final)";
			$resp = mysql_query($sqlr, $linkbd);
			$nreg = mysql_fetch_row($resp);
			if ($nreg[0] <= 0) {
				$sqlr = "update DOMINIOS set tipo='N' where NOMBRE_DOMINIO='VIGENCIA_PD' and tipo='S'";
				mysql_query($sqlr, $linkbd);
				$sqlr = "insert into DOMINIOS (valor_inicial,valor_final,descripcion_valor, nombre_dominio,tipo,descripcion_dominio) values ('$_POST[vigenciai]','$_POST[vigenciaf]','VIGENCIAS','VIGENCIA_PD','S','VIGENCIAS PLAN DE DESARROLLO')";
				if (!mysql_query($sqlr, $linkbd)) {
					echo "<script>despliegamodalm('visible','2','Error no se pudo actualizar $sqlr');</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Se ha Actualizado con Exito: Vigencia $_POST[vigenciai] -  $_POST[vigenciaf] ');</script>";
				}
			} else {
				echo "<script>despliegamodalm('visible','2','Error, ya existe una vigencia con estos valores');</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>